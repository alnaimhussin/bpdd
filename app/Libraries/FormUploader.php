<?php

namespace App\Libraries;

use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;

/**
 * The CSV side of a data table: the template built from its questions, the
 * check that nothing is written until the whole sheet passes, the commit, and
 * the export — adapted from PDPFP's Uploader to BPDD's geography and rows.
 */
final class FormUploader
{
    public const MAX_ROWS = 20000;

    private DataFormModel $forms;
    private FormSubmissionModel $submissions;

    public function __construct(?DataFormModel $forms = null, ?FormSubmissionModel $submissions = null)
    {
        $this->forms       = $forms ?? new DataFormModel();
        $this->submissions = $submissions ?? new FormSubmissionModel();
    }

    // =====================================================================
    // TEMPLATE
    // =====================================================================

    /** A blank sheet: the form's headings, then one example line. */
    public function template(int $formId, ?int $version = null): string
    {
        $columns = $this->forms->columns($formId, $version);

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // Excel reads accents and the peso sign

        fputcsv($out, array_map(static fn ($c) => (string) $c['heading'], $columns));

        $example = [];
        foreach ($columns as $column) {
            $example[] = FormSchema::exampleFor((string) $column['data_type'], (string) $column['heading']);
        }
        fputcsv($out, $example);

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /** The same template as an .xlsx workbook. */
    public function templateXlsx(int $formId, ?int $version = null): string
    {
        $columns = $this->forms->columns($formId, $version);

        $headings = array_map(static fn ($c) => (string) $c['heading'], $columns);
        $example  = [];
        foreach ($columns as $column) {
            $example[] = FormSchema::exampleFor((string) $column['data_type'], (string) $column['heading']);
        }

        return Spreadsheet::xlsxFromRows([$headings, $example], $this->numericIndexes($columns));
    }

    /** The headings a filled sheet must carry, for the upload page. */
    public function expectedHeadings(int $formId, ?int $version = null): array
    {
        return array_map(static fn ($c) => [
            'heading'  => (string) $c['heading'],
            'key'      => (string) $c['column_key'],
            'type'     => (string) $c['data_type'],
            'required' => (int) $c['is_required'] === 1,
            'unit'     => (string) ($c['unit'] ?? ''),
        ], $this->forms->columns($formId, $version));
    }

    // =====================================================================
    // READING AND MATCHING
    // =====================================================================

    /** Read a CSV into rows keyed by the sheet's own headings. */
    public function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $sheetRows = [];
        while (($line = fgetcsv($handle)) !== false) {
            $sheetRows[] = $line;
        }
        fclose($handle);

        return $this->keyRows($sheetRows);
    }

    /** Read a CSV or Excel workbook into rows keyed by the sheet's own headings. */
    public function readSheet(string $path, string $extension): array
    {
        if (strtolower($extension) === 'csv') {
            return $this->readCsv($path);
        }

        return $this->keyRows(Spreadsheet::read($path, $extension));
    }

    /**
     * Turn sheet rows into rows keyed by the first row's headings.
     *
     * @param list<list<mixed>> $sheetRows
     *
     * @return list<array<string, mixed>>
     */
    public function keyRows(array $sheetRows): array
    {
        if ($sheetRows === []) {
            return [];
        }

        $header = $sheetRows[0];
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        }
        $header = array_map(static fn ($h) => trim((string) $h), $header);

        $rows = [];
        foreach (array_slice($sheetRows, 1) as $line) {
            if ($line === [null] || $line === []) {
                continue;
            }

            $row = [];
            foreach ($header as $i => $name) {
                if ($name === '') {
                    continue;
                }
                $value = $line[$i] ?? '';
                $row[$name] = is_string($value) ? trim($value) : $value;
            }

            if (count(array_filter($row, static fn ($v) => (string) $v !== '')) === 0) {
                continue;
            }

            $rows[] = $row;
        }

        return $rows;
    }

        /**
     * Re-key sheet rows by question column keys using an explicit mapping of
     * sheet heading => column key. An empty key ignores that column.
     *
     * @param list<array<string, mixed>> $sheetRows
     * @param array<string, string>      $mapping
     *
     * @return list<array<string, mixed>>
     */
    public function remapRows(array $sheetRows, array $mapping): array
    {
        $rows = [];
        foreach ($sheetRows as $row) {
            $mappedRow = [];
            foreach ($mapping as $heading => $key) {
                if ((string) $key === '') {
                    continue;
                }
                $mappedRow[$key] = $row[$heading] ?? '';
            }
            $rows[] = $mappedRow;
        }

        return $rows;
    }
/**
     * Match a sheet's headings to the form's questions, forgiving about case,
     * spaces, punctuation and order — but never guessing.
     *
     * @param list<string> $sheetHeadings
     *
     * @return array{matched: array<string,string>, unmatched: list<string>, missing: list<string>}
     */
    public function matchColumns(int $formId, array $sheetHeadings, ?int $version = null): array
    {
        $columns = $this->forms->columns($formId, $version);

        $byHeading = [];
        $byKey     = [];
        foreach ($columns as $column) {
            $byHeading[FormSchema::normaliseHeading((string) $column['heading'])] = (string) $column['column_key'];
            $byKey[FormSchema::normaliseHeading((string) $column['column_key'])]     = (string) $column['column_key'];
        }

        $matched   = [];
        $unmatched = [];
        foreach ($sheetHeadings as $heading) {
            $normalised = FormSchema::normaliseHeading($heading);
            if (isset($byHeading[$normalised])) {
                $matched[$heading] = $byHeading[$normalised];
            } elseif (isset($byKey[$normalised])) {
                $matched[$heading] = $byKey[$normalised];
            } else {
                $unmatched[] = $heading;
            }
        }

        $fed = array_values($matched);
        $missing = [];
        foreach ($columns as $column) {
            if ((int) $column['is_required'] === 1 && ! in_array((string) $column['column_key'], $fed, true)) {
                $missing[] = (string) $column['heading'];
            }
        }

        return ['matched' => $matched, 'unmatched' => $unmatched, 'missing' => $missing];
    }

    // =====================================================================
    // CHECKING
    // =====================================================================

    /**
     * Check a sheet without writing anything.
     *
     * @return array{rows: list<array<string,mixed>>, problems: list<array{row:int,problem:string}>,
     *               matched: array<string,string>, unmatched: list<string>, missing: list<string>}
     */
    public function check(int $formId, int $version, array $sheetRows): array
    {
        $columns = $this->forms->columns($formId, $version);

        if ($columns === []) {
            return $this->failed('This form has no questions yet. Set its shape before uploading data.');
        }

        $headings = $sheetRows === [] ? [] : array_keys($sheetRows[0]);
        $match    = $this->matchColumns($formId, $headings, $version);

        $problems = [];
        if ($match['unmatched'] !== []) {
            $problems[] = ['row' => 0, 'problem' => 'These columns are not part of this form: ' . implode(', ', $match['unmatched']) . '.'];
        }
        foreach ($match['missing'] as $heading) {
            $problems[] = ['row' => 0, 'problem' => 'The required column "' . $heading . '" is missing from the file.'];
        }

        if ($problems !== []) {
            return [
                'rows' => [], 'problems' => $problems,
                'matched' => $match['matched'], 'unmatched' => $match['unmatched'], 'missing' => $match['missing'],
            ];
        }

        if (count($sheetRows) > self::MAX_ROWS) {
            return $this->failed('The file has ' . count($sheetRows) . ' rows, more than the ' . self::MAX_ROWS . ' this upload accepts. Split it.');
        }

        $clean = [];
        foreach ($sheetRows as $i => $sheetRow) {
            $line = $i + 2; // header is line 1

            if ($i === 0 && $this->looksLikeExample($sheetRow, $columns)) {
                continue;
            }

            $values   = [];
            $geoId    = null;
            $refYear  = null;

            foreach ($columns as $column) {
                $key     = (string) $column['column_key'];
                $heading = (string) $column['heading'];
                $type    = (string) $column['data_type'];
                $value   = null;

                foreach ($match['matched'] as $sheetHeading => $mappedKey) {
                    if ($mappedKey === $key) {
                        $value = $sheetRow[$sheetHeading] ?? null;
                        break;
                    }
                }

                $value = is_string($value) ? trim($value) : $value;

                if (($value === null || $value === '') && (int) $column['is_required'] === 1) {
                    $problems[] = ['row' => $line, 'problem' => 'The column "' . $heading . '" is empty and is required.'];
                    continue 2;
                }

                if ($value !== null && $value !== '') {
                    $options = [];
                    if (! empty($column['options_json'])) {
                        $decoded = json_decode((string) $column['options_json'], true);
                        $options = is_array($decoded) ? $decoded : [];
                    }

                    $why = FormSchema::valueProblem(
                        $type,
                        (string) $value,
                        $heading,
                        $options,
                        $column['min_value'] === null ? null : (float) $column['min_value'],
                        $column['max_value'] === null ? null : (float) $column['max_value'],
                    );

                    if ($why === null && $type === 'GEOGRAPHY') {
                        $geo   = $this->resolveGeography((string) $value);
                        if ($geo === null) {
                            $why = 'The column "' . $heading . '" does not match a city, municipality or barangay in the geographic catalog: "' . $value . '".';
                        } else {
                            $geoId = (int) $geo['id'];
                            // Store the readable place name, not the internal geo:ID token.
                            $value = (string) $geo['name'];
                        }
                    }

                    if ($why !== null) {
                        $problems[] = ['row' => $line, 'problem' => $why];
                        continue 2;
                    }

                    if ($type === 'YEAR' && $refYear === null) {
                        $refYear = (int) $value;
                    }
                }

                $values[$key] = $value;
            }

            if (count(array_filter($values, static fn ($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }

            $first = reset($values);

            $clean[] = [
                'data'         => $values,
                'row_label'    => $first === false || $first === null ? null : substr((string) $first, 0, 255),
                'geography_id' => $geoId,
                'ref_year'     => $refYear,
            ];
        }

        if ($clean === [] && $problems === []) {
            $problems[] = ['row' => 0, 'problem' => 'The file has a header row but no data rows.'];
        }

        return [
            'rows' => $clean, 'problems' => $problems,
            'matched' => $match['matched'], 'unmatched' => $match['unmatched'], 'missing' => $match['missing'],
        ];
    }

    /**
     * @return array{rows: list<array<string,mixed>>, problems: list<array{row:int,problem:string}>,
     *               matched: array<string,string>, unmatched: list<string>, missing: list<string>}
     */
    private function failed(string $message): array
    {
        return ['rows' => [], 'problems' => [['row' => 0, 'problem' => $message]], 'matched' => [], 'unmatched' => [], 'missing' => []];
    }

    private function looksLikeExample(array $row, array $columns): bool
    {
        $expected = [];
        foreach ($columns as $column) {
            $expected[] = FormSchema::exampleFor((string) $column['data_type'], (string) $column['heading']);
        }

        $actual = array_values(array_map(static fn ($v) => trim((string) $v), $row));

        return $actual === $expected;
    }

    /** The geographic unit a value names, by exact name or PSGC code. */
    public function resolveGeography(string $value): ?array
    {
        $db  = db_connect();
        if (str_starts_with($value, 'geo:')) {
            $row = $db->table('geographic_units')->where('id', (int) substr($value, 4))->where('is_active', 1)->get()->getRowArray();

            return $row ?: null;
        }
        $row = $db->table('geographic_units')
            ->groupStart()
                ->where('name', $value)
                ->orWhere('psgc_code', $value)
            ->groupEnd()
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()->getRowArray();

        return $row ?: null;
    }

    // =====================================================================
    // WRITING AND EXPORT
    // =====================================================================

    /**
     * @param array{rows: list<array<string,mixed>>, problems: list} $checked
     * @param array<string, mixed>                                  $meta
     *
     * @return array{written: int, replaced: int, upload_id: int}
     */
    public function commit(int $submissionId, array $checked, array $meta = []): array
    {
        if (($checked['problems'] ?? []) !== []) {
            throw new \RuntimeException('The file has not passed the check, so nothing may be written.');
        }

        if (($meta['mode'] ?? 'replace') === 'append') {
            return $this->submissions->appendRows($submissionId, $checked['rows'] ?? [], $meta);
        }

        return $this->submissions->replaceRows($submissionId, $checked['rows'] ?? [], $meta);
    }

    /** The submission's rows as a CSV with the form's headings. */
    public function export(int $submissionId, int $formId, int $version): string
    {
        $columns = $this->forms->columns($formId, $version);
        $rows    = $this->submissions->rows($submissionId);

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map(static fn ($c) => (string) $c['heading'], $columns));

        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $column) {
                $key = (string) $column['column_key'];
                $line[] = self::csvCell($row['values'][$key] ?? '');
            }
            fputcsv($out, $line);
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /** The submission's rows as an .xlsx workbook. */
    public function exportXlsx(int $submissionId, int $formId, int $version): string
    {
        $columns = $this->forms->columns($formId, $version);
        $rows    = $this->submissions->rows($submissionId);

        $out = [array_map(static fn ($c) => (string) $c['heading'], $columns)];
        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $column) {
                $line[] = $row['values'][$column['column_key']] ?? '';
            }
            $out[] = $line;
        }

        return Spreadsheet::xlsxFromRows($out, $this->numericIndexes($columns));
    }

    /**
     * The 0-based indexes of numeric questions, so an export keeps them numeric.
     *
     * @param list<array<string, mixed>> $columns
     *
     * @return list<int>
     */
    private function numericIndexes(array $columns): array
    {
        $out = [];
        foreach ($columns as $index => $column) {
            if (in_array((string) $column['data_type'], ['NUMBER', 'DECIMAL', 'PERCENT', 'CURRENCY'], true)) {
                $out[] = $index;
            }
        }

        return $out;
    }

    /** Stop a spreadsheet treating a value as a formula. */
    public static function csvCell(mixed $value): string
    {
        $cell = (string) $value;

        return preg_match('/^[\s]*[=+@\-]/u', $cell) ? "'" . $cell : $cell;
    }
}
