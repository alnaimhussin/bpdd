<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($form['code']) ?> · <?= esc($form['sector_name'] ?? '') ?></div>
        <h1><?= esc($form['title']) ?></h1>
        <p class="muted"><?= esc($form['office_name'] ?? '') ?> · <?= esc(ucfirst($form['classification'])) ?></p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('data-forms') ?>">All tables</a>
        <?php if (in_array($user['role'] ?? '', ['system_administrator', 'ppdo_administrator'], true)): ?>
            <a class="button secondary" href="<?= site_url('admin/data-forms/' . $form['id']) ?>">Manage this table</a>
        <?php endif ?>
    </div>
</div>

<?php if (! $periods): ?>
    <div class="callout"><strong>No open period</strong><span>An administrator must open a reporting period before this table can be filled.</span></div>
<?php else: ?>
    <style>section.panel + section.panel{margin-top:24px}</style>
<section class="panel">
        <form method="get" action="<?= site_url('data-forms/' . $form['id']) ?>" class="admin-form" style="margin:0">
            <label style="max-width:360px;">Reporting period
                <select name="period_id" onchange="this.form.submit()">
                    <?php foreach ($periods as $period): ?>
                        <option value="<?= $period['id'] ?>" <?= (int) $period['id'] === (int) $periodId ? 'selected' : '' ?>><?= esc($period['label']) ?> (<?= esc($period['period_type']) ?>)</option>
                    <?php endforeach ?>
                </select>
            </label>
            <noscript><button class="button secondary">Show</button></noscript>
        </form>

        <ul class="simple-list" style="margin-top:14px;">
            <li><strong>Questions</strong><span><?= count($currentColumns) ?> (version <?= (int) $currentVersion ?>)</span></li>
            <li><strong>This period</strong><span><?= $submission ? 'Started · ' . number_format($rowCount) . ' row(s) · version ' . (int) $version : 'Not filled yet' ?></span></li>
            <li><strong>Status</strong><span><span class="status status-<?= esc($submission['workflow_status'] ?? 'draft') ?>"><?= esc($statusLabel) ?></span></span></li>
            <li><strong>Source</strong><span><?= $submission && $submission['source_name'] ? esc($submission['source_name']) : 'Not recorded yet' ?><?php if ($submission && $submission['source_url']): ?> · <a href="<?= esc($submission['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Open</a><?php endif ?></span></li>
            <?php if ($submission && ! empty($submission['notes'])): ?>
                <li><strong>Notes</strong><span><?= esc($submission['notes']) ?></span></li>
            <?php endif ?>
            <?php if ($submission && (int) $version !== (int) $currentVersion): ?>
                <li><strong>Shape changed</strong><span>The questions changed after this period was started. Uploading will replace the old rows with the new shape.</span></li>
            <?php endif ?>
        </ul>
    </section>

    <?php if ($locked): ?>
        <div class="callout"><strong>With PPDO</strong><span>This table has been sent for review, so its rows are locked. It can be changed only if PPDO returns it for correction.</span></div>
    <?php elseif ($submission && $submission['workflow_status'] === 'returned_for_correction'): ?>
        <div class="callout"><strong>Returned for correction</strong><span><?= esc($submission['review_note'] ?: 'PPDO asked for a correction. Fix the rows and send the table again.') ?></span></div>
    <?php endif ?>

    <?php if (! $locked): ?>
    <section class="panel">
        <h2>Source</h2>
        <p class="muted small-note">Every table must cite where its figures come from before it can be sent to PPDO.</p>
        <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/source') ?>" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
            <label>Source name
                <input type="text" name="source_name" maxlength="255" required value="<?= esc($submission['source_name'] ?? '') ?>" placeholder="PSA, 2020 Census of Population and Housing">
            </label>
            <label>Source link
                <input type="url" name="source_url" maxlength="1000" value="<?= esc($submission['source_url'] ?? '') ?>" placeholder="https://">
            </label>
            <label class="wide">Notes
                <textarea name="notes" rows="2"><?= esc($submission['notes'] ?? '') ?></textarea>
            </label>
            <div class="form-actions">
                <button class="button secondary">Save source</button>
            </div>
        </form>
    </section>
    <?php endif ?>

    <?php if (! $currentColumns): ?>
        <div class="callout"><strong>Questions not set</strong><span>An administrator must set this table's questions before it can be filled.</span></div>
    <?php else: ?>
        <?php if (! $locked): ?>
        <section class="panel">
            <h2>Take the template, then upload the filled sheet</h2>
            <p class="muted small-note">The template carries this table's own headings, plus one example line that is ignored when uploaded. Nothing is saved until the check passes.</p>
            <div class="form-actions" style="justify-content:flex-start;">
                <a class="button secondary" href="<?= site_url('data-forms/' . $form['id'] . '/template') ?>">Download the template (CSV)</a>
                <a class="button secondary" href="<?= site_url('data-forms/' . $form['id'] . '/template?format=xlsx') ?>">Download the template (Excel)</a>
            </div>

            <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/check') ?>" enctype="multipart/form-data" class="form-grid" style="margin-top:16px;">
                <?= csrf_field() ?>
                <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                <label>Filled sheet (CSV or Excel)
                    <input type="file" name="sheet" accept=".csv,.xlsx,.xls,text/csv" required>
                </label>
                <div class="form-actions" style="margin-top:0;align-self:end;">
                    <button class="button primary">Check the sheet</button>
                </div>
            </form>
        </section>

        <?php if (! empty($preview)): ?>
            <section class="panel">
                <h2>Check result — <?= esc($preview['file_name']) ?></h2>
                <ul class="simple-list">
                    <li><strong>Rows ready to save</strong><span><?= number_format((int) $preview['ready']) ?></span></li>
                    <li><strong>Problems</strong><span><?= number_format((int) $preview['problem_count']) ?></span></li>
                    <li><strong>Rows already saved for this period</strong><span><?= number_format((int) $preview['existing']) ?></span></li>
                    <?php if (! empty($preview['missing'])): ?>
                        <li><strong>Required headings missing</strong><span><?= esc(implode(', ', $preview['missing'])) ?></span></li>
                    <?php endif ?>
                    <?php if (! empty($preview['unmatched'])): ?>
                        <li><strong>Headings ignored</strong><span><?= esc(implode(', ', $preview['unmatched'])) ?></span></li>
                    <?php endif ?>
                </ul>

                <?php if (! empty($preview['problems'])): ?>
                    <h3 style="margin-top:18px;">Nothing was saved</h3>
                    <div class="table-scroll">
                        <table>
                            <thead><tr><th>Line</th><th>Problem</th></tr></thead>
                            <tbody>
                            <?php foreach ($preview['problems'] as $problem): ?>
                                <tr><td><?= $problem['row'] > 0 ? number_format((int) $problem['row']) : '—' ?></td><td><?= esc($problem['problem']) ?></td></tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ((int) $preview['problem_count'] > count($preview['problems'])): ?>
                        <p class="muted small-note">Showing the first <?= count($preview['problems']) ?> of <?= number_format((int) $preview['problem_count']) ?> problems.</p>
                    <?php endif ?>
                    <p class="muted small-note">Fix the sheet and upload it again.</p>
                <?php else: ?>
                    <?php if (! empty($preview['sample'])): ?>
                        <h3 style="margin-top:18px;">First rows of the sheet</h3>
                        <div class="table-scroll">
                            <table>
                                <thead><tr><?php foreach ($currentColumns as $column): ?><th><?= esc($column['heading']) ?></th><?php endforeach ?></tr></thead>
                                <tbody>
                                <?php foreach ($preview['sample'] as $sample): ?>
                                    <tr><?php foreach ($currentColumns as $column): ?><td><?= esc((string) ($sample['data'][$column['column_key']] ?? '')) ?></td><?php endforeach ?></tr>
                                <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif ?>

                    <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/commit') ?>" class="admin-form" style="margin-top:16px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                        <label>When saving
                            <select name="mode">
                                <option value="replace">Replace the rows saved for this period</option>
                                <option value="append" <?= (int) $preview['existing'] === 0 ? 'selected' : '' ?>>Add after the rows already saved</option>
                            </select>
                        </label>
                        <div class="form-actions">
                            <button class="button primary">Save <?= number_format((int) $preview['ready']) ?> row(s)</button>
                        </div>
                    </form>
                <?php endif ?>
            </section>
        <?php endif ?>
        <?php endif ?>
    <?php endif ?>

    <?php if (! $locked && $currentColumns && (! $submission || (int) $version === (int) $currentVersion)): ?>
        <section class="panel">
            <h2>Add a row</h2>
            <p class="muted small-note">Type one row here, or use the CSV upload above for many rows at once.</p>
            <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/rows') ?>" class="admin-form">
                <?= csrf_field() ?>
                <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                <?php $cityNames = array_column($cities ?? [], 'name', 'id'); ?>
                <?php foreach ($currentColumns as $column): ?>
                    <?php
                    $geoKey = strtolower($column['heading'] . ' ' . $column['column_key']);
                    $isBarangayGeo = $column['data_type'] === 'GEOGRAPHY' && str_contains($geoKey, 'barangay');
                    ?>
                    <label><?= esc($column['heading']) ?><?= $column['unit'] ? ' (' . esc($column['unit']) . ')' : '' ?>
                        <?php if ($column['data_type'] === 'GEOGRAPHY'): ?>
                            <?php if ($isBarangayGeo): ?>
                                <select class="geo-city" data-target="geo-br-<?= esc($column['column_key'], 'attr') ?>">
                                    <option value="">Select city / municipality</option>
                                    <?php foreach ($cities as $city): ?><option value="<?= (int) $city['id'] ?>"><?= esc($city['name']) ?></option><?php endforeach ?>
                                </select>
                                <select id="geo-br-<?= esc($column['column_key'], 'attr') ?>" name="q[<?= esc($column['column_key'], 'attr') ?>]" <?= (int) $column['is_required'] === 1 ? 'required' : '' ?>>
                                    <option value="">Select barangay</option>
                                    <?php foreach ($barangays as $barangay): ?><option value="geo:<?= (int) $barangay['id'] ?>" data-city="<?= (int) $barangay['parent_id'] ?>"><?= esc($barangay['name']) ?> · <?= esc($cityNames[$barangay['parent_id']] ?? '') ?></option><?php endforeach ?>
                                </select>
                            <?php else: ?>
                                <select name="q[<?= esc($column['column_key'], 'attr') ?>]" <?= (int) $column['is_required'] === 1 ? 'required' : '' ?>>
                                    <option value="">Select city / municipality</option>
                                    <?php foreach ($cities as $city): ?><option value="geo:<?= (int) $city['id'] ?>"><?= esc($city['name']) ?></option><?php endforeach ?>
                                </select>
                            <?php endif ?>
                        <?php elseif ($column['data_type'] === 'SELECT'): ?>
                            <?php $choices = json_decode((string) ($column['options_json'] ?? ''), true) ?: []; ?>
                            <select name="q[<?= esc($column['column_key'], 'attr') ?>]" <?= (int) $column['is_required'] === 1 ? 'required' : '' ?>>
                                <option value="">—</option>
                                <?php foreach ($choices as $choice): ?><option value="<?= esc($choice, 'attr') ?>"><?= esc($choice) ?></option><?php endforeach ?>
                            </select>
                        <?php else: ?>
                            <input type="text" name="q[<?= esc($column['column_key'], 'attr') ?>]"
                                   placeholder="<?= esc(\App\Libraries\FormSchema::exampleFor((string) $column['data_type'], (string) $column['heading'])) ?>"
                                   <?= in_array($column['data_type'], ['NUMBER', 'DECIMAL', 'PERCENT', 'CURRENCY'], true) ? 'inputmode="numeric"' : '' ?>
                                   <?= (int) $column['is_required'] === 1 ? 'required' : '' ?>>
                        <?php endif ?>
                    </label>
                <?php endforeach ?>
                <div class="form-actions">
                    <button class="button primary">Add this row</button>
                </div>
            </form>
        </section>
    <?php endif ?>

    <?php if ($submission && $rowCount > 0): ?>
        <section class="panel table-panel">
            <h2 style="padding:18px 20px 8px;">Saved data <small><?= number_format($rowCount) ?> row(s)</small></h2>
            <div class="table-scroll">
                <table>
                    <thead><tr><?php foreach ($columns as $column): ?><th><?= esc($column['heading']) ?></th><?php endforeach ?><?php if (! $locked): ?><th></th><?php endif ?></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($columns as $column): ?><td><?= esc(\App\Libraries\Display::formValue($row['values'][$column['column_key']] ?? '', $column)) ?></td><?php endforeach ?>
                            <?php if (! $locked): ?>
                                <td>
                                    <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/rows/' . $row['id'] . '/delete') ?>" onsubmit="return confirm('Remove this row?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                                        <button class="button danger compact">Remove</button>
                                    </form>
                                </td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                    <?php $totalColumns = \App\Libraries\FormTotals::totalColumns($columns); $totals = \App\Libraries\FormTotals::sums($totalRows ?? $rows, $columns); ?>
                    <?php if ($totalColumns): ?>
                        <tfoot>
                        <tr style="font-weight:700;background:#eef2f5">
                            <td><strong>TOTAL</strong><?php if (isset($totals[$columns[0]['column_key']])): ?> <?= esc(\App\Libraries\FormTotals::format($totals[$columns[0]['column_key']], $columns[0])) ?><?php endif ?></td>
                            <?php foreach (array_slice($columns, 1) as $column): ?>
                                <td><?= isset($totals[$column['column_key']]) ? esc(\App\Libraries\FormTotals::format($totals[$column['column_key']], $column)) : '' ?></td>
                            <?php endforeach ?>
                            <?php if (! $locked): ?><td></td><?php endif ?>
                        </tr>
                        </tfoot>
                    <?php endif ?>
                </table>
            </div>
            <div class="form-actions" style="padding:0 20px 18px;justify-content:flex-start;">
                <a class="button secondary" href="<?= site_url('data-forms/' . $form['id'] . '/export?period_id=' . (int) $periodId) ?>">Download the saved data (CSV)</a>
                <a class="button secondary" href="<?= site_url('data-forms/' . $form['id'] . '/export?period_id=' . (int) $periodId . '&format=xlsx') ?>">Download the saved data (Excel)</a>
                <?php if (! $locked): ?>
                    <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/clear') ?>" onsubmit="return confirm('Clear every row saved for this period?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                        <button class="button danger">Clear the rows</button>
                    </form>
                <?php endif ?>
            </div>
            <?php if (! $locked): ?>
                <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/submit') ?>" class="form-actions" style="padding:0 20px 18px;justify-content:flex-start;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                    <button class="button primary">Send to PPDO for review</button>
                </form>
            <?php else: ?>
                <p class="muted small-note" style="padding:0 20px 18px;">Rows are locked while PPDO reviews this table.</p>
            <?php endif ?>
            <?php if ($rowCount > count($rows)): ?>
                <p class="muted small-note" style="padding:0 20px 18px;">Showing the first <?= number_format(count($rows)) ?> of <?= number_format($rowCount) ?> rows. Download the CSV for all of them.</p>
            <?php endif ?>
        </section>

        <?php if ($uploads): ?>
            <section class="panel table-panel">
                <h2 style="padding:18px 20px 8px;">Upload history</h2>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>File</th><th>Rows written</th><th>Replaced</th><th>When</th></tr></thead>
                        <tbody>
                        <?php foreach ($uploads as $upload): ?>
                            <tr>
                                <td><?= esc($upload['file_name'] ?? '—') ?></td>
                                <td><?= number_format((int) $upload['rows_written']) ?></td>
                                <td><?= number_format((int) $upload['rows_replaced']) ?></td>
                                <td><?= esc($upload['created_at'] ?? '') ?></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif ?>
    <?php endif ?>
<?php endif ?>
<?php if ($submission): ?>
    <?php $uploadUrl = site_url('submissions/' . $submission['id'] . '/documents'); ?>
    <?= $this->include('partials/source_documents') ?>
<?php endif ?>


<script>
(function () {
    document.querySelectorAll('.geo-city').forEach(function (city) {
        var target = document.getElementById(city.dataset.target);
        if (!target) return;
        var all = Array.prototype.slice.call(target.options).slice(1);
        function filter() {
            var selected = target.value;
            target.innerHTML = '<option value="">Select barangay</option>';
            all.forEach(function (option) {
                if (option.dataset.city === city.value) target.appendChild(option.cloneNode(true));
            });
            for (var i = 0; i < target.options.length; i++) {
                if (target.options[i].value === selected) { target.value = selected; break; }
            }
        }
        city.addEventListener('change', filter);
        filter();
    });
})();
</script>
<?= $this->endSection() ?>
