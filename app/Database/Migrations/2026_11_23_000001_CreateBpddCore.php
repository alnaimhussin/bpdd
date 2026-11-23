<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBpddCore extends Migration
{
    public function up(): void
    {
        $this->create('sectors', [
            'name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'code' => ['type' => 'VARCHAR', 'constraint' => 32],
            'description' => ['type' => 'TEXT', 'null' => true],
            'sort_order' => ['type' => 'SMALLINT', 'default' => 0],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
        ], [['code']], true);
        $this->create('sub_sectors', [
            'sector_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
        ], [['sector_id', 'code']], true, [['sector_id', 'sectors', 'id', 'CASCADE', 'RESTRICT']]);
        $this->create('offices', [
            'name' => ['type' => 'VARCHAR', 'constraint' => 190],
            'acronym' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'office_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'provincial'],
            'contact_email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
        ], [['name']], true);
        $this->create('users', [
            'office_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'email' => ['type' => 'VARCHAR', 'constraint' => 190],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'role' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'office_submitter'],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
            'must_change_password' => ['type' => 'BOOLEAN', 'default' => true],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
        ], [['email']], true, [['office_id', 'offices', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('geographic_units', [
            'parent_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'psgc_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'level' => ['type' => 'VARCHAR', 'constraint' => 32],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
        ], [['psgc_code']], true, [['parent_id', 'geographic_units', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('reporting_periods', [
            'label' => ['type' => 'VARCHAR', 'constraint' => 80],
            'period_type' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'annual'],
            'starts_on' => ['type' => 'DATE'],
            'ends_on' => ['type' => 'DATE'],
            'due_on' => ['type' => 'DATE', 'null' => true],
            'is_open' => ['type' => 'BOOLEAN', 'default' => true],
        ], [['label', 'period_type']], true);
        $this->create('indicators', [
            'sector_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'sub_sector_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 64],
            'name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'definition' => ['type' => 'TEXT'],
            'computation_method' => ['type' => 'TEXT', 'null' => true],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 80],
            'value_type' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'decimal'],
            'minimum_value' => ['type' => 'DECIMAL', 'constraint' => '22,6', 'null' => true],
            'maximum_value' => ['type' => 'DECIMAL', 'constraint' => '22,6', 'null' => true],
            'default_classification' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'internal'],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
        ], [['code']], true, [['sector_id', 'sectors', 'id', 'RESTRICT', 'CASCADE'], ['sub_sector_id', 'sub_sectors', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('indicator_office_assignments', [
            'indicator_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'office_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'is_primary' => ['type' => 'BOOLEAN', 'default' => false],
            'data_steward_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'alternate_steward_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'due_day' => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
        ], [['indicator_id', 'office_id']], true, [
            ['indicator_id', 'indicators', 'id', 'CASCADE', 'CASCADE'],
            ['office_id', 'offices', 'id', 'CASCADE', 'CASCADE'],
            ['data_steward_id', 'users', 'id', 'SET NULL', 'CASCADE'],
            ['alternate_steward_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);
        $this->create('indicator_observations', [
            'indicator_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'period_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'geographic_unit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'office_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'observed_on' => ['type' => 'DATE', 'null' => true],
            'received_at' => ['type' => 'DATETIME', 'null' => true],
            'numeric_value' => ['type' => 'DECIMAL', 'constraint' => '22,6', 'null' => true],
            'text_value' => ['type' => 'TEXT', 'null' => true],
            'value_state' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'reported'],
            'classification' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'internal'],
            'source_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'source_method' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'manual'],
            'source_url' => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
            'quality_note' => ['type' => 'TEXT', 'null' => true],
            'workflow_status' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'draft'],
            'submitted_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'validated_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'published_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'submitted_at' => ['type' => 'DATETIME', 'null' => true],
            'validated_at' => ['type' => 'DATETIME', 'null' => true],
            'published_at' => ['type' => 'DATETIME', 'null' => true],
        ], [['indicator_id', 'period_id', 'geographic_unit_id', 'office_id']], true, [
            ['indicator_id', 'indicators', 'id', 'RESTRICT', 'CASCADE'],
            ['period_id', 'reporting_periods', 'id', 'RESTRICT', 'CASCADE'],
            ['geographic_unit_id', 'geographic_units', 'id', 'RESTRICT', 'CASCADE'],
            ['office_id', 'offices', 'id', 'RESTRICT', 'CASCADE'],
            ['submitted_by', 'users', 'id', 'SET NULL', 'CASCADE'],
            ['validated_by', 'users', 'id', 'SET NULL', 'CASCADE'],
            ['published_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);
        $this->create('observation_revisions', [
            'observation_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'revision_no' => ['type' => 'INT', 'unsigned' => true],
            'snapshot_json' => ['type' => 'LONGTEXT'],
            'changed_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'change_reason' => ['type' => 'TEXT', 'null' => true],
        ], [['observation_id', 'revision_no']], true, [['observation_id', 'indicator_observations', 'id', 'CASCADE', 'CASCADE'], ['changed_by', 'users', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('workflow_events', [
            'observation_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'actor_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 32],
            'from_status' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'to_status' => ['type' => 'VARCHAR', 'constraint' => 32],
            'comment' => ['type' => 'TEXT', 'null' => true],
        ], [['observation_id', 'id']], true, [['observation_id', 'indicator_observations', 'id', 'CASCADE', 'CASCADE'], ['actor_id', 'users', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('audit_logs', [
            'user_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'details_json' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
        ], [], true, [['user_id', 'users', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('projects', [
            'title' => ['type' => 'VARCHAR', 'constraint' => 220],
            'office_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'sector_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'geographic_unit_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'funding_source' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'approved_amount' => ['type' => 'DECIMAL', 'constraint' => '18,2', 'null' => true],
            'starts_on' => ['type' => 'DATE', 'null' => true],
            'ends_on' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'proposed'],
            'physical_accomplishment' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'financial_accomplishment' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'issues' => ['type' => 'TEXT', 'null' => true],
            'classification' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'internal'],
        ], [], true, [['office_id', 'offices', 'id', 'RESTRICT', 'CASCADE'], ['sector_id', 'sectors', 'id', 'RESTRICT', 'CASCADE'], ['geographic_unit_id', 'geographic_units', 'id', 'SET NULL', 'CASCADE']]);

        $this->create('source_documents', [
            'observation_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'project_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'source_title' => ['type' => 'VARCHAR', 'constraint' => 255],
            'source_agency' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'source_url' => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
            'storage_path' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'original_filename' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'file_size' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'classification' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'internal'],
            'uploaded_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
        ], [], true, [['observation_id', 'indicator_observations', 'id', 'SET NULL', 'CASCADE'], ['project_id', 'projects', 'id', 'SET NULL', 'CASCADE'], ['uploaded_by', 'users', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('plan_frameworks', [
            'code' => ['type' => 'VARCHAR', 'constraint' => 64],
            'name' => ['type' => 'VARCHAR', 'constraint' => 220],
            'framework_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'starts_on' => ['type' => 'DATE', 'null' => true],
            'ends_on' => ['type' => 'DATE', 'null' => true],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
        ], [['code']], true);
        $this->create('plan_targets', [
            'framework_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'indicator_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'period_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'geographic_unit_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'target_value' => ['type' => 'DECIMAL', 'constraint' => '22,6', 'null' => true],
            'target_state' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'defined'],
            'outcome_text' => ['type' => 'TEXT', 'null' => true],
        ], [['framework_id', 'indicator_id', 'period_id', 'geographic_unit_id']], true, [['framework_id', 'plan_frameworks', 'id', 'CASCADE', 'CASCADE'], ['indicator_id', 'indicators', 'id', 'RESTRICT', 'CASCADE'], ['period_id', 'reporting_periods', 'id', 'RESTRICT', 'CASCADE'], ['geographic_unit_id', 'geographic_units', 'id', 'RESTRICT', 'CASCADE']]);
        $this->create('indicator_project_links', [
            'indicator_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'project_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'relationship_note' => ['type' => 'TEXT', 'null' => true],
        ], [['indicator_id', 'project_id']], true, [['indicator_id', 'indicators', 'id', 'CASCADE', 'CASCADE'], ['project_id', 'projects', 'id', 'CASCADE', 'CASCADE']]);
        $this->create('cross_cutting_tags', [
            'code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'name' => ['type' => 'VARCHAR', 'constraint' => 140],
            'description' => ['type' => 'TEXT', 'null' => true],
        ], [['code']], true);
        $this->create('indicator_tags', [
            'indicator_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'tag_id' => ['type' => 'BIGINT', 'unsigned' => true],
        ], [['indicator_id', 'tag_id']], true, [['indicator_id', 'indicators', 'id', 'CASCADE', 'CASCADE'], ['tag_id', 'cross_cutting_tags', 'id', 'CASCADE', 'CASCADE']]);
        $this->create('spatial_layers', [
            'name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'sector_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'geometry_type' => ['type' => 'VARCHAR', 'constraint' => 24],
            'source_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'source_date' => ['type' => 'DATE', 'null' => true],
            'scale_resolution' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'storage_path' => ['type' => 'VARCHAR', 'constraint' => 500],
            'classification' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'internal'],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
        ], [], true, [['sector_id', 'sectors', 'id', 'SET NULL', 'CASCADE']]);

        $this->db->table('sectors')->insertBatch([
            ['code' => 'SOC', 'name' => 'Social Development', 'sort_order' => 1],
            ['code' => 'ECO', 'name' => 'Economic Development', 'sort_order' => 2],
            ['code' => 'INF', 'name' => 'Infrastructure Development', 'sort_order' => 3],
            ['code' => 'INS', 'name' => 'Institutional Development', 'sort_order' => 4],
            ['code' => 'ENV', 'name' => 'Environment Development', 'sort_order' => 5],
            ['code' => 'PET', 'name' => 'Peace and Tourism Development', 'sort_order' => 6],
        ]);
        $this->db->table('offices')->insert([
            'name' => 'Provincial Planning and Development Office', 'acronym' => 'PPDO',
            'office_type' => 'provincial', 'is_active' => 1,
        ]);
        $this->db->table('geographic_units')->insert([
            'name' => 'Basilan', 'level' => 'province', 'is_active' => 1,
        ]);
        $this->db->table('cross_cutting_tags')->insertBatch([
            ['code' => 'GAD_GESI', 'name' => 'Gender Equality and Social Inclusion'],
            ['code' => 'VULNERABLE_GROUPS', 'name' => 'Vulnerable Groups'],
            ['code' => 'CC_ADAPTATION', 'name' => 'Climate Change Adaptation'],
            ['code' => 'DRRM', 'name' => 'Disaster Risk Reduction and Management'],
            ['code' => 'PEACE_SENSITIVITY', 'name' => 'Peace and Conflict Sensitivity'],
            ['code' => 'SDG', 'name' => 'Sustainable Development Goals'],
            ['code' => 'MUNICIPAL_EQUITY', 'name' => 'Municipal Equity'],
            ['code' => 'UNDERSERVED', 'name' => 'Geographically Isolated or Underserved Communities'],
        ]);
    }

    public function down(): void
    {
        foreach (['spatial_layers', 'indicator_tags', 'cross_cutting_tags', 'indicator_project_links', 'plan_targets', 'plan_frameworks', 'source_documents', 'projects', 'audit_logs', 'workflow_events', 'observation_revisions', 'indicator_observations', 'indicator_office_assignments', 'indicators', 'reporting_periods', 'geographic_units', 'users', 'offices', 'sub_sectors', 'sectors'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function create(string $table, array $fields, array $keys = [], bool $timestamps = false, array $foreignKeys = []): void
    {
        $fields = ['id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true]] + $fields;
        if ($timestamps) {
            $fields += [
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ];
        }
        $this->forge->addField($fields);
        $this->forge->addKey('id', true);
        foreach ($keys as $key) {
            $this->forge->addKey($key, false, true);
        }
        foreach ($foreignKeys as [$field, $refTable, $refField, $onDelete, $onUpdate]) {
            $this->forge->addForeignKey($field, $refTable, $refField, $onUpdate, $onDelete);
        }
        $this->forge->createTable($table, true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }
}
