<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/NoticeModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/EventLogger.php';
require_once __DIR__ . '/FilingProcess.php';
require_once __DIR__ . '/PenaltyCalculator.php';

// Records a full practice payment and updates its related profile state.
class PaymentProcess extends FilingProcess
{
    private PaymentModel $payments;
    private TaxReturnModel $returns;
    private NoticeModel $notices;
    private PenaltyCalculator $penalties;

    // Receives all models and services needed to complete a payment.
    public function __construct(PaymentModel $payments, TaxReturnModel $returns, NoticeModel $notices, TaxpayerProfileModel $profiles, EventLogger $events, PenaltyCalculator $penalties)
    {
        parent::__construct($profiles, $events);
        $this->payments = $payments;
        $this->returns = $returns;
        $this->notices = $notices;
        $this->penalties = $penalties;
    }

    // Saves the payment, marks the return paid, resolves notices, and logs the action.
    public function submit(array $input): array
    {
        $profileId = (int) $input['profile_id'];
        $returnId = (int) $input['return_id'];
        $return = $this->returns->findOwned($returnId, $profileId);
        if ($return === null) {
            return ['success' => false, 'message' => 'The tax return was not found.'];
        }
        if ($return['status'] !== 'filed' || (float) $return['amount_payable'] <= 0) {
            return ['success' => false, 'message' => 'This return does not have an unpaid balance.'];
        }

        $penalty = $this->penalties->calculate((float) $return['amount_payable'], (string) $return['due_date'], (string) $input['sim_date'], (string) $input['taxpayer_type'], (float) $input['gross_sales']);
        $amounts = ['principal_amount' => $penalty['unpaid_tax'], 'surcharge_amount' => $penalty['surcharge_amount'], 'total_amount' => $penalty['total_due']];
        $reference = 'SIM-PAY-' . (string) random_int(10000000, 99999999);

        Database::begin();
        try {
            $paymentId = $this->payments->createForReturn($profileId, $returnId, $amounts, (string) $input['sim_date'], (string) $input['method'], $reference);
            if (!$this->returns->markPaidOwned($returnId, $profileId)) {
                throw new RuntimeException('The return could not be marked as paid.');
            }
            $this->notices->resolveForReturn($profileId, $returnId, (string) $input['sim_date']);
            if (count($this->returns->unpaidForProfile($profileId)) === 0) {
                $this->profiles->markTaxPaid($profileId);
            }
            $this->events->paymentCompleted($profileId, $reference, (float) $amounts['total_amount'], (string) $input['sim_date']);
            Database::commit();
            return ['success' => true, 'payment_id' => $paymentId, 'reference' => $reference, 'amounts' => $amounts, 'message' => 'Practice payment completed. No money was transferred.'];
        } catch (Throwable $exception) {
            Database::rollback();
            throw $exception;
        }
    }
}
