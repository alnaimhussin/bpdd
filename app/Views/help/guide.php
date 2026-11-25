<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">HELP</div>
        <h1>User guide</h1>
        <p class="muted">Step-by-step instructions for the Basilan Provincial Development Data Bank.</p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('dashboard') ?>">Back to overview</a>
        <button type="button" class="button primary" onclick="window.print()">Print guide</button>
    </div>
</div>

<section class="panel guide-toc">
    <h2>On this page</h2>
    <ol>
        <li><a href="#sign-in">Sign in and secure your account</a></li>
        <li><a href="#overview">Read the overview</a></li>
        <li><a href="#enter-data">Enter indicator data</a></li>
        <li><a href="#data-table">Fill and submit a data table</a></li>
        <li><a href="#reviews">Review and publish submissions</a></li>
        <li><a href="#reports">Reports, printing and dashboards</a></li>
        <li><a href="#administration">Administration</a></li>
        <li><a href="#protection">Data protection, backups and troubleshooting</a></li>
    </ol>
</section>

<section class="panel guide-section" id="sign-in">
    <h2>1. Sign in and secure your account</h2>
    <ol>
        <li>Open <code>/login</code> in the browser.</li>
        <li>Enter your <strong>username or email</strong> and password. Accounts created without an email must use the username.</li>
        <li>If this is a temporary password, BPDD opens <strong>Change your password</strong> after sign-in.</li>
        <li>Enter the temporary password once, then choose a new password of at least <strong>8 characters</strong> and confirm it.</li>
        <li>After saving, you are taken to the Planning overview.</li>
        <li>Use <strong>Log Out</strong> at the bottom of the sidebar when you finish, especially on a shared computer.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/login.jpg') ?>" alt="BPDD sign-in page"><figcaption>The sign-in page. Temporary accounts are asked to change their password.</figcaption></figure>
</section>

<section class="panel guide-section" id="overview">
    <h2>2. Read the overview</h2>
    <ol>
        <li><strong>Overview</strong> shows the number of sectors, active indicators, observations and anything waiting for PPDO review.</li>
        <li>The <strong>Development sectors</strong> cards summarise indicators and observations per sector. Select <em>Open sector data</em> to see its indicator entries.</li>
        <li>Use <strong>Reminders</strong> (when shown) to jump to items that need attention.</li>
        <li>The <strong>Indicators</strong> table lists each active indicator with its code, definition, unit, classification, entry count and latest visible value.</li>
        <li>Select an indicator code to open its observations, or <em>Open indicator data</em> for the full list.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/overview.jpg') ?>" alt="Planning overview with metric cards, sector cards and indicator table"><figcaption>The Planning overview: summary cards, sector cards and the detailed indicator list.</figcaption></figure>
</section>

<section class="panel guide-section" id="enter-data">
    <h2>3. Enter indicator data</h2>
    <p>Use this when you have one value for one indicator, period and geographic unit.</p>
    <ol>
        <li>Go to <strong>Data entry → Enter data</strong>.</li>
        <li>Choose the <strong>indicator</strong>, <strong>reporting period</strong> and <strong>geographic unit</strong>.</li>
        <li>Set the <strong>value state</strong> — reported, estimated or provisional for a number; not applicable/not reported/suppressed/restricted when there is no number.</li>
        <li>Type the numeric value. Person counts accept whole numbers only; rates and densities accept decimals.</li>
        <li>Enter a <strong>source name</strong> (required) and optional source URL and quality note.</li>
        <li>Submit the record. It is saved as a draft for your office.</li>
        <li>Open the observation from the confirmation/list and select <strong>Submit to PPDO</strong> when it is ready for review.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/observations-new.jpg') ?>" alt="Enter observation form"><figcaption>Entering a single indicator value with its source and classification.</figcaption></figure>
</section>

<section class="panel guide-section" id="data-table">
    <h2>4. Fill and submit a data table</h2>
    <p>Data tables hold many rows — for example, population by municipality. Complete these steps in order.</p>
    <ol>
        <li>Go to <strong>Data entry → Data tables</strong> and open the table assigned to your office.</li>
        <li>Choose the <strong>reporting period</strong> at the top of the table.</li>
        <li>Read the <strong>Source</strong> panel: enter where the figures come from, add the source link and any notes, then choose <strong>Save source</strong>. Every table must cite its source before it can be sent to PPDO.</li>
        <li>In the template panel, select <strong>Download the template (CSV)</strong> or <strong>Download the template (Excel)</strong>.</li>
        <li>Fill one row per geographic unit or record in the downloaded file. Keep the headings exactly as provided; the example row is ignored.</li>
        <li>Upload the filled sheet under <strong>Filled sheet</strong> and select <strong>Check the sheet</strong>. BPDD validates headings, numbers, geography and duplicates.</li>
        <li>Fix any errors shown, then re-upload and check again.</li>
        <li>When the check passes, the rows are saved as a draft. Review the entered rows.</li>
        <li>Select <strong>Submit to PPDO</strong> when the table is complete.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/table-entry.jpg') ?>" alt="Data table page with source, template and upload panels"><figcaption>A data table page: period selector, source, template download and sheet upload.</figcaption></figure>
</section>

<section class="panel guide-section" id="reviews">
    <h2>5. Review and publish submissions</h2>
    <p>PPDO reviewers and approvers use this workflow.</p>
    <ol>
        <li>Go to <strong>Reviews and approvals → Data reviews</strong> to see submitted tables.</li>
        <li>Open a submission and check its source, rows, geography and classification.</li>
        <li>Choose <strong>Validate</strong> if correct, or <strong>Return for correction</strong> with a review note explaining what must change.</li>
        <li>A validated submission is ready for approval. An approver opens it and chooses <strong>Approve and publish</strong>.</li>
        <li>Published tables appear under <strong>Data library → Published tables</strong> for the roles allowed to see that classification.</li>
        <li><strong>Submission progress</strong> tracks every submission and its current status; filters cover status, office and period.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/reviews.jpg') ?>" alt="Data reviews list"><figcaption>Data reviews: open a submission to validate, return or publish it.</figcaption></figure>
</section>

<section class="panel guide-section" id="reports">
    <h2>6. Reports, printing and dashboards</h2>
    <ol>
        <li><strong>Data dashboard</strong> — charts of tables by sector, submission status, maps by sector and map-image coverage, plus a table-value chart and print coverage bars.</li>
        <li><strong>Summary report</strong> — one-page counts for indicators, tables, submissions, rows and maps, with <strong>Print</strong> and <strong>Download PDF</strong>.</li>
        <li><strong>Submission progress</strong> — every submission with its office, period, status, rows and review note. Export the filtered list to CSV.</li>
        <li><strong>Data register report</strong> — all tables and maps with filters for sector, sub-sector, department and city/municipality.</li>
        <li>On the data register report use <strong>Print with data</strong> for every table plus its latest entered rows and the map register, or <strong>Print all maps</strong> for one map per page with its image.</li>
        <li>On a published table, <strong>Print</strong> opens the table with answers only; the PDF download carries the table and its source.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/data-dashboard.jpg') ?>" alt="Data dashboard charts"><figcaption>The Data dashboard with coverage, charts and table-value visualisation.</figcaption></figure>
    <figure><img src="<?= base_url('assets/img/guide/summary-report.jpg') ?>" alt="Summary report"><figcaption>The Summary report, printable or downloadable as PDF.</figcaption></figure>
    <figure><img src="<?= base_url('assets/img/guide/data-report.jpg') ?>" alt="Data register report with filters"><figcaption>Data register report with sector, sub-sector, department and city/municipality filters.</figcaption></figure>
</section>

<section class="panel guide-section" id="administration">
    <h2>7. Administration</h2>
    <p>Administrators and PPDO administrators configure the data bank. Use the sidebar under <strong>Data configuration</strong> and <strong>System administration</strong>.</p>
    <ol>
        <li><strong>Catalogs and offices</strong> — add sectors/sub-sectors, offices, indicators, indicator-to-office assignments, reporting periods and geographic units. Use the tabs to move between them.</li>
        <li><strong>Table register</strong> — add a table, set its questions, and choose <strong>Edit</strong> to change its supplying office, sector, sub-sector, classification or status. The register is the only place to change who owns a table.</li>
        <li><strong>Table register report</strong> — open <strong>Reports → Data register report</strong> for the filterable register and print options.</li>
        <li><strong>Maps</strong> — add a map record, choose sector, sub-sector, supplying office and city/municipality, and upload a PNG/JPEG/WebP image up to 8 MB. Edit an existing map to attach its image or correct its location.</li>
        <li><strong>User accounts</strong> — create an account, set its role and office, reset a temporary password, or deactivate it. Temporary passwords must be at least 8 characters.</li>
        <li><strong>Cross-cutting tags</strong> — create tags and attach them to indicators for GAD, climate, SDG and similar lenses.</li>
        <li><strong>Geography map</strong> — import the PSGC CSV or a GeoJSON boundary file, or add a single city/municipality. Units with a shape appear on the OpenStreetMap basemap.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/table-register.jpg') ?>" alt="Table register list"><figcaption>Table register: use Edit on a row to change the supplying office.</figcaption></figure>
    <figure><img src="<?= base_url('assets/img/guide/user-accounts.jpg') ?>" alt="User accounts page"><figcaption>User accounts: create accounts and assign roles and offices.</figcaption></figure>
    <figure><img src="<?= base_url('assets/img/guide/maps.jpg') ?>" alt="Maps register"><figcaption>Maps: metadata, source and image upload for PDPFP/PDIP maps.</figcaption></figure>
    <figure><img src="<?= base_url('assets/img/guide/geography.jpg') ?>" alt="Geography map"><figcaption>Geography map with imported boundaries.</figcaption></figure>
</section>

<section class="panel guide-section" id="protection">
    <h2>8. Data protection, backups and troubleshooting</h2>
    <ol>
        <li><strong>Restricted data</strong> — only the system administrator and data protection officer can open this register or export restricted observations.</li>
        <li><strong>Audit log</strong> — records who opened restricted data, changed records and exported files.</li>
        <li><strong>Export approvals</strong> — request approval before downloading confidential or restricted datasets; an approval covers one dataset for seven days.</li>
        <li><strong>Backups</strong> — the system administrator creates a backup ZIP of the database and uploaded files. Restore is a command-line action: put the site in maintenance mode, then run the documented restore command.</li>
        <li><strong>403 “action not allowed”</strong> — usually an expired page or a file larger than the server limit. Refresh the page, sign in again and retry with a smaller file.</li>
        <li><strong>Map images do not appear</strong> — check the map record has an image and that the file is PNG, JPEG or WebP under 8 MB.</li>
        <li><strong>Cannot submit a table</strong> — confirm the source is saved, the sheet check passed, and the reporting period is open.</li>
    </ol>
</section>

<style>
    .guide-toc{position:relative}
    .guide-toc ol{margin:8px 0 0;padding-left:22px;columns:2;column-gap:32px}
    .guide-toc li{margin:4px 0;break-inside:avoid}
    .guide-section{margin-top:24px}
    .guide-section h2{font-size:19px;margin:0 0 8px;padding-bottom:6px;border-bottom:1px solid var(--line)}
    .guide-section ol{padding-left:22px;margin:8px 0 14px}
    .guide-section li{margin:6px 0}
    .guide-section figure{margin:14px 0 0;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#f8fafc}
    .guide-section figure + figure{margin-top:14px}
    .guide-section img{display:block;width:100%;height:auto}
    .guide-section figcaption{padding:8px 12px;font-size:12px;color:#64748b;border-top:1px solid var(--line)}
    @media(max-width:700px){.guide-toc ol{columns:1}}
    @media print {
        .main-sidebar, .main-header, .main-footer, .page-heading .form-actions, .guide-toc { display:none !important; }
        .content-wrapper, .content { margin:0 !important; padding:0 !important; }
        .guide-section{break-inside:avoid;margin-top:16px}
        .guide-section img{max-height:110mm;object-fit:contain}
    }
</style>
<?= $this->endSection() ?>
