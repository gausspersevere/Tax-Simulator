<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/EventLogger.php';
require_once __DIR__ . '/FilingProcess.php';
require_once __DIR__ . '/EmployeeTaxCalculator.php';
require_once __DIR__ . '/PenaltyCalculator.php';
require_once __DIR__ . '/NoticeService.php';

// Calculates and files an employee's annual practice return.
class TaxReturnProcess extends FilingProcess
{
    private TaxReturnModel $returns;
    private EmployeeTaxCalculator $calculator;
    private PenaltyCalculator $penalties;
    private NoticeService $notices;

    // Receives the models and calculator used during filing.
    public function __construct(TaxReturnModel $returns, TaxpayerProfileModel $profiles, EventLogger $events, EmployeeTaxCalculator $calculator, PenaltyCalculator $penalties, NoticeService $notices)
    {
        parent::__construct($profiles, $events);
        $this->returns = $returns;
        $this->calculator = $calculator;
        $this->penalties = $penalties;
        $this->notices = $notices;
    }

    // Saves the return, profile status, and timeline event together.
    public function submit(array $input): array
    {
        $profileId = (int) $input['profile_id'];
        $profile = $this->profiles->find($profileId);
        if ($profile === null || empty($profile['practice_tin'])) {
            return ['success' => false, 'message' => 'Complete TIN registration and receive a Practice TIN before filing a tax return.'];
        }
        $year = (int) $input['tax_year'];
        $result = $this->calculator->computeTax($input);
        $dueDate = ($year + 1) . '-04-15';
        $penalty = $this->penalties->calculate((float) $result['amount_payable'], $dueDate, (string) $input['sim_date'], 'employee', 0);

        if ($this->returns->findForYear($profileId, $year, '1700') !== null) {
            return ['success' => false, 'message' => 'A Form 1700 practice return already exists for this tax year.'];
        }

        Database::begin();
        try {
            $this->returns->fileEmployeeReturn($profileId, $year, $result, $dueDate, $input['sim_date']);
            $this->profiles->markTaxFiled($profileId);
            $this->events->taxReturnFiled($profileId, $year, $result['amount_payable'], $input['sim_date'], (float) $penalty['surcharge_amount']);
            $this->notices->createOverdueNotices($profileId, (string) $input['sim_date'], 'employee', 0);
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
