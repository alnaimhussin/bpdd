<?php

namespace App\Controllers;

use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;

/**
 * PPDO's side of data tables: the queue of submissions and the
 * validate / return / publish decisions. Mirrors the observation workflow:
 * a submitter cannot validate its own table, and a validator cannot publish
 * its own validation unless it is the system administrator.
 */
class DataFormReviewController extends BaseController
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
        return view('data_forms/review_index', [
            'title' => 'Data reviews',
            'user'  => $this->currentUser(),
            'submissions' => $this->submissions->reviewQueue(),
        ]);
    }

    public function show(int $id)
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission) {
            return redirect()->to(site_url('data-forms/review'))->with('error', 'That submission does not exist.');
        }

        return view('data_forms/review_show', [
            'title' => 'Review — ' . $submission['form_title'],
            'user'  => $this->currentUser(),
            'submission' => $submission,
            'columns' => $this->forms->columns((int) $submission['form_id'], (int) $submission['version_no']),
            'rows' => $this->submissions->rows((int) $submission['id'], 500),
            'rowCount' => $this->submissions->countRows((int) $submission['id']),
            'revisions' => $this->submissions->revisions((int) $submission['id']),
        ]);
    }

    public function validateSubmission(int $id)
    {
        $submission = $this->submissions->find($id);
        if (! $submission) {
            return $this->back('That submission does not exist.');
        }
        if ($submission['workflow_status'] !== 'submitted') {
            return $this->back('Only a submitted table can be validated.');
        }

        $userId = (int) ($this->currentUser()['id'] ?? 0);
        if ((int) $submission['submitted_by'] === $userId) {
            return $this->back('The office that submitted a table cannot validate it.');
        }

        $note = trim((string) $this->request->getPost('review_note'));

        $this->submissions->update($id, [
            'workflow_status' => 'validated',
            'validated_by'    => $userId,
            'validated_at'    => date('Y-m-d H:i:s'),
            'review_note'     => $note !== '' ? $note : null,
        ]);
        $this->audit('validate_submission', 'data_form', (int) $submission['form_id'], ['submission_id' => $id]);

        return redirect()->to(site_url('data-forms/review/' . $id))
            ->with('message', 'Table validated. It still needs publication approval.');
    }

    public function returnForCorrection(int $id)
    {
        $submission = $this->submissions->find($id);
        if (! $submission) {
            return $this->back('That submission does not exist.');
        }
        if ($submission['workflow_status'] !== 'submitted') {
            return $this->back('Only a submitted table can be returned for correction.');
        }

        $note = trim((string) $this->request->getPost('review_note'));
        if ($note === '') {
            return $this->back('Add a correction note before returning the table.');
        }

        $this->submissions->update($id, [
            'workflow_status' => 'returned_for_correction',
            'validated_by'    => null,
            'validated_at'    => null,
            'review_note'     => $note,
        ]);
        $this->audit('return_submission', 'data_form', (int) $submission['form_id'], ['submission_id' => $id]);

        return redirect()->to(site_url('data-forms/review'))
            ->with('message', 'Table returned to ' . ($submission['office_name'] ?? 'the office') . ' for correction.');
    }

    public function publish(int $id)
    {
        $submission = $this->submissions->find($id);
        if (! $submission) {
            return $this->back('That submission does not exist.');
        }
        if ($submission['workflow_status'] !== 'validated') {
            return $this->back('Only a validated table can be published.');
        }

        $user   = $this->currentUser();
        $userId = (int) ($user['id'] ?? 0);
        if ((int) ($submission['validated_by'] ?? 0) === $userId && ($user['role'] ?? '') !== 'system_administrator') {
            return $this->back('A different authorized approver must publish this table.');
        }

        $note = trim((string) $this->request->getPost('review_note'));

        $this->submissions->update($id, [
            'workflow_status' => 'published',
            'published_by'    => $userId,
            'published_at'    => date('Y-m-d H:i:s'),
            'review_note'     => $note !== '' ? $note : ($submission['review_note'] ?? null),
        ]);
        $this->audit('publish_submission', 'data_form', (int) $submission['form_id'], ['submission_id' => $id]);

        return redirect()->to(site_url('data-forms/review/' . $id))
            ->with('message', 'Table published for its permitted audience.');
    }

    private function back(string $message)
    {
        return redirect()->to(site_url('data-forms/review'))->with('error', $message);
    }
}
