<?php

namespace App\Controllers;

use App\Libraries\RestrictedVault;
use App\Libraries\Spreadsheet;

class DataController extends BaseController
{
    private const HEADERS = ['indicator_code', 'period_label', 'period_type', 'geographic_level', 'geographic_code', 'geographic_name', 'value_state', 'numeric_value', 'observed_on', 'source_name', 'source_url', 'quality_note'];
    private const STATES = ['reported', 'estimated', 'provisional', 'not_applicable', 'not_reported', 'suppressed', 'restricted'];

    public function index()
    {
        $user = $this->currentUser();
        $canImport = in_array($user['role'], ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true);
        $offices = in_array($user['role'], ['system_administrator', 'ppdo_administrator'], true)
            ? db_connect()->table('offices')->where('is_active', 1)->orderBy('name')->get()->getResultArray()
            : [];
        $db = db_connect();
        return view('data/index', [
            'title' => 'Data import and export', 'user' => $user, 'canImport' => $canImport, 'offices' => $offices,
            'sectors' => $db->table('sectors')->where('is_active', 1)->orderBy('sort_order')->get()->getResultArray(),
            'periods' => $db->table('reporting_periods')->orderBy('starts_on', 'DESC')->get()->getResultArray(),
            'geographies' => $db->table('geographic_units')->where('is_active', 1)->orderBy('level')->orderBy('name')->get()->getResultArray(),
        ]);
    }

    public function template()
    {
        $example = ['EXAMPLE_ONLY', '2026 Annual', 'annual', 'province', '', 'Basilan', 'reported', '0', '2026-12-31', 'EXAMPLE ONLY - replace with an official source', '', 'Illustration only; not a Basilan statistic'];
        $format  = strtolower((string) ($this->request->getGet('format') ?? 'csv'));

        if ($format === 'xlsx') {
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="bpdd-observation-template.xlsx"')
                ->setBody(Spreadsheet::xlsxFromRows([self::HEADERS, $example]));
        }

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, self::HEADERS);
        fputcsv($stream, $example);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')->setHeader('Content-Disposition', 'attachment; filename="bpdd-observation-template.csv"')->setBody($csv);
    }

    public function importCsv()
    {
        $user = $this->currentUser();
        if (! in_array($user['role'], ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true)) {
            return service('response')->setStatusCode(403)->setBody('Your account cannot import data.');
        }
        $file = $this->request->getFile('csv_file');
        $extension = $file ? strtolower((string) $file->getClientExtension()) : '';
        if (! $file || ! $file->isValid() || $file->hasMoved() || ! in_array($extension, Spreadsheet::EXTENSIONS, true) || $file->getSizeByUnit('mb') > 5) {
            return redirect()->back()->with('error', 'Choose a valid CSV or Excel file no larger than 5 MB.');
        }
        $officeId = (int) ($user['office_id'] ?? 0);
        if (in_array($user['role'], ['system_administrator', 'ppdo_administrator'], true)) {
            $officeId = (int) $this->request->getPost('office_id');
        }
        if ($officeId < 1 || ! db_connect()->table('offices')->where('id', $officeId)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->with('error', 'Choose an active submitting office.');
        }

        try {
            $sheetRows = $extension === 'csv'
                ? $this->readCsvRows($file->getTempName())
                : Spreadsheet::read($file->getTempName(), $extension);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'The spreadsheet could not be read: ' . $e->getMessage());
        }
        if ($sheetRows === []) {
            return redirect()->back()->with('error', 'The file is empty, or has no header row.');
        }

        $header = $sheetRows[0];
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        }
        $header = array_map(static fn ($value) => trim((string) $value), $header);
        if ($header !== self::HEADERS) {
            return redirect()->back()->with('error', 'The columns do not match the downloadable BPDD template.');
        }

        $db = db_connect();
        $rows = [];
        $errors = [];
        $seen = [];
        foreach (array_slice($sheetRows, 1) as $offset => $values) {
            $rowNo = $offset + 2;
            $values = array_map(static fn ($value) => is_string($value) ? trim($value) : $value, $values);

            if (array_filter($values, static fn ($value) => trim((string) $value) !== '') === []) {
                continue;
            }
            if ($rowNo > 501) {
                $errors[] = ['row' => $rowNo, 'indicator_code' => '', 'error' => 'Upload limit is 500 data rows. Split the file and retry.'];
                break;
            }
            if (count($values) !== count(self::HEADERS)) {
                $errors[] = ['row' => $rowNo, 'indicator_code' => '', 'error' => 'Row has the wrong number of columns. Use the downloaded template without adding or removing columns.'];
                continue;
            }
            $record = array_combine(self::HEADERS, array_map(static fn ($value) => trim((string) $value), $values));
            if (strtoupper($record['indicator_code']) === 'EXAMPLE_ONLY') {
                continue;
            }
            $issue = $this->validateRow($db, $record, $officeId, $seen, $rowNo, $rows);
            if ($issue !== null) {
                $errors[] = ['row' => $rowNo, 'indicator_code' => $record['indicator_code'], 'error' => $issue];
            }
        }
        if (! $errors && ! $rows) {
            $errors[] = ['row' => 2, 'indicator_code' => '', 'error' => 'No importable rows were found. Replace the example row with at least one authorized observation.'];
        }
        if ($errors) {
            session()->set('bpdd_import_errors', $errors);
            session()->set('bpdd_import_summary', ['imported' => 0, 'errors' => count($errors)]);
            return redirect()->to(site_url('data/import/results'));
        }
        $db->transStart();
        foreach ($rows as $record) {
            $db->table('indicator_observations')->insert((new RestrictedVault())->sealObservation($record['observation']));
            $id = (int) $db->insertID();
            $snapshot = $db->table('indicator_observations')->where('id', $id)->get()->getRowArray();
            $db->table('observation_revisions')->insert(['observation_id' => $id, 'revision_no' => 1, 'snapshot_json' => (new RestrictedVault())->sealSnapshot($snapshot, (string) ($snapshot['classification'] ?? 'internal')), 'changed_by' => $user['id'], 'change_reason' => 'Initial CSV import', 'created_at' => date('Y-m-d H:i:s')]);
            $db->table('workflow_events')->insert(['observation_id' => $id, 'actor_id' => $user['id'], 'action' => 'imported', 'from_status' => null, 'to_status' => 'draft', 'comment' => 'Imported from CSV template', 'created_at' => date('Y-m-d H:i:s')]);
        }
        $this->audit('csv_import', 'indicator_observation', null, ['office_id' => $officeId, 'rows' => count($rows)]);
        $db->transComplete();
        session()->remove('bpdd_import_errors');
        session()->set('bpdd_import_summary', ['imported' => count($rows), 'errors' => 0]);
        return redirect()->to(site_url('data/import/results'));
    }

    public function importResults()
    {
        $summary = session()->get('bpdd_import_summary');
        if (! is_array($summary)) {
            return redirect()->to(site_url('data'))->with('error', 'There is no import report to show.');
        }
        $errors = session()->get('bpdd_import_errors') ?? [];
        return view('data/results', [
            'title' => $errors ? 'Import validation results' : 'CSV import complete',
            'user' => $this->currentUser(),
            'errors' => $errors,
            'imported' => (int) ($summary['imported'] ?? 0),
        ]);
    }

    public function exportCsv()
    {
        $user = $this->currentUser();
        $db = db_connect();
        $query = $db->table('indicator_observations o')->select('s.code AS sector_code, s.name AS sector_name, i.code AS indicator_code, i.name AS indicator_name, i.definition, i.unit, p.label AS period_label, p.period_type, g.level AS geographic_level, g.psgc_code AS geographic_code, g.name AS geographic_name, o.value_state, o.numeric_value, o.observed_on, o.source_name, o.source_url, o.source_method, o.classification, o.workflow_status, o.quality_note, office.name AS office_name')
            ->join('indicators i', 'i.id = o.indicator_id')->join('sectors s', 's.id = i.sector_id')->join('reporting_periods p', 'p.id = o.period_id')->join('geographic_units g', 'g.id = o.geographic_unit_id')->join('offices office', 'office.id = o.office_id');
        $role = $user['role'];
        if ($role === 'public_viewer') {
            $query->where('o.classification', 'public')->where('o.workflow_status', 'published');
        } elseif ($role === 'executive_read_only') {
            $query->whereIn('o.classification', ['public', 'internal'])->where('o.workflow_status', 'published');
        } elseif (in_array($role, ['system_administrator', 'data_protection_officer'], true)) {
            $query->whereIn('o.classification', ['public', 'internal']);
        } elseif (in_array($role, ['ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)) {
            $query->whereIn('o.classification', ['public', 'internal']);
        } else {
            $query->where('o.office_id', $user['office_id'] ?? 0)->whereIn('o.classification', ['public', 'internal']);
        }
        foreach (['sector_id' => 'i.sector_id', 'period_id' => 'o.period_id', 'geographic_unit_id' => 'o.geographic_unit_id', 'workflow_status' => 'o.workflow_status'] as $filter => $column) {
            $value = trim((string) $this->request->getGet($filter));
            if ($value !== '') {
                $query->where($column, $value);
            }
        }
        $rows = $query->orderBy('p.starts_on', 'DESC')->orderBy('i.code')->orderBy('g.name')->limit(20000)->get()->getResultArray();
        $headers = array_keys($rows[0] ?? ['sector_code' => '', 'sector_name' => '', 'indicator_code' => '', 'indicator_name' => '', 'definition' => '', 'unit' => '', 'period_label' => '', 'period_type' => '', 'geographic_level' => '', 'geographic_code' => '', 'geographic_name' => '', 'value_state' => '', 'numeric_value' => '', 'observed_on' => '', 'source_name' => '', 'source_url' => '', 'source_method' => '', 'classification' => '', 'workflow_status' => '', 'quality_note' => '', 'office_name' => '']);

        if (strtolower((string) ($this->request->getGet('format') ?? 'csv')) === 'xlsx') {
            $numericIndex = array_search('numeric_value', $headers, true);
            $data = [$headers];
            foreach ($rows as $row) {
                $line = [];
                foreach ($headers as $field) {
                    $line[] = $row[$field] ?? '';
                }
                $data[] = $line;
            }

            $this->audit('csv_export', 'indicator_observation', null, ['rows' => count($rows), 'format' => 'xlsx']);

            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="bpdd-observations-' . date('Ymd-His') . '.xlsx"')
                ->setBody(Spreadsheet::xlsxFromRows($data, $numericIndex === false ? [] : [$numericIndex]));
        }

        $stream = fopen('php://temp', 'r+');
        $headers = array_keys($rows[0] ?? ['sector_code' => '', 'sector_name' => '', 'indicator_code' => '', 'indicator_name' => '', 'definition' => '', 'unit' => '', 'period_label' => '', 'period_type' => '', 'geographic_level' => '', 'geographic_code' => '', 'geographic_name' => '', 'value_state' => '', 'numeric_value' => '', 'observed_on' => '', 'source_name' => '', 'source_url' => '', 'source_method' => '', 'classification' => '', 'workflow_status' => '', 'quality_note' => '', 'office_name' => '']);
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            $values = [];
            foreach ($headers as $field) {
                $value = $row[$field] ?? '';
                if ($field === 'numeric_value' && preg_match('/^-?\d+(\.\d+)?$/', (string) $value)) {
                    $values[] = \App\Libraries\Display::isCountUnit((string) ($row['unit'] ?? ''))
                        ? (string) (int) round((float) $value)
                        : $value;
                } else {
                    $values[] = $this->csvSafeCell($value);
                }
            }
            fputcsv($stream, $values);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        $this->audit('csv_export', 'indicator_observation', null, ['rows' => count($rows)]);
        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')->setHeader('Content-Disposition', 'attachment; filename="bpdd-observations-' . date('Ymd-His') . '.csv"')->setBody($csv);
    }

    public function errorsCsv()
    {
        $errors = session()->get('bpdd_import_errors') ?? [];
        if (! $errors) {
            return redirect()->to(site_url('data'))->with('error', 'There is no import error report to download.');
        }
        session()->remove('bpdd_import_errors');
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['row_number', 'indicator_code', 'error']);
        foreach ($errors as $error) {
            fputcsv($stream, array_map([$this, 'csvSafeCell'], [$error['row'], $error['indicator_code'], $error['error']]));
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')->setHeader('Content-Disposition', 'attachment; filename="bpdd-import-errors.csv"')->setBody($csv);
    }

    /** Raw CSV rows, so the same import loop serves CSV and Excel. */
    private function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            $rows[] = $line;
        }
        fclose($handle);

        return $rows;
    }

    public function csvSafeCell($value): string
    {
        $cell = (string) $value;
        return preg_match('/^[\s]*[=+@\-]/u', $cell) ? "'" . $cell : $cell;
    }

    private function validateRow($db, array $row, int $officeId, array &$seen, int $rowNo, array &$validRows): ?string
    {
        if (! preg_match('/^[A-Z0-9_.-]{2,64}$/i', $row['indicator_code'])) {
            return 'Indicator code is missing or invalid.';
        }
        $indicator = $db->table('indicators')->where('code', strtoupper($row['indicator_code']))->where('is_active', 1)->get()->getRowArray();
        if (! $indicator || ! $db->table('indicator_office_assignments')->where('indicator_id', $indicator['id'])->where('office_id', $officeId)->countAllResults()) {
            return 'Indicator is not active or is not assigned to the selected office.';
        }
        $period = $db->table('reporting_periods')->where('label', $row['period_label'])->where('period_type', $row['period_type'])->where('is_open', 1)->get()->getRowArray();
        if (! $period) {
            return 'Reporting period does not exist or is closed.';
        }
        if ($row['geographic_code'] !== '') {
            $geo = $db->table('geographic_units')->where('psgc_code', $row['geographic_code'])->where('level', $row['geographic_level'])->where('is_active', 1)->get()->getRowArray();
        } else {
            $geo = $db->table('geographic_units')->where('name', $row['geographic_name'])->where('level', $row['geographic_level'])->where('is_active', 1)->get()->getRowArray();
        }
        if (! $geo) {
            return 'Geographic unit was not found by its code or exact name and level.';
        }
        if (! in_array($row['value_state'], self::STATES, true)) {
            return 'Value state is not supported.';
        }
        if (($row['value_state'] === 'restricted' || $indicator['default_classification'] === 'restricted') && ! in_array($this->currentUser()['role'], ['system_administrator', 'data_protection_officer'], true)) {
            return 'Restricted records require an authorized restricted-data role.';
        }
        $numeric = $row['numeric_value'];
        if (in_array($row['value_state'], ['reported', 'estimated', 'provisional'], true)) {
            if (! preg_match('/^-?\d+(\.\d{1,6})?$/', $numeric)) {
                return 'Reported, estimated, and provisional states require a numeric value with up to six decimal places.';
            }
            if (\App\Libraries\Display::isCountUnit((string) $indicator['unit']) && (float) $numeric != floor((float) $numeric)) {
                return 'This indicator counts ' . $indicator['unit'] . '; enter a whole number.';
            }
            if (($indicator['minimum_value'] !== null && (float) $numeric < (float) $indicator['minimum_value']) || ($indicator['maximum_value'] !== null && (float) $numeric > (float) $indicator['maximum_value'])) {
                return 'Numeric value is outside the configured indicator bounds.';
            }
        } elseif ($numeric !== '') {
            return 'Non-numeric states must have a blank numeric_value.';
        }
        if ($row['source_name'] === '' || strlen($row['source_name']) > 255) {
            return 'A source name of up to 255 characters is required.';
        }
        if (strlen($row['source_url']) > 1000) {
            return 'Source URL must not exceed 1,000 characters.';
        }
        if ($row['source_url'] !== '') {
            $scheme = strtolower((string) parse_url($row['source_url'], PHP_URL_SCHEME));
            if (! filter_var($row['source_url'], FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                return 'Source URL must be a valid HTTP or HTTPS URL.';
            }
        }
        $observedOn = $row['observed_on'] !== '' ? $row['observed_on'] : null;
        if ($observedOn !== null) {
            $date = date_create_from_format('!Y-m-d', $observedOn);
            if (! $date || $date->format('Y-m-d') !== $observedOn || $observedOn < $period['starts_on'] || $observedOn > $period['ends_on']) {
                return 'Observation date must be a valid date within the reporting period.';
            }
        }
        $key = implode('|', [$indicator['id'], $period['id'], $geo['id'], $officeId]);
        if (isset($seen[$key]) || $db->table('indicator_observations')->where('indicator_id', $indicator['id'])->where('period_id', $period['id'])->where('geographic_unit_id', $geo['id'])->where('office_id', $officeId)->countAllResults() > 0) {
            return 'An observation already exists for this indicator, period, geography, and office.';
        }
        $seen[$key] = true;
        $validRows[] = ['observation' => [
            'indicator_id' => (int) $indicator['id'], 'period_id' => (int) $period['id'], 'geographic_unit_id' => (int) $geo['id'],
            'office_id' => $officeId, 'observed_on' => $observedOn, 'received_at' => date('Y-m-d H:i:s'),
            'numeric_value' => $numeric === '' ? null : $numeric, 'value_state' => $row['value_state'],
            'classification' => $row['value_state'] === 'restricted' ? 'restricted' : $indicator['default_classification'],
            'source_name' => $row['source_name'], 'source_method' => 'imported_csv', 'source_url' => $row['source_url'] ?: null,
            'quality_note' => $row['quality_note'] ?: null, 'workflow_status' => 'draft',
            'submitted_by' => null, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]];
        return null;
    }
}
