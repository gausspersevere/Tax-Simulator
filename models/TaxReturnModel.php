<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Reads and writes annual tax returns owned by one practice profile.
class TaxReturnModel extends BaseModel
{
    // Names the table used by this model.
    public function tableName(): string
    {
        return 'tax_returns';
    }

    // Lists only returns owned by the given profile.
    public function allForProfile(int $profileId): array
    {
        return $this->fetchAll('SELECT * FROM "tax_returns" WHERE profile_id = ? ORDER BY tax_year DESC, id DESC', [$profileId]);
    }

    // Finds an income tax return for one profile and tax year.
    public function findIncomeForYear(int $profileId, int $taxYear): ?array
    {
        $sql = 'SELECT * FROM "tax_returns"
                WHERE profile_id = ? AND tax_type = ? AND tax_year = ?
                ORDER BY quarter DESC, id DESC
                LIMIT 1';

        return $this->fetchOne($sql, [$profileId, 'income', $taxYear]);
    }

    // Returns a readable label for a return status.
    public function statusLabel(string $status): string
    {
        $labels = [
            'draft' => 'Draft',
            'filed' => 'Filed',
            'paid' => 'Paid',
            'amended' => 'Amended',
        ];

        return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    // Finds a return for one profile, year, and form.
    public function findForYear(int $profileId, int $taxYear, string $formType): ?array
    {
        return $this->fetchOne('SELECT * FROM "tax_returns" WHERE profile_id = ? AND tax_year = ? AND form_type = ? LIMIT 1', [$profileId, $taxYear, $formType]);
    }

    // Saves the calculated employee return.
    public function fileEmployeeReturn(int $profileId, int $taxYear, array $result, string $dueDate, string $filedDate): int
    {
        return $this->insert([
            'profile_id' => $profileId,
            'tax_year' => $taxYear,
            'period_type' => 'annual',
            'quarter' => 0,
            'form_type' => '1700',
            'tax_type' => 'income',
            'gross_income' => $result['gross_income'],
            'deductions' => $result['exempt_benefits'] + $result['contributions'],
            'taxable_income' => $result['taxable_income'],
            'tax_due' => $result['tax_due'],
            'tax_withheld' => $result['tax_withheld'],
            'amount_payable' => $result['amount_payable'],
            'status' => 'filed',
            'due_date' => $dueDate,
            'filed_sim_date' => $filedDate,
        ]);
    }
}
