<?php

namespace App\Controllers;

use App\Libraries\ExportApprovals;
use App\Libraries\PdfReport;

use App\Libraries\FormUploader;
use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;

/**
 * Read-only access to published tables. The classification rules match the
 * rest of BPDD: the public sees public, executives see public and internal,
 * PPDO and the data protection officer see everything published.
 */
class DataFormReadController extends BaseController
{
    private DataFormModel $forms;
    private FormSubmissionModel $submissions;

    public function __construct()
    {
        $this->forms       = new DataFormModel();
        $this->submissions = new FormSubmissionModel();
    }

    public function index()
    {
        $search  = trim((string) $this->request->getGet('q'));
        $perPage = 20;
        $allowed = $this->allowedClassifications();
        $total   = $this->submissions->countPublishedFor($allowed, $search);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        return view('data_tables/index', [
            'title' => 'Published tables',
            'user'  => $this->currentUser(),
            'submissions' => $this->submissions->publishedFor($allowed, $perPage, ($page - 1) * $perPage, $search),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('data-tables') . '?' . ($search !== '' ? 'q=' . rawurlencode($search) . '&' : '') . 'page=',
        ]);
    }

    public function show(int $id)
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission
            || $submission['workflow_status'] !== 'published'
            || ! in_array($submission['classification'], $this->allowedClassifications(), true)
        ) {
            return service('response')->setStatusCode(404)->setBody('Table not found.');
        }

        return view('data_tables/show', [
            'title' => $submission['form_title'],
            'user'  => $this->currentUser(),
            'submission' => $submission,
            'columns' => $this->forms->columns((int) $submission['form_id'], (int) $submission['version_no']),
            'rows' => $this->submissions->rows((int) $submission['id'], 1000),
            'totalRows' => $this->submissions->rows((int) $submission['id'], 100000),
            'rowCount' => $this->submissions->countRows((int) $submission['id']),
        ]);
    }

    /** Print-ready page: the table and its entered answers, without the app chrome. */
    public function printable(int $id)
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission
            || $submission['workflow_status'] !== 'published'
            || ! in_array($submission['classification'], $this->allowedClassifications(), true)
        ) {
            return service('response')->setStatusCode(404)->setBody('Table not found.');
        }

        return view('data_tables/print', [
            'title' => $submission['form_title'],
            'submission' => $submission,
            'columns' => $this->forms->columns((int) $submission['form_id'], (int) $submission['version_no']),
            'rows' => $this->submissions->rows((int) $submission['id'], 5000),
            'totalRows' => $this->submissions->rows((int) $submission['id'], 100000),
            'rowCount' => $this->submissions->countRows((int) $submission['id']),
        ]);
    }

    private function exportApproved(array $submission): bool
    {
        if (! in_array($submission['classification'], ['confidential', 'restricted'], true)) {
            return true;
        }

        $user = $this->currentUser();

        return (new ExportApprovals())->approvedFor((int) $user['id'], 'data_table', (int) $submission['id']);
    }

    private function exportDenied(array $submission)
    {
        $url = site_url('export-approvals?dataset=data_table&resource=' . (int) $submission['id']);

        return $this->response->setStatusCode(403)->setBody(
            '<h1>Export approval required</h1><p>This table is ' . esc($submission['classification'])
            . '. Request approval, then download it.</p><p><a href="' . esc($url, 'attr') . '">Request export approval &rarr;</a></p>'
        );
    }
    /** The published table as a PDF report, subject to the same classification rules. */
    public function report(int $id)
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission
            || $submission['workflow_status'] !== 'published'
            || ! in_array($submission['classification'], $this->allowedClassifications(), true)
        ) {
            return service('response')->setStatusCode(404)->setBody('Table not found.');
        }
        if (! $this->exportApproved($submission)) {
            return $this->exportDenied($submission);
        }

        if ($submission['classification'] === 'restricted') {
            $this->audit('export_restricted', 'data_form', (int) $submission['id'], ['format' => 'pdf']);
        }

        $html = view('reports/table', [
            'submission' => $submission,
            'columns' => $this->forms->columns((int) $submission['form_id'], (int) $submission['version_no']),
            'rows' => $this->submissions->rows((int) $submission['id'], 1000),
            'totalRows' => $this->submissions->rows((int) $submission['id'], 100000),
            'rowCount' => $this->submissions->countRows((int) $submission['id']),
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $submission['form_code']) . '-report.pdf"')
            ->setBody(PdfReport::fromHtml($html, 'landscape'));
    }

    /** The published table as a CSV, subject to the same classification rules. */
    public function download(int $id)
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission
            || $submission['workflow_status'] !== 'published'
            || ! in_array($submission['classification'], $this->allowedClassifications(), true)
        ) {
            return service('response')->setStatusCode(404)->setBody('Table not found.');
        }

        if (! $this->exportApproved($submission)) {
            return $this->exportDenied($submission);
        }

        if ($submission['classification'] === 'restricted') {
            $this->audit('export_restricted', 'data_form', (int) $submission['id'], ['format' => 'csv']);
        }

        $uploader = new FormUploader($this->forms, $this->submissions);

        if (strtolower((string) ($this->request->getGet('format') ?? 'csv')) === 'xlsx') {
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $submission['form_code']) . '-published.xlsx"')
                ->setBody($uploader->exportXlsx((int) $submission['id'], (int) $submission['form_id'], (int) $submission['version_no']));
        }

        $csv = $uploader->export((int) $submission['id'], (int) $submission['form_id'], (int) $submission['version_no']);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $submission['form_code']) . '-published.csv"')
            ->setBody($csv);
    }

    /** Which classification levels this account may read when published. */
    private function allowedClassifications(): array
    {
        return match ((string) ($this->currentUser()['role'] ?? '')) {
            'public_viewer' => ['public'],
            'executive_read_only' => ['public', 'internal'],
            'system_administrator', 'data_protection_officer' => ['public', 'internal', 'confidential', 'restricted'],
            'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver' => ['public', 'internal', 'confidential'],
            default => ['public', 'internal'],
        };
    }
}
