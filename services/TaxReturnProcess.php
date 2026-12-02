<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/EventLogger.php';
require_once __DIR__ . '/FilingProcess.php';
require_once __DIR__ . '/EmployeeTaxCalculator.php';

// Calculates and files an employee's annual practice return.
class TaxReturnProcess extends FilingProcess
{
    private TaxReturnModel $returns;
    private EmployeeTaxCalculator $calculator;

    // Receives the models and calculator used during filing.
    public function __construct(TaxReturnModel $returns, TaxpayerProfileModel $profiles, EventLogger $events, EmployeeTaxCalculator $calculator)
    {
        parent::__construct($profiles, $events);
        $this->returns = $returns;
        $this->calculator = $calculator;
    }

    // Saves the return, profile status, and timeline event together.
    public function submit(array $input): array
    {
        $profileId = (int) $input['profile_id'];
        $year = (int) $input['tax_year'];
        $result = $this->calculator->computeTax($input);

        if ($this->returns->findForYear($profileId, $year, '1700') !== null) {
            return ['success' => false, 'message' => 'A Form 1700 practice return already exists for this tax year.'];
        }

        Database::begin();
        try {
            $this->returns->fileEmployeeReturn($profileId, $year, $result, ($year + 1) . '-04-15', $input['sim_date']);
            $this->profiles->markTaxFiled($profileId);
            $this->events->taxReturnFiled($profileId, $year, $result['amount_payable'], $input['sim_date']);
            Database::commit();
            return ['success' => true, 'message' => 'Employee practice return filed.', 'result' => $result];
        } catch (Throwable $exception) {
            Database::rollback();
            if ($exception instanceof PDOException && $this->returns->findForYear($profileId, $year, '1700') !== null) {
                return ['success' => false, 'message' => 'A Form 1700 practice return already exists for this tax year.'];
            }
            throw $exception;
        }
    }
}
