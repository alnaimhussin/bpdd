<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #172b3a; }
        .brand { font-size: 8px; letter-spacing: 1px; color: #991b1b; text-transform: uppercase; }
        h1 { font-size: 17px; margin: 4px 0 2px; }
        .sub { color: #637484; font-size: 10px; margin-bottom: 10px; }
        .source { margin: 0 0 12px; padding: 5px 0; border-bottom: 1px solid #e2e8ee; color: #334155; }
        .source strong { color: #637484; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f1f5f9; text-align: left; padding: 5px; border: 1px solid #d7e0e8; }
        table.data td { padding: 5px; border: 1px solid #e2e8ee; }
        .footer { margin-top: 14px; font-size: 8px; color: #637484; }
    </style>
</head>
<body>
    <div class="brand">Provincial Government of Basilan &middot; BPDD</div>
    <h1><?= esc($submission['form_title']) ?></h1>
    <div class="sub"><?= esc($submission['form_code']) ?></div>

    <p class="source"><strong>Source:</strong> <?= esc($submission['source_name'] ?? '—') ?><?php if (! empty($submission['source_url'])): ?> &middot; <?= esc($submission['source_url']) ?><?php endif ?></p>

    <table class="data">
        <thead><tr><?php foreach ($columns as $column): ?><th><?= esc($column['heading']) ?><?= $column['unit'] ? ' (' . esc($column['unit']) . ')' : '' ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr><?php foreach ($columns as $column): ?><td><?= esc(\App\Libraries\Display::formValue($row['values'][$column['column_key']] ?? '', $column)) ?></td><?php endforeach ?></tr>
        <?php endforeach ?>
        </tbody>
    </table>


</body>
</html>
