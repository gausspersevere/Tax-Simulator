<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/../models/PersonaEventModel.php';
require_once __DIR__ . '/EventLogger.php';
require_once __DIR__ . '/DeadlineCalculator.php';

// Advances a profile's simulated date to the next verified deadline and logs it.
class SimClock
{
    private TaxpayerProfileModel $profiles;
    private EventLogger $events;
    private DeadlineCalculator $deadlines;

    public function __construct(TaxpayerProfileModel $profiles, EventLogger $events, DeadlineCalculator $deadlines)
    {
        $this->profiles = $profiles;
        $this->events = $events;
        $this->deadlines = $deadlines;
    }

    public function advanceToNextDeadline(
        int $profileId,
        int $userId,
        string $taxpayerType,
        ?string $taxOption,
        string $currentSimDate
    ): array {
        $nextDeadlines = $this->deadlines->nextDeadlines($taxpayerType, $taxOption, $currentSimDate);

        if (count($nextDeadlines) === 0) {
            throw new LogicException('There is no next verified deadline to advance to.');
        }

        $targetDate = $nextDeadlines[0]['due_date'];
        $details = 'Advanced the simulated date to ' . $nextDeadlines[0]['due_date_text'] . ' for '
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
            Database::commit();

            return [
                'success' => true,
                'deadlines' => $nextDeadlines,
                'message' => 'Simulated date advanced to ' . $this->deadlines->summary($nextDeadlines) . '.',
            ];
        } catch (Throwable $exception) {
            Database::rollback();

            throw $exception;
        }
    }
}
