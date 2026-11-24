<?php

namespace App\Controllers;

/**
 * Charts and completeness tables for the data-table register and the map
 * register. Read-only; the underlying screens remain the place to edit.
 */
class DataDashboardController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        $formsTable = $db->prefixTable('data_forms');
        $submissionsTable = $db->prefixTable('form_submissions');
        $rowsTable = $db->prefixTable('form_rows');
        $sectorsTable = $db->prefixTable('sectors');

        $forms = $db->query(
            "SELECT f.id, f.code, f.title, f.status,
                    COALESCE(s.name, 'Unassigned') AS sector_name,
                    (SELECT COUNT(*) FROM {$submissionsTable} fs WHERE fs.form_id = f.id) AS submissions,
                    (SELECT COUNT(*) FROM {$rowsTable} fr
                      JOIN {$submissionsTable} fs2 ON fs2.id = fr.submission_id
                      WHERE fs2.form_id = f.id) AS rows_count,
                    (SELECT fs3.workflow_status FROM {$submissionsTable} fs3
                      WHERE fs3.form_id = f.id ORDER BY fs3.id DESC LIMIT 1) AS last_status
             FROM {$formsTable} f
             LEFT JOIN {$sectorsTable} s ON s.id = f.sector_id
             ORDER BY f.code"
        )->getResultArray();

        $maps = $db->table('maps m')
            ->select('m.id, m.code, m.title, m.map_type, m.image_path, m.is_active, COALESCE(s.name, \'Unassigned\') AS sector_name')
            ->join('sectors s', 's.id = m.sector_id', 'left')
            ->orderBy('m.code', 'ASC')
            ->get()->getResultArray();

        $statusRows = $db->table('form_submissions')
            ->select('workflow_status, COUNT(*) AS total')
            ->groupBy('workflow_status')
            ->get()->getResultArray();
        $statusCounts = [];
        foreach ($statusRows as $row) {
            $statusCounts[$row['workflow_status']] = (int) $row['total'];
        }
        $statusOrder = ['draft', 'submitted', 'validated', 'returned_for_correction', 'published'];
        $statusChart = [];
        foreach ($statusOrder as $status) {
            $statusChart[$status] = $statusCounts[$status] ?? 0;
        }

        $tableSectorRows = $db->table('data_forms f')
            ->select('COALESCE(s.name, \'Unassigned\') AS label, COUNT(*) AS total')
            ->join('sectors s', 's.id = f.sector_id', 'left')
            ->groupBy('label')
            ->orderBy('label')
            ->get()->getResultArray();
        $mapSectorRows = $db->table('maps m')
            ->select('COALESCE(s.name, \'Unassigned\') AS label, COUNT(*) AS total')
            ->join('sectors s', 's.id = m.sector_id', 'left')
            ->groupBy('label')
            ->orderBy('label')
            ->get()->getResultArray();

        $rowsCollected = 0;
        foreach ($forms as $form) {
            $rowsCollected += (int) $form['rows_count'];
        }

        return view('admin/data_dashboard', [
            'title' => 'Data dashboard',
            'user' => $this->currentUser(),
            'forms' => $forms,
            'maps' => $maps,
            'statusCounts' => $statusCounts,
            'statusChart' => $statusChart,
            'tableSectors' => $tableSectorRows,
            'mapSectors' => $mapSectorRows,
            'counts' => [
                'tables' => count($forms),
                'submissions' => array_sum($statusCounts),
                'rows' => $rowsCollected,
                'published' => $statusCounts['published'] ?? 0,
                'maps' => count($maps),
                'maps_with_image' => count(array_filter($maps, static fn ($map) => ! empty($map['image_path']))),
            ],
        ]);
    }
}
