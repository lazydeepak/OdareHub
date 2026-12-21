<?php
declare(strict_types=1);

$model = isset($reportLibraryModel) && is_array($reportLibraryModel) ? $reportLibraryModel : [];
$reports = is_array($model['reports'] ?? null) ? $model['reports'] : [];
$organizationId = (int)($model['organization_id'] ?? 0);
$csrf = (string)($model['csrf'] ?? '');
?>
<style>
    .rl-card { border: 1px solid #d9dee4; border-radius: 8px; padding: 16px; background: #fff; margin-bottom: 16px; }
    .rl-table { width: 100%; border-collapse: collapse; }
    .rl-table th, .rl-table td { border-bottom: 1px solid #e3e7eb; padding: 8px; text-align: left; font-size: 13px; vertical-align: top; }
    .rl-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .rl-btn { display: inline-block; padding: 5px 10px; border: 1px solid #cfd3d8; border-radius: 6px; background: #f5f6f8; color: #111; text-decoration: none; cursor: pointer; font-size: 13px; }
    .rl-note { color: #555; font-size: 13px; }
    .rl-form { display: flex; gap: 8px; align-items: end; margin-bottom: 12px; }
    .rl-form input { padding: 6px 8px; border: 1px solid #cfd3d8; border-radius: 6px; }
</style>

<div class="rl-card">
    <h3><?= e(t('studio.report_library.title')) ?></h3>
    <p class="rl-note"><?= e(t('studio.report_library.note')) ?></p>
    <form method="get" action="/apps/studio/reports" class="rl-form">
        <label><?= e(t('studio.report_run.organization')) ?>
            <input type="number" min="1" name="organization_id" value="<?= $organizationId > 0 ? $organizationId : '' ?>">
        </label>
        <button class="rl-btn" type="submit"><?= e(t('studio.report_run.preview')) ?></button>
    </form>
</div>

<div class="rl-card">
    <?php if ($reports === []): ?>
        <p class="rl-note"><?= e(t('studio.report_library.empty')) ?></p>
    <?php else: ?>
        <table class="rl-table">
            <thead>
                <tr>
                    <th><?= e(t('studio.report_library.report')) ?></th>
                    <th><?= e(t('studio.report_library.source')) ?></th>
                    <th><?= e(t('studio.report_library.permission')) ?></th>
                    <th><?= e(t('studio.report_library.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $report): ?>
                    <?php
                    $key = (string)($report['report_key'] ?? '');
                    $query = http_build_query(array_filter([
                        'report_key' => $key,
                        'organization_id' => $organizationId > 0 ? $organizationId : null,
                    ]));
                    ?>
                    <tr>
                        <td><?= e((string)($report['report_name'] ?? $key)) ?></td>
                        <td><?= e((string)($report['source_title'] ?? $report['source_key'] ?? '')) ?></td>
                        <td><?= e((string)($report['permission'] ?? '')) ?></td>
                        <td>
                            <div class="rl-actions">
                                <a class="rl-btn" href="/apps/studio/reports/run?<?= e($query) ?>"><?= e(t('studio.report_library.open')) ?></a>
                                <a class="rl-btn" href="/apps/studio/reports/run?<?= e($query) ?>&print=1"><?= e(t('studio.report_run.print')) ?></a>
                                <form method="post" action="/apps/studio/reports/export">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="report_key" value="<?= e($key) ?>">
                                    <input type="hidden" name="organization_id" value="<?= $organizationId > 0 ? $organizationId : '' ?>">
                                    <button class="rl-btn" type="submit"><?= e(t('studio.report_run.export')) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
