<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/FilingProcess.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../services/FreelancerTaxCalculator.php';
require_once __DIR__ . '/../services/PercentageTaxCalculator.php';
require_once __DIR__ . '/PenaltyCalculator.php';
require_once __DIR__ . '/NoticeService.php';

// Saves a self-employed income or percentage tax return atomically.
class FreelancerTaxReturnProcess extends FilingProcess
{
    private TaxReturnModel $returns;
    private FreelancerTaxCalculator $incomeCalculator;
    private PercentageTaxCalculator $percentageCalculator;
    private PenaltyCalculator $penalties;
    private NoticeService $notices;

    // Receives the models and services used to file and assess a return.
    public function __construct(TaxReturnModel $returns, TaxpayerProfileModel $profiles, EventLogger $events, FreelancerTaxCalculator $incomeCalculator, PercentageTaxCalculator $percentageCalculator, PenaltyCalculator $penalties, NoticeService $notices)
    {
        parent::__construct($profiles, $events);
        $this->returns = $returns;
        $this->incomeCalculator = $incomeCalculator;
        $this->percentageCalculator = $percentageCalculator;
        $this->penalties = $penalties;
        $this->notices = $notices;
    }

    // Inserts the return and timeline event in one transaction.
    public function submit(array $input): array
    {
        $profileId = (int) $input['profile_id'];
        $profile = $this->profiles->find($profileId);
        if ($profile === null || empty($profile['practice_tin'])) {
            return ['success' => false, 'message' => 'Complete TIN registration and receive a Practice TIN before filing a tax return.'];
        }
        $year = (int) $input['tax_year'];
        $quarter = (int) $input['quarter'];
        $form = (string) $input['form_type'];
        if ($this->returns->findPracticeForm($profileId, $year, $quarter, $form) !== null) {
            return ['success' => false, 'message' => 'That practice return is already filed.'];
        }
        $isPercentage = $form === '2551Q';
        $result = $isPercentage ? $this->percentageCalculator->computeTax($input) : $this->incomeCalculator->computeTax($input);
        if ($isPercentage) { $result['amount_payable'] = $result['tax_due']; }
        $dueDate = (string) $input['due_date'];
        $taxpayerType = (string) $input['taxpayer_type'];
        $grossSales = (float) $input['gross_sales'];
        $penalty = $this->penalties->calculate((float) $result['amount_payable'], $dueDate, (string) $input['sim_date'], $taxpayerType, $grossSales);
        $period = $quarter === 0 ? 'annual' : 'quarterly';
        Database::begin();
        try {
            $id = $this->returns->fileFreelancerReturn($profileId, $year, $quarter, $period, $form, $isPercentage ? 'percentage' : 'income', (string) ($input['tax_option'] ?? 'graduated'), $result, $dueDate, (string) $input['sim_date']);
            $this->profiles->markTaxFiled($profileId);
            $this->events->freelancerTaxFiled($profileId, $form, $year, $quarter, (float) $result['amount_payable'], (string) $input['sim_date'], (float) $penalty['surcharge_amount']);
            $this->notices->createOverdueNotices($profileId, (string) $input['sim_date'], $taxpayerType, $grossSales);
            Database::commit();
            return ['success' => true, 'id' => $id, 'result' => $result, 'message' => 'Self-employed practice return filed.'];
        } catch (Throwable $exception) {
            Database::rollback();
            throw $exception;
        }
    }
}
