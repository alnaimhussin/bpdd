<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Phase 4 of data tables: the review trail. Every submission for review keeps
 * a JSON snapshot, and the reviewer's note is kept on the submission.
 */
class AddFormRevisions extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'submission_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'revision_no' => ['type' => 'INT', 'unsigned' => true],
            'snapshot_json' => ['type' => 'LONGTEXT'],
            'changed_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'change_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['submission_id', 'revision_no'], false, true);
        $this->forge->addForeignKey('submission_id', 'form_submissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('changed_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('form_revisions', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        if (! $this->db->fieldExists('review_note', 'form_submissions')) {
            $prefix = $this->db->DBPrefix;
            $this->db->query("ALTER TABLE {$prefix}form_submissions ADD COLUMN review_note TEXT NULL AFTER notes");
        }
    }

    public function down(): void
    {
        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}form_submissions DROP COLUMN review_note");
        $this->forge->dropTable('form_revisions', true);
    }
}
