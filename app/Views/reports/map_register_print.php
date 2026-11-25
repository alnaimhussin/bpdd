<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Map register</title>
    <style>
        :root { --ink:#0f172a; --muted:#5b6b78; --line:#b9c6d1; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 16px; color: var(--ink); font-family: "Source Sans Pro", Arial, sans-serif; font-size: 10px; background: #fff; }
        .toolbar { display: flex; gap: 8px; justify-content: flex-end; margin-bottom: 12px; }
        .toolbar button, .toolbar a { border: 1px solid var(--line); background: #fff; border-radius: 6px; padding: 7px 12px; font: inherit; cursor: pointer; text-decoration: none; color: var(--ink); }
        .toolbar .primary { background: #0f766e; border-color: #0f766e; color: #fff; }
        .doc-head { text-align: center; border-bottom: 2px solid #7f1d1d; padding-bottom: 8px; margin-bottom: 12px; }
        .doc-head .republic { font-size: 9px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .doc-head h1 { font-size: 16px; margin: 3px 0 1px; }
        .doc-head h2 { font-size: 12px; margin: 0; }
        .map-card { page-break-after: always; page-break-inside: avoid; }
        .map-card:last-child { page-break-after: auto; }
        .map-card h3 { font-size: 13px; margin: 0 0 2px; }
        .map-code { font-family: monospace; color: var(--muted); font-size: 9px; margin-bottom: 4px; }
        .map-meta { font-size: 9px; color: #475569; margin-bottom: 6px; }
        .map-meta strong { color: var(--muted); }
        .map-image { width: 100%; max-height: 165mm; object-fit: contain; border: 1px solid var(--line); background: #f8fafc; display: block; }
        .no-image { border: 1px dashed var(--line); padding: 30px; text-align: center; color: var(--muted); font-style: italic; }
        .source { margin-top: 4px; font-size: 9px; color: var(--muted); }
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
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
    <h2>Map register</h2>
    <div>Generated <?= esc($generatedAt) ?> · <?= count($maps) ?> map(s)</div>
</div>

<?php if (! $maps): ?>
    <p>No map matches the filters.</p>
<?php endif ?>

<?php foreach ($maps as $map): ?>
    <div class="map-card">
        <h3><?= esc($map['title']) ?></h3>
        <div class="map-code"><?= esc($map['code']) ?> · <?= esc($map['map_type'] ? ucwords(str_replace('_', ' ', $map['map_type'])) : 'Unspecified') ?></div>
        <div class="map-meta">
            <strong>Sector:</strong> <?= esc($map['sector_name'] ?: '—') ?>
            · <strong>Sub-sector:</strong> <?= esc($map['sub_sector_name'] ?: '—') ?>
            · <strong>Department:</strong> <?= esc($map['office_name'] ?: '—') ?>
            · <strong>City / municipality:</strong> <?= esc($map['geography_name'] ?: '—') ?>
        </div>
        <?php if (! empty($map['image_path'])): ?>
            <img class="map-image" src="<?= site_url('admin/maps/' . $map['id'] . '/image') ?>" alt="<?= esc($map['title']) ?>">
        <?php else: ?>
            <div class="no-image">No map image uploaded.</div>
        <?php endif ?>
    </div>
<?php endforeach ?>

<?php if (! empty($_GET['auto'])): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif ?>
</body>
</html>
