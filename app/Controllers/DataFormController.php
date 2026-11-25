<?php

namespace App\Controllers;

use App\Libraries\DataFormAccess;

use App\Libraries\FormSchema;
use App\Libraries\Spreadsheet;
use App\Libraries\FormUploader;
use App\Models\DataFormModel;
use App\Models\FormSubmissionModel;

/**
 * Filling a data table: choose the reporting period, take the template,
 * upload the sheet, check it, commit it, and export what is there.
 */
class DataFormController extends BaseController
{
    private DataFormModel $forms;
    private FormSubmissionModel $submissions;
    private FormUploader $uploader;

    public function __construct()
    {
        $this->forms       = new DataFormModel();
        $this->submissions = new FormSubmissionModel();
        $this->uploader    = new FormUploader($this->forms, $this->submissions);
    }

    /** The tables an office can fill. */
    public function index()
    {
        $user     = $this->currentUser();
        $officeId = (int) ($user['office_id'] ?? 0);
        $canManage = in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true);

        $forms = array_values(array_filter(
            $this->forms->withCounts(''),
            static fn ($f) => $f['status'] === 'active' && ($canManage || (int) $f['owner_office_id'] === $officeId)
        ));

        return view('data_forms/index', [
            'title' => 'Data tables',
            'user'  => $user,
            'forms' => $forms,
        ]);
    }

    public function show(int $id, ?int $periodId = null)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periods  = $this->openPeriods();
        $periodId = $this->pickPeriod($periods, $periodId ?? (int) ($this->request->getGet('period_id') ?? 0));

        $submission = null;
        $version    = (int) $form['current_version'];
        $rows       = [];
        $uploads    = [];

        if ($periodId > 0) {
            $submission = $this->submissions->findFor($id, $periodId, $officeId);
            if ($submission) {
                $version = (int) $submission['version_no'];
                $rows    = $this->submissions->rows((int) $submission['id'], 200);
                $totalRows = $this->submissions->rows((int) $submission['id'], 100000);
                $uploads = $this->submissions->uploads((int) $submission['id']);
            }
        }

        $locked     = $submission !== null && FormSubmissionModel::isLocked((string) $submission['workflow_status']);
        $statusLabel = $submission ? (FormSubmissionModel::STATUS_LABELS[$submission['workflow_status']] ?? $submission['workflow_status']) : 'Not started';

        $documents = [];
        $canAttach = false;
        if ($submission) {
            $documents = db_connect()->table('source_documents')
                ->where('form_submission_id', (int) $submission['id'])
                ->orderBy('id', 'DESC')->get()->getResultArray();
            $canAttach = DataFormAccess::canAttach($submission, $this->currentUser());
        }

        return view('data_forms/show', [
            'title'      => $form['title'],
            'documents'  => $documents,
            'canAttach'  => $canAttach,
            'uploadUrl'  => $submission ? site_url('submissions/' . $submission['id'] . '/documents') : null,
            'locked'     => $locked,
            'statusLabel' => $statusLabel,
            'user'       => $this->currentUser(),
            'form'       => $form,
            'periods'    => $periods,
            'periodId'   => $periodId,
            'officeId'   => $officeId,
            'submission' => $submission,
            'columns'    => $this->forms->columns($id, $version),
            'currentColumns' => $this->forms->columns($id),
            'currentVersion' => (int) $form['current_version'],
            'version'    => $version,
            'rows'       => $rows,
            'totalRows'  => $totalRows ?? [],
            'rowCount'   => $submission ? $this->submissions->countRows((int) $submission['id']) : 0,
            'uploads'    => $uploads,
            'preview'    => session()->getFlashdata('form_preview'),
            'cities'     => db_connect()->table('geographic_units')->where('is_active', 1)->whereIn('level', ['city', 'municipality'])->orderBy('name')->get()->getResultArray(),
            'barangays'  => db_connect()->table('geographic_units')->where('is_active', 1)->where('level', 'barangay')->orderBy('name')->get()->getResultArray(),
        ]);
    }

    /** Show the column-mapping screen for an upload whose headings did not match. */
    public function mapForm(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId = (int) ($this->request->getGet('period_id') ?? 0);
        if ($periodId < 1 || ! $this->periodIsOpen($periodId)) {
            return redirect()->to(site_url('data-forms/' . $id))->with('error', 'Choose an open reporting period.');
        }

        $raw = $this->getRawStash($id, $periodId, $officeId);
        if ($raw === null) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'Upload the sheet again so its columns can be mapped.');
        }

        $version = (int) $form['current_version'];
        $headings = array_keys($raw['rows'][0] ?? []);
        $match = $this->uploader->matchColumns($id, $headings, $version);

        return view('data_forms/map', [
            'title' => 'Map columns — ' . $form['title'],
            'user' => $this->currentUser(),
            'form' => $form,
            'periodId' => $periodId,
            'columns' => $this->forms->columns($id, $version),
            'headings' => $headings,
            'matched' => $match['matched'],
            'sample' => array_slice($raw['rows'], 0, 3),
            'fileName' => $raw['file_name'] ?? 'upload',
        ]);
    }

    /** Apply the chosen mapping and check the sheet. */
    public function mapSave(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId = (int) $this->request->getPost('period_id');
        if ($periodId < 1 || ! $this->periodIsOpen($periodId)) {
            return redirect()->back()->with('error', 'Choose an open reporting period.');
        }

        $current = $this->submissions->findFor($id, $periodId, $officeId);
        if ($current && FormSubmissionModel::isLocked((string) $current['workflow_status'])) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission has been sent for review, so its rows cannot be changed unless it is returned for correction.');
        }

        $raw = $this->getRawStash($id, $periodId, $officeId);
        if ($raw === null) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'Upload the sheet again so its columns can be mapped.');
        }

        $version = (int) $form['current_version'];
        $columns = $this->forms->columns($id, $version);
        $allowed = array_column($columns, 'column_key');

        $mapping = [];
        foreach ((array) $this->request->getPost('map') as $heading => $key) {
            $key = (string) $key;
            if ($key !== '' && in_array($key, $allowed, true)) {
                $mapping[$heading] = $key;
            }
        }

        $mapped = array_values(array_unique(array_values($mapping)));
        $missing = [];
        foreach ($columns as $column) {
            if ((int) $column['is_required'] === 1 && ! in_array((string) $column['column_key'], $mapped, true)) {
                $missing[] = (string) $column['heading'];
            }
        }
        if ($missing !== []) {
            return redirect()->to(site_url('data-forms/' . $id . '/map?period_id=' . $periodId))
                ->with('error', 'Map a sheet column to each required question: ' . implode(', ', $missing) . '.');
        }

        $checked = $this->uploader->check($id, $version, $this->uploader->remapRows($raw['rows'], $mapping));
        $this->putStash($id, $periodId, $officeId, $checked, (string) ($raw['file_name'] ?? 'upload'));
        $this->removeRawStash($id, $periodId, $officeId);

        $existing = 0;
        $submission = $this->submissions->findFor($id, $periodId, $officeId);
        if ($submission) {
            $existing = $this->submissions->countRows((int) $submission['id']);
        }

        session()->setFlashdata('form_preview', [
            'file_name' => (string) ($raw['file_name'] ?? 'upload'),
            'period_id' => $periodId,
            'version' => $version,
            'ready' => count($checked['rows']),
            'problems' => array_slice($checked['problems'], 0, 200),
            'problem_count' => count($checked['problems']),
            'matched' => $checked['matched'],
            'unmatched' => $checked['unmatched'],
            'missing' => $checked['missing'],
            'sample' => array_slice($checked['rows'], 0, 5),
            'existing' => $existing,
        ]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId));
    }
    /** The blank template generated from the form's questions. */
    public function template(int $id)
    {
        $form = $this->forms->find($id);
        if (! $form) {
            return redirect()->to(site_url('data-forms'))->with('error', 'That table does not exist.');
        }
        if ($this->forms->columns($id) === []) {
            return redirect()->to(site_url('data-forms/' . $id))->with('error', 'This table has no questions yet, so there is no template to build.');
        }

        $format = strtolower((string) ($this->request->getGet('format') ?? 'csv'));

        if ($format === 'xlsx') {
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $form['code']) . '-template.xlsx"')
                ->setBody($this->uploader->templateXlsx($id));
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $form['code']) . '-template.csv"')
            ->setBody($this->uploader->template($id));
    }

    /** Check an uploaded sheet. Nothing is written here. */
    public function check(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId = (int) $this->request->getPost('period_id');
        if ($periodId < 1 || ! $this->periodIsOpen($periodId)) {
            return redirect()->back()->with('error', 'Choose an open reporting period.');
        }

        $current = $this->submissions->findFor($id, $periodId, $officeId);
        if ($current && FormSubmissionModel::isLocked((string) $current['workflow_status'])) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission has been sent for review, so its rows cannot be changed unless it is returned for correction.');
        }

        $file = $this->request->getFile('sheet');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Choose a CSV or Excel file to upload.');
        }
        if ($file->getSizeByUnit('mb') > 10) {
            return redirect()->back()->with('error', 'That file is larger than the 10 MB this upload accepts.');
        }

        $extension = strtolower((string) $file->getClientExtension());
        if (! in_array($extension, Spreadsheet::EXTENSIONS, true)) {
            return redirect()->back()->with('error', 'Upload a CSV, .xlsx or .xls file.');
        }

        try {
            $sheetRows = $this->uploader->readSheet($file->getTempName(), $extension);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'The spreadsheet could not be read: ' . $e->getMessage());
        }

        if ($sheetRows === []) {
            return redirect()->back()->with('error', 'The file is empty, or has no header row.');
        }

        $version = (int) $form['current_version'];
        $checked = $this->uploader->check($id, $version, $sheetRows);

        if ($checked['unmatched'] !== [] || $checked['missing'] !== []) {
            $this->putRawStash($id, $periodId, $officeId, $sheetRows, $file->getClientName());

            return redirect()->to(site_url('data-forms/' . $id . '/map?period_id=' . $periodId))
                ->with('message', 'Some headings did not match this table. Map the columns, then check the sheet again.');
        }

        $this->putStash($id, $periodId, $officeId, $checked, $file->getClientName());

        $existing = 0;
        $submission = $this->submissions->findFor($id, $periodId, $officeId);
        if ($submission) {
            $existing = $this->submissions->countRows((int) $submission['id']);
        }

        session()->setFlashdata('form_preview', [
            'file_name'     => $file->getClientName(),
            'period_id'     => $periodId,
            'version'       => $version,
            'ready'         => count($checked['rows']),
            'problems'      => array_slice($checked['problems'], 0, 200),
            'problem_count' => count($checked['problems']),
            'matched'       => $checked['matched'],
            'unmatched'     => $checked['unmatched'],
            'missing'       => $checked['missing'],
            'sample'        => array_slice($checked['rows'], 0, 5),
            'existing'      => $existing,
        ]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId));
    }

    /** Write the sheet that was checked. */
    public function commit(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId = (int) $this->request->getPost('period_id');
        if ($periodId < 1 || ! $this->periodIsOpen($periodId)) {
            return redirect()->back()->with('error', 'Choose an open reporting period.');
        }

        $current = $this->submissions->findFor($id, $periodId, $officeId);
        if ($current && FormSubmissionModel::isLocked((string) $current['workflow_status'])) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission has been sent for review, so its rows cannot be changed unless it is returned for correction.');
        }

        $checked = $this->readStash($id, $periodId, $officeId);
        if ($checked === null) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'Nothing has been checked yet. Upload the sheet again.');
        }
        if (($checked['problems'] ?? []) !== []) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'The last check did not pass, so nothing may be written.');
        }

        $submission = $this->submissions->openOrCreate(
            $id,
            (int) $form['current_version'],
            $periodId,
            $officeId,
            (string) $form['classification'],
            (int) ($this->currentUser()['id'] ?? 0) ?: null,
        );

        $mode = (string) ($this->request->getPost('mode') ?? 'replace');
        $mode = $mode === 'append' ? 'append' : 'replace';

        // A shape change after data existed moves the form to a new version.
        // Replacing is safe (the old rows go anyway); appending would mix two
        // shapes, so it is refused.
        if ((int) ($submission['version_no'] ?? 0) !== (int) $form['current_version']) {
            if ($mode === 'append') {
                return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                    ->with('error', 'The questions on this table changed after data was first submitted, so rows cannot be appended to the older shape. Replace the data instead, or ask the administrator.');
            }
            $this->submissions->update((int) $submission['id'], ['version_no' => (int) $form['current_version']]);
        }

        try {
            $result = $this->uploader->commit((int) $submission['id'], $checked, [
                'mode'        => $mode,
                'file_name'   => (string) ($checked['file_name'] ?? 'upload.csv'),
                'uploaded_by' => (int) ($this->currentUser()['id'] ?? 0) ?: null,
                'mapping'     => $checked['matched'] ?? [],
            ]);
        } catch (\Throwable $e) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'Nothing was written: ' . $e->getMessage());
        }

        $this->removeStash($id, $periodId, $officeId);
        $this->audit('import', 'data_form', $id, ['period_id' => $periodId, 'rows' => $result['written'], 'mode' => $mode]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
            ->with('message', $result['written'] . ' row(s) saved'
                . ($result['replaced'] > 0 ? ', replacing the ' . $result['replaced'] . ' that were there.' : '.'));
    }

    /** Download the rows already saved for the chosen period. */
    public function export(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId   = (int) ($this->request->getGet('period_id') ?? 0);
        $submission = $periodId > 0 ? $this->submissions->findFor($id, $periodId, $officeId) : null;
        if (! $submission) {
            return redirect()->to(site_url('data-forms/' . $id))->with('error', 'There is no saved data for that period yet.');
        }

        if (strtolower((string) ($this->request->getGet('format') ?? 'csv')) === 'xlsx') {
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $form['code']) . '-data.xlsx"')
                ->setBody($this->uploader->exportXlsx((int) $submission['id'], $id, (int) $submission['version_no']));
        }

        $csv = $this->uploader->export((int) $submission['id'], $id, (int) $submission['version_no']);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-' . strtolower((string) $form['code']) . '-data.csv"')
            ->setBody($csv);
    }

    /** Remove the rows for the chosen period, keeping the submission. */
    public function clear(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId   = (int) $this->request->getPost('period_id');
        $submission = $periodId > 0 ? $this->submissions->findFor($id, $periodId, $officeId) : null;
        if (! $submission) {
            return redirect()->to(site_url('data-forms/' . $id))->with('error', 'There is no data to clear for that period.');
        }
        if (FormSubmissionModel::isLocked((string) $submission['workflow_status'])) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission has been sent for review, so its rows cannot be cleared.');
        }

        $had = $this->submissions->clearRows((int) $submission['id']);
        $this->audit('clear', 'data_form', $id, ['period_id' => $periodId, 'rows' => $had]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
            ->with('message', $had . ' row(s) cleared.');
    }

    /** Send a saved table to PPDO for review. */
    public function submit(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId = (int) $this->request->getPost('period_id');
        if ($periodId < 1 || ! $this->periodIsOpen($periodId)) {
            return redirect()->back()->with('error', 'Choose an open reporting period.');
        }

        $submission = $this->submissions->findFor($id, $periodId, $officeId);
        if (! $submission) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'Save some rows before sending the table for review.');
        }

        $status = (string) $submission['workflow_status'];
        if (! in_array($status, ['draft', 'returned_for_correction'], true)) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission is already with PPDO (' . FormSubmissionModel::STATUS_LABELS[$status] . ').');
        }

        if (trim((string) ($submission['source_name'] ?? '')) === '') {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'Add the source for this table before sending it to PPDO.');
        }

        $rows = $this->submissions->countRows((int) $submission['id']);
        if ($rows < 1) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'There are no rows to send for review yet.');
        }

        $userId    = (int) ($this->currentUser()['id'] ?? 0) ?: null;
        $revision  = $this->submissions->snapshot((int) $submission['id'], $userId, 'Submitted for review');

        $this->submissions->update((int) $submission['id'], [
            'workflow_status' => 'submitted',
            'submitted_by'    => $userId,
            'submitted_at'    => date('Y-m-d H:i:s'),
            'validated_by'    => null,
            'validated_at'    => null,
            'review_note'     => null,
        ]);

        $this->audit('submit', 'data_form', $id, ['submission_id' => (int) $submission['id'], 'rows' => $rows, 'revision' => $revision]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
            ->with('message', 'Table sent to PPDO for review.');
    }

    /** Save the source citation for this period's submission. */
    public function saveSource(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId = (int) $this->request->getPost('period_id');
        if ($periodId < 1 || ! $this->periodIsOpen($periodId)) {
            return redirect()->back()->with('error', 'Choose an open reporting period.');
        }

        $submission = $this->submissions->findFor($id, $periodId, $officeId);
        if ($submission && FormSubmissionModel::isLocked((string) $submission['workflow_status'])) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission has been sent for review, so its source cannot be changed.');
        }

        if (! $this->validate([
            'source_name' => 'required|max_length[255]',
            'source_url' => 'permit_empty|max_length[1000]',
            'notes' => 'permit_empty',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $sourceName = trim((string) $this->request->getPost('source_name'));
        $sourceUrl  = trim((string) $this->request->getPost('source_url'));
        $notes      = trim((string) $this->request->getPost('notes'));

        if ($sourceUrl !== '') {
            $scheme = strtolower((string) parse_url($sourceUrl, PHP_URL_SCHEME));
            if (! filter_var($sourceUrl, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                return redirect()->back()->withInput()->with('error', 'The source link must be a valid HTTP or HTTPS URL.');
            }
        }

        if (! $submission) {
            $submission = $this->submissions->openOrCreate(
                $id,
                (int) $form['current_version'],
                $periodId,
                $officeId,
                (string) $form['classification'],
                (int) ($this->currentUser()['id'] ?? 0) ?: null,
            );
        }

        $this->submissions->update((int) $submission['id'], [
            'source_name' => $sourceName,
            'source_url'  => $sourceUrl !== '' ? $sourceUrl : null,
            'notes'       => $notes !== '' ? $notes : null,
        ]);
        $this->audit('source', 'data_form', $id, ['period_id' => $periodId]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))->with('message', 'Source saved.');
    }

    /** Add one row typed on screen (draft or returned tables only). */
    public function addRow(int $id)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId = (int) $this->request->getPost('period_id');
        if ($periodId < 1 || ! $this->periodIsOpen($periodId)) {
            return redirect()->back()->with('error', 'Choose an open reporting period.');
        }

        $submission = $this->submissions->findFor($id, $periodId, $officeId);
        if ($submission && FormSubmissionModel::isLocked((string) $submission['workflow_status'])) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission has been sent for review, so its rows cannot be changed.');
        }
        if ($submission && (int) $submission['version_no'] !== (int) $form['current_version']) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'The questions changed after this period was started, so a row typed here would not fit. Replace the data from a CSV instead.');
        }

        $columns = $this->forms->columns($id, (int) $form['current_version']);
        if ($columns === []) {
            return redirect()->back()->with('error', 'This table has no questions yet.');
        }

        $posted   = (array) $this->request->getPost('q');
        $values   = [];
        $problems = [];
        $geoId    = null;
        $refYear  = null;

        foreach ($columns as $column) {
            $key   = (string) $column['column_key'];
            $value = trim((string) ($posted[$key] ?? ''));

            if ($value === '' && (int) $column['is_required'] === 1) {
                $problems[] = 'The question "' . $column['heading'] . '" is required.';
                continue;
            }

            if ($value !== '') {
                $options = [];
                if (! empty($column['options_json'])) {
                    $decoded = json_decode((string) $column['options_json'], true);
                    $options = is_array($decoded) ? $decoded : [];
                }

                $why = FormSchema::valueProblem(
                    (string) $column['data_type'],
                    $value,
                    (string) $column['heading'],
                    $options,
                    $column['min_value'] === null ? null : (float) $column['min_value'],
                    $column['max_value'] === null ? null : (float) $column['max_value'],
                );

                if ($why === null && $column['data_type'] === 'GEOGRAPHY') {
                    $geo = $this->uploader->resolveGeography($value);
                    if ($geo === null) {
                        $why = 'The answer to "' . $column['heading'] . '" does not match a city, municipality or barangay in the geographic catalog.';
                    } else {
                        $geoId = (int) $geo['id'];
                    }
                }

                if ($why !== null) {
                    $problems[] = $why;
                    continue;
                }

                if ($column['data_type'] === 'YEAR' && $refYear === null) {
                    $refYear = (int) $value;
                }
            }

            $values[$key] = $value === '' ? null : $value;
        }

        if ($problems !== []) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))->with('error', implode(' ', $problems));
        }

        $first  = reset($values);
        $userId = (int) ($this->currentUser()['id'] ?? 0) ?: null;

        if ($submission === null) {
            $submission = $this->submissions->openOrCreate(
                $id,
                (int) $form['current_version'],
                $periodId,
                $officeId,
                (string) $form['classification'],
                $userId,
            );
        }

        $this->submissions->addRow((int) $submission['id'], [
            'data' => $values,
            'row_label' => $first === false || $first === null ? null : substr((string) $first, 0, 255),
            'geography_id' => $geoId,
            'ref_year' => $refYear,
        ], ['file_name' => 'Typed on screen', 'uploaded_by' => $userId]);

        $this->audit('add_row', 'data_form', $id, ['period_id' => $periodId]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))->with('message', 'Row added.');
    }

    /** Remove one row (draft or returned tables only). */
    public function deleteRow(int $id, int $rowId)
    {
        $context = $this->context($id);
        if (is_string($context)) {
            return redirect()->to(site_url('data-forms'))->with('error', $context);
        }
        [$form, $officeId] = $context;

        $periodId   = (int) $this->request->getPost('period_id');
        $submission = $periodId > 0 ? $this->submissions->findFor($id, $periodId, $officeId) : null;
        if (! $submission) {
            return redirect()->to(site_url('data-forms/' . $id))->with('error', 'There is no data to change for that period.');
        }
        if (FormSubmissionModel::isLocked((string) $submission['workflow_status'])) {
            return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
                ->with('error', 'This submission has been sent for review, so its rows cannot be changed.');
        }

        $deleted = $this->submissions->deleteRow((int) $submission['id'], $rowId);
        $this->audit('delete_row', 'data_form', $id, ['period_id' => $periodId, 'row_id' => $rowId, 'deleted' => $deleted]);

        return redirect()->to(site_url('data-forms/' . $id . '?period_id=' . $periodId))
            ->with($deleted ? 'message' : 'error', $deleted ? 'Row removed.' : 'That row was not found on this submission.');
    }

    // =====================================================================
    // HELPERS
    // =====================================================================

    /** @return array{0: array, 1: int}|string The form and this account's office, or an error message. */
    private function context(int $id)
    {
        $form = $this->forms->withLabels($id);
        if (! $form || $form['status'] !== 'active') {
            return 'That table is not available.';
        }

        $user     = $this->currentUser();
        $officeId = (int) ($user['office_id'] ?? 0);
        if ($officeId < 1) {
            return 'Your account is not assigned to an office, so it cannot fill a data table.';
        }

        $canManage = in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true);
        if (! $canManage && (int) $form['owner_office_id'] !== $officeId) {
            return 'That table is supplied by another office.';
        }

        return [$form, $officeId];
    }

    private function openPeriods(): array
    {
        return db_connect()->table('reporting_periods')
            ->where('is_open', 1)
            ->orderBy('starts_on', 'DESC')
            ->get()->getResultArray();
    }

    private function periodIsOpen(int $periodId): bool
    {
        return db_connect()->table('reporting_periods')->where('id', $periodId)->where('is_open', 1)->countAllResults() > 0;
    }

    private function pickPeriod(array $periods, int $wanted): int
    {
        foreach ($periods as $period) {
            if ((int) $period['id'] === $wanted) {
                return $wanted;
            }
        }

        return $periods === [] ? 0 : (int) $periods[0]['id'];
    }

    private function rawStashPath(int $formId, int $periodId, int $officeId): string
    {
        return $this->stashPath($formId, $periodId, $officeId) . '-raw';
    }

    private function putRawStash(int $formId, int $periodId, int $officeId, array $rows, string $fileName): void
    {
        file_put_contents($this->rawStashPath($formId, $periodId, $officeId), json_encode([
            'rows' => $rows,
            'file_name' => $fileName,
        ], JSON_UNESCAPED_UNICODE));
    }

    private function getRawStash(int $formId, int $periodId, int $officeId): ?array
    {
        $path = $this->rawStashPath($formId, $periodId, $officeId);
        if (! is_file($path)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) && isset($data['rows']) && is_array($data['rows']) ? $data : null;
    }

    private function removeRawStash(int $formId, int $periodId, int $officeId): void
    {
        $path = $this->rawStashPath($formId, $periodId, $officeId);
        if (is_file($path)) {
            @unlink($path);
        }
    }
    private function stashPath(int $formId, int $periodId, int $officeId): string
    {
        $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'imports';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir . DIRECTORY_SEPARATOR . 'form-' . $formId . '-p' . $periodId . '-o' . $officeId . '-s' . session_id() . '.json';
    }

    private function putStash(int $formId, int $periodId, int $officeId, array $checked, string $fileName): void
    {
        $payload = $checked;
        $payload['file_name'] = $fileName;

        file_put_contents($this->stashPath($formId, $periodId, $officeId), json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function readStash(int $formId, int $periodId, int $officeId): ?array
    {
        $path = $this->stashPath($formId, $periodId, $officeId);
        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    private function removeStash(int $formId, int $periodId, int $officeId): void
    {
        $path = $this->stashPath($formId, $periodId, $officeId);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
