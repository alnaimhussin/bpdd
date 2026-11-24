<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA COLLECTION</div>
        <h1><?= esc($form ? 'Edit ' . $form['code'] : 'Add a data table') ?></h1>
        <p class="muted">A table is a set of questions that one office answers for a reporting period.</p>
    </div>
    <a class="button secondary" href="<?= site_url($form ? 'admin/data-forms/' . $form['id'] : 'admin/data-forms') ?>">Back</a>
</div>

<section class="panel">
    <form method="post" action="<?= site_url($form ? 'admin/data-forms/' . $form['id'] . '/update' : 'admin/data-forms') ?>">
        <?= csrf_field() ?>

        <div class="admin-form">
            <label class="wide">Table title
                <input type="text" name="title" maxlength="255" required value="<?= esc($form['title'] ?? '') ?>" placeholder="Population by municipality and age group">
            </label>
            <label class="wide">What it holds
                <textarea name="description" rows="2" placeholder="Optional note for the offices filling it"><?= esc($form['description'] ?? '') ?></textarea>
            </label>

            <label>Sector
                <select name="sector_id" required>
                    <?php foreach ($sectors as $sector): ?>
                        <option value="<?= $sector['id'] ?>" <?= (int) ($form['sector_id'] ?? 0) === (int) $sector['id'] ? 'selected' : '' ?>><?= esc($sector['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Sub-sector
                <select name="sub_sector_id">
                    <option value="">— none —</option>
                    <?php foreach ($subsectors as $sub): ?>
                        <option value="<?= $sub['id'] ?>" <?= (int) ($form['sub_sector_id'] ?? 0) === (int) $sub['id'] ? 'selected' : '' ?>><?= esc($sub['sector_name'] . ' · ' . $sub['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Office that supplies it
                <select name="owner_office_id" required>
                    <?php foreach ($offices as $office): ?>
                        <option value="<?= $office['id'] ?>" <?= (int) ($form['owner_office_id'] ?? 0) === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>

            <label>Classification
                <select name="classification">
                    <?php foreach (\App\Models\DataFormModel::CLASSIFICATIONS as $classification): ?>
                        <option value="<?= $classification ?>" <?= ($form['classification'] ?? 'internal') === $classification ? 'selected' : '' ?>><?= esc(ucfirst($classification)) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Status
                <select name="status">
                    <?php foreach (\App\Models\DataFormModel::STATUSES as $status): ?>
                        <option value="<?= $status ?>" <?= ($form['status'] ?? 'active') === $status ? 'selected' : '' ?>><?= esc(ucfirst($status)) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Sort order
                <input type="number" name="sort_order" value="<?= esc((string) ($form['sort_order'] ?? 0)) ?>">
            </label>

            <label class="wide" style="flex-direction:row;align-items:center;gap:9px;">
                <input type="hidden" name="is_required" value="0">
                <input type="checkbox" name="is_required" value="1" style="width:auto;" <?= (int) ($form['is_required'] ?? 1) === 1 ? 'checked' : '' ?>>
                The plan needs this table every period
            </label>
        </div>

        <div class="form-actions">
            <button class="button primary">Save the table</button>
            <a class="button secondary" href="<?= site_url('admin/data-forms') ?>">Cancel</a>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
