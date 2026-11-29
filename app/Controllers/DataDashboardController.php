<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Charts and completeness tables for the data-table register and the map
 * register. Read-only; the underlying screens remain the place to edit.
 */
class DataDashboardController extends BaseController
{
    private const NUMERIC_TYPES = ['NUMBER', 'DECIMAL', 'PERCENT', 'CURRENCY'];

    public function index()
    {
        $db = db_connect();
        $tagId = (int) ($this->request->getGet('tag_id') ?? 0);
        $tags = $db->table('cross_cutting_tags')->select('id, name')->orderBy('name')->get()->getResultArray();

        $formsTable = $db->prefixTable('data_forms');
        $submissionsTable = $db->prefixTable('form_submissions');
        $rowsTable = $db->prefixTable('form_rows');
        $sectorsTable = $db->prefixTable('sectors');
        $columnsTable = $db->prefixTable('form_columns');
        $indicatorTags = $db->prefixTable('indicator_tags');

        $tagSql = $tagId > 0
            ? " AND EXISTS (SELECT 1 FROM {$columnsTable} fc JOIN {$indicatorTags} it ON it.indicator_id = fc.linked_indicator_id WHERE fc.form_id = f.id AND it.tag_id = ?)"
            : '';
        $forms = $db->query(
            "SELECT f.id, f.code, f.title, f.status,
                    COALESCE(s.name, 'Unassigned') AS sector_name,
                    (SELECT COUNT(*) FROM {$submissionsTable} fs WHERE fs.form_id = f.id) AS submissions,
                    (SELECT COUNT(*) FROM {$rowsTable} fr
                      JOIN {$submissionsTable} fs2 ON fs2.id = fr.submission_id
                      WHERE fs2.form_id = f.id) AS rows_count,
                    (SELECT fs3.workflow_status FROM {$submissionsTable} fs3
                      WHERE fs3.form_id = f.id ORDER BY fs3.id DESC LIMIT 1) AS last_status
             FROM {$formsTable} f
             LEFT JOIN {$sectorsTable} s ON s.id = f.sector_id
             WHERE 1 = 1 {$tagSql}
             ORDER BY f.code",
            $tagId > 0 ? [$tagId] : []
        )->getResultArray();

        $officesTable = $db->prefixTable('offices');
        $periodsTable = $db->prefixTable('reporting_periods');
        $submittedTagSql = $tagId > 0
            ? "AND EXISTS (SELECT 1 FROM {$columnsTable} fc JOIN {$indicatorTags} it ON it.indicator_id = fc.linked_indicator_id WHERE fc.form_id = f.id AND it.tag_id = ?)"
            : '';
        $submittedTables = $db->query(
            "SELECT s.id, s.workflow_status, s.submitted_at, f.code, f.title,
                    o.name AS office_name, p.label AS period_label,
                    (SELECT COUNT(*) FROM {$rowsTable} r WHERE r.submission_id = s.id) AS rows_count
             FROM {$submissionsTable} s
             JOIN {$formsTable} f ON f.id = s.form_id
             LEFT JOIN {$officesTable} o ON o.id = s.office_id
             LEFT JOIN {$periodsTable} p ON p.id = s.period_id
             WHERE s.id = (SELECT MAX(s2.id) FROM {$submissionsTable} s2 WHERE s2.form_id = s.form_id)
               {$submittedTagSql}
             ORDER BY s.id DESC",
            $tagId > 0 ? [$tagId] : []
        )->getResultArray();
        $maps = $db->table('maps m')
            ->select('m.id, m.code, m.title, m.map_type, m.image_path, m.is_active, COALESCE(s.name, \'Unassigned\') AS sector_name')
            ->join('sectors s', 's.id = m.sector_id', 'left')
            ->orderBy('m.code', 'ASC')
            ->get()->getResultArray();

        $statusRows = $db->table('form_submissions')
            ->select('workflow_status, COUNT(*) AS total')
            ->groupBy('workflow_status')
            ->get()->getResultArray();
        $statusCounts = [];
        foreach ($statusRows as $row) {
            $statusCounts[$row['workflow_status']] = (int) $row['total'];
        }
        $statusOrder = ['draft', 'submitted', 'validated', 'returned_for_correction', 'published'];
        $statusChart = [];
        foreach ($statusOrder as $status) {
            $statusChart[$status] = $statusCounts[$status] ?? 0;
        }

        $tableSectorQuery = $db->table('data_forms f')
            ->select('COALESCE(s.name, \'Unassigned\') AS label, COUNT(*) AS total')
            ->join('sectors s', 's.id = f.sector_id', 'left');
        if ($tagId > 0) {
            $tableSectorQuery->where(
                "EXISTS (SELECT 1 FROM {$columnsTable} fc JOIN {$indicatorTags} it ON it.indicator_id = fc.linked_indicator_id WHERE fc.form_id = f.id AND it.tag_id = {$tagId})",
                null,
                false
            );
        }
        $tableSectorRows = $tableSectorQuery->groupBy('label')->orderBy('label')->get()->getResultArray();
        $mapSectorRows = $db->table('maps m')
            ->select('COALESCE(s.name, \'Unassigned\') AS label, COUNT(*) AS total')
            ->join('sectors s', 's.id = m.sector_id', 'left')
            ->groupBy('label')
            ->orderBy('label')
            ->get()->getResultArray();

        $rowsCollected = 0;
        foreach ($forms as $form) {
            $rowsCollected += (int) $form['rows_count'];
        }

        $chartTables = $this->publishedTables($tagId);
        usort($chartTables, static fn ($a, $b) => $b['rows'] <=> $a['rows']);
        $initialChart = $chartTables === []
            ? ['labels' => [], 'values' => [], 'note' => 'No data table has a published submission yet.']
            : $this->chartPayload((int) $chartTables[0]['id'], (string) $chartTables[0]['columns'][0]['key']);

        return view('admin/data_dashboard', [
            'title' => 'Data dashboard',
            'user' => $this->currentUser(),
            'forms' => $forms,
            'submittedTables' => $submittedTables,
            'maps' => $maps,
            'statusCounts' => $statusCounts,
            'statusChart' => $statusChart,
            'tableSectors' => $tableSectorRows,
            'mapSectors' => $mapSectorRows,
            'chartTables' => $chartTables,
            'initialChart' => $initialChart,
            'tagRows' => \App\Libraries\TagSummary::rows($db),
            'tags' => $tags,
            'tagId' => $tagId,
            'counts' => [
                'tables' => count($forms),
                'submissions' => array_sum($statusCounts),
                'rows' => $rowsCollected,
                'published' => $statusCounts['published'] ?? 0,
                'maps' => count($maps),
                'maps_with_image' => count(array_filter($maps, static fn ($map) => ! empty($map['image_path']))),
            ],
        ]);
    }

    public function chartData(): ResponseInterface
    {
        $formId = (int) ($this->request->getGet('form_id') ?? 0);
        $column = trim((string) ($this->request->getGet('column') ?? ''));

        return $this->response->setJSON($this->chartPayload($formId, $column));
    }

    /**
     * Published tables with their numeric questions, newest submission first.
     */
    private function publishedTables(int $tagId = 0): array
    {
        $db = db_connect();
        $submissions = $db->table('form_submissions fs')
            ->select('fs.id, fs.form_id, fs.version_no, f.code, f.title, p.label AS period_label')
            ->join('data_forms f', 'f.id = fs.form_id')
            ->join('reporting_periods p', 'p.id = fs.period_id', 'left')
            ->where('fs.workflow_status', 'published');
        if ($tagId > 0) {
            $columns = $db->prefixTable('form_columns');
            $indicatorTags = $db->prefixTable('indicator_tags');
            $submissions->where(
                "EXISTS (SELECT 1 FROM {$columns} fc JOIN {$indicatorTags} it ON it.indicator_id = fc.linked_indicator_id WHERE fc.form_id = f.id AND it.tag_id = {$tagId})",
                null,
                false
            );
        }
        $submissions = $submissions->orderBy('fs.id', 'DESC')->get()->getResultArray();

        $latest = [];
        foreach ($submissions as $submission) {
            $formId = (int) $submission['form_id'];
            if (isset($latest[$formId])) {
                continue;
            }
            $columns = $db->table('form_columns')
                ->where('form_id', $formId)
                ->where('version_no', (int) $submission['version_no'])
                ->whereIn('data_type', self::NUMERIC_TYPES)
                ->orderBy('sort_order')
                ->get()->getResultArray();
            if ($columns === []) {
                continue;
            }
            $rows = $db->table('form_rows')->where('submission_id', (int) $submission['id'])->countAllResults();
            if ($rows < 1) {
                continue;
            }
            $latest[$formId] = [
                'id' => $formId,
                'label' => $submission['code'] . ' · ' . $submission['title'],
                'period' => $submission['period_label'] ?? '',
                'rows' => $rows,
                'columns' => array_map(static fn ($column) => [
                    'key' => $column['column_key'],
                    'label' => $column['heading'] . ($column['unit'] ? ' (' . $column['unit'] . ')' : ''),
                ], $columns),
            ];
        }

        return array_values($latest);
    }

    private function chartPayload(int $formId, string $columnKey): array
    {
        $db = db_connect();
        $submission = $db->table('form_submissions fs')
            ->select('fs.id, fs.version_no, f.code, f.title, p.label AS period_label')
            ->join('data_forms f', 'f.id = fs.form_id')
            ->join('reporting_periods p', 'p.id = fs.period_id', 'left')
            ->where('fs.form_id', $formId)
            ->where('fs.workflow_status', 'published')
            ->orderBy('fs.id', 'DESC')
            ->get()->getRowArray();
        if (! $submission) {
            return ['labels' => [], 'values' => [], 'note' => 'This table has no published submission yet.'];
        }

        $columns = $db->table('form_columns')
            ->where('form_id', $formId)
            ->where('version_no', (int) $submission['version_no'])
            ->whereIn('data_type', self::NUMERIC_TYPES)
            ->orderBy('sort_order')
            ->get()->getResultArray();
        if ($columns === []) {
            return ['labels' => [], 'values' => [], 'note' => 'This table has no numeric question.'];
        }

        $chosen = null;
        foreach ($columns as $column) {
            if ($columnKey !== '' && $column['column_key'] === $columnKey) {
                $chosen = $column;
                break;
            }
        }
        $chosen ??= $columns[0];

        $rows = $db->table('form_rows r')
            ->select('r.row_no, r.row_label, r.data_json, g.name AS geo_name')
            ->join('geographic_units g', 'g.id = r.geography_id', 'left')
            ->where('r.submission_id', (int) $submission['id'])
            ->orderBy('r.row_no', 'ASC')
            ->get()->getResultArray();

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $data = json_decode((string) $row['data_json'], true);
            $raw = is_array($data) ? ($data[$chosen['column_key']] ?? null) : null;
            if (! is_string($raw) && ! is_numeric($raw)) {
                continue;
            }
            $number = is_string($raw) ? str_replace([',', ' '], '', $raw) : $raw;
            if (! is_numeric($number)) {
                continue;
            }
            $labels[] = $row['geo_name'] ?: ($row['row_label'] ?: 'Row ' . $row['row_no']);
            $values[] = (float) $number;
        }

        return [
            'form_id' => $formId,
            'labels' => $labels,
            'values' => $values,
            'column' => $chosen['heading'],
            'column_key' => $chosen['column_key'],
            'unit' => $chosen['unit'] ?? '',
            'table' => $submission['code'] . ' · ' . $submission['title'],
            'period' => $submission['period_label'] ?? '',
            'note' => $labels === []
                ? 'The chosen question has no numeric values in this submission.'
                : $submission['code'] . ' · ' . $submission['title'] . ' · ' . count($labels) . ' rows'
                    . ($submission['period_label'] ? ' · ' . $submission['period_label'] : ''),
        ];
    }
}
