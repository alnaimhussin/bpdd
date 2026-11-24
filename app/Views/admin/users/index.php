<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRATION</div>
        <h1>User accounts</h1>
        <p class="muted">Create an account, choose its role and office, and control whether it can sign in.</p>
    </div>
</div>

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
    <p class="muted small-note">The user must set a new password at first sign-in.</p>
</section>

<section class="panel">
    <h2>What each role can reach</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Role</th><th>Access</th></tr></thead>
            <tbody>
            <tr><td>system administrator</td><td>Everything: catalogs, users, geography, restricted data, audit, exports, backups.</td></tr>
            <tr><td>data protection officer</td><td>Restricted register, audit log, export approvals, restricted exports.</td></tr>
            <tr><td>PPDO administrator</td><td>Catalogs, data tables, reviews, users below administrator level.</td></tr>
            <tr><td>PPDO reviewer</td><td>Review and validate submissions; confidential data.</td></tr>
            <tr><td>PPDO approver</td><td>Publish validated records.</td></tr>
            <tr><td>office data steward</td><td>Own office data, tables, projects and source documents.</td></tr>
            <tr><td>office submitter</td><td>Enter and submit own office data and tables.</td></tr>
            <tr><td>executive read-only</td><td>Published public and internal records.</td></tr>
            <tr><td>public viewer</td><td>Published public records only.</td></tr>
            </tbody>
        </table>
    </div>
</section>

<form method="get" action="<?= site_url('admin/users') ?>" class="form-actions" style="margin:0 0 14px;justify-content:flex-start">
    <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Name or email" style="max-width:260px">
    <select name="role">
        <option value="">Any role</option>
        <?php foreach ($roles as $role): ?><option value="<?= esc($role, 'attr') ?>" <?= $roleFilter === $role ? 'selected' : '' ?>><?= esc(str_replace('_', ' ', $role)) ?></option><?php endforeach ?>
    </select>
    <select name="office_id">
        <option value="">Any office</option>
        <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id'] ?>" <?= $officeFilter === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option><?php endforeach ?>
    </select>
    <button class="button secondary compact">Filter</button>
    <?php if ($search !== '' || $roleFilter !== '' || $officeFilter > 0): ?><a class="button secondary compact" href="<?= site_url('admin/users') ?>">Clear</a><?php endif ?>
</form>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Accounts <small><?= number_format($total) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Account</th><th>Role and office</th><th>Status</th><th>Temporary password</th></tr></thead>
            <tbody>
            <?php if (! $users): ?>
                <tr><td colspan="4" class="empty">No account matches these filters.</td></tr>
            <?php endif ?>
            <?php foreach ($users as $account): ?>
                <tr>
                    <td><?= esc($account['full_name']) ?><small><?= esc($account['email']) ?></small><?= $account['username'] ? '<small>@' . esc($account['username']) . '</small>' : '' ?></td>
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
                        <?php if ((int) $account['id'] === (int) $user['id']): ?>
                            Current account
                        <?php else: ?>
                            <form method="post" action="<?= site_url('admin/users/' . $account['id'] . '/toggle') ?>">
                                <?= csrf_field() ?>
                                <button class="button secondary compact"><?= $account['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        <?php endif ?>
                        <small><?= $account['is_active'] ? 'Active' : 'Inactive' ?><?= $account['last_login_at'] ? ' · last in ' . esc($account['last_login_at']) : '' ?></small>
                    </td>
                    <td>
                        <form method="post" action="<?= site_url('admin/users/' . $account['id'] . '/password') ?>" class="inline-action">
                            <?= csrf_field() ?>
                            <input type="password" name="password" minlength="8" required placeholder="New temporary password">
                            <button class="button secondary compact">Set</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $this->include('partials/pager') ?>
</section>
<?= $this->endSection() ?>
