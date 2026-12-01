<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Database access for the persona timeline.
class PersonaEventModel extends BaseModel
{
    public function tableName(): string
    {
        return 'persona_events';
    }

    public function log(int $profileId, string $eventType, string $details, string $simDate): int
    {
        return $this->insert([
            'profile_id' => $profileId,
            'event_type' => $eventType,
            'details' => $details,
            'sim_date' => $simDate,
        ]);
    }

    public function recentForProfile(int $profileId): array
    {
        $sql = 'SELECT * FROM "persona_events"
                WHERE profile_id = ?
                ORDER BY sim_date DESC, id DESC
                LIMIT 20';

        return $this->fetchAll($sql, [$profileId]);
    }
}
