<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRATION</div>
        <h1>Maps</h1>
        <p class="muted">PDPFP and PDIP map register. Add a map, upload its image, and keep its source page on record.</p>
    </div>
</div>

<section class="panel">
    <h2><?= $edit ? 'Edit map ' . esc($edit['code']) : 'Add a map' ?></h2>
    <form method="post" enctype="multipart/form-data" action="<?= $edit ? site_url('admin/maps/' . $edit['id'] . '/update') : site_url('admin/maps') ?>" class="admin-form">
        <?= csrf_field() ?>
        <label>Code
            <input type="text" name="code" maxlength="40" required value="<?= esc(old('code', $edit['code'] ?? '')) ?>" placeholder="PDPFP-MAP-62">
        </label>
        <label>Title
            <input type="text" name="title" maxlength="200" required value="<?= esc(old('title', $edit['title'] ?? '')) ?>" placeholder="Flood Susceptibility Map">
        </label>
        <label>Sector
            <select name="sector_id">
                <option value="">No sector</option>
                <?php foreach ($sectors as $sector): ?>
                    <option value="<?= (int) $sector['id'] ?>" <?= (int) (old('sector_id', $edit['sector_id'] ?? 0)) === (int) $sector['id'] ? 'selected' : '' ?>><?= esc($sector['name']) ?></option>
                <?php endforeach ?>
            </select>
        </label>

                    <label>Sub-sector
            <select name="sub_sector_id">
                <option value="">No sub-sector</option>
                <?php foreach ($subsectors as $subsector): ?>
                    <option value="<?= (int) $subsector['id'] ?>" <?= (int) (old('sub_sector_id', $edit['sub_sector_id'] ?? 0)) === (int) $subsector['id'] ? 'selected' : '' ?>><?= esc($subsector['name']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Supplying office
            <select name="office_id">
                <option value="">No office</option>
                <?php foreach ($offices as $office): ?>
                    <option value="<?= (int) $office['id'] ?>" <?= (int) (old('office_id', $edit['office_id'] ?? 0)) === (int) $office['id'] ? 'selected' : '' ?>><?= esc($office['name']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>City / municipality
            <select name="geographic_unit_id">
                <option value="">No geography</option>
                <?php foreach ($geographies as $geo): ?>
                    <option value="<?= (int) $geo['id'] ?>" <?= (int) (old('geographic_unit_id', $edit['geographic_unit_id'] ?? 0)) === (int) $geo['id'] ? 'selected' : '' ?>><?= esc($geo['name']) ?> · <?= esc($geo['level']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Map type<select name="map_type">
                <option value="">Unspecified</option>
                <?php foreach ($types as $type): ?>
                    <option value="<?= esc($type, 'attr') ?>" <?= old('map_type', $edit['map_type'] ?? '') === $type ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $type))) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Source document
            <input type="text" name="source_document" maxlength="190" value="<?= esc(old('source_document', $edit['source_document'] ?? 'PDPFP 2017-2025')) ?>" placeholder="PDPFP 2017-2025">
        </label>
        <label>Source page
            <input type="number" name="source_page" min="0" value="<?= esc(old('source_page', $edit['source_page'] ?? '')) ?>" placeholder="22">
        </label>
        <label class="wide">Description
            <textarea name="description" rows="3" placeholder="What the map shows and any notes for users."><?= esc(old('description', $edit['description'] ?? '')) ?></textarea>
        </label>
        <label>Map image (PNG, JPEG or WebP, max 8 MB)
            <input type="file" name="image" accept="image/png,image/jpeg,image/webp">
        </label>
        <?php if ($edit && ! empty($edit['image_path'])): ?>
            <p class="muted small-note">Leave the image empty to keep the current file.</p>
        <?php endif ?>
        <label style="display:flex;align-items:center;gap:8px;flex-direction:row;flex:0 0 auto;">
            <input type="checkbox" name="is_active" value="1" <?= (int) (old('is_active', $edit['is_active'] ?? 1)) === 1 ? 'checked' : '' ?> style="width:16px;height:16px;padding:0;">
            Active
        </label>
        <div class="form-actions">
            <?php if ($edit): ?><a class="button secondary" href="<?= site_url('admin/maps') ?>">Cancel</a><?php endif ?>
            <button class="button primary"><?= $edit ? 'Save map' : 'Add map' ?></button>
        </div>
    </form>
</section>

<section class="panel table-panel" style="margin-top:24px">
    <h2 style="padding:18px 20px 8px;">Map register <small><?= count($maps) ?></small></h2>
    <div class="table-scroll">
        <table class="map-table">
            <thead><tr><th>Preview</th><th>Code</th><th>Title</th><th>Type</th><th>Sector</th><th>Source</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (! $maps): ?>
                <tr><td colspan="8" class="empty">No map has been added yet.</td></tr>
            <?php endif ?>
            <?php foreach ($maps as $map): ?>
                <tr>
                    <td>
                        <?php if (! empty($map['image_path'])): ?>
                            <a href="<?= site_url('admin/maps/' . $map['id'] . '/image') ?>" target="_blank" rel="noopener">
                                <img class="map-thumb" src="<?= site_url('admin/maps/' . $map['id'] . '/image') ?>" alt="<?= esc($map['title']) ?>">
                            </a>
                        <?php else: ?>
                            <span class="muted small-note">No image</span>
                        <?php endif ?>
                    </td>
                    <td><code><?= esc($map['code']) ?></code></td>
                    <td><?= esc($map['title']) ?></td>
                    <td><?= esc($map['map_type'] ? ucwords(str_replace('_', ' ', $map['map_type'])) : '—') ?></td>
                    <td><?= esc($map['sector_name'] ?: '—') ?></td>
                    <td><?= esc($map['source_document'] ?: '—') ?><?= $map['source_page'] ? '<small>p. ' . (int) $map['source_page'] . '</small>' : '' ?></td>
                    <td><?= $map['is_active'] ? 'Active' : 'Inactive' ?></td>
                    <td>
                        <div class="inline-action" style="margin:0;justify-content:flex-end">
                            <a class="table-link" href="<?= site_url('admin/maps?edit=' . $map['id']) ?>">Edit</a>
                            <form method="post" action="<?= site_url('admin/maps/' . $map['id'] . '/delete') ?>" onsubmit="return confirm('Remove this map?');">
                                <?= csrf_field() ?>
                                <button class="button danger compact">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>

<style>
    .map-thumb{width:72px;height:48px;object-fit:cover;border:1px solid var(--line);border-radius:6px;display:block}
    .map-table td{vertical-align:middle}
    .map-table td small{display:block;color:#81909b;font-size:11px;margin-top:2px}
    .map-table th:last-child,.map-table td:last-child{text-align:right;white-space:nowrap;width:130px}
</style>
<?= $this->endSection() ?>
