<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Table register with data</title>
    <style>
        :root { --ink:#0f172a; --muted:#5b6b78; --line:#b9c6d1; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; color: var(--ink); font-family: "Source Sans Pro", Arial, sans-serif; font-size: 10px; line-height: 1.35; background: #fff; }
        .toolbar { display: flex; gap: 8px; justify-content: flex-end; margin-bottom: 12px; }
        .toolbar button, .toolbar a { border: 1px solid var(--line); background: #fff; border-radius: 6px; padding: 7px 12px; font: inherit; cursor: pointer; text-decoration: none; color: var(--ink); }
        .toolbar .primary { background: #0f766e; border-color: #0f766e; color: #fff; }
        .doc-head { text-align: center; border-bottom: 2px solid #7f1d1d; padding-bottom: 8px; margin-bottom: 12px; }
        .doc-head .republic { font-size: 9px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .doc-head h1 { font-size: 16px; margin: 3px 0 1px; }
        .doc-head h2 { font-size: 12px; margin: 0; }
        .table-block { page-break-inside: avoid; margin-bottom: 16px; }
        .table-block + .table-block { page-break-before: always; }
        .table-head { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; border-bottom: 1px solid #d7e0e8; padding-bottom: 3px; margin-bottom: 5px; }
        .table-head h3 { font-size: 12px; margin: 0; }
        .table-head .code { font-family: monospace; font-size: 9px; color: var(--muted); }
        .meta { font-size: 9px; color: #475569; margin-bottom: 5px; }
        .meta strong { color: var(--muted); }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid var(--line); padding: 3px 4px; vertical-align: top; text-align: left; }
        thead th { background: #eef2f5; font-size: 8px; text-transform: uppercase; letter-spacing: .02em; }
        tbody tr:nth-child(even) td { background: #fafcfd; }
        .empty-data { border: 1px dashed var(--line); padding: 8px; color: var(--muted); font-style: italic; }
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            body { padding: 0; font-size: 8px; }
            .toolbar { display: none; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="toolbar">
    <a href="<?= site_url('admin/table-report') ?>">Close</a>
    <button type="button" class="primary" onclick="window.print()">Print</button>
</div>

<div class="doc-head">
    <div class="republic">Republic of the Philippines · Provincial Government of Basilan</div>
    <h1>Basilan Provincial Development Data Bank</h1>
    <h2>Data register with data</h2>
    <div>Generated <?= esc($generatedAt) ?></div>
</div>

<?php if (! $tables): ?>
    <p>No table matches the filters.</p>
<?php endif ?>

<?php foreach ($tables as $table): ?>
    <div class="table-block">
        <div class="table-head">
            <h3><?= esc($table['title']) ?></h3>
            <span class="code"><?= esc($table['code']) ?> · <?= esc(ucfirst($table['classification'])) ?></span>
        </div>
        <div class="meta">
            <strong>Department:</strong> <?= esc($table['office_name'] ?: '—') ?>
            · <strong>Sector:</strong> <?= esc($table['sector_name'] ?: '—') ?>
            <?php if (! empty($table['sub_sector_name'])): ?>· <strong>Sub-sector:</strong> <?= esc($table['sub_sector_name']) ?><?php endif ?>
            <?php if (! empty($table['tag_names'])): ?>· <strong>Cross-cutting tags:</strong> <?= esc($table['tag_names']) ?><?php endif ?>
            <?php if ($table['submission']): ?>
                · <strong>Period:</strong> <?= esc($table['submission']['period_label'] ?: '—') ?>
                · <strong>Status:</strong> <?= esc(ucwords(str_replace('_', ' ', $table['submission']['workflow_status']))) ?>
                · <strong>Source:</strong> <?= esc($table['submission']['source_name'] ?: '—') ?>
            <?php endif ?>
        </div>

        <?php if (! $table['submission'] || ! $table['columns']): ?>
            <div class="empty-data">No data entry yet.</div>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th style="width:28px">#</th>
                    <?php if (! empty($table['data_rows'][0]['label'])): ?><th>Row</th><?php endif ?>
                    <?php foreach ($table['columns'] as $column): ?>
                        <th><?= esc($column['heading']) ?><?= $column['unit'] ? ' (' . esc($column['unit']) . ')' : '' ?></th>
                    <?php endforeach ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($table['data_rows'] as $index => $row): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <?php if (! empty($table['data_rows'][0]['label'])): ?><td><?= esc($row['label'] ?: '—') ?></td><?php endif ?>
                        <?php foreach ($table['columns'] as $column): ?>
                            <td><?= esc(\App\Libraries\Display::formValue($row['values'][$column['column_key']] ?? '', $column)) ?></td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
                </tbody>
                <?php $totalColumns = \App\Libraries\FormTotals::totalColumns($table['columns']); $totals = \App\Libraries\FormTotals::sums($table['data_rows'], $table['columns']); ?>
                <?php if ($totalColumns): ?>
                    <tfoot>
                    <tr style="font-weight:700;background:#eef2f5">
                        <td><strong>TOTAL</strong></td>
                        <?php if (! empty($table['data_rows'][0]['label'])): ?><td></td><?php endif ?>
                        <?php foreach ($table['columns'] as $column): ?>
                            <td><?= isset($totals[$column['column_key']]) ? esc(\App\Libraries\FormTotals::format($totals[$column['column_key']], $column)) : '' ?></td>
                        <?php endforeach ?>
                    </tr>
                    </tfoot>
                <?php endif ?>
            </table>
        <?php endif ?>
    </div>
<?php endforeach ?>

<?php if (! empty($projects)): ?>
    <div class="table-block" style="page-break-before:always">
        <div class="table-head"><h3>Projects</h3><span class="code"><?= count($projects) ?> project(s)</span></div>
        <table>
            <thead><tr><th>Project</th><th>Sector</th><th>Department</th><th>City / municipality</th><th>Status</th><th>Funding source</th><th>Approved amount</th><th>Physical</th><th>Financial</th><th>Schedule</th></tr></thead>
            <tbody>
            <?php foreach ($projects as $project): ?>
                <tr>
                    <td><?= esc($project['title']) ?></td>
                    <td><?= esc($project['sector_name'] ?: '—') ?></td>
                    <td><?= esc($project['office_name'] ?: '—') ?></td>
                    <td><?= esc($project['geography_name'] ?: '—') ?></td>
                    <td><?= esc(ucfirst($project['status'])) ?></td>
                    <td><?= esc($project['funding_source'] ?: '—') ?></td>
                    <td><?= $project['approved_amount'] !== null ? 'PHP ' . number_format((float) $project['approved_amount'], 2) : '—' ?></td>
                    <td><?= $project['physical_accomplishment'] !== null ? esc($project['physical_accomplishment']) . '%' : '—' ?></td>
                    <td><?= $project['financial_accomplishment'] !== null ? esc($project['financial_accomplishment']) . '%' : '—' ?></td>
                    <td><?= esc(($project['starts_on'] ?: '—') . ' to ' . ($project['ends_on'] ?: '—')) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
<?php if (! empty($maps)): ?>
    <div class="table-block" style="page-break-before:always">
        <div class="table-head"><h3>Map register</h3><span class="code"><?= count($maps) ?> map(s)</span></div>
        <table>
            <thead><tr><th>Code</th><th>Map</th><th>Type</th><th>Sector</th><th>Sub-sector</th><th>Department</th><th>City / municipality</th><th>Image</th></tr></thead>
            <tbody>
            <?php foreach ($maps as $map): ?>
                <tr>
                    <td><code><?= esc($map['code']) ?></code></td>
                    <td><?= esc($map['title']) ?></td>
                    <td><?= esc($map['map_type'] ? ucwords(str_replace('_', ' ', $map['map_type'])) : '—') ?></td>
                    <td><?= esc($map['sector_name'] ?: '—') ?></td>
                    <td><?= esc($map['sub_sector_name'] ?: '—') ?></td>
                    <td><?= esc($map['office_name'] ?: '—') ?></td>
                    <td><?= esc($map['geography_name'] ?: '—') ?></td>
                    <td><?= $map['image_path'] ? 'Uploaded' : 'Missing' ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>

<?php if (! empty($_GET['auto'])): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif ?>
</body>
</html>
