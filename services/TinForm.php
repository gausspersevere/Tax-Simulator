<?php

require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/TaxRules.php';

// Loads the practice Form 1901/1902 definitions and checks the answers.
class TinForm
{
    private array $forms;

    public function __construct(TaxRules $taxRules)
    {
        $rules = $taxRules->tinRegistration();
        $this->forms = $rules['forms'] ?? [];
    }

    // Returns the full definition of one form (1901 or 1902).
    public function definition(string $formType): array
    {
        if (!isset($this->forms[$formType])) {
            throw new InvalidArgumentException('Unknown TIN form: ' . $formType . '.');
        }

        return $this->forms[$formType];
    }

    // Returns the form sections with a ready "required" flag per field.
    public function sections(string $formType): array
    {
        $sections = $this->definition($formType)['sections'] ?? [];

        foreach ($sections as $sectionKey => $section) {
            foreach (($section['fields'] ?? []) as $fieldKey => $field) {
                $sections[$sectionKey]['fields'][$fieldKey]['required'] = $this->isRequired($field);
            }
        }

        return $sections;
    }

    // Returns every field in one flat list, keyed by field name.
    public function fields(string $formType): array
    {
        $fields = [];

        foreach ($this->sections($formType) as $sectionKey => $section) {
            foreach (($section['fields'] ?? []) as $fieldKey => $field) {
                $field['section'] = $sectionKey;
                $fields[$fieldKey] = $field;
            }
        }

        return $fields;
    }

    // Builds starting values from the persona so the form is not empty.
    public function defaults(string $formType, array $profile): array
    {
        $values = $this->emptyValues($formType);
        $name = $this->splitName((string) ($profile['persona_name'] ?? ''));

        $values['first_name'] = $name['first_name'];
        $values['middle_name'] = $name['middle_name'];
        $values['last_name'] = $name['last_name'];
        $values['street_address'] = (string) ($profile['persona_address'] ?? '');

        if ($formType === '1901') {
            $values['taxpayer_type'] = ($profile['taxpayer_type'] ?? '') === 'business_owner'
                ? 'single_proprietorship'
                : 'professional_general';
            $values['business_name'] = (string) ($profile['business_name'] ?? '');
            $values['eight_percent_option'] = ($profile['default_tax_option'] ?? '') === 'eight_percent'
                ? 'yes'
                : 'no';
            $values['gross_sales_bracket'] = $this->salesBracket((float) ($profile['annual_gross_income'] ?? 0));
        }

        return $values;
    }

    // Turns an older M2 application row into form values for editing.
    public function legacyValues(string $formType, array $application): array
    {
        $values = $this->emptyValues($formType);
        $name = $this->splitName((string) ($application['full_name'] ?? ''));

        $values['first_name'] = $name['first_name'];
        $values['middle_name'] = $name['middle_name'];
        $values['last_name'] = $name['last_name'];
        $values['street_address'] = (string) ($application['address'] ?? '');

        if ($formType === '1901') {
            $values['business_name'] = (string) ($application['business_name'] ?? '');
        }

        return $values;
    }

    // Checks a posted form and returns clean values plus friendly errors.
    public function validate(string $formType, array $input): array
    {
        $fields = $this->fields($formType);
        $values = [];
        $rules = [];
        $labels = [];

        foreach ($fields as $key => $field) {
            $raw = $input[$key] ?? '';
            $values[$key] = is_string($raw) ? trim($raw) : '';

            if (!empty($field['rules'])) {
                $rules[$key] = (string) $field['rules'];
            }

            $labels[$key] = (string) ($field['label'] ?? $key);
        }

        $validator = new Validator();
        $validator->check($values, $rules, $labels);
        $errors = $validator->errors();

        foreach ($fields as $key => $field) {
            if (empty($field['required_when'])) {
                continue;
            }

            $condition = $field['required_when'];
            $otherValue = $values[$condition['field']] ?? '';

            if ($otherValue === $condition['value'] && $values[$key] === '' && !isset($errors[$key])) {
                $errors[$key] = $labels[$key] . ' is required.';
            }
        }

        return ['values' => $values, 'errors' => $errors];
    }

    // Keeps only known fields from saved JSON, so stray keys are dropped.
    public function clean(string $formType, array $input): array
    {
        $values = [];

        foreach ($this->fields($formType) as $key => $field) {
            $raw = $input[$key] ?? '';
            $values[$key] = is_string($raw) ? trim($raw) : '';
        }

        return $values;
    }

    // Groups saved answers into display rows for the application page.
    public function answers(string $formType, array $values): array
    {
        $sections = [];

        foreach ($this->sections($formType) as $section) {
            $rows = [];

            foreach (($section['fields'] ?? []) as $key => $field) {
                $rows[] = [
                    'label' => (string) ($field['label'] ?? $key),
                    'value' => $this->displayValue($field, $values[$key] ?? ''),
                ];
            }

            $sections[] = [
                'part' => (string) ($section['part'] ?? ''),
                'title' => (string) ($section['title'] ?? ''),
                'note' => (string) ($section['note'] ?? ''),
                'rows' => $rows,
            ];
        }

        return $sections;
    }

    // Builds the readable name stored in the full_name column.
    public function fullName(array $values): string
    {
        $parts = [];

        foreach (['first_name', 'middle_name', 'last_name', 'suffix'] as $key) {
            $value = trim((string) ($values[$key] ?? ''));

            if ($value !== '') {
                $parts[] = $value;
            }
        }

        return implode(' ', $parts);
    }

    // Builds the readable address stored in the address column.
    public function address(array $values): string
    {
        $parts = [];

        foreach (['street_address', 'barangay', 'city', 'province', 'zip_code'] as $key) {
            $value = trim((string) ($values[$key] ?? ''));

            if ($value !== '') {
                $parts[] = $value;
            }
        }

        return implode(', ', $parts);
    }

    // A field is required when its rules say so or it depends on another answer.
    public function isRequired(array $field): bool
    {
        if (str_contains((string) ($field['rules'] ?? ''), 'required')) {
            return true;
        }

        return !empty($field['required_when']);
    }

    // Starts every field at its configured default.
    private function emptyValues(string $formType): array
    {
        $values = [];

        foreach ($this->fields($formType) as $key => $field) {
            $values[$key] = (string) ($field['default'] ?? '');
        }

        return $values;
    }

    // Splits a persona name like "Maya Santos" into first and last names.
    private function splitName(string $name): array
    {
        $parts = array_values(array_filter(explode(' ', trim($name)), 'strlen'));

        if (count($parts) === 0) {
            return ['first_name' => '', 'middle_name' => '', 'last_name' => ''];
        }

        if (count($parts) === 1) {
            return ['first_name' => $parts[0], 'middle_name' => '', 'last_name' => ''];
        }

        $lastName = (string) array_pop($parts);
        $firstName = (string) array_shift($parts);
        $middleName = implode(' ', $parts);

        return ['first_name' => $firstName, 'middle_name' => $middleName, 'last_name' => $lastName];
    }

    // Item 24 brackets, taken from BIR Form 1901 (October 2025 ENCS).
    private function salesBracket(float $annualGross): string
    {
        if ($annualGross < 3000000) {
            return 'micro';
        }

        if ($annualGross < 20000000) {
            return 'small';
        }

        if ($annualGross < 1000000000) {
            return 'medium';
        }

        return 'large';
    }

    // Shows option labels and readable dates instead of raw values.
    private function displayValue(array $field, mixed $value): string
    {
        $text = is_string($value) ? $value : '';

        if ($text === '') {
            return '—';
        }

        $options = $field['options'] ?? [];

        if (isset($options[$text])) {
            return (string) $options[$text];
        }

        if (($field['type'] ?? '') === 'date') {
            $time = strtotime($text);
            return $time === false ? $text : date('j F Y', $time);
        }

        return $text;
    }
}
