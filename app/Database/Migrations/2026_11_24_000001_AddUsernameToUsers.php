<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds the username used by the PENMS-style sign-in field. The column stays
 * nullable so existing accounts keep signing in with their e-mail address.
 */
class AddUsernameToUsers extends Migration
{
    public function up(): void
    {
        $prefix = $this->db->DBPrefix;

        if (! $this->db->fieldExists('username', 'users')) {
            $this->db->query("ALTER TABLE {$prefix}users ADD COLUMN username VARCHAR(60) NULL AFTER email");
            $this->db->query("ALTER TABLE {$prefix}users ADD UNIQUE INDEX {$prefix}users_username (username)");
        }
    }

    public function down(): void
    {
        $prefix = $this->db->DBPrefix;

        $this->db->query("ALTER TABLE {$prefix}users DROP INDEX {$prefix}users_username");
        $this->db->query("ALTER TABLE {$prefix}users DROP COLUMN username");
    }
}
