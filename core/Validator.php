<?php

// Collects friendly validation errors for a form.
class Validator
{
    private array $errors = [];
    private array $labels = [];

    // Optional labels let a form use the same names the page shows.
    public function check(array $data, array $rules, array $labels = []): bool
    {
        $this->errors = [];
        $this->labels = $labels;

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $fieldRules = explode('|', $ruleString);

            foreach ($fieldRules as $rule) {
                if ($rule === 'required') {
                    if ($this->isEmpty($value)) {
                        $this->addError($field, $this->label($field) . ' is required.');
                        continue 2;
                    }
                    continue;
                }

                $this->applyRule($field, $value, $rule, $data);
            }
        }

        return $this->passes();
    }

    public function passes(): bool
    {
        return count($this->errors) === 0;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    private function applyRule(string $field, mixed $value, string $rule, array $data): void
    {
        if ($this->isEmpty($value)) {
            return;
        }

        if ($rule === 'numeric') {
            if (!is_numeric($value)) {
                $this->addError($field, $this->label($field) . ' must be a number.');
            }
            return;
        }

        if ($rule === 'email') {
            if (filter_var((string) $value, FILTER_VALIDATE_EMAIL) === false) {
                $this->addError($field, $this->label($field) . ' must be a valid email address.');
            }
            return;
        }

        if ($rule === 'integer') {
            if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                $this->addError($field, $this->label($field) . ' must be a whole number.');
            }
            return;
        }

        if (str_starts_with($rule, 'min:')) {
            $length = (int) substr($rule, 4);
            if (mb_strlen((string) $value) < $length) {
                $this->addError($field, $this->label($field) . ' must be at least ' . $length . ' characters.');
            }
            return;
        }

        if (str_starts_with($rule, 'max:')) {
            $length = (int) substr($rule, 4);
            if (mb_strlen((string) $value) > $length) {
                $this->addError($field, $this->label($field) . ' must be at most ' . $length . ' characters.');
            }
            return;
        }

        if (str_starts_with($rule, 'regex:')) {
            $pattern = substr($rule, 6);
            if (preg_match($pattern, (string) $value) !== 1) {
                $this->addError($field, $this->label($field) . ' has an invalid format.');
            }
            return;
        }

        if (str_starts_with($rule, 'same:')) {
            $otherField = substr($rule, 5);
            if ((string) $value !== (string) ($data[$otherField] ?? '')) {
                $this->addError($field, $this->label($field) . ' does not match ' . $this->label($otherField) . '.');
            }
            return;
        }

        if (str_starts_with($rule, 'in:')) {
            $allowed = explode(',', substr($rule, 3));
            if (!in_array((string) $value, $allowed, true)) {
                $this->addError($field, $this->label($field) . ' has an invalid choice.');
            }
            return;
        }

        if ($rule === 'date') {
            $date = DateTimeImmutable::createFromFormat('Y-m-d', (string) $value);
            if ($date === false || $date->format('Y-m-d') !== (string) $value) {
                $this->addError($field, $this->label($field) . ' must be a valid date.');
            }
        }
    }

    private function isEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        return false;
    }

    private function label(string $field): string
    {
        if (isset($this->labels[$field])) {
            return (string) $this->labels[$field];
        }

        return ucfirst(str_replace('_', ' ', $field));
    }
}
