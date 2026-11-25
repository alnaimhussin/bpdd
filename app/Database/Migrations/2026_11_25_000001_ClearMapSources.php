<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The map register no longer records a source document or page. Clear the
 * legacy values while leaving the columns in place for older deployments.
 */
class ClearMapSources extends Migration
{
    public function up()
    {
        $this->db->table('maps')->update([
            'source_document' => null,
            'source_page' => null,
        ]);
    }

    public function down()
    {
        // Source values are intentionally not restored.
    }
}
