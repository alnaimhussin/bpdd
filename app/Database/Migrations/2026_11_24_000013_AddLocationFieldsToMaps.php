<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLocationFieldsToMaps extends Migration
{
    public function up()
    {
        $this->forge->addColumn('maps', [
            'sub_sector_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'sector_id'],
            'office_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'sub_sector_id'],
            'geographic_unit_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true, 'after' => 'office_id'],
        ]);
        $this->forge->addKey('sub_sector_id');
        $this->forge->addKey('office_id');
        $this->forge->addKey('geographic_unit_id');
    }

    public function down()
    {
        $this->forge->dropColumn('maps', ['sub_sector_id', 'office_id', 'geographic_unit_id']);
    }
}
