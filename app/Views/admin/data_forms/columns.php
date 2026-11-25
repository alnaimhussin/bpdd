<?= $this->extend('layouts/main') ?>
<?= $this->section('styles') ?>
<style>
    section.panel + section.panel{margin-top:24px}
    .columns-table { min-width: 1320px; }
    .columns-table input[type="text"], .columns-table input[type="number"], .columns-table select {
        width: 100%; min-width: 100px; padding: 7px 8px; font-size: 12px;
        border: 1px solid #cfdbe3; border-radius: 6px; background: #fff;
    }
    .columns-table input[name*="[heading]"] { min-width: 160px; }
    .columns-table input[name*="[column_key]"] { min-width: 130px; }
    .columns-table select { min-width: 140px; }
    .columns-table td { vertical-align: top; }
    .columns-table .tick { text-align: center; }
    .columns-table .tick input { width: auto; }
    .columns-table .narrow { min-width: 70px; }
    .columns-table .tiny { min-width: 56px; }
    .columns-table .remove { border: 1px solid #f0cdcf; background: #fff0f0; color: #a63c45; border-radius: 6px; width: 26px; height: 26px; cursor: pointer; }
    .paste-box { width: 100%; min-height: 110px; font-family: Consolas, monospace; font-size: 12px; padding: 10px; border: 1px solid #cfdbe3; border-radius: 8px; }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($form['code']) ?> · VERSION <?= (int) $form['current_version'] ?></div>
        <h1>Questions — <?= esc($form['title']) ?></h1>
        <p class="muted">Each column is a question an office answers in every row it fills.</p>
    </div>
    <a class="button secondary" href="<?= site_url('admin/data-forms/' . $form['id']) ?>">Back to the table</a>
</div>

<?php if ($hasData): ?>
    <div class="callout">
        <strong>This table already has submissions</strong>
        <span>Saving a new shape creates the next version, so earlier submissions keep the questions they were filled against. They stay readable.</span>
    </div>
<?php endif ?>

<section class="panel">
    <h2>Read the headings from pasted text</h2>
    <p class="muted small-note">Copy the column headings out of the document or a spreadsheet — one to a line, or tab-separated. Types are guessed from the words and can be corrected below.</p>
    <form method="post" action="<?= site_url('admin/data-forms/' . $form['id'] . '/questions/paste') ?>">
        <?= csrf_field() ?>
        <textarea class="paste-box" name="headings" placeholder="City / Municipality&#9;Population&#9;Households&#9;Land Area"></textarea>
        <div class="form-actions">
            <button class="button secondary">Read these headings in</button>
        </div>
    </form>
</section>

<section class="panel">
    <form method="post" action="<?= site_url('admin/data-forms/' . $form['id'] . '/questions') ?>">
        <?= csrf_field() ?>
        <div class="table-scroll">
            <table class="columns-table">
                <thead>
                    <tr>
                        <th>Heading</th><th>Key (blank = auto)</th><th>Type</th><th>Unit</th>
                        <th class="narrow">Min</th><th class="narrow">Max</th><th>List options</th><th>Help text</th><th>Linked indicator</th>
                        <th class="tick">Required</th><th class="tick">Total</th><th></th>
                    </tr>
                </thead>
                <tbody id="columnRows">
                <?php $rows = $columns ?: [null]; ?>
                <?php foreach ($rows as $i => $column): ?>
                    <?php $optionsText = ''; if (! empty($column['options_json'])) { $decoded = json_decode((string) $column['options_json'], true); $optionsText = is_array($decoded) ? implode(', ', $decoded) : ''; } ?>
                    <tr>
                        <td><input type="text" name="columns[<?= $i ?>][heading]" maxlength="180" value="<?= esc($column['heading'] ?? '') ?>" placeholder="Heading"></td>
                        <td><input type="text" name="columns[<?= $i ?>][column_key]" maxlength="60" value="<?= esc($column['column_key'] ?? '') ?>" placeholder="made automatically"></td>
                        <td>
                            <select name="columns[<?= $i ?>][data_type]">
                                <?php foreach ($types as $code => $label): ?>
                                    <option value="<?= esc($code) ?>" <?= ($column['data_type'] ?? 'TEXT') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                                <?php endforeach ?>
                            </select>
                        </td>
                        <td><input type="text" name="columns[<?= $i ?>][unit]" maxlength="40" value="<?= esc($column['unit'] ?? '') ?>" placeholder="persons"></td>
                        <td><input type="number" step="any" name="columns[<?= $i ?>][min_value]" value="<?= esc((string) ($column['min_value'] ?? '')) ?>"></td>
                        <td><input type="number" step="any" name="columns[<?= $i ?>][max_value]" value="<?= esc((string) ($column['max_value'] ?? '')) ?>"></td>
                        <td><input type="text" name="columns[<?= $i ?>][options_text]" value="<?= esc($optionsText) ?>" placeholder="for a list"></td>
                        <td><input type="text" name="columns[<?= $i ?>][help_text]" maxlength="255" value="<?= esc($column['help_text'] ?? '') ?>"></td>
                        <td><select name="columns[<?= $i ?>][linked_indicator_id]"><option value="">— none —</option><?php foreach ($indicators as $indicatorId => $indicatorLabel): ?><option value="<?= (int) $indicatorId ?>" <?= (int) ($column['linked_indicator_id'] ?? 0) === (int) $indicatorId ? 'selected' : '' ?>><?= esc($indicatorLabel) ?></option><?php endforeach ?></select></td>
                        <td class="tick">
                            <input type="hidden" name="columns[<?= $i ?>][is_required]" value="0">
                            <input type="checkbox" name="columns[<?= $i ?>][is_required]" value="1" <?= $column === null || (int) ($column['is_required'] ?? 1) === 1 ? 'checked' : '' ?>>
                        </td>
                        <td class="tick">
                            <input type="hidden" name="columns[<?= $i ?>][is_total]" value="0">
                            <input type="checkbox" name="columns[<?= $i ?>][is_total]" value="1" <?= (int) ($column['is_total'] ?? 0) === 1 ? 'checked' : '' ?>>
                        </td>
                        <td><button type="button" class="remove" onclick="this.closest('tr').remove()" aria-label="Remove this question">×</button></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <div class="form-actions">
            <button type="button" class="button secondary" id="addColumn">＋ Add a question</button>
            <button class="button primary">Save the questions</button>
            <a class="button secondary" href="<?= site_url('admin/data-forms/' . $form['id']) ?>">Cancel</a>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
    var nextIndex = <?= count($columns) + 5 ?>;
    var add = document.getElementById('addColumn');
    var body = document.getElementById('columnRows');

    add.addEventListener('click', function () {
        var template = body.querySelector('tr');
        var row = template.cloneNode(true);
        row.querySelectorAll('input, select').forEach(function (el) {
            var name = el.getAttribute('name');
            if (name) {
                el.setAttribute('name', name.replace(/columns\[\d+\]/, 'columns[' + nextIndex + ']'));
            }
            if (el.type === 'checkbox') {
                el.checked = el.name.indexOf('is_required') !== -1;
            } else if (el.tagName === 'SELECT') {
                el.selectedIndex = 0;
            } else {
                el.value = '';
            }
        });
        body.appendChild(row);
        nextIndex++;
        row.querySelector('input[type="text"]').focus();
    });
})();
</script>
<?= $this->endSection() ?>
