<?php
/**
 * ========================================================================
 * FILE:        page_style.php
 * PROJECT:     BPDD - Basilan Provincial Development Data Bank
 * DESCRIPTION: Shared building blocks for page content - stat cards,
 *              content cards, tables, badges, forms, buttons and map
 *              legends/popups. Included once by layouts/main.php, so a
 *              page only needs a 'styles' section for what is unique to
 *              it.
 * LOCATION:    app/Views/layouts/partials/
 * ========================================================================
 */
?>
<style>
/* ---- Stat cards ---- */
.bpdd-stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
.bpdd-stat-card { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid #eee; }
.bpdd-stat-card .icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; margin-bottom: 12px; }
.bpdd-stat-card .value { font-size: 1.6rem; font-weight: 700; color: #1c1917; line-height: 1.1; }
.bpdd-stat-card .value.small { font-size: 1.05rem; }
.bpdd-stat-card .label { font-size: 0.78rem; color: #78716c; text-transform: uppercase; letter-spacing: 0.4px; margin-top: 4px; }
.bpdd-stat-card.muted { opacity: 0.6; }
.bpdd-stat-card.muted .value { font-size: 0.95rem; font-weight: 600; }
a.bpdd-stat-card { display: block; text-decoration: none; }
a.bpdd-stat-card:hover { border-color: #fca5a5; }

/* ---- Content cards ---- */
.bpdd-card { background: #fff; border-radius: 12px; padding: 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid #eee; margin-bottom: 22px; }
.bpdd-card h5 { font-size: 1rem; font-weight: 700; margin: 0 0 16px; color: #1c1917; }
.bpdd-card h5 i { color: #b91c1c; }
.bpdd-card-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
.bpdd-card-head h5 { margin: 0; }
.bpdd-empty { text-align: center; padding: 30px 10px; color: #a8a29e; font-size: 0.85rem; }

/* ---- Tables ---- */
.bpdd-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
.bpdd-table th { text-align: left; padding: 8px 10px; color: #78716c; font-weight: 600; text-transform: uppercase; font-size: 0.7rem; border-bottom: 2px solid #f0eeec; white-space: nowrap; }
.bpdd-table td { padding: 10px; border-bottom: 1px solid #f6f5f3; vertical-align: middle; }
.bpdd-table .num, .bpdd-table th.num { text-align: right; }
.bpdd-table tfoot td { font-weight: 700; border-top: 2px solid #f0eeec; border-bottom: none; }
.bpdd-table .sub, .bpdd-sub { color: #78716c; font-size: 0.78rem; }

/* ---- Badges and dots ---- */
.bpdd-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 700; white-space: nowrap; }
.bpdd-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 8px; }

/* ---- Buttons ----
   ONE shape for every button on every page: the same height, padding, corner and type size.
   A page may change a button's colour, never its size - so the Print button in a page header,
   the Save button under a form and the Edit button in a table row all line up. Two sizes only:
   the normal one, and the small one used in card heads, table rows and filter bars. */
.btn,
.bpdd-btn,
.bpdd-btn-outline,
.bpdd-btn-danger,
.bpdd-filters button,
.bpdd-form button,
.bpdd-card .btn,
.bpdd-card-head .btn,
.bpdd-page-print > button,
.bpdd-actions .btn,
.bpdd-actions button,
.bpdd-actions form > button,
.rv-bar button,
.rv-row-actions button {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    min-height: 38px; padding: 8px 16px; border-radius: 8px;
    font-size: 0.84rem; font-weight: 600; line-height: 1.2;
    white-space: nowrap; vertical-align: middle; cursor: pointer; text-decoration: none;
    box-shadow: none;
}

.btn-sm,
.bpdd-btn-sm,
.bpdd-card-head .btn,
.bpdd-actions .btn,
.bpdd-actions button,
.bpdd-filter .btn,
.bpdd-filters .btn,
.bpdd-filters button {
    min-height: 34px; padding: 6px 12px; font-size: 0.8rem;
}

.btn-sm.bpdd-btn-outline, .btn-sm.bpdd-btn { border-radius: 8px; }
.btn:focus, .bpdd-form button:focus, .bpdd-filters button:focus { outline: none; box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.18); }


/* ---- Forms ---- */
.bpdd-form .form-row-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
/* Cards side by side in a row are the same height. A column with two or more cards shares
   its height among them equally (none smaller than what it holds). */
.row > [class*="col-lg-"] { display: flex; flex-direction: column; }
.row > [class*="col-lg-"] > .bpdd-card { flex: 1 1 0; }
/* .pc-split: the cards of the column are exactly the same height (the taller one's). */
@media (min-width: 992px) {
    .row > [class*="col-lg-"].pc-split { display: grid; grid-auto-rows: 1fr; }
}
/* A form in groups (.pf), as Register a Water Source: two columns, four where the form is
   wide, one on a phone. .pf-wide takes two columns, .pf-full the whole row. */
.bpdd-form.pf { container-type: inline-size; }
.bpdd-form.pf fieldset { border: 1px solid #f0eeec; border-radius: 10px; padding: 12px 14px 14px; margin: 14px 0 0; min-width: 0; }
.bpdd-form.pf legend { width: auto; padding: 0 6px; margin: 0 0 4px; font-size: 0.74rem; font-weight: 700; color: #991b1b; text-transform: uppercase; letter-spacing: 0.4px; }
.bpdd-form.pf .pf-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.bpdd-form.pf .pf-grid > .pf-wide, .bpdd-form.pf .pf-grid > .pf-full { grid-column: 1 / -1; }
.bpdd-form.pf > .hint { margin-top: 12px; }
@container (min-width: 860px) {
    .bpdd-form.pf .pf-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .bpdd-form.pf .pf-grid > .pf-wide { grid-column: span 2; }
}
@container (max-width: 480px) {
    .bpdd-form.pf .pf-grid { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 575.98px) {
    .bpdd-form.pf .pf-grid { grid-template-columns: minmax(0, 1fr); }
}
.bpdd-form label { display: block; font-size: 0.78rem; font-weight: 600; color: #57534e; margin-bottom: 6px; }
.bpdd-form select, .bpdd-form input {
    width: 100%; padding: 9px 11px; border: 1.5px solid #e2e4e8; border-radius: 8px; font-size: 0.86rem; background: #fff;
}
.bpdd-form select:focus, .bpdd-form input:focus { outline: none; border-color: #b91c1c; box-shadow: 0 0 0 3px rgba(185, 28, 28, 0.1); }
.bpdd-form .hint { font-size: 0.74rem; color: #a8a29e; margin-top: 4px; }
.bpdd-form .actions { margin-top: 16px; }
/* Colour only - the size comes from the buttons block above. */
.bpdd-form button { background: #b91c1c; color: #fff; border: none; }
.bpdd-form button:hover { background: #991b1b; }
.bpdd-form button:disabled { background: #d6d3d1; cursor: not-allowed; }
.bpdd-btn, .bpdd-btn:hover { background: #b91c1c; color: #fff; border: 0; }
.bpdd-btn:hover { background: #991b1b; }
.bpdd-btn-outline, .bpdd-btn-outline:hover { background: #fff; color: #b91c1c; border: 1.5px solid #fca5a5; }
.bpdd-btn-outline:hover { background: #fef2f2; }

/* ---- Row buttons, and a table that becomes a list of cards on a phone ---- */
.bpdd-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
.bpdd-actions form { margin: 0; }
.bpdd-btn-danger, .bpdd-btn-danger:hover { background: #fff; color: #991b1b; border: 1.5px solid #fca5a5; }
.bpdd-btn-danger:hover { background: #fef2f2; }
/* A list longer than one screen: how many are shown, then the pages. */
.bpdd-list-info { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 0.82rem; color: #78716c; margin: 12px 0 0; }
.bpdd-pages { display: flex; gap: 4px; flex-wrap: wrap; }
.bpdd-pages a, .bpdd-pages span { min-width: 36px; height: 36px; padding: 0 10px; border-radius: 8px; border: 1px solid #e7e5e4; display: inline-flex; align-items: center; justify-content: center; font-size: 0.82rem; color: #44403c; text-decoration: none; background: #fff; }
.bpdd-pages a:hover { border-color: #fca5a5; color: #991b1b; }
.bpdd-pages .current { background: #991b1b; border-color: #991b1b; color: #fff; font-weight: 700; }
.bpdd-pages .gap, .bpdd-pages .off { border-color: transparent; color: #a8a29e; background: transparent; }
.bpdd-filters { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
.bpdd-filters label { display: block; font-size: 0.78rem; font-weight: 600; color: #57534e; margin-bottom: 6px; }
.bpdd-filters select { min-width: 220px; padding: 9px 11px; border: 1.5px solid #e2e4e8; border-radius: 8px; font-size: 0.86rem; background: #fff; }
.bpdd-filters button { background: #b91c1c; color: #fff; border: none; }
.bpdd-filters .clear { margin-left: 10px; font-size: 0.84rem; color: #b91c1c; font-weight: 600; }
@media (max-width: 767.98px) {
    /* Mark a table .bpdd-cards and give each cell a data-label: on a phone every row is a
       card - its .name cell as the heading, each other cell labelled, .buttons last. */
    .bpdd-cards thead { display: none; }
    .bpdd-cards, .bpdd-cards tbody, .bpdd-cards tr, .bpdd-cards td { display: block; width: 100%; }
    .bpdd-cards tr { border: 1px solid #eee; border-radius: 10px; padding: 10px 12px; margin-bottom: 10px; }
    .content-wrapper .bpdd-cards td { border: 0; padding: 4px 0; display: flex; justify-content: space-between; align-items: baseline; gap: 12px; text-align: right; overflow-wrap: anywhere; }
    .bpdd-cards td::before { content: attr(data-label); flex: 0 0 auto; color: #78716c; font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; text-align: left; }
    .content-wrapper .bpdd-cards td.name { display: block; text-align: left; font-size: 0.98rem; font-weight: 700; padding-bottom: 6px; }
    .content-wrapper .bpdd-cards td.block { display: block; text-align: left; }
    .bpdd-cards td.block::before { display: block; margin-bottom: 2px; }
    .bpdd-cards td.name::before, .bpdd-cards td.buttons::before { content: none; }
    .content-wrapper .bpdd-cards td.buttons { display: block; padding-top: 10px; }
    .bpdd-cards .bpdd-actions { justify-content: stretch; gap: 8px; }
    .bpdd-cards .bpdd-actions > * { flex: 1 1 0; }
    .bpdd-cards .bpdd-actions .btn { width: 100%; min-height: 44px; display: flex; align-items: center; justify-content: center; }
    .bpdd-filters > div { flex: 1 1 100%; }
    .bpdd-filters select { width: 100%; min-width: 0; }
}

/* ---- Maps ---- */
.bpdd-map { height: 560px; border-radius: 12px; border: 1px solid #eee; z-index: 1; }
.bpdd-legend { display: flex; gap: 16px; flex-wrap: wrap; margin-top: 14px; font-size: 0.8rem; color: #57534e; }
.bpdd-legend span { display: inline-flex; align-items: center; gap: 6px; }
.bpdd-legend i { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
.bpdd-legend .note { color: #a8a29e; }
.bpdd-popup { font-size: 0.82rem; min-width: 190px; }
.bpdd-popup strong { font-size: 0.9rem; }
.bpdd-popup ul { list-style: none; margin: 6px 0 0; padding: 0; }
.bpdd-popup li { display: flex; align-items: baseline; gap: 6px; padding: 3px 0; border-top: 1px solid #f0eeec; }
.bpdd-popup li .dot { flex: 0 0 8px; width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.bpdd-popup .muted { color: #78716c; }

/* ---- Year filter pills ---- */
.bpdd-years { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; margin-bottom: 18px; font-size: 0.82rem; color: #57534e; }
.bpdd-years a { padding: 5px 12px; border-radius: 999px; border: 1px solid #e7e5e4; background: #fff; color: #44403c; text-decoration: none; font-weight: 600; }
.bpdd-years a.active { background: #b91c1c; border-color: #b91c1c; color: #fff; }
</style>
