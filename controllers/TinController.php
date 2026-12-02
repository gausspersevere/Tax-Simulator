<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../models/TinApplicationModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/TinGenerator.php';
require_once __DIR__ . '/../services/EventLogger.php';
require_once __DIR__ . '/../services/FilingProcess.php';
require_once __DIR__ . '/../services/TinApplicationProcess.php';

// Handles TIN application drafts, the requirements checklist, and approval.
class TinController extends BaseController
{
    private TinApplicationModel $applications;
    private TaxpayerProfileModel $profiles;
    private TaxRules $taxRules;
    private TinApplicationProcess $process;

    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);

        $this->applications = new TinApplicationModel();
        $this->profiles = new TaxpayerProfileModel();
        $this->taxRules = new TaxRules();

        $events = new EventLogger(new PersonaEventModel());
        $generator = new TinGenerator($this->profiles);
        $this->process = new TinApplicationProcess(
            $this->applications,
            $this->profiles,
            $events,
            $generator,
            $this->taxRules
        );
    }

    // Shows the TIN status, checklist, and application history.
    public function index(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        $applicationType = TinApplicationProcess::applicationTypeFor($profile['taxpayer_type']);
        $typeRules = $this->process->typeRules($applicationType);
        $applications = $this->applications->allForProfile((int) $profile['id']);

        foreach ($applications as $index => $application) {
            $applications[$index]['status_label'] = $this->applications->statusLabel($application['status']);
        }

        $this->render('tin/index', [
            'title' => 'TIN registration',
            'profile' => $profile,
            'applicationType' => $applicationType,
            'typeRules' => $typeRules,
            'activeApplication' => $this->applications->findActiveByProfile((int) $profile['id']),
            'applications' => $applications,
            'verifiedOn' => $this->taxRules->verifiedOn(),
            'tinRules' => $this->taxRules->tinRegistration(),
        ]);
    }

    // Shows the form for a new draft.
    public function create(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        if (!empty($profile['practice_tin'])) {
            $this->flash('info', 'This profile already has a Practice TIN.');
            $this->redirect('index.php?r=tin/index');

            return;
        }

        $active = $this->applications->findActiveByProfile((int) $profile['id']);

        if ($active !== null) {
            $this->flash('info', 'You already have an active TIN application. Continue the draft instead.');
            $this->redirect('index.php?r=tin/show&id=' . (int) $active['id']);

            return;
        }

        $applicationType = TinApplicationProcess::applicationTypeFor($profile['taxpayer_type']);
        $typeRules = $this->process->typeRules($applicationType);

        $old = [
            'full_name' => $profile['persona_name'],
            'address' => $profile['persona_address'],
            'business_name' => $applicationType === 'self_employed' ? ($profile['business_name'] ?? '') : '',
        ];

        $this->renderForm('create', $profile, $applicationType, $typeRules, $old, $this->emptyChecklist($typeRules['requirements']), [], null);
    }

    // Validates and saves a new draft, then redirects to its page.
    public function store(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        if (!empty($profile['practice_tin'])) {
            $this->flash('info', 'This profile already has a Practice TIN.');
            $this->redirect('index.php?r=tin/index');

            return;
        }

        $active = $this->applications->findActiveByProfile((int) $profile['id']);

        if ($active !== null) {
            $this->flash('info', 'You already have an active TIN application. Continue the draft instead.');
            $this->redirect('index.php?r=tin/show&id=' . (int) $active['id']);

            return;
        }

        $applicationType = TinApplicationProcess::applicationTypeFor($profile['taxpayer_type']);
        $typeRules = $this->process->typeRules($applicationType);

        $old = [
            'full_name' => $this->post('full_name'),
            'address' => $this->post('address'),
            'business_name' => $applicationType === 'self_employed' ? $this->post('business_name') : '',
        ];
        $checked = $this->postedChecklist($typeRules['requirements']);
        $errors = $this->validateApplicant($old);

        if (count($errors) > 0) {
            $this->renderForm('create', $profile, $applicationType, $typeRules, $old, $checked, $errors, null);

            return;
        }

        try {
            $result = $this->process->createDraft((int) $profile['id'], [
                'application_type' => $applicationType,
                'form_type' => $typeRules['form_type'],
                'full_name' => $old['full_name'],
                'address' => $old['address'],
                'business_name' => $old['business_name'],
                'requirements' => $checked,
                'sim_date' => $profile['sim_date'],
            ]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23505') {
                $this->flash('warning', 'An active TIN application already exists. Open it and continue the draft.');
                $this->redirect('index.php?r=tin/index');

                return;
            }

            throw $exception;
        }

        if (!$result['success']) {
            $this->flash('warning', $result['message']);
            $this->redirect('index.php?r=tin/index');

            return;
        }

        $this->flash('success', $result['message'] . ' Review the checklist, then submit it for approval.');
        $this->redirect('index.php?r=tin/show&id=' . (int) $result['application_id']);
    }

    // Shows one application owned by the logged-in student.
    public function show(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        $application = $this->findApplicationOr404($this->queryId('id'), (int) $profile['id']);
        $typeRules = $this->process->typeRules($application['application_type']);
        $saved = $this->applications->requirementsArray($application);
        $checked = $this->checkedFromSaved($typeRules['requirements'], $saved);

        $this->render('tin/show', [
            'title' => 'TIN application',
            'profile' => $profile,
            'application' => $application,
            'typeRules' => $typeRules,
            'checked' => $checked,
            'missing' => TinApplicationProcess::missingRequirements($checked, $typeRules['requirements']),
            'statusLabel' => $this->applications->statusLabel($application['status']),
            'verifiedOn' => $this->taxRules->verifiedOn(),
            'tinRules' => $this->taxRules->tinRegistration(),
        ]);
    }

    // Shows the edit form for a draft.
    public function edit(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        $application = $this->findApplicationOr404($this->queryId('id'), (int) $profile['id']);

        if ($application['status'] !== 'draft') {
            $this->flash('warning', 'Only a draft TIN application can be edited.');
            $this->redirect('index.php?r=tin/show&id=' . (int) $application['id']);

            return;
        }

        $typeRules = $this->process->typeRules($application['application_type']);
        $saved = $this->applications->requirementsArray($application);

        $old = [
            'full_name' => $application['full_name'],
            'address' => $application['address'],
            'business_name' => $application['application_type'] === 'self_employed' ? ($application['business_name'] ?? '') : '',
        ];

        $this->renderForm(
            'edit',
            $profile,
            $application['application_type'],
            $typeRules,
            $old,
            $this->checkedFromSaved($typeRules['requirements'], $saved),
            [],
            (int) $application['id']
        );
    }

    // Validates and updates a draft, then redirects to its page.
    public function update(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        $applicationId = $this->postId('application_id');
        $application = $this->findApplicationOr404($applicationId, (int) $profile['id']);

        if ($application['status'] !== 'draft') {
            $this->flash('warning', 'Only a draft TIN application can be edited.');
            $this->redirect('index.php?r=tin/show&id=' . $applicationId);

            return;
        }

        $typeRules = $this->process->typeRules($application['application_type']);

        $old = [
            'full_name' => $this->post('full_name'),
            'address' => $this->post('address'),
            'business_name' => $application['application_type'] === 'self_employed' ? $this->post('business_name') : '',
        ];
        $checked = $this->postedChecklist($typeRules['requirements']);
        $errors = $this->validateApplicant($old);

        if (count($errors) > 0) {
            $this->renderForm('edit', $profile, $application['application_type'], $typeRules, $old, $checked, $errors, $applicationId);

            return;
        }

        $result = $this->process->updateDraft((int) $profile['id'], [
            'application_id' => $applicationId,
            'full_name' => $old['full_name'],
            'address' => $old['address'],
            'business_name' => $old['business_name'],
            'requirements' => $checked,
            'form_type' => $application['form_type'],
            'sim_date' => $profile['sim_date'],
        ]);

        $this->flash($result['success'] ? 'success' : 'warning', $result['message']);
        $this->redirect('index.php?r=tin/show&id=' . $applicationId);
    }

    // Deletes a draft.
    public function delete(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        $applicationId = $this->postId('application_id');
        $application = $this->findApplicationOr404($applicationId, (int) $profile['id']);

        if ($application['status'] !== 'draft') {
            $this->flash('warning', 'Only a draft TIN application can be deleted.');
            $this->redirect('index.php?r=tin/show&id=' . $applicationId);

            return;
        }

        $result = $this->process->deleteDraft((int) $profile['id'], [
            'application_id' => $applicationId,
            'form_type' => $application['form_type'],
            'sim_date' => $profile['sim_date'],
        ]);

        $this->flash($result['success'] ? 'success' : 'warning', $result['message']);

        if ($result['success']) {
            $this->redirect('index.php?r=tin/index');

            return;
        }

        $this->redirect('index.php?r=tin/show&id=' . $applicationId);
    }

    // Submits a draft. A complete checklist leads to immediate simulated approval.
    public function submit(): void
    {
        $profile = $this->profileOrRedirect();
        if ($profile === null) {
            return;
        }

        $applicationId = $this->postId('application_id');
        $application = $this->findApplicationOr404($applicationId, (int) $profile['id']);

        if ($application['status'] !== 'draft') {
            $this->flash('warning', 'Only a draft TIN application can be submitted.');
            $this->redirect('index.php?r=tin/show&id=' . $applicationId);

            return;
        }

        $result = $this->process->submit([
            'application_id' => $applicationId,
            'profile_id' => (int) $profile['id'],
            'sim_date' => $profile['sim_date'],
        ]);

        $this->flash($result['success'] ? 'success' : 'warning', $result['message']);
        $this->redirect('index.php?r=tin/show&id=' . $applicationId);
    }

    // Renders the shared create/edit form.
    private function renderForm(
        string $template,
        array $profile,
        string $applicationType,
        array $typeRules,
        array $old,
        array $checked,
        array $errors,
        ?int $applicationId
    ): void {
        $this->render('tin/' . $template, [
            'title' => $applicationId === null ? 'Start TIN application' : 'Edit TIN application',
            'profile' => $profile,
            'applicationType' => $applicationType,
            'typeRules' => $typeRules,
            'old' => $old,
            'checked' => $checked,
            'errors' => $errors,
            'applicationId' => $applicationId,
            'verifiedOn' => $this->taxRules->verifiedOn(),
        ]);
    }

    // Gets the profile from the session or sends the student to the persona picker.
    private function profileOrRedirect(): ?array
    {
        $profile = $this->currentProfile();

        if ($profile === null) {
            $this->flash('info', 'Choose a persona before working on a TIN application.');
            $this->redirect('index.php?r=persona/index');

            return null;
        }

        return $profile;
    }

    // Finds one application by id and profile id, or shows 404.
    private function findApplicationOr404(int $id, int $profileId): array
    {
        $application = $this->applications->findOwned($id, $profileId);

        if ($application === null) {
            $this->notFound('TIN application not found.');
        }

        return $application;
    }

    // Reads a positive id from the query string or shows 404.
    private function queryId(string $key): int
    {
        $value = $this->query($key);

        if ($value === '' || !ctype_digit($value) || (int) $value <= 0) {
            $this->notFound('TIN application not found.');
        }

        return (int) $value;
    }

    // Reads a positive id from the form or shows 404.
    private function postId(string $key): int
    {
        $value = $this->post($key);

        if ($value === '' || !ctype_digit($value) || (int) $value <= 0) {
            $this->notFound('TIN application not found.');
        }

        return (int) $value;
    }

    // Checks the applicant fields with the shared validator.
    private function validateApplicant(array $data): array
    {
        $validator = new Validator();
        $validator->check($data, [
            'full_name' => 'required|max:150',
            'address' => 'required|max:500',
            'business_name' => 'max:150',
        ]);

        return $validator->errors();
    }

    // Builds an all-unchecked checklist.
    private function emptyChecklist(array $requirements): array
    {
        $checked = [];

        foreach (array_keys($requirements) as $key) {
            $checked[$key] = false;
        }

        return $checked;
    }

    // Reads checklist checkboxes from the POST body.
    private function postedChecklist(array $requirements): array
    {
        $posted = $_POST['requirements'] ?? [];
        $checked = [];

        foreach (array_keys($requirements) as $key) {
            $checked[$key] = is_array($posted) && isset($posted[$key]) && $posted[$key] === '1';
        }

        return $checked;
    }

    // Merges a saved checklist with the current rule definitions.
    private function checkedFromSaved(array $requirements, array $saved): array
    {
        $checked = [];

        foreach (array_keys($requirements) as $key) {
            $checked[$key] = !empty($saved[$key]);
        }

        return $checked;
    }
}
