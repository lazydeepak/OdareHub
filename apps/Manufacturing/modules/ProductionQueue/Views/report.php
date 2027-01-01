<?php
$tt = static function (string $key): string {
  return t($key);
};
$fragment = !empty($fragment);
$report = $report ?? null;
$selectionState = (string)($selection_state ?? 'required');
$organizationId = (int)($organization_id ?? 0);
$eligibleOrganizationIds = array_values(array_map('intval', (array)($eligible_organization_ids ?? [])));
$summary = is_array($summary ?? null) ? $summary : null;
$byStatus = is_array($by_status ?? null) ? $by_status : [];
$byMachine = is_array($by_machine ?? null) ? $by_machine : [];
$focus = is_array($focus ?? null) ? $focus : [];
$eligibleCount = (int)($eligible_count ?? 0);
$evidenceUnavailable = !empty($evidence_unavailable);
$ready = $selectionState === 'ready' && $summary !== null && !$evidenceUnavailable;
?>
<?php if (!$fragment): ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php else: ?>
<!doctype html>
<html lang="<?= e(function_exists('current_lang') ? (string)current_lang() : 'en') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tt('production_queue.report_title')) ?></title>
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
      <h2 class="u-style-1169661891"><?= e($tt('production_queue.report_title')) ?></h2>
      <div class="muted"><?= e($tt('production_queue.report_description')) ?> <?= e($tt('production_queue.report_window_note')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/production-queue">&larr; <?= e($tt('nav.production_queue')) ?></a>
    </div>
  </div>
</div>

<?php if (is_array($report)): ?>
<div class="card">
  <form method="get" action="<?= e($fragment ? '/apps/manufacturing/production-queue/report/fragment' : '/apps/manufacturing/production-queue/report') ?>">
    <div class="row">
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('production_queue.report_organization_label')) ?></span>
        <?php if ($eligibleOrganizationIds !== []): ?>
          <select class="input" name="organization_id">
            <?php foreach ($eligibleOrganizationIds as $eligibleId): ?>
              <option value="<?= (int)$eligibleId ?>"<?= $eligibleId === $organizationId ? ' selected' : '' ?>>#<?= (int)$eligibleId ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input class="input" name="organization_id" value="<?= $organizationId > 0 ? (int)$organizationId : '' ?>" min="1" type="number">
        <?php endif; ?>
      </label>
      <div class="control-actions">
        <button class="btn" type="submit"><?= e($tt('production_queue.report_organization_apply')) ?></button>
      </div>
    </div>
  </form>
</div>
<?php endif; ?>

<?php if (!is_array($report)): ?>
<div class="card notice-err"><?= e($tt('production_queue.report_unavailable_message')) ?></div>
<?php elseif ($selectionState === 'invalid'): ?>
<div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($selectionState === 'denied'): ?>
<div class="card notice-err"><?= e($tt('production_queue.report_organization_denied')) ?></div>
<?php elseif ($selectionState === 'required'): ?>
<div class="card"><p class="muted"><?= e($tt('production_queue.report_organization_required')) ?></p></div>
<?php elseif ($evidenceUnavailable || $summary === null): ?>
<div class="card notice-err"><?= e($tt('production_queue.report_evidence_unavailable')) ?></div>
<?php elseif ($ready): ?>
<div class="card">
  <div class="row u-style-f679ea63c2">
    <div class="ui-block">
      <div class="ui-block"><strong><?= e($tt('production_queue.report_key_label')) ?>:</strong> <?= e((string)($report['report_key'] ?? '-')) ?></div>
      <div class="muted"><strong><?= e($tt('production_queue.report_owner_label')) ?>:</strong> <?= e((string)($report['owner'] ?? 'module')) ?> &middot; <strong><?= e($tt('production_queue.report_scope_key_label')) ?>:</strong> <?= e((string)($report['scope'] ?? '-')) ?></div>
      <div class="muted"><?= e($tt('production_queue.report_scope_label')) ?> #<?= (int)$organizationId ?></div>
      <div class="muted"><?= e($tt('production_queue.report_legacy_excluded')) ?></div>
    </div>
    <div class="ui-block"><a class="btn" href="/apps/manufacturing/production-queue/export?organization_id=<?= (int)$organizationId ?>"><?= e($tt('production_queue.report_export_download')) ?></a></div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('production_queue.report_snapshot_title')) ?></h3>
  <div class="row u-style-034ef58065">
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_queued_plans')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['queued'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_today')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['today'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_tomorrow')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['tomorrow'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_due_7day')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['week'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_planned_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= number_format((float)$summary['planned_qty']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_shortage_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= number_format((float)$summary['shortage_qty']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_low_coverage')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['low_cov'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_full_coverage')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['full_cov'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_draft')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['draft'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('production_queue.report_approved')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['approved'] ?></strong></div></div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('production_queue.report_distribution_title')) ?></h3>
  <div class="row u-style-3fe271b1ae">
    <div class="u-style-a58e8b24d9">
      <h4 class="u-style-ad7f18b19e"><?= e($tt('production_queue.report_by_status_title')) ?></h4>
      <?php if (!$byStatus): ?><p class="muted"><?= e($tt('production_queue.report_none')) ?></p>
      <?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th><?= e($tt('common.status_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('production_queue.report_count_label')) ?></th></tr></thead><tbody>
          <?php foreach ($byStatus as $r): ?>
            <tr><td><?= e((string)$r['status']) ?></td><td class="u-style-54c2afb7ba"><?= (int)$r['n'] ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
    <div class="u-style-a58e8b24d9">
      <h4 class="u-style-ad7f18b19e"><?= e($tt('production_queue.report_by_machine_title')) ?></h4>
      <div class="muted"><?= e($tt('production_queue.report_machine_note')) ?></div>
      <?php if (!$byMachine): ?><p class="muted"><?= e($tt('production_queue.report_none')) ?></p>
      <?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th><?= e($tt('production_queue.report_machine_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('production_queue.report_plans_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('production_queue.report_qty_label')) ?></th></tr></thead><tbody>
          <?php foreach ($byMachine as $r): ?>
            <tr>
              <td><?= e((string)$r['machine_no']) ?> <span class="muted"><?= e((string)($r['machine_name'] ?? '')) ?></span></td>
              <td class="u-style-54c2afb7ba"><?= (int)$r['n'] ?></td>
              <td class="u-style-54c2afb7ba"><?= number_format((float)$r['qty']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('production_queue.report_focus_title')) ?></h3>
  <div class="muted"><?= e($tt('production_queue.report_eligible_plans')) ?>: <?= (int)$eligibleCount ?></div>
  <div class="muted"><?= e($tt('production_queue.report_preview_note')) ?> <?= e($tt('production_queue.report_export_coverage')) ?></div>
  <?php if (!$focus): ?><p class="muted u-style-1169661891"><?= e($tt('production_queue.report_no_plans')) ?></p>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= e($tt('production_queue.report_col_plan')) ?></th><th><?= e($tt('production_queue.report_col_date')) ?></th><th><?= e($tt('production_queue.report_col_sequence')) ?></th><th><?= e($tt('production_queue.report_col_machine')) ?></th><th><?= e($tt('production_queue.report_col_part')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('production_queue.report_col_qty')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('production_queue.report_col_shortage')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('production_queue.report_col_coverage')) ?></th><th><?= e($tt('production_queue.report_col_status')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($focus as $r): ?>
          <tr>
            <td><a href="/apps/manufacturing/production-plans/edit?id=<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?></a></td>
            <td><?= e((string)$r['plan_date']) ?></td>
            <td><?= (int)$r['sequence_no'] ?></td>
            <td><?= e((string)($r['machine_no'] ?? '')) ?> <span class="muted"><?= e((string)($r['machine_name'] ?? '')) ?></span></td>
            <td><?= e((string)($r['parts_number'] ?? '')) ?> &middot; <span class="muted"><?= e((string)($r['parts_name'] ?? '')) ?></span></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['planned_qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['shortage_qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['coverage_pct'], 1) ?>%</td>
            <td><?= e((string)$r['status']) ?></td>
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
