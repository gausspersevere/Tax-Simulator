<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/FilingProcess.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../services/FreelancerTaxCalculator.php';
require_once __DIR__ . '/../services/PercentageTaxCalculator.php';

// Saves a self-employed income or percentage tax return atomically.
class FreelancerTaxReturnProcess extends FilingProcess
{
    private TaxReturnModel $returns;
    private FreelancerTaxCalculator $incomeCalculator;
    private PercentageTaxCalculator $percentageCalculator;

    public function __construct(TaxReturnModel $returns, TaxpayerProfileModel $profiles, EventLogger $events, FreelancerTaxCalculator $incomeCalculator, PercentageTaxCalculator $percentageCalculator)
    {
        parent::__construct($profiles, $events);
        $this->returns = $returns;
        $this->incomeCalculator = $incomeCalculator;
        $this->percentageCalculator = $percentageCalculator;
    }

    // Inserts the return and timeline event in one transaction.
    public function submit(array $input): array
    {
        $profileId = (int) $input['profile_id'];
        $year = (int) $input['tax_year'];
        $quarter = (int) $input['quarter'];
        $form = (string) $input['form_type'];
        if ($this->returns->findPracticeForm($profileId, $year, $quarter, $form) !== null) {
            return ['success' => false, 'message' => 'That practice return is already filed.'];
        }
        $isPercentage = $form === '2551Q';
        $result = $isPercentage ? $this->percentageCalculator->computeTax($input) : $this->incomeCalculator->computeTax($input);
        if ($isPercentage) { $result['amount_payable'] = $result['tax_due']; }
        $period = $quarter === 0 ? 'annual' : 'quarterly';
        Database::begin();
        try {
            $id = $this->returns->fileFreelancerReturn($profileId, $year, $quarter, $period, $form, $isPercentage ? 'percentage' : 'income', (string) ($input['tax_option'] ?? 'graduated'), $result, (string) $input['due_date'], (string) $input['sim_date']);
            $this->profiles->markTaxFiled($profileId);
            $this->events->freelancerTaxFiled($profileId, $form, $year, $quarter, (float) $result['amount_payable'], (string) $input['sim_date']);
            Database::commit();
            return ['success' => true, 'id' => $id, 'result' => $result, 'message' => 'Self-employed practice return filed.'];
        } catch (Throwable $exception) {
            Database::rollback();
            throw $exception;
        }
    }
}
