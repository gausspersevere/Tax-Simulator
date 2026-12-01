<?php

require_once __DIR__ . '/../models/PersonaEventModel.php';

// Writes one timeline event for a persona profile.
class EventLogger
{
    private PersonaEventModel $events;

    public function __construct(PersonaEventModel $events)
    {
        $this->events = $events;
    }

    public function personaSelected(int $profileId, string $personaName, string $simDate): void
    {
        $this->events->log(
            $profileId,
            'persona_selected',
            'Selected persona: ' . $personaName . '.',
            $simDate
        );
    }

    public function dateAdvanced(int $profileId, string $simDate, string $details): void
    {
        $this->events->log(
            $profileId,
            'date_advanced',
            'Advanced the simulated date to ' . $details . '.',
            $simDate
        );
    }
}
