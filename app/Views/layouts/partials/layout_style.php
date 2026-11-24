<?php
/**
 * ========================================================================
 * FILE:        layout_style.php
 * PROJECT:     BPDD - Basilan Provincial Development Data Bank
 * DESCRIPTION: Global layout styles - navbar, scrollbars, print rules and
 *              the page header band (.content-header-pro). Copied from
 *              PGBIS's templates/header-style.php (sections 1-9) and
 *              templates/css/page_header.php.
 * LOCATION:    app/Views/layouts/partials/
 * ========================================================================
 */
?>
<style>
/* =========================================================
   TABLE OF CONTENTS:
   1. CSS Variables
   2. Base Layout
   3. Navbar
   4. Sidebar Toggle
   5. Notifications
   6. Control Sidebar
   7. Module Title
   8. Scrollbar
   9. Print Styles
   10. Page Header
   ========================================================= */


/* ---------------------------------------------------------
   1. CSS VARIABLES
   --------------------------------------------------------- */
:root {
    --pgbis-primary: #b91c1c;
    --pgbis-secondary: #64748b;
    --pgbis-success: #059669;
    --pgbis-card-shadow: 0 1px 3px rgba(0, 0, 0, 0.08), 0 1px 2px rgba(0, 0, 0, 0.04);
    --pgbis-card-radius: 0.5rem;
    --pgbis-transition: all 0.2s ease-in-out;
}


/* ---------------------------------------------------------
   2. BASE LAYOUT
   --------------------------------------------------------- */
body {
    font-family: 'Source Sans Pro', -apple-system, BlinkMacSystemFont, sans-serif;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.content-wrapper {
    min-height: calc(100vh - 114px);
    padding-bottom: 2rem;
}


/* ---------------------------------------------------------
   3. NAVBAR
   --------------------------------------------------------- */
.main-header {
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

.main-header.navbar-primary {
    background: linear-gradient(135deg, #450a0a 0%, #7f1d1d 50%, #b91c1c 100%);
}

.main-header .navbar-nav {
    align-items: center;
}

.main-header .navbar-nav .nav-link {
    color: rgba(255,255,255,0.85) !important;
    font-weight: 500;
    padding: 0.75rem 1rem;
    transition: var(--pgbis-transition);
    border-radius: 0.375rem;
}

.main-header .navbar-nav .nav-link:hover {
    color: #ffffff !important;
    background-color: rgba(255,255,255,0.08);
}


/* The heading of the top bar - the public dashboard's header, at the top bar's height: the
   seal, the province and office above the system's name, and on the right the time and a way
   to the public dashboard. */
.main-header.navbar { flex-wrap: nowrap; }
.bpdd-topbar-brand { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1 1 auto; color: #fff; }
.bpdd-topbar-brand img { width: 40px; height: 40px; flex: 0 0 auto; background: #fff; border-radius: 50%; padding: 2px; }
.bpdd-topbar-brand .names { min-width: 0; }
.bpdd-topbar-brand .org { font-size: 0.72rem; opacity: 0.8; letter-spacing: 0.3px; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.bpdd-topbar-brand .module-title { font-size: 1.12rem; font-weight: 700; line-height: 1.2; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding: 0; }
.bpdd-topbar-meta { flex: 0 0 auto; margin-left: 12px; text-align: right; font-size: 0.74rem; line-height: 1.35; color: rgba(255,255,255,0.85); }
.bpdd-topbar-meta a { color: #fecaca; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.bpdd-topbar-meta a:hover { text-decoration: underline; color: #fff; }

@media (max-width: 991.98px) {
    .bpdd-topbar-brand .org-more { display: none; }
    .bpdd-topbar-brand .module-title { font-size: 1.02rem; }
}
@media (max-width: 767.98px) {
    .bpdd-topbar-brand { gap: 9px; }
    .bpdd-topbar-brand img { width: 34px; height: 34px; }
    .bpdd-topbar-brand .org { font-size: 0.6rem; line-height: 1.1; }
    /* The name takes two lines rather than being cut short, as on the public page. */
    .bpdd-topbar-brand .module-title { font-size: 0.82rem; line-height: 1.12; white-space: normal; }
    .bpdd-topbar-meta .updated { display: none; }
    /* The link is a round button showing its icon alone. */
    .bpdd-topbar-meta a { background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.25); border-radius: 999px; padding: 9px 11px; color: #fff; }
    .bpdd-topbar-meta a span { display: none; }
}

/* ---------------------------------------------------------
   4. SIDEBAR TOGGLE
   --------------------------------------------------------- */
.main-header .nav-item:first-child .nav-link {
    padding: 0.75rem 1rem;
}

.main-header .nav-item:first-child .nav-link i {
    font-size: 1.1rem;
}


/* ---------------------------------------------------------
   5. NOTIFICATIONS
   --------------------------------------------------------- */
.navbar-badge {
    font-size: 0.65rem;
    font-weight: 600;
    padding: 0.25em 0.45em;
    position: absolute;
    top: 0.25rem;
    right: 0.25rem;
}

.dropdown-menu-lg {
    min-width: 280px;
    padding: 0.5rem 0;
}

.dropdown-header {
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #6b7280;
    padding: 0.75rem 1.25rem 0.375rem;
}

.dropdown-divider {
    margin: 0.5rem 1.25rem;
    border-color: #e5e7eb;
}

.dropdown-item {
    padding: 0.625rem 1.25rem;
    font-size: 0.9rem;
    color: #374151;
    transition: var(--pgbis-transition);
}

.dropdown-item:hover {
    background-color: #f3f4f6;
    color: #1f2937;
}


/* ---------------------------------------------------------
   6. CONTROL SIDEBAR
   --------------------------------------------------------- */
.control-sidebar {
    background: #ffffff;
    box-shadow: -2px 0 8px rgba(0,0,0,0.08);
}


/* ---------------------------------------------------------
   7. MODULE TITLE
   --------------------------------------------------------- */
.module-title {
    color: rgba(255,255,255,0.7);
    font-weight: 600;
    font-size: 0.95rem;
    letter-spacing: 0.025em;
    padding: 0.5rem 0;
    margin: 0;
}


/* ---------------------------------------------------------
   8. SCROLLBAR
   --------------------------------------------------------- */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f5f9;
}

::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* Fix overlay scrollbars height issue */
.os-content-glue {
    height: auto !important;
    min-height: 100%;
}


/* ---------------------------------------------------------
   9. PRINT STYLES
   --------------------------------------------------------- */
@media print {
    @page {
        size: 8.5in 13in;
        margin: 0;
    }
    .printable {
        width: 100%;
        height: 100%;
        border: 0;
        box-sizing: border-box;
        padding: 0;
    }
    .main-header,
    .main-sidebar,
    .main-footer {
        display: none !important;
    }
}


/* Footer credit: beside the province's name on a wide screen, under it on a narrow one. */
.bpdd-footer-credit small { white-space: nowrap; }
@media (max-width: 767.98px) {
    .bpdd-footer-credit small { display: block; white-space: normal; font-size: 0.68rem; line-height: 1.3; }
}

/* ---------------------------------------------------------
   10. PAGE HEADER (.content-header-pro)
   --------------------------------------------------------- */
.content-header-pro {
    background: #ffffff;
    border-bottom: 1px solid #e9ecef;
    padding: 0;
    margin-bottom: 24px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    /* Stays put while the page content below it scrolls, flush against
       the bottom of AdminLTE's fixed top navbar (.content-wrapper's own
       margin-top: calc(3.5rem + 1px) clears that same navbar). */
    position: sticky;
    top: calc(3.5rem + 1px);
    z-index: 1020;
}

.content-header-inner {
    padding: 22px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 18px;
}

/* The right-hand side of the header: the Print button (monitoring pages) beside the breadcrumb. */
.header-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-title-section {
    display: flex;
    align-items: center;
    gap: 16px;
}

.header-icon-circle {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(153, 27, 27, 0.25);
    flex-shrink: 0;
}

.header-icon-circle i {
    font-size: 1.2rem;
    color: #ffffff;
}

.header-title-wrap h1 {
    font-size: 1.4rem;
    font-weight: 700;
    color: #1c1917;
    margin: 0;
    line-height: 1.2;
    letter-spacing: -0.3px;
}

.header-title-wrap .header-subtitle {
    font-size: 0.85rem;
    color: #6c757d;
    margin: 3px 0 0 0;
    font-weight: 400;
    letter-spacing: 0.2px;
}

.header-breadcrumb {
    display: flex;
    align-items: center;
    background: #f8f9fa;
    border-radius: 8px;
    padding: 9px 16px;
    border: 1px solid #e9ecef;
}

.breadcrumb-clean {
    margin: 0;
    padding: 0;
    background: transparent;
    font-size: 0.84rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.breadcrumb-clean .breadcrumb-item {
    display: flex;
    align-items: center;
    color: #6c757d;
    font-weight: 500;
    transition: color 0.2s ease;
}

.breadcrumb-clean .breadcrumb-item a {
    color: #6c757d;
    text-decoration: none;
    transition: color 0.2s ease;
}

.breadcrumb-clean .breadcrumb-item a:hover {
    color: #b91c1c;
}

.breadcrumb-clean .breadcrumb-item.active {
    color: #495057;
    font-weight: 600;
}

.breadcrumb-clean .breadcrumb-item + .breadcrumb-item::before {
    content: "›";
    color: #adb5bd;
    font-size: 1rem;
    padding: 0;
    margin-right: 8px;
    font-weight: 400;
}

.header-bottom-line {
    height: 3px;
    background: linear-gradient(90deg, #7f1d1d 0%, #dc2626 50%, #f87171 100%);
    border-radius: 0 0 2px 2px;
}

@media (max-width: 768px) {
    .content-header-inner {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    .header-actions {
        width: 100%;
    }
    .header-actions .header-breadcrumb {
        flex: 1;
        min-width: 0;
    }
}

/* ---------------------------------------------------------
   HEADER AND FOOTER ACROSS WIDTHS
   The footer is one slim bar at every width. On a tablet (below
   992px, where the side menu is tucked away) the page header and
   the footer stop being pinned, as on a phone: pinned, they and
   the top bar took over a third of an 800px-tall screen. On a
   small laptop the page header is less padded, so a long title,
   the Print button and the breadcrumb still fit on one line.
   --------------------------------------------------------- */
.main-footer {
    padding: 8px 16px;
    font-size: 0.84rem;
    line-height: 1.35;
}
.main-footer .bpdd-footer-credit { min-width: 0; }

@media (max-width: 1199.98px) {
    .content-header-inner {
        padding: 14px 20px;
        gap: 10px 14px;
    }
    .header-title-wrap h1 { font-size: 1.25rem; }
    .bpdd-footer-credit small { white-space: normal; }
}

@media (max-width: 991.98px) {
    .content-header-pro { position: static; }
    .main-footer.fixed-bottom {
        position: static;
        margin-left: 0 !important;
    }
    .content-wrapper { padding-bottom: 16px !important; }
    /* The title block and the Print / breadcrumb block each take a full line when they must. */
    .header-title-section { min-width: 0; }
    .header-title-wrap { min-width: 0; }
    .header-title-wrap h1 { overflow-wrap: anywhere; }
    .breadcrumb-clean { flex-wrap: wrap; }
}

/* ---------------------------------------------------------
   11. PHONES
   A phone has no height to spare. The page header scrolls away
   with the page instead of staying pinned, the footer sits at the
   end of the page instead of over it, and cards and figures are
   packed tighter. Applies to every staff page.
   --------------------------------------------------------- */
@media (max-width: 767.98px) {
    .content-header-pro {
        position: static;
        margin-bottom: 14px;
    }
    .content-header-inner {
        padding: 12px 14px;
        gap: 10px;
    }
    .header-title-section { gap: 12px; }
    .header-icon-circle {
        width: 38px;
        height: 38px;
        border-radius: 10px;
    }
    .header-icon-circle i { font-size: 1rem; }
    .header-title-wrap h1 { font-size: 1.1rem; }
    .header-title-wrap .header-subtitle { font-size: 0.76rem; }
    .header-breadcrumb { padding: 6px 10px; }
    .breadcrumb-clean { font-size: 0.76rem; }

    .main-footer.fixed-bottom {
        position: static;
        margin-left: 0 !important;
        padding: 12px 14px;
    }
    .content-wrapper { padding-bottom: 14px !important; }

    .content-wrapper .bpdd-card { padding: 14px; margin-bottom: 14px; }
    .content-wrapper .bpdd-card-head { margin-bottom: 12px; }

    /* Summary figures two to a row rather than one tall card each. */
    .content-wrapper .bpdd-stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .content-wrapper .bpdd-stat-card { padding: 12px; }
    .content-wrapper .bpdd-stat-card .icon {
        width: 34px;
        height: 34px;
        font-size: 0.95rem;
        margin-bottom: 8px;
    }
    .content-wrapper .bpdd-stat-card .value { font-size: 1.2rem; overflow-wrap: anywhere; }
    .content-wrapper .bpdd-stat-card .value.small { font-size: 0.92rem; }
    .content-wrapper .bpdd-stat-card .label { font-size: 0.66rem; letter-spacing: 0.2px; }

    /* A card heading: the title on its own line, then its buttons sharing the next line in
       equal parts (a search box takes a line of its own), so they are easy to hit. */
    .content-wrapper .bpdd-card-head > h5 { flex: 1 1 100%; }
    .content-wrapper .bpdd-card-head > .btn,
    .content-wrapper .bpdd-card-head > a,
    .content-wrapper .bpdd-card-head > form { flex: 1 1 0; min-width: 0; width: auto; text-align: center; white-space: normal; }
    .content-wrapper .bpdd-card-head > div { flex: 1 1 100%; display: flex !important; flex-wrap: wrap; gap: 8px; }
    .content-wrapper .bpdd-card-head > div > .btn,
    .content-wrapper .bpdd-card-head > div > a { flex: 1 1 0; min-width: 0; text-align: center; white-space: normal; }
    .content-wrapper .bpdd-card-head > input[type=search] { flex: 1 1 0; min-width: 0; max-width: none; width: auto; }

    /* Search and filter forms: the Search (or Filter) button takes the whole line when it is
       alone, and shares it in equal parts with Clear or another button. */
    .content-wrapper .bpdd-filter > .buttons,
    .content-wrapper .bpdd-filters > .go { flex: 1 1 100%; display: flex; gap: 8px; align-items: stretch; }
    .content-wrapper .bpdd-filter > .buttons > .btn,
    .content-wrapper .bpdd-filters > .go > button,
    .content-wrapper .bpdd-filters > .go > a { flex: 1 1 0; min-width: 0; min-height: 44px; justify-content: center; text-align: center; margin: 0; }
    .content-wrapper .bpdd-filters > .go > a.clear { display: flex; align-items: center; border: 1.5px solid #fca5a5; border-radius: 8px; background: #fff; text-decoration: none; }

    /* The page heading: the title, then Print and the breadcrumb sharing a line. */
    .header-actions { flex-wrap: wrap; gap: 8px; }
    .header-actions > * { flex: 1 1 0; min-width: 0; }
    .bpdd-page-print button { width: 100%; min-height: 40px; }

    /* Date, month and time fields stay inside their column: an iPhone otherwise keeps them at
       their own width, wider than a narrow column. */
    .content-wrapper input[type=date],
    .content-wrapper input[type=month],
    .content-wrapper input[type=time],
    .content-wrapper input[type=datetime-local] {
        display: block;
        width: 100%;
        min-width: 0;
        max-width: 100%;
        -webkit-appearance: none;
        appearance: none;
        background-color: #fff;
    }
    .content-wrapper input::-webkit-date-and-time-value { text-align: left; }

    .content-wrapper .bpdd-table th,
    .content-wrapper .bpdd-table td { padding: 8px 6px; }

    /* Maps. The province is wider than it is tall, so on a phone the width is what limits how
       big it can be drawn: a tall map only adds sea and makes the page hard to scroll past.
       The map runs edge to edge of its card and is as tall as the province needs: the
       province is about 1.5 times as wide as it is tall, so two-thirds of the width. */
    .content-wrapper .leaflet-container {
        height: 68vw !important;
        min-height: 230px;
        max-height: 400px;
        margin-left: -14px;
        margin-right: -14px;
        border-radius: 0 !important;
        border-left: 0 !important;
        border-right: 0 !important;
    }
    .content-wrapper .bpdd-legend { gap: 8px 12px; font-size: 0.74rem; margin-top: 10px; }
    .content-wrapper .bpdd-legend .note { flex-basis: 100%; }

    /* View and year buttons stay on one line and scroll sideways, rather than stacking up. */
    .content-wrapper .bpdd-years {
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        margin-bottom: 12px;
        padding-bottom: 2px;
    }
    .content-wrapper .bpdd-years::-webkit-scrollbar { display: none; }
    .content-wrapper .bpdd-years > * { flex: 0 0 auto; white-space: nowrap; }

    /* Entry forms. Text in a field is 16px - anything smaller makes an iPhone zoom the whole
       page in when the field is tapped - and fields and buttons are tall enough for a thumb. */
    .content-wrapper form input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]),
    .content-wrapper form select,
    .content-wrapper form textarea {
        font-size: 16px;
        min-height: 46px;
        padding: 10px 12px;
    }
    .content-wrapper form input[type=file] { font-size: 16px; max-width: 100%; }
    .content-wrapper .bpdd-form label,
    .content-wrapper .bpdd-field-row label { font-size: 0.82rem; margin-bottom: 5px; }
    .content-wrapper .bpdd-form .form-row-grid { grid-template-columns: 1fr; gap: 12px; }
    .content-wrapper .bpdd-form fieldset { padding: 10px 10px 12px; }
    .content-wrapper .bpdd-form .hint { font-size: 0.78rem; }
    .content-wrapper .bpdd-field-row .field { flex: 1 1 100% !important; min-width: 0; }   /* beats an inline flex */
    .content-wrapper .bpdd-field-row .field > label:empty,
    .content-wrapper .bpdd-field-row .field:last-child > label { display: none; }                 /* the spacer label above the button */

    /* The button that saves the form spans the form. */
    .content-wrapper .bpdd-form .actions button,
    .content-wrapper .bpdd-form > button,
    .content-wrapper .bpdd-field-row button,
    .content-wrapper .bpdd-upload button {
        width: 100%;
        min-height: 48px;
        font-size: 0.95rem;
    }
}

@media print {
    .content-header-pro {
        display: none !important;
    }
}
</style>
