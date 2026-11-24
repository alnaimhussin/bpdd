<?php

namespace App\Controllers;

/**
 * Read-only audit trail for the administrator and data protection officer.
 */
class AuditController extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $filters = [
            'q' => trim((string) ($this->request->getGet('q') ?? '')),
            'action' => trim((string) ($this->request->getGet('action') ?? '')),
            'entity_type' => trim((string) ($this->request->getGet('entity_type') ?? '')),
            'user_id' => (int) ($this->request->getGet('user_id') ?? 0),
            'from' => trim((string) ($this->request->getGet('from') ?? '')),
            'to' => trim((string) ($this->request->getGet('to') ?? '')),
        ];

        $builder = $db->table('audit_logs a')->join('users u', 'u.id = a.user_id', 'left');
        if ($filters['q'] !== '') {
            $builder->groupStart()
                ->like('a.action', $filters['q'])
                ->orLike('a.entity_type', $filters['q'])
                ->orLike('a.details_json', $filters['q'])
                ->groupEnd();
        }
        if ($filters['action'] !== '') {
            $builder->where('a.action', $filters['action']);
        }
        if ($filters['entity_type'] !== '') {
            $builder->where('a.entity_type', $filters['entity_type']);
        }
        if ($filters['user_id'] > 0) {
            $builder->where('a.user_id', $filters['user_id']);
        }
        if ($filters['from'] !== '') {
            $builder->where('a.created_at >=', $filters['from'] . ' 00:00:00');
        }
        if ($filters['to'] !== '') {
            $builder->where('a.created_at <=', $filters['to'] . ' 23:59:59');
        }

        $builder->select('a.id, a.user_id, a.action, a.entity_type, a.entity_id, a.details_json, a.ip_address, a.created_at, u.full_name AS actor_name', false);

        $total = (int) ($db->query('SELECT COUNT(*) AS c FROM (' . $builder->getCompiledSelect(false) . ') AS counted')->getRowArray()['c'] ?? 0);
        $perPage = 50;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $builder->orderBy('a.id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['details'] = json_decode((string) ($row['details_json'] ?? ''), true);
        }
        unset($row);

        $query = array_filter([
            'q' => $filters['q'], 'action' => $filters['action'], 'entity_type' => $filters['entity_type'],
            'user_id' => $filters['user_id'] > 0 ? $filters['user_id'] : '', 'from' => $filters['from'], 'to' => $filters['to'],
        ], static fn ($value) => $value !== '' && $value !== 0);

        $actions = array_column($db->table('audit_logs')->select('action')->distinct()->orderBy('action')->get()->getResultArray(), 'action');
        $entities = array_column($db->table('audit_logs')->select('entity_type')->distinct()->orderBy('entity_type')->get()->getResultArray(), 'entity_type');

        return view('admin/audit/index', [
            'title' => 'Audit log',
            'user' => $this->currentUser(),
            'rows' => $rows,
            'filters' => $filters,
            'actions' => $actions,
            'entities' => $entities,
            'actors' => $db->table('users')->select('id, full_name')->orderBy('full_name')->get()->getResultArray(),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('admin/audit') . '?' . ($query !== [] ? http_build_query($query) . '&' : '') . 'page=',
        ]);
    }
}
