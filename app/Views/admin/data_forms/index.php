<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA COLLECTION</div>
        <h1>Table register</h1>
        <p class="muted">Tables whose questions offices answer for each reporting period.</p>
    </div>
    <div class="form-actions" style="margin-top:0"><a class="button secondary" href="<?= site_url('admin/table-report') ?>">Report</a><a class="button primary" href="<?= site_url('admin/data-forms/new') ?>">＋ Add a table</a></div>
</div>

<form method="get" action="<?= site_url('admin/data-forms') ?>" class="form-actions" style="margin:0 0 14px;justify-content:flex-start">
    <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Search code or title" style="max-width:280px">
    <button class="button secondary compact">Search</button>
    <?php if ($search !== ''): ?><a class="button secondary compact" href="<?= site_url('admin/data-forms') ?>">Clear</a><?php endif ?>
</form>

<section class="panel table-panel">
    <div class="table-scroll">
        <table class="register-table">
            <thead><tr><th>Code</th><th>Table</th><th>Sector</th><th>Supplied by</th><th>Questions</th><th>Submissions</th><th>Rows</th><th>State</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (! $forms): ?>
                <tr><td colspan="9" class="empty">No tables yet. Add one, then give it its questions.</td></tr>
            <?php endif ?>
            <?php foreach ($forms as $f): ?>
                <?php
                $stateClass = [
                    'NO_COLUMNS' => 'status-returned_for_correction',
                    'NO_DATA'    => 'status-submitted',
                    'HAS_DATA'   => 'status-published',
                ][$f['state']] ?? '';
                ?>
                <tr>
                    <td><a class="table-link" href="<?= site_url('admin/data-forms/' . $f['id']) ?>"><?= esc($f['code']) ?></a></td>
                    <td><?= esc($f['title']) ?><small><?= esc(ucfirst($f['classification'])) ?></small></td>
                    <td><?= esc($f['sector_code'] ?? '—') ?></td>
                    <td><?= esc($f['office_name'] ?? '—') ?></td>
                    <td><?= number_format((int) $f['column_count']) ?></td>
                    <td><?= number_format((int) $f['submission_count']) ?></td>
                    <td><?= number_format((int) $f['row_count']) ?></td>
                    <td><span class="status <?= $stateClass ?>"><?= esc(\App\Models\DataFormModel::stateLabel($f['state'])) ?></span></td>
                    <td><div class="table-actions"><a class="table-link" href="<?= site_url('admin/data-forms/' . $f['id'] . '/edit') ?>">Edit</a><a class="table-link" href="<?= site_url('admin/data-forms/' . $f['id'] . '/questions') ?>">Questions →</a></div></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $this->include('partials/pager') ?>
    <style>
        .table-actions{display:flex;gap:12px;align-items:center;white-space:nowrap}
        .register-table td{vertical-align:middle}
        .register-table th:last-child,.register-table td:last-child{width:150px}
    </style>
</section>
<?= $this->endSection() ?>
