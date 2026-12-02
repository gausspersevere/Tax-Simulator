<?php

require_once __DIR__ . '/TaxCalculator.php';
require_once __DIR__ . '/TaxRules.php';

// Computes annual income tax for a purely compensation employee.
class EmployeeTaxCalculator extends TaxCalculator
{
    private array $rules;

    public function __construct(TaxRules $taxRules)
    {
        $this->rules = $taxRules->employeeIncomeTax();
    }

    public function computeTax(array $input): array
    {
        $gross = round($this->amount($input, 'gross_income'), 0, PHP_ROUND_HALF_UP);
        $benefit = round($this->amount($input, 'thirteenth_month'), 0, PHP_ROUND_HALF_UP);
        $contributions = round($this->amount($input, 'contributions'), 0, PHP_ROUND_HALF_UP);
        $withheld = round($this->amount($input, 'tax_withheld'), 0, PHP_ROUND_HALF_UP);
        $exemptBenefits = min($benefit, (float) $this->rules['benefit_exclusion_cap']);
        $taxable = max(0, $gross + $benefit - $exemptBenefits - $contributions);
        $taxable = round($taxable, 0, PHP_ROUND_HALF_UP);
        $taxDue = $this->taxOn($taxable);
        $payable = round($taxDue - $withheld, 2);

        return [
            'gross_income' => round($gross + $benefit, 2),
            'regular_income' => $gross,
            'thirteenth_month' => $benefit,
            'exempt_benefits' => round($exemptBenefits, 2),
            'contributions' => $contributions,
            'taxable_income' => $taxable,
            'tax_due' => $taxDue,
            'tax_withheld' => $withheld,
            'amount_payable' => $payable,
            'overpayment' => max(0, round(-$payable, 2)),
        ];
    }

    // Applies the current graduated table to taxable compensation.
    private function taxOn(float $taxable): float
    {
        foreach ($this->rules['rates'] as $bracket) {
            if ($bracket['up_to'] === null || $taxable <= (float) $bracket['up_to']) {
                return round((float) $bracket['base'] + max(0, $taxable - (float) $bracket['over']) * (float) $bracket['rate'], 0, PHP_ROUND_HALF_UP);
            }
        }

        return 0.0;
    }

    // Rejects invalid or negative peso inputs.
    private function amount(array $input, string $key): float
    {
        $value = $input[$key] ?? 0;
        if (!is_numeric($value) || (float) $value < 0 || (float) $value > 999999999999.99) {
            throw new InvalidArgumentException('Tax amounts must be non-negative peso values.');
        }

        return round((float) $value, 2, PHP_ROUND_HALF_UP);
    }
}
