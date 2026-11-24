<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">ADMINISTRATION</div>
        <h1>Cross-cutting tags</h1>
        <p class="muted">Tags slice the data bank across sectors: GAD, climate adaptation, DRRM, SDGs and similar lenses.</p>
    </div>
    <a class="button secondary" href="<?= site_url('admin/catalog') ?>">Back to catalogs</a>
</div>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Tags <small><?= count($tags) ?></small></h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Code</th><th>Name</th><th>Description</th><th>Indicators</th><th></th></tr></thead>
            <tbody>
            <?php if (! $tags): ?>
                <tr><td colspan="5" class="empty">No tags yet. Add the first one below.</td></tr>
            <?php endif ?>
            <?php foreach ($tags as $tag): ?>
                <tr>
                    <td><code><?= esc($tag['code']) ?></code></td>
                    <td><?= esc($tag['name']) ?></td>
                    <td><?= esc($tag['description'] ?: '—') ?></td>
                    <td><?= number_format((int) $tag['indicator_count']) ?></td>
                    <td>
                        <div class="inline-action">
                            <a class="table-link" href="<?= site_url('admin/tags?edit=' . $tag['id']) ?>">Edit</a>
                            <form method="post" action="<?= site_url('admin/tags/' . $tag['id'] . '/delete') ?>" onsubmit="return confirm('Remove this tag? It will be detached from every indicator.');">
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

<section class="panel">
    <h2><?= $edit ? 'Edit tag ' . esc($edit['code']) : 'Add a tag' ?></h2>
    <form method="post" action="<?= $edit ? site_url('admin/tags/' . $edit['id'] . '/update') : site_url('admin/tags') ?>" class="admin-form">
        <?= csrf_field() ?>
        <label>Code
            <input type="text" name="code" maxlength="50" required value="<?= esc($edit['code'] ?? '') ?>" placeholder="CLIMATE_ADAPTATION">
        </label>
        <label>Name
            <input type="text" name="name" maxlength="140" required value="<?= esc($edit['name'] ?? '') ?>" placeholder="Climate Change Adaptation">
        </label>
        <label class="wide">Description
            <textarea name="description" rows="2" placeholder="What this tag means for planning."><?= esc($edit['description'] ?? '') ?></textarea>
        </label>
        <div class="form-actions">
            <?php if ($edit): ?><a class="button secondary" href="<?= site_url('admin/tags') ?>">Cancel</a><?php endif ?>
            <button class="button primary"><?= $edit ? 'Save tag' : 'Add tag' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <h2>Tag an indicator</h2>
    <p class="muted small-note">Choose an indicator to see and change the tags attached to it.</p>
    <form method="get" action="<?= site_url('admin/tags') ?>" class="form-actions" style="justify-content:flex-start">
        <select name="indicator_id" required style="max-width:420px">
            <option value="">Choose an indicator</option>
            <?php foreach ($indicators as $indicator): ?>
                <option value="<?= (int) $indicator['id'] ?>" <?= $selectedId === (int) $indicator['id'] ? 'selected' : '' ?>>
                    <?= esc($indicator['code'] . ' · ' . $indicator['name']) ?>
                </option>
            <?php endforeach ?>
        </select>
        <button class="button secondary compact">Show tags</button>
    </form>

    <?php if ($selectedId > 0): ?>
        <form method="post" action="<?= site_url('admin/tags/assign') ?>" class="admin-form" style="margin-top:14px">
            <?= csrf_field() ?>
            <input type="hidden" name="indicator_id" value="<?= $selectedId ?>">
            <div style="display:flex;flex-wrap:wrap;gap:10px 18px;grid-column:1/-1;">
                <?php foreach ($tags as $tag): ?>
                    <label style="display:flex;align-items:center;gap:7px;margin:0;font-weight:400;">
                        <input type="checkbox" name="tag_ids[]" value="<?= (int) $tag['id'] ?>" <?= in_array((int) $tag['id'], $selectedTags, true) ? 'checked' : '' ?>>
                        <?= esc($tag['name']) ?>
                    </label>
                <?php endforeach ?>
            </div>
            <div class="form-actions">
                <button class="button primary">Save tags</button>
            </div>
        </form>
    <?php endif ?>
</section>

<section class="panel table-panel">
    <h2 style="padding:18px 20px 8px;">Indicators with tags</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Indicator</th><th>Tags</th></tr></thead>
            <tbody>
            <?php if (! $assignmentRows): ?>
                <tr><td colspan="2" class="empty">No indicator has a tag yet.</td></tr>
            <?php endif ?>
            <?php foreach ($assignmentRows as $row): ?>
                <tr>
                    <td><?= esc($row['indicator_code']) ?><small><?= esc($row['indicator_name']) ?></small></td>
                    <td><?= esc($row['tag_names']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<?= $this->endSection() ?>
