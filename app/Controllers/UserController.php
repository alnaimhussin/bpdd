<?php

namespace App\Controllers;

/**
 * User administration: create accounts, assign role and office, reset a
 * temporary password and activate/deactivate. The role determines access;
 * office-bound roles additionally see only their office's records.
 */
class UserController extends BaseController
{
    private const ROLES = [
        'system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver',
        'office_data_steward', 'office_submitter', 'executive_read_only', 'public_viewer',
        'data_protection_officer',
    ];

    private const PROTECTED_ROLES = ['system_administrator', 'ppdo_administrator', 'data_protection_officer'];

    public function index()
    {
        $db = db_connect();
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $role = trim((string) ($this->request->getGet('role') ?? ''));
        $office = (int) ($this->request->getGet('office_id') ?? 0);

        $builder = $db->table('users u')
            ->select('u.*, o.name AS office_name', false)
            ->join('offices o', 'o.id = u.office_id', 'left');
        if ($search !== '') {
            $builder->groupStart()->like('u.full_name', $search)->orLike('u.email', $search)->groupEnd();
        }
        if (in_array($role, self::ROLES, true)) {
            $builder->where('u.role', $role);
        }
        if ($office > 0) {
            $builder->where('u.office_id', $office);
        }

        $total = (int) ($db->query('SELECT COUNT(*) AS c FROM (' . $builder->getCompiledSelect(false) . ') AS counted')->getRowArray()['c'] ?? 0);
        $perPage = 20;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);
        $users = $builder->orderBy('u.full_name')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        $query = array_filter(['q' => $search, 'role' => $role, 'office_id' => $office ?: '']);

        return view('admin/users/index', [
            'title' => 'User accounts',
            'user' => $this->currentUser(),
            'users' => $users,
            'roles' => self::ROLES,
            'offices' => $db->table('offices')->select('id, name')->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'search' => $search,
            'roleFilter' => $role,
            'officeFilter' => $office,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'pagerBase' => site_url('admin/users') . '?' . ($query !== [] ? http_build_query($query) . '&' : '') . 'page=',
        ]);
    }

    public function store()
    {
        $role = (string) $this->request->getPost('role');
        if (! $this->mayManageRole($role)) {
            return redirect()->back()->withInput()->with('error', 'Only the system administrator can create that role.');
        }

        $rules = [
            'full_name' => 'required|max_length[160]',
            'email' => 'permit_empty|valid_email|max_length[190]',
            'role' => 'required|in_list[' . implode(',', self::ROLES) . ']',
            'password' => 'required|min_length[8]',
            'office_id' => 'permit_empty|is_natural_no_zero',
            'username' => 'permit_empty|max_length[60]|alpha_dash',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db = db_connect();
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $username = trim((string) $this->request->getPost('username')) ?: null;

        if ($email === '' && $username === null) {
            return redirect()->back()->withInput()->with('error', 'Give an e-mail address or a username for the account.');
        }
        if ($email !== '' && $db->table('users')->where('email', $email)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'That email is already assigned to an account.');
        }

        $officeId = (int) ($this->request->getPost('office_id') ?? 0) ?: null;
        if ($officeId !== null && ! $db->table('offices')->where('id', $officeId)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose an active office.');
        }
        if (in_array($role, ['office_submitter', 'office_data_steward'], true) && $officeId === null) {
            return redirect()->back()->withInput()->with('error', 'Office submitter and steward accounts must be assigned to an office.');
        }

        if ($username !== null && $db->table('users')->where('username', $username)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'That username is already used.');
        }

        $db->table('users')->insert([
            'office_id' => $officeId,
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'email' => $email !== '' ? $email : null,
            'username' => $username,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role' => $role,
            'is_active' => 1,
            'must_change_password' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $db->insertID();

        $this->audit('create', 'user', $id, ['email' => $email, 'role' => $role, 'office_id' => $officeId]);

        return redirect()->to(site_url('admin/users'))->with('message', 'Account created. The user must set a new password at first sign-in.');
    }

    public function update(int $id)
    {
        $db = db_connect();
        $account = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $account) {
            return redirect()->to(site_url('admin/users'))->with('error', 'That account does not exist.');
        }

        $role = (string) $this->request->getPost('role');
        if (! in_array($role, self::ROLES, true)) {
            return redirect()->to(site_url('admin/users'))->with('error', 'Choose a valid role.');
        }
        if (! $this->mayManageRole($role) || ! $this->mayManageRole((string) $account['role'])) {
            return redirect()->to(site_url('admin/users'))->with('error', 'Only the system administrator can change that account.');
        }

        $officeId = (int) ($this->request->getPost('office_id') ?? 0) ?: null;
        if (in_array($role, ['office_submitter', 'office_data_steward'], true) && $officeId === null) {
            return redirect()->to(site_url('admin/users'))->with('error', 'Office submitter and steward accounts must be assigned to an office.');
        }
        if ((int) $account['id'] === (int) $this->currentUser()['id'] && $role !== 'system_administrator' && $account['role'] === 'system_administrator') {
            return redirect()->to(site_url('admin/users'))->with('error', 'You cannot remove your own administrator access.');
        }

        $db->table('users')->where('id', $id)->update(['role' => $role, 'office_id' => $officeId, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->audit('update', 'user', $id, ['role' => $role, 'office_id' => $officeId]);

        return redirect()->to(site_url('admin/users'))->with('message', 'Role and office updated.');
    }

    public function toggle(int $id)
    {
        $db = db_connect();
        $account = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $account) {
            return redirect()->to(site_url('admin/users'))->with('error', 'That account does not exist.');
        }
        if ((int) $account['id'] === (int) $this->currentUser()['id']) {
            return redirect()->to(site_url('admin/users'))->with('error', 'You cannot deactivate your own account.');
        }
        if (! $this->mayManageRole((string) $account['role'])) {
            return redirect()->to(site_url('admin/users'))->with('error', 'Only the system administrator can change that account.');
        }

        $db->table('users')->where('id', $id)->update(['is_active' => $account['is_active'] ? 0 : 1, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->audit($account['is_active'] ? 'deactivate' : 'activate', 'user', $id);

        return redirect()->to(site_url('admin/users'))->with('message', 'Account status changed.');
    }

    public function password(int $id)
    {
        $db = db_connect();
        $account = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $account || ! $this->mayManageRole((string) $account['role'])) {
            return redirect()->to(site_url('admin/users'))->with('error', 'That account cannot be managed by your role.');
        }
        if (! $this->validate(['password' => 'required|min_length[8]'])) {
            return redirect()->to(site_url('admin/users'))->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db->table('users')->where('id', $id)->update([
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'must_change_password' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('reset_password', 'user', $id);

        return redirect()->to(site_url('admin/users'))->with('message', 'Temporary password set; the user must change it at next sign-in.');
    }

    /** A PPDO administrator cannot touch administrator or DPO-level accounts. */
    private function mayManageRole(string $role): bool
    {
        if (($this->currentUser()['role'] ?? '') === 'system_administrator') {
            return true;
        }

        return ! in_array($role, self::PROTECTED_ROLES, true);
    }
}
