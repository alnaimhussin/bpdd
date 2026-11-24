<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * SMTP settings entered by an administrator. The password is encrypted with
 * the application encryption key.
 */
class CreateMailSettings extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'TINYINT', 'unsigned' => true, 'auto_increment' => true],
            'enabled' => ['type' => 'BOOLEAN', 'default' => false],
            'host' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'port' => ['type' => 'INT', 'unsigned' => true, 'default' => 587],
            'username' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'password_enc' => ['type' => 'TEXT', 'null' => true],
            'crypto' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'tls'],
            'from_email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'from_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('mail_settings', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('mail_settings', true);
    }
}
