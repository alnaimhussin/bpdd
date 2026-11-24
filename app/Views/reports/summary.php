<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { margin: 0; padding: 18px; color: #172b3a; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 11px; }
        .summary-report h1 { font-size: 20px; margin: 4px 0 2px; }
        .summary-report h2 { font-size: 13px; margin: 16px 0 5px; }
        .summary-metrics { grid-template-columns: repeat(4, 1fr) !important; }
        .summary-table th, .summary-table td { padding: 4px 6px; }
    </style>
</head>
<body>
    <?= $this->include('reports/summary_content') ?>
</body>
</html>
