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
        $tagId = (int) ($this->request->getGet('tag_id') ?? 0);
        $tags = $db->table('cross_cutting_tags')->select('id, name')->orderBy('name')->get()->getResultArray();
        $formsTable = $db->prefixTable('data_forms');
        $submissionsTable = $db->prefixTable('form_submissions');
        $rowsTable = $db->prefixTable('form_rows');
        $sectorsTable = $db->prefixTable('sectors');
        $mapsTable = $db->prefixTable('maps');
        $columnsTable = $db->prefixTable('form_columns');
        $indicatorTags = $db->prefixTable('indicator_tags');

        $formTagSql = $tagId > 0
            ? " AND EXISTS (SELECT 1 FROM {$columnsTable} fc JOIN {$indicatorTags} it ON it.indicator_id = fc.linked_indicator_id WHERE fc.form_id = f.id AND it.tag_id = ?)"
            : '';
        $forms = $db->query(
            "SELECT f.id, COALESCE(s.name, 'Unassigned') AS sector_name,
                    (SELECT COUNT(*) FROM {$submissionsTable} fs WHERE fs.form_id = f.id) AS submissions,
                    (SELECT COUNT(*) FROM {$rowsTable} fr
                      JOIN {$submissionsTable} fs2 ON fs2.id = fr.submission_id
                      WHERE fs2.form_id = f.id) AS rows_count,
                    (SELECT fs3.workflow_status FROM {$submissionsTable} fs3
                      WHERE fs3.form_id = f.id ORDER BY fs3.id DESC LIMIT 1) AS last_status
             FROM {$formsTable} f
             LEFT JOIN {$sectorsTable} s ON s.id = f.sector_id
             WHERE 1 = 1 {$formTagSql}",
            $tagId > 0 ? [$tagId] : []
        )->getResultArray();

        $maps = $db->query(
            "SELECT m.id, m.image_path, COALESCE(m.map_type, 'unspecified') AS map_type,
                    COALESCE(s.name, 'Unassigned') AS sector_name
             FROM {$mapsTable} m
             LEFT JOIN {$sectorsTable} s ON s.id = m.sector_id"
        )->getResultArray();
        $indicatorsTable = $db->prefixTable('indicators');
        $observationsTable = $db->prefixTable('indicator_observations');
        if ($tagId > 0) {
            $indicatorSectors = $db->query(
                "SELECT s.name AS sector,
                        COUNT(DISTINCT i.id) AS indicators,
                        COUNT(DISTINCT CASE WHEN i.is_active = 1 THEN i.id END) AS active_indicators,
                        COUNT(DISTINCT o.id) AS observations,
                        COUNT(DISTINCT CASE WHEN o.workflow_status = 'published' THEN o.id END) AS published_observations
                 FROM {$sectorsTable} s
                 JOIN {$indicatorsTable} i ON i.sector_id = s.id
                 JOIN {$indicatorTags} it ON it.indicator_id = i.id AND it.tag_id = ?
                 LEFT JOIN {$observationsTable} o ON o.indicator_id = i.id
                 GROUP BY s.id, s.name, s.sort_order
                 ORDER BY s.sort_order",
                [$tagId]
            )->getResultArray();
        } else {
            $indicatorSectors = $db->query(
                "SELECT s.name AS sector,
                        COUNT(i.id) AS indicators,
                        COALESCE(SUM(i.is_active), 0) AS active_indicators,
                        (SELECT COUNT(*) FROM {$observationsTable} o
                           JOIN {$indicatorsTable} i2 ON i2.id = o.indicator_id
                           WHERE i2.sector_id = s.id) AS observations,
                        (SELECT COUNT(*) FROM {$observationsTable} o2
                           JOIN {$indicatorsTable} i3 ON i3.id = o2.indicator_id
                           WHERE i3.sector_id = s.id AND o2.workflow_status = 'published') AS published_observations
                 FROM {$sectorsTable} s
                 LEFT JOIN {$indicatorsTable} i ON i.sector_id = s.id
                 GROUP BY s.id, s.name, s.sort_order
                 ORDER BY s.sort_order"
            )->getResultArray();
        }

        $indicatorTotals = ['indicators' => 0, 'active' => 0, 'observations' => 0, 'published' => 0];
        foreach ($indicatorSectors as $row) {
            $indicatorTotals['indicators'] += (int) $row['indicators'];
            $indicatorTotals['active'] += (int) $row['active_indicators'];
            $indicatorTotals['observations'] += (int) $row['observations'];
            $indicatorTotals['published'] += (int) $row['published_observations'];
        }

        $statusCounts = [];
        $statusSql = "SELECT fs.workflow_status, COUNT(*) AS total
                      FROM {$submissionsTable} fs
                      WHERE 1 = 1";
        $statusParams = [];
        if ($tagId > 0) {
            $statusSql .= " AND EXISTS (SELECT 1 FROM {$columnsTable} fc JOIN {$indicatorTags} it ON it.indicator_id = fc.linked_indicator_id WHERE fc.form_id = fs.form_id AND it.tag_id = ?)";
            $statusParams[] = $tagId;
        }
        $statusSql .= ' GROUP BY fs.workflow_status';
        foreach ($db->query($statusSql, $statusParams)->getResultArray() as $row) {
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
                'indicators' => $indicatorTotals['indicators'],
                'active_indicators' => $indicatorTotals['active'],
                'observations' => $indicatorTotals['observations'],
                'published_observations' => $indicatorTotals['published'],
            ],
            'indicatorSectors' => $indicatorSectors,
            'tableSectors' => array_values($tableSectors),
            'mapSectors' => array_values($mapSectors),
            'mapTypes' => $mapTypes,
            'statusRows' => $statusRows,
            'tagRows' => \App\Libraries\TagSummary::rows($db),
            'tags' => $tags,
            'tagId' => $tagId,
            'selectedTag' => $tagId > 0 ? ($db->table('cross_cutting_tags')->select('name')->where('id', $tagId)->get()->getRowArray()['name'] ?? null) : null,
        ];
    }
}
