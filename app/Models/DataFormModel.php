<?php

namespace App\Models;

use App\Libraries\FormSchema;
use CodeIgniter\Model;

/**
 * The register of data tables (forms) and the questions (columns) that give
 * each one its shape. Modelled on PDPFP's DataTableModel.
 */
class DataFormModel extends Model
{
    protected $table = 'data_forms';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'code', 'title', 'description', 'sector_id', 'sub_sector_id', 'owner_office_id',
        'classification', 'is_required', 'status', 'current_version', 'sort_order',
        'created_by', 'created_at', 'updated_at',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public const CLASSIFICATIONS = ['public', 'internal', 'confidential', 'restricted'];
    public const STATUSES = ['active', 'inactive'];

    // =====================================================================
    // THE REGISTER
    // =====================================================================

    /** Every form, with the counts the list and the state badge need. */
    public function withCounts(string $search = '', ?int $limit = null, int $offset = 0, string $sort = 'title'): array
    {
        $p = $this->db->DBPrefix;

        $builder = $this->db->table('data_forms f')
            ->select('f.*, s.code AS sector_code, s.name AS sector_name, o.name AS office_name, '
                . "(SELECT COUNT(*) FROM {$p}form_columns c WHERE c.form_id = f.id AND c.version_no = f.current_version) AS column_count, "
                . "(SELECT COUNT(*) FROM {$p}form_submissions sub WHERE sub.form_id = f.id) AS submission_count, "
                . "(SELECT COUNT(*) FROM {$p}form_rows r JOIN {$p}form_submissions sub2 ON sub2.id = r.submission_id WHERE sub2.form_id = f.id) AS row_count")
            ->join('sectors s', 's.id = f.sector_id', 'left')
            ->join('offices o', 'o.id = f.owner_office_id', 'left');

        if (trim($search) !== '') {
            $builder->groupStart()
                ->like('f.title', trim($search))
                ->orLike('f.code', trim($search))
                ->groupEnd();
        }

        if ($sort === 'code') {
            $builder->orderBy('f.code', 'ASC')->orderBy('f.title', 'ASC');
        } else {
            $builder->orderBy('f.sort_order', 'ASC')->orderBy('f.title', 'ASC');
        }
        if ($limit !== null) {
            $builder->limit($limit, $offset);
        }

        $rows = $builder->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['state'] = $this->state($row);
        }

        return $rows;
    }

    /** How many forms match the register search. */
    public function countForms(string $search = ''): int
    {
        $builder = $this->db->table('data_forms f');
        if (trim($search) !== '') {
            $builder->groupStart()->like('f.title', trim($search))->orLike('f.code', trim($search))->groupEnd();
        }

        return $builder->countAllResults();
    }

    /** One form with its sector and office names. */
    public function withLabels(int $id): ?array
    {
        $p = $this->db->DBPrefix;

        $row = $this->db->table('data_forms f')
            ->select('f.*, s.code AS sector_code, s.name AS sector_name, ss.name AS sub_sector_name, o.name AS office_name, '
                . "(SELECT COUNT(*) FROM {$p}form_columns c WHERE c.form_id = f.id AND c.version_no = f.current_version) AS column_count, "
                . "(SELECT COUNT(*) FROM {$p}form_submissions sub WHERE sub.form_id = f.id) AS submission_count, "
                . "(SELECT COUNT(*) FROM {$p}form_rows r JOIN {$p}form_submissions sub2 ON sub2.id = r.submission_id WHERE sub2.form_id = f.id) AS row_count")
            ->join('sectors s', 's.id = f.sector_id', 'left')
            ->join('sub_sectors ss', 'ss.id = f.sub_sector_id', 'left')
            ->join('offices o', 'o.id = f.owner_office_id', 'left')
            ->where('f.id', $id)
            ->get()->getRowArray();

        if ($row) {
            $row['state'] = $this->state($row);
        }

        return $row ?: null;
    }

    public function state(array $row): string
    {
        if ((int) ($row['column_count'] ?? 0) === 0) {
            return 'NO_COLUMNS';
        }
        if ((int) ($row['submission_count'] ?? 0) === 0) {
            return 'NO_DATA';
        }

        return 'HAS_DATA';
    }

    public static function stateLabel(string $state): string
    {
        return match ($state) {
            'NO_COLUMNS' => 'Questions not set',
            'NO_DATA'    => 'No data yet',
            'HAS_DATA'   => 'Has data',
            default      => $state,
        };
    }

    /** Select options: id => "SOC-DF-001 — title". */
    public function options(): array
    {
        $rows = $this->orderBy('sort_order', 'ASC')->orderBy('title', 'ASC')->findAll();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = $row['code'] . ' — ' . $row['title'];
        }

        return $out;
    }

    /** The next free code for a sector, e.g. SOC-DF-001. */
    public function generateCode(int $sectorId): string
    {
        $sector = $this->db->table('sectors')->where('id', $sectorId)->get()->getRowArray();
        $prefix = strtoupper((string) ($sector['code'] ?? 'DF')) . '-DF-';

        $like = $prefix;
        $rows = $this->db->table('data_forms')->select('code')->like('code', $like, 'after')->get()->getResultArray();
        $max  = 0;
        foreach ($rows as $row) {
            $n = (int) substr((string) $row['code'], strlen($prefix));
            $max = max($max, $n);
        }

        return $prefix . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    // =====================================================================
    // VERSIONS AND QUESTIONS
    // =====================================================================

    public function versions(int $formId): array
    {
        return $this->db->table('form_versions')
            ->where('form_id', $formId)
            ->orderBy('version_no', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * The questions of one version, in print order. With no version given the
     * form's current one is used.
     */
    public function columns(int $formId, ?int $version = null): array
    {
        if ($version === null) {
            $form = $this->find($formId);
            $version = (int) ($form['current_version'] ?? 1);
        }

        return $this->db->table('form_columns')
            ->where('form_id', $formId)
            ->where('version_no', $version)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    public function hasSubmissions(int $formId, ?int $version = null): bool
    {
        $builder = $this->db->table('form_submissions')->where('form_id', $formId);
        if ($version !== null) {
            $builder->where('version_no', $version);
        }

        return $builder->countAllResults() > 0;
    }

    /** Create the first version row if the form has none yet. */
    public function ensureVersion(int $formId, ?int $userId = null): int
    {
        $existing = $this->versions($formId);
        if ($existing !== []) {
            return (int) $existing[0]['version_no'];
        }

        $this->db->table('form_versions')->insert([
            'form_id'    => $formId,
            'version_no' => 1,
            'notes'      => 'First shape',
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->update($formId, ['current_version' => 1]);

        return 1;
    }

    /**
     * Copy the shape forward as a new version. Used when a form that already
     * has submissions needs its questions changed: the data stays readable
     * under the version it was filled against.
     */
    public function createVersion(int $formId, ?string $notes = null, ?int $userId = null): int
    {
        $rows = $this->db->table('form_versions')
            ->selectMax('version_no', 'max_version')
            ->where('form_id', $formId)
            ->get()->getRowArray();
        $next = (int) ($rows['max_version'] ?? 0) + 1;

        $this->db->table('form_versions')->insert([
            'form_id'    => $formId,
            'version_no' => $next,
            'notes'      => $notes,
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->update($formId, ['current_version' => $next]);

        return $next;
    }

    /**
     * Replace one version's questions.
     *
     * @param list<array<string, mixed>> $columns
     */
    public function saveColumns(int $formId, int $version, array $columns): int
    {
        $db = db_connect();
        $db->transStart();

        $db->table('form_columns')->where('form_id', $formId)->where('version_no', $version)->delete();

        $order = 0;
        $saved = 0;
        $totalKeys = [];
        $plainKeys = [];
        $linkedKeys = [];
        foreach ($columns as $column) {
            $heading = trim((string) ($column['heading'] ?? ''));
            if ($heading === '') {
                continue;
            }
            $order += 10;
            $min = trim((string) ($column['min_value'] ?? ''));
            $max = trim((string) ($column['max_value'] ?? ''));
            $columnKey = (string) $column['column_key'];
            if (! empty($column['is_total'])) {
                $totalKeys[] = $columnKey;
            } else {
                $plainKeys[] = $columnKey;
            }
            $linkedKeys[$columnKey] = ! empty($column['linked_indicator_id']) ? (int) $column['linked_indicator_id'] : null;

            $db->table('form_columns')->insert([
                'form_id'            => $formId,
                'version_no'         => $version,
                'heading'            => substr($heading, 0, FormSchema::MAX_HEADING_LENGTH),
                'column_key'         => $columnKey,
                'data_type'          => array_key_exists((string) $column['data_type'], FormSchema::COLUMN_TYPES) ? $column['data_type'] : 'TEXT',
                'unit'               => trim((string) ($column['unit'] ?? '')) ?: null,
                'options_json'       => ! empty($column['options']) ? json_encode(array_values($column['options']), JSON_UNESCAPED_UNICODE) : null,
                'min_value'          => $min === '' ? null : $min,
                'max_value'          => $max === '' ? null : $max,
                'help_text'          => trim((string) ($column['help_text'] ?? '')) ?: null,
                'is_required'        => ! empty($column['is_required']) ? 1 : 0,
                'is_total'           => ! empty($column['is_total']) ? 1 : 0,
                'sort_order'         => $order,
                'linked_indicator_id' => ! empty($column['linked_indicator_id']) ? (int) $column['linked_indicator_id'] : null,
                'created_at'         => date('Y-m-d H:i:s'),
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);
            $saved++;
        }

        // TOTAL is a display flag, not a new table shape. Carry it across every
        // version with the same column key so a published submission still
        // shows the total after questions are edited.
        if ($totalKeys !== []) {
            $db->table('form_columns')->where('form_id', $formId)->whereIn('column_key', $totalKeys)->update(['is_total' => 1]);
        }
        if ($plainKeys !== []) {
            $db->table('form_columns')->where('form_id', $formId)->whereIn('column_key', $plainKeys)->update(['is_total' => 0]);
        }
        foreach ($linkedKeys as $columnKey => $indicatorId) {
            $db->table('form_columns')->where('form_id', $formId)->where('column_key', $columnKey)
                ->update(['linked_indicator_id' => $indicatorId]);
        }

        $db->transComplete();

        return $saved;
    }

    /** The questions of a version, keyed by their column key (for lookups). */
    public function columnsByKey(int $formId, int $version): array
    {
        $out = [];
        foreach ($this->columns($formId, $version) as $column) {
            $out[(string) $column['column_key']] = $column;
        }

        return $out;
    }
}
