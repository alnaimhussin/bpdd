<?php

namespace App\Controllers;

use CodeIgniter\Controller;

abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url'];

    protected function currentUser(): array
    {
        return session()->get('bpdd_user') ?? [];
    }

    protected function audit(string $action, string $type, ?int $id = null, array $details = []): void
    {
        db_connect()->table('audit_logs')->insert([
            'user_id' => $this->currentUser()['id'] ?? null,
            'action' => $action,
            'entity_type' => $type,
            'entity_id' => $id,
            'details_json' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => $this->request->getIPAddress(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
