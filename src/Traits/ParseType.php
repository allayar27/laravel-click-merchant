<?php

declare(strict_types=1);

namespace NSilver\ClickMerchant\Traits;

use UnexpectedValueException;

trait ParseType
{
    private static function parseInteger(array $data, string $field): int
    {
        if (! array_key_exists($field, $data)) {
            throw new UnexpectedValueException(
                "Missing Click response field: {$field}"
            );
        }

        $value = $data[$field];

        if (is_int($value)) {
            return $value;
        }

        if (
            is_string($value)
            && preg_match('/^-?(?:0|[1-9]\d*)$/D', $value)
            && filter_var($value, FILTER_VALIDATE_INT) !== false
        ) {
            return (int) $value;
        }

        throw new UnexpectedValueException(
            "Invalid Click response field: {$field}"
        );
    }

    private static function parseNote(array $data, string $field): string
    {
        $value = $data[$field] ?? '';

        if (! is_string($value)) {
            throw new UnexpectedValueException(
                "Invalid Click response field: {$field}"
            );
        }

        return $value;
    }
}
