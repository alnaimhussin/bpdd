<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DATA OVERSIGHT</div>
        <h1>Summary report</h1>
        <p class="muted">A one-page summary of tables, submissions, rows and maps by sector and status.</p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('summary-report.pdf') ?>">Download PDF</a>
        <button type="button" class="button primary" onclick="window.print()">Print</button>
    </div>
</div>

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
