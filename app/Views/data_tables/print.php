<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($submission['form_code'] . ' · ' . $submission['form_title']) ?></title>
    <style>
        :root { --ink:#0f172a; --muted:#5b6b78; --line:#b9c6d1; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 18px; color: var(--ink); font-family: "Source Sans Pro", Arial, sans-serif; font-size: 11px; line-height: 1.4; background: #fff; }
        .print-toolbar { display: flex; gap: 8px; justify-content: flex-end; margin-bottom: 14px; }
        .print-toolbar button, .print-toolbar a { border: 1px solid #b9c6d1; background: #fff; border-radius: 6px; padding: 7px 12px; font: inherit; cursor: pointer; text-decoration: none; color: var(--ink); }
        .print-toolbar .primary { background: #0f766e; border-color: #0f766e; color: #fff; }
        .doc-head { text-align: center; border-bottom: 2px solid #7f1d1d; padding-bottom: 10px; margin-bottom: 12px; }
        .doc-head .republic { font-size: 10px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .doc-head h1 { font-size: 15px; margin: 3px 0 1px; }
        .doc-head h2 { font-size: 13px; margin: 2px 0; }
        .source-line { margin: 10px 0 12px; padding: 6px 0; border-bottom: 1px dotted #d4dde5; font-size: 10px; }
        .source-line strong { color: var(--muted); font-weight: 600; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        th, td { border: 1px solid var(--line); padding: 5px 6px; vertical-align: top; text-align: left; }
        thead th { background: #eef2f5; font-size: 10px; text-transform: uppercase; letter-spacing: .03em; }
        tbody tr:nth-child(even) td { background: #fafcfd; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .note { margin-top: 8px; color: var(--muted); font-size: 10px; }
        .signatures { display: flex; gap: 40px; margin-top: 30px; page-break-inside: avoid; }
        .signatures div { flex: 1; border-top: 1px solid var(--ink); padding-top: 4px; font-size: 10px; }
        .signatures span { display: block; color: var(--muted); }
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            body { padding: 0; font-size: 9px; }
            .print-toolbar { display: none; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
<div class="print-toolbar">
    <a href="<?= site_url('data-tables/' . $submission['id']) ?>">Close</a>
    <button type="button" class="primary" onclick="window.print()">Print</button>
</div>

<div class="doc-head">
    <div class="republic">Republic of the Philippines · Provincial Government of Basilan</div>
    <h1>Basilan Provincial Development Data Bank</h1>
    <h2><?= esc($submission['form_title']) ?></h2>
    <div><?= esc($submission['form_code']) ?></div>
</div>

<div class="source-line">
    <strong>Source:</strong> <?= esc($submission['source_name'] ?? '—') ?>
    <?php if (! empty($submission['source_url'])): ?> · <?= esc($submission['source_url']) ?><?php endif ?>
</div>

<table>
    <thead>
    <tr>
        <th style="width:34px">#</th>
        <?php foreach ($columns as $column): ?>
            <th><?= esc($column['heading']) ?><?= $column['unit'] ? ' (' . esc($column['unit']) . ')' : '' ?></th>
        <?php endforeach ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $index => $row): ?>
        <tr>
            <td><?= $index + 1 ?></td>
            <?php foreach ($columns as $column): ?>
                <?php $value = \App\Libraries\Display::formValue($row['values'][$column['column_key']] ?? '', $column); ?>
                <td<?= in_array($column['data_type'], ['NUMBER', 'DECIMAL', 'PERCENT', 'CURRENCY'], true) ? ' class="num"' : '' ?>><?= esc($value !== '' ? $value : '—') ?></td>
            <?php endforeach ?>
        </tr>
    <?php endforeach ?>
    </tbody>
    <?php $totalColumns = \App\Libraries\FormTotals::totalColumns($columns); $totals = \App\Libraries\FormTotals::sums($totalRows ?? $rows, $columns); ?>
    <?php if ($totalColumns): ?>
        <tfoot>
        <tr style="font-weight:700;background:#eef2f5">
            <td><strong>TOTAL</strong></td>
            <?php foreach ($columns as $column): ?>
                <td class="num"><?= isset($totals[$column['column_key']]) ? esc(\App\Libraries\FormTotals::format($totals[$column['column_key']], $column)) : '' ?></td>
            <?php endforeach ?>
        </tr>
        </tfoot>
    <?php endif ?>
</table>



<?php if (! empty($_GET['auto'])): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif ?>
</body>
</html>
