<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * E-mail becomes optional on user accounts; a username can carry sign-in.
 */
class MakeUserEmailOptional extends Migration
{
    public function up(): void
    {
        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}users MODIFY email VARCHAR(190) NULL");
    }

    public function down(): void
    {
        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}users MODIFY email VARCHAR(190) NOT NULL");
    }
}
