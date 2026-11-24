<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The data-table module: a form (table) that an administrator defines, the
 * questions (columns) that give it its shape, and the submissions and rows
 * that offices fill in — modelled on PDPFP's table register, adapted to
 * BPDD's sectors, offices, periods, classification and workflow.
 */
class CreateDataForms extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title' => ['type' => 'VARCHAR', 'constraint' => 255],
            'description' => ['type' => 'TEXT', 'null' => true],
            'sector_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'sub_sector_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'owner_office_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'classification' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'internal'],
            'is_required' => ['type' => 'BOOLEAN', 'default' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'active'],
            'current_version' => ['type' => 'INT', 'unsigned' => true, 'default' => 1],
            'sort_order' => ['type' => 'SMALLINT', 'default' => 0],
            'created_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('code', false, true);
        $this->forge->addKey('sector_id');
        $this->forge->addKey('owner_office_id');
        $this->forge->addForeignKey('sector_id', 'sectors', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('sub_sector_id', 'sub_sectors', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('owner_office_id', 'offices', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('data_forms', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'form_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'version_no' => ['type' => 'INT', 'unsigned' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['form_id', 'version_no'], false, true);
        $this->forge->addForeignKey('form_id', 'data_forms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('form_versions', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'form_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'version_no' => ['type' => 'INT', 'unsigned' => true],
            'heading' => ['type' => 'VARCHAR', 'constraint' => 180],
            'column_key' => ['type' => 'VARCHAR', 'constraint' => 60],
            'data_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'TEXT'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'options_json' => ['type' => 'TEXT', 'null' => true],
            'min_value' => ['type' => 'DECIMAL', 'constraint' => '22,6', 'null' => true],
            'max_value' => ['type' => 'DECIMAL', 'constraint' => '22,6', 'null' => true],
            'help_text' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_required' => ['type' => 'BOOLEAN', 'default' => false],
            'is_total' => ['type' => 'BOOLEAN', 'default' => false],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'linked_indicator_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['form_id', 'version_no', 'column_key'], false, true);
        $this->forge->addKey(['form_id', 'version_no']);
        $this->forge->addForeignKey('form_id', 'data_forms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('linked_indicator_id', 'indicators', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('form_columns', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'form_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'version_no' => ['type' => 'INT', 'unsigned' => true],
            'period_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'office_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'geography_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'classification' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'internal'],
            'workflow_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'draft'],
            'source_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'source_url' => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'submitted_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'submitted_at' => ['type' => 'DATETIME', 'null' => true],
            'validated_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'validated_at' => ['type' => 'DATETIME', 'null' => true],
            'published_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'published_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['form_id', 'period_id', 'office_id'], false, true);
        $this->forge->addKey('workflow_status');
        $this->forge->addForeignKey('form_id', 'data_forms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('period_id', 'reporting_periods', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('office_id', 'offices', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('geography_id', 'geographic_units', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('submitted_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('validated_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('published_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('form_submissions', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'submission_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'row_no' => ['type' => 'INT', 'unsigned' => true],
            'row_label' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'geography_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'ref_year' => ['type' => 'SMALLINT', 'null' => true],
            'data_json' => ['type' => 'LONGTEXT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('submission_id');
        $this->forge->addForeignKey('submission_id', 'form_submissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('geography_id', 'geographic_units', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('form_rows', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'submission_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'form_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'file_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'mapping_json' => ['type' => 'TEXT', 'null' => true],
            'rows_offered' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'rows_written' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'rows_replaced' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'problems_json' => ['type' => 'TEXT', 'null' => true],
            'uploaded_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('submission_id');
        $this->forge->addForeignKey('submission_id', 'form_submissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('form_id', 'data_forms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('form_uploads', true, ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        foreach (['form_uploads', 'form_rows', 'form_submissions', 'form_columns', 'form_versions', 'data_forms'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
