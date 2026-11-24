<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Export approvals: confidential and restricted downloads need an approved
 * request before the file is served.
 */
class CreateExportApprovals extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'requester_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'dataset' => ['type' => 'VARCHAR', 'constraint' => 64],
            'resource_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'justification' => ['type' => 'TEXT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'pending'],
            'decided_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'decided_at' => ['type' => 'DATETIME', 'null' => true],
            'note' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['requester_id', 'dataset', 'status']);
        $this->forge->addForeignKey('requester_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('decided_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('export_approvals', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('export_approvals', true);
    }
}
