<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Published data tables of the Basilan Provincial Development Data Bank">
    <title><?= esc($title ?? 'Published data') ?> - BPDD</title>
    <link rel="icon" href="<?= base_url('img/seal_128x128.png') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font/source-sans-pro.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/font-awesome/css/solid.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(ROOTPATH . 'assets/css/app.css') ?>">
    <style>
        body { margin: 0; background: #f4f7f9; color: #172b3a; font-family: 'Source Sans Pro', sans-serif; }
        .public-header { background: linear-gradient(110deg, #450a0a, #7f1d1d 58%, #991b1b); color: #fff; }
        .public-header .inner { max-width: 1200px; margin: 0 auto; padding: 14px 18px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .public-brand { display: flex; align-items: center; gap: 10px; color: #fff; text-decoration: none; }
        .public-brand img { width: 40px; height: 40px; border-radius: 50%; background: #fff; padding: 2px; }
        .public-brand small { display: block; font-size: 11px; color: #f1caca; line-height: 1.2; }
        .public-brand strong { display: block; font-size: 16px; line-height: 1.2; }
        .public-header nav { margin-left: auto; display: flex; gap: 16px; font-size: 13px; }
        .public-header nav a { color: #ffe4e4; text-decoration: none; }
        .public-header nav a:hover { color: #fff; }
        .public-wrap { max-width: 1200px; margin: 0 auto; padding: 26px 18px 60px; }
        .public-footer { border-top: 1px solid #dce5eb; padding: 16px 18px; text-align: center; color: #637484; font-size: 12px; }
        .public-footer strong { color: #172b3a; }
    </style>
</head>
<body>
    <header class="public-header">
        <div class="inner">
            <a class="public-brand" href="<?= site_url('published-tables') ?>">
                <img src="<?= base_url('img/seal_128x128.png') ?>" alt="Province of Basilan seal">
                <span><small>Provincial Government of Basilan</small><strong>BPDD &middot; Published data</strong></span>
            </a>
            <nav>
                <a href="<?= site_url('published-tables') ?>">Tables</a>`n                <a href="<?= site_url('published-observations') ?>">Observations</a>
                <a href="<?= site_url('login') ?>">Staff sign in</a>
            </nav>
        </div>
    </header>

    <main class="public-wrap">
        <?= $this->renderSection('content') ?>
    </main>

    <footer class="public-footer">
        <strong>Provincial Government of Basilan</strong> &middot; Provincial Planning and Development Office &middot; BPDD
    </footer>
</body>
</html>
