<?php
/**
 * Lightweight input validator (zero dependencies).
 *
 * Usage:
 *   $v = Validator::make($request->all(), [
 *       'name'  => 'required|min:2|max:80',
 *       'phone' => 'required|phone',
 *       'email' => 'email',
 *   ]);
 *   if ($v->fails()) { ... $v->errors(); }
 */

declare(strict_types=1);

class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];
    private array $labels;

    public function __construct(array $data, array $rules, array $labels = [])
    {
        $this->data   = $data;
        $this->rules  = $rules;
        $this->labels = $labels;
        $this->run();
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        return new self($data, $rules, $labels);
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $messages) {
            if (!empty($messages)) {
                return $messages[0];
            }
        }
        return null;
    }

    /**
     * Return only fields declared in the rules array.
     */
    public function validated(): array
    {
        $clean = [];
        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $this->data)) {
                $clean[$field] = is_string($this->data[$field])
                    ? trim($this->data[$field])
                    : $this->data[$field];
            }
        }
        return $clean;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleDef) {
            $ruleList = is_array($ruleDef) ? $ruleDef : explode('|', (string) $ruleDef);
            $value    = $this->data[$field] ?? null;
            $label    = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $isEmpty  = ($value === null || (is_string($value) && trim($value) === '') || $value === []);

            $isRequired = in_array('required', $ruleList, true);
            if ($isEmpty && !$isRequired) {
                continue; // Optional field left blank — skip remaining checks
            }

            foreach ($ruleList as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $this->applyRule($field, $label, $value, $name, $param, $isEmpty);
            }
        }
    }

    private function applyRule(string $field, string $label, mixed $value, string $name, ?string $param, bool $isEmpty): void
    {
        switch ($name) {
            case 'required':
                if ($isEmpty) {
                    $this->addError($field, "{$label} is required.");
                }
                break;

            case 'email':
                if (!filter_var(trim((string) $value), FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label} must be a valid email address.");
                }
                break;

            case 'phone':
                // Indian 10-digit mobile number (allows optional +91 prefix/spaces/dashes)
                $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
                if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                    $digits = substr($digits, 2);
                }
                if (!preg_match('/^[6-9]\d{9}$/', $digits)) {
                    $this->addError($field, "{$label} must be a valid 10-digit Indian mobile number.");
                }
                break;

            case 'min':
                $min = (int) $param;
                if (mb_strlen(trim((string) $value)) < $min) {
                    $this->addError($field, "{$label} must be at least {$min} characters.");
                }
                break;

            case 'max':
                $max = (int) $param;
                if (mb_strlen(trim((string) $value)) > $max) {
                    $this->addError($field, "{$label} must not exceed {$max} characters.");
                }
                break;

            case 'int':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "{$label} must be a whole number.");
                }
                break;

            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, "{$label} must be a number.");
                }
                break;

            case 'min_val':
                if (is_numeric($value) && (float) $value < (float) $param) {
                    $this->addError($field, "{$label} must be at least {$param}.");
                }
                break;

            case 'max_val':
                if (is_numeric($value) && (float) $value > (float) $param) {
                    $this->addError($field, "{$label} must not exceed {$param}.");
                }
                break;

            case 'in':
                $allowed = array_map('trim', explode(',', (string) $param));
                if (!in_array((string) $value, $allowed, true)) {
                    $this->addError($field, "{$label} has an invalid selection.");
                }
                break;

            case 'regex':
                if ($param !== null && !@preg_match($param, (string) $value)) {
                    $this->addError($field, "{$label} format is invalid.");
                }
                break;

            case 'time':
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim((string) $value))) {
                    $this->addError($field, "{$label} must be in HH:MM format.");
                }
                break;
        }
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }
}
