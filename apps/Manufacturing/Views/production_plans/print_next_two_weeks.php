<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$selectionState = (string)($selection_state ?? 'ready');
$organizationId = (int)($organization_id ?? 0);
$organizationOptions = is_array($eligible_organization_options ?? null) ? $eligible_organization_options : [];
$evidenceUnavailable = !empty($evidence_unavailable);
$readyState = $selectionState === 'ready' && !$evidenceUnavailable && is_array($groups ?? null);
$organizationLabel = (string)($organizationOptions[$organizationId] ?? ('#' . $organizationId));
$windowText = strtr((string)t('module.production_plans.print_window'), [
	'{start}' => (string)($start_date ?? ''),
	'{end}' => (string)($end_date ?? ''),
]);
$totalText = strtr((string)t('module.production_plans.print_total'), [
	'{count}' => (string)(int)($total_rows ?? 0),
]);
?>
<!-- print styles: @media print exception approved per AGENTS.md -->
<style>:root {
  /* Centralized print palette (values preserved exactly). */
  --print-ddd: #ddd;
  --print-f5f6f8: #f5f6f8;
}

	@page {
		size: A4 landscape;
		margin: 10mm;
	}

	@media print {
		html,
		body {
			width: 297mm;
			height: 210mm;
		}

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

	.machine-section {
		margin-top: 14px;
	}

	.machine-title {
		font-size: 16px;
		font-weight: 700;
		margin: 0 0 8px;
	}

	.print-table th,
	.print-table td {
		font-size: 12px;
		padding: 8px;
		vertical-align: top;
	}

	.print-table {
		width: 100%;
		border-collapse: collapse;
	}

	.print-table th {
		text-align: left;
		background: var(--print-f5f6f8);
	}
</style>

<div class="card">
	<div class="print-header">
		<div class="ui-block">
			<h2 class="u-style-1169661891"><?= e(t('module.production_plans.print_title')) ?></h2>
			<div class="muted u-style-fe7b4979fe">
				<?= e($windowText) ?>
			</div>
			<?php if ($readyState): ?>
			<div class="muted u-style-96ad6099e2">
				<?= e(t('production_plans.schedule_scope_label')) ?>: <?= e($organizationLabel) ?> &middot; <?= e($totalText) ?> &middot; <?= e(t('production_plans.schedule_all_statuses_note')) ?>
			</div>
			<div class="muted u-style-96ad6099e2">
				<?= e(t('production_plans.schedule_legacy_excluded')) ?>
			</div>
			<?php endif; ?>
		</div>
		<div class="row no-print u-style-33fcd4c359">
			<a class="btn" href="/apps/manufacturing/production-plans"><?= e(t('common.back_to_list')) ?></a>
			<?php if ($readyState): ?>
			<a class="btn" href="/apps/manufacturing/production-plans/print-next-two-weeks-pdf?organization_id=<?= (int)$organizationId ?>"><?= e(t('production_plans.schedule_pdf_link')) ?></a>
			<a class="btn" href="/apps/manufacturing/production-plans/export?organization_id=<?= (int)$organizationId ?>"><?= e(t('production_plans.schedule_export_download')) ?></a>
			<?php endif; ?>
			<button class="btn ok" type="button" onclick="window.print()"><?= e(t('module.production_plans.print_print')) ?></button>
		</div>
	</div>
</div>

<?php if (!$readyState): ?>
	<div class="card no-print">
		<form method="get" action="/apps/manufacturing/production-plans/print-next-two-weeks">
			<div class="row">
				<label class="control-field-compact">
					<span class="control-label"><?= e(t('production_plans.schedule_organization_label')) ?></span>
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
					<button class="btn" type="submit"><?= e(t('production_plans.schedule_organization_apply')) ?></button>
				</div>
			</div>
		</form>
	</div>
	<div class="card">
		<?php if ($selectionState === 'invalid'): ?>
			<div class="notice-err"><?= e(t('manufacturing.organization_selection_invalid')) ?></div>
		<?php elseif ($selectionState === 'denied'): ?>
			<div class="notice-err"><?= e(t('manufacturing.production_plan_access_denied')) ?></div>
		<?php elseif ($evidenceUnavailable): ?>
			<div class="notice-err"><?= e(t('production_plans.schedule_evidence_unavailable')) ?></div>
		<?php else: ?>
			<p class="muted"><?= e(t('production_plans.schedule_organization_required')) ?></p>
		<?php endif; ?>
	</div>
<?php elseif (empty($groups ?? [])): ?>
	<div class="card">
		<div class="muted"><?= e(t('module.production_plans.print_none')) ?></div>
	</div>
<?php else: ?>
	<?php foreach ($groups as $group): ?>
		<div class="card machine-section">
			<h3 class="machine-title"><?= e(((string)($group['machine_label'] ?? '')) !== '' ? (string)$group['machine_label'] : sprintf((string)t('production_plans.schedule_machine_fallback'), (int)($group['machine_id'] ?? 0))) ?></h3>
			<div class="table-wrap">
				<table class="print-table">
					<thead>
						<tr>
							<th><?= e(t('common.id')) ?></th>
							<th><?= e(t('module.production_plans.plan_date')) ?></th>
							<th><?= e(t('common.sequence')) ?></th>
							<th><?= e(t('common.part')) ?></th>
							<th><?= e(t('common.qty')) ?></th>
							<th><?= e(t('common.status')) ?></th>
							<th><?= e(t('module.production_plans.added_by')) ?></th>
							<th><?= e(t('module.production_plans.reference_doctype')) ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach (($group['rows'] ?? []) as $row): ?>
							<tr>
								<td><?= (int)$row['id'] ?></td>
								<td><?= e((string)$row['plan_date']) ?></td>
								<td><?= (int)$row['sequence_no'] ?></td>
								<td>
									<?= e((string)$row['parts_name']) ?>
									<div class="muted"><?= e((string)$row['parts_number']) ?></div>
								</td>
								<td><?= e((string)$row['planned_qty']) ?></td>
								<td><?= e((string)$row['status']) ?></td>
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
		</div>
	<?php endforeach; ?>
<?php endif; ?>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
