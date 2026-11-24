<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Encrypted payload for restricted observation values. The plaintext columns
 * stay, but are cleared for sealed rows; the vault owns the values.
 */
class AddEncryptedPayloadToObservations extends Migration
{
    public function up(): void
    {
        if ($this->db->fieldExists('encrypted_payload', 'indicator_observations')) {
            return;
        }

        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}indicator_observations ADD COLUMN is_encrypted TINYINT(1) NOT NULL DEFAULT 0 AFTER quality_note");
        $this->db->query("ALTER TABLE {$prefix}indicator_observations ADD COLUMN encrypted_payload MEDIUMTEXT NULL AFTER is_encrypted");
    }

    public function down(): void
    {
        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}indicator_observations DROP COLUMN encrypted_payload");
        $this->db->query("ALTER TABLE {$prefix}indicator_observations DROP COLUMN is_encrypted");
    }
}
