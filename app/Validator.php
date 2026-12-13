<?php

declare(strict_types=1);

namespace App;

/**
 * Small rule-string validator, e.g.:
 *
 *   $validator = Validator::make($_POST, [
 *       'title' => 'required|maxlen:160',
 *       'email' => 'required|email',
 *   ]);
 *   if ($validator->fails()) { $errors = $validator->errors(); }
 */
final class Validator
{
    /** @var array<string, mixed> */
    private array $data;

    /** @var array<string, string> */
    private array $labels;

    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $labels
     */
    private function __construct(array $data, array $labels)
    {
        $this->data = $data;
        $this->labels = $labels;
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     */
    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self($data, $labels);

        foreach ($rules as $field => $ruleString) {
            $validator->validateField((string) $field, (string) $ruleString);
        }

        return $validator;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function error(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }

    private function validateField(string $field, string $rules): void
    {
        $raw = $this->data[$field] ?? null;
        $isArray = is_array($raw);
        $value = $isArray ? '' : trim((string) ($raw ?? ''));
        $rulesList = array_values(array_filter(explode('|', $rules), static fn ($r) => $r !== ''));

        if (in_array('required', $rulesList, true)) {
            if ($isArray ? $raw === [] : $value === '') {
                $this->addError($field, 'required');

                return;
            }
        } elseif ($isArray ? $raw === [] : $value === '') {
            // Optional field left empty: skip the remaining rules.
            return;
        }

        foreach ($rulesList as $rule) {
            if ($rule === 'required') {
                continue;
            }

            [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
            $param = $param ?? '';
            $failed = false;

            switch ($name) {
                case 'email':
                    $failed = filter_var($value, FILTER_VALIDATE_EMAIL) === false;
                    break;
                case 'integer':
                    $failed = preg_match('/^-?\d+$/', $value) !== 1;
                    break;
                case 'numeric':
                    $failed = !is_numeric($value);
                    break;
                case 'min':
                    $failed = is_numeric($value) && (float) $value < (float) $param;
                    break;
                case 'max':
                    $failed = is_numeric($value) && (float) $value > (float) $param;
                    break;
                case 'minlen':
                    $failed = mb_strlen($value) < (int) $param;
                    break;
                case 'maxlen':
                    $failed = mb_strlen($value) > (int) $param;
                    break;
                case 'date':
                    $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    $failed = $parsed === false || $parsed->format('Y-m-d') !== $value;
                    break;
                case 'datetime':
                    $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value)
                        ?: \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
                    $failed = $parsed === false;
                    break;
                case 'time':
                    $failed = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1;
                    break;
                case 'in':
                    $failed = !in_array($value, explode(',', $param), true);
                    break;
                case 'same':
                    $failed = $value !== trim((string) ($this->data[$param] ?? ''));
                    break;
                case 'confirmed':
                    $failed = $value !== (string) ($this->data[$field . '_confirmation'] ?? '');
                    break;
                case 'username':
                    $failed = preg_match('/^[A-Za-z0-9._-]{3,48}$/', $value) !== 1;
                    break;
                case 'phone':
                    $failed = preg_match('/^[0-9+()\s.\-]{6,32}$/', $value) !== 1;
                    break;
                case 'regex':
                    $failed = @preg_match($param, $value) !== 1;
                    break;
                default:
                    // Unknown rules are ignored rather than crashing the request.
                    break;
            }

            if ($failed) {
                $this->addError($field, $name, $param);
            }
        }
    }

    private function addError(string $field, string $rule, string $param = ''): void
    {
        if (isset($this->errors[$field])) {
            return;
        }

        $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));

        $message = match ($rule) {
            'required' => sprintf('%s is required.', $label),
            'email' => sprintf('Enter a valid email address for %s.', lcfirst($label)),
            'integer' => sprintf('%s must be a whole number.', $label),
            'numeric' => sprintf('%s must be a number.', $label),
            'min' => sprintf('%s must be at least %s.', $label, $param),
            'max' => sprintf('%s must not be greater than %s.', $label, $param),
            'minlen' => sprintf('%s must be at least %s characters.', $label, $param),
            'maxlen' => sprintf('%s must not exceed %s characters.', $label, $param),
            'date' => sprintf('Enter a valid date for %s.', lcfirst($label)),
            'datetime' => sprintf('Enter a valid date and time for %s.', lcfirst($label)),
            'time' => sprintf('Enter a valid time (HH:MM) for %s.', lcfirst($label)),
            'in' => sprintf('Choose a valid option for %s.', lcfirst($label)),
            'same' => sprintf('%s does not match.', $label),
            'confirmed' => sprintf('%s confirmation does not match.', $label),
            'username' => 'Username may only contain letters, numbers, dots, dashes and underscores (3–48 characters).',
            'phone' => sprintf('Enter a valid phone number for %s.', lcfirst($label)),
            default => sprintf('Enter a valid value for %s.', lcfirst($label)),
        };

        $this->errors[$field] = $message;
    }
}
