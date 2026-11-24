<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">PUBLISHED DATA</div>
        <h1>Published observations</h1>
        <p class="muted">Validated indicator values that PPDO has published for public information.</p>
    </div>
</div>

<form method="get" action="<?= site_url('published-observations') ?>" class="form-actions" style="margin:0 0 14px;justify-content:flex-start">
    <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Indicator name or code" style="max-width:300px">
    <button class="button secondary compact">Search</button>
    <?php if ($search !== ''): ?><a class="button secondary compact" href="<?= site_url('published-observations') ?>">Clear</a><?php endif ?>
</form>

<section class="panel table-panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Indicator</th><th>Sector</th><th>Period</th><th>Geography</th><th>Value</th><th></th></tr></thead>
            <tbody>
            <?php if (! $rows): ?>
                <tr><td colspan="6" class="empty">No published observation is available yet.</td></tr>
            <?php endif ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= esc($row['indicator_name']) ?><small><?= esc($row['indicator_code']) ?></small></td>
                    <td><?= esc($row['sector_name']) ?></td>
                    <td><?= esc($row['period_label']) ?></td>
                    <td><?= esc($row['geography']) ?></td>
                    <td><?= $row['numeric_value'] === null ? esc(ucwords(str_replace('_', ' ', $row['value_state']))) : esc(\App\Libraries\Display::number($row['numeric_value'], (string) $row['unit']) . ' ' . $row['unit']) ?></td>
                    <td><a class="table-link" href="<?= site_url('published-observations/' . $row['id']) ?>">Open &rarr;</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $this->include('partials/pager') ?>
</section>
<?= $this->endSection() ?>
