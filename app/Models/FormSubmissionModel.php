<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * One office's filled-in copy of a form for one reporting period — the
 * submission — and the rows (answers) that belong to it, plus the record of
 * each upload.
 *
 * Phase 1-3 keeps submissions in "draft"; the workflow columns are already
 * here so review and publication can be added without another migration.
 */
class FormSubmissionModel extends Model
{
    protected $table = 'form_submissions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'form_id', 'version_no', 'period_id', 'office_id', 'geography_id', 'classification',
        'workflow_status', 'source_name', 'source_url', 'notes',
        'submitted_by', 'submitted_at', 'validated_by', 'validated_at', 'published_by', 'published_at',
        'created_at', 'updated_at',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const WORKFLOW = ['draft', 'submitted', 'validated', 'returned_for_correction', 'published'];

    /** The submission for one form, period and office, or null. */
    public function findFor(int $formId, int $periodId, int $officeId): ?array
    {
        $row = $this->where('form_id', $formId)
            ->where('period_id', $periodId)
            ->where('office_id', $officeId)
            ->first();

        return $row ?: null;
    }

    /** The submission, created as a draft on first use. */
    public function openOrCreate(
        int $formId,
        int $version,
        int $periodId,
        int $officeId,
        string $classification = 'internal',
        ?int $userId = null,
    ): array {
        $existing = $this->findFor($formId, $periodId, $officeId);
        if ($existing) {
            return $existing;
        }

        $id = $this->insert([
            'form_id'        => $formId,
            'version_no'     => $version,
            'period_id'      => $periodId,
            'office_id'      => $officeId,
            'classification' => $classification,
            'workflow_status' => 'draft',
        ], true);

        return $this->find((int) $id);
    }

    // =====================================================================
    // ROWS
    // =====================================================================

    /** Every row of a submission, decoded, in insertion order. */
    public function rows(int $submissionId, int $limit = 5000): array
    {
        $rows = $this->db->table('form_rows')
            ->where('submission_id', $submissionId)
            ->orderBy('row_no', 'ASC')
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $decoded = json_decode((string) $row['data_json'], true);
            $row['values'] = is_array($decoded) ? $decoded : [];
        }

        return $rows;
    }

    public function countRows(int $submissionId): int
    {
        return $this->db->table('form_rows')->where('submission_id', $submissionId)->countAllResults();
    }

    /**
     * Write a checked sheet in place of whatever the submission held.
     *
     * @param list<array{data: array<string, mixed>, row_label: ?string, geography_id: ?int, ref_year: ?int}> $rows
     * @param array<string, mixed>                                                                       $meta
     *
     * @return array{written: int, replaced: int, upload_id: int}
     */
    public function replaceRows(int $submissionId, array $rows, array $meta = []): array
    {
        $db = db_connect();
        $replaced = $this->countRows($submissionId);

        $db->transStart();
        $db->table('form_rows')->where('submission_id', $submissionId)->delete();
        $written = $this->insertRows($submissionId, $rows, 0);
        $uploadId = $this->recordUpload($submissionId, $rows, $meta, $replaced);
        $db->transComplete();

        return ['written' => $written, 'replaced' => $replaced, 'upload_id' => $uploadId];
    }

    /**
     * Add a checked sheet after the rows already there.
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed>       $meta
     *
     * @return array{written: int, replaced: int, upload_id: int}
     */
    public function appendRows(int $submissionId, array $rows, array $meta = []): array
    {
        $db = db_connect();
        $start = (int) ($db->table('form_rows')->selectMax('row_no', 'max_no')->where('submission_id', $submissionId)->get()->getRowArray()['max_no'] ?? 0);

        $db->transStart();
        $written = $this->insertRows($submissionId, $rows, $start);
        $uploadId = $this->recordUpload($submissionId, $rows, $meta, 0);
        $db->transComplete();

        return ['written' => $written, 'replaced' => 0, 'upload_id' => $uploadId];
    }

    /** Remove a submission's rows, keeping the submission itself. */
    public function clearRows(int $submissionId): int
    {
        $had = $this->countRows($submissionId);
        $this->db->table('form_rows')->where('submission_id', $submissionId)->delete();

        return $had;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function insertRows(int $submissionId, array $rows, int $start): int
    {
        $batch = [];
        $no    = $start;
        $now   = date('Y-m-d H:i:s');

        foreach ($rows as $row) {
            $no++;
            $batch[] = [
                'submission_id' => $submissionId,
                'row_no'        => $no,
                'row_label'     => $row['row_label'] ?? null,
                'geography_id'  => $row['geography_id'] ?? null,
                'ref_year'      => $row['ref_year'] ?? null,
                'data_json'     => json_encode($row['data'] ?? [], JSON_UNESCAPED_UNICODE),
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        if ($batch !== []) {
            $this->db->table('form_rows')->insertBatch($batch);
        }

        return count($batch);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed>       $meta
     */
    private function recordUpload(int $submissionId, array $rows, array $meta, int $replaced): int
    {
        $submission = $this->find($submissionId);

        $this->db->table('form_uploads')->insert([
            'submission_id' => $submissionId,
            'form_id'       => (int) ($submission['form_id'] ?? 0),
            'file_name'     => $meta['file_name'] ?? null,
            'mapping_json'  => isset($meta['mapping']) ? json_encode($meta['mapping'], JSON_UNESCAPED_UNICODE) : null,
            'rows_offered'  => (int) ($meta['rows_offered'] ?? count($rows)),
            'rows_written'  => count($rows),
            'rows_replaced' => $replaced,
            'problems_json' => null,
            'uploaded_by'   => $meta['uploaded_by'] ?? null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    /** Upload history, newest first. */
    public function uploads(int $submissionId, int $limit = 10): array
    {
        return $this->db->table('form_uploads')
            ->where('submission_id', $submissionId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /** Submissions of one form, for the building office's overview. */
    public function forForm(int $formId): array
    {
        return $this->db->table('form_submissions s')
            ->select('s.*, p.label AS period_label, o.name AS office_name, '
                . '(SELECT COUNT(*) FROM ' . $this->db->DBPrefix . 'form_rows r WHERE r.submission_id = s.id) AS row_count')
            ->join('reporting_periods p', 'p.id = s.period_id', 'left')
            ->join('offices o', 'o.id = s.office_id', 'left')
            ->where('s.form_id', $formId)
            ->orderBy('p.starts_on', 'DESC')
            ->orderBy('o.name', 'ASC')
            ->get()->getResultArray();
    }
}
