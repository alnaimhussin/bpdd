<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The map register now shows the responsible office as its Source. Existing
 * maps were registered without an office, so default them to PPDO; an editor
 * can change any individual map afterwards.
 */
class AssignMapOffice extends Migration
{
    public function up()
    {
        $ppdo = $this->db->table('offices')->where('acronym', 'PPDO')->get()->getRowArray();
        if (! $ppdo) {
            return;
        }

        $this->db->table('maps')
            ->where('office_id', null)
            ->orWhere('office_id', 0)
            ->update(['office_id' => (int) $ppdo['id']]);
    }

    public function down()
    {
        // Responsible offices are intentionally left in place.
    }
}
