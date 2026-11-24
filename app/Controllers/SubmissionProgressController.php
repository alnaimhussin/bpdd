<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Progress of every data-table submission: what was submitted, by which
 * office, in which period and where it sits in the workflow.
 */
class SubmissionProgressController extends BaseController
{
    private const STATUSES = ['draft', 'submitted', 'validated', 'returned_for_correction', 'published'];

    public function index()
    {
        $db = db_connect();
        $filters = $this->filters();
        $rows = $this->rows($filters);

        $statusCounts = [];
        foreach ($db->table('form_submissions')->select('workflow_status, COUNT(*) AS total')->groupBy('workflow_status')->get()->getResultArray() as $row) {
            $statusCounts[$row['workflow_status']] = (int) $row['total'];
        }
        $statusChart = [];
        foreach (self::STATUSES as $status) {
            $statusChart[$status] = $statusCounts[$status] ?? 0;
        }

        $officeRows = $db->table('form_submissions s')
            ->select('o.name AS label, COUNT(*) AS total')
            ->join('offices o', 'o.id = s.office_id')
            ->groupBy('o.name')
            ->orderBy('total', 'DESC')
            ->get()->getResultArray();

        $rowsTotal = 0;
        foreach ($rows as $row) {
            $rowsTotal += (int) $row['row_count'];
        }

        return view('admin/submission_progress', [
            'title' => 'Submission progress',
            'user' => $this->currentUser(),
            'rows' => $rows,
            'filters' => $filters,
            'offices' => $db->table('offices')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'periods' => $db->table('reporting_periods')->orderBy('starts_on', 'DESC')->get()->getResultArray(),
            'statuses' => self::STATUSES,
            'statusChart' => $statusChart,
            'officeChart' => $officeRows,
            'counts' => [
                'submissions' => array_sum($statusCounts),
                'submitted' => $statusCounts['submitted'] ?? 0,
                'validated' => $statusCounts['validated'] ?? 0,
                'published' => $statusCounts['published'] ?? 0,
                'returned' => $statusCounts['returned_for_correction'] ?? 0,
                'rows' => $rowsTotal,
            ],
        ]);
    }

    public function csv(): ResponseInterface
    {
        $rows = $this->rows($this->filters());
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['table_code', 'table', 'office', 'period', 'status', 'classification', 'rows', 'submitted_by', 'submitted_at', 'review_note']);
        foreach ($rows as $row) {
            fputcsv($stream, [
                $row['code'],
                $row['title'],
                $row['office_name'],
                $row['period_label'],
                $row['workflow_status'],
                $row['classification'],
                (int) $row['row_count'],
                $row['submitter_name'] ?? '',
                $row['submitted_at'] ?? '',
                $row['review_note'] ?? '',
            ]);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $this->audit('csv_export', 'submission_progress', null, ['rows' => count($rows)]);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-submission-progress-' . date('Ymd-His') . '.csv"')
            ->setBody($csv);
    }

    private function filters(): array
    {
        return [
            'status' => trim((string) ($this->request->getGet('status') ?? '')),
            'office_id' => (int) ($this->request->getGet('office_id') ?? 0),
            'period_id' => (int) ($this->request->getGet('period_id') ?? 0),
            'q' => trim((string) ($this->request->getGet('q') ?? '')),
        ];
    }

    private function rows(array $filters): array
    {
        $db = db_connect();
        $rowsTable = $db->prefixTable('form_rows');

        $query = $db->table('form_submissions s')
            ->select("s.id, s.workflow_status, s.classification, s.submitted_at, s.review_note, s.period_id,
                      f.code, f.title, o.name AS office_name, p.label AS period_label, u.full_name AS submitter_name,
                      (SELECT COUNT(*) FROM {$rowsTable} r WHERE r.submission_id = s.id) AS row_count")
            ->join('data_forms f', 'f.id = s.form_id')
            ->join('offices o', 'o.id = s.office_id', 'left')
            ->join('reporting_periods p', 'p.id = s.period_id', 'left')
            ->join('users u', 'u.id = s.submitted_by', 'left')
            ->orderBy('s.id', 'DESC');

        if (in_array($filters['status'], self::STATUSES, true)) {
            $query->where('s.workflow_status', $filters['status']);
        }
        if ($filters['office_id'] > 0) {
            $query->where('s.office_id', $filters['office_id']);
        }
        if ($filters['period_id'] > 0) {
            $query->where('s.period_id', $filters['period_id']);
        }
        if ($filters['q'] !== '') {
            $query->groupStart()
                ->like('f.code', $filters['q'])
                ->orLike('f.title', $filters['q'])
                ->orLike('o.name', $filters['q'])
                ->groupEnd();
        }

        return $query->get()->getResultArray();
    }
}
