<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Optional GeoJSON geometry for a geographic unit, used by the geography map.
 */
class AddGeometryToGeographicUnits extends Migration
{
    public function up(): void
    {
        if ($this->db->fieldExists('geometry_json', 'geographic_units')) {
            return;
        }

        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}geographic_units ADD COLUMN geometry_json LONGTEXT NULL AFTER level");
    }

    public function down(): void
    {
        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}geographic_units DROP COLUMN geometry_json");
    }
}
