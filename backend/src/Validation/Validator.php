<?php

declare(strict_types=1);

namespace App\Validation;

final class Validator
{
    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $rules
     * @return array<string, string>
     */
    public static function validate(array $input, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $input[$field] ?? null;
            $ruleList = explode('|', $ruleString);
            $isNullable = in_array('nullable', $ruleList, true);

            if ($isNullable && ($value === null || (is_string($value) && trim($value) === ''))) {
                continue;
            }

            foreach ($ruleList as $rule) {
                if ($rule === 'nullable') {
                    continue;
                }

                $label = ucfirst(str_replace('_', ' ', $field));

                if ($rule === 'required' && ($value === null || (is_string($value) && trim($value) === ''))) {
                    $errors[$field] = "{$label} is required.";
                    break;
                }

                if ($rule === 'email' && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'Please provide a valid email address.';
                    break;
                }

                if ($rule === 'url' && !filter_var((string) $value, FILTER_VALIDATE_URL)) {
                    $errors[$field] = "{$label} must be a valid URL.";
                    break;
                }

                if ($rule === 'int' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $errors[$field] = "{$label} must be an integer.";
                    break;
                }

                if ($rule === 'date') {
                    $d = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $value);
                    if (!$d || $d->format('Y-m-d') !== (string) $value) {
                        $errors[$field] = "{$label} must use YYYY-MM-DD format.";
                        break;
                    }
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (is_string($value) && mb_strlen(trim($value)) < $min) {
                        $errors[$field] = "{$label} must be at least {$min} characters.";
                        break;
                    }
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (is_string($value) && mb_strlen(trim($value)) > $max) {
                        $errors[$field] = "{$label} must not exceed {$max} characters.";
                        break;
                    }
                }

                if (str_starts_with($rule, 'between:')) {
                    [$min, $max] = array_map('intval', explode(',', substr($rule, 8)));
                    $num = is_numeric($value) ? (int) $value : null;
                    if ($num === null || $num < $min || $num > $max) {
                        $errors[$field] = "{$label} must be between {$min} and {$max}.";
                        break;
                    }
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));
                    if (!in_array((string) $value, $allowed, true)) {
                        $errors[$field] = "{$label} must be one of: " . implode(', ', $allowed) . '.';
                        break;
                    }
                }
            }
        }

        return $errors;
    }
}
