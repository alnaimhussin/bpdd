<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA COLLECTION</div>
        <h1>Data tables</h1>
        <p class="muted">Tables your office answers for each reporting period.</p>
    </div>
    <?php if (in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true)): ?>
        <a class="button secondary" href="<?= site_url('admin/data-forms') ?>">Table register</a>
    <?php endif ?>
</div>

<?php if (! $forms): ?>
    <div class="callout"><strong>No tables yet</strong><span>An administrator has not published a data table for your office.</span></div>
<?php else: ?>
    <section class="panel table-panel">
        <div class="table-scroll">
            <table>
                <thead><tr><th>Code</th><th>Table</th><th>Sector</th><th>Supplied by</th><th>Questions</th><th>State</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($forms as $form): ?>
                    <?php $stateClass = ['NO_COLUMNS' => 'status-returned_for_correction', 'NO_DATA' => 'status-submitted', 'HAS_DATA' => 'status-published'][$form['state']] ?? ''; ?>
                    <tr>
                        <td><?= esc($form['code']) ?></td>
                        <td><?= esc($form['title']) ?><small><?= esc(ucfirst($form['classification'])) ?></small></td>
                        <td><?= esc($form['sector_code'] ?? '—') ?></td>
                        <td><?= esc($form['office_name'] ?? '—') ?></td>
                        <td><?= number_format((int) $form['column_count']) ?></td>
                        <td><span class="status <?= $stateClass ?>"><?= esc(\App\Models\DataFormModel::stateLabel($form['state'])) ?></span></td>
                        <td><a class="table-link" href="<?= site_url('data-forms/' . $form['id']) ?>">Open →</a></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif ?>
<?= $this->endSection() ?>
