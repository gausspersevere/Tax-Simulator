<?php

require_once __DIR__ . '/../models/TaxpayerProfileModel.php';
require_once __DIR__ . '/EventLogger.php';

// Shared base for processes that change a profile and add a timeline event.
abstract class FilingProcess
{
    protected TaxpayerProfileModel $profiles;
    protected EventLogger $events;

    public function __construct(TaxpayerProfileModel $profiles, EventLogger $events)
    {
        $this->profiles = $profiles;
        $this->events = $events;
    }

    abstract public function submit(array $input): array;
}
