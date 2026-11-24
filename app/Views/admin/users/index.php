<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRATION</div>
        <h1>User accounts</h1>
        <p class="muted">Create an account, choose its role and office, and control whether it can sign in.</p>
    </div>
    <button type="button" class="button primary" data-open-tab="create">＋ Create account</button>
</div>

<style>
    .user-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 20px;border-bottom:1px solid var(--line);padding-bottom:10px}
    .user-tab{border:1px solid var(--line);background:#fff;color:var(--navy);padding:9px 14px;border-radius:8px;font:inherit;font-size:13px;font-weight:650;cursor:pointer}
    .user-tab.active{background:var(--teal);border-color:var(--teal);color:#fff}
    .user-pane{display:none}
    .user-pane.active{display:block}
    .user-table th:first-child{width:24%}
    .user-table th:nth-child(2){width:34%}
    .user-table th:nth-child(3){width:14%}
    .user-table th:nth-child(4){width:20%}
    .user-table th:last-child{text-align:right;width:8%}
    .user-table td{vertical-align:middle}
    .user-table td:last-child{text-align:right}
    .user-table .inline-assignment{flex-wrap:nowrap;margin:0}
    .user-table .inline-assignment select{max-width:170px}
    .user-table .inline-action{margin:0;display:flex;gap:6px}
    .user-table .inline-action input{min-height:30px;padding:5px 8px;font-size:12px}
    .user-table .button{min-height:30px;padding:5px 10px;font-size:12px}
    .user-table td small{display:block;color:#81909b;font-size:11px;margin-top:2px}
</style>

<div class="user-tabs" role="tablist">
    <button type="button" class="user-tab active" data-tab="accounts" role="tab">Accounts</button>
    <button type="button" class="user-tab" data-tab="create" role="tab">Create account</button>
    <button type="button" class="user-tab" data-tab="roles" role="tab">Role access</button>
</div>

<div class="user-pane active" id="pane-accounts" role="tabpanel">
    <form method="get" action="<?= site_url('admin/users') ?>" class="form-actions" style="margin:0 0 14px;justify-content:flex-start">
        <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Name or email" style="max-width:240px">
        <select name="role" style="max-width:220px">
            <option value="">Any role</option>
            <?php foreach ($roles as $role): ?><option value="<?= esc($role, 'attr') ?>" <?= $roleFilter === $role ? 'selected' : '' ?>><?= esc(str_replace('_', ' ', $role)) ?></option><?php endforeach ?>
        </select>
        <select name="office_id" style="max-width:260px">
            <option value="">Any office</option>
            <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id'] ?>" <?= $officeFilter === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option><?php endforeach ?>
        </select>
        <button class="button secondary compact">Filter</button>
        <?php if ($search !== '' || $roleFilter !== '' || $officeFilter > 0): ?><a class="button secondary compact" href="<?= site_url('admin/users') ?>">Clear</a><?php endif ?>
    </form>

    <section class="panel table-panel">
        <h2 style="padding:18px 20px 8px;">Accounts <small><?= number_format($total) ?></small></h2>
        <div class="table-scroll">
            <table class="user-table">
                <thead><tr><th>Account</th><th>Role and office</th><th>Status</th><th>Password</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (! $users): ?>
                    <tr><td colspan="5" class="empty">No account matches these filters.</td></tr>
                <?php endif ?>
                <?php foreach ($users as $account): ?>
                    <tr>
                        <td>
                            <?= esc($account['full_name']) ?>
                            <small><?= esc($account['email'] ?: 'No email') ?></small>
                            <?= $account['username'] ? '<small>@' . esc($account['username']) . '</small>' : '' ?>
                        </td>
                        <td>
                            <form class="inline-assignment" method="post" action="<?= site_url('admin/users/' . $account['id'] . '/update') ?>">
                                <?= csrf_field() ?>
                                <select name="role" aria-label="Role">
                                    <?php foreach ($roles as $role): ?><option value="<?= esc($role, 'attr') ?>" <?= $role === $account['role'] ? 'selected' : '' ?>><?= esc(str_replace('_', ' ', $role)) ?></option><?php endforeach ?>
                                </select>
                                <select name="office_id" aria-label="Office">
                                    <option value="">No office</option>
                                    <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id'] ?>" <?= (int) $account['office_id'] === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option><?php endforeach ?>
                                </select>
                                <button class="button secondary compact">Save</button>
                            </form>
                        </td>
                        <td>
                            <span class="status status-<?= $account['is_active'] ? 'published' : 'returned_for_correction' ?>"><?= $account['is_active'] ? 'Active' : 'Inactive' ?></span>
                            <?php if ($account['last_login_at']): ?><small>Last in <?= esc($account['last_login_at']) ?></small><?php endif ?>
                        </td>
                        <td>
                            <form method="post" action="<?= site_url('admin/users/' . $account['id'] . '/password') ?>" class="inline-action">
                                <?= csrf_field() ?>
                                <input type="password" name="password" minlength="8" required placeholder="Temporary password">
                                <button class="button secondary compact">Set</button>
                            </form>
                        </td>
                        <td>
                            <?php if ((int) $account['id'] === (int) $user['id']): ?>
                                <small>Current account</small>
                            <?php else: ?>
                                <form method="post" action="<?= site_url('admin/users/' . $account['id'] . '/toggle') ?>">
                                    <?= csrf_field() ?>
                                    <button class="button secondary compact"><?= $account['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $this->include('partials/pager') ?>
    </section>
</div>

<div class="user-pane" id="pane-create" role="tabpanel">
    <section class="panel">
        <h2>Create a user account</h2>
        <form method="post" action="<?= site_url('admin/users') ?>" class="admin-form">
            <?= csrf_field() ?>
            <label>Full name
                <input type="text" name="full_name" maxlength="160" required>
            </label>
            <label>Email (optional)
                <input type="email" name="email" maxlength="190">
            </label>
            <label>Username (required if no email)
                <input type="text" name="username" maxlength="60" placeholder="Used for sign-in">
            </label>
            <label>Role
                <select name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= esc($role, 'attr') ?>"><?= esc(str_replace('_', ' ', $role)) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Office (required for office roles)
                <select name="office_id">
                    <option value="">No office</option>
                    <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id'] ?>"><?= esc($office['name']) ?></option><?php endforeach ?>
                </select>
            </label>
            <label>Temporary password
                <input type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="At least 8 characters">
            </label>
            <div class="form-actions">
                <button class="button primary">Create account</button>
            </div>
        </form>
        <p class="muted small-note">The user must set a new password at first sign-in. Give an email or a username; office roles also need an office.</p>
    </section>
</div>

<div class="user-pane" id="pane-roles" role="tabpanel">
    <section class="panel table-panel">
        <h2 style="padding:18px 20px 8px;">What each role can reach</h2>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Role</th><th>Access</th></tr></thead>
                <tbody>
                <tr><td>System administrator</td><td>Everything: catalogs, users, geography, restricted data, audit, exports and backups.</td></tr>
                <tr><td>Data protection officer</td><td>Restricted register, audit log, export approvals and restricted exports.</td></tr>
                <tr><td>PPDO administrator</td><td>Catalogs, data tables and reviews; manages users below administrator level.</td></tr>
                <tr><td>PPDO reviewer</td><td>Reviews and validates submissions, including confidential data.</td></tr>
                <tr><td>PPDO approver</td><td>Publishes validated records.</td></tr>
                <tr><td>Office data steward</td><td>Own office's data, tables, projects and source documents.</td></tr>
                <tr><td>Office submitter</td><td>Enters and submits own office data and tables.</td></tr>
                <tr><td>Executive read-only</td><td>Published public and internal records.</td></tr>
                <tr><td>Public viewer</td><td>Published public records only.</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
(function () {
    const tabs = document.querySelectorAll('.user-tab');
    const panes = document.querySelectorAll('.user-pane');
    function show(id) {
        tabs.forEach(function (tab) { tab.classList.toggle('active', tab.dataset.tab === id); });
        panes.forEach(function (pane) { pane.classList.toggle('active', pane.id === 'pane-' + id); });
        history.replaceState(null, '', '#' + id);
    }
    tabs.forEach(function (tab) { tab.addEventListener('click', function () { show(tab.dataset.tab); }); });
    document.querySelectorAll('[data-open-tab]').forEach(function (el) {
        el.addEventListener('click', function () { show(el.dataset.openTab); });
    });
    if (location.hash && document.getElementById('pane-' + location.hash.slice(1))) {
        show(location.hash.slice(1));
    }
})();
</script>
<?= $this->endSection() ?>
