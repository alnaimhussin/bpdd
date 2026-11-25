<?php $c = $counts; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>BPDD Presentation · Basilan Provincial Development Data Bank</title>
<link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/fontawesome.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/solid.min.css') ?>">
<style>
    :root {
        --paper: #f4f8fb;
        --paper-2: #e6eef7;
        --ink: #102a43;
        --muted: #5d7186;
        --olive: #0f766e;
        --olive-dark: #0b3b4a;
        --rust: #e05d44;
        --sun: #f2b84b;
        --sky: #2f80ed;
        --plum: #6b4c9a;
        --line: #cad9e7;
        --white: #ffffff;
    }
    * { box-sizing: border-box; }
    html, body { height: 100%; }
    body {
        margin: 0;
        background: var(--paper);
        color: var(--ink);
        font-family: "Source Sans Pro", "Segoe UI", system-ui, sans-serif;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .bar {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 10px 22px;
        border-bottom: 1px solid var(--line);
        background: rgba(244, 239, 229, .94);
        backdrop-filter: blur(8px);
        z-index: 5;
    }
    .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .brand img { width: 34px; height: 34px; border-radius: 50%; }
    .brand b { font-size: 14px; letter-spacing: .04em; }
    .brand small { display: block; color: var(--muted); font-size: 11px; }
    .spacer { flex: 1 1 auto; }
    .counter { font-variant-numeric: tabular-nums; font-weight: 700; color: var(--rust); white-space: nowrap; }
    .slide-title-bar { color: var(--muted); font-size: 12px; max-width: 340px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .btn {
        display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px;
        border: 1px solid var(--line); border-radius: 7px; background: var(--white); color: var(--ink);
        font: inherit; font-size: 12px; font-weight: 650; cursor: pointer; text-decoration: none;
    }
    .btn:hover { border-color: var(--olive); }
    .btn.primary { background: var(--olive); border-color: var(--olive); color: #fff; }
    .btn.primary:hover { background: var(--olive-dark); }
    .stage-area { flex: 1 1 auto; min-height: 0; display: flex; align-items: center; justify-content: center; gap: 12px; padding: 20px 20px 8px; }
    .stage { position: relative; width: min(1180px, 96vw, calc((100vh - 170px) * 16 / 9)); aspect-ratio: 16 / 9; }
    .slide {
        position: absolute; inset: 0; display: none; overflow: hidden;
        background: var(--paper); border: 1px solid var(--line); border-radius: 4px;
        box-shadow: 0 28px 70px rgba(31, 41, 35, .18);
        padding: clamp(28px, 4.4vw, 64px);
    }
    .slide.active { display: block; animation: rise .28s ease both; }
    .slide.active:not(.cover) { display: flex; flex-direction: column; justify-content: center; }
    .slide.cover.active { justify-content: space-between; }
    @keyframes rise { from { opacity: .2; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    .slide.dark { background: var(--olive-dark); color: #f4efe5; border-color: var(--olive-dark); }
    .slide.dark .kicker, .slide.dark .muted { color: #b9c9c0; }
    .slide.dark .rule { background: rgba(244, 239, 229, .22); }
    .num-ghost {
        position: absolute; right: 2.4%; bottom: -7%; font-family: Georgia, "Times New Roman", serif;
        font-size: clamp(120px, 20vw, 290px); line-height: 1; color: rgba(47, 91, 74, .07); pointer-events: none;
    }
    .kicker { font-size: clamp(10px, .9vw, 12px); letter-spacing: .16em; text-transform: uppercase; color: var(--rust); font-weight: 700; }
    .rule { width: 54px; height: 3px; background: var(--rust); margin: 14px 0 18px; }
    .display { font-family: Georgia, "Times New Roman", serif; font-weight: 400; line-height: 1.03; letter-spacing: -.02em; margin: 0; font-size: clamp(30px, 4.6vw, 58px); }
    .display.sm { font-size: clamp(25px, 3.3vw, 40px); }
    .lede { font-size: clamp(13px, 1.3vw, 17px); line-height: 1.55; color: #4e584f; max-width: 58ch; margin: 16px 0 0; }
    .muted { color: var(--muted); }
    .cover { display: flex; flex-direction: column; justify-content: space-between; }
    .cover .seal { width: 64px; height: 64px; border-radius: 50%; border: 2px solid rgba(244, 239, 229, .35); }
    .cover h1 { font-family: Georgia, serif; font-size: clamp(64px, 11vw, 158px); letter-spacing: -.05em; line-height: .86; margin: 14px 0 10px; }
    .cover .province { font-size: clamp(15px, 1.8vw, 24px); letter-spacing: .12em; text-transform: uppercase; color: #d9c7aa; }
    .cover .foot { font-size: 12px; color: #b9c9c0; border-top: 1px solid rgba(244, 239, 229, .2); padding-top: 12px; }
    .cols { display: grid; grid-template-columns: 1.2fr .8fr; gap: clamp(20px, 3vw, 44px); height: 100%; }
    .cols.equal { grid-template-columns: 1fr 1fr; }
    .cols .steps { grid-template-columns: 1fr 1fr; margin-top: 14px; }
    .col { min-width: 0; }
    .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 26px; }
    .stat { border-top: 2px solid var(--olive); padding-top: 10px; }
    .stat strong { display: block; font-family: Georgia, serif; font-size: clamp(26px, 3.4vw, 44px); font-weight: 400; line-height: 1; }
    .stat span { display: block; color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: .08em; margin-top: 6px; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 22px; }
    .card { border: 1px solid var(--line); background: var(--white); padding: 16px 18px; border-radius: 4px; }
    .card h3 { margin: 0 0 5px; font-family: Georgia, serif; font-weight: 400; font-size: 17px; }
    .card p { margin: 0; color: #59635a; font-size: 12.5px; line-height: 1.5; }
    .chain { display: flex; align-items: stretch; gap: 8px; margin-top: 26px; }
    .chain div { flex: 1; border: 1px solid var(--line); background: var(--white); padding: 14px; }
    .chain b { display: block; font-size: 12px; text-transform: uppercase; letter-spacing: .09em; color: var(--olive); }
    .chain span { display: block; margin-top: 6px; font-size: 12px; color: var(--muted); line-height: 1.45; }
    .chain i { align-self: center; color: var(--rust); font-style: normal; font-size: 18px; }
    .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 24px; }
    .step { background: var(--white); border: 1px solid var(--line); padding: 14px; position: relative; }
    .step b { color: var(--rust); font-family: Georgia, serif; font-size: 24px; font-weight: 400; }
    .step h4 { margin: 8px 0 4px; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; }
    .step p { margin: 0; font-size: 11.5px; color: var(--muted); line-height: 1.4; }
    .roles { width: 100%; border-collapse: collapse; margin-top: 18px; font-size: 12px; }
    .roles th, .roles td { text-align: left; border-bottom: 1px solid var(--line); padding: 7px 8px; vertical-align: top; }
    .roles th { color: var(--olive); text-transform: uppercase; letter-spacing: .07em; font-size: 10px; }
    .quote { font-family: Georgia, serif; font-size: clamp(22px, 2.7vw, 34px); line-height: 1.3; max-width: 22ch; }
    .list { margin: 16px 0 0; padding: 0; list-style: none; }
    .list li { padding: 8px 0 8px 24px; position: relative; border-bottom: 1px solid var(--line); font-size: 13px; }
    .list li::before { content: "—"; position: absolute; left: 0; color: var(--rust); }
    .pager { flex: 0 0 auto; display: flex; align-items: center; gap: 10px; padding: 6px 22px 12px; }
    .arrow { width: 36px; height: 36px; border-radius: 50%; border: 1px solid var(--line); background: var(--white); cursor: pointer; font-size: 16px; }
    .arrow:hover { border-color: var(--olive); }
    .dots { flex: 1; display: flex; gap: 4px; align-items: center; }
    .dot { flex: 1; height: 4px; border: 0; background: #d9cfbf; cursor: pointer; padding: 0; border-radius: 2px; }
    .dot.active { background: var(--rust); }
    .dot:hover { background: var(--olive); }
    .presenting .bar, .presenting .pager { display: none; }
    .presenting .stage-area { padding: 0; }
    .presenting .stage { width: min(100vw, calc(100vh * 16 / 9)); aspect-ratio: 16 / 9; }
    .presenting .slide { border-radius: 0; border: 0; box-shadow: none; }
    .presenting .present-counter { display: block; }
    .present-counter { display: none; position: fixed; right: 18px; bottom: 14px; z-index: 9; color: var(--olive-dark); font-weight: 700; font-size: 13px; background: rgba(255,255,255,.72); padding: 4px 9px; border-radius: 20px; }
    @media (max-width: 900px) {
        .cols, .cols.equal { grid-template-columns: 1fr; }
        .stats { grid-template-columns: repeat(2, 1fr); }
        .steps { grid-template-columns: 1fr 1fr; }
        .chain { flex-direction: column; }
        .chain i { transform: rotate(90deg); }
        .slide-title-bar { display: none; }
        .stage-area { padding: 10px; gap: 0; }
        .arrow { position: absolute; z-index: 4; opacity: .7; }
        .arrow.prev { left: 16px; } .arrow.next { right: 16px; }
        .stage-area { position: relative; }
    }
    .shot { border: 1px solid var(--line); background: var(--white); padding: 7px; border-radius: 3px; box-shadow: 0 16px 36px rgba(31,41,35,.12); }
    .shot img { display: block; width: 100%; height: auto; border: 1px solid #e4dccb; }
    .shot-cap { font-size: 9px; color: var(--muted); padding: 6px 2px 0; letter-spacing: .04em; text-transform: uppercase; }
    .pipeline { display: grid; grid-template-columns: repeat(7, 1fr); gap: 7px; margin-top: 24px; align-items: stretch; }
    .pipe-step { position: relative; background: var(--white); border: 1px solid var(--line); padding: 12px 10px; }
    .pipe-step b { display: inline-grid; place-items: center; width: 22px; height: 22px; border-radius: 50%; background: var(--olive); color: #fff; font-size: 10px; }
    .pipe-step h4 { margin: 8px 0 4px; font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; }
    .pipe-step p { margin: 0; font-size: 10px; line-height: 1.4; color: var(--muted); }
    .pipe-step:not(:last-child)::after { content: "›"; position: absolute; right: -8px; top: 50%; transform: translateY(-50%); color: var(--rust); font-size: 18px; z-index: 2; }
    .model-flow { display: grid; grid-template-columns: 1fr auto 1fr auto 1fr auto 1fr; gap: 8px; align-items: stretch; margin-top: 24px; }
    .model-node { background: var(--white); border: 1px solid var(--line); padding: 14px; }
    .model-node b { color: var(--rust); font-family: Georgia, serif; font-size: 22px; font-weight: 400; }
    .model-node h4 { margin: 5px 0 4px; font-size: 11px; text-transform: uppercase; letter-spacing: .07em; }
    .model-node p { margin: 0; font-size: 10.5px; color: var(--muted); line-height: 1.4; }
    .model-arrow { align-self: center; color: var(--rust); font-size: 22px; }
    .role-strip { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-top: 22px; }
    .role-chip { border-left: 3px solid var(--rust); background: var(--white); padding: 10px 12px; }
    .role-chip b { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
    .role-chip span { display: block; margin-top: 3px; font-size: 10.5px; color: var(--muted); }
    .presenting .stage { width: 100vw; height: 100vh; max-width: none; aspect-ratio: auto; }
    .presenting .slide { padding: clamp(28px, 3.2vw, 60px); }
    .presenting .display { font-size: clamp(42px, 6vw, 96px); }
    .presenting .display.sm { font-size: clamp(36px, 4.9vw, 76px); }
    .presenting .lede { font-size: clamp(17px, 1.6vw, 24px); }
    .presenting .stat strong { font-size: clamp(34px, 4.4vw, 64px); }
    .presenting .cover h1 { font-size: clamp(90px, 15vw, 210px); }
    .presenting .cols { height: auto; align-items: center; }
    .presenting .shot img { max-height: 58vh; object-fit: contain; }
    .maps-cols { grid-template-columns: .85fr 1.15fr; }
    .card h3 i, .model-node h4 i, .pipe-step h4 i { color: var(--rust); margin-right: 7px; font-size: 13px; }
    .model-node h4 i { font-size: 15px; }
    .roles td:first-child i { color: var(--olive); width: 18px; margin-right: 5px; }
    body { background: radial-gradient(900px 520px at 8% 0%, #e8f4f4 0%, transparent 55%), radial-gradient(900px 520px at 100% 20%, #fdf0dc 0%, transparent 55%), var(--paper); }
    .slide { background: linear-gradient(145deg, #ffffff 0%, #f7fbff 100%); }
    .slide::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 5px; background: linear-gradient(90deg, var(--olive), var(--sun) 45%, var(--rust) 100%); }
    .kicker { color: var(--rust); }
    .rule { background: linear-gradient(90deg, var(--rust), var(--sun)); width: 72px; height: 4px; }
    .card { border: 1px solid var(--line); border-top: 4px solid var(--olive); background: linear-gradient(180deg,#ffffff,#f4fbfb); }
    .card:nth-child(2) { border-top-color: var(--sky); background: linear-gradient(180deg,#ffffff,#f1f6ff); }
    .card:nth-child(3) { border-top-color: var(--sun); background: linear-gradient(180deg,#ffffff,#fff9ea); }
    .card:nth-child(4) { border-top-color: var(--plum); background: linear-gradient(180deg,#ffffff,#f8f3ff); }
    .stat:nth-child(1) { border-top-color: var(--olive); }
    .stat:nth-child(2) { border-top-color: var(--sun); }
    .stat:nth-child(3) { border-top-color: var(--rust); }
    .stat:nth-child(4) { border-top-color: var(--sky); }
    .stat:nth-child(5) { border-top-color: var(--plum); }
    .stat:nth-child(6) { border-top-color: var(--olive); }
    .stat:nth-child(7) { border-top-color: var(--sun); }
    .stat:nth-child(8) { border-top-color: var(--rust); }
    .stat strong { color: var(--ink); }
    .model-node:nth-child(1) { border-top: 4px solid var(--olive); }
    .model-node:nth-child(3) { border-top: 4px solid var(--sky); }
    .model-node:nth-child(5) { border-top: 4px solid var(--sun); }
    .model-node:nth-child(7) { border-top: 4px solid var(--rust); }
    .model-arrow { color: var(--rust); }
    .pipe-step { border-top: 4px solid var(--olive); background: linear-gradient(180deg,#ffffff,#f5fbfa); }
    .pipe-step:nth-child(1) { border-top-color: var(--olive); }
    .pipe-step:nth-child(2) { border-top-color: var(--sky); }
    .pipe-step:nth-child(3) { border-top-color: var(--sun); }
    .pipe-step:nth-child(4) { border-top-color: var(--rust); }
    .pipe-step:nth-child(5) { border-top-color: var(--plum); }
    .pipe-step:nth-child(6) { border-top-color: var(--olive); }
    .pipe-step:nth-child(7) { border-top-color: var(--rust); }
    .pipe-step b { background: var(--olive); }
    .role-chip { border-left-color: var(--olive); background: linear-gradient(90deg,#ffffff,#f4fbfb); }
    .role-chip:nth-child(2) { border-left-color: var(--sky); }
    .role-chip:nth-child(3) { border-left-color: var(--sun); }
    .shot { border-top: 5px solid var(--rust); box-shadow: 0 18px 40px rgba(16,42,67,.16); }
    .slide.cover { background: radial-gradient(circle at 82% 18%, rgba(242,184,75,.35), transparent 28%), radial-gradient(circle at 12% 88%, rgba(224,93,68,.28), transparent 30%), linear-gradient(135deg, #082f49 0%, #0f766e 58%, #115e59 100%); }
    .slide.cover .province { color: #ffd8a8; }
    .slide.cover h1 { color: #fff8ec; text-shadow: 0 8px 30px rgba(0,0,0,.18); }
    .slide.cover .lede { color: #d9f0ee; }
    .slide.cover .foot { color: #c8e6e2; border-top-color: rgba(255,255,255,.25); }
    .slide.dark:not(.cover) { background: radial-gradient(circle at 85% 20%, rgba(242,184,75,.18), transparent 30%), linear-gradient(135deg, #082f49 0%, #0b3b4a 60%, #14532d 100%); }
    .slide.dark:not(.cover)::before { background: linear-gradient(90deg, var(--sun), var(--rust)); }
    .roles th { color: var(--olive); border-bottom: 2px solid var(--sun); }
    .roles tr:nth-child(odd) td { background: #f6fbfb; }
    .demo-table { width: 100%; border-collapse: collapse; font-size: 11px; }
    .demo-table th, .demo-table td { border-bottom: 1px solid var(--line); padding: 8px 7px; text-align: left; }
    .demo-table th { font-size: 9px; letter-spacing: .07em; text-transform: uppercase; color: var(--muted); }
    .demo-table tbody tr:nth-child(even) td { background: #f6fbfb; }
    .demo-table tfoot td { font-weight: 700; background: #e8f0f7; color: var(--ink); border-top: 2px solid var(--olive); }
    .demo-table td:not(:first-child) { text-align: right; font-variant-numeric: tabular-nums; }
    @media print {
        body { overflow: visible; display: block; background: #fff; }
        .bar, .pager, .present-counter { display: none !important; }
        .stage-area { display: block; padding: 0; }
        .stage { width: 100%; aspect-ratio: auto; position: static; }
        .slide { position: static; display: block !important; page-break-after: always; box-shadow: none; border: 1px solid #ccc; margin-bottom: 10mm; min-height: 150mm; }
        .slide:last-child { page-break-after: auto; }
        .num-ghost { display: none; }
    }
</style>
</head>
<body>
<header class="bar">
    <div class="brand">
        <img src="<?= base_url('img/seal_128x128.png') ?>" alt="Province of Basilan seal">
        <div><b>BPDD</b><small>Basilan Provincial Development Data Bank</small></div>
    </div>
    <div class="spacer"></div>
    <div class="counter" id="counter">1 / 18</div>
    <div class="slide-title-bar" id="slideTitle"></div>
    <button type="button" class="btn primary" id="presentBtn" title="Present full screen (F)">Present</button>
    <button type="button" class="btn" id="printBtn" title="Print all slides">Print</button>
    <a class="btn" href="<?= site_url('dashboard') ?>" title="Back to BPDD">Close</a>
</header>

<main class="stage-area">
    <button type="button" class="arrow prev" id="prevBtn" aria-label="Previous slide">&#8249;</button>
    <div class="stage" id="stage">
        <section class="slide dark cover active" data-title="Cover">
            <div>
                <img class="seal" src="<?= base_url('img/seal_128x128.png') ?>" alt="Province of Basilan seal">
                <h1>BPDD</h1>
                <div class="province">Basilan Provincial Development Data Bank</div>
            </div>
            <div>
                <p class="lede" style="color:#d9f0ee">A source-attributed evidence base for planning, investment programming and the PDPFP/PDIP of the Province of Basilan.</p>
                <div class="foot">Built by the Information Communication Technology (ICT) Division · Province of Basilan · <?= date('F Y') ?></div>
            </div>
        </section>

        <section class="slide" data-title="Why an evidence base">
            <div class="num-ghost">01</div>
            <div class="cols">
                <div class="col">
                    <div class="kicker">The purpose</div>
                    <div class="rule"></div>
                    <h2 class="display sm">One province.<br>One evidence base.</h2>
                    <p class="lede">Planning decisions are only as strong as the evidence behind them. BPDD brings indicators, tables, maps and projects into one place — with the period, geography, office and source attached to every value.</p>
                    <ul class="list">
                        <li>Replace scattered spreadsheets and one-off requests.</li>
                        <li>Keep every figure traceable to its source.</li>
                        <li>Give offices a single, consistent entry route.</li>
                        <li>Publish official data only after review and approval.</li>
                    </ul>
                </div>
                <div class="col">
                    <div class="shot"><img src="<?= base_url('assets/img/guide/summary-report.jpg') ?>" alt="BPDD summary report"><div class="shot-cap">One evidence base · summary view</div></div>
                </div>
            </div>
        </section>

        <section class="slide" data-title="What BPDD holds">
            <div class="kicker">The contents</div>
            <div class="rule"></div>
            <h2 class="display sm">Four kinds of evidence, one system.</h2>
            <div class="grid-2">
                <div class="card"><h3><i class="fa-solid fa-chart-line" aria-hidden="true"></i>Indicators &amp; observations</h3><p>Single values with a unit, period, geography, office, source and workflow state — the monitoring layer.</p></div>
                <div class="card"><h3><i class="fa-solid fa-table" aria-hidden="true"></i>Data tables</h3><p>Structured registers with questions and many rows, the way PDPFP and PDIP annexes are actually filled.</p></div>
                <div class="card"><h3><i class="fa-solid fa-map" aria-hidden="true"></i>Maps</h3><p>The PDPFP/PDIP map register, plus geography boundaries drawn over an OpenStreetMap basemap.</p></div>
                <div class="card"><h3><i class="fa-solid fa-diagram-project" aria-hidden="true"></i>Projects</h3><p>Programmed and ongoing projects with funding, schedule, accomplishment and source documents.</p></div>
            </div>
        </section>

        <section class="slide" data-title="The data bank today">
            <div class="kicker">Current coverage</div>
            <div class="rule"></div>
            <h2 class="display sm">The data bank today.</h2>
            <div class="stats">
                <div class="stat"><strong><?= number_format($c['sectors']) ?></strong><span>Planning sectors</span></div>
                <div class="stat"><strong><?= number_format($c['indicators']) ?></strong><span>Active indicators</span></div>
                <div class="stat"><strong><?= number_format($c['observations']) ?></strong><span>Observations</span></div>
                <div class="stat"><strong><?= number_format($c['tables']) ?></strong><span>Data tables</span></div>
                <div class="stat"><strong><?= number_format($c['submissions']) ?></strong><span>Table submissions</span></div>
                <div class="stat"><strong><?= number_format($c['rows']) ?></strong><span>Rows collected</span></div>
                <div class="stat"><strong><?= number_format($c['maps']) ?></strong><span>Maps registered</span></div>
                <div class="stat"><strong><?= number_format($c['units']) ?></strong><span>Geographic units</span></div>
            </div>
            <p class="lede">The catalogue is in place. The next step is filling it: every indicator, table and map has an owner and a route into the bank.</p>
        </section>

                <section class="slide" data-title="Inside BPDD">
            <div class="cols">
                <div class="col">
                    <div class="kicker">The working screen</div>
                    <div class="rule"></div>
                    <h2 class="display sm">One place to see the province.</h2>
                    <p class="lede">The overview brings the whole evidence base together: sectors, indicators, observations and the latest values, with the source and period attached.</p>
                    <ul class="list">
                        <li>Spot gaps by sector at a glance.</li>
                        <li>Open an indicator straight from its row.</li>
                        <li>See what is waiting for PPDO review.</li>
                    </ul>
                </div>
                <div class="col">
                    <div class="shot"><img src="<?= base_url('assets/img/guide/overview.jpg') ?>" alt="BPDD planning overview"><div class="shot-cap">Planning overview · live BPDD screen</div></div>
                </div>
            </div>
        </section>
<section class="slide" data-title="From sector to value">
            <div class="kicker">The data model</div>
            <div class="rule"></div>
            <h2 class="display sm">Every value knows where it belongs.</h2>
            <div class="model-flow">
                <div class="model-node"><b>01</b><h4><i class="fa-solid fa-layer-group" aria-hidden="true"></i>Sector</h4><p>Social, economic, infrastructure, environment, institutional, peace and tourism.</p></div>
                <div class="model-arrow">&rarr;</div>
                <div class="model-node"><b>02</b><h4><i class="fa-solid fa-ruler-combined" aria-hidden="true"></i>Indicator</h4><p>A defined measure with a unit, computation and classification.</p></div>
                <div class="model-arrow">&rarr;</div>
                <div class="model-node"><b>03</b><h4><i class="fa-solid fa-location-dot" aria-hidden="true"></i>Observation</h4><p>One value for one period and geographic unit, supplied by one office.</p></div>
                <div class="model-arrow">&rarr;</div>
                <div class="model-node"><b>04</b><h4><i class="fa-solid fa-fingerprint" aria-hidden="true"></i>Evidence</h4><p>Source, quality note, revision history and workflow state.</p></div>
            </div>
            <p class="lede">Every layer points back to the one before it — so a published figure can always be traced to its sector, its definition and the office that supplied it.</p>
        </section>

        <section class="slide" data-title="Tables that keep their answers">
            <div class="kicker">Data tables</div>
            <div class="rule"></div>
            <h2 class="display sm">A register — and the answers inside it.</h2>
            <div class="cols">
                <div class="col">
                    <div class="steps">
                        <div class="step"><b>01</b><h4>Register</h4><p>The PPDO defines the table, its questions and the office that supplies it.</p></div>
                        <div class="step"><b>02</b><h4><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>Fill</h4><p>The office downloads the template, enters one row per LGU or record, and uploads it.</p></div>
                        <div class="step"><b>03</b><h4>Check</h4><p>Headings, numbers, geography and duplicates are validated before anything is saved.</p></div>
                        <div class="step"><b>04</b><h4>Publish</h4><p>Submit, review, validate, approve — then the table becomes official.</p></div>
                    </div>
                    <p class="lede"><?= number_format($c['tables']) ?> tables · <?= number_format($c['submissions']) ?> submissions · <?= number_format($c['rows']) ?> rows collected.</p>
                </div>
                <div class="col">
                    <div class="shot"><img src="<?= base_url('assets/img/guide/table-entry.jpg') ?>" alt="Data table entry screen"><div class="shot-cap">Data table · source, template and upload</div></div>
                </div>
            </div>
        </section>

                        <section class="slide" data-title="Totals that add up">
            <div class="cols">
                <div class="col">
                    <div class="kicker">Automatic totals</div>
                    <div class="rule"></div>
                    <h2 class="display sm">One tick. A trustworthy total.</h2>
                    <p class="lede">Administrators mark a numeric question <strong>TOTAL</strong> once. BPDD calculates the row, so nobody retypes a provincial figure.</p>
                    <div class="grid-2" style="margin-top:18px">
                        <div class="card"><h3><i class="fa-solid fa-plus" aria-hidden="true"></i>Counts &amp; amounts</h3><p>Population, households, land area, currency — summed down every row.</p></div>
                        <div class="card"><h3><i class="fa-solid fa-percent" aria-hidden="true"></i>Percentages</h3><p>Averaged, not added. A column of shares can never total 10 times itself.</p></div>
                    </div>
                    <ul class="list" style="margin-top:16px">
                        <li>A manual row labelled <strong>Total</strong> is ignored, so nothing is counted twice.</li>
                        <li>The total appears on entry, published and printed tables — and is never stored as a row.</li>
                    </ul>
                </div>
                <div class="col">
                    <div class="shot" style="padding:18px 20px">
                        <table class="demo-table">
                            <thead><tr><th>City / municipality</th><th>Population</th><th>Growth</th></tr></thead>
                            <tbody>
                                <tr><td>Akbar</td><td>23,098</td><td>5.98%</td></tr>
                                <tr><td>Al-Barka</td><td>23,736</td><td>2.71%</td></tr>
                                <tr><td>Isabela City</td><td>130,379</td><td>3.10%</td></tr>
                                <tr><td>Lamitan City</td><td>100,150</td><td>6.34%</td></tr>
                            </tbody>
                            <tfoot><tr><td>TOTAL</td><td>556,586</td><td>3.9%</td></tr></tfoot>
                        </table>
                        <div class="shot-cap">Calculated totals · not another data row</div>
                    </div>
                </div>
            </div>
        </section>
        <section class="slide" data-title="Cross-cutting lens">
            <div class="cols">
                <div class="col">
                    <div class="kicker">Cross-cutting tags</div>
                    <div class="rule"></div>
                    <h2 class="display sm">One indicator, many lenses.</h2>
                    <p class="lede">Sectors say where a measure belongs. Cross-cutting tags say which policy lens also applies — GAD, climate, DRRM, SDGs, vulnerable groups and more.</p>
                    <ul class="list">
                        <li><strong><?= number_format($c['tags']) ?> tags</strong> across <?= number_format($c['tagged_indicators']) ?> tagged indicators.</li>
                        <li>One indicator can carry several tags; one tag can span many sectors.</li>
                        <li>Select a tag on <strong>Indicator data</strong> for a cross-sector view.</li>
                        <li>Tag totals now appear on the dashboard, summary report and data register.</li>
                    </ul>
                </div>
                <div class="col">
                    <div class="grid-2">
                        <div class="card"><h3><i class="fa-solid fa-venus-mars" aria-hidden="true"></i>GAD / GESI</h3><p>Gender equality and social inclusion.</p></div>
                        <div class="card"><h3><i class="fa-solid fa-cloud-sun-rain" aria-hidden="true"></i>Climate</h3><p>Climate change adaptation.</p></div>
                        <div class="card"><h3><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>DRRM</h3><p>Disaster risk reduction and management.</p></div>
                        <div class="card"><h3><i class="fa-solid fa-bullseye" aria-hidden="true"></i>SDGs</h3><p>Sustainable Development Goals.</p></div>
                    </div>
                    <p class="shot-cap" style="margin-top:12px">Indicators can belong to more than one lens at the same time.</p>
                </div>
            </div>
        </section>
<section class="slide" data-title="Register to publish">
            <div class="kicker">The reporting chain</div>
            <div class="rule"></div>
            <h2 class="display sm">From register to report — one controlled path.</h2>
            <div class="pipeline">
                <div class="pipe-step"><b>1</b><h4><i class="fa-solid fa-plus" aria-hidden="true"></i>Register</h4><p>The PPDO creates the table, questions, sector and owner.</p></div>
                <div class="pipe-step"><b>2</b><h4><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>Fill</h4><p>The office downloads the template and enters every row.</p></div>
                <div class="pipe-step"><b>3</b><h4><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Check</h4><p>Headings, geography and numbers are validated.</p></div>
                <div class="pipe-step"><b>4</b><h4><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Submit</h4><p>The office sends the completed table to the PPDO.</p></div>
                <div class="pipe-step"><b>5</b><h4><i class="fa-solid fa-user-check" aria-hidden="true"></i>Review</h4><p>A reviewer checks the source and content.</p></div>
                <div class="pipe-step"><b>6</b><h4><i class="fa-solid fa-check-double" aria-hidden="true"></i>Validate</h4><p>Accepted records move to approval; errors are returned.</p></div>
                <div class="pipe-step"><b>7</b><h4><i class="fa-solid fa-globe" aria-hidden="true"></i>Publish</h4><p>An approver makes it official — and reportable.</p></div>
            </div>
            <p class="lede">No step can be skipped. Each one records who acted, when, and on which version — and only published data reaches the reports.</p>
        </section>
<section class="slide" data-title="Maps and geography">
            <div class="kicker">Place matters</div>
            <div class="rule"></div>
            <h2 class="display sm">Every figure can be placed on the map.</h2>
            <div class="cols maps-cols">
                <div class="col">
                    <div class="stats" style="grid-template-columns:1fr 1fr;margin-top:8px">
                        <div class="stat"><strong><?= number_format($c['units']) ?></strong><span>Geographic units</span></div>
                        <div class="stat"><strong><?= number_format($c['drawn']) ?></strong><span>With boundaries</span></div>
                        <div class="stat"><strong><?= number_format($c['maps']) ?></strong><span>Registered maps</span></div>
                        <div class="stat"><strong><?= number_format($c['map_images']) ?></strong><span>Images uploaded</span></div>
                    </div>
                </div>
                <div class="col">
                    <div class="shot"><img src="<?= base_url('assets/img/guide/geography.jpg') ?>" alt="Basilan geography map"><div class="shot-cap">Basilan boundaries · OpenStreetMap</div></div>
                </div>
            </div>
            <p class="lede">The map register records the PDPFP/PDIP maps and the office responsible for each one. Source on the register is that responsible office — currently the ICT Division for the PDPFP set. Geography filters connect tables, maps and reports to the same LGUs.</p>
        </section>

        <section class="slide" data-title="The workflow">
            <div class="kicker">Accountability</div>
            <div class="rule"></div>
            <h2 class="display sm">Draft to published — with a trail.</h2>
            <div class="cols">
                <div class="col">
                    <div class="steps">
                        <div class="step"><b>1</b><h4>Draft</h4><p>The office enters or imports its data.</p></div>
                        <div class="step"><b>2</b><h4>Submitted</h4><p>The office sends it to the PPDO for review.</p></div>
                        <div class="step"><b>3</b><h4>Validated</h4><p>Reviewers accept it, or return it with a note.</p></div>
                        <div class="step"><b>4</b><h4>Published</h4><p>An approver publishes it as the official record.</p></div>
                    </div>
                    <p class="lede">Every step records who acted, when, and why. Published tables are visible in the Data library according to their classification.</p>
                </div>
                <div class="col">
                    <div class="shot"><img src="<?= base_url('assets/img/guide/reviews.jpg') ?>" alt="Data review screen"><div class="shot-cap">Data reviews · validate, return or publish</div></div>
                </div>
            </div>
        </section>

        <section class="slide" data-title="Reports that answer questions">
            <div class="kicker">Reporting</div>
            <div class="rule"></div>
            <h2 class="display sm">From raw entries to a briefing.</h2>
            <div class="grid-2">
                <div class="card"><h3><i class="fa-solid fa-chart-pie" aria-hidden="true"></i>Data dashboard</h3><p>Coverage, workflow, sector and map charts, plus a chart of the values entered in any published table.</p></div>
                <div class="card"><h3><i class="fa-solid fa-file-lines" aria-hidden="true"></i>Summary report</h3><p>A one-page overview of indicators, tables, submissions, rows and maps — printable or PDF.</p></div>
                <div class="card"><h3><i class="fa-solid fa-list-check" aria-hidden="true"></i>Submission progress</h3><p>Every submission, its owner, status and review note, with a workflow bar and CSV export.</p></div>
                <div class="card"><h3><i class="fa-solid fa-table-list" aria-hidden="true"></i>Data register report</h3><p>All tables and maps filtered by sector, sub-sector, department and city/municipality — with printable answers.</p></div>
            </div>
        </section>

                <section class="slide" data-title="Reporting in action">
            <div class="cols">
                <div class="col">
                    <div class="kicker">Reporting in action</div>
                    <div class="rule"></div>
                    <h2 class="display sm">The same data, shaped for the question.</h2>
                    <p class="lede">Reports are not a separate spreadsheet. They read the same tables, apply the same filters and respect the same classification.</p>
                    <ul class="list">
                        <li>Filter tables and maps by sector, sub-sector, department and LGU.</li>
                        <li>Print the register with the entered answers, or one map per page.</li>
                        <li>Export the summary and submission progress for a briefing.</li>
                    </ul>
                </div>
                <div class="col">
                    <div class="shot"><img src="<?= base_url('assets/img/guide/data-report.jpg') ?>" alt="Data register report"><div class="shot-cap">Data register report · tables and maps</div></div>
                </div>
            </div>
        </section>
<section class="slide" data-title="Data protection">
            <div class="kicker">Trust</div>
            <div class="rule"></div>
            <h2 class="display sm">Protection is part of the design.</h2>
            <div class="cols">
                <div class="col">
                    <ul class="list">
                        <li><strong>Classification on every record</strong> — public, internal, confidential or restricted.</li>
                        <li><strong>Restricted vault</strong> — restricted fields can be sealed with authenticated encryption.</li>
                        <li><strong>Export approvals</strong> — confidential and restricted downloads are requested and decided, not assumed.</li>
                        <li><strong>Audit trail</strong> — sign-ins, edits, restricted access and exports are recorded.</li>
                        <li><strong>Role-based access</strong> — offices see their own data; PPDO and the DPO see what their role allows.</li>
                        <li><strong>Backups</strong> — database and uploaded files can be captured in one ZIP.</li>
                    </ul>
                </div>
                <div class="col">
                    <div class="shot"><img src="<?= base_url('assets/img/guide/restricted.jpg') ?>" alt="Restricted data register"><div class="shot-cap">Restricted data · authorised roles only</div></div>
                </div>
            </div>
        </section>

        <section class="slide" data-title="Roles and responsibilities">
            <div class="kicker">Who does what</div>
            <div class="rule"></div>
            <h2 class="display sm">A role for every step.</h2>
            <table class="roles">
                <thead><tr><th>Role</th><th>Responsibility</th></tr></thead>
                <tbody>
                <tr><td><i class="fa-solid fa-user-pen" aria-hidden="true"></i>Office submitter / data steward</td><td>Enter and submit their office’s indicator values, tables and projects.</td></tr>
                <tr><td><i class="fa-solid fa-magnifying-glass-chart" aria-hidden="true"></i>PPDO reviewer</td><td>Check sources and values; validate or return submissions.</td></tr>
                <tr><td><i class="fa-solid fa-stamp" aria-hidden="true"></i>PPDO approver</td><td>Publish validated records.</td></tr>
                <tr><td><i class="fa-solid fa-gears" aria-hidden="true"></i>PPDO administrator</td><td>Configure catalogs, tables and maps; manage accounts.</td></tr>
                <tr><td><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>Data protection officer</td><td>Restricted data, export approvals and audit.</td></tr>
                <tr><td><i class="fa-solid fa-server" aria-hidden="true"></i>System administrator</td><td>Users, mail, backups and the platform.</td></tr>
                </tbody>
            </table>
        </section>

        <section class="slide" data-title="What comes next">
            <div class="kicker">The next 90 days</div>
            <div class="rule"></div>
            <h2 class="display sm">The catalogue is built. Now fill it.</h2>
            <div class="grid-2">
                <div class="card"><h3><i class="fa-solid fa-chart-simple" aria-hidden="true"></i>Complete indicator encoding</h3><p>Every active indicator should have a value for every LGU and period, with a source.</p></div>
                <div class="card"><h3><i class="fa-solid fa-building-columns" aria-hidden="true"></i>Assign tables to offices</h3><p>Move the PDPFP tables from PPDO to the department that actually supplies them.</p></div>
                <div class="card"><h3><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>Upload the map images</h3><p>Attach the Basilan version to each PDPFP map record.</p></div>
                <div class="card"><h3><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i>Train and review</h3><p>Walk each office through the guide, then run the first review cycle.</p></div>
            </div>
        </section>

        <section class="slide dark" data-title="Close">
            <div class="num-ghost" style="color:rgba(244,239,229,.06)">B</div>
            <div style="display:flex;flex-direction:column;justify-content:space-between;height:100%">
                <div>
                    <div class="kicker" style="color:#d9c7aa">Basilan Provincial Development Data Bank</div>
                    <div class="rule" style="background:#d9c7aa"></div>
                    <h2 class="display">Evidence for<br>better decisions.</h2>
                </div>
                <div class="cover foot" style="border-top:1px solid rgba(244,239,229,.2)">
                    Information Communication Technology (ICT) Division · Province of Basilan<br>
                    User guide and presentation available under Help in BPDD.
                </div>
            </div>
        </section>
    </div>
    <button type="button" class="arrow next" id="nextBtn" aria-label="Next slide">&#8250;</button>
    <div class="present-counter" id="presentCounter">1 / 18</div>
</main>

<nav class="pager" aria-label="Slides">
    <button type="button" class="arrow" id="prevBtn2" aria-label="Previous slide">&#8249;</button>
    <div class="dots" id="dots"></div>
    <button type="button" class="arrow" id="nextBtn2" aria-label="Next slide">&#8250;</button>
</nav>

<script>
(function () {
    var slides = Array.prototype.slice.call(document.querySelectorAll('.slide'));
    var dots = document.getElementById('dots');
    var counter = document.getElementById('counter');
    var title = document.getElementById('slideTitle');
    var presentCounter = document.getElementById('presentCounter');
    var index = 0;

    slides.forEach(function (slide, i) {
        var dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'dot' + (i === 0 ? ' active' : '');
        dot.title = slide.dataset.title || ('Slide ' + (i + 1));
        dot.setAttribute('aria-label', dot.title);
        dot.addEventListener('click', function () { show(i); });
        dots.appendChild(dot);
    });
    var dotEls = Array.prototype.slice.call(dots.children);

    function show(next) {
        index = Math.max(0, Math.min(slides.length - 1, next));
        slides.forEach(function (slide, i) { slide.classList.toggle('active', i === index); });
        dotEls.forEach(function (dot, i) { dot.classList.toggle('active', i === index); });
        counter.textContent = (index + 1) + ' / ' + slides.length;
        presentCounter.textContent = (index + 1) + ' / ' + slides.length;
        title.textContent = slides[index].dataset.title || '';
        if (history.replaceState) { history.replaceState(null, '', '#' + (index + 1)); }
    }

    document.getElementById('prevBtn').addEventListener('click', function () { show(index - 1); });
    document.getElementById('nextBtn').addEventListener('click', function () { show(index + 1); });
    document.getElementById('prevBtn2').addEventListener('click', function () { show(index - 1); });
    document.getElementById('nextBtn2').addEventListener('click', function () { show(index + 1); });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight' || event.key === 'PageDown' || event.key === ' ') { event.preventDefault(); show(index + 1); }
        if (event.key === 'ArrowLeft' || event.key === 'PageUp') { event.preventDefault(); show(index - 1); }
        if (event.key === 'Home') { event.preventDefault(); show(0); }
        if (event.key === 'End') { event.preventDefault(); show(slides.length - 1); }
        if (event.key === 'f' || event.key === 'F') { event.preventDefault(); togglePresent(); }
    });

    var startX = null;
    document.getElementById('stage').addEventListener('touchstart', function (event) { startX = event.touches[0].clientX; }, { passive: true });
    document.getElementById('stage').addEventListener('touchend', function (event) {
        if (startX === null) return;
        var delta = event.changedTouches[0].clientX - startX;
        if (Math.abs(delta) > 45) { show(index + (delta < 0 ? 1 : -1)); }
        startX = null;
    }, { passive: true });

    function togglePresent() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().then(function () { document.body.classList.add('presenting'); }).catch(function () { document.body.classList.add('presenting'); });
        } else {
            document.exitFullscreen().then(function () { document.body.classList.remove('presenting'); }).catch(function () { document.body.classList.remove('presenting'); });
        }
    }
    document.getElementById('presentBtn').addEventListener('click', togglePresent);
    document.addEventListener('fullscreenchange', function () {
        if (!document.fullscreenElement) { document.body.classList.remove('presenting'); }
    });
    document.getElementById('printBtn').addEventListener('click', function () { window.print(); });

    var hash = parseInt((location.hash || '').replace('#', ''), 10);
    show(isFinite(hash) && hash > 0 ? hash - 1 : 0);
})();
</script>
</body>
</html>
