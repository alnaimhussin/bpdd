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

<style>
    .tag-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 20px;border-bottom:1px solid var(--line);padding-bottom:10px}
    .tag-tab{border:1px solid var(--line);background:#fff;color:var(--navy);padding:9px 14px;border-radius:8px;font:inherit;font-size:13px;font-weight:650;cursor:pointer}
    .tag-tab.active{background:var(--teal);border-color:var(--teal);color:#fff}
    .tag-pane{display:none}
    .tag-pane.active{display:block}
    .tag-layout{display:block}
    .tag-layout .panel{margin:0}
    .tag-layout .panel + .panel{margin-top:16px}
    .tag-checklist{display:flex;flex-direction:column;gap:6px;margin:14px 0 4px;flex:1 1 100%}
    .tag-check{display:flex!important;flex-direction:row!important;align-items:center;gap:8px;flex:0 0 auto!important;font-weight:400;min-height:0;margin:0}
    .tag-check input[type=checkbox]{width:16px;height:16px;min-height:0;padding:0;margin:0;flex:none}
    .tag-table th:nth-child(1){width:190px}
    .tag-table th:nth-child(4){width:110px}
    .tag-table td{vertical-align:middle}
    .tag-table th.tag-actions-head,.tag-table td:last-child{text-align:right;width:150px}
    .tag-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;margin:0;white-space:nowrap}
    .tag-actions .button{min-height:30px;padding:5px 10px;font-size:12px}
</style>

<?php $activeTab = $selectedId > 0 ? 'tagging' : 'tags'; ?>
<div class="tag-tabs" role="tablist">
    <button type="button" class="tag-tab <?= $activeTab === 'tags' ? 'active' : '' ?>" data-tab="tags" role="tab">Tags</button>
    <button type="button" class="tag-tab <?= $activeTab === 'tagging' ? 'active' : '' ?>" data-tab="tagging" role="tab">Indicator tagging</button>
</div>

<div class="tag-pane <?= $activeTab === 'tags' ? 'active' : '' ?>" id="pane-tags" role="tabpanel">
    <div class="tag-layout">
        <section class="panel">
            <h2><?= $edit ? 'Edit tag ' . esc($edit['code']) : 'Add a tag' ?></h2>
            <form method="post" action="<?= $edit ? site_url('admin/tags/' . $edit['id'] . '/update') : site_url('admin/tags') ?>" class="admin-form" style="grid-template-columns:1fr">
                <?= csrf_field() ?>
                <label>Code
                    <input type="text" name="code" maxlength="50" required value="<?= esc($edit['code'] ?? '') ?>" placeholder="CLIMATE_ADAPTATION">
                </label>
                <label>Name
                    <input type="text" name="name" maxlength="140" required value="<?= esc($edit['name'] ?? '') ?>" placeholder="Climate Change Adaptation">
                </label>
                <label>Description
                    <textarea name="description" rows="3" placeholder="What this tag means for planning."><?= esc($edit['description'] ?? '') ?></textarea>
                </label>
                <div class="form-actions">
                    <?php if ($edit): ?><a class="button secondary" href="<?= site_url('admin/tags') ?>">Cancel</a><?php endif ?>
                    <button class="button primary"><?= $edit ? 'Save tag' : 'Add tag' ?></button>
                </div>
            </form>
        </section>

        <section class="panel table-panel">
            <h2 style="padding:18px 20px 8px;">Tags <small><?= count($tags) ?></small></h2>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Code</th><th>Name</th><th>Description</th><th>Indicators</th><th></th></tr></thead>
                    <tbody>
                    <?php if (! $tags): ?>
                        <tr><td colspan="5" class="empty">No tags yet. Add the first one.</td></tr>
                    <?php endif ?>
                    <?php foreach ($tags as $tag): ?>
                        <tr>
                            <td><code><?= esc($tag['code']) ?></code></td>
                            <td><?= esc($tag['name']) ?></td>
                            <td><?= esc($tag['description'] ?: '—') ?></td>
                            <td><?= number_format((int) $tag['indicator_count']) ?></td>
                            <td>
                                <div class="tag-actions">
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
    </div>
</div>

<div class="tag-pane <?= $activeTab === 'tagging' ? 'active' : '' ?>" id="pane-tagging" role="tabpanel">
    <div class="tag-layout">
        <section class="panel">
            <h2>Tag an indicator</h2>
            <p class="muted small-note">Choose an indicator to see and change the tags attached to it.</p>
            <form method="get" action="<?= site_url('admin/tags') ?>" class="form-actions" style="justify-content:flex-start">
                <select name="indicator_id" required style="max-width:100%">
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
                <form method="post" action="<?= site_url('admin/tags/assign') ?>" class="admin-form" style="margin-top:14px;grid-template-columns:1fr">
                    <?= csrf_field() ?>
                    <input type="hidden" name="indicator_id" value="<?= $selectedId ?>">
                    <div class="tag-checklist">
                        <?php foreach ($tags as $tag): ?>
                            <label class="tag-check">
                                <input type="checkbox" name="tag_ids[]" value="<?= (int) $tag['id'] ?>" <?= in_array((int) $tag['id'], $selectedTags, true) ? 'checked' : '' ?>>
                                <?= esc($tag['name']) ?>
                            </label>
                        <?php endforeach ?>
                    </div>
                    <div class="form-actions">
                        <button class="button primary">Save tags</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="muted small-note" style="margin-top:14px;">Pick an indicator above; its current tags appear as checkboxes here.</p>
            <?php endif ?>
        </section>

        <section class="panel table-panel">
            <h2 style="padding:18px 20px 8px;">Indicators with tags <small><?= count($assignmentRows) ?></small></h2>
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
    </div>
</div>

<script>
(function () {
    const tabs = document.querySelectorAll('.tag-tab');
    const panes = document.querySelectorAll('.tag-pane');
    function show(id) {
        tabs.forEach(function (tab) { tab.classList.toggle('active', tab.dataset.tab === id); });
        panes.forEach(function (pane) { pane.classList.toggle('active', pane.id === 'pane-' + id); });
        history.replaceState(null, '', '#' + id);
    }
    tabs.forEach(function (tab) { tab.addEventListener('click', function () { show(tab.dataset.tab); }); });
    const params = new URLSearchParams(location.search);
    let initial = params.has('indicator_id') ? 'tagging' : (location.hash ? location.hash.slice(1) : 'tags');
    if (! document.getElementById('pane-' + initial)) { initial = 'tags'; }
    show(initial);
})();
</script>
<?= $this->endSection() ?>
