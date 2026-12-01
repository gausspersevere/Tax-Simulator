<?php

require_once __DIR__ . '/TaxRules.php';

// Calculates the next verified BIR filing deadline for a taxpayer type.
class DeadlineCalculator
{
    private array $rules;
    private int $firstTaxYear;

    public function __construct(TaxRules $taxRules)
    {
        $this->rules = $taxRules->deadlines();
        $this->firstTaxYear = $taxRules->taxYear();
    }

    public function nextDeadlines(string $taxpayerType, ?string $taxOption, string $simDate): array
    {
        $currentDate = $this->parseDate($simDate);
        if ($currentDate === null) {
            throw new InvalidArgumentException('The simulated date must be a valid date.');
        }

        if (!in_array($taxpayerType, ['employee', 'freelancer', 'business_owner'], true)) {
            throw new InvalidArgumentException('Unknown taxpayer type: ' . $taxpayerType . '.');
        }

        $candidates = [];

        if ($this->hasGroup('annual')) {
            foreach ($this->ruleYears() as $taxYear) {
                $deadline = $this->dueForAnnual($taxYear, $taxpayerType);
                if ($deadline !== null) {
                    $candidates[] = $deadline;
                }
            }
        }

        $isSelfEmployed = in_array($taxpayerType, ['freelancer', 'business_owner'], true);

        if ($isSelfEmployed && $this->hasGroup('quarterly')) {
            foreach ($this->ruleYears() as $taxYear) {
                foreach ($this->keysInGroup('quarterly') as $quarter) {
                    $deadline = $this->dueForQuarter($taxYear, $quarter, $this->rules['quarterly']);
                    if ($deadline !== null) {
                        $candidates[] = $deadline;
                    }
                }
            }
        }

        if ($isSelfEmployed && $this->hasGroup('percentage_tax') && ($taxOption === 'graduated')) {
            foreach ($this->ruleYears() as $taxYear) {
                foreach ($this->keysInGroup('percentage_tax') as $quarter) {
                    $deadline = $this->dueForQuarter($taxYear, $quarter, $this->rules['percentage_tax']);
                    if ($deadline !== null) {
                        $candidates[] = $deadline;
                    }
                }
            }
        }

        $upcoming = [];
        foreach ($candidates as $candidate) {
            if ($candidate['due_date'] > $simDate) {
                $upcoming[] = $candidate;
            }
        }

        if (count($upcoming) === 0) {
            return [];
        }

        usort($upcoming, [$this, 'compareDeadlines']);

        $nextDate = $upcoming[0]['due_date'];
        $next = [];
        foreach ($upcoming as $candidate) {
            if ($candidate['due_date'] === $nextDate) {
                $next[] = $candidate;
            }
        }

        return $next;
    }

    public function summary(array $deadlines): string
    {
        if (count($deadlines) === 0) {
            return '';
        }

        $parts = [];
        foreach ($deadlines as $deadline) {
            $parts[] = 'BIR Form ' . $deadline['form'] . ' (' . $deadline['period'] . ')';
        }

        return $deadlines[0]['due_date_text'] . ' for ' . implode(' and ', $parts);
    }

    private function dueForAnnual(int $taxYear, string $taxpayerType): ?array
    {
        $annual = $this->rules['annual'] ?? null;
        if (!is_array($annual) || !isset($annual['due_month_day']) || !isset($annual['forms'][$taxpayerType])) {
            return null;
        }

        $dueDate = $this->makeDate(($taxYear + 1) . '-' . $annual['due_month_day']);
        if ($dueDate === null) {
            return null;
        }

        return [
            'form' => $annual['forms'][$taxpayerType],
            'title' => 'Annual income tax return for ' . $taxYear,
            'period' => 'Annual ' . $taxYear,
            'tax_year' => $taxYear,
            'due_date' => $dueDate->format('Y-m-d'),
            'due_date_text' => $this->formatDate($dueDate),
        ];
    }

    private function dueForQuarter(int $taxYear, string $quarter, array $group): ?array
    {
        $quarters = $group['quarters'] ?? null;
        if (!is_array($quarters) || !isset($quarters[$quarter])) {
            return null;
        }

        $year = ($quarter === 'Q4') ? $taxYear + 1 : $taxYear;
        $dueDate = $this->makeDate($year . '-' . $quarters[$quarter]);
        if ($dueDate === null) {
            return null;
        }

        return [
            'form' => (string) ($group['form'] ?? ''),
            'title' => 'Quarterly tax return, ' . $quarter . ' ' . $taxYear,
            'period' => $quarter . ' ' . $taxYear,
            'tax_year' => $taxYear,
            'due_date' => $dueDate->format('Y-m-d'),
            'due_date_text' => $this->formatDate($dueDate),
        ];
    }

    private function ruleYears(): array
    {
        $years = [];
        $firstYear = max($this->firstTaxYear, $this->firstTaxYear);
        $lastYear = $this->firstTaxYear + 1;

        for ($year = $firstYear; $year <= $lastYear; $year++) {
            $years[] = $year;
        }

        return $years;
    }

    private function hasGroup(string $name): bool
    {
        return isset($this->rules[$name]) && is_array($this->rules[$name]);
    }

    private function keysInGroup(string $name): array
    {
        $group = $this->rules[$name];
        $quarters = $group['quarters'] ?? null;
        if (!is_array($quarters)) {
            return [];
        }

        return array_keys($quarters);
    }

    private function makeDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        return $this->makeDate($value);
    }

    private function formatDate(DateTimeImmutable $date): string
    {
        return $date->format('j F Y');
    }

    private function compareDeadlines(array $first, array $second): int
    {
        return [$first['due_date'], $first['period'], $first['form']]
            <=> [$second['due_date'], $second['period'], $second['form']];
    }
}
