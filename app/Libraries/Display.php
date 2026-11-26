<?php

namespace App\Libraries;

/**
 * Human-readable display of data-table answers and indicator values.
 *
 * Counts of people, households, heads or incidents are whole numbers; other
 * numbers keep up to four decimals with trailing zeros trimmed. Every numeric
 * answer uses a comma thousands separator. Currency answers use the PHP
 * currency prefix and two decimals.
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

        $clean = str_replace([',', ' ', '₱', 'PHP', '%'], '', (string) $value);
        if (! is_numeric($clean)) {
            return (string) $value;
        }
        $number = (float) $clean;

        if (self::isCountUnit($unit)) {
            return number_format(round($number), 0);
        }

        $formatted = number_format($number, 4, '.', ',');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted === '' || $formatted === '-' ? '0' : $formatted;
    }

    public static function currency(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $clean = str_replace([',', ' ', '₱', 'PHP'], '', (string) $value);
        if (! is_numeric($clean)) {
            return (string) $value;
        }

        return 'PHP ' . number_format((float) $clean, 2);
    }

    /** Format an indicator observation with its unit. */
    public static function observation(mixed $value, string $unit = ''): string
    {
        $cleanUnit = strtoupper(trim($unit));
        if (in_array($cleanUnit, ['PHP', '₱', 'PESO', 'PESOS'], true)) {
            return self::currency($value);
        }

        $number = self::number($value, $unit);
        if ($number === '') {
            return '';
        }

        if (trim($unit) === '%') {
            return $number . '%';
        }

        return trim($unit) !== '' ? $number . ' ' . $unit : $number;
    }

    /** Format an answer according to its data-table column type. */
    public static function formValue(mixed $value, array $column): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $type = (string) ($column['data_type'] ?? 'TEXT');
        $unit = (string) ($column['unit'] ?? '');

        if ($type === 'CURRENCY') {
            return self::currency($value);
        }

        if (in_array($type, ['NUMBER', 'DECIMAL', 'PERCENT'], true)) {
            $number = self::number($value, $unit);
            if ($number === '' || ! is_numeric(str_replace(',', '', $number))) {
                return $number;
            }

            return $type === 'PERCENT' ? $number . '%' : $number;
        }

        return (string) $value;
    }
}
