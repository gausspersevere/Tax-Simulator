<?php

require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/../models/NoticeModel.php';
require_once __DIR__ . '/PenaltyCalculator.php';
require_once __DIR__ . '/EventLogger.php';

// Creates one notice for each overdue return with an unpaid balance.
class NoticeService
{
    private TaxReturnModel $returns;
    private NoticeModel $notices;
    private PenaltyCalculator $penalties;
    private EventLogger $events;

    // Receives the models and services used to find and record overdue notices.
    public function __construct(TaxReturnModel $returns, NoticeModel $notices, PenaltyCalculator $penalties, EventLogger $events)
    {
        $this->returns = $returns;
        $this->notices = $notices;
        $this->penalties = $penalties;
        $this->events = $events;
    }

    // Creates missing notices; the caller includes this work in its transaction.
    public function createOverdueNotices(int $profileId, string $simDate, string $taxpayerType, float $grossSales): int
    {
        $created = 0;
        foreach ($this->returns->unpaidForProfile($profileId) as $return) {
            if ($simDate <= (string) $return['due_date'] || $this->notices->findForReturn($profileId, (int) $return['id']) !== null) {
                continue;
            }
            $penalty = $this->penalties->calculate((float) $return['amount_payable'], (string) $return['due_date'], $simDate, $taxpayerType, $grossSales);
            $message = 'This practice return is past its due date. Unpaid tax: PHP ' . number_format($penalty['unpaid_tax'], 2)
                . '; late surcharge: PHP ' . number_format($penalty['surcharge_amount'], 2)
                . '. Interest and compromise penalties are not calculated in this simulator.';
            $this->notices->createForReturn($profileId, (int) $return['id'], 'Overdue tax return', $message, (string) $return['due_date'], $simDate);
            $this->events->noticeCreated($profileId, (string) $return['form_type'], (string) $return['due_date'], $simDate);
            $created++;
        }
        return $created;
    }
}
