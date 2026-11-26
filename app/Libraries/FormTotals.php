<?php

namespace App\Libraries;

/**
 * Totals for data-table columns marked with the TOTAL checkbox.
 *
 * A total column is aggregated down the rows currently on the table. Counts,
 * amounts and areas are summed; percentages are averaged, because adding
 * percentages together is meaningless. It is a display/report total only: it
 * is never saved as another data row, so it cannot be double-counted when the
 * table is exported or published again.
 */
final class FormTotals
{
    public const NUMERIC_TYPES = ['NUMBER', 'DECIMAL', 'PERCENT', 'CURRENCY'];

    /** @param list<array<string, mixed>> $columns */
    public static function totalColumns(array $columns): array
    {
        return array_values(array_filter($columns, static function (array $column): bool {
            return (int) ($column['is_total'] ?? 0) === 1
                && in_array((string) ($column['data_type'] ?? ''), self::NUMERIC_TYPES, true);
        }));
    }

    /**
     * @param list<array<string, mixed>> $rows Each row may carry `values`, or the
     *                                        column keys directly.
     * @param list<array<string, mixed>> $columns
     * @return array<string, float|int>
     */
    public static function sums(array $rows, array $columns): array
    {
        $totals = [];
        foreach (self::totalColumns($columns) as $column) {
            $key = (string) $column['column_key'];
            $total = 0.0;
            $count = 0;
            foreach ($rows as $row) {
                if (self::isTotalRow($row)) {
                    continue;
                }
                $value = $row['values'][$key] ?? $row[$key] ?? null;
                $number = self::number($value);
                if ($number !== null) {
                    $total += $number;
                    $count++;
                }
            }
            $totals[$key] = self::isPercentage($column) && $count > 0
                ? $total / $count
                : $total;
        }

        return $totals;
    }

    /** Percentages are averaged, not added. */
    private static function isPercentage(array $column): bool
    {
        return (string) ($column['data_type'] ?? '') === 'PERCENT'
            || trim((string) ($column['unit'] ?? '')) === '%';
    }

    /** A manually entered "Total" row must not be counted twice. */
    private static function isTotalRow(array $row): bool
    {
        $label = trim((string) ($row['row_label'] ?? $row['label'] ?? ''));

        return $label !== '' && preg_match('/\btotal\b/i', $label) === 1;
    }

    public static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $clean = trim(str_replace([',', ' ', '₱', 'PHP', '%'], '', $value));
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        return (float) $clean;
    }

    /** A total formatted in the column's own unit style. */
    public static function format(float|int $total, array $column): string
    {
        $decimals = ($column['data_type'] ?? '') === 'NUMBER' ? 0 : 2;
        $formatted = number_format((float) $total, $decimals, '.', ',');

        if ($decimals === 2) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        if (($column['data_type'] ?? '') === 'CURRENCY') {
            return 'PHP ' . number_format((float) $total, 2);
        }
        if (($column['data_type'] ?? '') === 'PERCENT' || trim((string) ($column['unit'] ?? '')) === '%') {
            return $formatted . '%';
        }

        return $formatted;
    }
}
