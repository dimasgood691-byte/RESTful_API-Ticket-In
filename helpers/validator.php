<?php

declare(strict_types=1);

function validateRequiredFields(array $input, array $requiredFields): array
{
    $errors = [];

    foreach ($requiredFields as $field => $label) {
        $key = is_int($field) ? $label : $field;
        $fieldLabel = is_int($field) ? $label : $label;

        $value = $input[$key] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $errors[$key][] = "Kolom {$fieldLabel} wajib diisi.";
        }
    }

    return $errors;
}

function isValidEmail(string $email): bool
{
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPhone(string $phone): bool
{
    $cleaned = preg_replace('/[\s\-\(\)]+/', '', trim($phone));
    if ($cleaned === null) {
        return false;
    }

    return preg_match('/^\+?[0-9]{8,16}$/', $cleaned) === 1;
}

function isPositiveInt($value): bool
{
    if (is_int($value)) {
        return $value > 0;
    }

    if (is_string($value) && preg_match('/^[1-9][0-9]*$/', trim($value)) === 1) {
        return true;
    }

    return false;
}