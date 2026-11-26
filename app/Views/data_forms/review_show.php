<?php
$role = (string) ($user['role'] ?? '');
$canValidate = in_array($role, ['system_administrator', 'ppdo_administrator', 'ppdo_reviewer'], true);
$canPublish  = in_array($role, ['system_administrator', 'ppdo_administrator', 'ppdo_approver'], true);
$status = (string) $submission['workflow_status'];
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($submission['form_code']) ?> · <?= esc($submission['sector_name'] ?? '') ?></div>
        <h1><?= esc($submission['form_title']) ?></h1>
        <p class="muted"><?= esc($submission['office_name'] ?? '—') ?> · <?= esc($submission['period_label'] ?? '—') ?></p>
    </div>
    <a class="button secondary" href="<?= site_url('data-forms/review') ?>">Back to the queue</a>
</div>

<section class="panel">
    <ul class="simple-list">
        <li><strong>Status</strong><span><span class="status status-<?= esc($status) ?>"><?= esc(\App\Models\FormSubmissionModel::STATUS_LABELS[$status] ?? $status) ?></span></span></li>
        <li><strong>Classification</strong><span><?= esc(ucfirst($submission['classification'])) ?></span></li>
        <li><strong>Source</strong><span><?= esc($submission['source_name'] ?? '—') ?><?php if (! empty($submission['source_url'])): ?> · <a href="<?= esc($submission['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Open</a><?php endif ?></span></li>
        <?php if (! empty($submission['notes'])): ?><li><strong>Notes</strong><span><?= esc($submission['notes']) ?></span></li><?php endif ?>
        <li><strong>Rows</strong><span><?= number_format((int) $rowCount) ?> on version <?= (int) $submission['version_no'] ?></span></li>
        <li><strong>Submitted</strong><span><?= esc($submission['submitted_at'] ?? '—') ?></span></li>
        <li><strong>Validated</strong><span><?= esc($submission['validated_at'] ?? '—') ?></span></li>
        <li><strong>Published</strong><span><?= esc($submission['published_at'] ?? '—') ?></span></li>
        <?php if (! empty($submission['review_note'])): ?>
            <li><strong>PPDO note</strong><span><?= esc($submission['review_note']) ?></span></li>
        <?php endif ?>
    </ul>
</section>

<?php if ($status === 'published'): ?>
    <div class="callout"><strong>Published</strong><span>This table has been approved for publication. Its rows are locked.</span></div>
    <?php if ($canPublish): ?>
        <section class="panel">
            <h2>Linked indicator values</h2>
            <p class="muted small-note">Use this after adding or changing a linked indicator on a published table. Numeric linked answers become draft observations, which then follow the normal indicator review.</p>
            <form method="post" action="<?= site_url('data-forms/review/' . $submission['id'] . '/sync-linked') ?>" class="form-actions" style="justify-content:flex-start">
                <?= csrf_field() ?>
                <button class="button secondary">Sync linked values</button>
            </form>
        </section>
    <?php endif ?>
<?php elseif (! in_array($status, ['submitted', 'validated'], true)): ?>
    <div class="callout"><strong>Not with PPDO</strong><span>This table is still with the office.</span></div>
<?php endif ?>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Rows <small><?= number_format((int) $rowCount) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><?php foreach ($columns as $column): ?><th><?= esc($column['heading']) ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php if (! $rows): ?>
                <tr><td colspan="<?= max(1, count($columns)) ?>" class="empty">No rows were saved.</td></tr>
            <?php endif ?>
            <?php foreach ($rows as $row): ?>
                <tr><?php foreach ($columns as $column): ?><td><?= esc(\App\Libraries\Display::formValue($row['values'][$column['column_key']] ?? '', $column)) ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if ($rowCount > count($rows)): ?>
        <p class="muted small-note" style="padding:8px 20px 18px;">Showing the first <?= number_format(count($rows)) ?> of <?= number_format($rowCount) ?> rows.</p>
    <?php endif ?>
</section>

<?php if ($status === 'submitted' && $canValidate): ?>
    <section class="panel">
        <h2>Decide on this table</h2>
        <form method="post" action="<?= site_url('data-forms/review/' . $submission['id'] . '/validate') ?>" class="admin-form">
            <?= csrf_field() ?>
            <label class="wide">Validation note (optional)
                <input type="text" name="review_note" maxlength="500" placeholder="What was checked">
            </label>
            <div class="form-actions">
                <button class="button primary">Validate the table</button>
            </div>
        </form>
        <hr style="border:0;border-top:1px solid #e2e8f0;margin:18px 0;">
        <form method="post" action="<?= site_url('data-forms/review/' . $submission['id'] . '/return') ?>" class="admin-form">
            <?= csrf_field() ?>
            <label class="wide">Why it is going back (required)
                <input type="text" name="review_note" maxlength="500" required placeholder="What the office must correct">
            </label>
            <div class="form-actions">
                <button class="button danger">Return for correction</button>
            </div>
        </form>
    </section>
<?php elseif ($status === 'validated'): ?>
    <?php if ($canPublish): ?>
        <section class="panel">
            <h2>Publish this table</h2>
            <p class="muted small-note">Publication needs a different approver than the one who validated it, unless the account is the system administrator.</p>
            <form method="post" action="<?= site_url('data-forms/review/' . $submission['id'] . '/publish') ?>" class="admin-form">
                <?= csrf_field() ?>
                <label class="wide">Publication note (optional)
                    <input type="text" name="review_note" maxlength="500">
                </label>
                <div class="form-actions">
                    <button class="button primary">Approve and publish</button>
                </div>
            </form>
        </section>
    <?php else: ?>
        <div class="callout"><strong>Validated</strong><span>This table is waiting for an approver to publish it.</span></div>
    <?php endif ?>
<?php endif ?>

<?php if ($revisions): ?>
    <section class="panel table-panel">
        <h2 style="padding:18px 20px 8px;">Submitted versions</h2>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Version</th><th>Reason</th><th>When</th></tr></thead>
                <tbody>
                <?php foreach ($revisions as $revision): ?>
                    <tr>
                        <td>v<?= number_format((int) $revision['revision_no']) ?></td>
                        <td><?= esc($revision['change_reason'] ?? '—') ?></td>
                        <td><?= esc($revision['created_at'] ?? '') ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif ?>
<?php $uploadUrl = site_url('submissions/' . $submission['id'] . '/documents'); ?>
<?= $this->include('partials/source_documents') ?>

<?= $this->endSection() ?>
