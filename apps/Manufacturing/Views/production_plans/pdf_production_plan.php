<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(t('module.production_plans.pdf_title')) ?></title>
    <style>:root {
  /* Centralized print palette (values preserved exactly). */
  --print-333: #333;
  --print-f0f0f0: #f0f0f0;
  --print-555: #555;
  --print-888: #888;
}

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: var(--print-333);
        }
        @page {
            margin: 24px;
            size: A4 portrait;
        }
        .page {
            max-width: 100%;
        }
        h1 {
            font-size: 16px;
            margin-bottom: 8px;
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        table th, table td {
            border: 1px solid var(--print-333);
            padding: 6px 4px;
            text-align: left;
        }
        table th {
            background-color: var(--print-f0f0f0);
            font-weight: bold;
        }
        .header-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            <table>
                <thead>
                    <tr>
                        <th><?= e(t('module.production_plans.pdf_field')) ?></th>
                        <th><?= e(t('module.production_plans.pdf_value')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th><?= e(t('production_plans.added_by_column')) ?></th>
                        <td><?= e((string)($row['added_by'] ?? '-')) ?></td>
                    </tr>
                </tbody>
            </table>
            margin-bottom: 12px;
        }
        .header-item {
            flex: 1;
            min-width: 150px;
        }
        .label {
            font-weight: bold;
            color: var(--print-555);
            font-size: 10px;
        }
        .value {
            color: var(--print-333);
            font-size: 11px;
        }
        .footer {
            margin-top: 12px;
            text-align: center;
            color: var(--print-888);
            font-size: 9px;
        }
    </style>
</head>
<body>
<div class="page">
    <h1><?= e(t('module.production_plans.pdf_title')) ?></h1>
    
    <div class="header-row">
        <div class="header-item">
            <div class="label">Plan ID:</div>
            <div class="value"><?= (int)$row['id'] ?></div>
        </div>
        <div class="header-item">
            <div class="label">Plan Date:</div>
            <div class="value"><?= e((string)$row['plan_date']) ?></div>
        </div>
        <div class="header-item">
            <div class="label">Status:</div>
            <div class="value"><?= e((string)$row['status']) ?></div>
        </div>
        <div class="header-item">
            <div class="label">Plan Type:</div>
            <div class="value"><?= e((string)$row['plan_type']) ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th><?= e(t('common.machine')) ?></th>
                <th><?= e(t('module.production_plans.pdf_part_product')) ?></th>
                <th><?= e(t('module.production_plans.pdf_part_number')) ?></th>
                <th><?= e(t('module.production_plans.pdf_planned_qty')) ?></th>
                <th><?= e(t('common.sequence')) ?></th>
                <th><?= e(t('module.production_plans.pdf_runtime_hours')) ?></th>
                <th><?= e(t('module.production_plans.pdf_coverage_pct')) ?></th>
                <th><?= e(t('module.production_plans.pdf_shortage_qty')) ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= e((string)$row['machine_no']) ?> - <?= e((string)$row['machine_name']) ?></td>
                <td><?= e((string)$row['parts_name']) ?></td>
                <td><?= e((string)$row['parts_number']) ?></td>
                <td><?= e((string)$row['planned_qty']) ?></td>
                <td><?= (int)$row['sequence_no'] ?></td>
                <td><?= e((string)($row['runtime'] ?? '—')) ?></td>
                <td><?= e((string)$row['coverage_pct']) ?></td>
                <td><?= e((string)$row['shortage_qty']) ?></td>
            </tr>
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th><?= e(t('module.production_plans.pdf_field')) ?></th>
                <th><?= e(t('module.production_plans.pdf_value')) ?></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= e(t('production_plans.auto_created_label')) ?></td>
                <td><?= (int)$row['auto_created'] === 1 ? e(t('common.yes')) : e(t('common.no')) ?></td>
            </tr>
            <tr>
                <td><?= e(t('module.production_plans.reference_doctype')) ?></td>
                <td><?= e((string)($row['reference_doctype'] ?? '—')) ?></td>
            </tr>
            <tr>
                <td><?= e(t('module.production_plans.reference_name')) ?></td>
                <td><?= e((string)($row['reference_name'] ?? '—')) ?></td>
            </tr>
            <tr>
                <td><?= e(t('notes')) ?></td>
                <td><?= nl2br(e((string)($row['notes'] ?? '—'))) ?></td>
            </tr>
            <tr>
                <td><?= e(t('module.production_plans.pdf_created_at')) ?></td>
                <td><?= e((string)$row['created_at']) ?></td>
            </tr>
            <tr>
                <td><?= e(t('module.production_plans.pdf_updated_at')) ?></td>
                <td><?= e((string)($row['updated_at'] ?? '—')) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="u-style-a3f2aa21fb">
        <p>English | 日本語 | नेपाली</p>
    </div>

    <div class="footer">
        <p>This document is automatically generated. Print date: <?= date('Y-m-d H:i:s') ?></p>
    </div>
</div>
</body>
</html>
