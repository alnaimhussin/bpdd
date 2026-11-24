<?php

namespace App\Controllers;

use App\Libraries\CodeGenerator;

class CatalogController extends BaseController
{
    private const ROLES = ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer', 'ppdo_approver', 'office_data_steward', 'office_submitter', 'executive_read_only', 'public_viewer', 'data_protection_officer'];
    private const PRIVILEGED_ROLES = ['system_administrator', 'ppdo_administrator', 'data_protection_officer'];

    public function index()
    {
        $db = db_connect();
        return view('admin/catalog', [
            'title' => 'Planning catalogs', 'user' => $this->currentUser(),
            'sectors' => $db->table('sectors')->orderBy('sort_order')->get()->getResultArray(),
            'subsectors' => $db->table('sub_sectors ss')->select('ss.*, s.name AS sector_name')->join('sectors s', 's.id = ss.sector_id')->orderBy('s.sort_order')->orderBy('ss.name')->get()->getResultArray(),
            'offices' => $db->table('offices')->orderBy('name')->get()->getResultArray(),
            'indicators' => $db->table('indicators i')->select('i.*, s.name AS sector_name')->join('sectors s', 's.id = i.sector_id')->orderBy('s.sort_order')->orderBy('i.name')->limit(250)->get()->getResultArray(),
            'periods' => $db->table('reporting_periods')->orderBy('starts_on', 'DESC')->get()->getResultArray(),
            'geographies' => $db->table('geographic_units')->orderBy('level')->orderBy('name')->limit(300)->get()->getResultArray(),
            'users' => $db->table('users')->select('id, full_name, email, role, is_active, office_id')->orderBy('full_name')->get()->getResultArray(),
            'roles' => self::ROLES,
            'assignments' => $db->table('indicator_office_assignments a')->select('a.*, i.code AS indicator_code, i.name AS indicator_name, o.name AS office_name, u.full_name AS steward_name')->join('indicators i', 'i.id = a.indicator_id')->join('offices o', 'o.id = a.office_id')->join('users u', 'u.id = a.data_steward_id', 'left')->orderBy('i.name')->get()->getResultArray(),
        ]);
    }

    public function createOffice()
    {
        if (! $this->validate(['name' => 'required|max_length[190]', 'acronym' => 'permit_empty|max_length[40]', 'office_type' => 'required|in_list[provincial,city,municipal,partner]', 'contact_email' => 'permit_empty|valid_email|max_length[190]'])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $name = trim((string) $this->request->getPost('name'));
        $db = db_connect();
        if ($db->table('offices')->where('name', $name)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'An office with that name already exists.');
        }
        $db->table('offices')->insert(['name' => $name, 'acronym' => trim((string) $this->request->getPost('acronym')) ?: null, 'office_type' => $this->request->getPost('office_type'), 'contact_email' => trim((string) $this->request->getPost('contact_email')) ?: null, 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $id = (int) $db->insertID();
        $this->audit('create', 'office', $id);
        return redirect()->to(site_url('admin/catalog#offices'))->with('message', 'Office added.');
    }

    public function createSubSector()
    {
        if (! $this->validate(['sector_id' => 'required|is_natural_no_zero', 'name' => 'required|max_length[120]'])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $db = db_connect();
        $sectorId = (int) $this->request->getPost('sector_id');
        $sector = $db->table('sectors')->where('id', $sectorId)->where('is_active', 1)->get()->getRowArray();
        if (! $sector) {
            return redirect()->back()->with('error', 'Choose an active sector.');
        }
        $name = trim((string) $this->request->getPost('name'));
        $code = CodeGenerator::subSector((string) $sector['code'], $name);

        if ($db->table('sub_sectors')->where('sector_id', $sectorId)->where('code', $code)->countAllResults()) {
            return redirect()->back()->with('error', 'The generated code ' . $code . ' already exists in ' . $sector['name'] . '. Use a more specific name.');
        }
        $db->table('sub_sectors')->insert(['sector_id' => $sectorId, 'name' => $name, 'code' => $code, 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $id = (int) $db->insertID();
        $this->audit('create', 'sub_sector', $id, ['code' => $code]);
        return redirect()->to(site_url('admin/catalog#sectors'))->with('message', 'Sub-sector added with the generated code ' . $code . '.');
    }

    public function createIndicator()
    {
        $rules = ['sector_id' => 'required|is_natural_no_zero', 'sub_sector_id' => 'permit_empty|is_natural_no_zero', 'code' => 'required|max_length[64]', 'name' => 'required|max_length[200]', 'definition' => 'required', 'unit' => 'required|max_length[80]', 'office_id' => 'required|is_natural_no_zero', 'classification' => 'required|in_list[public,internal,confidential,restricted]', 'due_day' => 'permit_empty|less_than_equal_to[31]|greater_than_equal_to[1]', 'minimum_value' => 'permit_empty|decimal', 'maximum_value' => 'permit_empty|decimal'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $db = db_connect();
        if (! $db->table('sectors')->where('id', (int) $this->request->getPost('sector_id'))->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose an active sector.');
        }
        if (! $db->table('offices')->where('id', (int) $this->request->getPost('office_id'))->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose an active office.');
        }
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($db->table('indicators')->where('code', $code)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'That indicator code already exists.');
        }
        $minimum = trim((string) $this->request->getPost('minimum_value'));
        $maximum = trim((string) $this->request->getPost('maximum_value'));
        if ($this->request->getPost('classification') === 'restricted' && ! in_array($this->currentUser()['role'], ['system_administrator', 'data_protection_officer'], true)) {
            return redirect()->back()->with('error', 'Only a restricted-data administrator may configure a restricted indicator.');
        }
        $subSectorId = $this->request->getPost('sub_sector_id') ?: null;
        if ($subSectorId && ! $db->table('sub_sectors')->where('id', (int) $subSectorId)->where('sector_id', (int) $this->request->getPost('sector_id'))->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'The selected sub-sector does not belong to the selected sector.');
        }
        if ($minimum !== '' && $maximum !== '' && (float) $minimum > (float) $maximum) {
            return redirect()->back()->withInput()->with('error', 'The minimum value cannot exceed the maximum value.');
        }
        $db->transStart();
        $db->table('indicators')->insert([
            'sector_id' => (int) $this->request->getPost('sector_id'), 'sub_sector_id' => $subSectorId ? (int) $subSectorId : null, 'code' => $code,
            'name' => trim((string) $this->request->getPost('name')), 'definition' => trim((string) $this->request->getPost('definition')),
            'computation_method' => trim((string) $this->request->getPost('computation_method')) ?: null,
            'unit' => trim((string) $this->request->getPost('unit')), 'value_type' => 'decimal',
            'minimum_value' => $minimum === '' ? null : $minimum, 'maximum_value' => $maximum === '' ? null : $maximum,
            'default_classification' => $this->request->getPost('classification'), 'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $db->insertID();
        $db->table('indicator_office_assignments')->insert([
            'indicator_id' => $id, 'office_id' => (int) $this->request->getPost('office_id'),
            'is_primary' => 1, 'due_day' => $this->request->getPost('due_day') ? (int) $this->request->getPost('due_day') : null,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('create', 'indicator', $id, ['code' => $code]);
        $db->transComplete();
        return redirect()->to(site_url('admin/catalog#indicators'))->with('message', 'Indicator added and assigned to the selected office.');
    }

    public function assignIndicator()
    {
        $rules = ['indicator_id' => 'required|is_natural_no_zero', 'office_id' => 'required|is_natural_no_zero', 'data_steward_id' => 'permit_empty|is_natural_no_zero', 'alternate_steward_id' => 'permit_empty|is_natural_no_zero', 'due_day' => 'permit_empty|less_than_equal_to[31]|greater_than_equal_to[1]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $db = db_connect();
        $indicatorId = (int) $this->request->getPost('indicator_id');
        $officeId = (int) $this->request->getPost('office_id');
        if (! $db->table('indicators')->where('id', $indicatorId)->where('is_active', 1)->countAllResults() || ! $db->table('offices')->where('id', $officeId)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Choose an active indicator and office.');
        }
        foreach (['data_steward_id', 'alternate_steward_id'] as $field) {
            $stewardId = (int) $this->request->getPost($field);
            if ($stewardId > 0) {
                $steward = $db->table('users')->where('id', $stewardId)->where('is_active', 1)->get()->getRowArray();
                if (! $steward || (int) $steward['office_id'] !== $officeId || ! in_array($steward['role'], ['office_data_steward', 'office_submitter'], true)) {
                    return redirect()->back()->withInput()->with('error', 'Data stewards must be active submitter or steward accounts assigned to that office.');
                }
            }
        }
        $fields = [
            'data_steward_id' => $this->request->getPost('data_steward_id') ?: null,
            'alternate_steward_id' => $this->request->getPost('alternate_steward_id') ?: null,
            'due_day' => $this->request->getPost('due_day') ? (int) $this->request->getPost('due_day') : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $existing = $db->table('indicator_office_assignments')->where('indicator_id', $indicatorId)->where('office_id', $officeId)->get()->getRowArray();
        if ($existing) {
            $db->table('indicator_office_assignments')->where('id', $existing['id'])->update($fields);
            $id = (int) $existing['id'];
            $action = 'update_assignment';
        } else {
            $fields += ['indicator_id' => $indicatorId, 'office_id' => $officeId, 'is_primary' => 0, 'created_at' => date('Y-m-d H:i:s')];
            $db->table('indicator_office_assignments')->insert($fields);
            $id = (int) $db->insertID();
            $action = 'create_assignment';
        }
        $this->audit($action, 'indicator_office_assignment', $id, ['indicator_id' => $indicatorId, 'office_id' => $officeId]);
        return redirect()->to(site_url('admin/catalog#indicators'))->with('message', 'Indicator office assignment saved.');
    }

    public function createPeriod()
    {
        $rules = ['label' => 'required|max_length[80]', 'period_type' => 'required|in_list[annual,quarterly,monthly,one_time]', 'starts_on' => 'required|valid_date[Y-m-d]', 'ends_on' => 'required|valid_date[Y-m-d]', 'due_on' => 'permit_empty|valid_date[Y-m-d]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $start = (string) $this->request->getPost('starts_on');
        $end = (string) $this->request->getPost('ends_on');
        if ($end < $start) {
            return redirect()->back()->with('error', 'The reporting period end date must be on or after its start date.');
        }
        $db = db_connect();
        if ($db->table('reporting_periods')->where('label', trim((string) $this->request->getPost('label')))->where('period_type', $this->request->getPost('period_type'))->countAllResults() > 0) {
            return redirect()->back()->with('error', 'That period label and type already exist.');
        }
        $db->table('reporting_periods')->insert(['label' => trim((string) $this->request->getPost('label')), 'period_type' => $this->request->getPost('period_type'), 'starts_on' => $start, 'ends_on' => $end, 'due_on' => $this->request->getPost('due_on') ?: null, 'is_open' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $id = (int) $db->insertID();
        $this->audit('create', 'reporting_period', $id);
        return redirect()->to(site_url('admin/catalog#periods'))->with('message', 'Reporting period added.');
    }

    public function createGeography()
    {
        if (! $this->validate(['name' => 'required|max_length[160]', 'level' => 'required|in_list[province,city,municipality,barangay,other]', 'psgc_code' => 'permit_empty|max_length[20]', 'parent_id' => 'permit_empty|is_natural_no_zero'])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $db = db_connect();
        $code = trim((string) $this->request->getPost('psgc_code')) ?: null;
        $parent = $this->request->getPost('parent_id') ?: null;
        if ($parent && ! $db->table('geographic_units')->where('id', (int) $parent)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Select an active parent geographic unit.');
        }
        if ($code && $db->table('geographic_units')->where('psgc_code', $code)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'That PSGC code is already in the geographic catalog.');
        }
        $db->table('geographic_units')->insert(['parent_id' => $parent, 'psgc_code' => $code, 'name' => trim((string) $this->request->getPost('name')), 'level' => $this->request->getPost('level'), 'is_active' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        $id = (int) $db->insertID();
        $this->audit('create', 'geographic_unit', $id);
        return redirect()->to(site_url('admin/catalog#geography'))->with('message', 'Geographic unit added.');
    }

    public function createUser()
    {
        $roles = 'system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver,office_data_steward,office_submitter,executive_read_only,public_viewer,data_protection_officer';
        $rules = ['full_name' => 'required|max_length[160]', 'email' => 'required|valid_email|max_length[190]', 'role' => 'required|in_list['.$roles.']', 'password' => 'required|min_length[14]', 'office_id' => 'permit_empty|is_natural_no_zero'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if ($this->currentUser()['role'] === 'ppdo_administrator' && in_array($this->request->getPost('role'), ['system_administrator', 'ppdo_administrator', 'data_protection_officer'], true)) {
            return redirect()->back()->with('error', 'Only the system administrator can create system administrators, PPDO administrators, or data protection officer accounts.');
        }
        $users = new \App\Models\UserModel();
        if ($users->where('email', $email)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'That email is already assigned to an account.');
        }
        $officeId = $this->request->getPost('office_id') ?: null;
        if ($officeId && ! db_connect()->table('offices')->where('id', (int) $officeId)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->with('error', 'Choose an active office for this account.');
        }
        if (in_array($this->request->getPost('role'), ['office_submitter', 'office_data_steward'], true) && ! $officeId) {
            return redirect()->back()->with('error', 'Office submitter and steward accounts must be assigned to an office.');
        }
        $id = $users->insert(['office_id' => $officeId, 'full_name' => trim((string) $this->request->getPost('full_name')), 'email' => $email, 'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT), 'role' => $this->request->getPost('role'), 'is_active' => 1, 'must_change_password' => 1]);
        $this->audit('create', 'user', (int) $id, ['email' => $email, 'role' => $this->request->getPost('role')]);
        return redirect()->to(site_url('admin/catalog#users'))->with('message', 'Account created. The user must set a new password at first sign-in.');
    }

    public function updateUser(int $id)
    {
        $rules = ['role' => 'required|in_list[' . implode(',', self::ROLES) . ']', 'office_id' => 'permit_empty|is_natural_no_zero'];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $db = db_connect();
        $account = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $account) {
            return redirect()->back()->with('error', 'Account not found.');
        }
        $me = $this->currentUser();
        if ($me['role'] !== 'system_administrator' && in_array($account['role'], self::PRIVILEGED_ROLES, true)) {
            return redirect()->back()->with('error', 'Only the system administrator may change these privileged accounts.');
        }
        $role = (string) $this->request->getPost('role');
        if ($id === (int) $me['id'] && $role !== $account['role']) {
            return redirect()->back()->with('error', 'You cannot change the role on your own account.');
        }
        if ($role === 'system_administrator' && $account['role'] !== 'system_administrator') {
            return redirect()->back()->with('error', 'Only an existing system administrator may promote an account to that role.');
        }
        if ($account['role'] === 'system_administrator' && $role !== 'system_administrator') {
            $activeAdmins = $db->table('users')->where('role', 'system_administrator')->where('is_active', 1)->countAllResults();
            if ($activeAdmins <= 1) {
                return redirect()->back()->with('error', 'The last active system administrator cannot be given another role.');
            }
        }
        $officeId = $this->request->getPost('office_id') ?: null;
        if ($officeId && ! $db->table('offices')->where('id', (int) $officeId)->where('is_active', 1)->countAllResults()) {
            return redirect()->back()->with('error', 'Choose an active office for this account.');
        }
        if (in_array($role, ['office_submitter', 'office_data_steward'], true) && ! $officeId) {
            return redirect()->back()->with('error', 'Office submitter and steward accounts must be assigned to an office.');
        }
        $db->table('users')->where('id', $id)->update([
            'role' => $role, 'office_id' => $officeId === null ? null : (int) $officeId, 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('update', 'user', $id, ['email' => $account['email'], 'role' => $role, 'office_id' => $officeId]);
        return redirect()->to(site_url('admin/catalog#users'))->with('message', 'Account role and office updated.');
    }

    public function toggleUser(int $id)
    {
        if ($id === (int) $this->currentUser()['id']) {
            return redirect()->back()->with('error', 'You cannot deactivate your own account.');
        }
        $db = db_connect();
        $user = $db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return redirect()->back()->with('error', 'Account not found.');
        }
        $active = ! (bool) $user['is_active'];
        if ($this->currentUser()['role'] === 'ppdo_administrator' && in_array($user['role'], ['system_administrator', 'ppdo_administrator', 'data_protection_officer'], true)) {
            return redirect()->back()->with('error', 'Only the system administrator may manage these privileged accounts.');
        }
        if (! $active && $user['role'] === 'system_administrator') {
            $activeAdmins = $db->table('users')->where('role', 'system_administrator')->where('is_active', 1)->countAllResults();
            if ($activeAdmins <= 1) {
                return redirect()->back()->with('error', 'The last active system administrator cannot be deactivated.');
            }
        }
        $db->table('users')->where('id', $id)->update(['is_active' => $active, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->audit($active ? 'activate' : 'deactivate', 'user', $id);
        return redirect()->to(site_url('admin/catalog'))->with('message', $active ? 'Account activated.' : 'Account deactivated.');
    }
}
