<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$gov = is_array($governance ?? null) ? $governance : [];
$approvalEvents = is_array($approval_events ?? null) ? $approval_events : [];
$activityTimeline = is_array($activity_timeline ?? null) ? $activity_timeline : [];
$isLocked = !empty($gov['locked']);
$canEditPlan = !empty($can_edit_plan);
$canEditAddedBy = !empty($can_edit_added_by);
$readOnlyAll = $isLocked || (!$canEditPlan && !$canEditAddedBy);
$statusOptions = ['Draft', 'Planned', 'In Progress', 'Completed', 'On Hold', 'Cancelled'];
$isAdmin = function_exists('base_is_admin_user') ? base_is_admin_user() : false;
$statusLabelMap = [
    'Draft' => t('module.production_plans.status.draft'),
    'Planned' => t('module.production_plans.status.planned'),
    'In Progress' => t('module.production_plans.status.in_progress'),
    'Completed' => t('module.production_plans.status.completed'),
    'On Hold' => t('module.production_plans.status.on_hold'),
    'Cancelled' => t('module.production_plans.status.cancelled'),
];
$editOld = is_array($edit_old ?? null) ? $edit_old : [];
$fieldValue = static function (string $field, mixed $fallback) use ($editOld): string {
    return array_key_exists($field, $editOld) ? (string)$editOld[$field] : (string)$fallback;
};
$selectedMachineId = (int)$fieldValue('machine_id', $row['machine_id'] ?? 0);
$selectedProductId = (int)$fieldValue('product_id', $row['product_id'] ?? 0);
?>
<div class="card"><div class="row u-style-2d7d2729a4"><h2 class="u-style-1169661891"><?= e(t('module.production_plans.title')) ?> #<?= (int)$row['id'] ?></h2><div class="row u-style-f0abc1db33"><a class="btn" href="/apps/manufacturing/production-plans/print-pdf?id=<?= (int)$row['id'] ?>" target="_blank" rel="noopener"><?= e(t('common.print_pdf')) ?></a><a class="btn" href="/apps/manufacturing/production-plans/download-pdf?id=<?= (int)$row['id'] ?>"><?= e(t('common.download_pdf')) ?></a><a class="btn" href="/apps/manufacturing/production-plans"><?= e(t('common.back_to_list')) ?></a><?php if ($isAdmin): ?><a class="btn mfg-subtle-surface"  href="/admin/system-tools/stage-inspector?inspect_entity=ProductionPlan&inspect_id=<?= (int)$row['id'] ?>" target="_blank" title="<?= e(t('module.production_plans.stage_inspector_title')) ?>"><?= e(t('module.production_plans.stage_inspector')) ?></a><?php endif; ?></div></div></div>
<?php if (!($pdf_ready ?? false)): ?><div class="card dsp-flash-err"><?= e(t('common.pdf_not_available')) ?></div><?php endif; ?>
<?php $error = isset($error) ? (string)$error : ''; ?>
<?php if ($error !== ''): ?><div class="card dsp-flash-err"><?= e($error) ?></div><?php endif; ?>
<?php $ownership_title = t('module.production_plans.operational_ownership');
require APP_ROOT . '/public/views/partials/ownership_summary.php'; ?>
<?php
$readiness = is_array($readiness_projection ?? null) ? $readiness_projection : ['state' => 'unavailable'];
$readinessPlan = is_array($readiness['plan'] ?? null) ? $readiness['plan'] : [];
$readinessEngineering = is_array($readiness['engineering'] ?? null) ? $readiness['engineering'] : [];
$readinessExecution = is_array($readiness['execution'] ?? null) ? $readiness['execution'] : [];
$readinessResources = is_array($readiness['resources'] ?? null) ? $readiness['resources'] : [];
$readinessRelease = is_array($readiness['release'] ?? null) ? $readiness['release'] : [];
$readinessState = static function (mixed $state): string {
    $key = 'module.production_plans.readiness.state.' . strtolower((string)$state);
    return e(t($key));
};
$readinessValue = static function (mixed $value): string {
    $text = trim((string)$value);
    return $text === '' ? e(t('module.production_plans.readiness.unavailable')) : e($text);
};
?>
<section class="card pp-readiness-packet" aria-labelledby="production-plan-readiness-title">
	<div class="pp-readiness-header">
		<div>
			<h3 id="production-plan-readiness-title"><?= e(t('module.production_plans.readiness.title')) ?></h3>
			<p class="muted"><?= e(t('module.production_plans.readiness.description')) ?></p>
		</div>
		<span class="pp-readiness-badge pp-readiness-badge-<?= e(strtolower((string)($readiness['state'] ?? 'unavailable'))) ?>"><?= $readinessState($readiness['state'] ?? 'unavailable') ?></span>
	</div>
	<?php if (is_array($executionNavigation ?? null)): ?>
	<div class="pp-readiness-execution">
		<?php if (!empty($executionNavigation['recordable'])): ?>
			<a class="btn ok" href="/apps/manufacturing/production-entries/add?production_plan_id=<?= (int)$executionNavigation['production_plan_id'] ?>&organization_id=<?= (int)$executionNavigation['organization_id'] ?>&redirect=<?= urlencode('/apps/manufacturing/production-plans/edit?id=' . (int)$executionNavigation['production_plan_id']) ?>"><?= e(t('production_plans.execution_record')) ?></a>
		<?php endif; ?>
		<a class="btn" href="/apps/manufacturing/production-entries?production_plan_id=<?= (int)$executionNavigation['production_plan_id'] ?>&organization_id=<?= (int)$executionNavigation['organization_id'] ?>"><?= e(t('production_plans.execution_review_entries')) ?></a>
	</div>
	<?php endif; ?>
	<?php if (($readiness['state'] ?? '') !== 'available'): ?>
		<p class="pp-readiness-unavailable"><?= e(t('module.production_plans.readiness.packet_unavailable')) ?></p>
	<?php else: ?>
		<div class="pp-readiness-grid">
			<div class="pp-readiness-block">
				<h4><?= e(t('module.production_plans.readiness.plan_evidence')) ?></h4>
				<dl class="pp-readiness-list">
					<dt><?= e(t('module.production_plans.readiness.identity')) ?></dt><dd><?= $readinessValue($readinessPlan['identity_state'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.target_quantity')) ?></dt><dd><?= $readinessValue($readinessPlan['target']['value'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.plan_status')) ?></dt><dd><?= $readinessValue($readinessPlan['status'] ?? null) ?></dd>
				</dl>
			</div>
			<div class="pp-readiness-block">
				<h4><?= e(t('module.production_plans.readiness.engineering_evidence')) ?></h4>
				<dl class="pp-readiness-list">
					<dt><?= e(t('module.production_plans.readiness.snapshot')) ?></dt><dd><?= $readinessState($readinessEngineering['state'] ?? 'unavailable') ?></dd>
					<dt><?= e(t('module.production_plans.readiness.snapshot_identity')) ?></dt><dd><?= $readinessState($readinessEngineering['snapshot_identity_state'] ?? 'unavailable') ?></dd>
					<dt><?= e(t('module.production_plans.readiness.live_identity')) ?></dt><dd><?= $readinessState($readinessEngineering['live_identity_state'] ?? 'unavailable') ?></dd>
				</dl>
			</div>
			<div class="pp-readiness-block">
				<h4><?= e(t('module.production_plans.readiness.execution_evidence')) ?></h4>
				<dl class="pp-readiness-list">
					<dt><?= e(t('module.production_plans.readiness.execution_state')) ?></dt><dd><?= $readinessState($readinessExecution['state'] ?? 'unavailable') ?></dd>
					<dt><?= e(t('module.production_plans.readiness.posted_entries')) ?></dt><dd><?= $readinessValue($readinessExecution['posted_entry_count'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.posted_good_quantity')) ?></dt><dd><?= $readinessValue($readinessExecution['posted_good_qty'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.remaining_quantity')) ?></dt><dd><?= $readinessValue($readinessExecution['remaining_target_qty'] ?? null) ?></dd>
				</dl>
			</div>
		</div>
		<div class="pp-readiness-resource-grid">
			<?php foreach ([
                'machine_compatibility' => 'machine_compatibility',
                'machine_availability' => 'machine_availability',
                'mold_changeover' => 'mold_changeover',
                'material_requirements' => 'material_requirements',
                'inventory' => 'inventory',
                'staffing' => 'staffing',
            ] as $resourceKey => $labelKey): ?>
				<?php $resource = is_array($readinessResources[$resourceKey] ?? null) ? $readinessResources[$resourceKey] : []; ?>
				<div class="pp-readiness-resource">
					<strong><?= e(t('module.production_plans.readiness.resource.' . $labelKey)) ?></strong>
					<span><?= $readinessState($resource['state'] ?? 'unavailable') ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php $materialHistorical = is_array($readinessResources['material_requirements'] ?? null) ? $readinessResources['material_requirements'] : []; ?>
		<?php $materialEstimate = is_array($materialHistorical['estimate'] ?? null) ? $materialHistorical['estimate'] : []; ?>
		<?php $materialLive = is_array($readinessResources['material_live_estimate'] ?? null) ? $readinessResources['material_live_estimate'] : []; ?>
		<?php $materialLiveCalc = is_array($materialLive['calculation'] ?? null) ? $materialLive['calculation'] : []; ?>
		<?php $materialMapping = is_array($materialLive['mapping'] ?? null) ? $materialLive['mapping'] : []; ?>
		<div class="pp-readiness-grid">
			<div class="pp-readiness-block">
				<h4><?= e(t('module.production_plans.readiness.material_historical_title')) ?></h4>
				<dl class="pp-readiness-list">
					<dt><?= e(t('module.production_plans.readiness.state_label')) ?></dt><dd><?= $readinessState($materialHistorical['state'] ?? 'unavailable') ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_target')) ?></dt><dd><?= $readinessValue($materialEstimate['target_good_parts'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_gross')) ?></dt><dd><?= $readinessValue($materialEstimate['gross_material'] ?? null) ?> <?= e((string)($materialEstimate['unit'] ?? '')) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_net')) ?></dt><dd><?= $readinessValue($materialEstimate['net_material'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_virgin')) ?></dt><dd><?= $readinessValue($materialEstimate['virgin_material'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_regrind')) ?></dt><dd><?= $readinessValue($materialEstimate['regrind_material'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_mode')) ?></dt><dd><?= $readinessValue($materialEstimate['mode'] ?? null) ?></dd>
				</dl>
				<p class="muted"><?= e(t('module.production_plans.readiness.material_historical_note')) ?></p>
			</div>
			<div class="pp-readiness-block">
				<h4><?= e(t('module.production_plans.readiness.material_live_title')) ?></h4>
				<dl class="pp-readiness-list">
					<dt><?= e(t('module.production_plans.readiness.state_label')) ?></dt><dd><?= $readinessState($materialLive['state'] ?? 'unavailable') ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_mapping')) ?></dt><dd><?= ($materialMapping === []) ? $readinessValue(null) : e('#' . (int)($materialMapping['id'] ?? 0) . ' · ' . (string)($materialMapping['rate'] ?? '') . ' ' . (string)($materialMapping['unit'] ?? '')) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_gross')) ?></dt><dd><?= $readinessValue($materialLiveCalc['gross_material'] ?? null) ?> <?= e((string)($materialLiveCalc['unit'] ?? '')) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_net')) ?></dt><dd><?= $readinessValue($materialLiveCalc['net_material'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_virgin')) ?></dt><dd><?= $readinessValue($materialLiveCalc['virgin_material'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_regrind')) ?></dt><dd><?= $readinessValue($materialLiveCalc['regrind_material'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_loss')) ?></dt><dd><?= e((string)($materialLiveCalc['process_loss_allowance'] ?? '')) ?> / <?= e((string)($materialLiveCalc['mapping_scrap_allowance'] ?? '')) ?> / <?= e((string)($materialLiveCalc['rejection_allowance'] ?? '')) ?> / <?= e((string)($materialLiveCalc['runner_sprue_material'] ?? '')) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_reference_date')) ?></dt><dd><?= $readinessValue($materialLive['reference_date'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_master_scope')) ?></dt><dd><?= $readinessValue($materialLive['material_master_scope'] ?? null) ?></dd>
					<dt><?= e(t('module.production_plans.readiness.material_discrepancies')) ?></dt><dd><?= e(implode(', ', array_map(static fn (mixed $v): string => (string)$v, (array)($materialLive['discrepancies'] ?? [])))) ?></dd>
				</dl>
				<p class="muted"><?= e(t('module.production_plans.readiness.material_live_note')) ?></p>
			</div>
		</div>
		<?php $capacity = is_array($readinessResources['production_capacity'] ?? null) ? $readinessResources['production_capacity'] : []; ?>
		<?php $capacityMargin = is_array($capacity['margin'] ?? null) ? $capacity['margin'] : []; ?>
		<div class="pp-readiness-block">
			<h4><?= e(t('module.production_plans.readiness.capacity_title')) ?></h4>
			<dl class="pp-readiness-list">
				<dt><?= e(t('module.production_plans.readiness.state_label')) ?></dt><dd><?= $readinessState($capacity['state'] ?? 'unavailable') ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_per_hour')) ?></dt><dd><?= $readinessValue($capacity['theoretical_output_per_hour'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_good_per_hour')) ?></dt><dd><?= $readinessValue($capacity['expected_good_output_per_hour'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_effective_per_hour')) ?></dt><dd><?= $readinessValue($capacity['effective_output_per_hour'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_cycles')) ?></dt><dd><?= $readinessValue($capacity['required_cycles'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_running_hours')) ?></dt><dd><?= $readinessValue($capacity['running_hours'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_setup_hours')) ?></dt><dd><?= $readinessValue($capacity['setup_hours'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_changeover_hours')) ?></dt><dd><?= $readinessValue($capacity['changeover_hours'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_total_hours')) ?></dt><dd><?= $readinessValue($capacity['total_hours'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_total_yield_hours')) ?></dt><dd><?= $readinessValue($capacity['total_hours_with_yield'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_catalog')) ?></dt><dd><?= $readinessValue($capacity['catalog_capacity_per_hour'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_margin')) ?></dt><dd><?= $readinessValue($capacityMargin['state'] ?? null) ?><?= ($capacityMargin['margin_hours'] ?? null) !== null ? ' (' . e((string)$capacityMargin['margin_hours']) . ')' : '' ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_missing')) ?></dt><dd><?= e(implode(', ', array_map(static fn (mixed $v): string => (string)$v, (array)($capacity['missing'] ?? [])))) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.workforce_operators')) ?></dt><dd><?= $readinessValue(($capacity['labor']['operators_per_machine'] ?? null) !== null ? (string)$capacity['labor']['operators_per_machine'] : null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.workforce_operator_hours')) ?></dt><dd><?= $readinessValue($capacity['labor']['required_operator_hours'] ?? null) ?></dd>
			</dl>
			<p class="muted"><?= e(t('module.production_plans.readiness.capacity_note')) ?></p>
		</div>
		<?php $capacityLive = is_array($readinessResources['production_capacity_live'] ?? null) ? $readinessResources['production_capacity_live'] : []; ?>
		<?php $capacityLiveCalc = is_array($capacityLive['calculation'] ?? null) ? $capacityLive['calculation'] : []; ?>
		<?php $capacityLiveLabor = is_array($capacityLive['labor'] ?? null) ? $capacityLive['labor'] : []; ?>
		<div class="pp-readiness-block">
			<h4><?= e(t('module.production_plans.readiness.capacity_live_title')) ?></h4>
			<dl class="pp-readiness-list">
				<dt><?= e(t('module.production_plans.readiness.state_label')) ?></dt><dd><?= $readinessState($capacityLive['state'] ?? 'unavailable') ?></dd>
				<dt><?= e(t('module.production_plans.readiness.material_target')) ?></dt><dd><?= $readinessValue($capacityLiveCalc['target_good_parts'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_cycles')) ?></dt><dd><?= $readinessValue($capacityLiveCalc['required_cycles'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_per_hour')) ?></dt><dd><?= $readinessValue($capacityLiveCalc['theoretical_output_per_hour'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_total_hours')) ?></dt><dd><?= $readinessValue($capacityLiveCalc['total_hours'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_setup_hours')) ?></dt><dd><?= $readinessValue($capacityLiveCalc['setup_hours'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.capacity_changeover_hours')) ?></dt><dd><?= $readinessValue($capacityLiveCalc['changeover_hours'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.workforce_operators')) ?></dt><dd><?= $readinessValue($capacityLiveLabor['operators_per_machine'] ?? null) ?></dd>
				<dt><?= e(t('module.production_plans.readiness.workforce_operator_hours')) ?></dt><dd><?= $readinessValue($capacityLiveLabor['required_operator_hours'] ?? null) ?></dd>
			</dl>
			<p class="muted"><?= e(t('module.production_plans.readiness.capacity_live_note')) ?></p>
		</div>
		<div class="pp-readiness-release">
			<strong><?= e(t('module.production_plans.readiness.release_authority')) ?></strong>
			<span><?= $readinessState($readinessRelease['state'] ?? 'not_authorized') ?></span>
			<p><?= e(t('module.production_plans.readiness.release_notice')) ?></p>
		</div>
	<?php endif; ?>
</section>
<div class="card">
	<div class="row u-style-91ebbdc206">
		<div class="ui-block"><strong><?= e(t('module.production_plans.approval')) ?>:</strong> <?= e((string)($statusLabelMap[(string)($row['approval_status'] ?? 'Draft')] ?? (string)($row['approval_status'] ?? 'Draft'))) ?> | <strong><?= e(t('module.production_plans.locked_label')) ?>:</strong> <?= $isLocked ? e(t('module.production_plans.yes')) : e(t('module.production_plans.no')) ?></div>
		<div class="muted"><?= e(t('module.production_plans.added_by')) ?> <?= e((string)($row['added_by'] ?? '-')) ?> | <?= e(t('module.production_plans.approved_by')) ?> <?= e((string)($row['approved_by'] ?? '-')) ?> <?= e(t('module.production_plans.at')) ?> <?= e((string)($row['approved_at'] ?? '-')) ?></div>
	</div>
	<?php if ($isLocked): ?><div class="card u-style-f47b09d788"><?= e(t('module.production_plans.locked_notice')) ?></div><?php endif; ?>
	<?php if (!$canEditPlan && !$canEditAddedBy): ?><div class="card u-style-d60e50b0d3"><?= e(t('module.production_plans.view_only_notice')) ?></div><?php endif; ?>
	<?php if (!$canEditPlan && $canEditAddedBy): ?><div class="card u-style-d60e50b0d3"><?= e(t('module.production_plans.added_by_only_notice')) ?></div><?php endif; ?>
	<div class="row u-style-8bb0cda49c">
		<?php if (!empty($gov['can_submit'])): ?><form class="u-style-ed6103acbe" method="post" action="/apps/manufacturing/production-plans/approval-action"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="submit"><input class="input" name="note" placeholder="<?= e(t('module.production_plans.placeholder.submit_note')) ?>"><button class="btn" type="submit"><?= e(t('module.production_plans.action.submit_for_approval')) ?></button></form><?php endif; ?>
		<?php if (!empty($gov['can_approve'])): ?><form class="u-style-ed6103acbe" method="post" action="/apps/manufacturing/production-plans/approval-action"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="approve"><input class="input" name="note" placeholder="<?= e(t('module.production_plans.placeholder.approval_note')) ?>"><button class="btn ok" type="submit"><?= e(t('module.production_plans.action.approve')) ?></button></form><?php endif; ?>
		<?php if (!empty($gov['can_reject'])): ?><form class="u-style-ed6103acbe" method="post" action="/apps/manufacturing/production-plans/approval-action"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="reject"><input class="input" name="reason" placeholder="<?= e(t('module.production_plans.placeholder.reject_reason')) ?>" required><input class="input" name="note" placeholder="<?= e(t('module.production_plans.placeholder.optional_note')) ?>"><button class="btn" type="submit"><?= e(t('module.production_plans.action.reject')) ?></button></form><?php endif; ?>
		<?php if (!empty($gov['can_reopen'])): ?><form class="u-style-ed6103acbe" method="post" action="/apps/manufacturing/production-plans/approval-action"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="reopen"><input class="input" name="reason" placeholder="<?= e(t('module.production_plans.placeholder.reopen_reason')) ?>" required><input class="input" name="note" placeholder="<?= e(t('module.production_plans.placeholder.optional_note')) ?>"><button class="btn" type="submit"><?= e(t('module.production_plans.action.reopen')) ?></button></form><?php endif; ?>
		<?php if (!empty($gov['can_override'])): ?><form class="u-style-ed6103acbe" method="post" action="/apps/manufacturing/production-plans/approval-action"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="unlock_override"><input class="input" name="reason" placeholder="<?= e(t('module.production_plans.placeholder.override_reason')) ?>" required><button class="btn" type="submit"><?= e(t('module.production_plans.action.unlock_override')) ?></button></form><?php endif; ?>
	</div>
	<?php if (!$canEditPlan && $canEditAddedBy): ?>
	<form method="post" action="/apps/manufacturing/production-plans/edit" class="row u-style-761d3addb2"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
		<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.added_by')) ?></label><input class="input" name="added_by" value="<?= e((string)($row['added_by'] ?? '')) ?>" <?= $isLocked ? 'readonly' : '' ?>></div>
		<div class="row u-style-0466783d98"><button class="btn ok" type="submit" <?= $isLocked ? 'disabled' : '' ?>><?= e(t('module.production_plans.update_added_by')) ?></button></div>
	</form>
	<?php endif; ?>
<form method="post" action="/apps/manufacturing/production-plans/edit" class="row"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><fieldset class="mfg-reset-contents" <?= $readOnlyAll ? 'disabled' : '' ?> >
<div class="u-style-a17b2f9a1e"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.plan_date_required')) ?></label><input class="input" type="date" name="plan_date" required value="<?= e($fieldValue('plan_date', $row['plan_date'])) ?>"></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('common.machine')) ?><span class="machine-required-marker" data-machine-required<?=((string)$fieldValue('production_by', $row['production_by'] ?? '') === 'third_party') ? ' style="display:none"' : '' ?>> *</span></label><select class="u-style-81a7ab4e7d" name="machine_id"><?php foreach ($machines as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ($selectedMachineId === (int)$m['id']) ? 'selected' : '' ?>><?= e((string)$m['machine_no']) ?> - <?= e((string)$m['machine_name']) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('plans.stage_production')) ?></label><select class="u-style-81a7ab4e7d" name="production_by"><?php foreach (['' => 'plans.stage_inherit', 'in_house' => 'plans.stage_in_house', 'third_party' => 'plans.stage_third_party'] as $stageValue => $stageKey): ?><option value="<?= e($stageValue) ?>" <?= ((string)$fieldValue('production_by', $row['production_by'] ?? '') === $stageValue) ? 'selected' : '' ?>><?= e(t($stageKey)) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('plans.stage_processing')) ?></label><select class="u-style-81a7ab4e7d" name="processing_by"><?php foreach (['' => 'plans.stage_inherit', 'in_house' => 'plans.stage_in_house', 'third_party' => 'plans.stage_third_party'] as $stageValue => $stageKey): ?><option value="<?= e($stageValue) ?>" <?= ((string)$fieldValue('processing_by', $row['processing_by'] ?? '') === $stageValue) ? 'selected' : '' ?>><?= e(t($stageKey)) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('plans.stage_dispatch')) ?></label><select class="u-style-81a7ab4e7d" name="dispatch_by"><?php foreach (['' => 'plans.stage_inherit', 'in_house' => 'plans.stage_in_house', 'third_party' => 'plans.stage_third_party'] as $stageValue => $stageKey): ?><option value="<?= e($stageValue) ?>" <?= ((string)$fieldValue('dispatch_by', $row['dispatch_by'] ?? '') === $stageValue) ? 'selected' : '' ?>><?= e(t($stageKey)) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('common.part')) ?> *</label><select class="u-style-81a7ab4e7d" name="product_id" required><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= ($selectedProductId === (int)$p['id']) ? 'selected' : '' ?>><?= e((string)$p['parts_name']) ?> (<?= e((string)$p['parts_number']) ?>)</option><?php endforeach; ?></select></div>
<div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.planned_qty_required')) ?> *</label><input class="input" type="number" step="0.01" name="planned_qty" required value="<?= e($fieldValue('planned_qty', $row['planned_qty'])) ?>"></div>
<div class="u-style-f09611ef0f"><label class="muted u-style-98847c28df"><?= e(t('common.sequence')) ?></label><input class="input" type="number" name="sequence_no" value="<?= e($fieldValue('sequence_no', $row['sequence_no'])) ?>"></div>
<div class="u-style-ead6a4fcdb"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.runtime')) ?></label><input class="input" type="number" step="0.01" name="runtime" value="<?= e($fieldValue('runtime', $row['runtime'] ?? '')) ?>"></div>
<div class="u-style-a17b2f9a1e"><label class="muted u-style-98847c28df"><?= e(t('common.status')) ?></label><select class="u-style-81a7ab4e7d" name="status"><?php foreach ($statusOptions as $opt): ?><option value="<?= e($opt) ?>" <?= ((string)$row['status'] === $opt) ? 'selected' : '' ?>><?= e((string)($statusLabelMap[$opt] ?? $opt)) ?></option><?php endforeach; ?></select></div>
<div class="u-style-4ad81db508"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.plan_type')) ?></label><input class="input" name="plan_type" value="<?= e($fieldValue('plan_type', $row['plan_type'])) ?>"></div>
<div class="u-style-a17b2f9a1e"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.reference_doctype')) ?></label><input class="input" name="reference_doctype" value="<?= e($fieldValue('reference_doctype', $row['reference_doctype'] ?? '')) ?>"></div>
<div class="u-style-a17b2f9a1e"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.reference_name')) ?></label><input class="input" name="reference_name" value="<?= e($fieldValue('reference_name', $row['reference_name'] ?? '')) ?>"></div>
<div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('common.coverage')) ?> %</label><input class="input" type="number" step="0.01" name="coverage_pct" value="<?= e((string)$row['coverage_pct']) ?>"></div>
<div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('common.shortage')) ?> <?= e(t('common.qty')) ?></label><input class="input" type="number" step="0.01" name="shortage_qty" value="<?= e((string)$row['shortage_qty']) ?>"></div>
<div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.auto_created')) ?></label><select name="auto_created"><option value="0" <?= ((int)$row['auto_created'] === 0) ? 'selected' : '' ?>><?= e(t('module.production_plans.no')) ?></option><option value="1" <?= ((int)$row['auto_created'] === 1) ? 'selected' : '' ?>><?= e(t('module.production_plans.yes')) ?></option></select></div>
<div class="u-style-9405df25bc"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.added_by')) ?></label><input class="input" name="added_by" value="<?= e((string)($row['added_by'] ?? '')) ?>" <?= $canEditAddedBy ? '' : 'readonly' ?>></div>
<div class="u-style-4ca11fcb42"><label class="muted u-style-98847c28df"><?= e(t('notes')) ?></label><textarea name="notes"><?= e($fieldValue('notes', $row['notes'] ?? '')) ?></textarea></div>
<div class="row u-style-0466783d98"><button class="btn ok" type="submit" <?= $readOnlyAll ? 'disabled' : '' ?>><?= e(t('module.production_plans.update')) ?></button><a class="btn" href="/apps/manufacturing/production-plans"><?= e(t('common.cancel')) ?></a></div>
</fieldset></form></div>
<?php if (!empty($approvalEvents)): ?><div class="card"><h3 class="u-style-d462248a40"><?= e(t('module.production_plans.governance_history')) ?></h3><div class="table-wrap"><table><thead><tr><th><?= e(t('module.production_plans.when')) ?></th><th><?= e(t('module.production_plans.action')) ?></th><th><?= e(t('module.production_plans.approval')) ?></th><th><?= e(t('module.production_plans.lock')) ?></th><th><?= e(t('common.reason')) ?></th><th><?= e(t('common.notes')) ?></th><th><?= e(t('module.production_plans.actor')) ?></th></tr></thead><tbody><?php foreach ($approvalEvents as $event): ?><tr><td><?= e((string)($event['acted_at'] ?? '')) ?></td><td><?= e((string)($event['action_name'] ?? '')) ?></td><td><?= e((string)($event['previous_approval_status'] ?? '-')) ?> -> <?= e((string)($event['new_approval_status'] ?? '-')) ?></td><td><?= ((int)($event['previous_locked_state'] ?? 0) === 1 ? e(t('module.production_plans.locked')) : e(t('module.production_plans.unlocked'))) ?> -> <?= ((int)($event['new_locked_state'] ?? 0) === 1 ? e(t('module.production_plans.locked')) : e(t('module.production_plans.unlocked'))) ?></td><td><?= e((string)($event['reason_text'] ?? '')) ?></td><td><?= e((string)($event['note_text'] ?? '')) ?></td><td><?= e((string)($event['actor_email'] ?? t('module.production_plans.system'))) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php if (!empty($activityTimeline)): ?><div class="card"><h3 class="u-style-d462248a40"><?= e(t('module.production_plans.activity_timeline')) ?></h3><div class="table-wrap"><table><thead><tr><th><?= e(t('module.production_plans.when')) ?></th><th><?= e(t('module.production_plans.action')) ?></th><th><?= e(t('module.production_plans.type')) ?></th><th><?= e(t('module.production_plans.state')) ?></th><th><?= e(t('module.production_plans.reason_or_note')) ?></th><th><?= e(t('module.production_plans.changes')) ?></th><th><?= e(t('module.production_plans.actor')) ?></th></tr></thead><tbody><?php foreach ($activityTimeline as $event): ?><tr><td><?= e((string)($event['created_at'] ?? '')) ?></td><td><?= e((string)($event['action_name'] ?? '')) ?></td><td><?= e((string)($event['event_type'] ?? '')) ?></td><td><?= e((string)($event['old_state'] ?? '-')) ?> -> <?= e((string)($event['new_state'] ?? '-')) ?></td><td><?= e(trim((string)($event['reason_text'] ?? '')) !== '' ? (string)$event['reason_text'] : (string)($event['note_text'] ?? '')) ?></td><td><?php $diff = is_array($event['diff'] ?? null) ? $event['diff'] : []; ?><?php if (!empty($diff)): ?><?php $items = [];
    foreach ($diff as $d) {
        $items[] = (string)($d['field'] ?? '') . ': ' . (string)($d['old'] ?? '-') . ' -> ' . (string)($d['new'] ?? '-');
    } ?><?= e(implode(' | ', $items)) ?><?php else: ?>-<?php endif; ?></td><td><?= e((string)($event['actor_label'] ?? t('module.production_plans.system'))) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<script>
(function () {
  var sel = document.querySelector('select[name="production_by"]');
  if (!sel) { return; }
  var marker = sel.form ? sel.form.querySelector('[data-machine-required]') : document.querySelector('[data-machine-required]');
  if (!marker) { return; }
  var sync = function () { marker.style.display = sel.value === 'third_party' ? 'none' : ''; };
  sel.addEventListener('change', sync);
  sync();
}());
</script>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
