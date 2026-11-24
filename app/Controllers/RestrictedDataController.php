<?php

namespace App\Controllers;

use App\Libraries\ExportApprovals;
use App\Libraries\RestrictedVault;

/**
 * The restricted-data register. Only the system administrator and the data
 * protection officer may open it or export from it, and every action is
 * recorded in the audit trail.
 */
class RestrictedDataController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        $observations = $db->table('indicator_observations o')
            ->select('o.*, i.code AS indicator_code, i.name AS indicator_name, i.unit, p.label AS period_label, g.name AS geography, office.name AS office_name')
            ->join('indicators i', 'i.id = o.indicator_id')
            ->join('reporting_periods p', 'p.id = o.period_id')
            ->join('geographic_units g', 'g.id = o.geographic_unit_id')
            ->join('offices office', 'office.id = o.office_id')
            ->where('o.classification', 'restricted')
            ->orderBy('o.updated_at', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        $submissions = $db->table('form_submissions s')
            ->select('s.*, f.code AS form_code, f.title AS form_title, p.label AS period_label, office.name AS office_name, (SELECT COUNT(*) FROM ' . $db->DBPrefix . 'form_rows r WHERE r.submission_id = s.id) AS row_count')
            ->join('data_forms f', 'f.id = s.form_id')
            ->join('reporting_periods p', 'p.id = s.period_id')
            ->join('offices office', 'office.id = s.office_id', 'left')
            ->where('s.classification', 'restricted')
            ->orderBy('s.id', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        $vault = new RestrictedVault();
        foreach ($observations as &$restrictedRow) { $restrictedRow = $vault->revealRow($restrictedRow); }
        unset($restrictedRow);

        $this->audit('view_restricted_store', 'restricted_data', null, [
            'observations' => count($observations),
            'submissions' => count($submissions),
        ]);

        return view('admin/restricted/index', [
            'title' => 'Restricted data',
            'user' => $this->currentUser(),
            'observations' => $observations,
            'submissions' => $submissions,
        ]);
    }

    public function observationsCsv()
    {
        $user = $this->currentUser();
        if (! (new ExportApprovals())->approvedFor((int) $user['id'], 'restricted_observations', null)) {
            return redirect()->to(site_url('export-approvals?dataset=restricted_observations'))
                ->with('error', 'An approved export request is required for restricted observations.');
        }

        $db = db_connect();
        $rows = $db->table('indicator_observations o')
            ->select('i.code AS indicator_code, i.name AS indicator_name, i.unit, p.label AS period_label, g.name AS geography, office.name AS office_name, o.value_state, o.numeric_value, o.observed_on, o.source_name, o.source_url, o.quality_note, o.workflow_status')
            ->join('indicators i', 'i.id = o.indicator_id')
            ->join('reporting_periods p', 'p.id = o.period_id')
            ->join('geographic_units g', 'g.id = o.geographic_unit_id')
            ->join('offices office', 'office.id = o.office_id')
            ->where('o.classification', 'restricted')
            ->orderBy('p.starts_on', 'DESC')
            ->get()->getResultArray();

        $headers = ['indicator_code', 'indicator_name', 'period_label', 'geography', 'office_name', 'value_state', 'numeric_value', 'observed_on', 'source_name', 'source_url', 'quality_note', 'workflow_status'];
        $vault = new RestrictedVault();
        foreach ($rows as &$restrictedRow) { $restrictedRow = $vault->revealRow($restrictedRow); }
        unset($restrictedRow);
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $headers);
        foreach ($rows as $row) {
            $line = [];
            foreach ($headers as $header) {
                if ($header === 'numeric_value' && is_numeric($row[$header]) && \App\Libraries\Display::isCountUnit((string) ($row['unit'] ?? ''))) {
                    $line[] = (string) (int) round((float) $row[$header]);
                } else {
                    $line[] = $this->safe((string) ($row[$header] ?? ''));
                }
            }
            fputcsv($stream, $line);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $this->audit('export_restricted', 'restricted_data', null, ['rows' => count($rows)]);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-restricted-observations-' . date('Ymd-His') . '.csv"')
            ->setBody($csv);
    }

    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }
}
