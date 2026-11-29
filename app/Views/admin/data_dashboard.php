<?php
$tableLabels = array_column($tableSectors, 'label');
$tableData = array_map('intval', array_column($tableSectors, 'total'));
$mapLabels = array_column($mapSectors, 'label');
$mapData = array_map('intval', array_column($mapSectors, 'total'));
$statusLabels = array_map(static fn ($status) => ucwords(str_replace('_', ' ', $status)), array_keys($statusChart));
$statusData = array_values($statusChart);
$mapImageData = [(int) $counts['maps_with_image'], (int) $counts['maps'] - (int) $counts['maps_with_image']];
?>
<?php
$tableTotal = max(1, (int) $counts['tables']);
$tablesSubmitted = count(array_filter($forms, static fn ($form) => (int) $form['submissions'] > 0));
$tablesPublished = count(array_filter($forms, static fn ($form) => ($form['last_status'] ?? '') === 'published'));
$mapTotal = max(1, (int) $counts['maps']);
$pct = static fn (int $part, int $total): int => $total > 0 ? (int) round($part / $total * 100) : 0;
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA OVERSIGHT</div>
        <h1>Data dashboard</h1>
        <p class="muted">Coverage of every data table and map in the register: submissions, rows collected and map images.</p>
    </div>
    <a class="button secondary" href="<?= site_url('admin/data-forms') ?>">Open table register</a>
</div>

<section class="panel">
    <form method="get" action="<?= site_url('data-dashboard') ?>" class="form-actions" style="justify-content:flex-start;margin:0">
        <label style="max-width:360px;">Cross-cutting tag
            <select name="tag_id">
                <option value="">All tables</option>
                <?php foreach ($tags as $tag): ?><option value="<?= (int) $tag['id'] ?>" <?= (int) $tagId === (int) $tag['id'] ? 'selected' : '' ?>><?= esc($tag['name']) ?></option><?php endforeach ?>
            </select>
        </label>
        <button class="button secondary">Apply</button>
        <?php if ($tagId > 0): ?><a class="button secondary compact" href="<?= site_url('data-dashboard') ?>">Clear</a><?php endif ?>
    </form>
    <?php if ($tagId > 0): ?><p class="muted small-note" style="padding:10px 20px 0;">Tables and table charts are filtered by this tag. Maps are not tagged and remain unfiltered.</p><?php endif ?>
</section>

<section class="metric-grid">
    <article class="metric"><span>Data tables</span><strong><?= number_format($counts['tables']) ?></strong><small>Registered forms</small></article>
    <article class="metric"><span>Table submissions</span><strong><?= number_format($counts['submissions']) ?></strong><small>All workflow states</small></article>
    <article class="metric"><span>Rows collected</span><strong><?= number_format($counts['rows']) ?></strong><small>Across every submission</small></article>
    <article class="metric"><span>Published submissions</span><strong><?= number_format($counts['published']) ?></strong><small>Ready for use</small></article>
    <article class="metric"><span>Maps</span><strong><?= number_format($counts['maps']) ?></strong><small>PDPFP/PDIP register</small></article>
    <article class="metric"><span>Maps with image</span><strong><?= number_format($counts['maps_with_image']) ?></strong><small><?= number_format($counts['maps'] - $counts['maps_with_image']) ?> still to upload</small></article>
</section>

<section class="panel" style="margin-top:24px">
    <h2>Progress</h2>
    <div class="progress-list">
        <div class="progress-row">
            <div class="progress-head"><span>Tables with at least one submission</span><span><?= number_format($tablesSubmitted) ?> of <?= number_format($counts['tables']) ?> · <?= $pct($tablesSubmitted, (int) $counts['tables']) ?>%</span></div>
            <div class="progress-track"><span class="progress-fill" style="width:<?= $pct($tablesSubmitted, (int) $counts['tables']) ?>%"></span></div>
        </div>
        <div class="progress-row">
            <div class="progress-head"><span>Tables with a published submission</span><span><?= number_format($tablesPublished) ?> of <?= number_format($counts['tables']) ?> · <?= $pct($tablesPublished, (int) $counts['tables']) ?>%</span></div>
            <div class="progress-track"><span class="progress-fill blue" style="width:<?= $pct($tablesPublished, (int) $counts['tables']) ?>%"></span></div>
        </div>
        <div class="progress-row">
            <div class="progress-head"><span>Map images uploaded</span><span><?= number_format($counts['maps_with_image']) ?> of <?= number_format($counts['maps']) ?> · <?= $pct((int) $counts['maps_with_image'], (int) $counts['maps']) ?>%</span></div>
            <div class="progress-track"><span class="progress-fill amber" style="width:<?= $pct((int) $counts['maps_with_image'], (int) $counts['maps']) ?>%"></span></div>
        </div>
    </div>
</section>
<section class="panel" style="margin:22px 0">
    <h2>Chart a data table</h2>
    <p class="muted">Choose a published table and a numeric question. The chart uses the values entered in its rows.</p>
    <div class="chart-picker">
        <label>Data table
            <select id="chart-form">
                <?php foreach ($chartTables as $table): ?>
                    <option value="<?= (int) $table['id'] ?>"><?= esc($table['label']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Numeric question
            <select id="chart-column"></select>
        </label>
    </div>
    <div class="chart-box" style="height:420px"><canvas id="chart-table-data"></canvas></div>
    <p id="chart-table-note" class="muted small-note"></p>
</section>
<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Cross-cutting tags <small><?= count($tagRows) ?></small></h2>
    <p class="muted small-note" style="padding:0 20px 8px;">A cross-sector lens on the indicator catalog. Select a tag on Indicator data to see its values.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Tag</th><th>Code</th><th>Indicators</th><th>Observations</th><th>Published</th></tr></thead>
            <tbody>
            <?php if (! $tagRows): ?><tr><td colspan="5" class="empty">No cross-cutting tags yet.</td></tr><?php endif ?>
            <?php foreach ($tagRows as $tag): ?>
                <tr>
                    <td><a class="table-link" href="<?= site_url('indicator-data?tag_id=' . (int) $tag['id']) ?>"><?= esc($tag['name']) ?></a></td>
                    <td><code><?= esc($tag['code']) ?></code></td>
                    <td><?= number_format((int) $tag['indicators']) ?></td>
                    <td><?= number_format((int) $tag['observations']) ?></td>
                    <td><?= number_format((int) $tag['published_observations']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<div class="chart-grid">
    <section class="panel">
        <h2>Data tables by sector</h2>
        <div class="chart-box"><canvas id="chart-tables-sector"></canvas></div>
    </section>
    <section class="panel">
        <h2>Table submissions by status</h2>
        <div class="chart-box"><canvas id="chart-submissions-status"></canvas></div>
    </section>
    <section class="panel">
        <h2>Maps by sector</h2>
        <div class="chart-box"><canvas id="chart-maps-sector"></canvas></div>
    </section>
    <section class="panel">
        <h2>Map image coverage</h2>
        <div class="chart-box"><canvas id="chart-map-images"></canvas></div>
    </section>
</div>

<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Submitted tables <small><?= count($submittedTables) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Table</th><th>Office</th><th>Period</th><th>Status</th><th>Rows</th><th>Submitted</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (! $submittedTables): ?>
                <tr><td colspan="7" class="empty">No table has been submitted yet.</td></tr>
            <?php endif ?>
            <?php foreach ($submittedTables as $submission): ?>
                <tr>
                    <td><code><?= esc($submission['code']) ?></code><small><?= esc($submission['title']) ?></small></td>
                    <td><?= esc($submission['office_name'] ?: '—') ?></td>
                    <td><?= esc($submission['period_label'] ?: '—') ?></td>
                    <td><?= esc(ucwords(str_replace('_', ' ', $submission['workflow_status']))) ?></td>
                    <td><?= number_format((int) $submission['rows_count']) ?></td>
                    <td><?= esc($submission['submitted_at'] ?: '—') ?></td>
                    <td><a class="table-link" href="<?= site_url('data-forms/review/' . $submission['id']) ?>">Open</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Registered data tables <small><?= count($forms) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Code</th><th>Table</th><th>Sector</th><th>Submissions</th><th>Rows</th><th>Latest status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (! $forms): ?>
                <tr><td colspan="7" class="empty">No data table has been registered yet.</td></tr>
            <?php endif ?>
            <?php foreach ($forms as $form): ?>
                <tr>
                    <td><code><?= esc($form['code']) ?></code></td>
                    <td><?= esc($form['title']) ?></td>
                    <td><?= esc($form['sector_name']) ?></td>
                    <td><?= number_format((int) $form['submissions']) ?></td>
                    <td><?= number_format((int) $form['rows_count']) ?></td>
                    <td><?= esc($form['last_status'] ? ucwords(str_replace('_', ' ', $form['last_status'])) : 'No submission') ?></td>
                    <td><a class="table-link" href="<?= site_url('admin/data-forms/' . $form['id'] . '/edit') ?>">Edit</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<?php $mapImagesAvailable = array_values(array_filter($maps, static fn ($map) => ! empty($map['image_path']))); ?>
<section class="panel" style="margin-top:24px">
    <h2>Map register images <small><?= count($mapImagesAvailable) ?> uploaded</small></h2>
    <?php if (! $mapImagesAvailable): ?>
        <p class="muted">No map image has been uploaded yet. Use Edit in the map register below to add one.</p>
    <?php else: ?>
        <div class="map-gallery">
            <?php foreach ($mapImagesAvailable as $map): ?>
                <a class="map-gallery-item" href="<?= site_url('admin/maps?edit=' . $map['id']) ?>">
                    <img src="<?= site_url('admin/maps/' . $map['id'] . '/image') ?>" alt="<?= esc($map['title']) ?>">
                    <strong><?= esc($map['code']) ?></strong>
                    <span><?= esc($map['title']) ?></span>
                </a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Registered maps <small><?= count($maps) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Code</th><th>Map</th><th>Type</th><th>Sector</th><th>Image</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (! $maps): ?>
                <tr><td colspan="7" class="empty">No map has been added yet.</td></tr>
            <?php endif ?>
            <?php foreach ($maps as $map): ?>
                <tr>
                    <td><code><?= esc($map['code']) ?></code></td>
                    <td><?= esc($map['title']) ?></td>
                    <td><?= esc($map['map_type'] ? ucwords(str_replace('_', ' ', $map['map_type'])) : '—') ?></td>
                    <td><?= esc($map['sector_name']) ?></td>
                    <td><?= $map['image_path'] ? 'Uploaded' : 'Missing' ?></td>
                    <td><?= $map['is_active'] ? 'Active' : 'Inactive' ?></td>
                    <td><a class="table-link" href="<?= site_url('admin/maps?edit=' . $map['id']) ?>">Edit</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<style>
    .chart-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .chart-grid .panel{margin:0}
    .chart-box{position:relative;height:300px;margin-top:10px}
    .chart-picker{display:flex;gap:14px;flex-wrap:wrap;margin:12px 0}
    .chart-picker label{display:flex;flex-direction:column;gap:5px;min-width:300px;font-size:12px;font-weight:650;color:#354a59}
    .chart-picker select{padding:10px 12px}
    .progress-list{display:grid;gap:16px;margin-top:12px}
    .progress-row{display:grid;gap:6px}
    .progress-head{display:flex;justify-content:space-between;gap:12px;font-size:13px;color:#354a59}
    .progress-track{height:10px;background:#e2e8f0;border-radius:999px;overflow:hidden}
    .progress-fill{display:block;height:100%;background:#0f766e;border-radius:999px}
    .progress-fill.blue{background:#1d4ed8}
    .progress-fill.amber{background:#b45309}
    .map-gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin-top:12px}
    .map-gallery-item{display:block;border:1px solid var(--line);border-radius:8px;padding:8px;text-decoration:none;color:var(--ink);background:#fff}
    .map-gallery-item img{width:100%;height:110px;object-fit:cover;border-radius:5px;display:block;margin-bottom:6px}
    .map-gallery-item strong{font-size:12px;display:block}
    .map-gallery-item span{font-size:12px;color:#64748b;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    @media(max-width:900px){.chart-grid{grid-template-columns:1fr}}
</style>

<script src="<?= base_url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
<script>
(function () {
    const tablesBySector = <?= json_encode(['labels' => $tableLabels, 'data' => $tableData], JSON_UNESCAPED_UNICODE) ?>;
    const mapsBySector = <?= json_encode(['labels' => $mapLabels, 'data' => $mapData], JSON_UNESCAPED_UNICODE) ?>;
    const submissionStatus = <?= json_encode(['labels' => $statusLabels, 'data' => $statusData], JSON_UNESCAPED_UNICODE) ?>;
    const mapImages = <?= json_encode(['labels' => ['Image uploaded', 'Still to upload'], 'data' => $mapImageData], JSON_UNESCAPED_UNICODE) ?>;

    const teal = '#0f766e';
    const palette = ['#0f766e', '#1d4ed8', '#b45309', '#7c3aed', '#b91c1c', '#64748b', '#0e7490'];

    new Chart(document.getElementById('chart-tables-sector'), {
        type: 'bar',
        data: {
            labels: tablesBySector.labels,
            datasets: [{ data: tablesBySector.data, backgroundColor: teal, borderRadius: 4 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    new Chart(document.getElementById('chart-submissions-status'), {
        type: 'doughnut',
        data: {
            labels: submissionStatus.labels,
            datasets: [{ data: submissionStatus.data, backgroundColor: palette, borderWidth: 1 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    new Chart(document.getElementById('chart-maps-sector'), {
        type: 'bar',
        data: {
            labels: mapsBySector.labels,
            datasets: [{ data: mapsBySector.data, backgroundColor: '#1d4ed8', borderRadius: 4 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    new Chart(document.getElementById('chart-map-images'), {
        type: 'doughnut',
        data: {
            labels: mapImages.labels,
            datasets: [{ data: mapImages.data, backgroundColor: ['#0f766e', '#cbd5e1'], borderWidth: 1 }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
})();
</script>

<script>
(function () {
    const chartTables = <?= json_encode($chartTables, JSON_UNESCAPED_UNICODE) ?>;
    const initialChart = <?= json_encode($initialChart, JSON_UNESCAPED_UNICODE) ?>;
    const formSelect = document.getElementById('chart-form');
    const columnSelect = document.getElementById('chart-column');
    const note = document.getElementById('chart-table-note');
    let tableChart = null;

    function fillColumns(formId, selected) {
        const table = chartTables.find(function (item) { return String(item.id) === String(formId); });
        columnSelect.innerHTML = '';
        if (!table) return;
        table.columns.forEach(function (column) {
            const option = document.createElement('option');
            option.value = column.key;
            option.textContent = column.label;
            if (selected && selected === column.key) option.selected = true;
            columnSelect.appendChild(option);
        });
    }

    function renderTableChart(payload) {
        if (tableChart) { tableChart.destroy(); tableChart = null; }
        note.textContent = payload.note || '';
        if (!payload.values || payload.values.length === 0) return;
        tableChart = new Chart(document.getElementById('chart-table-data'), {
            type: 'bar',
            data: {
                labels: payload.labels,
                datasets: [{ data: payload.values, backgroundColor: '#0f766e', borderRadius: 4 }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return new Intl.NumberFormat().format(ctx.parsed.x) + (payload.unit ? ' ' + payload.unit : '');
                            }
                        }
                    }
                },
                scales: { x: { beginAtZero: true } }
            }
        });
    }

    async function loadChart() {
        if (!formSelect.value) return;
        const url = <?= json_encode(site_url('data-dashboard/chart')) ?>
            + '?form_id=' + encodeURIComponent(formSelect.value)
            + '&column=' + encodeURIComponent(columnSelect.value);
        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!response.ok) { note.textContent = 'The chart data could not be loaded.'; return; }
        renderTableChart(await response.json());
    }

    if (chartTables.length) {
        const first = initialChart.form_id || chartTables[0].id;
        formSelect.value = String(first);
        fillColumns(first, initialChart.column_key || '');
        renderTableChart(initialChart);
        formSelect.addEventListener('change', function () {
            fillColumns(formSelect.value);
            loadChart();
        });
        columnSelect.addEventListener('change', loadChart);
    } else {
        formSelect.disabled = true;
        columnSelect.disabled = true;
        note.textContent = 'No data table has a published submission yet.';
    }
})();
</script>
<?= $this->endSection() ?>
