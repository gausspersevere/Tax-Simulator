<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Database access for TIN applications.
class TinApplicationModel extends BaseModel
{
    public function tableName(): string
    {
        return 'tin_applications';
    }

    // Finds the one draft or submitted application allowed per profile.
    public function findActiveByProfile(int $profileId): ?array
    {
        $sql = 'SELECT * FROM "tin_applications"
                WHERE profile_id = ? AND status IN (\'draft\', \'submitted\')
                ORDER BY id DESC
                LIMIT 1';

        return $this->fetchOne($sql, [$profileId]);
    }

    // Returns every application for one profile, newest first.
    public function allForProfile(int $profileId): array
    {
        $sql = 'SELECT * FROM "tin_applications"
                WHERE profile_id = ?
                ORDER BY id DESC';

        return $this->fetchAll($sql, [$profileId]);
    }

    // Updates one draft owned by the profile.
    public function updateDraft(int $id, int $profileId, array $data): bool
    {
        $sql = 'UPDATE "tin_applications"
                SET full_name = ?, address = ?, business_name = ?, requirements = ?, form_data = ?, updated_at = NOW()
                WHERE id = ? AND profile_id = ? AND status = \'draft\'';

        $params = [
            $data['full_name'],
            $data['address'],
            $data['business_name'],
            $data['requirements'],
            $data['form_data'],
            $id,
            $profileId,
        ];

        return $this->execute($sql, $params) > 0;
    }

    // Deletes one draft owned by the profile.
    public function deleteDraft(int $id, int $profileId): bool
    {
        $sql = 'DELETE FROM "tin_applications"
                WHERE id = ? AND profile_id = ? AND status = \'draft\'';

        return $this->execute($sql, [$id, $profileId]) > 0;
    }

    // Approves one draft and saves the issued Practice TIN.
    public function approve(int $id, int $profileId, string $tin, string $simDate): bool
    {
        $sql = 'UPDATE "tin_applications"
                SET status = \'approved\',
                    submitted_sim_date = ?,
                    approved_sim_date = ?,
                    issued_tin = ?,
                    updated_at = NOW()
                WHERE id = ? AND profile_id = ? AND status = \'draft\'';

        return $this->execute($sql, [$simDate, $simDate, $tin, $id, $profileId]) > 0;
    }

    // Turns the JSONB checklist into a normal PHP array.
    public function requirementsArray(array $application): array
    {
        $decoded = json_decode((string) ($application['requirements'] ?? '{}'), true);
        return is_array($decoded) ? $decoded : [];
    }

    // Turns the JSONB Form 1901/1902 answers into a normal PHP array.
    public function formDataArray(array $application): array
    {
        $decoded = json_decode((string) ($application['form_data'] ?? '{}'), true);
        return is_array($decoded) ? $decoded : [];
    }

    public function statusLabel(string $status): string
    {
        $labels = [
            'draft' => 'Draft',
            'submitted' => 'Submitted',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ];

        return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}
