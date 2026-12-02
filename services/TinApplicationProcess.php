<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/TinApplicationModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/EventLogger.php';
require_once __DIR__ . '/FilingProcess.php';
require_once __DIR__ . '/TaxRules.php';
require_once __DIR__ . '/TinForm.php';
require_once __DIR__ . '/TinGenerator.php';

// Creates, edits, deletes, and submits TIN applications.
class TinApplicationProcess extends FilingProcess
{
    private TinApplicationModel $applications;
    private TinGenerator $tinGenerator;
    private TinForm $forms;
    private array $rules;

    public function __construct(
        TinApplicationModel $applications,
        TaxpayerProfileModel $profiles,
        EventLogger $events,
        TinGenerator $tinGenerator,
        TaxRules $taxRules
    ) {
        parent::__construct($profiles, $events);
        $this->applications = $applications;
        $this->tinGenerator = $tinGenerator;
        $this->forms = new TinForm($taxRules);
        $this->rules = $taxRules->tinRegistration();
    }

    // Employees use Form 1902; freelancers and business owners use Form 1901.
    public static function applicationTypeFor(string $taxpayerType): string
    {
        return $taxpayerType === 'employee' ? 'employee' : 'self_employed';
    }

    // Returns the form, timing, fee, and checklist for one application type.
    public function typeRules(string $applicationType): array
    {
        $types = $this->rules['types'] ?? [];

        if (!isset($types[$applicationType])) {
            throw new InvalidArgumentException('Unknown TIN application type: ' . $applicationType . '.');
        }

        return $types[$applicationType];
    }

    // Saves a draft and marks the profile as pending.
    public function createDraft(int $profileId, array $input): array
    {
        $profile = $this->profiles->find($profileId);

        if ($profile === null) {
            return [
                'success' => false,
                'message' => 'The practice profile was not found.',
                'application_id' => null,
            ];
        }

        if (!empty($profile['practice_tin'])) {
            return [
                'success' => false,
                'message' => 'This profile already has a Practice TIN.',
                'application_id' => null,
            ];
        }

        Database::begin();
        try {
            $applicationId = $this->applications->insert([
                'profile_id' => $profileId,
                'application_type' => $input['application_type'],
                'form_type' => $input['form_type'],
                'status' => 'draft',
                'full_name' => $input['full_name'],
                'address' => $input['address'],
                'business_name' => $input['business_name'] === '' ? null : $input['business_name'],
                'requirements' => json_encode($input['requirements']),
                'form_data' => json_encode($input['form_data']),
            ]);

            $this->profiles->markTinPending($profileId);
            $this->events->tinDraftCreated($profileId, $input['form_type'], $input['sim_date']);
            Database::commit();

            return [
                'success' => true,
                'message' => 'TIN application draft saved.',
                'application_id' => $applicationId,
            ];
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }
    }

    // Updates a draft owned by the profile.
    public function updateDraft(int $profileId, array $input): array
    {
        Database::begin();
        try {
            $updated = $this->applications->updateDraft((int) $input['application_id'], $profileId, [
                'full_name' => $input['full_name'],
                'address' => $input['address'],
                'business_name' => $input['business_name'] === '' ? null : $input['business_name'],
                'requirements' => json_encode($input['requirements']),
                'form_data' => json_encode($input['form_data']),
            ]);

            if (!$updated) {
                Database::rollback();

                return [
                    'success' => false,
                    'message' => 'Only a draft TIN application can be edited.',
                ];
            }

            $this->events->tinDraftUpdated($profileId, $input['form_type'], $input['sim_date']);
            Database::commit();

            return [
                'success' => true,
                'message' => 'TIN application draft updated.',
            ];
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }
    }

    // Deletes a draft and clears the pending profile status.
    public function deleteDraft(int $profileId, array $input): array
    {
        Database::begin();
        try {
            $deleted = $this->applications->deleteDraft((int) $input['application_id'], $profileId);

            if (!$deleted) {
                Database::rollback();

                return [
                    'success' => false,
                    'message' => 'Only a draft TIN application can be deleted.',
                ];
            }

            $this->profiles->clearTinPending($profileId);
            $this->events->tinDraftDeleted($profileId, $input['form_type'], $input['sim_date']);
            Database::commit();

            return [
                'success' => true,
                'message' => 'TIN application draft deleted.',
            ];
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }
    }

    // Checks the checklist, approves the draft, and issues a Practice TIN.
    public function submit(array $input): array
    {
        $applicationId = (int) $input['application_id'];
        $profileId = (int) $input['profile_id'];
        $simDate = (string) $input['sim_date'];

        $application = $this->applications->findOwned($applicationId, $profileId);

        if ($application === null) {
            return [
                'success' => false,
                'message' => 'The TIN application was not found.',
                'missing' => [],
            ];
        }

        if ($application['status'] !== 'draft') {
            return [
                'success' => false,
                'message' => 'Only a draft TIN application can be submitted.',
                'missing' => [],
            ];
        }

        $typeRules = $this->typeRules($application['application_type']);
        $saved = $this->applications->requirementsArray($application);
        $missing = self::missingRequirements($saved, $typeRules['requirements'] ?? []);

        if (count($missing) > 0) {
            return [
                'success' => false,
                'message' => 'Check all required documents before submitting: ' . implode('; ', $missing) . '.',
                'missing' => $missing,
            ];
        }

        $formData = $this->applications->formDataArray($application);
        $formCheck = $this->forms->validate((string) $application['form_type'], $formData);

        if (count($formCheck['errors']) > 0) {
            return [
                'success' => false,
                'message' => 'Complete the application form before submitting. '
                    . count($formCheck['errors'])
                    . ' required answer(s) are still missing.',
                'missing' => [],
            ];
        }

        $profile = $this->profiles->find($profileId);

        if ($profile === null) {
            return [
                'success' => false,
                'message' => 'The practice profile was not found.',
                'missing' => [],
            ];
        }

        if (!empty($profile['practice_tin'])) {
            return [
                'success' => false,
                'message' => 'This profile already has a Practice TIN.',
                'missing' => [],
            ];
        }

        $tin = $this->tinGenerator->generate();

        Database::begin();
        try {
            $approved = $this->applications->approve($applicationId, $profileId, $tin, $simDate);

            if (!$approved) {
                Database::rollback();

                return [
                    'success' => false,
                    'message' => 'The TIN application is no longer a draft.',
                    'missing' => [],
                ];
            }

            $registered = $this->profiles->markTinRegistered($profileId, $tin);

            if (!$registered) {
                Database::rollback();

                return [
                    'success' => false,
                    'message' => 'The Practice TIN could not be saved to the profile.',
                    'missing' => [],
                ];
            }

            $this->events->tinSubmitted($profileId, $application['form_type'], $simDate);
            $this->events->tinApproved($profileId, $tin, $simDate);
            Database::commit();

            return [
                'success' => true,
                'message' => 'Application approved. Practice TIN ' . $tin . ' issued.',
                'missing' => [],
                'tin' => $tin,
            ];
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }
    }

    // Returns the labels of required checklist items that are not checked.
    public static function missingRequirements(array $saved, array $requirements): array
    {
        $missing = [];

        foreach ($requirements as $key => $requirement) {
            if (empty($requirement['required'])) {
                continue;
            }

            if (empty($saved[$key])) {
                $missing[] = (string) ($requirement['label'] ?? $key);
            }
        }

        return $missing;
    }
}
