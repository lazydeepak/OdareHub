<?php
// Operator Layer View: machines
// All composer scope variables available via include.
?>
<?php
$_mchSubUser = htmlspecialchars(rawurlencode((string)($data['username'] ?? '')));
?>
                    <nav class="operator-subnav" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.subnav.label', 'Production sections')); ?>">
                        <a class="operator-subnav-item" href="/u/<?php echo $_mchSubUser; ?>/production"><?php echo htmlspecialchars($this->tr('operator.production.subnav.production', 'Production')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_mchSubUser; ?>/parts"><?php echo htmlspecialchars($this->tr('operator.production.subnav.parts', 'Parts')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_mchSubUser; ?>/orders"><?php echo htmlspecialchars($this->tr('operator.production.subnav.orders', 'Orders')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_mchSubUser; ?>/demand"><?php echo htmlspecialchars($this->tr('operator.production.subnav.demand', 'Demand')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_mchSubUser; ?>/coverage"><?php echo htmlspecialchars($this->tr('operator.production.subnav.coverage', 'Coverage')); ?></a>
                        <a class="operator-subnav-item operator-subnav-item--active" href="/u/<?php echo $_mchSubUser; ?>/machines" aria-current="page"><?php echo htmlspecialchars($this->tr('operator.production.subnav.machines', 'Machines')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_mchSubUser; ?>/materials"><?php echo htmlspecialchars($this->tr('operator.production.subnav.materials', 'Materials')); ?></a>
                    </nav>
                    <?php
    $mch = (array)($data['machines_focus'] ?? []);
$mchKpi = (array)($mch['kpi'] ?? []);
$mchRunNow = (array)($mch['run_now'] ?? []);
$mchDelayed = (array)($mch['delayed_jobs'] ?? []);
$mchWaitingQc = (array)($mch['waiting_qc'] ?? []);
$mchAvailability = (array)($mch['machine_availability'] ?? []);
$mchAvailabilityBadge = function (int $machineId) use ($mchAvailability): string {
    $evidence = $mchAvailability[$machineId] ?? null;
    if (!is_array($evidence)) {
        return '';
    }
    $state = (string)($evidence['state'] ?? 'unresolved');
    $labelKey = 'operator.machines.availability.' . $state;
    $labelFallback = $state === 'available' ? 'Available' : ($state === 'unavailable' ? 'Unavailable' : 'Availability unknown');
    $badgeClass = $state === 'available' ? 'badge--success' : ($state === 'unavailable' ? 'badge--danger' : 'badge--warn');
    $html = ' <span class="badge ' . $badgeClass . '">' . htmlspecialchars($this->tr($labelKey, $labelFallback)) . '</span>';
    $detailParts = [];
    if (trim((string)($evidence['reason'] ?? '')) !== '') {
        $detailParts[] = $this->tr('operator.machines.availability.reason.' . trim((string)$evidence['reason']), (string)$evidence['reason']);
    }
    if (is_array($evidence['open_intervention'] ?? null) && trim((string)($evidence['open_intervention']['reason_code'] ?? '')) !== '') {
        $detailParts[] = (string)$evidence['open_intervention']['reason_code'];
    }
    if (trim((string)($evidence['operational_state_observed_at'] ?? '')) !== '') {
        $detailParts[] = (string)$evidence['operational_state_observed_at'];
    }
    if ($detailParts !== []) {
        $html .= ' <span class="u-muted-compact">' . htmlspecialchars(implode(' · ', $detailParts)) . '</span>';
    }
    return $html;
};
$mchNextQueue = (array)($mch['next_queue'] ?? []);
$mchUnallocatedQc = $mch['unallocated_qc'] ?? null;
$mchFilters = (array)($mch['filters'] ?? []);
$mchFilterMachines = (array)($mchFilters['machines'] ?? []);
$mchFilterSections = (array)($mchFilters['sections'] ?? []);
$mchInvalidFilters = (array)($mch['invalid_filters'] ?? []);
$mchDisruption = is_array($mch['disruption'] ?? null) ? (array)$mch['disruption'] : [];
$mchSelectedMachine = (string)($mch['scope']['machine_id'] ?? '0');
$mchSelectedSection = (string)($mch['scope']['section'] ?? '');
$mchEmpty = (bool)($mch['empty'] ?? true);
$mchError = (string)($mch['error'] ?? '');
?>
<section class="coverage-focus-section" aria-label="<?php echo htmlspecialchars($this->tr('operator.machines.page_title', 'Machines')); ?>">
                     <div class="coverage-focus-header">
                         <h2 class="surface-title"><?php echo htmlspecialchars($this->tr('operator.machines.page_title', 'Machines')); ?></h2>
                     </div>
                     <form method="get" action="/u/<?php echo $_mchSubUser; ?>/machines" class="operator-filter-form" aria-label="<?php echo htmlspecialchars($this->tr('operator.machines.filter.title', 'Filter machines')); ?>">
                         <label>
                             <span><?php echo htmlspecialchars($this->tr('operator.machines.filter.machine', 'Machine')); ?></span>
                             <select name="machine_id">
                                 <option value=""><?php echo htmlspecialchars($this->tr('operator.machines.filter.all_machines', 'All machines')); ?></option>
                                 <?php foreach ($mchFilterMachines as $mchFilterMachine): ?>
                                     <?php if (!is_array($mchFilterMachine)) {
                                         continue;
                                     } ?>
                                     <?php $mchFilterMachineId = (string)(int)($mchFilterMachine['id'] ?? 0); ?>
                                     <?php if ($mchFilterMachineId === '0') {
                                         continue;
                                     } ?>
                                     <option value="<?php echo htmlspecialchars($mchFilterMachineId, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $mchSelectedMachine === $mchFilterMachineId ? ' selected' : ''; ?>><?php echo htmlspecialchars((string)($mchFilterMachine['machine_no'] ?? $mchFilterMachine['machine_name'] ?? $mchFilterMachineId)); ?></option>
                                 <?php endforeach; ?>
                             </select>
                         </label>
                         <label>
                             <span><?php echo htmlspecialchars($this->tr('operator.machines.filter.section', 'Section')); ?></span>
                             <select name="section">
                                 <option value=""><?php echo htmlspecialchars($this->tr('operator.machines.filter.all_sections', 'All sections')); ?></option>
                                 <?php foreach ($mchFilterSections as $mchFilterSection): ?>
                                     <?php $mchFilterSection = trim((string)$mchFilterSection);
                                     if ($mchFilterSection === '') {
                                         continue;
                                     } ?>
                                     <option value="<?php echo htmlspecialchars($mchFilterSection, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $mchSelectedSection === $mchFilterSection ? ' selected' : ''; ?>><?php echo htmlspecialchars($mchFilterSection); ?></option>
                                 <?php endforeach; ?>
                             </select>
                         </label>
                         <button type="submit"><?php echo htmlspecialchars($this->tr('operator.machines.filter.apply', 'Apply')); ?></button>
                         <a href="/u/<?php echo $_mchSubUser; ?>/machines"><?php echo htmlspecialchars($this->tr('operator.machines.filter.clear', 'Clear')); ?></a>
                     </form>
                     <?php if ($mchInvalidFilters !== []): ?><p class="coverage-focus-error"><?php echo htmlspecialchars($this->tr('operator.machines.filter.invalid', 'The selected machine filter is invalid. No work is shown.')); ?></p><?php endif; ?>
                     <?php if ($mchError !== ''): ?><p class="coverage-focus-error"><?php echo htmlspecialchars($mchError); ?></p><?php endif; ?>
                     <?php if ((string)($mch['setup_flash'] ?? '') !== ''): ?><p class="coverage-focus-empty"><?php echo htmlspecialchars((string)$mch['setup_flash']); ?></p><?php endif; ?>
                     <?php if ((string)($mch['setup_error'] ?? '') !== ''): ?><p class="coverage-focus-error"><?php echo htmlspecialchars((string)$mch['setup_error']); ?></p><?php endif; ?>
                     <section class="coverage-focus-section" aria-label="<?php echo htmlspecialchars($this->tr('operator.machines.setup.title', 'Mold setup')); ?>">
                         <h3><?php echo htmlspecialchars($this->tr('operator.machines.setup.title', 'Mold setup')); ?></h3>
                         <?php
                         $mchSetupMachinesSorted = $mchFilterMachines;
usort($mchSetupMachinesSorted, static function ($a, $b) use ($mchAvailability): int {
    $rank = static function ($row) use ($mchAvailability): int {
        if (!is_array($row)) {
            return 4;
        }
        $evidence = (array)($mchAvailability[(int)($row['id'] ?? 0)] ?? []);
        $intervention = is_array($evidence['open_intervention'] ?? null) ? $evidence['open_intervention'] : null;
        if ($intervention !== null && (($intervention['reason_code'] ?? '') === 'mold_change')) {
            return 0;
        }
        if ($intervention !== null) {
            return 1;
        }
        if (is_array($evidence['next_pinned_plan'] ?? null) && ($evidence['next_pinned_plan'] ?? []) !== []) {
            return 2;
        }
        return 3;
    };
    return $rank($a) <=> $rank($b);
});
?>
                         <?php foreach ($mchSetupMachinesSorted as $mchSetupMachine): ?>
                             <?php if (!is_array($mchSetupMachine)) {
                                 continue;
                             } ?>
                             <?php $mchSetupMachineId = (int)($mchSetupMachine['id'] ?? 0);
                             if ($mchSetupMachineId <= 0) {
                                 continue;
                             } ?>
                             <?php $mchSetupEvidence = is_array($mchAvailability[$mchSetupMachineId] ?? null) ? (array)$mchAvailability[$mchSetupMachineId] : []; ?>
                             <?php $mchOpenIntervention = is_array($mchSetupEvidence['open_intervention'] ?? null) ? (array)$mchSetupEvidence['open_intervention'] : []; ?>
                            <?php $mchNextPinnedPlan = is_array($mchSetupEvidence['next_pinned_plan'] ?? null) ? (array)$mchSetupEvidence['next_pinned_plan'] : []; ?>
                             <?php if (($mchOpenIntervention['reason_code'] ?? '') === 'mold_change'): ?>
                                 <form method="post" action="/u/<?php echo $_mchSubUser; ?>/machines/setup/close" class="u-inline-form">
                                     <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                     <input type="hidden" name="intervention_id" value="<?php echo (int)($mchOpenIntervention['id'] ?? 0); ?>">
                                     <span><?php echo htmlspecialchars(trim((string)($mchSetupMachine['machine_no'] ?? '') . ' ' . (string)($mchSetupMachine['machine_name'] ?? ''))); ?> — <?php echo htmlspecialchars($this->tr('operator.machines.setup.in_progress', 'Setup in progress')); ?> (<?php echo htmlspecialchars((string)($mchOpenIntervention['opened_at'] ?? '')); ?>)<?php $mchElapsedTs = strtotime((string)($mchOpenIntervention['opened_at'] ?? ''));
                                 if ($mchElapsedTs !== false && $mchElapsedTs <= time()): $mchElapsedMinutes = (int)floor((time() - $mchElapsedTs) / 60);
                                     if ($mchElapsedMinutes >= 1440): $mchElapsedText = sprintf($this->tr('operator.machines.setup.elapsed_days', '%dd %dh'), (int)floor($mchElapsedMinutes / 1440), (int)floor(($mchElapsedMinutes % 1440) / 60));
                                     elseif ($mchElapsedMinutes >= 60): $mchElapsedText = sprintf($this->tr('operator.machines.setup.elapsed_hours', '%dh %dmin'), (int)floor($mchElapsedMinutes / 60), $mchElapsedMinutes % 60);
                                     else: $mchElapsedText = sprintf($this->tr('operator.machines.setup.elapsed_minutes', '%d min'), $mchElapsedMinutes); endif; ?> · <?php echo htmlspecialchars($this->tr('operator.machines.setup.elapsed', 'Elapsed')); ?>: <?php echo htmlspecialchars($mchElapsedText); ?><?php endif; ?></span><?php if ($mchNextPinnedPlan !== []): ?> <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.machines.setup.next_pinned_plan', 'Next pinned plan')); ?>: #<?php echo (int)($mchNextPinnedPlan['id'] ?? 0); ?> <?php echo htmlspecialchars((string)($mchNextPinnedPlan['part_name'] ?? '')); ?> · <?php echo htmlspecialchars((string)($mchNextPinnedPlan['plan_date'] ?? '')); ?><?php if ((int)($mchNextPinnedPlan['mold_revision_id'] ?? 0) > 0): ?> · <?php echo htmlspecialchars(sprintf($this->tr('operator.production.plan.mold_revision', 'Mold #%d · Rev #%d'), (int)($mchNextPinnedPlan['mold_id'] ?? 0), (int)$mchNextPinnedPlan['mold_revision_id'])); ?><?php endif; ?></span><?php endif; ?>
                                     <?php if ($mchNextPinnedPlan !== [] && (int)($mchNextPinnedPlan['id'] ?? 0) > 0): ?> <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.machines.setup.complete_next_hint', 'After completion, production can start this plan; first-piece QC follows.')); ?> <a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo (int)$mchNextPinnedPlan['id']; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.setup.open_plan', 'Open plan')); ?></a></span><?php endif; ?>
                                     <button type="submit"><?php echo htmlspecialchars($this->tr('operator.machines.setup.complete', 'Complete setup')); ?></button>
                                 </form>
                             <?php elseif (($mchSetupEvidence['open_intervention'] ?? null) !== null): ?>
                                 <p class="u-muted-compact"><?php echo htmlspecialchars(trim((string)($mchSetupMachine['machine_no'] ?? '') . ' ' . (string)($mchSetupMachine['machine_name'] ?? ''))); ?> — <?php echo htmlspecialchars($this->tr('operator.machines.setup.busy', 'Machine busy')); ?><?php if (trim((string)($mchOpenIntervention['reason_code'] ?? '')) !== ''): ?> (<?php echo htmlspecialchars((string)$mchOpenIntervention['reason_code']); ?>)<?php endif; ?></p>
                             <?php elseif (($mchSetupEvidence['open_intervention'] ?? null) === null): ?>
                                 <form method="post" action="/u/<?php echo $_mchSubUser; ?>/machines/setup/open" class="u-inline-form">
                                     <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                     <input type="hidden" name="machine_id" value="<?php echo $mchSetupMachineId; ?>">
                                     <span><?php echo htmlspecialchars(trim((string)($mchSetupMachine['machine_no'] ?? '') . ' ' . (string)($mchSetupMachine['machine_name'] ?? ''))); ?></span><?php if ($mchNextPinnedPlan !== []): ?> <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.machines.setup.next_pinned_plan', 'Next pinned plan')); ?>: #<?php echo (int)($mchNextPinnedPlan['id'] ?? 0); ?> <?php echo htmlspecialchars((string)($mchNextPinnedPlan['part_name'] ?? '')); ?> · <?php echo htmlspecialchars((string)($mchNextPinnedPlan['plan_date'] ?? '')); ?><?php if ((int)($mchNextPinnedPlan['mold_revision_id'] ?? 0) > 0): ?> · <?php echo htmlspecialchars(sprintf($this->tr('operator.production.plan.mold_revision', 'Mold #%d · Rev #%d'), (int)($mchNextPinnedPlan['mold_id'] ?? 0), (int)$mchNextPinnedPlan['mold_revision_id'])); ?><?php endif; ?></span><?php endif; ?>
                                     <?php if ($mchNextPinnedPlan !== [] && (int)($mchNextPinnedPlan['id'] ?? 0) > 0): ?><a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo (int)$mchNextPinnedPlan['id']; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.setup.open_plan', 'Open plan')); ?></a><?php endif; ?>
                                     <input type="text" name="note" maxlength="255" placeholder="<?php echo htmlspecialchars($this->tr('operator.machines.setup.note', 'Setup note (optional)')); ?>">
                                     <button type="submit"><?php echo htmlspecialchars($this->tr('operator.machines.setup.start', 'Start mold setup')); ?></button>
                                 </form>
                             <?php endif; ?>
                         <?php endforeach; ?>
                     </section>
                    <?php if ($mchEmpty && $mchError === ''): ?>
                        <p class="coverage-focus-empty"><?php echo htmlspecialchars($this->tr('operator.machines.empty', 'No machine jobs found for today.')); ?></p>
                    <?php else: ?>
                    <div class="coverage-kpi-strip">
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.run_now', 'Running')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($mchKpi['run_now'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.next_queue', 'Next in Queue')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($mchKpi['next_queue'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($mchKpi['delayed_jobs'] ?? 0) > 0 ? ' coverage-kpi-card--warn' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.delayed', 'Delayed')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($mchKpi['delayed_jobs'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.waiting_qc', 'Waiting QC')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($mchKpi['waiting_qc'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.planned_qty', 'Planned Qty')); ?></span>
                            <span class="coverage-kpi-value"><?php echo is_numeric($mchKpi['planned_qty'] ?? null) ? number_format((float)$mchKpi['planned_qty']) : '-'; ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.produced_qty', 'Produced')); ?></span>
                            <span class="coverage-kpi-value"><?php echo is_numeric($mchKpi['produced_qty'] ?? null) ? number_format((float)$mchKpi['produced_qty']) : '-'; ?></span>
                        </div>
                    </div>
                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.machines.kpi_scope_note', 'Planned and Produced totals cover today only. Running shows the active plan per machine; Delayed counts past-due unfinished plans; Shift exceptions combines delayed, waiting-QC and at-risk work.')); ?></p>
                    <?php if (($mchDisruption['state'] ?? '') === 'available'): ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.machine_title', 'If this machine becomes unavailable')); ?></h3>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.intro', 'If a key resource for this plan becomes unavailable, the effects below are derived from current assignments. Nothing is reassigned automatically.')); ?></p>
                        <p class="u-muted-compact"><a href="/u/<?php echo $_mchSubUser; ?>/impact?type=machine&id=<?php echo (int)$mchSelectedMachine; ?>"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.view_machine', 'View machine impact')); ?></a></p>
                        <p class="u-muted-compact">
                            <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.affected', 'Affected plans')); ?>: <span class="coverage-kpi-value"><?php echo (int)(($mchDisruption['totals'] ?? [])['affected_count'] ?? 0); ?></span>
                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.qty_at_risk', 'Quantity at risk')); ?>: <?php echo number_format((float)(($mchDisruption['totals'] ?? [])['remaining_qty'] ?? 0), 2); ?>
                        </p>
                        <?php if ((array)($mchDisruption['plans'] ?? []) !== []): ?>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan', 'Plan')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.product', 'Product')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan_date', 'Plan Date')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.production.planning.remaining', 'Remaining')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.waiting_qc', 'Waiting QC')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach ((array)$mchDisruption['plans'] as $mchPlan): ?>
                                    <?php if (!is_array($mchPlan)) {
                                        continue;
                                    } ?>
                                    <tr>
                                        <td>#<?php echo (int)($mchPlan['id'] ?? 0); ?></td>
                                        <td><a href="/u/<?php echo $_mchSubUser; ?>/parts/detail?part_id=<?php echo (int)($mchPlan['product_id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($mchPlan['product_name'] ?? '-')) . ' (' . trim((string)($mchPlan['product_number'] ?? '-')) . ')'); ?></a></td>
                                        <td><?php echo htmlspecialchars((string)($mchPlan['date'] ?? '-')); ?></td>
                                        <td class="num"><?php echo number_format((float)($mchPlan['remaining_qty'] ?? 0), 2); ?></td>
                                        <td class="num"><?php echo ($mchPlan['pending_qc_qty'] ?? null) === null ? '-' : number_format((float)$mchPlan['pending_qc_qty'], 2); ?></td>
                                        <td><?php echo htmlspecialchars((string)($mchPlan['status'] ?? '-')); ?></td>
                                        <td><a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo (int)($mchPlan['id'] ?? 0); ?>#productionPlanningPanel"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.none', 'No other active plans share this resource.')); ?></p>
                        <?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.unknown', 'People absence and alternative feasibility cannot be determined from current evidence (compatibility and authorization re-evaluation required).')); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($mchRunNow)): ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.machines.running', 'Currently Running')); ?> <span class="badge badge--active"><?php echo count($mchRunNow); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.col.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.planned', 'Planned')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.produced', 'Produced')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach (array_slice($mchRunNow, 0, 20) as $mRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($mRow['machine_no'] ?? $mRow['machine_name'] ?? '-')); ?><?php echo $mchAvailabilityBadge((int)($mRow['machine_id'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['product_name'] ?? $mRow['parts_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($mRow['planned_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($mRow['produced_qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['status'] ?? '-')); ?></td><td><?php if ((int)($mRow['id'] ?? 0) > 0): ?><a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo (int)$mRow['id']; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.next_queue', 'Next in Queue')); ?> <span class="badge badge--active"><?php echo count($mchNextQueue); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.col.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.product', 'Product')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan_date', 'Plan Date')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.planned', 'Planned')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($mchNextQueue === []): ?>
                                    <tr><td colspan="6"><?php echo htmlspecialchars($this->tr('operator.machines.next_queue.empty', 'No upcoming production plans in queue.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($mchNextQueue, 0, 20) as $mRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($mRow['machine_no'] ?? $mRow['machine_name'] ?? '-')); ?><?php echo $mchAvailabilityBadge((int)($mRow['machine_id'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['product_name'] ?? $mRow['parts_name'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($mRow['plan_date'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($mRow['planned_qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['status'] ?? '-')); ?></td><td><?php if ((int)($mRow['id'] ?? 0) > 0): ?><a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo (int)$mRow['id']; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($mchNextQueue) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($mchNextQueue))); ?></p><?php endif; ?>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.machines.kpi.waiting_qc', 'Waiting QC')); ?> <span class="badge badge--warn"><?php echo count($mchWaitingQc); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.col.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.planned', 'Planned')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.checked', 'Checked')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.pending_qty', 'Pending')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($mchWaitingQc === []): ?>
                                    <tr><td colspan="7"><?php echo htmlspecialchars($this->tr('operator.machines.waiting_qc.empty', 'No plans awaiting inspection.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($mchWaitingQc, 0, 20) as $mRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($mRow['machine_no'] ?? $mRow['machine_name'] ?? '-')); ?><?php echo $mchAvailabilityBadge((int)($mRow['machine_id'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['product_name'] ?? $mRow['parts_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($mRow['planned_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($mRow['qc_checked_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($mRow['pending_qc_qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['status'] ?? '-')); ?></td><td><?php if ((int)($mRow['id'] ?? 0) > 0): ?><a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo (int)$mRow['id']; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($mchWaitingQc) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($mchWaitingQc))); ?></p><?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.qc.recorded_note', 'Recorded quantities include all inspection records regardless of verification or approval state; zero remaining does not mean approved.')); ?></p>
                        <?php if (is_array($mchUnallocatedQc) && (int)($mchUnallocatedQc['records'] ?? 0) > 0): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.machines.unallocated.note', 'Unallocated inspection evidence (not attributed to a specific plan or machine): %s across %d records'), number_format((float)($mchUnallocatedQc['qty'] ?? 0)), (int)$mchUnallocatedQc['records'])); ?></p><?php endif; ?>
                    </div>
                    <?php if (!empty($mchDelayed)): ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.machines.delayed', 'Delayed Jobs')); ?> <span class="badge badge--warn"><?php echo count($mchDelayed); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.col.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.product', 'Product')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan_date', 'Plan Date')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.planned', 'Planned')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.remaining', 'Remaining')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach (array_slice($mchDelayed, 0, 20) as $mRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($mRow['machine_no'] ?? $mRow['machine_name'] ?? '-')); ?><?php echo $mchAvailabilityBadge((int)($mRow['machine_id'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['product_name'] ?? $mRow['parts_name'] ?? '-')); ?></td><td><span class="mfg-plan-date-nowrap"><?php echo htmlspecialchars((string)($mRow['plan_date'] ?? '-')); ?></span></td><td class="num"><?php echo number_format((float)($mRow['planned_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($mRow['remaining_qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($mRow['status'] ?? '-')); ?></td><td><?php if ((int)($mRow['id'] ?? 0) > 0): ?><a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo (int)$mRow['id']; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php $mchExceptions = (array)($mch['shift_exceptions'] ?? []); ?>
                    <?php $mchExceptionLabels = [
                        'delayed' => $this->tr('operator.machines.exceptions.kind.delayed', 'Delayed'),
                        'waiting_qc' => $this->tr('operator.machines.exceptions.kind.waiting_qc', 'Waiting QC'),
                        'risk' => $this->tr('operator.machines.exceptions.kind.risk', 'At risk'),
                    ]; ?>
                    <?php if ($mchExceptions !== []): ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.title', 'Shift exceptions')); ?> <span class="badge badge--warn"><?php echo count($mchExceptions); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.kind', 'Exception')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.planned', 'Planned')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.machines.col.produced', 'Produced')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.pending_qty', 'Pending')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.owner', 'Responsible')); ?></th><th></th></tr></thead>
                                <tbody>
                                    <?php foreach ($mchExceptions as $mchException): ?>
                                    <?php
                                        $mchExceptionKind = (string)($mchException['kind'] ?? '');
                                        $mchExceptionMachineId = (int)($mchException['machine_id'] ?? 0);
                                        $mchExceptionPlanId = (int)($mchException['production_plan_id'] ?? 0);
                                        ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars((string)($mchExceptionLabels[$mchExceptionKind] ?? $mchExceptionKind)); ?></td>
                                        <td><?php echo htmlspecialchars((string)($mchException['machine'] ?? '-')); ?><?php echo $mchAvailabilityBadge($mchExceptionMachineId); ?></td>
                                        <td><?php echo htmlspecialchars((string)($mchException['product'] ?? '-')); ?></td>
                                        <td class="num"><?php echo number_format((float)($mchException['planned_qty'] ?? 0)); ?></td><td class="num"><?php echo is_numeric($mchException['produced_qty'] ?? null) ? number_format((float)$mchException['produced_qty']) : '-'; ?></td><td class="num"><?php echo is_numeric($mchException['pending_qc_qty'] ?? null) ? number_format((float)$mchException['pending_qc_qty']) : '-'; ?></td>
                                        <td><?php echo htmlspecialchars((string)($mchException['status'] ?? '-')); ?></td>
                                        <td><?php $mchOwnerRole = trim((string)($mchException['owner_role'] ?? ''));
                                        echo $mchOwnerRole !== '' ? htmlspecialchars($this->tr('operator.machines.exceptions.owner.' . strtolower(str_replace(' ', '_', $mchOwnerRole)), $mchOwnerRole)) : '—'; ?></td>
                                        <td><?php if ($mchExceptionPlanId > 0): ?><a href="/u/<?php echo $_mchSubUser; ?>/production?production_plan_id=<?php echo $mchExceptionPlanId; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a><?php elseif ($mchExceptionMachineId > 0): ?><a href="/u/<?php echo $_mchSubUser; ?>/machines?machine_id=<?php echo $mchExceptionMachineId; ?>"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a><?php endif; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; /* !$mchEmpty */ ?>
                </section>
