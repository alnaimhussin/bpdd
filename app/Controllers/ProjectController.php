<?php

namespace App\Controllers;

use App\Libraries\ProjectAccess;

/**
 * Provincial project register. Projects carry their own source documents.
 */
class ProjectController extends BaseController
{
    private const STATUSES = ['proposed', 'ongoing', 'completed', 'cancelled'];
    private const CLASSIFICATIONS = ['public', 'internal', 'confidential', 'restricted'];

    public function index()
    {
        $db = db_connect();
        $user = $this->currentUser();
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $status = trim((string) ($this->request->getGet('status') ?? ''));

        $builder = $db->table('projects p')
            ->select('p.*, s.name AS sector_name, o.name AS office_name, g.name AS geography', false)
            ->join('sectors s', 's.id = p.sector_id')
            ->join('offices o', 'o.id = p.office_id')
            ->join('geographic_units g', 'g.id = p.geographic_unit_id', 'left');

        if (! in_array($user['role'], ['system_administrator', 'data_protection_officer', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver', 'executive_read_only'], true)) {
            $builder->where('p.office_id', $user['office_id'] ?? 0);
        }
        if (($user['role'] ?? '') !== 'system_administrator' && ($user['role'] ?? '') !== 'data_protection_officer') {
            $builder->where('p.classification !=', 'restricted');
            if (in_array($user['role'] ?? '', ['office_submitter', 'office_data_steward'], true)) {
                $builder->groupStart()->where('p.classification !=', 'confidential')->orWhere('p.office_id', $user['office_id'] ?? 0)->groupEnd();
            }
        }
        if ($search !== '') {
            $builder->like('p.title', $search);
        }
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $builder->where('p.status', $status);
        }

        $total = (int) ($db->query('SELECT COUNT(*) AS c FROM (' . $builder->getCompiledSelect(false) . ') AS counted')->getRowArray()['c'] ?? 0);
        $perPage = 20;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);
        $rows = $builder->orderBy('p.updated_at', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return view('projects/index', [
            'title' => 'Projects',
            'user' => $user,
            'projects' => $rows,
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('projects') . '?' . ($search !== '' ? 'q=' . rawurlencode($search) . '&' : '') . ($status !== '' ? 'status=' . rawurlencode($status) . '&' : '') . 'page=',
            'canCreate' => in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true),
        ]);
    }

    public function create()
    {
        return view('projects/form', $this->formData());
    }

    public function store()
    {
        if (! $this->validateProject()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db = db_connect();
        $user = $this->currentUser();
        $officeId = in_array($user['role'], ['system_administrator', 'ppdo_administrator'], true)
            ? (int) ($this->request->getPost('office_id') ?: $user['office_id'])
            : (int) $user['office_id'];

        $db->table('projects')->insert($this->payload($officeId) + [
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $db->insertID();
        $this->audit('create_project', 'project', $id);

        return redirect()->to(site_url('projects/' . $id))->with('message', 'Project recorded.');
    }

    public function show(int $id)
    {
        $project = $this->find($id);
        if (! $project || ! ProjectAccess::canView($project, $this->currentUser())) {
            return service('response')->setStatusCode(404)->setBody('Project not found.');
        }

        $documents = db_connect()->table('source_documents')
            ->where('project_id', $id)->orderBy('id', 'DESC')->get()->getResultArray();

        return view('projects/show', [
            'title' => $project['title'],
            'user' => $this->currentUser(),
            'project' => $project,
            'documents' => $documents,
            'canAttach' => ProjectAccess::canAttach($project, $this->currentUser()),
            'uploadUrl' => site_url('projects/' . $id . '/documents'),
            'canEdit' => ProjectAccess::canEdit($project, $this->currentUser()),
        ]);
    }

    public function edit(int $id)
    {
        $project = $this->find($id);
        if (! $project || ! ProjectAccess::canEdit($project, $this->currentUser())) {
            return service('response')->setStatusCode(403)->setBody('This project cannot be edited by your account.');
        }

        return view('projects/form', $this->formData($project));
    }

    public function update(int $id)
    {
        $project = $this->find($id);
        if (! $project || ! ProjectAccess::canEdit($project, $this->currentUser())) {
            return service('response')->setStatusCode(403)->setBody('This project cannot be edited by your account.');
        }
        if (! $this->validateProject()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $user = $this->currentUser();
        $officeId = in_array($user['role'], ['system_administrator', 'ppdo_administrator'], true)
            ? (int) ($this->request->getPost('office_id') ?: $project['office_id'])
            : (int) $project['office_id'];

        db_connect()->table('projects')->where('id', $id)->update($this->payload($officeId) + ['updated_at' => date('Y-m-d H:i:s')]);
        $this->audit('update_project', 'project', $id);

        return redirect()->to(site_url('projects/' . $id))->with('message', 'Project updated.');
    }

    private function validateProject(): bool
    {
        return $this->validate([
            'title' => 'required|max_length[220]',
            'sector_id' => 'required|is_natural_no_zero',
            'status' => 'required|in_list[' . implode(',', self::STATUSES) . ']',
            'classification' => 'required|in_list[' . implode(',', self::CLASSIFICATIONS) . ']',
            'approved_amount' => 'permit_empty|decimal',
            'physical_accomplishment' => 'permit_empty|decimal',
            'financial_accomplishment' => 'permit_empty|decimal',
            'starts_on' => 'permit_empty|valid_date',
            'ends_on' => 'permit_empty|valid_date',
        ]);
    }

    private function payload(int $officeId): array
    {
        $value = static fn (string $key) => trim((string) request()->getPost($key));

        return [
            'title' => $value('title'),
            'office_id' => $officeId,
            'sector_id' => (int) $value('sector_id'),
            'geographic_unit_id' => (int) $value('geographic_unit_id') ?: null,
            'funding_source' => $value('funding_source') ?: null,
            'approved_amount' => $value('approved_amount') !== '' ? $value('approved_amount') : null,
            'starts_on' => $value('starts_on') ?: null,
            'ends_on' => $value('ends_on') ?: null,
            'status' => $value('status'),
            'physical_accomplishment' => $value('physical_accomplishment') !== '' ? $value('physical_accomplishment') : null,
            'financial_accomplishment' => $value('financial_accomplishment') !== '' ? $value('financial_accomplishment') : null,
            'issues' => $value('issues') ?: null,
            'classification' => $value('classification'),
        ];
    }

    private function formData(?array $project = null): array
    {
        $db = db_connect();
        $user = $this->currentUser();

        return [
            'title' => $project ? 'Edit project' : 'New project',
            'user' => $user,
            'project' => $project,
            'sectors' => $db->table('sectors')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'offices' => $db->table('offices')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'geographies' => $db->table('geographic_units')->select('id, name, level')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'statuses' => self::STATUSES,
            'classifications' => self::CLASSIFICATIONS,
        ];
    }

    private function find(int $id): ?array
    {
        $row = db_connect()->table('projects p')
            ->select('p.*, s.name AS sector_name, o.name AS office_name, g.name AS geography', false)
            ->join('sectors s', 's.id = p.sector_id')
            ->join('offices o', 'o.id = p.office_id')
            ->join('geographic_units g', 'g.id = p.geographic_unit_id', 'left')
            ->where('p.id', $id)->get()->getRowArray();

        return $row ?: null;
    }
}
