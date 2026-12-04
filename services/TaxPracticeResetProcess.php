<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../models/NoticeModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/EventLogger.php';

// Clears tax practice activity while preserving the selected persona and TIN records.
class TaxPracticeResetProcess
{
    private TaxReturnModel $returns;
    private PaymentModel $payments;
    private NoticeModel $notices;
    private PersonaEventModel $events;
    private TaxpayerProfileModel $profiles;
    private EventLogger $eventLogger;

    // Receives the models used to reset tax practice data atomically.
    public function __construct(TaxReturnModel $returns, PaymentModel $payments, NoticeModel $notices, PersonaEventModel $events, TaxpayerProfileModel $profiles, EventLogger $eventLogger)
    {
        $this->returns = $returns;
        $this->payments = $payments;
        $this->notices = $notices;
        $this->events = $events;
        $this->profiles = $profiles;
        $this->eventLogger = $eventLogger;
    }

    // Deletes tax records, restores the starting date and default option, and keeps TIN data.
    public function reset(int $profileId, int $userId, string $startDate, ?string $defaultTaxOption): bool
    {
        Database::begin();
        try {
            if ($this->profiles->findOwnedByUser($profileId, $userId) === null) {
                throw new RuntimeException('The practice profile could not be found.');
            }
            $this->payments->deleteForTaxPractice($profileId);
            $this->notices->deleteForTaxPractice($profileId);
            $this->returns->deleteTaxPracticeForProfile($profileId);
            $this->events->deleteTaxPracticeEvents($profileId);
            $updated = $this->profiles->resetTaxPracticeOwned($profileId, $userId, $startDate, $defaultTaxOption);
            if (!$updated) {
                throw new RuntimeException('The practice profile could not be reset.');
            }
            $this->eventLogger->taxPracticeReset($profileId, $startDate);
            Database::commit();
            return true;
        } catch (Throwable $exception) {
            Database::rollback();
            throw $exception;
        }
    }
}
