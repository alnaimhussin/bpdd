<?php

namespace App\Controllers;

use App\Libraries\FormUploader;
use App\Libraries\PdfReport;
use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;

/**
 * Anonymous access to tables that PPDO has published as public. No session,
 * no sidebar: a small public page for the provincial website.
 */
class PublicTablesController extends BaseController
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
        $search  = trim((string) ($this->request->getGet('q') ?? ''));
        $perPage = 20;
        $total   = $this->submissions->countPublishedFor(['public'], $search);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        return view('public_tables/index', [
            'submissions' => $this->submissions->publishedFor(['public'], $perPage, ($page - 1) * $perPage, $search),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('published-tables') . '?' . ($search !== '' ? 'q=' . rawurlencode($search) . '&' : '') . 'page=',
        ]);
    }

    public function show(int $id)
    {
        $submission = $this->publicSubmission($id);
        if (! $submission) {
            return $this->notFound();
        }

        return view('public_tables/show', [
            'submission' => $submission,
            'columns' => $this->forms->columns((int) $submission['form_id'], (int) $submission['version_no']),
            'rows' => $this->submissions->rows((int) $submission['id'], 1000),
            'totalRows' => $this->submissions->rows((int) $submission['id'], 100000),
            'rowCount' => $this->submissions->countRows((int) $submission['id']),
        ]);
    }

    public function download(int $id)
    {
        $submission = $this->publicSubmission($id);
        if (! $submission) {
            return $this->notFound();
        }

        $uploader = new FormUploader($this->forms, $this->submissions);
        $csv = $uploader->export((int) $submission['id'], (int) $submission['form_id'], (int) $submission['version_no']);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $submission['form_code']) . '-published.csv"')
            ->setBody($csv);
    }

    /** The public table as a PDF report. */
    public function report(int $id)
    {
        $submission = $this->publicSubmission($id);
        if (! $submission) {
            return $this->notFound();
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

    /** Only a published, public submission may be read anonymously. */
    private function publicSubmission(int $id): ?array
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission
            || $submission['workflow_status'] !== 'published'
            || $submission['classification'] !== 'public'
        ) {
            return null;
        }

        return $submission;
    }

    private function notFound()
    {
        return service('response')->setStatusCode(404)->setBody('Table not found.');
    }
}
