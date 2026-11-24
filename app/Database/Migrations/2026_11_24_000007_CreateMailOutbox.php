<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Outbox for in-app notifications that may be emailed. Rows stay queued when
 * SMTP is not configured, so nothing is silently lost.
 */
class CreateMailOutbox extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'to_email' => ['type' => 'VARCHAR', 'constraint' => 190],
            'subject' => ['type' => 'VARCHAR', 'constraint' => 255],
            'body' => ['type' => 'TEXT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'queued'],
            'error' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'attempts' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'sent_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('status');
        $this->forge->createTable('mail_outbox', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('mail_outbox', true);
    }
}
