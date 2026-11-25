<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="eyebrow">HELP</div>
        <h1>User guide</h1>
        <p class="muted">Step-by-step instructions for every menu in the Basilan Provincial Development Data Bank, for every role.</p>
    </div>
    <div class="form-actions" style="margin-top:0">
        <a class="button secondary" href="<?= site_url('dashboard') ?>">Back to overview</a>
        <button type="button" class="button primary" onclick="window.print()">Print guide</button>
    </div>
</div>

<section class="panel guide-toc">
    <h2>On this page</h2>
    <ol>
        <li><a href="#getting-started">Getting started</a></li>
        <li><a href="#overview-group">Overview</a></li>
        <li><a href="#data-entry">Data entry</a></li>
        <li><a href="#data-library">Data library</a></li>
        <li><a href="#reports">Reports</a></li>
        <li><a href="#reviews">Reviews and approvals</a></li>
        <li><a href="#configuration">Data configuration</a></li>
        <li><a href="#system">System administration</a></li>
        <li><a href="#help-group">Help</a></li>
        <li><a href="#protection">Data protection</a></li>
    </ol>
</section>

<section class="panel guide-section" id="getting-started">
    <h2>Getting started</h2>
    <h3>Who sees what</h3>
    <table class="guide-table">
        <thead><tr><th>Role</th><th>Menus available</th></tr></thead>
        <tbody>
        <tr><td>Public viewer</td><td>Overview, Indicator data (published public), Published tables, Help</td></tr>
        <tr><td>Executive read-only</td><td>Overview, Data library, Reports, Help</td></tr>
        <tr><td>Office submitter / data steward</td><td>Overview, Data entry (own office), Data library, Help</td></tr>
        <tr><td>PPDO reviewer / approver</td><td>Overview, Data library, Reports, Reviews and approvals, Help</td></tr>
        <tr><td>PPDO administrator</td><td>All data menus, reports, reviews, data configuration, user accounts, Help</td></tr>
        <tr><td>Data protection officer</td><td>Overview, Reports, Data protection (restricted data, audit), Help</td></tr>
        <tr><td>System administrator</td><td>Every menu, including Mail queue and Backups</td></tr>
        </tbody>
    </table>

    <h3>1.1 Sign in</h3>
    <ol>
        <li>Open <code>/login</code>.</li>
        <li>Enter your <strong>username or email</strong> and password.</li>
        <li>If this is a temporary account, BPDD opens <strong>Change your password</strong>.</li>
        <li>Enter the temporary password, then a new password of at least <strong>8 characters</strong>, and confirm it.</li>
        <li>After saving you land on the Planning overview.</li>
        <li>Use <strong>Log Out</strong> at the bottom of the sidebar when finished.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/login.jpg') ?>" alt="BPDD sign-in"><figcaption>The sign-in page. Temporary accounts are asked to change their password.</figcaption></figure>
</section>

<section class="panel guide-section" id="overview-group">
    <h2>Overview</h2>
    <h3>2.1 Overview</h3>
    <p><strong>Who:</strong> all signed-in roles.</p>
    <ol>
        <li>The top cards show planning sectors, active indicators, observations and items waiting for PPDO review.</li>
        <li><strong>Development sectors</strong> summarise indicators and observations per sector; choose <em>Open sector data</em> to continue.</li>
        <li><strong>Reminders</strong> point to items needing attention.</li>
        <li>The <strong>Indicators</strong> table shows each indicator’s code, definition, unit, classification, entry count and latest visible value. Select a code to open its observations.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/overview.jpg') ?>" alt="Planning overview"><figcaption>The Planning overview with cards, sectors and detailed indicators.</figcaption></figure>

    <h3>2.2 Data dashboard</h3>
    <p><strong>Who:</strong> administrators and reviewers/approvers.</p>
    <ol>
        <li>Open <strong>Overview → Data dashboard</strong>.</li>
        <li>Review the coverage cards and the progress bars for submitted tables, published tables and map images.</li>
        <li>Use <strong>Chart a data table</strong> to choose a published table and a numeric question; the chart draws one bar per row.</li>
        <li>The lower charts show tables by sector, submission status, maps by sector and map-image coverage.</li>
        <li>Use <strong>Open table register</strong> to act on missing tables.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/data-dashboard.jpg') ?>" alt="Data dashboard"><figcaption>The Data dashboard with coverage, charts and table values.</figcaption></figure>
</section>

<section class="panel guide-section" id="data-entry">
    <h2>Data entry</h2>
    <h3>3.1 Enter data</h3>
    <p><strong>Who:</strong> office submitters/stewards, PPDO administrators and system administrators.</p>
    <ol>
        <li>Go to <strong>Data entry → Enter data</strong>.</li>
        <li>Choose the indicator, reporting period and geographic unit.</li>
        <li>Set the value state. For a number choose reported, estimated or provisional; otherwise choose the appropriate non-numeric state.</li>
        <li>Enter the value. Person counts accept whole numbers only; rates and densities accept decimals.</li>
        <li>Add the required source name, and optionally a source URL and quality note.</li>
        <li>Save the record as a draft, open it, then select <strong>Submit to PPDO</strong> when ready.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/observations-new.jpg') ?>" alt="Enter data form"><figcaption>Entering one indicator value with its source.</figcaption></figure>

    <h3>3.2 Data tables</h3>
    <p><strong>Who:</strong> office submitters/stewards and administrators.</p>
    <ol>
        <li>Go to <strong>Data entry → Data tables</strong> and open the table assigned to your office.</li>
        <li>Select the reporting period.</li>
        <li>In the <strong>Source</strong> panel enter the source name, link and notes, then choose <strong>Save source</strong>.</li>
        <li>Download the <strong>CSV</strong> or <strong>Excel</strong> template.</li>
        <li>Fill one row per geographic unit or record, keeping the headings unchanged. The example row is ignored.</li>
        <li>Upload the filled sheet and select <strong>Check the sheet</strong>.</li>
        <li>Fix any validation errors, then check again. On success the rows are saved as a draft.</li>
        <li>Review the rows and select <strong>Submit to PPDO</strong>.</li>
    </ol>
    <p><strong>Automatic totals.</strong> When an administrator ticks <strong>TOTAL</strong> on a numeric question, the table shows a TOTAL row:</p>
    <ul>
        <li>Whole numbers, decimals, currency and land area are <strong>summed</strong>.</li>
        <li>Questions with unit <strong>%</strong> are <strong>averaged</strong>, because adding percentages together is misleading.</li>
        <li>A manually entered row labelled Total is excluded so it is not counted twice.</li>
        <li>The TOTAL row appears on screen, in published tables and in printed reports; it is calculated, not saved as another row.</li>
    </ul>
    <figure><img src="<?= base_url('assets/img/guide/table-entry.jpg') ?>" alt="Data table page"><figcaption>A data table with its period, source, template and upload panels.</figcaption></figure>

    <h3>3.3 Projects</h3>
    <p><strong>Who:</strong> office stewards/submitters and administrators.</p>
    <ol>
        <li>Go to <strong>Data entry → Projects</strong> to see projects owned by your office.</li>
        <li>Open a project to view funding, schedule, physical and financial accomplishment, issues and source documents.</li>
        <li>Use <strong>Edit project</strong> to update progress or attach source documents.</li>
        <li>Every uploaded document is stored outside the web root and linked to the project.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/projects.jpg') ?>" alt="Projects list"><figcaption>Projects owned by the signed-in office.</figcaption></figure>

    <h3>3.4 Maps</h3>
    <p><strong>Who:</strong> administrators (the menu is hidden for other roles).</p>
    <ol>
        <li>Go to <strong>Data entry → Maps</strong>.</li>
        <li>Choose <strong>Add a map</strong> or <strong>Edit</strong> an existing record.</li>
        <li>Enter code, title, sector, sub-sector, the responsible office, city/municipality, type and description. The <strong>Source</strong> column on the register shows the responsible office.</li>
        <li>Upload the map image as PNG, JPEG or WebP, up to 8 MB.</li>
        <li>Keep <strong>Active</strong> checked and save. The map then appears in the register and in the print-all-maps report.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/maps.jpg') ?>" alt="Maps register"><figcaption>The map register with the add/edit form and uploaded-image previews.</figcaption></figure>

    <h3>3.5 Import / export</h3>
    <p><strong>Who:</strong> all signed-in roles; exports follow classification and approval rules.</p>
    <ol>
        <li>Open <strong>Data entry → Import / export</strong>.</li>
        <li>Download the observation template, fill one row per indicator/period/geography, then upload and validate.</li>
        <li>Fix every validation error before importing; imported rows become drafts.</li>
        <li>Use the export links to download observations. Confidential or restricted data requires <strong>Export approvals</strong>.</li>
        <li>Person-count columns export as whole numbers; other units keep their decimals.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/import-export.jpg') ?>" alt="Import and export"><figcaption>Import templates, validation results and observation exports.</figcaption></figure>
</section>

<section class="panel guide-section" id="data-library">
    <h2>Data library</h2>
    <h3>4.1 Indicator data</h3>
    <ol>
        <li>Go to <strong>Data library → Indicator data</strong>.</li>
        <li>Filter by sector, period, tag or search term.</li>
        <li>Open a record to see its value, definition, source, classification, workflow and revision history.</li>
        <li>Download a PDF or submit/review the record if your role allows it.</li>
        <li>Restricted records are hidden unless you have a restricted-data role.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/indicator-data.jpg') ?>" alt="Indicator data list"><figcaption>Indicator data with filters and visible records.</figcaption></figure>

    <h3>4.2 Published tables</h3>
    <ol>
        <li>Go to <strong>Data library → Published tables</strong>.</li>
        <li>Open a table to see its source, classification, all entered rows and any <strong>TOTAL</strong> row.</li>
        <li>Use <strong>Download CSV</strong>, <strong>Excel</strong> or <strong>PDF</strong>, or <strong>Print</strong> for a clean printout of the table, answers and totals.</li>
        <li>The printout shows only the table and its source; it hides navigation and extra metadata.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/published-tables.jpg') ?>" alt="Published tables"><figcaption>Published tables available to your role.</figcaption></figure>
</section>

<section class="panel guide-section" id="reports">
    <h2>Reports</h2>
    <h3>5.1 Summary report</h3>
    <ol>
        <li>Open <strong>Reports → Summary report</strong>.</li>
        <li>Review indicators, tables, submissions, rows and maps by sector, type and status.</li>
        <li>Choose <strong>Print</strong> or <strong>Download PDF</strong>.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/summary-report.jpg') ?>" alt="Summary report"><figcaption>The summary report with indicator, table and map totals.</figcaption></figure>

    <h3>5.2 Submission progress</h3>
    <ol>
        <li>Open <strong>Reports → Submission progress</strong>.</li>
        <li>Filter by table/office text, status, office or period.</li>
        <li>Read the workflow bar and per-office chart.</li>
        <li>Use <strong>Export CSV</strong> to download the filtered submissions; <strong>Open</strong> goes to the review screen.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/submission-progress.jpg') ?>" alt="Submission progress"><figcaption>Submission progress with workflow bar, charts and filters.</figcaption></figure>

    <h3>5.3 Data register report</h3>
    <ol>
        <li>Open <strong>Reports → Data register report</strong>.</li>
        <li>Filter by sector, sub-sector, department and city/municipality.</li>
        <li>The page lists matching tables, projects and maps with their metadata and progress.</li>
        <li><strong>Print with data</strong> prints every table with its latest rows, the Projects section and the map register.</li>
        <li><strong>Print all maps</strong> prints one map per page with its image and metadata, or a no-image notice.</li>
        <li><strong>Export CSV</strong> downloads the filtered table register.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/data-report.jpg') ?>" alt="Data register report"><figcaption>The filterable data register report for tables and maps.</figcaption></figure>
</section>

<section class="panel guide-section" id="reviews">
    <h2>Reviews and approvals</h2>
    <h3>6.1 Data reviews</h3>
    <p><strong>Who:</strong> PPDO reviewers, approvers and administrators.</p>
    <ol>
        <li>Open <strong>Reviews and approvals → Data reviews</strong>.</li>
        <li>Open a submitted table and check its source, rows, geography and classification.</li>
        <li>Choose <strong>Validate</strong> when correct, or <strong>Return for correction</strong> with a note.</li>
        <li>An approver opens a validated submission and chooses <strong>Approve and publish</strong>.</li>
        <li>Published tables then appear in the Data library for permitted roles.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/reviews.jpg') ?>" alt="Data reviews"><figcaption>Data reviews: validate, return or publish submissions.</figcaption></figure>

    <h3>6.2 Export approvals</h3>
    <ol>
        <li>Open <strong>Reviews and approvals → Export approvals</strong>.</li>
        <li>Choose the dataset, the table id for a data table, and explain why the export is needed.</li>
        <li>Select <strong>Request approval</strong>. An approval lasts seven days and covers one dataset or table.</li>
        <li>The system administrator or data protection officer approves or rejects the request.</li>
        <li>Track your requests under <strong>My requests</strong>; approvals waiting for a decision appear below.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/export-approvals.jpg') ?>" alt="Export approvals"><figcaption>Requesting and tracking approval for confidential or restricted exports.</figcaption></figure>
</section>

<section class="panel guide-section" id="configuration">
    <h2>Data configuration</h2>
    <h3>7.1 Catalogs and offices</h3>
    <p><strong>Who:</strong> administrators and PPDO administrators.</p>
    <ol>
        <li>Open <strong>Data configuration → Catalogs and offices</strong>.</li>
        <li>Use the tabs: <strong>Sectors and sub-sectors</strong>, <strong>Offices</strong>, <strong>Indicators</strong>, <strong>Reporting periods</strong> and <strong>Geography</strong>.</li>
        <li>Add a sector/sub-sector, office, indicator, indicator-to-office assignment, period or geographic unit.</li>
        <li>Each form returns to its tab and the lists show the new record.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/catalog.jpg') ?>" alt="Planning catalogs"><figcaption>Planning catalogs organised into functional tabs.</figcaption></figure>

    <h3>7.2 Table register</h3>
    <ol>
        <li>Open <strong>Data configuration → Table register</strong>.</li>
        <li>Use <strong>Add a table</strong> to create a table and its questions, or <strong>Edit</strong> to change its details.</li>
        <li>On Edit, change <strong>Office that supplies it</strong> to assign the table to a department, then save.</li>
        <li>Existing submissions keep their original office; new submissions use the new owner.</li>
        <li>Use <strong>Questions</strong> to change the table’s columns, and <strong>Report</strong> for the data register report.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/table-register.jpg') ?>" alt="Table register"><figcaption>Table register with Edit and Questions actions.</figcaption></figure>

    <h3>7.3 Geography map</h3>
    <ol>
        <li>Open <strong>Data configuration → Geography map</strong>.</li>
        <li><strong>Map</strong> shows imported boundaries over OpenStreetMap; click a boundary for its details.</li>
        <li><strong>Geographic units</strong> lists every unit and its boundary status.</li>
        <li><strong>Add or import</strong> accepts a single city/municipality or a CSV/GeoJSON register.</li>
        <li>Keep PSGC codes accurate; re-importing the same code updates the unit instead of duplicating it.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/geography.jpg') ?>" alt="Geography map"><figcaption>Imported Basilan boundaries on the OpenStreetMap basemap.</figcaption></figure>

    <h3>7.4 Cross-cutting tags</h3>
    <ol>
        <li>Open <strong>Data configuration → Cross-cutting tags</strong>.</li>
        <li>On the <strong>Tags</strong> tab add or edit a tag with its code, name and description.</li>
        <li>On <strong>Indicator tagging</strong> choose an indicator and tick the tags that apply; save.</li>
        <li>Tags appear on the Data dashboard and Summary report, and the Data register report can filter tables by tag and shows each table's tags.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/tags.jpg') ?>" alt="Cross-cutting tags"><figcaption>Creating tags and attaching them to indicators.</figcaption></figure>
</section>

<section class="panel guide-section" id="system">
    <h2>System administration</h2>
    <h3>8.1 User accounts</h3>
    <ol>
        <li>Open <strong>System administration → User accounts</strong>.</li>
        <li>Use <strong>＋ Create account</strong>; enter a name, optional email, username, role, office and a temporary password of at least 8 characters.</li>
        <li>On the Accounts tab change a role/office, set a temporary password or deactivate an account.</li>
        <li>The user must change the temporary password at first sign-in.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/user-accounts.jpg') ?>" alt="User accounts"><figcaption>Creating accounts and assigning roles and offices.</figcaption></figure>

    <h3>8.2 Mail queue</h3>
    <ol>
        <li>Open <strong>System administration → Mail queue</strong>.</li>
        <li>Check queued and failed messages from reminders and workflow notifications.</li>
        <li>Use <strong>Resend</strong> for a failed message, or open Mail settings to configure SMTP.</li>
        <li>Mail settings are stored in the database; test the connection after saving.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/mail.jpg') ?>" alt="Mail queue"><figcaption>The mail queue and delivery status.</figcaption></figure>

    <h3>8.3 Backups</h3>
    <ol>
        <li>Open <strong>System administration → Backups</strong>.</li>
        <li>Select <strong>Create a backup now</strong>; the ZIP contains the database SQL and uploaded files.</li>
        <li>Download the chosen backup and keep a copy off the server.</li>
        <li>Restoring is a command-line action: put the site in maintenance mode, run the restore with the backup filename, then confirm the site.</li>
        <li>The last 10 backups are kept; change the retention with <code>backup.keep</code> in <code>.env</code>.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/backups.jpg') ?>" alt="Backups"><figcaption>Creating and downloading backups.</figcaption></figure>
</section>

<section class="panel guide-section" id="help-group">
    <h2>Help</h2>
    <h3>9.1 User guide</h3>
    <ol>
        <li>Open <strong>Help → User guide</strong> — this page.</li>
        <li>Use <strong>On this page</strong> to jump to a menu.</li>
        <li>Each section lists the roles that can use the menu and the order of steps.</li>
        <li>Use <strong>Print guide</strong> to keep a copy.</li>
    </ol>
</section>

<section class="panel guide-section" id="protection">
    <h2>Data protection</h2>
    <h3>10.1 Restricted data</h3>
    <p><strong>Who:</strong> system administrator and data protection officer only.</p>
    <ol>
        <li>Open <strong>Data protection → Restricted data</strong>.</li>
        <li>The register lists restricted observations and data tables.</li>
        <li>Opening the register and exporting from it are written to the audit log.</li>
        <li>Download the restricted observations CSV only for an approved purpose.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/restricted.jpg') ?>" alt="Restricted data"><figcaption>The restricted register, visible only to authorised roles.</figcaption></figure>

    <h3>10.2 Audit log</h3>
    <ol>
        <li>Open <strong>Data protection → Audit log</strong>.</li>
        <li>Filter or search for sign-ins, data changes, restricted access and exports.</li>
        <li>Use the log when investigating a data-protection question or a disputed change.</li>
    </ol>
    <figure><img src="<?= base_url('assets/img/guide/audit.jpg') ?>" alt="Audit log"><figcaption>The audit trail of system and data actions.</figcaption></figure>

    <h3>Common problems</h3>
    <ol>
        <li><strong>403 “action not allowed”</strong> — refresh the page, sign in again, and retry with an image under 8 MB.</li>
        <li><strong>Table cannot be submitted</strong> — save the source first, fix every sheet-check error, and confirm the period is open.</li>
        <li><strong>Map image missing</strong> — edit the map and upload a PNG, JPEG or WebP image.</li>
        <li><strong>Restricted value hidden</strong> — your role does not include restricted data; ask the data protection officer.</li>
    </ol>
</section>

<style>
    .guide-toc ol{margin:8px 0 0;padding-left:22px;columns:2;column-gap:32px}
    .guide-toc li{margin:4px 0;break-inside:avoid}
    .guide-section{margin-top:24px}
    .guide-section h2{font-size:19px;margin:0 0 8px;padding-bottom:6px;border-bottom:1px solid var(--line)}
    .guide-section h3{font-size:15px;margin:18px 0 6px}
    .guide-section ol{padding-left:22px;margin:8px 0 14px}
    .guide-section li{margin:6px 0}
    .guide-section figure{margin:14px 0 0;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#f8fafc}
    .guide-section img{display:block;width:100%;height:auto}
    .guide-section figcaption{padding:8px 12px;font-size:12px;color:#64748b;border-top:1px solid var(--line)}
    .guide-table{width:100%;border-collapse:collapse;margin:8px 0 14px}
    .guide-table th,.guide-table td{border:1px solid var(--line);padding:6px 8px;text-align:left;font-size:13px}
    .guide-table th{background:#eef2f5}
    @media(max-width:700px){.guide-toc ol{columns:1}}
    @media print {
        .main-sidebar, .main-header, .main-footer, .page-heading .form-actions, .guide-toc { display:none !important; }
        .content-wrapper, .content { margin:0 !important; padding:0 !important; }
        .guide-section{break-inside:avoid;margin-top:16px}
        .guide-section img{max-height:110mm;object-fit:contain}
    }
    .guide-split{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:26px;align-items:start;margin-top:18px}
    .guide-split .guide-text h3{margin-top:0}
    .guide-split .guide-figure{position:sticky;top:16px}
    .guide-split .guide-figure figure{margin:0}
    .guide-split.no-figure{grid-template-columns:1fr}
    @media(max-width:900px){.guide-split{grid-template-columns:1fr}.guide-split .guide-figure{position:static}}
    @media print{.guide-split{grid-template-columns:1fr}.guide-split .guide-figure{position:static}}</style>

<script>
(function () {
    document.querySelectorAll('.guide-section').forEach(function (section) {
        const children = Array.from(section.children);
        let text = null;
        let figure = null;
        children.forEach(function (node) {
            if (node.tagName === 'H3') {
                const split = document.createElement('div');
                split.className = 'guide-split';
                text = document.createElement('div');
                text.className = 'guide-text';
                figure = document.createElement('div');
                figure.className = 'guide-figure';
                split.appendChild(text);
                split.appendChild(figure);
                section.insertBefore(split, node);
                text.appendChild(node);
            } else if (text && ['P', 'OL', 'UL', 'TABLE'].indexOf(node.tagName) !== -1) {
                text.appendChild(node);
            } else if (figure && node.tagName === 'FIGURE') {
                figure.appendChild(node);
            }
        });
        section.querySelectorAll('.guide-split').forEach(function (split) {
            if (! split.querySelector('.guide-figure figure')) {
                split.classList.add('no-figure');
            }
        });
    });
})();
</script>
<?= $this->endSection() ?>
