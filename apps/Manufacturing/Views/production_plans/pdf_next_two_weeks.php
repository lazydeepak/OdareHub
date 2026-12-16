<?php
/** @var string $start_date */
/** @var string $end_date */
/** @var int $total_rows */
/** @var array<int,array<string,mixed>> $groups */
/** @var int $organization_id */
/** @var string $organization_name */
$windowText = strtr((string)t('module.production_plans.print_window'), [
    '{start}' => (string)$start_date,
    '{end}' => (string)$end_date,
]);
$totalText = strtr((string)t('module.production_plans.print_total'), [
    '{count}' => (string)(int)$total_rows,
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= e((string)t('module.production_plans.print_title')) ?></title>
    <style>:root {
  /* Centralized print palette (values preserved exactly). */
  --print-111: #111;
  --print-cfd3d8: #cfd3d8;
  --print-555: #555;
  --print-f2f4f7: #f2f4f7;
  --print-d9dee4: #d9dee4;
  --print-eef1f5: #eef1f5;
}

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            color: var(--print-111);
            font-size: 11px;
            line-height: 1.35;
        }

        .header {
            margin-bottom: 10px;
            border-bottom: 1px solid var(--print-cfd3d8);
            padding-bottom: 8px;
        }

        .title {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }

        .muted {
            color: var(--print-555);
            font-size: 11px;
            margin-top: 3px;
        }

        .machine-block {
            margin-top: 12px;
            page-break-inside: avoid;
        }

        .machine-title {
            margin: 0 0 6px;
            font-size: 13px;
            font-weight: 700;
            background: var(--print-f2f4f7);
            padding: 5px 7px;
            border: 1px solid var(--print-d9dee4);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 1px solid var(--print-d9dee4);
            padding: 5px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }

        thead th {
            background: var(--print-eef1f5);
            font-weight: 700;
        }

        .right {
            text-align: right;
        }

        .part-number {
            color: var(--print-555);
            font-size: 10px;
            margin-top: 2px;
        }

        .empty {
            margin-top: 12px;
            padding: 10px;
            border: 1px dashed var(--print-cfd3d8);
            color: var(--print-555);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 class="title"><?= e((string)t('module.production_plans.print_title')) ?></h1>
        <div class="muted"><?= e((string)t('production_plans.schedule_scope_label')) ?>: <?= e((string)($organization_name ?? ('#' . (int)($organization_id ?? 0)))) ?></div>
        <div class="muted"><?= e($windowText) ?></div>
        <div class="muted"><?= e($totalText) ?> &middot; <?= e((string)t('production_plans.schedule_all_statuses_note')) ?></div>
    </div>

    <?php if (empty($groups ?? [])): ?>
        <div class="empty"><?= e((string)t('module.production_plans.print_none')) ?></div>
    <?php else: ?>
        <?php foreach ($groups as $group): ?>
            <div class="machine-block">
                <h2 class="machine-title"><?= e(((string)($group['machine_label'] ?? '')) !== '' ? (string)$group['machine_label'] : sprintf((string)t('production_plans.schedule_machine_fallback'), (int)($group['machine_id'] ?? 0))) ?></h2>
                <table>
                    <thead>
                        <tr>
                            <th class="u-style-3d7d7015fc"><?= e((string)t('common.id')) ?></th>
                            <th class="u-style-6bbafabf21"><?= e((string)t('module.production_plans.plan_date')) ?></th>
                            <th class="u-style-8db5008c7a"><?= e((string)t('common.sequence')) ?></th>
                            <th class="u-style-f54eceeaa1"><?= e((string)t('common.part')) ?></th>
                            <th class="u-style-8c8f533b00"><?= e((string)t('common.qty')) ?></th>
                            <th class="u-style-477d664a08"><?= e((string)t('common.status')) ?></th>
                            <th class="u-style-fd14ca83c7"><?= e((string)t('module.production_plans.added_by')) ?></th>
                            <th class="u-style-ffe23b7ae4"><?= e((string)t('module.production_plans.reference_doctype')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($group['rows'] ?? []) as $row): ?>
                            <tr>
                                <td><?= (int)($row['id'] ?? 0) ?></td>
                                <td><?= e((string)($row['plan_date'] ?? '')) ?></td>
                                <td><?= (int)($row['sequence_no'] ?? 0) ?></td>
                                <td>
                                    <?= e((string)($row['parts_name'] ?? '')) ?>
                                    <div class="part-number"><?= e((string)($row['parts_number'] ?? '')) ?></div>
                                </td>
                                <td class="right"><?= e((string)($row['planned_qty'] ?? '0')) ?></td>
                                <td><?= e((string)($row['status'] ?? '')) ?></td>
                                <td><?= e((string)($row['added_by'] ?? '-')) ?></td>
                                <td>
                                    <?= e((string)($row['reference_doctype'] ?? '')) ?>
                                    <?= e((string)($row['reference_name'] ?? '')) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
