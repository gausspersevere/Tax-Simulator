<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/../models/TaxReturnModel.php';
require_once __DIR__ . '/EventLogger.php';
require_once __DIR__ . '/DeadlineCalculator.php';
require_once __DIR__ . '/NoticeService.php';

// Advances a profile's simulated date to the next verified deadline and logs it.
class SimClock
{
    private TaxpayerProfileModel $profiles;
    private EventLogger $events;
    private DeadlineCalculator $deadlines;
    private TaxReturnModel $taxReturns;
    private ?NoticeService $notices;

    // Receives the profile, event, deadline, return, and optional notice services.
    public function __construct(
        TaxpayerProfileModel $profiles,
        EventLogger $events,
        DeadlineCalculator $deadlines,
        TaxReturnModel $taxReturns,
        ?NoticeService $notices = null
    ) {
        $this->profiles = $profiles;
        $this->events = $events;
        $this->deadlines = $deadlines;
        $this->taxReturns = $taxReturns;
        $this->notices = $notices;
    }

    // Advances one profile and creates any overdue notices in the same transaction.
    public function advanceToNextDeadline(
        int $profileId,
        int $userId,
        string $taxpayerType,
        ?string $taxOption,
        string $currentSimDate,
        float $grossSales = 0
    ): array {
        if (!$this->taxReturns->hasFiledIncomeReturn($profileId)) {
            throw new LogicException('File at least one income tax practice return before fast-forwarding the simulated date.');
        }

        $nextDeadlines = $this->deadlines->nextDeadlines($taxpayerType, $taxOption, $currentSimDate);

        if (count($nextDeadlines) === 0) {
            throw new LogicException('There is no next verified deadline to advance to.');
        }

        $deadlineDate = new DateTimeImmutable($nextDeadlines[0]['due_date']);
        $targetDate = $deadlineDate->modify('+1 day')->format('Y-m-d');
        $details = 'Advanced the simulated date past ' . $nextDeadlines[0]['due_date_text'] . ' for '
            . $this->deadlines->summary($nextDeadlines) . '.';

        Database::begin();
        try {
            $updated = $this->profiles->updateSimDateOwned($profileId, $userId, $targetDate);
            if (!$updated) {
                Database::rollback();

                return [
                    'success' => false,
                    'deadlines' => $nextDeadlines,
                    'message' => 'The simulated date could not be advanced because the profile was not found.',
                ];
            }

            $this->events->dateAdvanced($profileId, $targetDate, $details);
            if ($this->notices !== null) {
                $this->notices->createOverdueNotices($profileId, $targetDate, $taxpayerType, $grossSales);
            }
            Database::commit();

            return [
                'success' => true,
                'deadlines' => $nextDeadlines,
                'message' => 'Simulated date advanced past ' . $this->deadlines->summary($nextDeadlines) . '.',
            ];
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }
    }
}
