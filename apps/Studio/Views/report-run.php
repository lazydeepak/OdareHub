<?php
declare(strict_types=1);

$model = isset($reportRunModel) && is_array($reportRunModel) ? $reportRunModel : [];
$definitions = is_array($model['definitions'] ?? null) ? $model['definitions'] : [];
$definition = is_array($model['definition'] ?? null) ? $model['definition'] : null;
$result = is_array($model['result'] ?? null) ? $model['result'] : null;
$reportKey = (string)($model['report_key'] ?? '');
$organizationId = (int)($model['organization_id'] ?? 0);
$filters = is_array($model['filters'] ?? null) ? $model['filters'] : [];
$sort = (string)($model['sort'] ?? '');

$query = http_build_query(array_filter([
    'report_key' => $reportKey,
    'organization_id' => $organizationId > 0 ? $organizationId : null,
    'machine_id' => (string)($filters['machine_id'] ?? '') !== '' ? (string)$filters['machine_id'] : null,
    'product_id' => (string)($filters['product_id'] ?? '') !== '' ? (string)$filters['product_id'] : null,
    'status' => (string)($filters['status'] ?? '') !== '' ? (string)$filters['status'] : null,
    'approval_status' => (string)($filters['approval_status'] ?? '') !== '' ? (string)$filters['approval_status'] : null,
    'sort' => $sort !== '' ? $sort : null,
], static fn ($value): bool => $value !== null));

$fields = $result !== null && is_array($result['fields'] ?? null) ? $result['fields'] : [];
$rows = $result !== null && is_array($result['rows'] ?? null) ? $result['rows'] : [];
$meta = $result !== null && is_array($result['meta'] ?? null) ? $result['meta'] : [];
$ok = $result !== null && ($result['ok'] ?? false) === true;
$orientation = (string)($result['presentation']['orientation'] ?? 'portrait');
$orientation = in_array($orientation, ['portrait', 'landscape'], true) ? $orientation : 'portrait';
?>
<style>
    @page { size: A4 <?= $orientation ?>; margin: 10mm; }
    .rr-layout { display: grid; gap: 16px; }
    .rr-card { border: 1px solid #d9dee4; border-radius: 8px; padding: 16px; background: #fff; }
    .rr-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; align-items: end; }
    .rr-form label { display: grid; gap: 4px; font-size: 13px; }
    .rr-form input, .rr-form select { padding: 6px 8px; border: 1px solid #cfd3d8; border-radius: 6px; }
    .rr-table { width: 100%; border-collapse: collapse; }
    .rr-table th, .rr-table td { border: 1px solid #d9dee4; padding: 6px 8px; text-align: left; font-size: 13px; }
    .rr-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .rr-btn { display: inline-block; padding: 6px 12px; border: 1px solid #cfd3d8; border-radius: 6px; background: #f5f6f8; color: #111; text-decoration: none; cursor: pointer; }
    .rr-defs { display: flex; flex-wrap: wrap; gap: 8px; }
    .rr-note { color: #555; font-size: 13px; }
    .rr-error { border: 1px solid #e0b4b4; background: #fff5f5; padding: 12px; border-radius: 8px; }
    @media print {
        .no-print { display: none !important; }
        .rr-card { border: 0; padding: 0; }
        .rr-table th, .rr-table td { border: 1px solid #999; font-size: 10px; }
    }
</style>

<div class="rr-layout">
    <div class="rr-card no-print">
        <h3><?= e(t('studio.report_run.title')) ?></h3>
        <p><a class="rr-btn" href="/apps/studio/reports"><?= e(t('studio.report_library.title')) ?></a></p>
        <p class="rr-note"><?= e(t('studio.report_run.definition')) ?>:</p>
        <div class="rr-defs">
            <?php foreach ($definitions as $item): ?>
                <?php $key = (string)($item['report_key'] ?? ''); ?>
                <?php if ($key !== ''): ?>
                    <a class="rr-btn" href="?report_key=<?= e(rawurlencode($key)) ?>"><?= e((string)($item['report_name'] ?? $key)) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($definitions === []): ?>
                <span class="rr-note"><?= e(t('studio.report_run.no_definition')) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($definition !== null): ?>
        <div class="rr-card no-print">
            <form method="get" action="/apps/studio/reports/run" class="rr-form">
                <input type="hidden" name="report_key" value="<?= e($reportKey) ?>">
                <label><?= e(t('studio.report_run.organization')) ?>
                    <input type="number" min="1" name="organization_id" value="<?= $organizationId > 0 ? $organizationId : '' ?>" required>
                </label>
                <label><?= e(t('studio.report_run.filters')) ?> (machine)
                    <input type="number" min="1" name="machine_id" value="<?= e((string)($filters['machine_id'] ?? '')) ?>">
                </label>
                <label><?= e(t('studio.report_run.filters')) ?> (product)
                    <input type="number" min="1" name="product_id" value="<?= e((string)($filters['product_id'] ?? '')) ?>">
                </label>
                <label><?= e(t('studio.report_run.filters')) ?> (status)
                    <input type="text" name="status" value="<?= e((string)($filters['status'] ?? '')) ?>">
                </label>
                <label><?= e(t('studio.report_run.sort')) ?>
                    <input type="text" name="sort" value="<?= e($sort) ?>">
                </label>
                <button class="rr-btn" type="submit"><?= e(t('studio.report_run.preview')) ?></button>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($definition === null): ?>
        <div class="rr-card rr-note"><?= e(t('studio.report_run.no_definition')) ?></div>
    <?php elseif (!$ok): ?>
        <div class="rr-card rr-error">
            <strong><?= e(t('studio.report_run.preview')) ?></strong>
            <ul>
                <?php foreach ((array)($result['errors'] ?? []) as $error): ?>
                    <li><?= e((string)$error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php else: ?>
        <div class="rr-card">
            <div class="rr-actions no-print" style="margin-bottom:10px;">
                <button class="rr-btn" type="button" onclick="window.print()"><?= e(t('studio.report_run.print')) ?></button>
                <form method="post" action="/apps/studio/reports/export" style="display:inline;">
                    <input type="hidden" name="csrf" value="<?= e((string)($model['csrf'] ?? '')) ?>">
                    <input type="hidden" name="report_key" value="<?= e($reportKey) ?>">
                    <input type="hidden" name="organization_id" value="<?= $organizationId > 0 ? $organizationId : '' ?>">
                    <?php foreach ($filters as $filterKey => $filterValue): ?>
                        <input type="hidden" name="<?= e((string)$filterKey) ?>" value="<?= e((string)$filterValue) ?>">
                    <?php endforeach; ?>
                    <input type="hidden" name="sort" value="<?= e($sort) ?>">
                    <button class="rr-btn" type="submit"><?= e(t('studio.report_run.export')) ?></button>
                </form>
            </div>
            <p class="rr-note">
                <?= e($reportKey) ?> · <?= e(t('studio.report_run.organization')) ?> #<?= (int)($meta['organization_id'] ?? 0) ?>
                · <?= (int)($meta['total_rows'] ?? 0) ?> rows
            </p>
            <?php if (!empty($meta['truncated'])): ?>
                <p class="rr-note"><?= e(strtr(t('studio.report_run.truncated'), ['{limit}' => (string)count($rows)])) ?></p>
            <?php endif; ?>
            <?php if ($rows === []): ?>
                <p class="rr-note"><?= e(t('studio.report_run.no_rows')) ?></p>
            <?php else: ?>
                <table class="rr-table">
                    <thead>
                        <tr>
                            <?php foreach ($fields as $label): ?>
                                <th><?= e((string)$label) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach (array_keys($fields) as $fieldKey): ?>
                                    <td><?= e((string)(((array)$row)[$fieldKey] ?? '')) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php if ($ok && (string)($_GET['print'] ?? '') === '1'): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
