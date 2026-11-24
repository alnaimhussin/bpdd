<?php
$tableLabels = array_column($tableSectors, 'label');
$tableData = array_map('intval', array_column($tableSectors, 'total'));
$mapLabels = array_column($mapSectors, 'label');
$mapData = array_map('intval', array_column($mapSectors, 'total'));
$statusLabels = array_map(static fn ($status) => ucwords(str_replace('_', ' ', $status)), array_keys($statusChart));
$statusData = array_values($statusChart);
$mapImageData = [(int) $counts['maps_with_image'], (int) $counts['maps'] - (int) $counts['maps_with_image']];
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

<section class="metric-grid">
    <article class="metric"><span>Data tables</span><strong><?= number_format($counts['tables']) ?></strong><small>Registered forms</small></article>
    <article class="metric"><span>Table submissions</span><strong><?= number_format($counts['submissions']) ?></strong><small>All workflow states</small></article>
    <article class="metric"><span>Rows collected</span><strong><?= number_format($counts['rows']) ?></strong><small>Across every submission</small></article>
    <article class="metric"><span>Published submissions</span><strong><?= number_format($counts['published']) ?></strong><small>Ready for use</small></article>
    <article class="metric"><span>Maps</span><strong><?= number_format($counts['maps']) ?></strong><small>PDPFP/PDIP register</small></article>
    <article class="metric"><span>Maps with image</span><strong><?= number_format($counts['maps_with_image']) ?></strong><small><?= number_format($counts['maps'] - $counts['maps_with_image']) ?> still to upload</small></article>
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
    <h2 style="padding:18px 20px 8px;">Data tables <small><?= count($forms) ?></small></h2>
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

<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Maps <small><?= count($maps) ?></small></h2>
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
<?= $this->endSection() ?>
