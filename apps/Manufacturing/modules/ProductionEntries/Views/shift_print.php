<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$tt = static function (string $key): string {
  return t($key);
};
$report = $report ?? null;
$organizationState = (string)($shift_organization_state ?? 'required');
$organizationId = (int)($shift_organization_id ?? 0);
$filters = is_array($shift_filters ?? null) ? $shift_filters : [];
$dataset = is_array($shift_dataset ?? null) ? $shift_dataset : null;
$summary = is_array($dataset['summary'] ?? null) ? $dataset['summary'] : null;
$shiftLabel = static function (string $shift) use ($tt): string {
  $key = 'production_entries.shift_name_' . $shift;
  $translated = $tt($key);
  return $translated === $key ? $shift : $translated;
};
?>
<style>:root {
  /* Centralized print palette (values preserved exactly). */
  --print-ddd: #ddd;
  --print-ccc: #ccc;
}

	@page {
		size: A4 landscape;
		margin: 10mm;
	}

	@media print {
		.no-print {
			display: none !important;
		}

		.card {
			border-color: var(--print-ddd) !important;
			box-shadow: none !important;
			break-inside: avoid;
		}

		.table-wrap {
			overflow: visible !important;
		}
	}

	.print-header {
		display: flex;
		justify-content: space-between;
		align-items: flex-start;
		gap: 12px;
	}

	.print-table {
		width: 100%;
		border-collapse: collapse;
		font-size: 12px;
	}

	.print-table th,
	.print-table td {
		border: 1px solid var(--print-ccc);
		padding: 4px 6px;
		text-align: left;
	}
</style>

<div class="card">
	<div class="print-header">
		<div>
			<h2><?= e($tt('production_entries.shift_report_title')) ?></h2>
			<div class="muted"><?= e($tt('production_entries.monitoring_scope')) ?> #<?= (int)$organizationId ?> · <?= e((string)($filters['production_date'] ?? '')) ?> · <?= e($shiftLabel((string)($filters['shift'] ?? 'all'))) ?></div>
			<div class="muted"><?= e($tt('production_entries.monitoring_legacy_excluded')) ?></div>
		</div>
		<div class="row no-print">
			<button class="btn ok" type="button" onclick="window.print()"><?= e($tt('production_entries.shift_print')) ?></button>
			<a class="btn" href="/apps/manufacturing/production-entries/shift-report?organization_id=<?= (int)$organizationId ?>&production_date=<?= e(rawurlencode((string)($filters['production_date'] ?? ''))) ?>&shift=<?= e(rawurlencode((string)($filters['shift'] ?? 'all'))) ?>"><?= e($tt('production_entries.shift_back_to_report')) ?></a>
		</div>
	</div>
</div>

<?php if (!is_array($report)): ?>
<div class="card notice-err"><?= e($tt('production_entries.report_unavailable_message')) ?></div>
<?php elseif ($organizationState === 'invalid'): ?>
<div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($organizationState === 'malformed' || $organizationState === 'unavailable'): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_membership_unavailable')) ?></div>
<?php elseif (($filters['state'] ?? 'ok') !== 'ok'): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_invalid_filters')) ?></div>
<?php elseif ($organizationState === 'required' || $organizationState === 'denied' || $dataset === null): ?>
<div class="card notice-err"><?= e($tt('production_entries.monitoring_organization_required')) ?></div>
<?php elseif (($dataset['state'] ?? '') === 'incomplete_coverage'): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_incomplete_coverage')) ?></div>
<?php elseif ($summary === null): ?>
<div class="card notice-err"><?= e($tt('production_entries.shift_membership_unavailable')) ?></div>
<?php else: ?>
<?php foreach ((array)($summary['shifts'] ?? []) as $shiftGroup): ?>
<div class="card">
	<h3><?= e($shiftLabel((string)($shiftGroup['shift'] ?? ''))) ?> (<?= (int)($shiftGroup['entry_count'] ?? 0) ?>)</h3>
	<table class="print-table">
		<thead><tr>
			<th><?= e($tt('module.production_entries.product_id')) ?></th>
			<th><?= e($tt('production_entries.shift_recorded_entries')) ?></th>
			<th><?= e($tt('production_entries.shift_recorded_produced')) ?></th>
			<th><?= e($tt('production_entries.shift_recorded_rejected')) ?></th>
			<th><?= e($tt('production_entries.shift_recorded_good')) ?></th>
			<th><?= e($tt('production_entries.shift_posted_good')) ?></th>
			<th><?= e($tt('production_entries.shift_posted_rejected')) ?></th>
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
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endforeach; ?>

<div class="card">
	<h3><?= e($tt('production_entries.shift_entries_title')) ?></h3>
	<?php if (($dataset['rows'] ?? []) === []): ?>
	<p class="muted"><?= e($tt('production_entries.shift_no_entries')) ?></p>
	<?php else: ?>
	<table class="print-table">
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
		<?php foreach ((array)$dataset['rows'] as $entryRow): ?>
			<tr>
				<td>#<?= (int)($entryRow['id'] ?? 0) ?></td>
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
	</table>
	<?php endif; ?>
</div>
<?php endif; ?>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
