<?php
$tt = static function (string $key): string {
  return t($key);
};
$report = $report ?? null;
$organizationState = (string)($shift_organization_state ?? 'required');
$organizationId = (int)($shift_organization_id ?? 0);
$eligibleIds = array_map('intval', (array)($shift_eligible_organization_ids ?? []));
$filters = is_array($shift_filters ?? null) ? $shift_filters : [];
$dataset = is_array($shift_dataset ?? null) ? $shift_dataset : null;
$machines = is_array($shift_machines ?? null) ? $shift_machines : [];
$products = is_array($shift_products ?? null) ? $shift_products : [];
$selectedShift = (string)($filters['shift'] ?? 'all');
$selectedMachineId = (int)($filters['machine_id'] ?? 0);
$selectedProductId = (int)($filters['product_id'] ?? 0);
$shiftQuery = http_build_query(array_filter([
  'organization_id' => $organizationId > 0 ? $organizationId : null,
  'production_date' => (string)($filters['production_date'] ?? ''),
  'shift' => $selectedShift !== '' ? $selectedShift : null,
  'machine_id' => $selectedMachineId > 0 ? $selectedMachineId : null,
  'product_id' => $selectedProductId > 0 ? $selectedProductId : null,
], static fn($value): bool => $value !== null && $value !== ''));
$shiftLabel = static function (string $shift) use ($tt): string {
  $key = 'production_entries.shift_name_' . $shift;
  $translated = $tt($key);
  return $translated === $key ? $shift : $translated;
};
?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e($tt('production_entries.shift_report_title')) ?></h2>
      <div class="muted"><?= e($tt('production_entries.shift_report_scope')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/production-entries/report<?= $organizationId > 0 ? ('?organization_id=' . (int)$organizationId) : '' ?>"><?= e($tt('production_entries.production_entries_report_title')) ?></a>
    </div>
  </div>
</div>

<?php if (!is_array($report)): ?>
<div class="card notice-err"><?= e($tt('production_entries.report_unavailable_message')) ?></div>
<?php else: ?>
<div class="card">
  <form method="get" action="/apps/manufacturing/production-entries/shift-report">
    <div class="form-grid">
      <div>
        <label class="control-label" for="shift-organization"><?= e($tt('production_entries.monitoring_scope')) ?></label>
        <select class="input" id="shift-organization" name="organization_id">
          <option value=""><?= e($tt('production_entries.shift_organization_placeholder')) ?></option>
          <?php foreach ($eligibleIds as $eligibleId): ?>
          <option value="<?= (int)$eligibleId ?>"<?= (int)$eligibleId === $organizationId ? ' selected' : '' ?>>#<?= (int)$eligibleId ?></option>
          <?php endforeach; ?>
          <?php if ($organizationId > 0 && !in_array($organizationId, $eligibleIds, true)): ?>
          <option value="<?= (int)$organizationId ?>" selected>#<?= (int)$organizationId ?></option>
          <?php endif; ?>
        </select>
      </div>
      <div>
        <label class="control-label" for="shift-date"><?= e($tt('common.date')) ?></label>
        <input class="input" type="date" id="shift-date" name="production_date" value="<?= e((string)($filters['production_date'] ?? '')) ?>">
      </div>
      <div>
        <label class="control-label" for="shift-shift"><?= e($tt('module.production_entries.shift')) ?></label>
        <select class="input" id="shift-shift" name="shift">
          <option value="all"<?= $selectedShift === 'all' ? ' selected' : '' ?>><?= e($tt('production_entries.shift_all_shifts')) ?></option>
          <?php foreach (['day', 'swing', 'night', 'general', 'unrecognized'] as $shiftOption): ?>
          <option value="<?= e($shiftOption) ?>"<?= $selectedShift === $shiftOption ? ' selected' : '' ?>><?= e($shiftLabel($shiftOption)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="control-label" for="shift-machine"><?= e($tt('common.machine')) ?></label>
        <select class="input" id="shift-machine" name="machine_id">
          <option value=""><?= e($tt('production_entries.shift_all_machines')) ?></option>
          <?php foreach ($machines as $machine): ?>
          <option value="<?= (int)$machine['id'] ?>"<?= (int)$machine['id'] === $selectedMachineId ? ' selected' : '' ?>><?= e((string)($machine['machine_no'] ?? '')) ?> - <?= e((string)($machine['machine_name'] ?? '')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="control-label" for="shift-product"><?= e($tt('module.production_entries.product_id')) ?></label>
        <select class="input" id="shift-product" name="product_id">
          <option value=""><?= e($tt('production_entries.shift_all_products')) ?></option>
          <?php foreach ($products as $product): ?>
          <option value="<?= (int)$product['id'] ?>"<?= (int)$product['id'] === $selectedProductId ? ' selected' : '' ?>><?= e((string)($product['parts_name'] ?? '')) ?> <span>(<?= e((string)($product['parts_number'] ?? '')) ?>)</span></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button class="btn" type="submit"><?= e($tt('production_entries.shift_apply_filters')) ?></button>
  </form>
</div>

<?php if ($organizationState === 'invalid'): ?>
<div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($organizationState === 'malformed' || $organizationState === 'unavailable'): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_membership_unavailable')) ?></div>
<?php elseif (($filters['state'] ?? 'ok') !== 'ok'): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_invalid_filters')) ?></div>
<?php elseif ($organizationState === 'required' || $organizationState === 'denied' || $dataset === null): ?>
<div class="card notice-err"><?= e($tt('production_entries.monitoring_organization_required')) ?></div>
<?php elseif (($dataset['state'] ?? '') === 'incomplete_coverage'): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_incomplete_coverage')) ?></div>
<?php else: ?>
<?php $summary = is_array($dataset['summary'] ?? null) ? $dataset['summary'] : ['totals' => [], 'shifts' => []]; ?>
<?php $totals = is_array($summary['totals'] ?? null) ? $summary['totals'] : []; ?>
<div class="card">
  <div class="muted"><?= e($tt('production_entries.monitoring_scope')) ?> #<?= (int)$organizationId ?> · <?= e((string)($filters['production_date'] ?? '')) ?> · <?= e($shiftLabel($selectedShift === 'all' ? 'all' : $selectedShift)) ?></div>
  <div class="muted"><?= e($tt('production_entries.monitoring_legacy_excluded')) ?></div>
  <div class="stat-row">
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('production_entries.shift_entries')) ?></div><div class="stat-box-value"><?= (int)($totals['entry_count'] ?? 0) ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('common.status')) ?>: Draft</div><div class="stat-box-value"><?= (int)(($totals['status_counts'] ?? [])['Draft'] ?? 0) ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('common.status')) ?>: Open</div><div class="stat-box-value"><?= (int)(($totals['status_counts'] ?? [])['Open'] ?? 0) ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('common.status')) ?>: Posted</div><div class="stat-box-value"><?= (int)(($totals['status_counts'] ?? [])['Posted'] ?? 0) ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e($tt('common.status')) ?>: Cancelled</div><div class="stat-box-value"><?= (int)(($totals['status_counts'] ?? [])['Cancelled'] ?? 0) ?></div></div>
  </div>
  <p>
    <a class="btn" href="/apps/manufacturing/production-entries/shift-export?<?= e($shiftQuery) ?>"><?= e($tt('common.export')) ?></a>
    <a class="btn" href="/apps/manufacturing/production-entries/shift-print?<?= e($shiftQuery) ?>" target="_blank" rel="noopener"><?= e($tt('production_entries.shift_print')) ?></a>
  </p>
</div>

<?php foreach ((array)($summary['shifts'] ?? []) as $shiftGroup): ?>
<div class="card">
  <h3 class="u-style-1169661891"><?= e($shiftLabel((string)($shiftGroup['shift'] ?? ''))) ?> (<?= (int)($shiftGroup['entry_count'] ?? 0) ?>)</h3>
  <div class="muted">
    <?= e($tt('production_entries.shift_linkage_exact')) ?>: <?= (int)(($shiftGroup['linkage_counts'] ?? [])['exact'] ?? 0) ?>
    · <?= e($tt('production_entries.shift_linkage_unlinked')) ?>: <?= (int)(($shiftGroup['linkage_counts'] ?? [])['unlinked'] ?? 0) ?>
    · <?= e($tt('production_entries.shift_linkage_inconsistent')) ?>: <?= (int)(($shiftGroup['linkage_counts'] ?? [])['inconsistent'] ?? 0) ?>
    · <?= e($tt('production_entries.shift_duration_recorded')) ?>: <?= (int)(($shiftGroup['execution'] ?? [])['duration_recorded_count'] ?? 0) ?>
    (<?= e((string)(($shiftGroup['execution'] ?? [])['recorded_duration_minutes'] ?? '—')) ?>)
    · <?= e($tt('production_entries.shift_timing_recorded')) ?>: <?= (int)(($shiftGroup['execution'] ?? [])['timing_recorded_count'] ?? 0) ?>
    · <?= e($tt('production_entries.shift_rejection_reason_present')) ?>: <?= (int)(($shiftGroup['execution'] ?? [])['rejection_reason_count'] ?? 0) ?>
    · <?= e($tt('production_entries.shift_exception_present')) ?>: <?= (int)(($shiftGroup['execution'] ?? [])['exception_notes_count'] ?? 0) ?>
  </div>

  <h4><?= e($tt('production_entries.shift_products_title')) ?></h4>
  <div class="table-wrap"><table class="table">
    <thead><tr>
      <th><?= e($tt('module.production_entries.product_id')) ?></th>
      <th><?= e($tt('production_entries.shift_recorded_entries')) ?></th>
      <th><?= e($tt('production_entries.shift_recorded_produced')) ?></th>
      <th><?= e($tt('production_entries.shift_recorded_rejected')) ?></th>
      <th><?= e($tt('production_entries.shift_recorded_good')) ?></th>
      <th><?= e($tt('production_entries.shift_posted_good')) ?></th>
      <th><?= e($tt('production_entries.shift_posted_rejected')) ?></th>
      <th><?= e($tt('production_entries.monitoring_incomplete')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ((array)($shiftGroup['products'] ?? []) as $productRow): ?>
      <tr>
        <td>#<?= (int)($productRow['product_id'] ?? 0) ?><?= ($productRow['parts_name'] ?? null) !== null ? (' - ' . e((string)$productRow['parts_name'])) : '' ?></td>
        <td><?= (int)($productRow['recorded_entry_count'] ?? 0) ?></td>
        <td><?= ($productRow['recorded_produced_qty'] ?? null) === null ? e($tt('production_entries.monitoring_incomplete_value')) : e((string)$productRow['recorded_produced_qty']) ?></td>
        <td><?= ($productRow['recorded_rejected_qty'] ?? null) === null ? e($tt('production_entries.monitoring_incomplete_value')) : e((string)$productRow['recorded_rejected_qty']) ?></td>
        <td><?= ($productRow['recorded_good_qty'] ?? null) === null ? e($tt('production_entries.monitoring_incomplete_value')) : e((string)$productRow['recorded_good_qty']) ?></td>
        <td><?= ($productRow['posted_good_qty'] ?? null) === null ? e($tt('production_entries.monitoring_incomplete_value')) : e((string)$productRow['posted_good_qty']) ?></td>
        <td><?= ($productRow['posted_rejected_qty'] ?? null) === null ? e($tt('production_entries.monitoring_incomplete_value')) : e((string)$productRow['posted_rejected_qty']) ?></td>
        <td><?= (int)(($productRow['incomplete_recorded_count'] ?? 0) + ($productRow['incomplete_posted_count'] ?? 0)) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>

  <h4><?= e($tt('production_entries.shift_machines_title')) ?></h4>
  <div class="table-wrap"><table class="table">
    <thead><tr>
      <th><?= e($tt('common.machine')) ?></th>
      <th><?= e($tt('production_entries.shift_entries')) ?></th>
      <th><?= e($tt('production_entries.shift_linkage_exact')) ?></th>
      <th><?= e($tt('production_entries.shift_duration_recorded')) ?></th>
      <th><?= e($tt('production_entries.shift_rejection_reason_present')) ?></th>
      <th><?= e($tt('production_entries.shift_exception_present')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ((array)($shiftGroup['machines'] ?? []) as $machineRow): ?>
      <tr>
        <td><?= (int)($machineRow['machine_id'] ?? 0) > 0 ? (e((string)($machineRow['machine_no'] ?? '')) . ' - ' . e((string)($machineRow['machine_name'] ?? ''))) : e($tt('production_entries.shift_unrecorded_machine')) ?></td>
        <td><?= (int)($machineRow['entry_count'] ?? 0) ?></td>
        <td><?= (int)($machineRow['exact_linkage_count'] ?? 0) ?></td>
        <td><?= (int)($machineRow['duration_recorded_count'] ?? 0) ?><?= ($machineRow['recorded_duration_minutes'] ?? null) !== null ? (' (' . e((string)($machineRow['recorded_duration_minutes'] ?? '')) . ')') : '' ?></td>
        <td><?= (int)($machineRow['rejection_reason_count'] ?? 0) ?></td>
        <td><?= (int)($machineRow['exception_notes_count'] ?? 0) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endforeach; ?>

<div class="card">
  <h3 class="u-style-1169661891"><?= e($tt('production_entries.shift_entries_title')) ?></h3>
  <?php if (($dataset['preview_rows'] ?? []) === []): ?>
    <p class="muted"><?= e($tt('production_entries.shift_no_entries')) ?></p>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr>
        <th><?= e($tt('common.id')) ?></th>
        <th><?= e($tt('module.production_entries.shift')) ?></th>
        <th><?= e($tt('module.production_entries.product_id')) ?></th>
        <th><?= e($tt('common.machine')) ?></th>
        <th><?= e($tt('module.production_entries.produced_qty')) ?></th>
        <th><?= e($tt('module.production_entries.rejected_qty')) ?></th>
        <th><?= e($tt('module.production_entries.good_qty')) ?></th>
        <th><?= e($tt('common.status')) ?></th>
        <th><?= e($tt('production_entries.shift_linkage_label')) ?></th>
        <th><?= e($tt('production_entries.shift_duration_label')) ?></th>
      </tr></thead>
      <tbody>
      <?php foreach ((array)$dataset['preview_rows'] as $entryRow): ?>
        <tr>
          <td><a href="/apps/manufacturing/production-entries/edit?id=<?= (int)($entryRow['id'] ?? 0) ?>">#<?= (int)($entryRow['id'] ?? 0) ?></a></td>
          <td><?= e((string)($entryRow['shift_raw'] ?? '')) ?> <span class="muted">(<?= e($shiftLabel((string)($entryRow['shift_canonical'] ?? ''))) ?>)</span></td>
          <td>#<?= (int)($entryRow['product_id'] ?? 0) ?><?= ($entryRow['display_product_name'] ?? null) !== null ? (' - ' . e((string)$entryRow['display_product_name'])) : '' ?></td>
          <td><?= e((string)($entryRow['machine_no'] ?? '')) ?> - <?= e((string)($entryRow['machine_name'] ?? '')) ?></td>
          <td><?= e((string)($entryRow['produced_qty'] ?? '')) ?></td>
          <td><?= e((string)($entryRow['rejected_qty'] ?? '')) ?></td>
          <td><?= e((string)($entryRow['good_qty'] ?? '')) ?></td>
          <td><?= e((string)($entryRow['status'] ?? '')) ?></td>
          <td><?= e($tt('production_entries.shift_linkage_' . (string)($entryRow['linkage_state'] ?? 'unlinked'))) ?><?= ($entryRow['display_plan_id'] ?? null) !== null ? (' #' . (int)$entryRow['display_plan_id']) : '' ?></td>
          <td><?= e((string)($entryRow['duration_minutes'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if (!empty($dataset['preview_truncated'])): ?>
    <p class="muted"><?= e($tt('production_entries.shift_preview_truncated')) ?></p>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
