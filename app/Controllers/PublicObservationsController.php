<?php

namespace App\Controllers;

use App\Libraries\ObservationAccess;

/**
 * Anonymous access to observations PPDO published as public.
 */
class PublicObservationsController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $search = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('indicator_observations o')
            ->select('o.*, i.code AS indicator_code, i.name AS indicator_name, i.unit, p.label AS period_label, g.name AS geography, s.name AS sector_name', false)
            ->join('indicators i', 'i.id = o.indicator_id')
            ->join('sectors s', 's.id = i.sector_id')
            ->join('reporting_periods p', 'p.id = o.period_id')
            ->join('geographic_units g', 'g.id = o.geographic_unit_id')
            ->where('o.workflow_status', 'published')
            ->where('o.classification', 'public');
        if ($search !== '') {
            $builder->groupStart()->like('i.name', $search)->orLike('i.code', $search)->groupEnd();
        }

        $total = (int) ($db->query('SELECT COUNT(*) AS c FROM (' . $builder->getCompiledSelect(false) . ') AS counted')->getRowArray()['c'] ?? 0);
        $perPage = 20;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);
        $rows = $builder->orderBy('o.updated_at', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return view('public_observations/index', [
            'rows' => $rows,
            'search' => $search,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('published-observations') . '?' . ($search !== '' ? 'q=' . rawurlencode($search) . '&' : '') . 'page=',
        ]);
    }

    public function show(int $id)
    {
        $db = db_connect();
        $row = $db->table('indicator_observations o')
            ->select('o.*, i.code AS indicator_code, i.name AS indicator_name, i.unit, i.definition, i.computation_method, p.label AS period_label, g.name AS geography, s.name AS sector_name, office.name AS office_name')
            ->join('indicators i', 'i.id = o.indicator_id')
            ->join('sectors s', 's.id = i.sector_id')
            ->join('reporting_periods p', 'p.id = o.period_id')
            ->join('geographic_units g', 'g.id = o.geographic_unit_id')
            ->join('offices office', 'office.id = o.office_id')
            ->where('o.id', $id)
            ->where('o.workflow_status', 'published')
            ->where('o.classification', 'public')
            ->get()->getRowArray();

        if (! $row) {
            return service('response')->setStatusCode(404)->setBody('Observation not found.');
        }

        return view('public_observations/show', ['row' => $row]);
    }
}
