<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($submission['form_code']) ?> · <?= esc($submission['sector_name'] ?? '') ?></div>
        <h1><?= esc($submission['form_title']) ?></h1>
        <p class="muted"><?= esc($submission['office_name'] ?? '') ?> · <?= esc($submission['period_label'] ?? '') ?> · published</p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('data-tables') ?>">All published tables</a>
        <a class="button secondary" href="<?= site_url('data-tables/' . $submission['id'] . '/download.csv') ?>">Download (CSV)</a>
        <a class="button secondary" href="<?= site_url('data-tables/' . $submission['id'] . '/download.csv?format=xlsx') ?>">Download (Excel)</a>
<a class="button secondary" href="<?= site_url('data-tables/' . $submission['id'] . '/report.pdf') ?>">Download (PDF)</a>
<a class="button secondary" href="<?= site_url('data-tables/' . $submission['id'] . '/print?auto=1') ?>" target="_blank" rel="noopener">Print</a>
    </div>
</div>

<style>section.panel + section.panel{margin-top:24px}</style>
<section class="panel">
    <ul class="simple-list">
        <li><strong>Classification</strong><span><?= esc(ucfirst($submission['classification'])) ?></span></li>
        <li><strong>Source</strong><span><?= esc($submission['source_name'] ?? '—') ?><?php if (! empty($submission['source_url'])): ?> · <a href="<?= esc($submission['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Open</a><?php endif ?></span></li>
        <?php if (! empty($submission['notes'])): ?><li><strong>Notes</strong><span><?= esc($submission['notes']) ?></span></li><?php endif ?>
        <li><strong>Rows</strong><span><?= number_format((int) $rowCount) ?></span></li>
        <li><strong>Published</strong><span><?= esc($submission['published_at'] ?? '') ?></span></li>
        <li><strong>Version</strong><span><?= (int) $submission['version_no'] ?></span></li>
    </ul>
</section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Data</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><?php foreach ($columns as $column): ?><th><?= esc($column['heading']) ?><?= $column['unit'] ? ' (' . esc($column['unit']) . ')' : '' ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr><?php foreach ($columns as $column): ?><td><?= esc(\App\Libraries\Display::formValue($row['values'][$column['column_key']] ?? '', $column)) ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            </tbody>
            <?php $totalColumns = \App\Libraries\FormTotals::totalColumns($columns); $totals = \App\Libraries\FormTotals::sums($totalRows ?? $rows, $columns); ?>
            <?php if ($totalColumns): ?>
                <tfoot>
                <tr style="font-weight:700;background:#eef2f5">
                    <td><strong>TOTAL</strong><?php if (isset($totals[$columns[0]['column_key']])): ?> <?= esc(\App\Libraries\FormTotals::format($totals[$columns[0]['column_key']], $columns[0])) ?><?php endif ?></td>
                    <?php foreach (array_slice($columns, 1) as $column): ?>
                        <td><?= isset($totals[$column['column_key']]) ? esc(\App\Libraries\FormTotals::format($totals[$column['column_key']], $column)) : '' ?></td>
                    <?php endforeach ?>
                </tr>
                </tfoot>
            <?php endif ?>
        </table>
    </div>
    <?php if ($rowCount > count($rows)): ?>
        <p class="muted small-note" style="padding:8px 20px 18px;">Showing the first <?= number_format(count($rows)) ?> of <?= number_format($rowCount) ?> rows.</p>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
