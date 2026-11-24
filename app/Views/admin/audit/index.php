<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA PROTECTION</div>
        <h1>Audit log</h1>
        <p class="muted">Who did what, when and from where. Newest first.</p>
    </div>
</div>

<form method="get" action="<?= site_url('admin/audit') ?>" class="admin-form" style="margin-bottom:16px">
    <label>Search
        <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="action, entity or detail">
    </label>
    <label>Action
        <select name="action">
            <option value="">All actions</option>
            <?php foreach ($actions as $action): ?><option value="<?= esc($action, 'attr') ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>><?= esc($action) ?></option><?php endforeach ?>
        </select>
    </label>
    <label>Entity
        <select name="entity_type">
            <option value="">All entities</option>
            <?php foreach ($entities as $entity): ?><option value="<?= esc($entity, 'attr') ?>" <?= $filters['entity_type'] === $entity ? 'selected' : '' ?>><?= esc($entity) ?></option><?php endforeach ?>
        </select>
    </label>
    <label>Actor
        <select name="user_id">
            <option value="">Anyone</option>
            <?php foreach ($actors as $actor): ?><option value="<?= (int) $actor['id'] ?>" <?= $filters['user_id'] === (int) $actor['id'] ? 'selected' : '' ?>><?= esc($actor['full_name']) ?></option><?php endforeach ?>
        </select>
    </label>
    <label>From
        <input type="date" name="from" value="<?= esc($filters['from'], 'attr') ?>">
    </label>
    <label>To
        <input type="date" name="to" value="<?= esc($filters['to'], 'attr') ?>">
    </label>
    <div class="form-actions">
        <button class="button secondary">Filter</button>
        <?php if (array_filter($filters)): ?><a class="button secondary" href="<?= site_url('admin/audit') ?>">Clear</a><?php endif ?>
    </div>
</form>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Events <small><?= number_format($total) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead>
            <tbody>
            <?php if (! $rows): ?>
                <tr><td colspan="6" class="empty">No audit event matches these filters.</td></tr>
            <?php endif ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= esc($row['created_at']) ?></td>
                    <td><?= esc($row['actor_name'] ?? 'System / removed account') ?></td>
                    <td><code><?= esc($row['action']) ?></code></td>
                    <td><?= esc($row['entity_type']) ?><?= $row['entity_id'] ? ' #' . (int) $row['entity_id'] : '' ?></td>
                    <td><?= esc($row['details'] ? json_encode($row['details'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—') ?></td>
                    <td><?= esc($row['ip_address'] ?? '—') ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $this->include('partials/pager') ?>
</section>
<?= $this->endSection() ?>
