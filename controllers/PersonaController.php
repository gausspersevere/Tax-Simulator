<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../models/PersonaModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../services/EventLogger.php';

// Lets a student choose, change, or reset their practice persona.
class PersonaController extends BaseController
{
    private PersonaModel $personas;
    private TaxpayerProfileModel $profiles;
    private EventLogger $events;

    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $this->personas = new PersonaModel();
        $this->profiles = new TaxpayerProfileModel();
        $this->events = new EventLogger(new PersonaEventModel());
    }

    public function index(): void
    {
        $this->renderPersonaPicker([]);
    }

    public function select(): void
    {
        $validator = new Validator();
        $personaId = $this->post('persona_id');
        $validator->check(['persona_id' => $personaId], ['persona_id' => 'required|integer']);
        $errors = $validator->errors();

        $persona = null;
        if (count($errors) === 0) {
            $persona = $this->personas->findActive((int) $personaId);
            if ($persona === null) {
                $errors['persona_id'] = 'Choose one of the available personas.';
            }
        }

        if (count($errors) > 0) {
            $this->renderPersonaPicker($errors);

            return;
        }

        $userId = (int) $this->auth->id();
        $current = $this->profiles->findByUserId($userId);
        $personaIdValue = (int) $persona['id'];

        if ($current !== null && (int) $current['persona_id'] === $personaIdValue) {
            $this->flash('info', 'That persona is already selected.');
            $this->redirect('index.php?r=dashboard');

            return;
        }

        $taxOption = $persona['default_tax_option'];
        if ($taxOption !== 'graduated' && $taxOption !== 'eight_percent') {
            $taxOption = null;
        }

        $profileId = null;
        Database::begin();
        try {
            if ($current === null) {
                $profileId = $this->profiles->createForUser($userId, $personaIdValue, $taxOption, $persona['start_sim_date']);
                $this->events->personaSelected($profileId, $persona['name'], $persona['start_sim_date']);
            } else if ($this->profiles->deleteForUser($userId)) {
                $profileId = $this->profiles->createForUser($userId, $personaIdValue, $taxOption, $persona['start_sim_date']);
                $this->events->personaSelected($profileId, $persona['name'], $persona['start_sim_date']);
            }

            Database::commit();
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }

        if ($profileId === null) {
            $this->flash('warning', 'The persona could not be saved. Please try again.');
            $this->redirect('index.php?r=persona/index');

            return;
        }

        $this->auth->setProfileId($profileId);

        if ($current !== null) {
            $this->flash('success', 'Persona changed to ' . $persona['name'] . '. The old profile and timeline were removed.');
        } else {
            $this->flash('success', 'Persona selected: ' . $persona['name'] . '.');
        }

        $this->redirect('index.php?r=dashboard');
    }

    public function reset(): void
    {
        $userId = (int) $this->auth->id();
        $current = $this->profiles->findByUserId($userId);

        if ($current === null) {
            $this->flash('info', 'There is no persona to remove.');
            $this->redirect('index.php?r=persona/index');

            return;
        }

        Database::begin();
        try {
            $deleted = $this->profiles->deleteForUser($userId);
            Database::commit();
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }

        if (!$deleted) {
            $this->flash('warning', 'The persona could not be removed. Please try again.');
            $this->redirect('index.php?r=persona/index');

            return;
        }

        $this->auth->setProfileId(null);
        $this->flash('success', 'Your persona and timeline were removed. Choose a new persona to start again.');

        $this->redirect('index.php?r=persona/index');
    }

    private function renderPersonaPicker(array $errors): void
    {
        $personas = $this->personas->active();
        foreach ($personas as $index => $persona) {
            $personas[$index]['type_label'] = $this->personas->typeLabel($persona['taxpayer_type']);
            $personas[$index]['tax_option_label'] = $this->personas->taxOptionLabel(
                $persona['taxpayer_type'],
                $persona['default_tax_option']
            );
        }

        $this->render('persona/index', [
            'title' => 'Choose a persona',
            'personas' => $personas,
            'currentProfile' => $this->currentProfile(),
            'errors' => $errors,
        ]);
    }
}
