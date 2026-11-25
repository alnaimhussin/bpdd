<?php $query = http_build_query(array_filter($filters, static fn ($value) => $value !== '' && $value !== 0)); ?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA CONFIGURATION</div>
        <h1>Data register report</h1>
        <p class="muted">All data tables and maps, filterable by sector, sub-sector, department and city or municipality.</p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('admin/data-forms') ?>">Back to register</a>
        <a class="button secondary" href="<?= site_url('admin/table-report.csv' . ($query !== '' ? '?' . $query : '')) ?>">Export CSV</a>
        <a class="button secondary" href="<?= site_url('admin/table-report/print' . ($query !== '' ? '?' . $query . '&' : '?') . 'auto=1') ?>" target="_blank" rel="noopener">Print with data</a>
        <a class="button secondary" href="<?= site_url('admin/table-report/print-maps' . ($query !== '' ? '?' . $query . '&' : '?') . 'auto=1') ?>" target="_blank" rel="noopener">Print all maps</a>
        <button type="button" class="button primary" onclick="window.print()">Print</button>
    </div>
</div>

<section class="metric-grid">
    <article class="metric"><span>Tables</span><strong><?= number_format($counts['tables']) ?></strong><small>In this report</small></article>
    <article class="metric"><span>Active</span><strong><?= number_format($counts['active']) ?></strong><small>Open for collection</small></article>
    <article class="metric"><span>With questions</span><strong><?= number_format($counts['questions']) ?></strong><small>Form shape defined</small></article>
    <article class="metric"><span>With submissions</span><strong><?= number_format($counts['submitted']) ?></strong><small>At least one entry</small></article>
    <article class="metric"><span>Published</span><strong><?= number_format($counts['published']) ?></strong><small>Latest submission published</small></article>`n    <article class="metric"><span>Maps</span><strong><?= number_format($counts['maps']) ?></strong><small>Matching the filters</small></article>
    <article class="metric"><span>Projects</span><strong><?= number_format($counts['projects']) ?></strong><small>Matching the filters</small></article>
</section>

<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">All tables <small><?= count($rows) ?></small></h2>
    <form method="get" action="<?= site_url('admin/table-report') ?>" class="form-actions" style="margin:0 20px 12px;justify-content:flex-start;flex-wrap:wrap">
        <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Code or title" style="max-width:220px">
        <select name="sector_id" style="max-width:230px">
            <option value="">Any sector</option>
            <?php foreach ($sectors as $sector): ?><option value="<?= (int) $sector['id'] ?>" <?= $filters['sector_id'] === (int) $sector['id'] ? 'selected' : '' ?>><?= esc($sector['name']) ?></option><?php endforeach ?>
        </select>
        <select name="sub_sector_id" style="max-width:230px">
            <option value="">Any sub-sector</option>
            <?php foreach ($subsectors as $subsector): ?><option value="<?= (int) $subsector['id'] ?>" <?= $filters['sub_sector_id'] === (int) $subsector['id'] ? 'selected' : '' ?>><?= esc($subsector['name']) ?></option><?php endforeach ?>
        </select>
        <select name="geography_id" style="max-width:230px">
            <option value="">Any city / municipality</option>
            <?php foreach ($geographies as $geo): ?><option value="<?= (int) $geo['id'] ?>" <?= $filters['geography_id'] === (int) $geo['id'] ? 'selected' : '' ?>><?= esc($geo['name']) ?></option><?php endforeach ?>
        </select>
        <select name="office_id" style="max-width:260px">
            <option value="">Any office</option>
            <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id'] ?>" <?= $filters['office_id'] === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option><?php endforeach ?>
        </select>
        <select name="state" style="max-width:160px">
            <option value="">Any state</option>
            <option value="active" <?= $filters['state'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $filters['state'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <select name="tag_id" style="max-width:230px">
            <option value="">Any cross-cutting tag</option>
            <?php foreach ($tags as $tag): ?><option value="<?= (int) $tag['id'] ?>" <?= $filters['tag_id'] === (int) $tag['id'] ? 'selected' : '' ?>><?= esc($tag['name']) ?></option><?php endforeach ?>
        </select>
        <button class="button secondary compact">Filter</button>
        <?php if ($query !== ''): ?><a class="button secondary compact" href="<?= site_url('admin/table-report') ?>">Clear</a><?php endif ?>
    </form>
    <div class="table-scroll">
        <table class="report-table">
            <thead><tr><th>Code</th><th>Table</th><th>Sector</th><th>Sub-sector</th><th>Supplied by</th><th>Tags</th><th>Questions</th><th>Submissions</th><th>Rows</th><th>Latest status</th><th>State</th></tr></thead>
            <tbody>
            <?php if (! $rows): ?>
                <tr><td colspan="11" class="empty">No table matches these filters.</td></tr>
            <?php endif ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><code><?= esc($row['code']) ?></code></td>
                    <td><?= esc($row['title']) ?><small><?= esc(ucfirst($row['classification'])) ?><?= $row['is_required'] ? ' · required' : '' ?></small></td>
                    <td><?= esc($row['sector_name'] ?: '—') ?></td>
                    <td><?= esc($row['sub_sector_name'] ?: '—') ?></td>
                    <td><?= esc($row['office_name'] ?: '—') ?></td>
                    <td><?= esc($row['tag_names'] ?: '—') ?></td>
                    <td><?= number_format((int) $row['columns_count']) ?></td>
                    <td><?= number_format((int) $row['submissions']) ?></td>
                    <td><?= number_format((int) $row['rows_count']) ?></td>
                    <td><?= esc($row['last_status'] ? ucwords(str_replace('_', ' ', $row['last_status'])) : 'No submission') ?></td>
                    <td><?= esc(ucfirst($row['status'])) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Projects <small><?= count($projects) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Project</th><th>Sector</th><th>Department</th><th>City / municipality</th><th>Status</th><th>Funding source</th><th>Approved amount</th><th>Physical</th><th>Financial</th><th>Schedule</th></tr></thead>
            <tbody>
            <?php if (! $projects): ?>
                <tr><td colspan="10" class="empty">No project matches these filters.</td></tr>
            <?php endif ?>
            <?php foreach ($projects as $project): ?>
                <tr>
                    <td><?= esc($project['title']) ?><small><?= esc(ucfirst($project['classification'])) ?></small></td>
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
</section>
<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Maps <small><?= count($maps) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Code</th><th>Map</th><th>Type</th><th>Sector</th><th>Sub-sector</th><th>Department</th><th>City / municipality</th><th>Image</th></tr></thead>
            <tbody>
            <?php if (! $maps): ?>
                <tr><td colspan="8" class="empty">No map matches these filters.</td></tr>
            <?php endif ?>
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
</section>
<style>
    .report-table td{vertical-align:middle}
    .report-table td small{display:block;color:#81909b;font-size:11px;margin-top:2px}
    .report-table th:nth-child(1){width:140px}
    .report-table th:nth-child(5),
    .report-table th:nth-child(6),
    .report-table th:nth-child(7){width:105px}
    @media print {
        .main-sidebar, .main-header, .main-footer, .page-heading .form-actions, form, .table-scroll { overflow: visible !important; }
        .main-sidebar, .main-header, .main-footer, .page-heading .form-actions, form { display: none !important; }
        .content-wrapper, .content { margin: 0 !important; padding: 0 !important; }
        .panel { border: 0 !important; box-shadow: none !important; }
        table { font-size: 10px; }
        th, td { padding: 4px !important; }
    }
</style>
<?= $this->endSection() ?>
