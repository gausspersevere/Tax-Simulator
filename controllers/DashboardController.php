<?php

require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../models/PersonaModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../models/TinApplicationModel.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/NoticeModel.php';
require_once __DIR__ . '/../services/TaxRules.php';
require_once __DIR__ . '/../services/DeadlineCalculator.php';
require_once __DIR__ . '/../services/EventLogger.php';
require_once __DIR__ . '/../services/SimClock.php';
require_once __DIR__ . '/../services/PenaltyCalculator.php';
require_once __DIR__ . '/../services/NoticeService.php';

// Shows the student persona, status, next deadline, and event timeline.
class DashboardController extends BaseController
{
    private TaxpayerProfileModel $profiles;
    private PersonaEventModel $events;
    private DeadlineCalculator $deadlines;
    private SimClock $clock;
    private TaxRules $taxRules;
    private PersonaModel $personas;
    private TinApplicationModel $tinApplications;
    private TaxReturnModel $taxReturns;
    private NoticeModel $notices;

    // Creates the models and services used by the dashboard.
    public function __construct(Auth $auth, Session $session)
    {
        parent::__construct($auth, $session);
        $this->personas = new PersonaModel();
        $this->tinApplications = new TinApplicationModel();
        $this->taxReturns = new TaxReturnModel();
        $this->profiles = new TaxpayerProfileModel();
        $this->events = new PersonaEventModel();
        $this->taxRules = new TaxRules();
        $this->deadlines = new DeadlineCalculator($this->taxRules);
        $this->notices = new NoticeModel();
        $noticeService = new NoticeService($this->taxReturns, $this->notices, new PenaltyCalculator($this->taxRules), new EventLogger($this->events));
        $this->clock = new SimClock($this->profiles, new EventLogger($this->events), $this->deadlines, $noticeService);
    }

    // Shows the student's status, unpaid returns, notices, and timeline.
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

        $activeTinApplication = $this->tinApplications->findActiveByProfile((int) $profile['id']);
        $tinApplicationHistory = $this->tinApplications->allForProfile((int) $profile['id']);
        if (!empty($profile['practice_tin'])) {
            $tinStatus = 'Registered';
            $tinStatusClass = 'text-bg-success';
        } elseif ($activeTinApplication !== null) {
            $tinStatus = $this->tinApplications->statusLabel($activeTinApplication['status']) . ' application';
            $tinStatusClass = $activeTinApplication['status'] === 'draft' ? 'text-bg-warning' : 'text-bg-info';
        } elseif (isset($tinApplicationHistory[0]) && $tinApplicationHistory[0]['status'] === 'rejected') {
            $tinStatus = 'Rejected - review application';
            $tinStatusClass = 'text-bg-danger';
        } else {
            $tinStatus = 'Not started';
            $tinStatusClass = 'text-bg-secondary';
        }

        $simulatedTaxYear = (int) substr((string) $profile['sim_date'], 0, 4);
        $incomeReturn = $this->taxReturns->findIncomeForYear((int) $profile['id'], $simulatedTaxYear);
        if ($incomeReturn === null) {
            $incomeTaxStatus = 'Not filed for tax year ' . $simulatedTaxYear;
            $incomeTaxStatusClass = 'text-bg-secondary';
        } else {
            $incomeTaxStatus = $this->taxReturns->statusLabel($incomeReturn['status'])
                . ' for tax year ' . $incomeReturn['tax_year'];
            $incomeTaxStatusClass = $incomeReturn['status'] === 'paid'
                ? 'text-bg-success'
                : ($incomeReturn['status'] === 'filed' ? 'text-bg-primary' : 'text-bg-warning');
        }

        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'profile' => $profile,
            'typeLabel' => $this->personas->typeLabel($profile['taxpayer_type']),
            'tinStatus' => $tinStatus,
            'tinStatusClass' => $tinStatusClass,
            'incomeTaxStatus' => $incomeTaxStatus,
            'incomeTaxStatusClass' => $incomeTaxStatusClass,
            'taxOptionLabel' => $this->personas->taxOptionLabel($profile['taxpayer_type'], $profile['tax_option']),
            'timeline' => $this->events->recentForProfile((int) $profile['id']),
            'nextDeadlines' => $nextDeadlines,
            'verifiedOn' => $this->taxRules->verifiedOn(),
            'sources' => $this->taxRules->sources(),
            'openNotices' => $this->notices->openForProfile((int) $profile['id']),
            'unpaidReturns' => $this->taxReturns->unpaidForProfile((int) $profile['id']),
        ]);
    }

    // Advances the simulated date and creates overdue notices atomically.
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
                $profile['sim_date'],
                (float) $profile['annual_gross_income']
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
