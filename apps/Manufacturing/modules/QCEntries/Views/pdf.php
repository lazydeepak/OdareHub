<?php require __DIR__ . '/partials/report-data.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= e($tt('q_c_entries.report_print_title')) ?></title>
    <?php require __DIR__ . '/partials/report-styles.php'; ?>
    <style>
        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #111;
        }

        .card {
            margin: 0 0 6mm 0;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 18px;
        }

        .ui-block {
            min-width: 120px;
        }

        .muted {
            color: #555;
        }
    </style>
</head>
<body>
<?php require __DIR__ . '/partials/report-body.php'; ?>
</body>
</html>
