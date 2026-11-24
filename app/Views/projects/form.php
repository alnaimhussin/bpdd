<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $p = $project ?? []; ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">PROJECTS</div>
        <h1><?= $project ? 'Edit project' : 'New project' ?></h1>
        <p class="muted">Funding, schedule and progress. Source documents can be attached after saving.</p>
    </div>
    <a class="button secondary" href="<?= site_url($project ? 'projects/' . $project['id'] : 'projects') ?>">Cancel</a>
</div>

<section class="panel">
    <form method="post" action="<?= site_url($project ? 'projects/' . $project['id'] . '/update' : 'projects') ?>" class="admin-form">
        <?= csrf_field() ?>
        <label class="wide">Title
            <input type="text" name="title" maxlength="220" required value="<?= esc($p['title'] ?? '') ?>">
        </label>
        <label>Sector
            <select name="sector_id" required>
                <option value="">Choose sector</option>
                <?php foreach ($sectors as $sector): ?><option value="<?= (int) $sector['id'] ?>" <?= (int) ($p['sector_id'] ?? 0) === (int) $sector['id'] ? 'selected' : '' ?>><?= esc($sector['name']) ?></option><?php endforeach ?>
            </select>
        </label>
        <?php if (in_array($user['role'], ['system_administrator', 'ppdo_administrator'], true)): ?>
            <label>Office
                <select name="office_id">
                    <?php foreach ($offices as $office): ?><option value="<?= (int) $office['id'] ?>" <?= (int) ($p['office_id'] ?? $user['office_id']) === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option><?php endforeach ?>
                </select>
            </label>
        <?php endif ?>
        <label>Geographic unit
            <select name="geographic_unit_id">
                <option value="">Province-wide / not specified</option>
                <?php foreach ($geographies as $geo): ?><option value="<?= (int) $geo['id'] ?>" <?= (int) ($p['geographic_unit_id'] ?? 0) === (int) $geo['id'] ? 'selected' : '' ?>><?= esc($geo['name'] . ' · ' . $geo['level']) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Status
            <select name="status">
                <?php foreach ($statuses as $status): ?><option value="<?= $status ?>" <?= ($p['status'] ?? 'proposed') === $status ? 'selected' : '' ?>><?= esc(ucfirst($status)) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Classification
            <select name="classification">
                <?php foreach ($classifications as $classification): ?><option value="<?= $classification ?>" <?= ($p['classification'] ?? 'internal') === $classification ? 'selected' : '' ?>><?= esc(ucfirst($classification)) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Funding source
            <input type="text" name="funding_source" maxlength="160" value="<?= esc($p['funding_source'] ?? '') ?>">
        </label>
        <label>Approved amount (PHP)
            <input type="number" step="0.01" name="approved_amount" value="<?= esc($p['approved_amount'] ?? '') ?>">
        </label>
        <label>Starts on
            <input type="date" name="starts_on" value="<?= esc($p['starts_on'] ?? '') ?>">
        </label>
        <label>Ends on
            <input type="date" name="ends_on" value="<?= esc($p['ends_on'] ?? '') ?>">
        </label>
        <label>Physical accomplishment (%)
            <input type="number" step="0.01" min="0" max="100" name="physical_accomplishment" value="<?= esc($p['physical_accomplishment'] ?? '') ?>">
        </label>
        <label>Financial accomplishment (%)
            <input type="number" step="0.01" min="0" max="100" name="financial_accomplishment" value="<?= esc($p['financial_accomplishment'] ?? '') ?>">
        </label>
        <label class="wide">Issues and notes
            <textarea name="issues" rows="3"><?= esc($p['issues'] ?? '') ?></textarea>
        </label>
        <div class="form-actions">
            <button class="button primary"><?= $project ? 'Save project' : 'Add project' ?></button>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
