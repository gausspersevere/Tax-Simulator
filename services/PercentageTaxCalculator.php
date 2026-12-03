<?php

require_once __DIR__ . '/TaxCalculator.php';
require_once __DIR__ . '/TaxRules.php';

// Calculates Section 116 percentage tax for a non-VAT persona.
class PercentageTaxCalculator extends TaxCalculator
{
    private TaxRules $rules;

    public function __construct(TaxRules $rules)
    {
        $this->rules = $rules;
    }

    // Returns gross receipts and the rounded percentage tax due.
    public function computeTax(array $input): array
    {
        $gross = round((float) ($input['gross_income'] ?? 0));
        $rate = (float) ($this->rules->deadlines()['percentage_tax']['rate'] ?? 0);
        return ['gross_income' => $gross, 'tax_due' => round($gross * $rate), 'rate' => $rate];
    }
}
