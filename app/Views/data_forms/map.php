<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow"><?= esc($form['code']) ?></div>
        <h1>Map the spreadsheet columns</h1>
        <p class="muted"><?= esc($fileName) ?> — some headings did not match this table's questions. Choose the question for each column, then check the sheet again.</p>
    </div>
    <a class="button secondary" href="<?= site_url('data-forms/' . $form['id'] . '?period_id=' . $periodId) ?>">Back to the table</a>
</div>

<section class="panel">
    <h2>Columns in the file</h2>
    <form method="post" action="<?= site_url('data-forms/' . $form['id'] . '/map') ?>" class="admin-form">
        <?= csrf_field() ?>
        <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">

        <div class="table-scroll" style="grid-column:1/-1">
            <table>
                <thead><tr><th>Sheet heading</th><th>Example value</th><th>Question it answers</th></tr></thead>
                <tbody>
                <?php foreach ($headings as $heading): ?>
                    <tr>
                        <td><strong><?= esc($heading) ?></strong></td>
                        <td><?= esc((string) ($sample[0][$heading] ?? '')) ?></td>
                        <td>
                            <select name="map[<?= esc($heading, 'attr') ?>]">
                                <option value="">Ignore this column</option>
                                <?php foreach ($columns as $column): ?>
                                    <option value="<?= esc($column['column_key'], 'attr') ?>" <?= ($matched[$heading] ?? '') === $column['column_key'] ? 'selected' : '' ?>>
                                        <?= esc($column['heading']) ?><?= (int) $column['is_required'] === 1 ? ' (required)' : '' ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <div class="form-actions">
            <button class="button primary">Check the mapped sheet</button>
        </div>
    </form>
    <p class="muted small-note">A question marked required must receive a column. Unmapped required questions cannot be checked; map a column to each or cancel and correct the file.</p>
</section>
<?= $this->endSection() ?>
