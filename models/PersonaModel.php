<?php

require_once __DIR__ . '/../core/BaseModel.php';

// Database access for the preset personas.
class PersonaModel extends BaseModel
{
    // Returns the preset persona table name.
    public function tableName(): string
    {
        return 'personas';
    }

    // Lists personas students can select.
    public function active(): array
    {
        $sql = 'SELECT * FROM "personas" WHERE is_active = TRUE ORDER BY name ASC';
        return $this->fetchAll($sql);
    }

    // Finds one selectable persona by id.
    public function findActive(int $id): ?array
    {
        $sql = 'SELECT * FROM "personas" WHERE id = ? AND is_active = TRUE LIMIT 1';
        return $this->fetchOne($sql, [$id]);
    }

    // Returns a readable label for a taxpayer type.
    public function typeLabel(string $taxpayerType): string
    {
        $labels = [
            'employee' => 'Employee',
            'freelancer' => 'Freelancer',
            'business_owner' => 'Small business owner',
        ];

        return $labels[$taxpayerType] ?? ucfirst(str_replace('_', ' ', $taxpayerType));
    }

    // Returns a readable label for the persona's tax option.
    public function taxOptionLabel(string $taxpayerType, ?string $taxOption): string
    {
        if ($taxpayerType === 'employee') {
            return 'Employee withholding applies';
        }

        $labels = [
            'graduated' => 'Graduated income tax rates',
            'eight_percent' => '8% income tax option',
        ];

        return $labels[$taxOption ?? ''] ?? 'Tax option not set yet';
    }
}
