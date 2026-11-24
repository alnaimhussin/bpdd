<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<style>
    .restricted-table td{vertical-align:middle}
    .restricted-table th.right,.restricted-table td.right{text-align:right;width:110px;white-space:nowrap}
    .restricted-table td:first-child{min-width:160px}
    .restricted-table td small{display:block;color:#81909b;font-size:11px;margin-top:2px}
    section.panel.table-panel + section.panel.table-panel{margin-top:24px}
</style>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA PROTECTION</div>
        <h1>Restricted data</h1>
        <p class="muted">Records classified <strong>restricted</strong>. Only the system administrator and the data protection officer may open or export this register.</p>
    </div>
    <a class="button secondary" href="<?= site_url('restricted-data/observations.csv') ?>">Export restricted observations (CSV)</a>
</div>

<section class="callout"><strong>Handling</strong><span>Opening this page and exporting from it are written to the audit trail. Share exports only under the province's data-protection rules.</span></section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Observations <small><?= count($observations) ?></small></h2>
    <div class="table-scroll">
        <table class="restricted-table">
            <thead><tr><th>Indicator</th><th>Period</th><th>Geography</th><th>Office</th><th>Value</th><th>Source</th><th>Status</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php if (! $observations): ?>
                <tr><td colspan="8" class="empty">No restricted observation is recorded.</td></tr>
            <?php endif ?>
            <?php foreach ($observations as $observation): ?>
                <tr>
                    <td><?= esc($observation['indicator_code']) ?><small><?= esc($observation['indicator_name']) ?></small></td>
                    <td><?= esc($observation['period_label']) ?></td>
                    <td><?= esc($observation['geography']) ?></td>
                    <td><?= esc($observation['office_name']) ?></td>
                    <td><?= $observation['numeric_value'] === null ? esc(ucwords(str_replace('_', ' ', $observation['value_state']))) : esc(\App\Libraries\Display::number($observation['numeric_value'], (string) $observation['unit']) . ' ' . $observation['unit']) ?></td>
                    <td><?= esc($observation['source_name']) ?></td>
                    <td><span class="status status-<?= esc($observation['workflow_status']) ?>"><?= esc(ucwords(str_replace('_', ' ', $observation['workflow_status']))) ?></span></td>
                    <td class="right"><a class="table-link" href="<?= site_url('observations/' . $observation['id']) ?>">Open &rarr;</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Data tables <small><?= count($submissions) ?></small></h2>
    <div class="table-scroll">
        <table class="restricted-table">
            <thead><tr><th>Table</th><th>Period</th><th>Office</th><th>Rows</th><th>Status</th><th>Source</th><th></th></tr></thead>
            <tbody>
            <?php if (! $submissions): ?>
                <tr><td colspan="7" class="empty">No restricted data table is recorded.</td></tr>
            <?php endif ?>
            <?php foreach ($submissions as $submission): ?>
                <tr>
                    <td><?= esc($submission['form_code']) ?><small><?= esc($submission['form_title']) ?></small></td>
                    <td><?= esc($submission['period_label']) ?></td>
                    <td><?= esc($submission['office_name'] ?? '—') ?></td>
                    <td><?= number_format((int) $submission['row_count']) ?></td>
                    <td><span class="status status-<?= esc($submission['workflow_status']) ?>"><?= esc(ucwords(str_replace('_', ' ', $submission['workflow_status']))) ?></span></td>
                    <td><?= esc($submission['source_name'] ?? '—') ?></td>
                    <td class="right"><a class="table-link" href="<?= site_url('data-forms/review/' . $submission['id']) ?>">Open &rarr;</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
