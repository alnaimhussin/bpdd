<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * TOTAL is a display flag, not part of a table's shape. Copy it from each
 * form's current version to older versions so submissions published before
 * the flag was added also show their total row.
 */
class SyncTotalFlags extends Migration
{
    public function up()
    {
        $forms = $this->db->table('data_forms')->select('id, current_version')->get()->getResultArray();

        foreach ($forms as $form) {
            $formId = (int) $form['id'];
            $version = (int) ($form['current_version'] ?? 0);
            if ($version < 1) {
                continue;
            }

            $columns = $this->db->table('form_columns')
                ->where('form_id', $formId)
                ->where('version_no', $version)
                ->get()->getResultArray();

            $totalKeys = [];
            $plainKeys = [];
            foreach ($columns as $column) {
                if ((int) ($column['is_total'] ?? 0) === 1) {
                    $totalKeys[] = $column['column_key'];
                } else {
                    $plainKeys[] = $column['column_key'];
                }
            }

            if ($totalKeys !== []) {
                $this->db->table('form_columns')
                    ->where('form_id', $formId)
                    ->whereIn('column_key', $totalKeys)
                    ->update(['is_total' => 1]);
            }
            if ($plainKeys !== []) {
                $this->db->table('form_columns')
                    ->where('form_id', $formId)
                    ->whereIn('column_key', $plainKeys)
                    ->update(['is_total' => 0]);
            }
        }
    }

    public function down()
    {
        // Flags are intentionally left in place.
    }
}
