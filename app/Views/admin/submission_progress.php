<?php
$statusLabels = array_map(static fn ($status) => ucwords(str_replace('_', ' ', $status)), array_keys($statusChart));
$statusData = array_values($statusChart);
$officeLabels = array_column($officeChart, 'label');
$officeData = array_map('intval', array_column($officeChart, 'total'));
$query = http_build_query(array_filter($filters, static fn ($value) => $value !== '' && $value !== 0));
?>
<?php
$statusTotal = array_sum($statusChart);
$workflowSegments = [
    ['key' => 'published', 'label' => 'Published', 'color' => '#0f766e'],
    ['key' => 'validated', 'label' => 'Validated', 'color' => '#1d4ed8'],
    ['key' => 'submitted', 'label' => 'Submitted', 'color' => '#b45309'],
    ['key' => 'returned_for_correction', 'label' => 'Returned', 'color' => '#7c3aed'],
    ['key' => 'draft', 'label' => 'Draft', 'color' => '#94a3b8'],
];
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">REVIEWS AND APPROVALS</div>
        <h1>Submission progress</h1>
        <p class="muted">Every data-table submission, its office and period, and where it sits in the review workflow.</p>
    </div>
    <a class="button secondary" href="<?= site_url('submission-progress.csv' . ($query !== '' ? '?' . $query : '')) ?>">Export CSV</a>
</div>

<section class="metric-grid">
    <article class="metric"><span>All submissions</span><strong><?= number_format($counts['submissions']) ?></strong><small>Every workflow state</small></article>
    <article class="metric"><span>Submitted</span><strong><?= number_format($counts['submitted']) ?></strong><small>Waiting for review</small></article>
    <article class="metric"><span>Validated</span><strong><?= number_format($counts['validated']) ?></strong><small>Ready for approval</small></article>
    <article class="metric"><span>Published</span><strong><?= number_format($counts['published']) ?></strong><small>Official records</small></article>
    <article class="metric"><span>Returned</span><strong><?= number_format($counts['returned']) ?></strong><small>For correction</small></article>
    <article class="metric"><span>Rows in view</span><strong><?= number_format($counts['rows']) ?></strong><small>Matched submissions</small></article>
</section>

<section class="panel" style="margin-top:24px">
    <h2>Workflow progress</h2>
    <?php if ($statusTotal > 0): ?>
        <div class="workflow-bar">
            <?php foreach ($workflowSegments as $segment): $part = (int) ($statusChart[$segment['key']] ?? 0); ?>
                <?php if ($part > 0): ?><span class="workflow-seg" style="width:<?= round($part / $statusTotal * 100, 2) ?>%;background:<?= $segment['color'] ?>" title="<?= esc($segment['label']) ?>: <?= $part ?>"></span><?php endif ?>
            <?php endforeach ?>
        </div>
        <div class="workflow-legend">
            <?php foreach ($workflowSegments as $segment): ?>
                <span><i style="background:<?= $segment['color'] ?>"></i><?= esc($segment['label']) ?> <?= number_format((int) ($statusChart[$segment['key']] ?? 0)) ?></span>
            <?php endforeach ?>
        </div>
    <?php else: ?>
        <p class="muted">No submission has been recorded yet.</p>
    <?php endif ?>
</section>
<div class="chart-grid">
    <section class="panel">
        <h2>Submissions by status</h2>
        <div class="chart-box"><canvas id="chart-progress-status"></canvas></div>
    </section>
    <section class="panel">
        <h2>Submissions by office</h2>
        <div class="chart-box"><canvas id="chart-progress-office"></canvas></div>
    </section>
</div>

<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">All submissions <small><?= count($rows) ?></small></h2>
    <form method="get" action="<?= site_url('submission-progress') ?>" class="form-actions" style="margin:0 20px 12px;justify-content:flex-start;flex-wrap:wrap">
        <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Table or office" style="max-width:220px">
        <select name="status" style="max-width:200px">
            <option value="">Any status</option>
            <?php foreach ($statuses as $status): ?><option value="<?= esc($status, 'attr') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $status))) ?></option><?php endforeach ?>
        </select>
        <select name="office_id" style="max-width:250px">
            <option value="">Any office</option>
            <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id'] ?>" <?= $filters['office_id'] === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option><?php endforeach ?>
        </select>
        <select name="period_id" style="max-width:220px">
            <option value="">Any period</option>
            <?php foreach ($periods as $period): ?><option value="<?= (int) $period['id'] ?>" <?= $filters['period_id'] === (int) $period['id'] ? 'selected' : '' ?>><?= esc($period['label']) ?></option><?php endforeach ?>
        </select>
        <button class="button secondary compact">Filter</button>
        <?php if ($query !== ''): ?><a class="button secondary compact" href="<?= site_url('submission-progress') ?>">Clear</a><?php endif ?>
    </form>
    <div class="table-scroll">
        <table class="progress-table">
            <thead><tr><th>Table</th><th>Office</th><th>Period</th><th>Status</th><th>Rows</th><th>Submitted</th><th>Review note</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (! $rows): ?>
                <tr><td colspan="8" class="empty">No submission matches these filters.</td></tr>
            <?php endif ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><code><?= esc($row['code']) ?></code><small><?= esc($row['title']) ?></small></td>
                    <td><?= esc($row['office_name'] ?: '—') ?></td>
                    <td><?= esc($row['period_label'] ?: '—') ?></td>
                    <td><span class="status status-<?= esc($row['workflow_status'], 'attr') ?>"><?= esc(ucwords(str_replace('_', ' ', $row['workflow_status']))) ?></span></td>
                    <td><?= number_format((int) $row['row_count']) ?></td>
                    <td>
                        <?= esc($row['submitter_name'] ?: '—') ?>
                        <?php if ($row['submitted_at']): ?><small><?= esc($row['submitted_at']) ?></small><?php endif ?>
                    </td>
                    <td><?= esc($row['review_note'] ?: '—') ?></td>
                    <td><a class="table-link" href="<?= site_url('data-forms/review/' . $row['id']) ?>">Open</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<style>
    .chart-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:24px}
    .chart-grid .panel{margin:0}
    .chart-box{position:relative;height:300px;margin-top:10px}
    .workflow-bar{display:flex;height:14px;border-radius:999px;overflow:hidden;background:#e2e8f0;margin-top:12px}
    .workflow-seg{display:block;height:100%}
    .workflow-legend{display:flex;gap:16px;flex-wrap:wrap;margin-top:10px;font-size:12px;color:#475569}
    .workflow-legend i{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:5px;vertical-align:middle}
    .progress-table td{vertical-align:middle}
    .progress-table td small{display:block;color:#81909b;font-size:11px;margin-top:2px}
    .progress-table th:last-child,.progress-table td:last-child{text-align:right;white-space:nowrap;width:80px}
    @media(max-width:900px){.chart-grid{grid-template-columns:1fr}}
</style>

<script src="<?= base_url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
<script>
(function () {
    const statusLabels = <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>;
    const statusData = <?= json_encode($statusData) ?>;
    const officeLabels = <?= json_encode($officeLabels, JSON_UNESCAPED_UNICODE) ?>;
    const officeData = <?= json_encode($officeData) ?>;
    const palette = ['#0f766e', '#1d4ed8', '#b45309', '#7c3aed', '#b91c1c'];

    new Chart(document.getElementById('chart-progress-status'), {
        type: 'doughnut',
        data: { labels: statusLabels, datasets: [{ data: statusData, backgroundColor: palette, borderWidth: 1 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('chart-progress-office'), {
        type: 'bar',
        data: { labels: officeLabels, datasets: [{ data: officeData, backgroundColor: '#0f766e', borderRadius: 4 }] },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
})();
</script>
<?= $this->endSection() ?>
