<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA COLLECTION</div>
        <h1>Published tables</h1>
        <p class="muted">Tables PPDO has validated and published for your access level.</p>
    </div>
</div>

<section class="panel table-panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Table</th><th>Sector</th><th>Period</th><th>Office</th><th>Classification</th><th>Rows</th><th></th></tr></thead>
            <tbody>
            <?php if (! $submissions): ?>
                <tr><td colspan="7" class="empty">No published tables are available to your account yet.</td></tr>
            <?php endif ?>
            <?php foreach ($submissions as $submission): ?>
                <tr>
                    <td><?= esc($submission['form_title']) ?><small><?= esc($submission['form_code']) ?></small></td>
                    <td><?= esc($submission['sector_name'] ?? '—') ?></td>
                    <td><?= esc($submission['period_label'] ?? '—') ?></td>
                    <td><?= esc($submission['office_name'] ?? '—') ?></td>
                    <td><?= esc(ucfirst($submission['classification'])) ?></td>
                    <td><?= number_format((int) $submission['row_count']) ?></td>
                    <td><a class="table-link" href="<?= site_url('data-tables/' . $submission['id']) ?>">Open →</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
