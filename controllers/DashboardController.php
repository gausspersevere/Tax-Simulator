<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/PersonaModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/DeadlineCalculator.php';
require_once __DIR__ . '/../services/EventLogger.php';
require_once __DIR__ . '/../services/SimClock.php';

// Shows the student persona, status, next deadline, and event timeline.
class DashboardController extends BaseController
{
    private TaxpayerProfileModel $profiles;
    private PersonaEventModel $events;
    private DeadlineCalculator $deadlines;
    private SimClock $clock;
    private TaxRules $taxRules;
    private PersonaModel $personas;

    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $this->personas = new PersonaModel();
        $this->profiles = new TaxpayerProfileModel();
        $this->events = new PersonaEventModel();
        $this->taxRules = new TaxRules();
        $this->deadlines = new DeadlineCalculator($this->taxRules);
        $this->clock = new SimClock($this->profiles, new EventLogger($this->events), $this->deadlines);
    }

    public function index(): void
    {
        $profile = $this->currentProfile();

        if ($profile === null) {
            $this->flash('info', 'Choose a persona to start your practice profile.');
            $this->redirect('index.php?r=persona/index');

            return;
        }

        $nextDeadlines = $this->deadlines->nextDeadlines(
            $profile['taxpayer_type'],
            $profile['tax_option'],
            $profile['sim_date']
        );

        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'profile' => $profile,
            'typeLabel' => $this->personas->typeLabel($profile['taxpayer_type']),
            'statusLabel' => $this->profiles->statusLabel($profile['status']),
            'taxOptionLabel' => $this->personas->taxOptionLabel($profile['taxpayer_type'], $profile['tax_option']),
            'timeline' => $this->events->recentForProfile((int) $profile['id']),
            'nextDeadlines' => $nextDeadlines,
            'verifiedOn' => $this->taxRules->verifiedOn(),
            'sources' => $this->taxRules->sources(),
        ]);
    }

    public function advance(): void
    {
        $profile = $this->currentProfile();

        if ($profile === null) {
            $this->flash('warning', 'Choose a persona before advancing the simulated date.');
            $this->redirect('index.php?r=persona/index');

            return;
        }

        $userId = $this->auth->id();
        if ($userId === null) {
            $this->flash('warning', 'Please log in first.');
            $this->redirect('index.php?r=login');

            return;
        }

        try {
            $result = $this->clock->advanceToNextDeadline(
                (int) $profile['id'],
                (int) $userId,
                $profile['taxpayer_type'],
                $profile['tax_option'],
                $profile['sim_date']
            );
        } catch (LogicException $exception) {
            $this->flash('warning', $exception->getMessage());
            $this->redirect('index.php?r=dashboard');

            return;
        }

        if (!$result['success']) {
            $this->flash('warning', $result['message']);
            $this->redirect('index.php?r=dashboard');

            return;
        }

        $this->flash('success', $result['message']);
        $this->redirect('index.php?r=dashboard');
    }
}
