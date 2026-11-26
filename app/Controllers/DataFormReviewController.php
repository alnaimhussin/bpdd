<?php

namespace App\Controllers;

use App\Libraries\DataFormAccess;
use App\Libraries\RestrictedVault;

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
        $search  = trim((string) $this->request->getGet('q'));
        $perPage = 20;
        $total   = $this->submissions->countReviewQueue($search);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        return view('data_forms/review_index', [
            'title' => 'Data reviews',
            'user'  => $this->currentUser(),
            'submissions' => $this->submissions->reviewQueue($perPage, ($page - 1) * $perPage, $search),
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('data-forms/review') . '?' . ($search !== '' ? 'q=' . rawurlencode($search) . '&' : '') . 'page=',
        ]);
    }

    public function show(int $id)
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission) {
            return redirect()->to(site_url('data-forms/review'))->with('error', 'That submission does not exist.');
        }

        $documents = db_connect()->table('source_documents')
            ->where('form_submission_id', (int) $submission['id'])
            ->orderBy('id', 'DESC')->get()->getResultArray();

        return view('data_forms/review_show', [
            'title' => 'Review — ' . $submission['form_title'],
            'documents' => $documents,
            'canAttach' => DataFormAccess::canAttach($submission, $this->currentUser()),
            'uploadUrl' => site_url('submissions/' . $submission['id'] . '/documents'),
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

        [$created, $skipped] = $this->writeLinkedObservations($id);

        $message = 'Table published for its permitted audience.';
        if ($created > 0) {
            $message .= ' ' . $created . ' draft observation(s) were created from its linked questions.';
        }
        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' linked value(s) were skipped (no geography, not numeric, indicator not assigned to the office, or already recorded).';
        }

        return redirect()->to(site_url('data-forms/review/' . $id))->with('message', $message);
    }

    /**
     * Turn the numeric values of questions that are linked to indicators into
     * draft observations, which then go through the normal observation review.
     *
     * @return array{0: int, 1: int} created and skipped
     */
    private function writeLinkedObservations(int $submissionId): array
    {
        $submission = $this->submissions->withLabels($submissionId);
        if (! $submission) {
            return [0, 0];
        }

        $columns = $this->forms->columns((int) $submission['form_id'], (int) $submission['version_no']);
        $form = $this->forms->find((int) $submission['form_id']);
        $latestVersion = (int) ($form['current_version'] ?? 0);
        if ($latestVersion > 0 && $latestVersion !== (int) $submission['version_no']) {
            $links = [];
            foreach ($this->forms->columns((int) $submission['form_id'], $latestVersion) as $latestColumn) {
                $links[(string) $latestColumn['column_key']] = $latestColumn['linked_indicator_id'] ?? null;
            }
            foreach ($columns as &$column) {
                if (empty($column['linked_indicator_id']) && ! empty($links[(string) $column['column_key']])) {
                    $column['linked_indicator_id'] = $links[(string) $column['column_key']];
                }
            }
            unset($column);
        }
        $linked  = array_values(array_filter($columns, static fn ($column) => ! empty($column['linked_indicator_id'])));
        if ($linked === []) {
            return [0, 0];
        }

        $rows = $this->submissions->rows($submissionId, 20000);
        $db   = db_connect();
        $created = 0;
        $skipped = 0;
        $geoColumns = array_values(array_filter($columns, static function (array $column): bool {
            return (string) $column['data_type'] === 'GEOGRAPHY'
                || preg_match('/city|municipal|barangay/i', (string) $column['heading']) === 1;
        }));

        foreach ($rows as $row) {
            $geographyId = (int) ($row['geography_id'] ?? 0);

            // Older/text City columns carry the place name but not a geography_id.
            if ($geographyId < 1) {
                foreach ($geoColumns as $geoColumn) {
                    $geographyId = $this->resolveGeographyId($row['values'][$geoColumn['column_key']] ?? '');
                    if ($geographyId > 0) {
                        break;
                    }
                }
            }

            foreach ($linked as $column) {
                $type = (string) $column['data_type'];
                if (! in_array($type, ['NUMBER', 'DECIMAL', 'PERCENT', 'CURRENCY'], true)) {
                    $skipped++;
                    continue;
                }
                if ($geographyId < 1) {
                    $skipped++;
                    continue;
                }

                $raw = $row['values'][$column['column_key']] ?? null;
                if (! is_string($raw) && ! is_numeric($raw)) {
                    $skipped++;
                    continue;
                }
                $numeric = is_string($raw) ? str_replace([',', ' '], '', $raw) : $raw;
                if (! is_numeric($numeric)) {
                    $skipped++;
                    continue;
                }

                $indicatorId = (int) $column['linked_indicator_id'];
                $periodId    = (int) $submission['period_id'];

                $assignedOffices = array_map('intval', array_column(
                    $db->table('indicator_office_assignments')
                        ->select('office_id')
                        ->where('indicator_id', $indicatorId)
                        ->orderBy('id')
                        ->get()->getResultArray(),
                    'office_id'
                ));
                if ($assignedOffices === []) {
                    $skipped++;
                    continue;
                }

                $submissionOffice = (int) $submission['office_id'];
                $officeId = in_array($submissionOffice, $assignedOffices, true)
                    ? $submissionOffice
                    : $assignedOffices[0];

                $exists = $db->table('indicator_observations')
                    ->where('indicator_id', $indicatorId)->where('period_id', $periodId)
                    ->where('geographic_unit_id', $geographyId)->where('office_id', $officeId)
                    ->countAllResults() > 0;
                if ($exists) {
                    $skipped++;
                    continue;
                }

                $linked = [
                    'indicator_id' => $indicatorId,
                    'period_id' => $periodId,
                    'geographic_unit_id' => $geographyId,
                    'office_id' => $officeId,
                    'observed_on' => null,
                    'received_at' => date('Y-m-d H:i:s'),
                    'numeric_value' => $numeric,
                    'text_value' => null,
                    'value_state' => 'reported',
                    'classification' => (string) $submission['classification'],
                    'source_name' => substr('Data table ' . $submission['form_code'] . ' — ' . $submission['form_title'], 0, 250),
                    'source_method' => 'form_table',
                    'source_url' => null,
                    'quality_note' => 'From data table submission #' . $submissionId,
                    'workflow_status' => 'draft',
                    'submitted_by' => null,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                $db->table('indicator_observations')->insert((new RestrictedVault())->sealObservation($linked));
                $created++;
            }
        }

        if ($created > 0 || $skipped > 0) {
            $this->audit('link_observations', 'data_form', (int) $submission['form_id'], [
                'submission_id' => $submissionId, 'created' => $created, 'skipped' => $skipped,
            ]);
        }

        return [$created, $skipped];
    }

    /** Resolve a "geo:18", a place name or a PSGC code to a geographic unit id. */
    private function resolveGeographyId(mixed $value): int
    {
        if (! is_string($value) || trim($value) === '') {
            return 0;
        }

        $value = trim($value);
        $db = db_connect();
        if (preg_match('/^geo:(\d+)$/', $value, $matches)) {
            return (int) $db->table('geographic_units')->where('id', (int) $matches[1])->where('is_active', 1)->countAllResults() > 0
                ? (int) $matches[1]
                : 0;
        }

        $row = $db->table('geographic_units')
            ->groupStart()->where('name', $value)->orWhere('psgc_code', $value)->groupEnd()
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()->getRowArray();

        return $row ? (int) $row['id'] : 0;
    }

    /**
     * Re-run linked-indicator drafts for an already published table, so a link
     * added or corrected after publication can be synced without republishing.
     */
    public function syncLinked(int $id)
    {
        $submission = $this->submissions->withLabels($id);
        if (! $submission || $submission['workflow_status'] !== 'published') {
            return $this->back('Only a published table can sync linked indicator values.');
        }

        [$created, $skipped] = $this->writeLinkedObservations($id);
        $message = $created . ' linked observation(s) created as drafts.';
        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' value(s) skipped: check the geography column, office assignment, or existing observations.';
        }

        return redirect()->to(site_url('data-forms/review/' . $id))->with('message', $message);
    }

    private function back(string $message)
    {
        return redirect()->to(site_url('data-forms/review'))->with('error', $message);
    }
}
