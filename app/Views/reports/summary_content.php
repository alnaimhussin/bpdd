<div class="summary-report">
    <div class="summary-brand">Provincial Government of Basilan · Basilan Provincial Development Data Bank</div>
    <h1>Summary report</h1>
    <p class="summary-sub">Data tables, submissions, rows and maps as of <?= esc($generatedAt) ?><?php if (! empty($selectedTag)): ?> · Cross-cutting tag: <strong><?= esc($selectedTag) ?></strong><?php endif ?></p>
    <?php if (! empty($selectedTag)): ?><p class="summary-note">Tables and indicators are filtered by this tag. Maps are not tagged.</p><?php endif ?>

    <div class="summary-metrics">
        <div><span>Data tables</span><strong><?= number_format($counts['tables']) ?></strong></div>
        <div><span>Submissions</span><strong><?= number_format($counts['submissions']) ?></strong></div>
        <div><span>Published</span><strong><?= number_format($counts['published']) ?></strong></div>
        <div><span>Rows collected</span><strong><?= number_format($counts['rows']) ?></strong></div>
        <div><span>Maps</span><strong><?= number_format($counts['maps']) ?></strong></div>
        <div><span>Map images</span><strong><?= number_format($counts['maps_with_image']) ?></strong></div>
        <div><span>Indicators</span><strong><?= number_format($counts['indicators']) ?></strong></div>
        <div><span>Observations</span><strong><?= number_format($counts['observations']) ?></strong></div>
    </div>

    <h2>Indicators by sector</h2>
    <table class="summary-table">
        <thead><tr><th>Sector</th><th>Indicators</th><th>Active</th><th>Observations</th><th>Published observations</th></tr></thead>
        <tbody>
        <?php foreach ($indicatorSectors as $sector): ?>
            <tr><td><?= esc($sector['sector']) ?></td><td><?= number_format((int) $sector['indicators']) ?></td><td><?= number_format((int) $sector['active_indicators']) ?></td><td><?= number_format((int) $sector['observations']) ?></td><td><?= number_format((int) $sector['published_observations']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>
    <h2>Data tables by sector</h2>
    <table class="summary-table">
        <thead><tr><th>Sector</th><th>Tables</th><th>With submissions</th><th>Submissions</th><th>Rows</th></tr></thead>
        <tbody>
        <?php foreach ($tableSectors as $sector): ?>
            <tr><td><?= esc($sector['sector']) ?></td><td><?= number_format($sector['tables']) ?></td><td><?= number_format($sector['with_submissions']) ?></td><td><?= number_format($sector['submissions']) ?></td><td><?= number_format($sector['rows']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <h2>Cross-cutting tags</h2>
    <table class="summary-table">
        <thead><tr><th>Tag</th><th>Indicators</th><th>Observations</th><th>Published observations</th></tr></thead>
        <tbody>
        <?php foreach ($tagRows as $tag): ?>
            <tr><td><?= esc($tag['name']) ?> <small><?= esc($tag['code']) ?></small></td><td><?= number_format((int) $tag['indicators']) ?></td><td><?= number_format((int) $tag['observations']) ?></td><td><?= number_format((int) $tag['published_observations']) ?></td></tr>
        <?php endforeach ?>
        <?php if (! $tagRows): ?><tr><td colspan="4">No cross-cutting tags yet.</td></tr><?php endif ?>
        </tbody>
    </table>
    <h2>Maps by sector</h2>
    <table class="summary-table">
        <thead><tr><th>Sector</th><th>Maps</th><th>Images uploaded</th></tr></thead>
        <tbody>
        <?php foreach ($mapSectors as $sector): ?>
            <tr><td><?= esc($sector['sector']) ?></td><td><?= number_format($sector['maps']) ?></td><td><?= number_format($sector['images']) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <h2>Maps by type</h2>
    <table class="summary-table">
        <thead><tr><th>Type</th><th>Maps</th></tr></thead>
        <tbody>
        <?php foreach ($mapTypes as $type => $total): ?>
            <tr><td><?= esc($type) ?></td><td><?= number_format($total) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <h2>Submissions by status</h2>
    <table class="summary-table">
        <thead><tr><th>Status</th><th>Submissions</th></tr></thead>
        <tbody>
        <?php foreach ($statusRows as $status => $total): ?>
            <tr><td><?= esc(ucwords(str_replace('_', ' ', $status))) ?></td><td><?= number_format($total) ?></td></tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <p class="summary-note">Figures are counts from the live BPDD database. Only published submissions are official records.</p>
</div>

<style>
    .summary-report { color: #172b3a; font-family: "Source Sans Pro", Arial, sans-serif; font-size: 12px; }
    .summary-brand { color: #991b1b; font-size: 9px; letter-spacing: .08em; text-transform: uppercase; }
    .summary-report h1 { font-size: 22px; margin: 4px 0 2px; }
    .summary-report h2 { font-size: 13px; margin: 18px 0 6px; color: #0f172a; }
    .summary-sub { color: #64748b; margin: 0 0 14px; font-size: 11px; }
    .summary-metrics { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 12px 0 4px; }
    .summary-metrics div { border: 1px solid #dbe5ec; border-radius: 6px; padding: 8px 10px; background: #f8fafc; }
    .summary-metrics span { display: block; color: #64748b; font-size: 9px; text-transform: uppercase; letter-spacing: .04em; }
    .summary-metrics strong { font-size: 18px; }
    .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    .summary-table th, .summary-table td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
    .summary-table th { background: #eef2f5; font-size: 10px; text-transform: uppercase; letter-spacing: .03em; }
    .summary-table td:not(:first-child), .summary-table th:not(:first-child) { text-align: right; }
    .summary-note { margin-top: 14px; color: #64748b; font-size: 9px; }
    @media print {
        .summary-report { font-size: 10px; }
        .summary-report h2 { margin-top: 12px; }
        .summary-metrics { grid-template-columns: repeat(4, 1fr); }
    }
</style>
