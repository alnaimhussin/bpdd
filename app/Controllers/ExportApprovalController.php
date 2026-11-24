<?php

namespace App\Controllers;

use App\Libraries\DataFormAccess;
use App\Libraries\ExportApprovals;
use App\Libraries\Mailer;

/**
 * Request and decide approvals for exporting confidential or restricted data.
 */
class ExportApprovalController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $user = $this->currentUser();
        $isApprover = in_array($user['role'] ?? '', ['system_administrator', 'data_protection_officer'], true);

        $mine = $db->table('export_approvals e')
            ->select('e.*, u.full_name AS decided_by_name')
            ->join('users u', 'u.id = e.decided_by', 'left')
            ->where('e.requester_id', (int) $user['id'])
            ->orderBy('e.id', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        $pending = [];
        if ($isApprover) {
            $pending = $db->table('export_approvals e')
                ->select('e.*, u.full_name AS requester_name')
                ->join('users u', 'u.id = e.requester_id', 'left')
                ->where('e.status', 'pending')
                ->orderBy('e.id', 'ASC')
                ->limit(100)
                ->get()->getResultArray();
        }

        return view('admin/exports/index', [
            'title' => 'Export approvals',
            'user' => $user,
            'requests' => $mine,
            'pending' => $pending,
            'isApprover' => $isApprover,
            'dataset' => (string) ($this->request->getGet('dataset') ?? ''),
            'resource' => (int) ($this->request->getGet('resource') ?? 0),
        ]);
    }

    public function store()
    {
        $dataset = (string) $this->request->getPost('dataset');
        $resourceId = (int) ($this->request->getPost('resource_id') ?? 0) ?: null;
        $justification = trim((string) $this->request->getPost('justification'));

        if (! in_array($dataset, ExportApprovals::DATASETS, true)) {
            return redirect()->to(site_url('export-approvals'))->with('error', 'Choose a dataset.');
        }
        if (mb_strlen($justification) < 10) {
            return redirect()->back()->withInput()->with('error', 'Write at least a sentence on why the export is needed.');
        }

        if ($dataset === 'data_table') {
            if ($resourceId === null) {
                return redirect()->to(site_url('export-approvals'))->with('error', 'Give the table (submission) id.');
            }
            $submission = db_connect()->table('form_submissions s')
                ->select('s.*, f.title AS form_title')
                ->join('data_forms f', 'f.id = s.form_id')
                ->where('s.id', $resourceId)->get()->getRowArray();
            if (! $submission || ! DataFormAccess::canViewSubmission($submission, $this->currentUser())) {
                return redirect()->to(site_url('export-approvals'))->with('error', 'That table does not exist or is not visible to your account.');
            }
        }

        $user = $this->currentUser();
        $id = (new ExportApprovals())->request((int) $user['id'], $dataset, $resourceId, $justification);
        $this->audit('request_export', 'export_approval', $id, ['dataset' => $dataset, 'resource_id' => $resourceId]);

        $mailer = new Mailer();
        $approvers = db_connect()->table('users')->select('email')->where('is_active', 1)
            ->whereIn('role', ['system_administrator', 'data_protection_officer'])->get()->getResultArray();
        foreach ($approvers as $approver) {
            $mailer->queue(
                (string) $approver['email'],
                'BPDD: export approval requested',
                ($user['name'] ?? 'An account') . ' requested a ' . str_replace('_', ' ', $dataset)
                . ' export' . ($resourceId ? ' (table ' . $resourceId . ')' : '') . ".\n\nJustification: "
                . $justification . "\n\nDecide it under Export approvals in BPDD.\n"
            );
        }

        return redirect()->to(site_url('export-approvals'))->with('message', 'Export request submitted for approval.');
    }

    public function decide(int $id)
    {
        $approve = (string) $this->request->getPost('decision') === 'approve';
        $note = trim((string) $this->request->getPost('note'));
        $user = $this->currentUser();

        $request = db_connect()->table('export_approvals')->where('id', $id)->where('status', 'pending')->get()->getRowArray();
        if (! $request) {
            return redirect()->to(site_url('export-approvals'))->with('error', 'That request is not pending.');
        }

        if ((int) $request['requester_id'] === (int) $user['id']) {
            $others = db_connect()->table('users')
                ->whereIn('role', ['system_administrator', 'data_protection_officer'])
                ->where('id !=', (int) $user['id'])
                ->where('is_active', 1)
                ->countAllResults();
            if ($others > 0) {
                return redirect()->to(site_url('export-approvals'))->with('error', 'Another approver must decide your own export request.');
            }
        }

        if (! (new ExportApprovals())->decide($id, (int) $user['id'], $approve, $note)) {
            return redirect()->to(site_url('export-approvals'))->with('error', 'That request is not pending.');
        }

        $this->audit($approve ? 'approve_export' : 'reject_export', 'export_approval', $id, ['note' => $note]);

        $requester = db_connect()->table('users')->select('email')->where('id', (int) $request['requester_id'])->get()->getRowArray();
        if ($requester) {
            (new Mailer())->queue(
                (string) $requester['email'],
                'BPDD: export request ' . ($approve ? 'approved' : 'rejected'),
                'Your export request was ' . ($approve ? 'approved for seven days' : 'rejected')
                . ($note !== '' ? ".\n\nNote: " . $note : '.') . "\n"
            );
        }

        return redirect()->to(site_url('export-approvals'))->with('message', $approve ? 'Export approved for seven days.' : 'Export request rejected.');
    }
}
