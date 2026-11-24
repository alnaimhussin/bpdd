<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA CATALOG</div>
        <h1>Indicator observations</h1>
        <p class="muted">Latest records visible to your assigned role and office.</p>
    </div>
    <?php if (in_array($user['role'], ['system_administrator', 'ppdo_administrator', 'office_submitter', 'office_data_steward'], true)): ?>
        <a class="button primary" href="<?= site_url('observations/new') ?>">＋ Enter observation</a>
    <?php endif ?>
</div>

<form method="get" action="<?= site_url('observations') ?>" class="admin-form" style="margin-bottom:16px">
    <label>Search
        <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Indicator name or code">
    </label>
    <label>Sector
        <select name="sector_id">
            <option value="">All sectors</option>
            <?php foreach ($sectors as $sector): ?><option value="<?= (int) $sector['id'] ?>" <?= $filters['sector_id'] === (int) $sector['id'] ? 'selected' : '' ?>><?= esc($sector['name']) ?></option><?php endforeach ?>
        </select>
    </label>
    <label>Period
        <select name="period_id">
            <option value="">All periods</option>
            <?php foreach ($periods as $period): ?><option value="<?= (int) $period['id'] ?>" <?= $filters['period_id'] === (int) $period['id'] ? 'selected' : '' ?>><?= esc($period['label']) ?></option><?php endforeach ?>
        </select>
    </label>
    <label>Geography
        <select name="geographic_unit_id">
            <option value="">All geographic units</option>
            <?php foreach ($geographies as $geo): ?><option value="<?= (int) $geo['id'] ?>" <?= $filters['geographic_unit_id'] === (int) $geo['id'] ? 'selected' : '' ?>><?= esc($geo['name'] . ' · ' . $geo['level']) ?></option><?php endforeach ?>
        </select>
    </label>
    <label>Status
        <select name="workflow_status">
            <option value="">Any status</option>
            <?php foreach (['draft', 'submitted', 'returned_for_correction', 'validated', 'published'] as $status): ?>
                <option value="<?= $status ?>" <?= $filters['workflow_status'] === $status ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $status))) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label>Tag
        <select name="tag_id">
            <option value="">Any tag</option>
            <?php foreach ($tags as $tag): ?><option value="<?= (int) $tag['id'] ?>" <?= $filters['tag_id'] === (int) $tag['id'] ? 'selected' : '' ?>><?= esc($tag['name']) ?></option><?php endforeach ?>
        </select>
    </label>
    <div class="form-actions">
        <button class="button secondary">Filter</button>
        <?php if (array_filter($filters)): ?><a class="button secondary" href="<?= site_url('observations') ?>">Clear</a><?php endif ?>
    </div>
</form>

<section class="panel table-panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Indicator</th><th>Sector</th><th>Period</th><th>Geography</th><th>Value / state</th><th>Tags</th><th>Office</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (! $rows): ?>
                <tr><td colspan="8" class="empty">No observation matches these filters.</td></tr>
            <?php endif ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><a class="table-link" href="<?= site_url('observations/' . $row['id']) ?>"><?= esc($row['indicator_name']) ?></a><small><?= esc($row['indicator_code']) ?></small></td>
                    <td><?= esc($row['sector_name']) ?></td>
                    <td><?= esc($row['period_label']) ?></td>
                    <td><?= esc($row['geography']) ?></td>
                    <td><?= $row['numeric_value'] === null ? esc(ucwords(str_replace('_', ' ', $row['value_state']))) : esc(\App\Libraries\Display::number($row['numeric_value'], (string) $row['unit']) . ' ' . $row['unit']) ?></td>
                    <td><?= esc($row['tag_names'] ?: '—') ?></td>
                    <td><?= esc($row['office_name']) ?></td>
                    <td><span class="status status-<?= esc($row['workflow_status']) ?>"><?= esc(ucwords(str_replace('_', ' ', $row['workflow_status']))) ?></span></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $this->include('partials/pager') ?>
</section>
<?= $this->endSection() ?>
