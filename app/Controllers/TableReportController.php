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
            'filters' => $filters,
            'offices' => $db->table('offices')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'sectors' => $db->table('sectors')->orderBy('sort_order')->get()->getResultArray(),
            'counts' => [
                'tables' => $total,
                'active' => $active,
                'questions' => $withQuestions,
                'submitted' => $withSubmissions,
                'published' => $published,
            ],
        ]);
    }

    public function csv(): ResponseInterface
    {
        $db = db_connect();
        $filters = $this->filters();
        $rows = $this->rows($db, $filters);

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['code', 'table', 'sector', 'supplied_by', 'classification', 'state', 'questions', 'submissions', 'rows', 'last_status', 'required']);
        foreach ($rows as $row) {
            fputcsv($stream, [
                $row['code'],
                $row['title'],
                $row['sector_name'] ?? '',
                $row['office_name'] ?? '',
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
            'office_id' => (int) ($this->request->getGet('office_id') ?? 0),
            'state' => trim((string) ($this->request->getGet('state') ?? '')),
        ];
    }

    private function rows($db, array $filters): array
    {
        $forms = $db->prefixTable('data_forms');
        $submissions = $db->prefixTable('form_submissions');
        $rowsTable = $db->prefixTable('form_rows');
        $columnsTable = $db->prefixTable('form_columns');
        $sectors = $db->prefixTable('sectors');
        $offices = $db->prefixTable('offices');

        $sql = "SELECT f.id, f.code, f.title, f.classification, f.status, f.is_required,
                       s.name AS sector_name, o.name AS office_name,
                       (SELECT COUNT(*) FROM {$columnsTable} c WHERE c.form_id = f.id) AS columns_count,
                       (SELECT COUNT(*) FROM {$submissions} fs WHERE fs.form_id = f.id) AS submissions,
                       (SELECT COUNT(*) FROM {$rowsTable} fr
                         JOIN {$submissions} fs2 ON fs2.id = fr.submission_id
                         WHERE fs2.form_id = f.id) AS rows_count,
                       (SELECT fs3.workflow_status FROM {$submissions} fs3
                         WHERE fs3.form_id = f.id ORDER BY fs3.id DESC LIMIT 1) AS last_status
                FROM {$forms} f
                LEFT JOIN {$sectors} s ON s.id = f.sector_id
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
        if ($filters['office_id'] > 0) {
            $sql .= ' AND f.owner_office_id = ?';
            $params[] = $filters['office_id'];
        }
        if (in_array($filters['state'], ['active', 'inactive'], true)) {
            $sql .= ' AND f.status = ?';
            $params[] = $filters['state'];
        }
        $sql .= ' ORDER BY f.code';

        return $db->query($sql, $params)->getResultArray();
    }
}
