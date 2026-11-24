<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($form['code']) ?> · <?= esc($form['sector_name'] ?? '') ?></div>
        <h1><?= esc($form['title']) ?></h1>
        <p class="muted"><?= esc($form['office_name'] ?? 'No office assigned') ?> · <?= esc(ucfirst($form['classification'])) ?></p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('admin/data-forms/' . $form['id'] . '/edit') ?>">Edit details</a>
        <a class="button secondary" href="<?= site_url('data-forms/' . $form['id']) ?>">Open data page</a>
        <a class="button primary" href="<?= site_url('admin/data-forms/' . $form['id'] . '/questions') ?>">Questions</a>
    </div>
</div>

<style>section.panel + section.panel{margin-top:24px}</style>
<section class="panel">
    <ul class="simple-list">
        <li><strong>Sector</strong><span><?= esc($form['sector_name'] ?? '—') ?><?= $form['sub_sector_name'] ? ' · ' . esc($form['sub_sector_name']) : '' ?></span></li>
        <li><strong>Supplied by</strong><span><?= esc($form['office_name'] ?? '—') ?></span></li>
        <li><strong>Version</strong><span><?= (int) $form['current_version'] ?> (<?= count($versions) ?> on file)</span></li>
        <li><strong>Questions</strong><span><?= count($columns) ?></span></li>
        <li><strong>Submissions</strong><span><?= number_format((int) $form['submission_count']) ?> · <?= number_format((int) $form['row_count']) ?> row(s)</span></li>
        <li><strong>Status</strong><span><?= esc(ucfirst($form['status'])) ?><?= (int) $form['is_required'] === 1 ? ' · required every period' : '' ?></span></li>
        <?php if (! empty($form['description'])): ?>
            <li><strong>What it holds</strong><span><?= esc($form['description']) ?></span></li>
        <?php endif ?>
    </ul>
</section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Questions <small><?= count($columns) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>#</th><th>Heading</th><th>Key</th><th>Type</th><th>Unit</th><th>Indicator</th><th>Required</th><th>Total</th></tr></thead>
            <tbody>
            <?php if (! $columns): ?>
                <tr><td colspan="7" class="empty">No questions yet. <a class="table-link" href="<?= site_url('admin/data-forms/' . $form['id'] . '/questions') ?>">Set the shape</a>.</td></tr>
            <?php endif ?>
            <?php foreach ($columns as $i => $column): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= esc($column['heading']) ?><?= $column['help_text'] ? '<small>' . esc($column['help_text']) . '</small>' : '' ?></td>
                    <td><code><?= esc($column['column_key']) ?></code></td>
                    <td><?= esc(\App\Libraries\FormSchema::COLUMN_TYPES[$column['data_type']] ?? $column['data_type']) ?></td>
                    <td><?= esc($column['unit'] ?? '') ?></td>
                    <td><?= esc($indicators[(int) ($column['linked_indicator_id'] ?? 0)] ?? '') ?></td>
                    <td><?= (int) $column['is_required'] === 1 ? 'Yes' : '' ?></td>
                    <td><?= (int) $column['is_total'] === 1 ? 'Yes' : '' ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Submissions <small><?= count($submissions) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Period</th><th>Office</th><th>Status</th><th>Rows</th><th>Updated</th></tr></thead>
            <tbody>
            <?php if (! $submissions): ?>
                <tr><td colspan="5" class="empty">No office has filled this table yet.</td></tr>
            <?php endif ?>
            <?php foreach ($submissions as $submission): ?>
                <tr>
                    <td><?= esc($submission['period_label'] ?? '—') ?></td>
                    <td><?= esc($submission['office_name'] ?? '—') ?></td>
                    <td><span class="status status-<?= esc($submission['workflow_status']) ?>"><?= esc(ucwords(str_replace('_', ' ', $submission['workflow_status']))) ?></span></td>
                    <td><?= number_format((int) $submission['row_count']) ?></td>
                    <td><?= esc($submission['updated_at'] ?? '') ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Remove this table</h2>
    <p class="muted small-note">Removing it also removes its questions and every submission.</p>
    <form method="post" action="<?= site_url('admin/data-forms/' . $form['id'] . '/delete') ?>" onsubmit="return confirm('Remove this table and its data?');">
        <?= csrf_field() ?>
        <?php if ($hasData): ?>
            <label style="display:flex;gap:8px;align-items:center;margin:10px 0;">
                <input type="checkbox" name="confirm_data_loss" value="1" required style="width:auto;">
                I understand the submitted data goes too
            </label>
        <?php else: ?>
            <input type="hidden" name="confirm_data_loss" value="1">
        <?php endif ?>
        <button class="button danger">Remove the table</button>
    </form>
</section>
<?= $this->endSection() ?>
