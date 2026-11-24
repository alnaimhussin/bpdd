<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">PROJECTS</div>
        <h1>Projects</h1>
        <p class="muted">Provincial projects with funding, progress and source documents.</p>
    </div>
    <?php if (! empty($canCreate)): ?><a class="button primary" href="<?= site_url('projects/new') ?>">＋ Add a project</a><?php endif ?>
</div>

<form method="get" action="<?= site_url('projects') ?>" class="form-actions" style="margin:0 0 14px;justify-content:flex-start">
    <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Project title" style="max-width:280px">
    <select name="status">
        <option value="">Any status</option>
        <?php foreach ($statuses as $option): ?><option value="<?= $option ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc(ucfirst($option)) ?></option><?php endforeach ?>
    </select>
    <button class="button secondary compact">Filter</button>
    <?php if ($search !== '' || $status !== ''): ?><a class="button secondary compact" href="<?= site_url('projects') ?>">Clear</a><?php endif ?>
</form>

<section class="panel table-panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Project</th><th>Sector</th><th>Office</th><th>Status</th><th>Approved amount</th><th>Period</th><th></th></tr></thead>
            <tbody>
            <?php if (! $projects): ?>
                <tr><td colspan="7" class="empty">No project matches these filters.</td></tr>
            <?php endif ?>
            <?php foreach ($projects as $project): ?>
                <tr>
                    <td><a class="table-link" href="<?= site_url('projects/' . $project['id']) ?>"><?= esc($project['title']) ?></a><small><?= esc(ucfirst($project['classification'])) ?></small></td>
                    <td><?= esc($project['sector_name']) ?></td>
                    <td><?= esc($project['office_name']) ?></td>
                    <td><span class="status status-<?= esc($project['status']) ?>"><?= esc(ucfirst($project['status'])) ?></span></td>
                    <td><?= $project['approved_amount'] !== null ? 'PHP ' . number_format((float) $project['approved_amount'], 2) : '—' ?></td>
                    <td><?= esc(($project['starts_on'] ?: '—') . ' to ' . ($project['ends_on'] ?: '—')) ?></td>
                    <td><a class="table-link" href="<?= site_url('projects/' . $project['id']) ?>">Open &rarr;</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $this->include('partials/pager') ?>
</section>
<?= $this->endSection() ?>
