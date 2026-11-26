<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Carry linked indicator choices from each form's current version to older
 * versions, so a table published before the link was added can still sync its
 * linked observations.
 */
class SyncLinkedIndicators extends Migration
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

            foreach ($columns as $column) {
                $this->db->table('form_columns')
                    ->where('form_id', $formId)
                    ->where('column_key', $column['column_key'])
                    ->update(['linked_indicator_id' => $column['linked_indicator_id'] ?? null]);
            }
        }
    }

    public function down()
    {
        // Link choices are intentionally left in place.
    }
}
