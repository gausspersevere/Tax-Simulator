<?php

require_once __DIR__ . '/TaxCalculator.php';
require_once __DIR__ . '/TaxRules.php';

// Calculates graduated or 8% income tax for a self-employed persona.
class FreelancerTaxCalculator extends TaxCalculator
{
    private TaxRules $rules;

    public function __construct(TaxRules $rules)
    {
        $this->rules = $rules;
    }

    // Returns the tax base, due tax, credits, and payable amount.
    public function computeTax(array $input): array
    {
        $rule = $this->rules->freelancerIncomeTax();
        $gross = round((float) ($input['gross_income'] ?? 0));
        $other = round((float) ($input['other_income'] ?? 0));
        $priorTaxable = round((float) ($input['prior_taxable_income'] ?? 0));
        $priorGross = round((float) ($input['prior_gross_income'] ?? 0));
        $priorOther = round((float) ($input['prior_other_income'] ?? 0));
        $cumulativeGross = $priorGross + $priorOther + $gross + $other;
        $option = (string) ($input['tax_option'] ?? 'graduated');
        if ($option === 'eight_percent' && (!empty($input['is_vat_registered']) || $cumulativeGross > $rule['eight_percent_gross_limit'])) {
            throw new InvalidArgumentException('The 8% option requires a non-VAT persona with annual gross income not over PHP 3,000,000.');
        }
        $deduction = 0.0;
        if ($option === 'eight_percent') {
            $taxable = max(0, $priorGross + $priorOther + $gross + $other - $rule['eight_percent_reduction']);
            $tax = round($taxable * $rule['eight_percent_rate']);
        } else {
            $deduction = round($gross * $rule['osd_rate']);
            $taxable = max(0, $priorTaxable + $gross - $deduction + $other);
            $tax = $this->graduatedTax($taxable, $rule['rates']);
        }
        $withheld = round((float) ($input['tax_withheld'] ?? 0));
        $payments = round((float) ($input['prior_payments'] ?? 0));
        $payable = $tax - $withheld - $payments;
        return ['gross_income' => $gross, 'other_income' => $other, 'deductions' => $deduction, 'taxable_income' => $taxable, 'tax_due' => $tax, 'tax_withheld' => $withheld, 'period_tax_withheld' => round((float) ($input['current_withheld'] ?? $withheld)), 'prior_payments' => $payments, 'amount_payable' => $payable, 'overpayment' => max(0, -$payable), 'tax_option' => $option];
    }

    // Applies the graduated bracket to cumulative taxable income.
    private function graduatedTax(float $taxable, array $rates): float
    {
        foreach ($rates as $bracket) {
            if ($bracket['up_to'] === null || $taxable <= $bracket['up_to']) {
                return round($bracket['base'] + max(0, $taxable - $bracket['over']) * $bracket['rate']);
            }
        }
        return 0.0;
    }
}
