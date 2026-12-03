<?php

require_once __DIR__ . '/TaxRules.php';

// Calculates the verified late surcharge used by the practice simulator.
class PenaltyCalculator
{
    private array $rules;

    // Receives the rule set used for surcharge calculations.
    public function __construct(TaxRules $taxRules)
    {
        $this->rules = $taxRules->penalties();
    }

    // Returns zero before the due date, otherwise the applicable surcharge.
    public function calculate(float $unpaidTax, string $dueDate, string $asOfDate, string $taxpayerType, float $grossSales): array
    {
        $base = max(0, round($unpaidTax, 2));
        $rate = $this->surchargeRate($taxpayerType, $grossSales, $dueDate);
        $isLate = $asOfDate > $dueDate;
        $surcharge = $isLate ? round($base * $rate, 2) : 0.0;

        return [
            'unpaid_tax' => $base,
            'is_late' => $isLate,
            'surcharge_rate' => $isLate ? $rate : 0.0,
            'surcharge_amount' => $surcharge,
            'interest_amount' => 0.0,
            'compromise_amount' => 0.0,
            'total_penalties' => $surcharge,
            'total_due' => $base + $surcharge,
            'taxpayer_class' => $this->taxpayerClass($taxpayerType, $grossSales, $dueDate),
        ];
    }

    // Chooses the taxpayer class and its surcharge rate from verified thresholds.
    private function surchargeRate(string $taxpayerType, float $grossSales, string $dueDate): float
    {
        if (in_array($taxpayerType, ['freelancer', 'business_owner'], true)
            && $grossSales < (float) $this->rules['small_sales_limit']
            && $dueDate >= (string) $this->rules['micro_small_surcharge_effective_from']) {
            return (float) $this->rules['micro_small_surcharge_rate'];
        }

        return (float) $this->rules['regular_surcharge_rate'];
    }

    // Names the class used to explain the applied rate.
    private function taxpayerClass(string $taxpayerType, float $grossSales, string $dueDate): string
    {
        if (in_array($taxpayerType, ['freelancer', 'business_owner'], true)
            && $grossSales < (float) $this->rules['small_sales_limit']
            && $dueDate >= (string) $this->rules['micro_small_surcharge_effective_from']) {
            return $grossSales < (float) $this->rules['micro_sales_limit'] ? 'micro' : 'small';
        }

        return 'regular';
    }
}
