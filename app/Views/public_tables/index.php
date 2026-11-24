<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">PUBLISHED DATA</div>
        <h1>Provincial data tables</h1>
        <p class="muted">Tables that PPDO has validated and published for public information.</p>
    </div>
</div>

<form method="get" action="<?= site_url('published-tables') ?>" class="form-actions" style="margin:0 0 14px;justify-content:flex-start">
    <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Search table, office or period" style="max-width:300px">
    <button class="button secondary compact">Search</button>
    <?php if ($search !== ''): ?><a class="button secondary compact" href="<?= site_url('published-tables') ?>">Clear</a><?php endif ?>
</form>

<section class="panel table-panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Table</th><th>Sector</th><th>Period</th><th>Office</th><th>Rows</th><th></th></tr></thead>
            <tbody>
            <?php if (! $submissions): ?>
                <tr><td colspan="6" class="empty">No published tables are available yet.</td></tr>
            <?php endif ?>
            <?php foreach ($submissions as $submission): ?>
                <tr>
                    <td><?= esc($submission['form_title']) ?><small><?= esc($submission['form_code']) ?></small></td>
                    <td><?= esc($submission['sector_name'] ?? '—') ?></td>
                    <td><?= esc($submission['period_label'] ?? '—') ?></td>
                    <td><?= esc($submission['office_name'] ?? '—') ?></td>
                    <td><?= number_format((int) $submission['row_count']) ?></td>
                    <td><a class="table-link" href="<?= site_url('published-tables/' . $submission['id']) ?>">Open →</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $this->include('partials/pager') ?>
</section>
<?= $this->endSection() ?>
