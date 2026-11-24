<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #172b3a; }
        .brand { font-size: 8px; letter-spacing: 1px; color: #991b1b; text-transform: uppercase; }
        h1 { font-size: 17px; margin: 4px 0 2px; }
        .sub { color: #637484; font-size: 10px; margin-bottom: 12px; }
        .value { font-size: 24px; margin: 6px 0 2px; }
        .state { color: #637484; }
        table.meta { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.meta td { padding: 4px 6px; border-bottom: 1px solid #e2e8ee; vertical-align: top; }
        table.meta td.label { width: 24%; color: #637484; }
        .footer { margin-top: 16px; font-size: 8px; color: #637484; }
    </style>
</head>
<body>
    <div class="brand">Provincial Government of Basilan &middot; BPDD</div>
    <h1><?= esc($row['indicator_name']) ?></h1>
    <div class="sub"><?= esc($row['indicator_code']) ?> &middot; <?= esc($row['sector_name']) ?> &middot; <?= esc($row['period_label']) ?></div>

    <div class="value">
        <?php if ($row['numeric_value'] === null): ?>
            <?= esc(ucwords(str_replace('_', ' ', $row['value_state']))) ?>
        <?php else: ?>
            <?= esc(\App\Libraries\Display::number($row['numeric_value'], (string) $row['unit']) . ' ' . $row['unit']) ?>
        <?php endif ?>
    </div>
    <div class="state"><?= esc(ucwords(str_replace('_', ' ', $row['workflow_status']))) ?> &middot; <?= esc(ucfirst($row['classification'])) ?></div>

    <table class="meta">
        <tr><td class="label">Geography</td><td><?= esc($row['geography']) ?></td></tr>
        <tr><td class="label">Reporting period</td><td><?= esc($row['period_label']) ?></td></tr>
        <tr><td class="label">Observation date</td><td><?= esc($row['observed_on'] ?: 'Not supplied') ?></td></tr>
        <tr><td class="label">Submitting office</td><td><?= esc($row['office_name']) ?></td></tr>
        <tr><td class="label">Definition</td><td><?= esc($row['definition']) ?></td></tr>
        <tr><td class="label">Computation</td><td><?= esc($row['computation_method'] ?: 'Not specified') ?></td></tr>
        <tr><td class="label">Source</td><td><?= esc($row['source_name']) ?> &middot; <?= esc(ucfirst($row['source_method'])) ?><?php if (! empty($row['source_url'])): ?><br><?= esc($row['source_url']) ?><?php endif ?></td></tr>
        <tr><td class="label">Quality note</td><td><?= esc($row['quality_note'] ?: 'No note supplied') ?></td></tr>
        <tr><td class="label">Received</td><td><?= esc($row['received_at'] ?: '—') ?></td></tr>
    </table>

    <p class="footer">Generated <?= date('Y-m-d H:i') ?> from the Basilan Provincial Development Data Bank. Values are official only when validated and published.</p>
</body>
</html>
