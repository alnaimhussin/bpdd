<?php

namespace App\Controllers;

use App\Libraries\ObservationAccess;
use App\Libraries\PdfReport;
use App\Libraries\RestrictedVault;

class ObservationsController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $builder = $db->table('indicator_observations o')
            ->select('o.*, i.code AS indicator_code, i.name AS indicator_name, i.unit, p.label AS period_label, g.name AS geography, f.name AS sector_name, office.name AS office_name', false)
            ->select('(SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ", ") FROM ' . $db->DBPrefix . 'indicator_tags it JOIN ' . $db->DBPrefix . 'cross_cutting_tags t ON t.id = it.tag_id WHERE it.indicator_id = o.indicator_id) AS tag_names', false)
            ->join('indicators i', 'i.id = o.indicator_id')->join('sectors f', 'f.id = i.sector_id')
            ->join('reporting_periods p', 'p.id = o.period_id')->join('geographic_units g', 'g.id = o.geographic_unit_id')->join('offices office', 'office.id = o.office_id');

        $user = $this->currentUser();
        if (! in_array($user['role'], ['system_administrator', 'data_protection_officer', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver', 'executive_read_only', 'public_viewer'], true)) {
            $builder->where('office_id', $user['office_id'] ?? 0);
        }
        if (($user['role'] ?? '') === 'system_administrator' || ($user['role'] ?? '') === 'data_protection_officer') {
            // These roles have a documented need to see every classification.
        } elseif (in_array($user['role'] ?? '', ['ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)) {
            $builder->whereIn('classification', ['public', 'internal', 'confidential']);
        } elseif (($user['role'] ?? '') === 'public_viewer') {
            $builder->where('classification', 'public');
        } elseif (($user['role'] ?? '') === 'executive_read_only') {
            $builder->whereIn('classification', ['public', 'internal']);
        } else {
            $builder->whereIn('classification', ['public', 'internal', 'confidential']);
        }

        $filters = [
            'q' => trim((string) ($this->request->getGet('q') ?? '')),
            'sector_id' => (int) ($this->request->getGet('sector_id') ?? 0),
            'period_id' => (int) ($this->request->getGet('period_id') ?? 0),
            'geographic_unit_id' => (int) ($this->request->getGet('geographic_unit_id') ?? 0),
            'workflow_status' => trim((string) ($this->request->getGet('workflow_status') ?? '')),
            'tag_id' => (int) ($this->request->getGet('tag_id') ?? 0),
        ];

        if ($filters['q'] !== '') {
            $builder->groupStart()->like('i.name', $filters['q'])->orLike('i.code', $filters['q'])->groupEnd();
        }
        if ($filters['sector_id'] > 0) {
            $builder->where('f.id', $filters['sector_id']);
        }
        if ($filters['period_id'] > 0) {
            $builder->where('period_id', $filters['period_id']);
        }
        if ($filters['geographic_unit_id'] > 0) {
            $builder->where('geographic_unit_id', $filters['geographic_unit_id']);
        }
        if ($filters['workflow_status'] !== '') {
            $builder->where('workflow_status', $filters['workflow_status']);
        }
        if ($filters['tag_id'] > 0) {
            $builder->join('indicator_tags filter_tags', 'filter_tags.indicator_id = o.indicator_id')
                ->where('filter_tags.tag_id', $filters['tag_id']);
        }

        if (in_array(($user['role'] ?? ''), ['executive_read_only', 'public_viewer'], true)) {
            $builder->where('workflow_status', 'published');
        }

        $total = (int) ($db->query('SELECT COUNT(*) AS c FROM (' . $builder->getCompiledSelect(false) . ') AS counted')->getRowArray()['c'] ?? 0);
        $perPage = 20;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $builder->orderBy('updated_at', 'DESC', false)->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        $vault = new RestrictedVault();
        foreach ($rows as &$listed) { $listed = $vault->revealRow($listed); }
        unset($listed);

        if (in_array($user['role'], ['system_administrator', 'data_protection_officer'], true) && array_filter($rows, static fn ($row) => $row['classification'] === 'restricted')) {
            $this->audit('list_restricted', 'indicator_observation', null, ['visible_rows' => count($rows)]);
        }

        $query = array_filter([
            'q' => $filters['q'], 'sector_id' => $filters['sector_id'], 'period_id' => $filters['period_id'],
            'geographic_unit_id' => $filters['geographic_unit_id'], 'workflow_status' => $filters['workflow_status'],
            'tag_id' => $filters['tag_id'],
        ], static fn ($value) => $value !== '' && $value !== 0);

        return view('observations/index', [
            'title' => 'Indicator observations',
            'user' => $user,
            'rows' => $rows,
            'filters' => $filters,
            'sectors' => $db->table('sectors')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'periods' => $db->table('reporting_periods')->select('id, label')->orderBy('starts_on', 'DESC')->get()->getResultArray(),
            'geographies' => $db->table('geographic_units')->select('id, name, level')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'tags' => $db->table('cross_cutting_tags')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('observations') . '?' . ($query !== [] ? http_build_query($query) . '&' : '') . 'page=',
        ]);
    }

    public function new()
    {
        $db = db_connect();
        return view('observations/new', $this->formData());
    }

    public function edit(int $id)
    {
        $row = db_connect()->table('indicator_observations')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->mayEdit($row) || ! in_array($row['workflow_status'], ['draft', 'returned_for_correction'], true)) {
            return service('response')->setStatusCode(403)->setBody('This observation cannot be edited by your account.');
        }
        return view('observations/new', $this->formData($row));
    }

    private function formData(array $row = []): array
    {
        $db = db_connect();
        $user = $this->currentUser();
        $officeId = (int) ($user['office_id'] ?? 0);
        $isAdmin = in_array((string) ($user['role'] ?? ''), ['system_administrator', 'ppdo_administrator'], true);

        $query = $db->table('indicators i')
            ->select('i.id, i.code, i.name, i.unit')
            ->join('indicator_office_assignments a', 'a.indicator_id = i.id')
            ->where('i.is_active', 1);
        if (! $isAdmin) {
            $query->where('a.office_id', $officeId);
        }

        return [
            'title' => empty($row) ? 'Enter an observation' : 'Edit observation', 'user' => $user, 'row' => $row,
            'indicators' => $query->groupBy('i.id')->orderBy('i.name')->get()->getResultArray(),
            'periods' => $db->table('reporting_periods')->where('is_open', 1)->orderBy('starts_on', 'DESC')->get()->getResultArray(),
            'geographies' => $db->table('geographic_units')->where('is_active', 1)->orderBy('level')->orderBy('name')->get()->getResultArray(),
        ];
    }

    public function create()
    {
        $user = $this->currentUser();
        $officeId = (int) ($user['office_id'] ?? 0);
        $isAdmin = in_array((string) ($user['role'] ?? ''), ['system_administrator', 'ppdo_administrator'], true);
        if ($officeId < 1 && ! $isAdmin) {
            return redirect()->back()->withInput()->with('error', 'Your account is not assigned to an office. Ask a BPDD administrator to assign one.');
        }
        $rules = [
            'indicator_id' => 'required|is_natural_no_zero', 'period_id' => 'required|is_natural_no_zero',
            'geographic_unit_id' => 'required|is_natural_no_zero', 'value_state' => 'required|in_list[reported,estimated,provisional,not_applicable,not_reported,suppressed,restricted]',
            'source_name' => 'required|max_length[255]', 'source_url' => 'permit_empty|valid_url|max_length[1000]', 'numeric_value' => 'permit_empty|decimal', 'observed_on' => 'permit_empty|valid_date[Y-m-d]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $db = db_connect();
        $period = $db->table('reporting_periods')->where('id', (int) $this->request->getPost('period_id'))->where('is_open', 1)->get()->getRowArray();
        $geography = $db->table('geographic_units')->where('id', (int) $this->request->getPost('geographic_unit_id'))->where('is_active', 1)->get()->getRowArray();
        if (! $period || ! $geography) {
            return redirect()->back()->withInput()->with('error', 'Choose an open reporting period and an active geographic unit.');
        }
        $observedOn = trim((string) $this->request->getPost('observed_on')) ?: null;
        if ($observedOn && ($observedOn < $period['starts_on'] || $observedOn > $period['ends_on'])) {
            return redirect()->back()->withInput()->with('error', 'The observation date must fall within the selected reporting period.');
        }
        $indicatorId = (int) $this->request->getPost('indicator_id');
        $indicator = $db->table('indicators')->where('id', $indicatorId)->where('is_active', 1)->get()->getRowArray();
        $assignedOffices = array_map('intval', array_column(
            $db->table('indicator_office_assignments')->select('office_id')->where('indicator_id', $indicatorId)->orderBy('id')->get()->getResultArray(),
            'office_id'
        ));
        if (! $indicator || $assignedOffices === []) {
            return redirect()->back()->withInput()->with('error', 'That indicator is not assigned to an office.');
        }
        if ($isAdmin) {
            $officeId = in_array($officeId, $assignedOffices, true) ? $officeId : $assignedOffices[0];
        } elseif (! in_array($officeId, $assignedOffices, true)) {
            return redirect()->back()->withInput()->with('error', 'This indicator is not assigned to your office.');
        }
        $state = (string) $this->request->getPost('value_state');
        if (($state === 'restricted' || $indicator['default_classification'] === 'restricted') && ! in_array($user['role'], ['system_administrator', 'data_protection_officer'], true)) {
            return redirect()->back()->withInput()->with('error', 'Restricted records require an authorized restricted-data role.');
        }
        $rawValue = trim((string) $this->request->getPost('numeric_value'));
        $sourceUrl = trim((string) $this->request->getPost('source_url'));
        if ($sourceUrl !== '' && ! in_array(strtolower((string) parse_url($sourceUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return redirect()->back()->withInput()->with('error', 'Source links must use HTTPS or HTTP.');
        }
        if (in_array($state, ['reported', 'estimated', 'provisional'], true) && $rawValue === '') {
            return redirect()->back()->withInput()->with('error', 'Enter a numeric value for reported, estimated, or provisional data.');
        }
        if (in_array($state, ['not_applicable', 'not_reported', 'suppressed', 'restricted'], true) && $rawValue !== '') {
            return redirect()->back()->withInput()->with('error', 'Do not enter a numeric value for this data state.');
        }
        if ($rawValue !== '' && (($indicator['minimum_value'] !== null && (float) $rawValue < (float) $indicator['minimum_value']) || ($indicator['maximum_value'] !== null && (float) $rawValue > (float) $indicator['maximum_value']))) {
            return redirect()->back()->withInput()->with('error', 'The value is outside the configured indicator range.');
        }
        if ($rawValue !== '' && \App\Libraries\Display::isCountUnit((string) $indicator['unit']) && (float) $rawValue != floor((float) $rawValue)) {
            return redirect()->back()->withInput()->with('error', 'This indicator counts ' . $indicator['unit'] . '; enter a whole number.');
        }
        $periodId = (int) $this->request->getPost('period_id');
        $geographyId = (int) $this->request->getPost('geographic_unit_id');
        $duplicate = $db->table('indicator_observations')
            ->where('indicator_id', $indicatorId)->where('period_id', $periodId)
            ->where('geographic_unit_id', $geographyId)->where('office_id', $officeId)
            ->countAllResults() > 0;
        if ($duplicate) {
            return redirect()->back()->withInput()->with('error', 'An observation already exists for this indicator, period, geography, and office. Edit the existing record instead.');
        }
        $db->transStart();
        $record = [
            'indicator_id' => $indicatorId, 'period_id' => (int) $this->request->getPost('period_id'),
            'geographic_unit_id' => (int) $this->request->getPost('geographic_unit_id'), 'office_id' => $officeId,
            'observed_on' => $observedOn, 'received_at' => date('Y-m-d H:i:s'),
            'numeric_value' => $rawValue === '' ? null : $rawValue, 'value_state' => $state,
            'classification' => $state === 'restricted' ? 'restricted' : $indicator['default_classification'],
            'source_name' => trim((string) $this->request->getPost('source_name')), 'source_method' => 'manual',
            'source_url' => $sourceUrl ?: null,
            'quality_note' => trim((string) $this->request->getPost('quality_note')) ?: null,
            'workflow_status' => 'draft', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db->table('indicator_observations')->insert((new RestrictedVault())->sealObservation($record));
        $id = (int) $db->insertID();
        $this->snapshot($id, $user['id'], 'Initial entry');
        $this->event($id, $user['id'], 'created', null, 'draft', 'Observation created');
        $this->audit('create', 'indicator_observation', $id, ['indicator_id' => $indicatorId]);
        $db->transComplete();
        return redirect()->to(site_url('observations/' . $id))->with('message', 'Observation saved as a draft.');
    }

    public function update(int $id)
    {
        $user = $this->currentUser();
        $db = db_connect();
        $row = $db->table('indicator_observations')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->mayEdit($row) || ! in_array($row['workflow_status'], ['draft', 'returned_for_correction'], true)) {
            return service('response')->setStatusCode(403)->setBody('This observation cannot be edited by your account.');
        }
        $rules = ['value_state' => 'required|in_list[reported,estimated,provisional,not_applicable,not_reported,suppressed,restricted]', 'source_name' => 'required|max_length[255]', 'source_url' => 'permit_empty|valid_url|max_length[1000]', 'numeric_value' => 'permit_empty|decimal', 'observed_on' => 'permit_empty|valid_date[Y-m-d]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $state = (string) $this->request->getPost('value_state');
        if ($state === 'restricted' && ! in_array($user['role'], ['system_administrator', 'data_protection_officer'], true)) {
            return redirect()->back()->withInput()->with('error', 'Restricted records require an authorized restricted-data role.');
        }
        $rawValue = trim((string) $this->request->getPost('numeric_value'));
        $sourceUrl = trim((string) $this->request->getPost('source_url'));
        if ($sourceUrl !== '' && ! in_array(strtolower((string) parse_url($sourceUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
            return redirect()->back()->withInput()->with('error', 'Source links must use HTTPS or HTTP.');
        }
        if (in_array($state, ['reported', 'estimated', 'provisional'], true) && $rawValue === '') {
            return redirect()->back()->withInput()->with('error', 'Enter a numeric value for reported, estimated, or provisional data.');
        }
        if (in_array($state, ['not_applicable', 'not_reported', 'suppressed', 'restricted'], true) && $rawValue !== '') {
            return redirect()->back()->withInput()->with('error', 'Do not enter a numeric value for this data state.');
        }
        $indicator = $db->table('indicators')->where('id', (int) $row['indicator_id'])->get()->getRowArray();
        if ($rawValue !== '' && $indicator && (($indicator['minimum_value'] !== null && (float) $rawValue < (float) $indicator['minimum_value']) || ($indicator['maximum_value'] !== null && (float) $rawValue > (float) $indicator['maximum_value']))) {
            return redirect()->back()->withInput()->with('error', 'The value is outside the configured indicator range.');
        }
        if ($rawValue !== '' && $indicator && \App\Libraries\Display::isCountUnit((string) $indicator['unit']) && (float) $rawValue != floor((float) $rawValue)) {
            return redirect()->back()->withInput()->with('error', 'This indicator counts ' . $indicator['unit'] . '; enter a whole number.');
        }
        $period = $db->table('reporting_periods')->where('id', (int) $row['period_id'])->get()->getRowArray();
        $observedOn = trim((string) $this->request->getPost('observed_on')) ?: null;
        if ($observedOn && $period && ($observedOn < $period['starts_on'] || $observedOn > $period['ends_on'])) {
            return redirect()->back()->withInput()->with('error', 'The observation date must fall within the selected reporting period.');
        }
        $db->transStart();
        $update = [
            'observed_on' => $observedOn, 'numeric_value' => $rawValue === '' ? null : $rawValue, 'value_state' => $state,
            'classification' => $state === 'restricted' ? 'restricted' : $row['classification'],
            'source_name' => trim((string) $this->request->getPost('source_name')),
            'source_url' => $sourceUrl ?: null,
            'quality_note' => trim((string) $this->request->getPost('quality_note')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $db->table('indicator_observations')->where('id', $id)->update((new RestrictedVault())->sealObservation($update));
        $revision = $db->table('observation_revisions')->selectMax('revision_no', 'max_revision')->where('observation_id', $id)->get()->getRowArray();
        $record = $db->table('indicator_observations')->where('id', $id)->get()->getRowArray();
        $db->table('observation_revisions')->insert([
            'observation_id' => $id, 'revision_no' => (int) ($revision['max_revision'] ?? 1) + 1,
            'snapshot_json' => (new RestrictedVault())->sealSnapshot($record, (string) $record['classification']), 'changed_by' => $user['id'],
            'change_reason' => trim((string) $this->request->getPost('change_reason')) ?: 'Correction to observation',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->event($id, $user['id'], 'revised', $row['workflow_status'], $row['workflow_status'], trim((string) $this->request->getPost('change_reason')) ?: null);
        $this->audit('revise', 'indicator_observation', $id);
        $db->transComplete();
        return redirect()->to(site_url('observations/' . $id))->with('message', 'Correction saved as a new revision.');
    }

    public function show(int $id)
    {
        $db = db_connect();
        $row = $db->table('indicator_observations o')->select('o.*, i.code AS indicator_code, i.name AS indicator_name, i.unit, i.definition, i.computation_method, p.label AS period_label, g.name AS geography, f.name AS sector_name, office.name AS office_name')
            ->join('indicators i', 'i.id = o.indicator_id')->join('sectors f', 'f.id = i.sector_id')
            ->join('reporting_periods p', 'p.id = o.period_id')->join('geographic_units g', 'g.id = o.geographic_unit_id')->join('offices office', 'office.id = o.office_id')->where('o.id', $id)->get()->getRowArray();
        if (! $row || ! $this->mayView($row)) {
            return service('response')->setStatusCode(404)->setBody('Observation not found.');
        }
        if ($row['classification'] === 'restricted') {
            $this->audit('view_restricted', 'indicator_observation', $id);
        }
        $row = (new RestrictedVault())->revealRow($row);
        $events = $db->table('workflow_events')->where('observation_id', $id)->orderBy('created_at')->get()->getResultArray();
        $revisions = $db->table('observation_revisions r')->select('r.revision_no, r.snapshot_json, r.change_reason, r.created_at, u.full_name AS changed_by_name')->join('users u', 'u.id = r.changed_by', 'left')->where('r.observation_id', $id)->orderBy('r.revision_no', 'DESC')->get()->getResultArray();
        foreach ($revisions as &$revision) {
            $revision['snapshot'] = (new RestrictedVault())->revealSnapshotJson((string) $revision['snapshot_json']);
            unset($revision['snapshot_json']);
        }
        unset($revision);

        $documents = db_connect()->table('source_documents')
            ->where('observation_id', $id)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        $user = $this->currentUser();
        $canAttach = $this->mayView($row) && in_array($user['role'] ?? '', [
            'system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver',
            'office_submitter', 'office_data_steward',
        ], true);

        return view('observations/show', [
            'title' => $row['indicator_name'], 'user' => $user, 'row' => $row,
            'events' => $events, 'revisions' => $revisions,
            'documents' => $documents, 'canAttach' => $canAttach, 'uploadUrl' => site_url('observations/' . $id . '/documents'),
        ]);
    }

    /** One observation as a printable PDF report. */
    public function report(int $id)
    {
        $db = db_connect();
        $row = $db->table('indicator_observations o')->select('o.*, i.code AS indicator_code, i.name AS indicator_name, i.unit, i.definition, i.computation_method, p.label AS period_label, g.name AS geography, f.name AS sector_name, office.name AS office_name')
            ->join('indicators i', 'i.id = o.indicator_id')->join('sectors f', 'f.id = i.sector_id')
            ->join('reporting_periods p', 'p.id = o.period_id')->join('geographic_units g', 'g.id = o.geographic_unit_id')->join('offices office', 'office.id = o.office_id')->where('o.id', $id)->get()->getRowArray();
        if (! $row || ! $this->mayView($row)) {
            return service('response')->setStatusCode(404)->setBody('Observation not found.');
        }
        if ($row['classification'] === 'restricted') {
            $this->audit('view_restricted', 'indicator_observation', $id);
        }
        $row = (new RestrictedVault())->revealRow($row);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-observation-' . $id . '.pdf"')
            ->setBody(PdfReport::fromHtml(view('reports/observation', ['row' => $row]), 'portrait'));
    }

    public function submit(int $id)
    {
        $db = db_connect();
        $row = $db->table('indicator_observations')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->mayEdit($row) || ! in_array($row['workflow_status'], ['draft', 'returned_for_correction'], true)) {
            return service('response')->setStatusCode(403)->setBody('This observation cannot be submitted by your account.');
        }
        $db->table('indicator_observations')->where('id', $id)->update(['workflow_status' => 'submitted', 'submitted_by' => $this->currentUser()['id'], 'submitted_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $this->event($id, $this->currentUser()['id'], 'submitted', $row['workflow_status'], 'submitted', trim((string) $this->request->getPost('comment')) ?: null);
        $this->audit('submit', 'indicator_observation', $id);
        return redirect()->to(site_url('observations/' . $id))->with('message', 'Observation submitted to PPDO for review.');
    }

    public function review(int $id)
    {
        $action = (string) $this->request->getPost('decision');
        if (! in_array($action, ['validate', 'return'], true)) {
            return redirect()->back()->with('error', 'Choose validate or return for correction.');
        }
        $db = db_connect();
        $row = $db->table('indicator_observations')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->mayView($row) || $row['workflow_status'] !== 'submitted') {
            return redirect()->back()->with('error', 'Only submitted observations can be reviewed.');
        }
        $comment = trim((string) $this->request->getPost('comment'));
        if ($action === 'return' && $comment === '') {
            return redirect()->back()->with('error', 'Add a correction comment before returning the observation.');
        }
        if ((int) ($row['submitted_by'] ?? 0) === (int) $this->currentUser()['id']) {
            return service('response')->setStatusCode(403)->setBody('The submitter cannot review their own observation.');
        }
        $newStatus = $action === 'validate' ? 'validated' : 'returned_for_correction';
        $db->transStart();
        $db->table('indicator_observations')->where('id', $id)->update([
            'workflow_status' => $newStatus,
            'validated_by' => $action === 'validate' ? $this->currentUser()['id'] : null,
            'validated_at' => $action === 'validate' ? date('Y-m-d H:i:s') : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->event($id, $this->currentUser()['id'], $action, $row['workflow_status'], $newStatus, $comment ?: null);
        $this->audit($action, 'indicator_observation', $id);
        $db->transComplete();
        return redirect()->to(site_url('observations/' . $id))->with('message', $action === 'validate' ? 'Observation validated. It still requires publication approval.' : 'Observation returned to its submitting office.');
    }

    public function approve(int $id)
    {
        $db = db_connect();
        $row = $db->table('indicator_observations')->where('id', $id)->get()->getRowArray();
        if (! $row || ! $this->mayView($row) || $row['workflow_status'] !== 'validated') {
            return redirect()->back()->with('error', 'Only validated observations can be published.');
        }
        if ((int) ($row['validated_by'] ?? 0) === (int) $this->currentUser()['id'] && $this->currentUser()['role'] !== 'system_administrator') {
            return service('response')->setStatusCode(403)->setBody('A different authorized approver must publish this observation.');
        }
        $db->table('indicator_observations')->where('id', $id)->update([
            'workflow_status' => 'published', 'published_by' => $this->currentUser()['id'],
            'published_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->event($id, $this->currentUser()['id'], 'published', 'validated', 'published', trim((string) $this->request->getPost('comment')) ?: null);
        $this->audit('publish', 'indicator_observation', $id);
        return redirect()->to(site_url('observations/' . $id))->with('message', 'Observation published for its permitted audience.');
    }

    private function mayView(array $row): bool
    {
        return ObservationAccess::canView($row, $this->currentUser());
    }

    private function mayEdit(array $row): bool
    {
        // An editable record must first be visible to the account. Restricted
        // records stay closed to office users even inside their own office.
        return ObservationAccess::canEdit($row, $this->currentUser());
    }

    private function snapshot(int $id, int $userId, string $reason): void
    {
        $db = db_connect();
        $record = $db->table('indicator_observations')->where('id', $id)->get()->getRowArray();
        $db->table('observation_revisions')->insert(['observation_id' => $id, 'revision_no' => 1, 'snapshot_json' => (new RestrictedVault())->sealSnapshot($record, (string) ($record['classification'] ?? 'internal')), 'changed_by' => $userId, 'change_reason' => $reason, 'created_at' => date('Y-m-d H:i:s')]);
    }

    private function event(int $id, int $userId, string $action, ?string $from, string $to, ?string $comment): void
    {
        db_connect()->table('workflow_events')->insert(['observation_id' => $id, 'actor_id' => $userId, 'action' => $action, 'from_status' => $from, 'to_status' => $to, 'comment' => $comment, 'created_at' => date('Y-m-d H:i:s')]);
    }
}
