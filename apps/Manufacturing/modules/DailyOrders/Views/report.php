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
$upcoming = is_array($upcoming ?? null) ? $upcoming : [];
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
<title><?= e($tt('daily_orders.daily_orders_report_title')) ?></title>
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

<!-- print styles: @media print exception follows the approved module print pattern -->
<style>
  @media print {
    .no-print {
      display: none !important;
    }

    .card {
      border: 0 !important;
      box-shadow: none !important;
      padding: 0 !important;
      margin: 0 0 6mm 0 !important;
    }

    .table th,
    .table td {
      border: 1px solid #999 !important;
      padding: 3px 5px !important;
      font-size: 10px !important;
    }

    .table tr {
      page-break-inside: avoid;
    }
  }
</style>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e($tt('daily_orders.daily_orders_report_title')) ?></h2>
      <div class="muted"><?= e($tt('daily_orders.report_description')) ?></div>
    </div>
    <div class="module-header-actions no-print">
      <a class="btn" href="/apps/manufacturing/daily-orders">&larr; <?= e($tt('nav.daily_orders')) ?></a>
    </div>
  </div>
</div>

<?php if (is_array($report)): ?>
<div class="card no-print">
  <form method="get" action="<?= e($fragment ? '/apps/manufacturing/daily-orders/report/fragment' : '/apps/manufacturing/daily-orders/report') ?>">
    <div class="row">
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('daily_orders.report_organization_label')) ?></span>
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
        <button class="btn" type="submit"><?= e($tt('daily_orders.report_organization_apply')) ?></button>
      </div>
    </div>
  </form>
</div>
<?php endif; ?>

<?php if (!is_array($report)): ?>
<div class="card notice-err"><?= e($tt('daily_orders.report_unavailable_message')) ?></div>
<?php elseif ($selectionState === 'invalid'): ?>
<div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($selectionState === 'denied'): ?>
<div class="card notice-err"><?= e($tt('daily_orders.report_organization_denied')) ?></div>
<?php elseif ($selectionState === 'required'): ?>
<div class="card"><p class="muted"><?= e($tt('daily_orders.report_organization_required')) ?></p></div>
<?php elseif ($evidenceUnavailable || $summary === null): ?>
<div class="card notice-err"><?= e($tt('daily_orders.report_evidence_unavailable')) ?></div>
<?php elseif ($ready): ?>
<div class="card">
  <div class="row u-style-f679ea63c2">
    <div class="ui-block">
      <div class="ui-block"><strong><?= e($tt('daily_orders.report_key_label')) ?></strong> <?= e((string)($report['report_key'] ?? '-')) ?></div>
      <div class="muted"><strong><?= e($tt('daily_orders.report_owner_label')) ?>:</strong> <?= e((string)($report['owner'] ?? 'module')) ?> &middot; <strong><?= e($tt('daily_orders.report_scope_key_label')) ?>:</strong> <?= e((string)($report['scope'] ?? '-')) ?></div>
      <div class="muted"><?= e($tt('daily_orders.report_scope_label')) ?> #<?= (int)$organizationId ?></div>
      <div class="muted"><?= e($tt('daily_orders.report_legacy_excluded')) ?></div>
    </div>
    <div class="ui-block no-print">
      <a class="btn" href="/apps/manufacturing/daily-orders/export?organization_id=<?= (int)$organizationId ?>"><?= e($tt('daily_orders.report_export_download')) ?></a>
      <button class="btn" type="button" onclick="window.print()"><?= e($tt('common.print_page')) ?></button>
    </div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('daily_orders.open_title')) ?></h3>
  <div class="row u-style-034ef58065">
    <div class="ui-block"><div class="muted"><?= e($tt('daily_orders.report_open_orders')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['total_open'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('daily_orders.report_total_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= number_format((float)$summary['total_qty']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('daily_orders.report_shortage_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= number_format((float)$summary['total_shortage']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('daily_orders.report_due_today')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['due_today'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('daily_orders.report_due_7day')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['due_7day'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('daily_orders.report_low_coverage')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['low_coverage'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('daily_orders.report_full_coverage')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['full_coverage'] ?></strong></div></div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('daily_orders.status_distribution_title')) ?></h3>
  <?php if (!$byStatus): ?>
    <p class="muted u-style-1169661891"><?= e($tt('daily_orders.report_no_orders')) ?></p>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= e($tt('common.status_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('daily_orders.report_count_label')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($byStatus as $r): ?>
          <tr><td><?= e((string)$r['status']) ?></td><td class="u-style-54c2afb7ba"><?= (int)$r['n'] ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('daily_orders.upcoming_7_day_title')) ?></h3>
  <div class="muted"><?= e($tt('daily_orders.report_eligible_orders')) ?>: <?= (int)$eligibleCount ?></div>
  <div class="muted"><?= e($tt('daily_orders.report_preview_note')) ?> <?= e($tt('daily_orders.report_export_coverage')) ?></div>
  <?php if (!$upcoming): ?>
    <p class="muted u-style-1169661891"><?= e($tt('daily_orders.report_no_upcoming')) ?></p>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= e($tt('daily_orders.report_order_label')) ?> #</th><th><?= e($tt('daily_orders.report_customer_label')) ?></th><th><?= e($tt('daily_orders.report_part_label')) ?></th><th><?= e($tt('daily_orders.report_required_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('daily_orders.report_qty_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('daily_orders.report_shortage_label')) ?></th><th><?= e($tt('daily_orders.report_coverage_label')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($upcoming as $r): ?>
          <tr>
            <td><a href="/apps/manufacturing/daily-orders/<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?></a></td>
            <td><?= e((string)($r['customer_name'] ?? '')) ?></td>
            <td><?= e((string)($r['parts_number'] ?? '')) ?> &middot; <span class="muted"><?= e((string)($r['parts_name'] ?? '')) ?></span></td>
            <td><?= e((string)($r['required_date'] ?? $r['order_date'] ?? '')) ?></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['shortage_qty']) ?></td>
            <td><?= e((string)($r['coverage_status'] ?? '')) ?></td>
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
