<?php
$tt = static function (string $key): string {
  return t($key);
};
$fragment = !empty($fragment);
$report = $report ?? null;
$monitoring = is_array($monitoring ?? null) ? $monitoring : null;
$targets = is_array($targets ?? null) ? $targets : [];
$organizationState = (string)($monitoring_organization_state ?? 'ok');
$eligibleIds = array_map('intval', (array)($monitoring_eligible_organization_ids ?? []));
$requestedOrganizationId = (int)($monitoring_requested_organization_id ?? ($monitoring_organization_id ?? 0));
?>
<?php if (!$fragment): ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php else: ?>
<!doctype html>
<html lang="<?= e(function_exists('current_lang') ? (string)current_lang() : 'en') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tt('production_entries.production_entries_report_title')) ?></title>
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
      <h2 class="u-style-1169661891"><?= e($tt('production_entries.production_entries_report_title')) ?></h2>
      <div class="muted"><?= e($tt('production_entries.monitoring_posted_only')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/production-entries/shift-report<?= (int)($monitoring_organization_id ?? 0) > 0 ? ('?organization_id=' . (int)$monitoring_organization_id) : '' ?>"><?= e($tt('production_entries.shift_report_title')) ?></a>
      <a class="btn" href="/apps/manufacturing/production-entries"><?= e($tt('production_entries.open_link')) ?></a>
    </div>
  </div>
</div>

<?php if (is_array($report)): ?>
<div class="card">
  <form method="get" action="<?= e($fragment ? '/apps/manufacturing/production-entries/report/fragment' : '/apps/manufacturing/production-entries/report') ?>">
    <div class="form-grid">
      <div>
        <label class="control-label" for="report-organization"><?= e($tt('production_entries.monitoring_scope')) ?></label>
        <select class="input" id="report-organization" name="organization_id">
          <option value=""><?= e($tt('production_entries.shift_organization_placeholder')) ?></option>
          <?php foreach ($eligibleIds as $eligibleId): ?>
          <option value="<?= (int)$eligibleId ?>"<?= (int)$eligibleId === $requestedOrganizationId ? ' selected' : '' ?>>#<?= (int)$eligibleId ?></option>
          <?php endforeach; ?>
          <?php if ($requestedOrganizationId > 0 && !in_array($requestedOrganizationId, $eligibleIds, true)): ?>
          <option value="<?= (int)$requestedOrganizationId ?>" selected>#<?= (int)$requestedOrganizationId ?></option>
          <?php endif; ?>
        </select>
      </div>
      <div>
        <label class="control-label" for="report-from"><?= e($tt('production_entries.report_from_label')) ?></label>
        <input class="input" type="date" id="report-from" name="from" value="<?= e((string)($monitoring_from ?? '')) ?>">
      </div>
      <div>
        <label class="control-label" for="report-to"><?= e($tt('production_entries.report_to_label')) ?></label>
        <input class="input" type="date" id="report-to" name="to" value="<?= e((string)($monitoring_to ?? '')) ?>">
      </div>
    </div>
    <button class="btn" type="submit"><?= e($tt('production_entries.shift_apply_filters')) ?></button>
  </form>
</div>
<?php endif; ?>

<?php if (!is_array($report)): ?>
<div class="card notice-err"><?= e($tt('production_entries.report_unavailable_message')) ?></div>
<?php elseif (!empty($monitoring_organization_invalid)): ?>
<div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($organizationState === 'malformed' || $organizationState === 'unavailable'): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_membership_unavailable')) ?></div>
<?php elseif ($monitoring === null): ?>
<div class="card notice-err"><?= e($tt('production_entries.monitoring_organization_required')) ?></div>
<?php else: ?>
<div class="card">
  <div class="muted"><?= e($tt('production_entries.monitoring_scope')) ?> #<?= (int)($monitoring_organization_id ?? 0) ?></div>
  <div class="stat-row">
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('production_entries.monitoring_plans')) ?></div><div class="stat-box-value"><?= (int)$monitoring['plan_count'] ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('production_entries.monitoring_planned')) ?></div><div class="stat-box-value"><?= number_format((float)$monitoring['planned_qty'], 2) ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('production_entries.monitoring_posted_good')) ?></div><div class="stat-box-value"><?= $monitoring['posted_good_qty'] === null ? e($tt('production_entries.monitoring_incomplete_value')) : number_format((float)$monitoring['posted_good_qty'], 2) ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('production_entries.monitoring_incomplete')) ?></div><div class="stat-box-value"><?= (int)$monitoring['incomplete_entry_count'] ?></div></div>
  </div>
  <div class="muted"><?= e($tt('production_entries.monitoring_legacy_excluded')) ?></div>
  <p><a class="btn" href="/apps/manufacturing/production-entries/export?organization_id=<?= (int)($monitoring_organization_id ?? 0) ?>&from=<?= e((string)($monitoring_from ?? '')) ?>&to=<?= e((string)($monitoring_to ?? '')) ?>"><?= e($tt('common.export')) ?></a></p>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('production_entries.targets_title')) ?></h3>
  <?php if ($targets === []): ?>
    <p class="muted"><?= e($tt('production_entries.targets_empty')) ?></p>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= e($tt('production_entries.plan_id_label')) ?></th><th><?= e($tt('common.date')) ?></th><th><?= e($tt('production_entries.planned_qty_label')) ?></th><th><?= e($tt('production_entries.monitoring_posted_good')) ?></th><th><?= e($tt('production_entries.rejected_action')) ?></th><th><?= e($tt('production_entries.monitoring_incomplete')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($targets as $row): ?>
        <tr>
          <td>#<?= (int)$row['production_plan_id'] ?></td>
          <td><?= e((string)$row['plan_date']) ?></td>
          <td><?= number_format((float)$row['planned_qty'], 2) ?></td>
          <td><?= $row['posted_good_qty'] === null ? e($tt('production_entries.monitoring_incomplete_value')) : number_format((float)$row['posted_good_qty'], 2) ?></td>
          <td><?= $row['posted_rejected_qty'] === null ? e($tt('production_entries.monitoring_incomplete_value')) : number_format((float)$row['posted_rejected_qty'], 2) ?></td>
          <td><?= (int)$row['incomplete_entry_count'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!$fragment): ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
<?php else: ?>
</body>
</html>
<?php endif; ?>
