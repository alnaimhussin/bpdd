<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($project['sector_name']) ?> · <?= esc(ucfirst($project['status'])) ?></div>
        <h1><?= esc($project['title']) ?></h1>
        <p class="muted"><?= esc($project['office_name']) ?><?= $project['geography'] ? ' · ' . esc($project['geography']) : '' ?></p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <?php if (! empty($canEdit)): ?><a class="button primary" href="<?= site_url('projects/' . $project['id'] . '/edit') ?>">Edit project</a><?php endif ?>
        <a class="button secondary" href="<?= site_url('projects') ?>">All projects</a>
    </div>
</div>

<style>section.panel + section.panel{margin-top:24px}</style>
<section class="panel">
    <ul class="simple-list">
        <li><strong>Status</strong><span><span class="status status-<?= esc($project['status']) ?>"><?= esc(ucfirst($project['status'])) ?></span></span></li>
        <li><strong>Classification</strong><span><?= esc(ucfirst($project['classification'])) ?></span></li>
        <li><strong>Funding source</strong><span><?= esc($project['funding_source'] ?: '—') ?></span></li>
        <li><strong>Approved amount</strong><span><?= $project['approved_amount'] !== null ? 'PHP ' . number_format((float) $project['approved_amount'], 2) : '—' ?></span></li>
        <li><strong>Schedule</strong><span><?= esc(($project['starts_on'] ?: '—') . ' to ' . ($project['ends_on'] ?: '—')) ?></span></li>
        <li><strong>Physical accomplishment</strong><span><?= $project['physical_accomplishment'] !== null ? esc($project['physical_accomplishment']) . '%' : '—' ?></span></li>
        <li><strong>Financial accomplishment</strong><span><?= $project['financial_accomplishment'] !== null ? esc($project['financial_accomplishment']) . '%' : '—' ?></span></li>
        <?php if (! empty($project['issues'])): ?><li><strong>Issues and notes</strong><span><?= esc($project['issues']) ?></span></li><?php endif ?>
    </ul>
</section>

<?= $this->include('partials/source_documents') ?>
<?= $this->endSection() ?>
