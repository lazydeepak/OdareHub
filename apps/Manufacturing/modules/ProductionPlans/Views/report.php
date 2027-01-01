<?php
$tt = static function (string $key): string {
  return t($key);
};
$fragment = !empty($fragment);
$report = $report ?? null;
$selectionState = (string)($selection_state ?? 'required');
$organizationId = (int)($organization_id ?? 0);
$organizationOptions = is_array($eligible_organization_options ?? null) ? $eligible_organization_options : [];
$evidenceUnavailable = !empty($evidence_unavailable);
$groups = is_array($groups ?? null) ? $groups : null;
$ready = $selectionState === 'ready' && $groups !== null && !$evidenceUnavailable;
$organizationLabel = (string)($organizationOptions[$organizationId] ?? ('#' . $organizationId));
$windowText = strtr((string)$tt('module.production_plans.print_window'), [
  '{start}' => (string)($start_date ?? ''),
  '{end}' => (string)($end_date ?? ''),
]);
$totalText = strtr((string)$tt('module.production_plans.print_total'), [
  '{count}' => (string)(int)($total_rows ?? 0),
]);
?>
<?php if (!$fragment): ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php else: ?>
<!doctype html>
<html lang="<?= e(function_exists('current_lang') ? (string)current_lang() : 'en') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tt('production_plans.production_plan_report_title')) ?></title>
<?php
require_once APP_ROOT . '/apps/Shell/Services/StyleRegistryService.php';
$fragmentStyles = array_merge(
    \Apps\Shell\Services\StyleRegistryService::globals(),
    \Apps\Shell\Services\StyleRegistryService::forSurface('admin', [])
);
foreach ($fragmentStyles as $fragmentStyle) {
    $fragmentStyleUrl = (string)($fragmentStyle['url'] ?? '');
    if ($fragmentStyleUrl !== '') {
        echo '  <link rel="stylesheet" href="' . e($fragmentStyleUrl) . '?v=' . e((string)($fragmentStyle['version'] ?? '1')) . '">' . "\n";
    }
}
?>
  <link rel="stylesheet" href="/assets/branding/ipm-logo.css">
</head>
<body>
<?php endif; ?>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e($tt('production_plans.production_plan_report_title')) ?></h2>
      <div class="muted"><?= e($tt('production_plans.report_description')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/production-plans">&larr; <?= e($tt('nav.production_plans')) ?></a>
    </div>
  </div>
</div>

<?php if (is_array($report)): ?>
<div class="card">
  <form method="get" action="<?= e($fragment ? '/apps/manufacturing/production-plans/report/fragment' : '/apps/manufacturing/production-plans/report') ?>">
    <div class="row">
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('production_plans.schedule_organization_label')) ?></span>
        <?php if ($organizationOptions !== []): ?>
          <select class="input" name="organization_id">
            <?php foreach ($organizationOptions as $optionId => $optionName): ?>
              <option value="<?= (int)$optionId ?>"<?= (int)$optionId === $organizationId ? ' selected' : '' ?>><?= e((string)$optionName) ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input class="input" name="organization_id" value="<?= $organizationId > 0 ? (int)$organizationId : '' ?>" min="1" type="number">
        <?php endif; ?>
      </label>
      <div class="control-actions">
        <button class="btn" type="submit"><?= e($tt('production_plans.schedule_organization_apply')) ?></button>
      </div>
    </div>
  </form>
</div>
<?php endif; ?>

<?php if (!is_array($report)): ?>
<div class="card notice-err"><?= e($tt('production_plans.report_unavailable_message')) ?></div>
<?php elseif ($selectionState === 'invalid'): ?>
<div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($selectionState === 'denied'): ?>
<div class="card notice-err"><?= e($tt('manufacturing.production_plan_access_denied')) ?></div>
<?php elseif ($selectionState === 'required'): ?>
<div class="card"><p class="muted"><?= e($tt('production_plans.schedule_organization_required')) ?></p></div>
<?php elseif ($evidenceUnavailable || $groups === null): ?>
<div class="card notice-err"><?= e($tt('production_plans.schedule_evidence_unavailable')) ?></div>
<?php elseif ($ready): ?>
<div class="card">
  <div class="row u-style-f679ea63c2">
    <div class="ui-block">
      <div class="ui-block"><strong><?= e($tt('production_plans.report_key_label')) ?></strong> <?= e((string)($report['report_key'] ?? '-')) ?></div>
      <div class="muted"><?= e($tt('production_plans.schedule_scope_label')) ?>: <?= e($organizationLabel) ?></div>
      <div class="muted"><?= e($windowText) ?> &middot; <?= e($totalText) ?> &middot; <?= e($tt('production_plans.schedule_all_statuses_note')) ?></div>
      <div class="muted"><?= e($tt('production_plans.schedule_legacy_excluded')) ?></div>
    </div>
    <div class="ui-block">
      <a class="btn" href="/apps/manufacturing/production-plans/print-next-two-weeks?organization_id=<?= (int)$organizationId ?>"><?= e($tt('module.production_plans.print_print')) ?></a>
      <a class="btn" href="/apps/manufacturing/production-plans/print-next-two-weeks-pdf?organization_id=<?= (int)$organizationId ?>"><?= e($tt('production_plans.schedule_pdf_link')) ?></a>
      <a class="btn" href="/apps/manufacturing/production-plans/export?organization_id=<?= (int)$organizationId ?>"><?= e($tt('production_plans.schedule_export_download')) ?></a>
    </div>
  </div>
</div>

<?php if (empty($groups)): ?>
<div class="card"><p class="muted u-style-1169661891"><?= e($tt('module.production_plans.print_none')) ?></p></div>
<?php else: ?>
  <?php foreach ($groups as $group): ?>
<div class="card">
  <h3 class="u-style-d462248a40"><?= e(((string)($group['machine_label'] ?? '')) !== '' ? (string)$group['machine_label'] : sprintf((string)$tt('production_plans.schedule_machine_fallback'), (int)($group['machine_id'] ?? 0))) ?></h3>
  <div class="table-wrap"><table class="table">
    <thead><tr><th><?= e($tt('production_plans.schedule_organization_label')) ?> #</th><th><?= e($tt('module.production_plans.plan_date')) ?></th><th><?= e($tt('common.sequence')) ?></th><th><?= e($tt('common.part')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('common.qty')) ?></th><th><?= e($tt('common.status')) ?></th><th><?= e($tt('module.production_plans.added_by')) ?></th><th><?= e($tt('module.production_plans.reference_doctype')) ?></th></tr></thead>
    <tbody>
      <?php foreach (($group['rows'] ?? []) as $r): ?>
        <tr>
          <td><a href="/apps/manufacturing/production-plans/edit?id=<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?></a></td>
          <td><?= e((string)$r['plan_date']) ?></td>
          <td><?= (int)$r['sequence_no'] ?></td>
          <td><?= e((string)($r['parts_name'] ?? '')) ?> <span class="muted"><?= e((string)($r['parts_number'] ?? '')) ?></span></td>
          <td class="u-style-54c2afb7ba"><?= e((string)($r['planned_qty'] ?? '')) ?></td>
          <td><?= e((string)($r['status'] ?? '')) ?></td>
          <td><?= e((string)($r['added_by'] ?? '-')) ?></td>
          <td><?= e((string)($r['reference_doctype'] ?? '')) ?> <?= e((string)($r['reference_name'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
  <?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>

<?php if (!$fragment): ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
<?php else: ?>
</body>
</html>
<?php endif; ?>
