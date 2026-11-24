<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMaps extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'description' => ['type' => 'TEXT', 'null' => true],
            'sector_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'map_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'source_document' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'source_page' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'image_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image_mime' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('code', false, true);
        $this->forge->addKey('sector_id');
        $this->forge->createTable('maps');
    }

    public function down()
    {
        $this->forge->dropTable('maps');
    }
}
