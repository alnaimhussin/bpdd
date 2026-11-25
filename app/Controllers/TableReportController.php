<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Printable/exportable report of every table in the register.
 */
class TableReportController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $filters = $this->filters();
        $rows = $this->rows($db, $filters);

        $total = count($rows);
        $active = count(array_filter($rows, static fn ($row) => $row['status'] === 'active'));
        $withQuestions = count(array_filter($rows, static fn ($row) => (int) $row['columns_count'] > 0));
        $withSubmissions = count(array_filter($rows, static fn ($row) => (int) $row['submissions'] > 0));
        $published = count(array_filter($rows, static fn ($row) => ($row['last_status'] ?? '') === 'published'));

        return view('admin/table_report', [
            'title' => 'Table register report',
            'user' => $this->currentUser(),
            'rows' => $rows,
            'maps' => $this->maps($db, $filters),
            'projects' => $this->projects($db, $filters),
            'filters' => $filters,
            'offices' => $db->table('offices')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'tags' => $db->table('cross_cutting_tags')->orderBy('name')->get()->getResultArray(),
            'sectors' => $db->table('sectors')->orderBy('sort_order')->get()->getResultArray(),
            'subsectors' => $db->table('sub_sectors')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'geographies' => $db->table('geographic_units')->where('is_active', 1)->whereIn('level', ['province', 'city', 'municipality'])->orderBy('level')->orderBy('name')->get()->getResultArray(),
            'counts' => [
                'maps' => count($this->maps($db, $filters)),
                'projects' => count($this->projects($db, $filters)),
                'tables' => $total,
                'active' => $active,
                'questions' => $withQuestions,
                'submitted' => $withSubmissions,
                'published' => $published,
            ],
        ]);
    }

    /** Printable register with the latest entered data for every matching table. */
    public function printable()
    {
        $db = db_connect();
        $filters = $this->filters();
        $tables = $this->rows($db, $filters);

        foreach ($tables as &$table) {
            $submission = $db->table('form_submissions fs')
                ->select('fs.id, fs.version_no, fs.workflow_status, fs.classification, fs.source_name, fs.published_at, p.label AS period_label, o.name AS office_name')
                ->join('reporting_periods p', 'p.id = fs.period_id', 'left')
                ->join('offices o', 'o.id = fs.office_id', 'left')
                ->where('fs.form_id', (int) $table['id'])
                ->orderBy('fs.id', 'DESC')
                ->get()->getRowArray();
            $table['submission'] = $submission;
            $table['columns'] = [];
            $table['data_rows'] = [];
            if (! $submission) {
                continue;
            }
            $table['columns'] = $db->table('form_columns')
                ->where('form_id', (int) $table['id'])
                ->where('version_no', (int) $submission['version_no'])
                ->orderBy('sort_order')
                ->get()->getResultArray();
            foreach ($db->table('form_rows')->where('submission_id', (int) $submission['id'])->orderBy('row_no')->get()->getResultArray() as $row) {
                $values = json_decode((string) $row['data_json'], true);
                $table['data_rows'][] = ['label' => $row['row_label'], 'values' => is_array($values) ? $values : []];
            }
        }
        unset($table);

        return view('reports/table_register_print', [
            'tables' => $tables,
            'generatedAt' => date('Y-m-d H:i'),
            'filters' => $filters,
            'maps' => $this->maps($db, $filters),
            'projects' => $this->projects($db, $filters),
        ]);
    }

    /** Printable pages of every matching map, one map per page. */
    public function printMaps()
    {
        $db = db_connect();
        $filters = $this->filters();

        return view('reports/map_register_print', [
            'maps' => $this->maps($db, $filters),
            'projects' => $this->projects($db, $filters),
            'generatedAt' => date('Y-m-d H:i'),
            'filters' => $filters,
        ]);
    }

    public function csv(): ResponseInterface
    {
        $db = db_connect();
        $filters = $this->filters();
        $rows = $this->rows($db, $filters);

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['code', 'table', 'sector', 'sub_sector', 'supplied_by', 'tags', 'classification', 'state', 'questions', 'submissions', 'rows', 'last_status', 'required']);
        foreach ($rows as $row) {
            fputcsv($stream, [
                $row['code'],
                $row['title'],
                $row['sector_name'] ?? '',
                $row['sub_sector_name'] ?? '',
                $row['office_name'] ?? '',
                $row['tag_names'] ?? '',
                $row['classification'],
                $row['status'],
                (int) $row['columns_count'],
                (int) $row['submissions'],
                (int) $row['rows_count'],
                $row['last_status'] ?? 'No submission',
                $row['is_required'] ? 'Yes' : 'No',
            ]);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $this->audit('csv_export', 'table_register', null, ['rows' => count($rows)]);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-table-register-' . date('Ymd-His') . '.csv"')
            ->setBody($csv);
    }

    private function filters(): array
    {
        return [
            'q' => trim((string) ($this->request->getGet('q') ?? '')),
            'sector_id' => (int) ($this->request->getGet('sector_id') ?? 0),
            'sub_sector_id' => (int) ($this->request->getGet('sub_sector_id') ?? 0),
            'office_id' => (int) ($this->request->getGet('office_id') ?? 0),
            'geography_id' => (int) ($this->request->getGet('geography_id') ?? 0),
            'state' => trim((string) ($this->request->getGet('state') ?? '')),
            'tag_id' => (int) ($this->request->getGet('tag_id') ?? 0),
        ];
    }

    private function rows($db, array $filters): array
    {
        $forms = $db->prefixTable('data_forms');
        $submissions = $db->prefixTable('form_submissions');
        $rowsTable = $db->prefixTable('form_rows');
        $columnsTable = $db->prefixTable('form_columns');
        $sectors = $db->prefixTable('sectors');
        $subsectors = $db->prefixTable('sub_sectors');
        $offices = $db->prefixTable('offices');
        $indicatorTags = $db->prefixTable('indicator_tags');
        $tagsTable = $db->prefixTable('cross_cutting_tags');

        $sql = "SELECT f.id, f.code, f.title, f.classification, f.status, f.is_required,
                       s.name AS sector_name, ss.name AS sub_sector_name, o.name AS office_name,
                       (SELECT COUNT(*) FROM {$columnsTable} c WHERE c.form_id = f.id) AS columns_count,
                       (SELECT COUNT(*) FROM {$submissions} fs WHERE fs.form_id = f.id) AS submissions,
                       (SELECT COUNT(*) FROM {$rowsTable} fr
                         JOIN {$submissions} fs2 ON fs2.id = fr.submission_id
                         WHERE fs2.form_id = f.id) AS rows_count,
                       (SELECT fs3.workflow_status FROM {$submissions} fs3
                         WHERE fs3.form_id = f.id ORDER BY fs3.id DESC LIMIT 1) AS last_status,
                       (SELECT GROUP_CONCAT(DISTINCT t.name ORDER BY t.name SEPARATOR ', ')
                          FROM {$columnsTable} fc
                          JOIN {$indicatorTags} it ON it.indicator_id = fc.linked_indicator_id
                          JOIN {$tagsTable} t ON t.id = it.tag_id
                         WHERE fc.form_id = f.id) AS tag_names
                FROM {$forms} f
                LEFT JOIN {$sectors} s ON s.id = f.sector_id
                LEFT JOIN {$subsectors} ss ON ss.id = f.sub_sector_id
                LEFT JOIN {$offices} o ON o.id = f.owner_office_id
                WHERE 1 = 1";
        $params = [];
        if ($filters['q'] !== '') {
            $sql .= ' AND (f.code LIKE ? OR f.title LIKE ?)';
            $params[] = '%' . $filters['q'] . '%';
            $params[] = '%' . $filters['q'] . '%';
        }
        if ($filters['sector_id'] > 0) {
            $sql .= ' AND f.sector_id = ?';
            $params[] = $filters['sector_id'];
        }
        if ($filters['sub_sector_id'] > 0) {
            $sql .= ' AND f.sub_sector_id = ?';
            $params[] = $filters['sub_sector_id'];
        }
        if ($filters['geography_id'] > 0) {
            $sql .= " AND EXISTS (SELECT 1 FROM {$rowsTable} r2 JOIN {$submissions} fs4 ON fs4.id = r2.submission_id WHERE fs4.form_id = f.id AND r2.geography_id = ?)";
            $params[] = $filters['geography_id'];
        }
        if ($filters['office_id'] > 0) {
            $sql .= ' AND f.owner_office_id = ?';
            $params[] = $filters['office_id'];
        }
        if ($filters['tag_id'] > 0) {
            $sql .= " AND EXISTS (SELECT 1 FROM {$columnsTable} fc2 JOIN {$indicatorTags} it2 ON it2.indicator_id = fc2.linked_indicator_id WHERE fc2.form_id = f.id AND it2.tag_id = ?)";
            $params[] = $filters['tag_id'];
        }
        if (in_array($filters['state'], ['active', 'inactive'], true)) {
            $sql .= ' AND f.status = ?';
            $params[] = $filters['state'];
        }
        $sql .= ' ORDER BY f.code';

        return $db->query($sql, $params)->getResultArray();
    }

    private function maps($db, array $filters): array
    {
        $mapsTable = $db->prefixTable('maps');
        $sectors = $db->prefixTable('sectors');
        $subsectors = $db->prefixTable('sub_sectors');
        $offices = $db->prefixTable('offices');
        $geographies = $db->prefixTable('geographic_units');

        $sql = "SELECT m.id, m.code, m.title, m.map_type, m.image_path,
                       s.name AS sector_name, ss.name AS sub_sector_name,
                       o.name AS office_name, g.name AS geography_name
                FROM {$mapsTable} m
                LEFT JOIN {$sectors} s ON s.id = m.sector_id
                LEFT JOIN {$subsectors} ss ON ss.id = m.sub_sector_id
                LEFT JOIN {$offices} o ON o.id = m.office_id
                LEFT JOIN {$geographies} g ON g.id = m.geographic_unit_id
                WHERE 1 = 1";
        $params = [];
        if ($filters['sector_id'] > 0) {
            $sql .= ' AND m.sector_id = ?';
            $params[] = $filters['sector_id'];
        }
        if ($filters['sub_sector_id'] > 0) {
            $sql .= ' AND m.sub_sector_id = ?';
            $params[] = $filters['sub_sector_id'];
        }
        if ($filters['office_id'] > 0) {
            $sql .= ' AND m.office_id = ?';
            $params[] = $filters['office_id'];
        }
        if ($filters['geography_id'] > 0) {
            $sql .= ' AND m.geographic_unit_id = ?';
            $params[] = $filters['geography_id'];
        }
        $sql .= ' ORDER BY m.code';

        return $db->query($sql, $params)->getResultArray();
    }

    private function projects($db, array $filters): array
    {
        $projects = $db->prefixTable('projects');
        $sectors = $db->prefixTable('sectors');
        $offices = $db->prefixTable('offices');
        $geographies = $db->prefixTable('geographic_units');

        $sql = "SELECT p.id, p.title, p.status, p.classification, p.funding_source, p.approved_amount,
                       p.starts_on, p.ends_on, p.physical_accomplishment, p.financial_accomplishment,
                       s.name AS sector_name, o.name AS office_name, g.name AS geography_name
                FROM {$projects} p
                LEFT JOIN {$sectors} s ON s.id = p.sector_id
                LEFT JOIN {$offices} o ON o.id = p.office_id
                LEFT JOIN {$geographies} g ON g.id = p.geographic_unit_id
                WHERE 1 = 1";
        $params = [];
        if ($filters['sector_id'] > 0) {
            $sql .= ' AND p.sector_id = ?';
            $params[] = $filters['sector_id'];
        }
        if ($filters['office_id'] > 0) {
            $sql .= ' AND p.office_id = ?';
            $params[] = $filters['office_id'];
        }
        if ($filters['geography_id'] > 0) {
            $sql .= ' AND p.geographic_unit_id = ?';
            $params[] = $filters['geography_id'];
        }
        $sql .= ' ORDER BY p.title';

        return $db->query($sql, $params)->getResultArray();
    }
}
