<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Let source documents attach to a data-table submission as well as to an
 * observation.
 */
class AddSubmissionToSourceDocuments extends Migration
{
    public function up(): void
    {
        if ($this->db->fieldExists('form_submission_id', 'source_documents')) {
            return;
        }

        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}source_documents ADD COLUMN form_submission_id BIGINT UNSIGNED NULL AFTER project_id");
        $this->db->query("ALTER TABLE {$prefix}source_documents ADD KEY {$prefix}source_documents_form_submission_id_foreign (form_submission_id)");
        $this->db->query("ALTER TABLE {$prefix}source_documents ADD CONSTRAINT {$prefix}source_documents_form_submission_id_foreign FOREIGN KEY (form_submission_id) REFERENCES {$prefix}form_submissions(id) ON DELETE SET NULL ON UPDATE CASCADE");
    }

    public function down(): void
    {
        $prefix = $this->db->DBPrefix;
        $this->db->query("ALTER TABLE {$prefix}source_documents DROP FOREIGN KEY {$prefix}source_documents_form_submission_id_foreign");
        $this->db->query("ALTER TABLE {$prefix}source_documents DROP KEY {$prefix}source_documents_form_submission_id_foreign");
        $this->db->query("ALTER TABLE {$prefix}source_documents DROP COLUMN form_submission_id");
    }
}
