<?php

namespace App\Libraries;

/**
 * The rules that give a data-table its shape: how a column heading becomes a
 * stable key, which field type a heading suggests, and what a value of each
 * type must look like.
 *
 * Kept free of database access so the rules can be tested on their own; the
 * import pipeline (FormUploader) adds the lookups for geography and options.
 */
final class FormSchema
{
    public const COLUMN_TYPES = [
        'TEXT'      => 'Text',
        'NUMBER'    => 'Whole number',
        'DECIMAL'   => 'Number with decimals',
        'PERCENT'   => 'Percentage (0-100)',
        'CURRENCY'  => 'Peso amount',
        'DATE'      => 'Date',
        'YEAR'      => 'Year',
        'SELECT'    => 'One of a list',
        'GEOGRAPHY' => 'City / municipality / barangay',
    ];

    public const MAX_HEADING_LENGTH = 180;
    public const MAX_KEY_LENGTH = 50;

    /**
     * A safe, unique key for a column inside one form version. Keys are what
     * uploaded rows are stored under, so they must stay stable and free of
     * spaces and punctuation even when two headings repeat.
     *
     * @param list<string> $existing
     */
    public static function columnKey(string $heading, array $existing = []): string
    {
        $key = self::slug($heading);
        if ($key === '') {
            $key = 'column';
        }
        $key = substr($key, 0, self::MAX_KEY_LENGTH);

        if (! in_array($key, $existing, true)) {
            return $key;
        }

        $n = 2;
        while (in_array($key . '_' . $n, $existing, true)) {
            $n++;
        }

        return $key . '_' . $n;
    }

    /** Lower-case, underscore-separated form of a heading. */
    public static function slug(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($value, \Normalizer::FORM_D);
            if (is_string($normalized)) {
                $value = preg_replace('/\p{Mn}+/u', '', $normalized) ?? $normalized;
            }
        } elseif (function_exists('iconv')) {
            $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($transliterated !== false) {
                $value = $transliterated;
            }
        }

        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';

        return trim($value, '_');
    }

    /**
     * The field type a heading suggests, so a pasted list of headings arrives
     * mostly typed already.
     */
    public static function guessType(string $heading): string
    {
        $h = strtolower($heading);

        if (str_contains($h, 'municipal') || str_contains($h, 'city') || str_contains($h, 'barangay') || str_contains($h, 'brgy') || str_contains($h, 'lgu')) {
            return 'GEOGRAPHY';
        }
        if (str_contains($h, 'year')) {
            return 'YEAR';
        }
        if (str_contains($h, 'date')) {
            return 'DATE';
        }
        if (str_contains($h, 'percent') || str_contains($h, '%') || str_contains($h, 'rate')) {
            return 'PERCENT';
        }
        if (str_contains($h, 'amount') || str_contains($h, 'cost') || str_contains($h, 'income')
            || str_contains($h, 'revenue') || str_contains($h, 'peso') || str_contains($h, 'budget')) {
            return 'CURRENCY';
        }
        if (str_contains($h, 'no.') || str_contains($h, 'number') || str_contains($h, 'count')
            || str_contains($h, 'total') || str_contains($h, 'population') || str_contains($h, 'household')) {
            return 'NUMBER';
        }

        return 'TEXT';
    }

    /** Lower-case comparison form used when matching a sheet's headings. */
    public static function normaliseHeading(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '';

        return trim($value);
    }

    /** An example cell for a template row. */
    public static function exampleFor(string $type, string $heading): string
    {
        $lower = strtolower($heading);
        if (str_contains($lower, 'barangay') || str_contains($lower, 'brgy')) {
            return 'Aguada';
        }
        if (str_contains($lower, 'municipal') || str_contains($lower, 'city') || str_contains($lower, 'lgu')) {
            return 'Isabela City';
        }

        return match ($type) {
            'NUMBER'    => '1234',
            'DECIMAL'   => '1234.56',
            'PERCENT'   => '12.3',
            'CURRENCY'  => '1234567.89',
            'DATE'      => date('Y-m-d'),
            'YEAR'      => (string) date('Y'),
            'GEOGRAPHY' => 'Isabela City',
            'SELECT'    => 'first option',
            default     => 'text',
        };
    }

    /**
     * Why a value is not acceptable for its column, or null when it is.
     *
     * @param list<string> $options for SELECT columns
     */
    public static function valueProblem(
        string $type,
        string $value,
        string $heading,
        array $options = [],
        ?float $min = null,
        ?float $max = null,
    ): ?string {
        $trimmed = trim($value);

        if ($trimmed === '') {
            return null; // emptiness is the "required" check's business
        }

        $number = static fn (string $v): ?float => is_numeric(str_replace([',', ' '], '', $v)) ? (float) str_replace([',', ' '], '', $v) : null;

        if (in_array($type, ['NUMBER', 'DECIMAL', 'CURRENCY', 'PERCENT'], true)) {
            $parsed = $number($trimmed);
            if ($parsed === null) {
                return 'The column "' . $heading . '" expects a number, but the value is "' . $trimmed . '".';
            }
            if ($type === 'NUMBER' && (float) (int) $parsed !== $parsed) {
                return 'The column "' . $heading . '" expects a whole number, but the value is "' . $trimmed . '".';
            }
            if ($type === 'PERCENT' && ($parsed < 0 || $parsed > 100)) {
                return 'The column "' . $heading . '" expects a percentage between 0 and 100, but the value is "' . $trimmed . '".';
            }
            if ($min !== null && $parsed < $min) {
                return 'The column "' . $heading . '" must be at least ' . $min . ', but the value is "' . $trimmed . '".';
            }
            if ($max !== null && $parsed > $max) {
                return 'The column "' . $heading . '" must be at most ' . $max . ', but the value is "' . $trimmed . '".';
            }

            return null;
        }

        return match ($type) {
            'YEAR' => preg_match('/^(19|20)\d{2}$/', $trimmed)
                ? null
                : 'The column "' . $heading . '" expects a four-digit year, but the value is "' . $trimmed . '".',

            'DATE' => (static function (string $v): bool {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);

                return $date instanceof \DateTimeImmutable && $date->format('Y-m-d') === $v;
            })($trimmed)
                ? null
                : 'The column "' . $heading . '" expects a date as YYYY-MM-DD, but the value is "' . $trimmed . '".',

            'SELECT' => in_array($trimmed, $options, true)
                ? null
                : 'The column "' . $heading . '" must be one of: ' . implode(', ', $options) . '.',

            default => null,
        };
    }
}
