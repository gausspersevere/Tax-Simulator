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

    // Lists filed returns that still have a positive balance.
    public function unpaidForProfile(int $profileId): array
    {
        return $this->fetchAll('SELECT * FROM "tax_returns" WHERE profile_id = ? AND status = ? AND amount_payable > 0 ORDER BY due_date, id', [$profileId, 'filed']);
    }

    // Deletes every income and percentage tax return for the profile.
    public function deleteTaxPracticeForProfile(int $profileId): void
    {
        $this->execute('DELETE FROM "tax_returns" WHERE profile_id = ? AND tax_type IN (?, ?)', [$profileId, 'income', 'percentage']);
    }

    // Marks one owned filed return as paid.
    public function markPaidOwned(int $returnId, int $profileId): bool
    {
        return $this->execute('UPDATE "tax_returns" SET status = ?, updated_at = NOW() WHERE id = ? AND profile_id = ? AND status = ?', ['paid', $returnId, $profileId, 'filed']) > 0;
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

    // Checks whether the profile has filed any income tax practice return.
    public function hasFiledIncomeReturn(int $profileId): bool
    {
        $sql = 'SELECT id FROM "tax_returns"
                WHERE profile_id = ? AND tax_type = ? AND status IN (?, ?, ?)
                LIMIT 1';

        return $this->fetchOne($sql, [$profileId, 'income', 'filed', 'paid', 'amended']) !== null;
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

    // Lists filed returns for a profile, year, and form.
    public function forYearAndForm(int $profileId, int $taxYear, string $formType): array
    {
        return $this->fetchAll('SELECT * FROM "tax_returns" WHERE profile_id = ? AND tax_year = ? AND form_type = ? ORDER BY quarter', [$profileId, $taxYear, $formType]);
    }

    // Finds one filed quarterly or annual form.
    public function findPracticeForm(int $profileId, int $taxYear, int $quarter, string $formType): ?array
    {
        return $this->fetchOne('SELECT * FROM "tax_returns" WHERE profile_id = ? AND tax_year = ? AND quarter = ? AND form_type = ? LIMIT 1', [$profileId, $taxYear, $quarter, $formType]);
    }

    // Saves an income or percentage tax practice return.
    public function fileFreelancerReturn(int $profileId, int $taxYear, int $quarter, string $periodType, string $formType, string $taxType, string $taxOption, array $result, string $dueDate, string $filedDate): int
    {
        return $this->insert(['profile_id' => $profileId, 'tax_year' => $taxYear, 'period_type' => $periodType, 'quarter' => $quarter, 'form_type' => $formType, 'tax_type' => $taxType, 'tax_option' => $taxOption, 'gross_income' => $result['gross_income'], 'deductions' => $result['deductions'] ?? 0, 'taxable_income' => $result['taxable_income'] ?? $result['gross_income'], 'tax_due' => $result['tax_due'], 'tax_withheld' => $result['period_tax_withheld'] ?? $result['tax_withheld'] ?? 0, 'prior_payments' => $result['prior_payments'] ?? 0, 'amount_payable' => $result['amount_payable'] ?? $result['tax_due'], 'status' => 'filed', 'due_date' => $dueDate, 'filed_sim_date' => $filedDate]);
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
