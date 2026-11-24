<?php

namespace App\Controllers;

use App\Libraries\PdfReport;

/**
 * One-page summary of the data bank: tables, submissions, rows, maps and
 * their distribution by sector and workflow state.
 */
class SummaryReportController extends BaseController
{
    public function index()
    {
        return view('admin/summary_report', $this->data());
    }

    public function pdf()
    {
        $html = view('reports/summary', $this->data());

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="bpdd-summary-' . date('Ymd-His') . '.pdf"')
            ->setBody(PdfReport::fromHtml($html, 'portrait'));
    }

    private function data(): array
    {
        $db = db_connect();
        $formsTable = $db->prefixTable('data_forms');
        $submissionsTable = $db->prefixTable('form_submissions');
        $rowsTable = $db->prefixTable('form_rows');
        $sectorsTable = $db->prefixTable('sectors');
        $mapsTable = $db->prefixTable('maps');

        $forms = $db->query(
            "SELECT f.id, COALESCE(s.name, 'Unassigned') AS sector_name,
                    (SELECT COUNT(*) FROM {$submissionsTable} fs WHERE fs.form_id = f.id) AS submissions,
                    (SELECT COUNT(*) FROM {$rowsTable} fr
                      JOIN {$submissionsTable} fs2 ON fs2.id = fr.submission_id
                      WHERE fs2.form_id = f.id) AS rows_count,
                    (SELECT fs3.workflow_status FROM {$submissionsTable} fs3
                      WHERE fs3.form_id = f.id ORDER BY fs3.id DESC LIMIT 1) AS last_status
             FROM {$formsTable} f
             LEFT JOIN {$sectorsTable} s ON s.id = f.sector_id"
        )->getResultArray();

        $maps = $db->query(
            "SELECT m.id, m.image_path, COALESCE(m.map_type, 'unspecified') AS map_type,
                    COALESCE(s.name, 'Unassigned') AS sector_name
             FROM {$mapsTable} m
             LEFT JOIN {$sectorsTable} s ON s.id = m.sector_id"
        )->getResultArray();

        $statusCounts = [];
        foreach ($db->table('form_submissions')->select('workflow_status, COUNT(*) AS total')->groupBy('workflow_status')->get()->getResultArray() as $row) {
            $statusCounts[$row['workflow_status']] = (int) $row['total'];
        }
        $statusOrder = ['draft', 'submitted', 'validated', 'returned_for_correction', 'published'];
        $statusRows = [];
        foreach ($statusOrder as $status) {
            $statusRows[$status] = $statusCounts[$status] ?? 0;
        }

        $tableSectors = [];
        foreach ($forms as $form) {
            $key = $form['sector_name'];
            $tableSectors[$key] ??= ['sector' => $key, 'tables' => 0, 'with_submissions' => 0, 'submissions' => 0, 'rows' => 0];
            $tableSectors[$key]['tables']++;
            $tableSectors[$key]['submissions'] += (int) $form['submissions'];
            $tableSectors[$key]['rows'] += (int) $form['rows_count'];
            if ((int) $form['submissions'] > 0) {
                $tableSectors[$key]['with_submissions']++;
            }
        }
        ksort($tableSectors);

        $mapSectors = [];
        $mapTypes = [];
        foreach ($maps as $map) {
            $key = $map['sector_name'];
            $mapSectors[$key] ??= ['sector' => $key, 'maps' => 0, 'images' => 0];
            $mapSectors[$key]['maps']++;
            if (! empty($map['image_path'])) {
                $mapSectors[$key]['images']++;
            }
            $type = ucwords(str_replace('_', ' ', $map['map_type']));
            $mapTypes[$type] = ($mapTypes[$type] ?? 0) + 1;
        }
        ksort($mapSectors);
        ksort($mapTypes);

        $submissions = array_sum($statusRows);
        $rowsTotal = 0;
        foreach ($forms as $form) {
            $rowsTotal += (int) $form['rows_count'];
        }

        return [
            'title' => 'Summary report',
            'user' => $this->currentUser(),
            'generatedAt' => date('Y-m-d H:i'),
            'counts' => [
                'tables' => count($forms),
                'submissions' => $submissions,
                'published' => $statusRows['published'],
                'rows' => $rowsTotal,
                'maps' => count($maps),
                'maps_with_image' => count(array_filter($maps, static fn ($map) => ! empty($map['image_path']))),
            ],
            'tableSectors' => array_values($tableSectors),
            'mapSectors' => array_values($mapSectors),
            'mapTypes' => $mapTypes,
            'statusRows' => $statusRows,
        ];
    }
}
