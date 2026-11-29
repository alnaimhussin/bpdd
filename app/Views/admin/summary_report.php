<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA OVERSIGHT</div>
        <h1>Summary report</h1>
        <p class="muted">A one-page summary of tables, submissions, rows and maps by sector and status.</p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('summary-report.pdf' . ($tagId > 0 ? '?tag_id=' . (int) $tagId : '')) ?>">Download PDF</a>
        <button type="button" class="button primary" onclick="window.print()">Print</button>
    </div>
</div>

<section class="panel">
    <form method="get" action="<?= site_url('summary-report') ?>" class="form-actions" style="justify-content:flex-start;margin:0">
        <label style="max-width:360px;">Cross-cutting tag
            <select name="tag_id">
                <option value="">All indicators</option>
                <?php foreach ($tags as $tag): ?><option value="<?= (int) $tag['id'] ?>" <?= (int) $tagId === (int) $tag['id'] ? 'selected' : '' ?>><?= esc($tag['name']) ?></option><?php endforeach ?>
            </select>
        </label>
        <button class="button secondary">Apply</button>
        <?php if ($tagId > 0): ?><a class="button secondary compact" href="<?= site_url('summary-report') ?>">Clear</a><?php endif ?>
    </form>
    <?php if ($tagId > 0): ?><p class="muted small-note" style="padding:10px 20px 0;">Tables and indicators are filtered by <strong><?= esc($selectedTag ?? 'tag') ?></strong>. Maps are not tagged and remain unfiltered.</p><?php endif ?>
</section>

<section class="panel">
    <?= $this->include('reports/summary_content') ?>
</section>

<style>
    @media print {
        .main-sidebar, .main-header, .main-footer, .page-heading .form-actions { display: none !important; }
        .content-wrapper, .content { margin: 0 !important; padding: 0 !important; }
        .panel { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
        .summary-report { font-size: 10px; }
    }
</style>
<?= $this->endSection() ?>
