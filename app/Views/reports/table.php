<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #172b3a; }
        .brand { font-size: 8px; letter-spacing: 1px; color: #991b1b; text-transform: uppercase; }
        h1 { font-size: 17px; margin: 4px 0 2px; }
        .sub { color: #637484; font-size: 10px; margin-bottom: 10px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 3px 6px; border-bottom: 1px solid #e2e8ee; vertical-align: top; }
        .meta td.label { width: 22%; color: #637484; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f1f5f9; text-align: left; padding: 5px; border: 1px solid #d7e0e8; }
        table.data td { padding: 5px; border: 1px solid #e2e8ee; }
        .footer { margin-top: 14px; font-size: 8px; color: #637484; }
    </style>
</head>
<body>
    <div class="brand">Provincial Government of Basilan &middot; BPDD</div>
    <h1><?= esc($submission['form_title']) ?></h1>
    <div class="sub"><?= esc($submission['form_code']) ?> &middot; <?= esc($submission['sector_name'] ?? '') ?> &middot; <?= esc($submission['period_label'] ?? '') ?></div>

    <table class="meta">
        <tr><td class="label">Submitting office</td><td><?= esc($submission['office_name'] ?? '—') ?></td></tr>
        <tr><td class="label">Classification</td><td><?= esc(ucfirst($submission['classification'])) ?></td></tr>
        <tr><td class="label">Rows</td><td><?= number_format((int) $rowCount) ?></td></tr>
        <tr><td class="label">Source</td><td><?= esc($submission['source_name'] ?? '—') ?><?php if (! empty($submission['source_url'])): ?> &middot; <?= esc($submission['source_url']) ?><?php endif ?></td></tr>
        <?php if (! empty($submission['notes'])): ?><tr><td class="label">Notes</td><td><?= esc($submission['notes']) ?></td></tr><?php endif ?>
        <tr><td class="label">Published</td><td><?= esc($submission['published_at'] ?? '—') ?></td></tr>
    </table>

    <table class="data">
        <thead><tr><?php foreach ($columns as $column): ?><th><?= esc($column['heading']) ?><?= $column['unit'] ? ' (' . esc($column['unit']) . ')' : '' ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr><?php foreach ($columns as $column): ?><td><?= esc((string) ($row['values'][$column['column_key']] ?? '')) ?></td><?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <?php if ($rowCount > count($rows)): ?>
        <p class="footer">Showing the first <?= number_format(count($rows)) ?> of <?= number_format($rowCount) ?> rows. Download the CSV for the full table.</p>
    <?php endif ?>
    <p class="footer">Generated <?= date('Y-m-d H:i') ?> from the Basilan Provincial Development Data Bank. Figures are official only when published and source-attributed.</p>
</body>
</html>
