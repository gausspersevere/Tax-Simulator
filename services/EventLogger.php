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
            $details,
            $simDate
        );
    }

    public function tinDraftCreated(int $profileId, string $formType, string $simDate): void
    {
        $this->events->log(
            $profileId,
            'tin_draft_created',
            'Started a TIN application draft using BIR Form ' . $formType . '.',
            $simDate
        );
    }

    public function tinDraftUpdated(int $profileId, string $formType, string $simDate): void
    {
        $this->events->log(
            $profileId,
            'tin_draft_updated',
            'Updated the TIN application draft using BIR Form ' . $formType . '.',
            $simDate
        );
    }

    public function tinDraftDeleted(int $profileId, string $formType, string $simDate): void
    {
        $this->events->log(
            $profileId,
            'tin_draft_deleted',
            'Deleted the TIN application draft using BIR Form ' . $formType . '.',
            $simDate
        );
    }

    public function tinSubmitted(int $profileId, string $formType, string $simDate): void
    {
        $this->events->log(
            $profileId,
            'tin_submitted',
            'Submitted the TIN application using BIR Form ' . $formType . ' with a complete checklist.',
            $simDate
        );
    }

    public function tinApproved(int $profileId, string $tin, string $simDate): void
    {
        $this->events->log(
            $profileId,
            'tin_approved',
            'TIN application approved. Practice TIN ' . $tin . ' issued.',
            $simDate
        );
    }
}
