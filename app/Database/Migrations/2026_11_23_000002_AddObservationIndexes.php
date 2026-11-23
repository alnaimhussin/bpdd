<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds the indexes used by the scoped observation list, export, and user queries.
 */
class AddObservationIndexes extends Migration
{
    private const INDEXES = [
        'indicator_observations' => [
            'indicator_observations_office_id' => 'office_id',
            'indicator_observations_period_id' => 'period_id',
            'indicator_observations_workflow_status' => 'workflow_status',
            'indicator_observations_classification' => 'classification',
        ],
        'users' => [
            'users_role' => 'role',
            'users_is_active' => 'is_active',
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach ($indexes as $name => $column) {
                $this->addIndex($table, $column, $name);
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach (array_keys($indexes) as $name) {
                $this->forge->dropKey($table, $name);
            }
        }
    }

    private function addIndex(string $table, string $column, string $name): void
    {
        $prefix = $this->db->DBPrefix;
        $exists = $this->db->query(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            [$prefix . $table, $prefix . $name],
        )->getRow();

        if ($exists === null) {
            $this->db->query("CREATE INDEX {$prefix}{$name} ON {$prefix}{$table} ({$column})");
        }
    }
}
