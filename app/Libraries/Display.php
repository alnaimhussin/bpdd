<?php

namespace App\Libraries;

/**
 * Human-readable numeric formatting. Counts of people, households, heads or
 * incidents are shown as whole numbers; other units keep up to four decimals
 * with trailing zeros trimmed.
 */
final class Display
{
    private const COUNT_UNITS = [
        'person', 'persons', 'people', 'household', 'households', 'family', 'families',
        'head', 'heads', 'incident', 'incidents', 'count', 'counts', 'barangay', 'barangays',
    ];

    public static function isCountUnit(string $unit): bool
    {
        return in_array(strtolower(trim($unit)), self::COUNT_UNITS, true);
    }

    public static function number(mixed $value, string $unit = ''): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $number = (float) str_replace([',', ' '], '', (string) $value);
        if (self::isCountUnit($unit)) {
            return number_format(round($number), 0);
        }

        $formatted = number_format($number, 4, '.', ',');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }
}
