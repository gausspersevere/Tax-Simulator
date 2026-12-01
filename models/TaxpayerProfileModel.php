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

    public function deleteForUser(int $userId): bool
    {
        $sql = 'DELETE FROM "taxpayer_profiles" WHERE user_id = ?';
        return $this->execute($sql, [$userId]) > 0;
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
