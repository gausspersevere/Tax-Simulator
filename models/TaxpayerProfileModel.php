<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Database access for a student's one taxpayer profile.
class TaxpayerProfileModel extends BaseModel
{
    public function tableName(): string
    {
        return 'taxpayer_profiles';
    }

    public function findByUserId(int $userId): ?array
    {
        $sql = 'SELECT * FROM "taxpayer_profiles" WHERE user_id = ? LIMIT 1';
        return $this->fetchOne($sql, [$userId]);
    }

    public function findOwnedByUser(int $profileId, int $userId): ?array
    {
        $sql = 'SELECT * FROM "taxpayer_profiles" WHERE id = ? AND user_id = ? LIMIT 1';
        return $this->fetchOne($sql, [$profileId, $userId]);
    }

    public function findWithPersonaByUserId(int $userId): ?array
    {
        $sql = 'SELECT tp.*,
                       p.slug AS persona_slug,
                       p.name AS persona_name,
                       p.taxpayer_type,
                       p.description AS persona_description,
                       p.address AS persona_address,
                       p.business_name,
                       p.annual_gross_income,
                       p.annual_expenses,
                       p.annual_contributions,
                       p.annual_tax_withheld,
                       p.thirteenth_month,
                       p.is_vat_registered,
                       p.default_tax_option,
                       p.start_sim_date AS persona_start_sim_date
                FROM "taxpayer_profiles" tp
                JOIN "personas" p ON p.id = tp.persona_id
                WHERE tp.user_id = ?
                LIMIT 1';

        return $this->fetchOne($sql, [$userId]);
    }

    public function createForUser(int $userId, int $personaId, ?string $taxOption, string $simDate): int
    {
        return $this->insert([
            'user_id' => $userId,
            'persona_id' => $personaId,
            'tax_option' => $taxOption,
            'sim_date' => $simDate,
        ]);
    }

    public function updateSimDateOwned(int $profileId, int $userId, string $simDate): bool
    {
        $sql = 'UPDATE "taxpayer_profiles"
                SET sim_date = ?, updated_at = NOW()
                WHERE id = ? AND user_id = ?';

        return $this->execute($sql, [$simDate, $profileId, $userId]) > 0;
    }

    // Resets tax state while keeping any existing TIN status intact.
    public function resetTaxPracticeOwned(int $profileId, int $userId, string $simDate, ?string $taxOption): bool
    {
        $sql = 'UPDATE "taxpayer_profiles"
                SET sim_date = ?, tax_option = ?,
                    status = CASE WHEN practice_tin IS NOT NULL THEN \'tin_registered\' ELSE status END,
                    updated_at = NOW()
                WHERE id = ? AND user_id = ?';
        return $this->execute($sql, [$simDate, $taxOption, $profileId, $userId]) > 0;
    }

    // Saves a self-employed tax option for the owned profile.
    public function updateTaxOptionOwned(int $profileId, int $userId, string $option): bool
    {
        return $this->execute('UPDATE "taxpayer_profiles" SET tax_option = ?, updated_at = NOW() WHERE id = ? AND user_id = ?', [$option, $profileId, $userId]) > 0;
    }

    public function deleteForUser(int $userId): bool
    {
        $sql = 'DELETE FROM "taxpayer_profiles" WHERE user_id = ?';
        return $this->execute($sql, [$userId]) > 0;
    }

    // Marks a profile as having a TIN application in progress.
    public function markTinPending(int $profileId): bool
    {
        $sql = 'UPDATE "taxpayer_profiles"
                SET status = \'tin_pending\', updated_at = NOW()
                WHERE id = ? AND practice_tin IS NULL';

        return $this->execute($sql, [$profileId]) > 0;
    }

    // Removes the pending marker when a draft is deleted.
    public function clearTinPending(int $profileId): bool
    {
        $sql = 'UPDATE "taxpayer_profiles"
                SET status = \'no_tin\', updated_at = NOW()
                WHERE id = ? AND practice_tin IS NULL AND status = \'tin_pending\'';

        return $this->execute($sql, [$profileId]) > 0;
    }

    // Saves the issued Practice TIN and marks the profile as registered.
    public function markTinRegistered(int $profileId, string $tin): bool
    {
        $sql = 'UPDATE "taxpayer_profiles"
                SET practice_tin = ?, status = \'tin_registered\', updated_at = NOW()
                WHERE id = ? AND practice_tin IS NULL';

        return $this->execute($sql, [$tin, $profileId]) > 0;
    }

    // Marks the profile after an annual return is filed.
    public function markTaxFiled(int $profileId): bool
    {
        return $this->execute('UPDATE "taxpayer_profiles" SET status = \'tax_filed\', updated_at = NOW() WHERE id = ?', [$profileId]) > 0;
    }

    // Marks a profile after a practice tax payment is completed.
    public function markTaxPaid(int $profileId): bool
    {
        return $this->execute('UPDATE "taxpayer_profiles" SET status = ?, updated_at = NOW() WHERE id = ?', ['tax_paid', $profileId]) > 0;
    }

    // Checks whether a Practice TIN is already used.
    public function tinExists(string $tin): bool
    {
        $sql = 'SELECT 1 FROM "taxpayer_profiles" WHERE practice_tin = ? LIMIT 1';
        return $this->fetchOne($sql, [$tin]) !== null;
    }

    public function statusLabel(string $status): string
    {
        $labels = [
            'no_tin' => 'No TIN yet',
            'tin_pending' => 'TIN application pending',
            'tin_registered' => 'TIN registered',
            'tax_filed' => 'Tax return filed',
            'tax_paid' => 'Tax paid',
            'delinquent' => 'Delinquent',
        ];

        return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}
