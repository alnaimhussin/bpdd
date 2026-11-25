<?php

namespace App\Controllers;

use App\Libraries\Reminders;

class DashboardController extends BaseController
{
    public function index()
    {
        if (! session()->get('bpdd_user')) {
            return redirect()->to(site_url('login'));
        }
        $db = db_connect();
        $role = $this->currentUser()['role'] ?? '';
        if (in_array($role, ['system_administrator', 'data_protection_officer'], true)) {
            $restrictedCount = $db->table('indicator_observations')->where('classification', 'restricted')->countAllResults();
            if ($restrictedCount > 0) {
                $this->audit('dashboard_restricted_summary', 'indicator_observation', null, ['record_count' => $restrictedCount]);
            }
        }
        $counts = [
            'sectors' => $db->table('sectors')->where('is_active', 1)->countAllResults(),
            'indicators' => $db->table('indicators')->where('is_active', 1)->countAllResults(),
            'observations' => $this->visibleObservationQuery($db, $role)->countAllResults(),
            'awaiting_review' => in_array($role, ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)
                ? $db->table('indicator_observations')->whereIn('classification', ['public', 'internal', 'confidential'])->whereIn('workflow_status', ['submitted', 'returned_for_correction'])->countAllResults()
                : 0,
            'awaiting_tables' => in_array($role, ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)
                ? $db->table('form_submissions')->whereIn('workflow_status', ['submitted', 'validated'])->countAllResults()
                : 0,
        ];
        $observationJoin = 'o.indicator_id = i.id';
        if ($role === 'public_viewer') {
            $observationJoin .= " AND o.classification = 'public' AND o.workflow_status = 'published'";
        } elseif ($role === 'executive_read_only') {
            $observationJoin .= " AND o.classification IN ('public','internal') AND o.workflow_status = 'published'";
        } elseif (! in_array($role, ['system_administrator', 'data_protection_officer'], true)) {
            $observationJoin .= " AND o.classification IN ('public','internal','confidential')";
        }
        if (in_array($role, ['office_data_steward', 'office_submitter'], true)) {
            $observationJoin .= ' AND o.office_id = ' . (int) ($this->currentUser()['office_id'] ?? 0);
        }
        $indicatorCount = $role === 'public_viewer' ? 'COUNT(DISTINCT CASE WHEN o.id IS NOT NULL THEN i.id END)' : 'COUNT(DISTINCT i.id)';
        $sectors = $db->table('sectors s')->select("s.id, s.code, s.name, $indicatorCount AS indicator_count, COUNT(DISTINCT o.id) AS observation_count", false)
            ->join('indicators i', 'i.sector_id = s.id', 'left')->join('indicator_observations o', $observationJoin, 'left')
            ->where('s.is_active', 1)->groupBy('s.id')->orderBy('s.sort_order')->get()->getResultArray();
        $indicatorRows = $db->table('indicators i')
            ->select('i.id, i.code, i.name, i.definition, i.unit, i.default_classification, i.is_active, s.name AS sector_name, s.code AS sector_code, COUNT(DISTINCT o.id) AS observation_count', false)
            ->join('sectors s', 's.id = i.sector_id')
            ->join('indicator_observations o', $observationJoin, 'left')
            ->where('i.is_active', 1)
            ->groupBy('i.id')
            ->orderBy('s.sort_order')
            ->orderBy('i.code')
            ->get()->getResultArray();
        if (in_array($role, ['public_viewer', 'executive_read_only'], true)) {
            $indicatorRows = array_values(array_filter($indicatorRows, static fn ($row) => (int) $row['observation_count'] > 0));
        }

        $latestQuery = $db->table('indicator_observations o')
            ->select('o.id, o.indicator_id, o.numeric_value, o.value_state, o.workflow_status, p.label AS period_label, g.name AS geo_name')
            ->join('reporting_periods p', 'p.id = o.period_id', 'left')
            ->join('geographic_units g', 'g.id = o.geographic_unit_id', 'left')
            ->orderBy('p.starts_on', 'DESC')
            ->orderBy('o.id', 'DESC');
        if ($role === 'public_viewer') {
            $latestQuery->where('o.classification', 'public')->where('o.workflow_status', 'published');
        } elseif ($role === 'executive_read_only') {
            $latestQuery->whereIn('o.classification', ['public', 'internal'])->where('o.workflow_status', 'published');
        } elseif (in_array($role, ['ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)) {
            $latestQuery->whereIn('o.classification', ['public', 'internal', 'confidential']);
        } elseif (! in_array($role, ['system_administrator', 'data_protection_officer'], true)) {
            $latestQuery->where('o.office_id', (int) ($this->currentUser()['office_id'] ?? 0))
                ->whereIn('o.classification', ['public', 'internal', 'confidential']);
        }
        $latestByIndicator = [];
        foreach ($latestQuery->get()->getResultArray() as $observation) {
            $indicatorId = (int) $observation['indicator_id'];
            if (! isset($latestByIndicator[$indicatorId])) {
                $latestByIndicator[$indicatorId] = $observation;
            }
        }
        foreach ($indicatorRows as &$indicatorRow) {
            $indicatorRow['latest'] = $latestByIndicator[(int) $indicatorRow['id']] ?? null;
        }
        unset($indicatorRow);

        return view('dashboard', [
            'title' => 'Planning overview',
            'user' => $this->currentUser(),
            'counts' => $counts,
            'sectors' => $sectors,
            'indicators' => $indicatorRows,
            'reminders' => (new Reminders())->forUser($this->currentUser()),
        ]);
    }

    private function visibleObservationQuery($db, string $role)
    {
        $query = $db->table('indicator_observations');
        if (in_array($role, ['system_administrator', 'data_protection_officer'], true)) {
            return $query;
        }
        if (in_array($role, ['ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver'], true)) {
            return $query->whereIn('classification', ['public', 'internal', 'confidential']);
        }
        if ($role === 'executive_read_only') {
            return $query->whereIn('classification', ['public', 'internal'])->where('workflow_status', 'published');
        }
        if ($role === 'public_viewer') {
            return $query->where('classification', 'public')->where('workflow_status', 'published');
        }
        return $query->where('office_id', $this->currentUser()['office_id'] ?? 0)->whereIn('classification', ['public', 'internal', 'confidential']);
    }
}
