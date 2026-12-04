<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Reads and writes practice payments owned by one student profile.
class PaymentModel extends BaseModel
{
    // Names the table used by this model.
    public function tableName(): string
    {
        return 'payments';
    }

    // Lists payments belonging to the profile.
    public function allForProfile(int $profileId): array
    {
        return $this->fetchAll('SELECT * FROM "payments" WHERE profile_id = ? ORDER BY id DESC', [$profileId]);
    }

    // Lists the payments for one owned tax return.
    public function forReturn(int $returnId, int $profileId): array
    {
        return $this->fetchAll('SELECT * FROM "payments" WHERE tax_return_id = ? AND profile_id = ? ORDER BY id DESC', [$returnId, $profileId]);
    }

    // Finds a payment owned by the profile.
    public function findOwnedPayment(int $paymentId, int $profileId): ?array
    {
        return $this->fetchOne('SELECT * FROM "payments" WHERE id = ? AND profile_id = ? LIMIT 1', [$paymentId, $profileId]);
    }

    // Deletes payment history attached to this profile's tax returns.
    public function deleteForTaxPractice(int $profileId): void
    {
        $sql = 'DELETE FROM "payments" WHERE profile_id = ? AND (
                    tax_return_id IN (SELECT id FROM "tax_returns" WHERE profile_id = ? AND tax_type IN (?, ?))
                    OR notice_id IN (SELECT id FROM "notices" WHERE profile_id = ? AND tax_return_id IN (
                        SELECT id FROM "tax_returns" WHERE profile_id = ? AND tax_type IN (?, ?)
                    ))
                )';
        $this->execute($sql, [$profileId, $profileId, 'income', 'percentage', $profileId, $profileId, 'income', 'percentage']);
    }

    // Saves the completed practice payment.
    public function createForReturn(int $profileId, int $returnId, array $amounts, string $paymentDate, string $method, string $reference): int
    {
        return $this->insert([
            'profile_id' => $profileId,
            'tax_return_id' => $returnId,
            'principal_amount' => $amounts['principal_amount'],
            'surcharge_amount' => $amounts['surcharge_amount'],
            'interest_amount' => 0,
            'total_amount' => $amounts['total_amount'],
            'payment_date' => $paymentDate,
            'method' => $method,
            'reference_no' => $reference,
            'status' => 'completed',
        ]);
    }
}
