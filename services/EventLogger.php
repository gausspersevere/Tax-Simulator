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

    // Adds the filed annual return to the persona timeline.
    public function taxReturnFiled(int $profileId, int $taxYear, float $amount, string $simDate): void
    {
        $label = $amount < 0 ? 'overpayment' : 'amount payable';
        $this->events->log($profileId, 'tax_return_filed', 'Filed the employee practice return for tax year ' . $taxYear . '; ' . $label . ': PHP ' . number_format(abs($amount), 2) . '.', $simDate);
    }

    // Adds a self-employed tax return to the persona timeline.
    public function freelancerTaxFiled(int $profileId, string $form, int $taxYear, int $quarter, float $amount, string $simDate): void
    {
        $period = $quarter === 0 ? 'annual' : 'Q' . $quarter;
        $this->events->log($profileId, 'tax_return_filed', 'Filed self-employed Form ' . $form . ' for ' . $period . ' ' . $taxYear . '; amount payable: PHP ' . number_format($amount, 2) . '.', $simDate);
    }

    // Records a self-employed tax option selection.
    public function taxOptionSelected(int $profileId, string $option, int $taxYear, string $simDate): void
    {
        $label = $option === 'eight_percent' ? '8% option' : 'graduated rates';
        $this->events->log($profileId, 'tax_option_selected', 'Selected ' . $label . ' for tax year ' . $taxYear . '.', $simDate);
    }
}
