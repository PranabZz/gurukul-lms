<?php

namespace App\Services;

/** Date helpers. Stored format: 'Y-m-d H:i:s' in APP_TIMEZONE. */
class Dt
{
    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /** From an <input type="datetime-local"> value; null when empty or invalid. */
    public static function fromInput(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }

    /** Value for an <input type="datetime-local">. */
    public static function toInput(?string $value): string
    {
        return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
    }

    public static function show(?string $value, string $format = 'D, M j · g:i A'): string
    {
        return $value ? date($format, strtotime($value)) : '—';
    }

    public static function isPast(?string $value): bool
    {
        return $value !== null && $value !== '' && strtotime($value) < time();
    }
}
