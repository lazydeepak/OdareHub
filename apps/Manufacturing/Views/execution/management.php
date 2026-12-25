<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$state = isset($state) && is_string($state) ? $state : 'denied';
$summary = isset($summary) && is_array($summary) ? $summary : [];
$prod = (array)($summary['production'] ?? []);
$qcSummary = (array)($summary['qc'] ?? []);
$assemblySummary = (array)($summary['assembly'] ?? []);
$qcRows = isset($qcRows) && is_array($qcRows) ? $qcRows : [];
$assemblyRows = isset($assemblyRows) && is_array($assemblyRows) ? $assemblyRows : [];
$organizationNames = isset($organizationNames) && is_array($organizationNames) ? $organizationNames : [];
$componentAccess = isset($componentAccess) && is_array($componentAccess) ? $componentAccess : [];
$summaryAllowed = ($componentAccess['summary'] ?? false) === true;
$qcAllowed = ($componentAccess['qc'] ?? false) === true;
$assemblyAllowed = ($componentAccess['assembly'] ?? false) === true;
$comparisonAllowed = ($componentAccess['comparison'] ?? false) === true;
$comparison = isset($comparison) && is_array($comparison) ? $comparison : [];
$comparisonRows = $comparisonAllowed && (($comparison['state'] ?? '') === 'available') && is_array($comparison['rows'] ?? null) ? $comparison['rows'] : [];
?>

<div class="card">
  <div class="mfg-page-header">
    <div class="ui-block">
      <h2 class="mfg-page-title"><?= e((string)t('module.production_plans.management_title')) ?></h2>
      <div class="muted"><?= e((string)t('module.production_plans.management_subtitle')) ?></div>
      <?php if ($state === 'available' && $organizationNames !== []): ?>
      <div class="muted"><?= e((string)t('module.production_plans.management_scope_note')) ?>: <?= e(implode(', ', $organizationNames)) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($state === 'denied'): ?>
  <div class="muted"><?= e((string)t('module.production_plans.management_denied')) ?></div>
  <?php elseif ($state === 'unavailable'): ?>
  <div class="muted"><?= e((string)t('module.production_plans.management_unavailable')) ?></div>
  <?php else: ?>
  <?php if ($summaryAllowed): ?>
  <div class="stat-grid">
    <div class="stat-box">
      <div class="stat-box-label"><?= e((string)t('mfg.portal.state.dispatch_ready_qty')) ?></div>
      <div class="stat-box-value"><?= e((string)($summary['dispatch_ready_qty'] ?? 0)) ?></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-label"><?= e((string)t('mfg.portal.state.dispatch_blocked_qty')) ?></div>
      <div class="stat-box-value"><?= e((string)($summary['dispatch_blocked_qty'] ?? 0)) ?></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-label"><?= e((string)t('module.production_plans.management_qc_qty')) ?></div>
      <div class="stat-box-value"><?= e((string)($qcSummary['system_qty'] ?? 0)) ?></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-label"><?= e((string)t('module.production_plans.management_assembly_qty')) ?></div>
      <div class="stat-box-value"><?= e((string)($assemblySummary['system_qty'] ?? 0)) ?></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-label"><?= e((string)t('module.production_plans.management_production_qty')) ?></div>
      <div class="stat-box-value"><?= e((string)($prod['system_qty'] ?? 0)) ?></div>
    </div>
  </div>
  <?php else: ?>
  <div class="muted"><?= e((string)t('module.production_plans.management_denied')) ?></div>
  <?php endif; ?>

  <?php if ($comparisonAllowed): ?>
  <div class="card">
    <div class="section-head"><h2><?= e((string)t('module.production_plans.management_comparison_title')) ?></h2></div>
    <?php if (($comparison['complete'] ?? true) === false): ?>
    <div class="muted"><?= e((string)t('module.production_plans.management_comparison_incomplete')) ?></div>
    <?php endif; ?>
    <?php if (($comparison['state'] ?? '') !== 'available'): ?>
    <div class="muted"><?= e((string)t('module.production_plans.management_unavailable')) ?></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= e((string)t('common.part')) ?></th>
            <th><?= e((string)t('common.qty')) ?></th>
            <th><?= e((string)t('module.production_plans.management_comparison_overdue')) ?></th>
            <th><?= e((string)t('module.production_plans.management_comparison_in_window')) ?></th>
            <th><?= e((string)t('module.production_plans.management_comparison_stock')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($comparisonRows === []): ?>
          <tr><td colspan="5" class="muted"><?= e((string)t('module.production_plans.management_empty')) ?></td></tr>
          <?php else: ?>
          <?php foreach ($comparisonRows as $row): ?>
          <tr>
            <td><?= e((string)($row['product_name'] ?? '')) ?> <span class="muted">(<?= e((string)($row['product_number'] ?? '')) ?>)</span></td>
            <td><?= e((string)($row['open_order_demand']['value'] ?? '-')) ?></td>
            <td><?= e((string)($row['demand_buckets']['overdue']['value'] ?? '-')) ?></td>
            <td><?= e((string)($row['demand_buckets']['in_window']['value'] ?? '-')) ?></td>
            <td><?= e((string)($row['stock_observation']['state'] ?? '-')) ?>: <?= e((string)($row['stock_observation']['value'] ?? '-')) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
  <?php else: ?>
  <div class="muted"><?= e((string)t('module.production_plans.management_denied')) ?></div>
  <?php endif; ?>

  <?php if ($qcAllowed): ?>
  <div class="card">
    <div class="section-head"><h2><?= e((string)t('mfg.portal.action.qc_queue')) ?> <span class="muted">(<?= e((string)t('common.today')) ?>)</span></h2></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= e((string)t('common.part')) ?></th>
            <th><?= e((string)t('mfg.qc.col.open_workload')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($qcRows === []): ?>
          <tr><td colspan="2" class="muted"><?= e((string)t('module.production_plans.management_empty')) ?></td></tr>
          <?php else: ?>
          <?php foreach ($qcRows as $row): ?>
          <tr>
            <td><?= e((string)($row['parts_name'] ?? '')) ?> <span class="muted">(<?= e((string)($row['parts_number'] ?? '')) ?>)</span></td>
            <td><?= e((string)($row['open_qc_workload'] ?? 0)) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php else: ?>
  <div class="muted"><?= e((string)t('module.production_plans.management_denied')) ?></div>
  <?php endif; ?>

  <?php if ($assemblyAllowed): ?>
  <div class="card">
    <div class="section-head"><h2><?= e((string)t('mfg.portal.action.assembly_queue')) ?> <span class="muted">(<?= e((string)t('common.today')) ?>)</span></h2></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= e((string)t('common.part')) ?></th>
            <th><?= e((string)t('mfg.qc.col.open_workload')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($assemblyRows === []): ?>
          <tr><td colspan="2" class="muted"><?= e((string)t('module.production_plans.management_empty')) ?></td></tr>
          <?php else: ?>
          <?php foreach ($assemblyRows as $row): ?>
          <tr>
            <td><?= e((string)($row['parts_name'] ?? '')) ?> <span class="muted">(<?= e((string)($row['parts_number'] ?? '')) ?>)</span></td>
            <td><?= e((string)($row['open_assembly_workload'] ?? 0)) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php else: ?>
  <div class="muted"><?= e((string)t('module.production_plans.management_denied')) ?></div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
