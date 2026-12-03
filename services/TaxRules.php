<?php

require_once __DIR__ . '/../config/tax_rules.php';

// Loads the verified tax rules from config/tax_rules.php.
class TaxRules
{
    private array $rules;

    public function __construct()
    {
        $loaded = require __DIR__ . '/../config/tax_rules.php';

        if (!is_array($loaded)) {
            throw new RuntimeException('The tax rules file did not return an array.');
        }

        $this->rules = $loaded;
    }

    public function all(): array
    {
        return $this->rules;
    }

    public function deadlines(): array
    {
        return $this->rules['deadlines'] ?? [];
    }

    public function tinRegistration(): array
    {
        return $this->rules['tin_registration'] ?? [];
    }

    // Returns verified employee income tax rules.
    public function employeeIncomeTax(): array
    {
        return $this->rules['employee_income_tax'] ?? [];
    }

    // Returns verified self-employed income tax rules.
    public function freelancerIncomeTax(): array
    {
        return $this->rules['freelancer_income_tax'] ?? [];
    }

    // Returns verified late surcharge rules and simulator limitations.
    public function penalties(): array
    {
        return $this->rules['penalties'] ?? [];
    }

    public function verifiedOn(): string
    {
        return (string) ($this->rules['meta']['verified_on'] ?? '');
    }

    public function taxYear(): int
    {
        return (int) ($this->rules['meta']['tax_year'] ?? 0);
    }

    public function sources(): array
    {
        return $this->rules['meta']['sources'] ?? [];
    }
}
