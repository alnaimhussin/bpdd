<?php

namespace App\Controllers;

use App\Libraries\FormSchema;
use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;

/**
 * The builder: the register of data tables and the questions (columns) that
 * give each table its shape. Administrators only.
 */
class DataFormAdminController extends BaseController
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
        $total   = $this->forms->countForms($search);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        return view('admin/data_forms/index', [
            'title' => 'Table register',
            'user'  => $this->currentUser(),
            'forms' => $this->forms->withCounts($search, $perPage, ($page - 1) * $perPage, 'code'),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('admin/data-forms') . '?' . ($search !== '' ? 'q=' . rawurlencode($search) . '&' : '') . 'page=',
        ]);
    }

    public function create()
    {
        return view('admin/data_forms/edit', $this->formData(null));
    }

    public function save()
    {
        if (! $this->validateForm()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $data = $this->postedForm();
        if (! $this->sectorAndOfficeAreValid($data)) {
            return redirect()->back()->withInput()->with('error', 'Choose an active sector and office, and a sub-sector that belongs to the sector.');
        }

        $data['code']            = $this->forms->generateCode((int) $data['sector_id']);
        $data['current_version'] = 1;
        $data['created_by']      = (int) ($this->currentUser()['id'] ?? 0) ?: null;

        $id = (int) $this->forms->insert($data, true);
        $this->forms->ensureVersion($id, (int) ($this->currentUser()['id'] ?? 0) ?: null);
        $this->audit('create', 'data_form', $id, ['code' => $data['code']]);

        return redirect()->to(site_url('admin/data-forms/' . $id))
            ->with('message', 'Table ' . $data['code'] . ' added. Next, set its questions.');
    }

    public function edit(int $id)
    {
        $form = $this->forms->find($id);
        if (! $form) {
            return redirect()->to(site_url('admin/data-forms'))->with('error', 'That table does not exist.');
        }

        return view('admin/data_forms/edit', $this->formData($form));
    }

    public function update(int $id)
    {
        $form = $this->forms->find($id);
        if (! $form) {
            return redirect()->to(site_url('admin/data-forms'))->with('error', 'That table does not exist.');
        }
        if (! $this->validateForm()) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $data = $this->postedForm();
        if (! $this->sectorAndOfficeAreValid($data)) {
            return redirect()->back()->withInput()->with('error', 'Choose an active sector and office, and a sub-sector that belongs to the sector.');
        }

        $this->forms->update($id, $data);
        $this->audit('update', 'data_form', $id, ['code' => $form['code']]);

        return redirect()->to(site_url('admin/data-forms/' . $id))->with('message', 'Table details saved.');
    }

    public function delete(int $id)
    {
        $form = $this->forms->find($id);
        if (! $form) {
            return redirect()->to(site_url('admin/data-forms'))->with('error', 'That table does not exist.');
        }

        $count = $this->submissions->where('form_id', $id)->countAllResults();
        if ($count > 0 && ! $this->request->getPost('confirm_data_loss')) {
            return redirect()->back()->with('error', 'That table has ' . $count . ' submission(s) of data. Tick the box if you mean to remove it and its data.');
        }

        $this->forms->delete($id);
        $this->audit('delete', 'data_form', $id, ['code' => $form['code']]);

        return redirect()->to(site_url('admin/data-forms'))->with('message', 'Table removed.');
    }

    public function show(int $id)
    {
        $form = $this->forms->withLabels($id);
        if (! $form) {
            return redirect()->to(site_url('admin/data-forms'))->with('error', 'That table does not exist.');
        }

        return view('admin/data_forms/show', [
            'title' => $form['title'],
            'user'  => $this->currentUser(),
            'form'  => $form,
            'columns' => $this->forms->columns($id, (int) $form['current_version']),
            'versions' => $this->forms->versions($id),
            'submissions' => $this->submissions->forForm($id),
            'hasData' => $this->forms->hasSubmissions($id),
            'indicators' => $this->indicators(),
        ]);
    }

    // =====================================================================
    // QUESTIONS (COLUMNS)
    // =====================================================================

    public function columns(int $id)
    {
        $form = $this->forms->find($id);
        if (! $form) {
            return redirect()->to(site_url('admin/data-forms'))->with('error', 'That table does not exist.');
        }

        return view('admin/data_forms/columns', [
            'title' => 'Questions — ' . $form['code'],
            'user'  => $this->currentUser(),
            'form'  => $form,
            'columns' => $this->forms->columns($id, (int) $form['current_version']),
            'types' => FormSchema::COLUMN_TYPES,
            'indicators' => $this->indicators(),
            'hasData' => $this->forms->hasSubmissions($id),
            'versions' => $this->forms->versions($id),
        ]);
    }

    public function saveColumns(int $id)
    {
        $form = $this->forms->find($id);
        if (! $form) {
            return redirect()->to(site_url('admin/data-forms'))->with('error', 'That table does not exist.');
        }

        $columns = $this->columnsFromPost((array) $this->request->getPost('columns'));
        if ($columns === []) {
            return redirect()->back()->with('error', 'Add at least one question before saving the shape.');
        }

        [$version, $saved, $newVersion] = $this->saveShape($id, $columns, 'Questions changed');

        return redirect()->to(site_url('admin/data-forms/' . $id . '/questions'))->with(
            'message',
            $saved . ' question(s) saved on version ' . $version . ($newVersion ? ' (a new version, so earlier submissions keep their shape).' : '.')
        );
    }

    public function pasteColumns(int $id)
    {
        $form = $this->forms->find($id);
        if (! $form) {
            return redirect()->to(site_url('admin/data-forms'))->with('error', 'That table does not exist.');
        }

        $raw = trim((string) $this->request->getPost('headings'));
        if ($raw === '') {
            return redirect()->back()->with('error', 'Paste the column headings first, one to a line or tab-separated.');
        }

        $headings = [];
        if (! str_contains($raw, "\n") && str_contains($raw, "\t")) {
            $headings = explode("\t", $raw);
        } else {
            $headings = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        }

        $columns = [];
        $keys    = [];
        foreach ($headings as $heading) {
            $heading = trim((string) $heading);
            if ($heading === '') {
                continue;
            }
            $key = FormSchema::columnKey($heading, $keys);
            $keys[] = $key;
            $columns[] = [
                'heading' => $heading,
                'column_key' => $key,
                'data_type' => FormSchema::guessType($heading),
                'is_required' => 1,
            ];
        }

        if ($columns === []) {
            return redirect()->back()->with('error', 'No usable headings were found in what you pasted.');
        }

        [$version, $saved, $newVersion] = $this->saveShape($id, $columns, 'Shape read from pasted headings');

        return redirect()->to(site_url('admin/data-forms/' . $id . '/questions'))->with(
            'message',
            $saved . ' heading(s) read in on version ' . $version . ($newVersion ? ' (a new version).' : '.') . ' Check the types before relying on them.'
        );
    }

    // =====================================================================
    // HELPERS
    // =====================================================================

    /** Build the question list from the editor's posted rows. */
    private function columnsFromPost(array $posted): array
    {
        $columns = [];
        $keys    = [];

        foreach ($posted as $row) {
            if (! is_array($row)) {
                continue;
            }
            $heading = trim((string) ($row['heading'] ?? ''));
            if ($heading === '') {
                continue;
            }

            $key = FormSchema::slug((string) ($row['column_key'] ?? ''));
            if ($key === '' || in_array($key, $keys, true)) {
                $key = FormSchema::columnKey($heading, $keys);
            }
            $keys[] = $key;

            $type = (string) ($row['data_type'] ?? 'TEXT');
            if (! array_key_exists($type, FormSchema::COLUMN_TYPES)) {
                $type = 'TEXT';
            }

            $options = [];
            if ($type === 'SELECT') {
                $options = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string) ($row['options_text'] ?? '')) ?: [])));
            }

            $min = trim((string) ($row['min_value'] ?? ''));
            $max = trim((string) ($row['max_value'] ?? ''));
            if (! is_numeric($min)) { $min = ''; }
            if (! is_numeric($max)) { $max = ''; }

            $columns[] = [
                'heading' => $heading,
                'column_key' => $key,
                'data_type' => $type,
                'unit' => trim((string) ($row['unit'] ?? '')),
                'options' => $options,
                'min_value' => $min,
                'max_value' => $max,
                'help_text' => trim((string) ($row['help_text'] ?? '')),
                'is_required' => $this->anyTicked($row['is_required'] ?? null),
                'is_total' => $this->anyTicked($row['is_total'] ?? null)
                    && in_array($type, \App\Libraries\FormTotals::NUMERIC_TYPES, true),
                'linked_indicator_id' => ($row['linked_indicator_id'] ?? '') !== '' ? (int) $row['linked_indicator_id'] : null,
            ];
        }

        return $columns;
    }

    /** A tick box posts with a hidden 0 beside it; any 1 means ticked. */
    private function anyTicked(mixed $value): bool
    {
        foreach ((array) $value as $item) {
            if ((string) $item === '1') {
                return true;
            }
        }

        return false;
    }

    /**
     * Save a shape, moving to a new version first when the form already has
     * submissions: the data filled against an older shape must stay readable.
     *
     * @return array{0: int, 1: int, 2: bool}
     */
    private function saveShape(int $formId, array $columns, string $note): array
    {
        $form    = $this->forms->find($formId);
        $current = (int) ($form['current_version'] ?? 1);
        $userId  = (int) ($this->currentUser()['id'] ?? 0) ?: null;
        $newVersion = false;

        if ($this->forms->hasSubmissions($formId)) {
            $version = $this->forms->createVersion($formId, $note, $userId);
            $newVersion = true;
        } else {
            $version = $this->forms->ensureVersion($formId, $userId);
        }

        $saved = $this->forms->saveColumns($formId, $version, $columns);
        $this->audit('set_questions', 'data_form', $formId, ['version' => $version, 'columns' => $saved]);

        return [$version, $saved, $newVersion];
    }

    private function validateForm(): bool
    {
        return (bool) $this->validate([
            'title' => 'required|min_length[3]|max_length[255]',
            'description' => 'permit_empty',
            'sector_id' => 'required|is_natural_no_zero',
            'sub_sector_id' => 'permit_empty|is_natural_no_zero',
            'owner_office_id' => 'required|is_natural_no_zero',
            'classification' => 'required|in_list[public,internal,confidential,restricted]',
            'status' => 'required|in_list[active,inactive]',
            'sort_order' => 'permit_empty|integer',
        ]);
    }

    private function postedForm(): array
    {
        return [
            'title' => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'sector_id' => (int) $this->request->getPost('sector_id'),
            'sub_sector_id' => $this->request->getPost('sub_sector_id') ? (int) $this->request->getPost('sub_sector_id') : null,
            'owner_office_id' => (int) $this->request->getPost('owner_office_id'),
            'classification' => (string) $this->request->getPost('classification'),
            'is_required' => $this->request->getPost('is_required') ? 1 : 0,
            'status' => (string) $this->request->getPost('status'),
            'sort_order' => (int) $this->request->getPost('sort_order'),
        ];
    }

    private function sectorAndOfficeAreValid(array $data): bool
    {
        $db = db_connect();

        $sectorOk = $db->table('sectors')->where('id', (int) $data['sector_id'])->where('is_active', 1)->countAllResults() > 0;
        $officeOk = $db->table('offices')->where('id', (int) $data['owner_office_id'])->where('is_active', 1)->countAllResults() > 0;
        $subOk    = true;
        if (! empty($data['sub_sector_id'])) {
            $subOk = $db->table('sub_sectors')->where('id', (int) $data['sub_sector_id'])->where('sector_id', (int) $data['sector_id'])->countAllResults() > 0;
        }

        return $sectorOk && $officeOk && $subOk;
    }

    /** Active indicators, id => code — name, for the optional link on a question. */
    private function indicators(): array
    {
        $rows = db_connect()->table('indicators')->select('id, code, name')->where('is_active', 1)->orderBy('code')->get()->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = $row['code'] . ' — ' . $row['name'];
        }

        return $out;
    }

    private function formData(?array $form): array
    {
        $db = db_connect();

        return [
            'title' => $form ? 'Edit ' . $form['code'] : 'Add a data table',
            'user' => $this->currentUser(),
            'form' => $form,
            'sectors' => $db->table('sectors')->where('is_active', 1)->orderBy('sort_order')->get()->getResultArray(),
            'subsectors' => $db->table('sub_sectors ss')->select('ss.*, s.name AS sector_name')
                ->join('sectors s', 's.id = ss.sector_id')
                ->where('ss.is_active', 1)->orderBy('ss.name')->get()->getResultArray(),
            'offices' => $db->table('offices')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
        ];
    }
}
