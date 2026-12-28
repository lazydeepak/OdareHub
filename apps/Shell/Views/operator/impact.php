<?php
// Operator Layer View: impact (unified read-only emergency disruption analysis)
// All composer scope variables available via include.
?>
<?php
    $_impSubUser = htmlspecialchars(rawurlencode((string)($data['username'] ?? '')));
    $imp = (array)($data['impact_focus'] ?? []);
    $impResult = is_array($imp['result'] ?? null) ? (array)$imp['result'] : [];
    $impOptions = is_array($imp['options'] ?? null) ? (array)$imp['options'] : [];
    $impType = (string)($imp['resource_type'] ?? '');
    $impId = (int)($imp['resource_id'] ?? 0);
    $impError = (string)($imp['error'] ?? '');
    $impPlans = (array)($impResult['plans'] ?? []);
    $impTotals = is_array($impResult['totals'] ?? null) ? (array)$impResult['totals'] : [];
    $impMachinesInvolved = (array)($impResult['machines'] ?? []);
    $impMoldsInvolved = (array)($impResult['molds'] ?? []);
    $impMaterials = (array)($impResult['materials'] ?? []);
    $impAlternatives = is_array($impResult['alternatives'] ?? null) ? (array)$impResult['alternatives'] : [];
    $impMachineLabels = [];
    foreach ((array)($impOptions['machines'] ?? []) as $impOption) {
        if (is_array($impOption)) {
            $impMachineLabels[(int)($impOption['id'] ?? 0)] = trim((string)($impOption['machine_no'] ?? '') . ' - ' . trim((string)($impOption['machine_name'] ?? '')));
        }
    }
    foreach ($impMachinesInvolved as $impInvolved) {
        if (is_array($impInvolved) && (int)($impInvolved['machine_id'] ?? 0) > 0) {
            $impMachineLabels[(int)$impInvolved['machine_id']] = trim((string)($impInvolved['machine_no'] ?? '') . ' - ' . trim((string)($impInvolved['machine_name'] ?? '')));
        }
    }
    $impMoldLabels = [];
    foreach ((array)($impOptions['molds'] ?? []) as $impOption) {
        if (is_array($impOption)) {
            $impMoldLabels[(int)($impOption['id'] ?? 0)] = trim((string)($impOption['mold_code'] ?? '') . ' - ' . trim((string)($impOption['mold_name'] ?? '')));
        }
    }
    foreach ($impMoldsInvolved as $impInvolved) {
        if (is_array($impInvolved) && (int)($impInvolved['mold_id'] ?? 0) > 0) {
            $impMoldLabels[(int)$impInvolved['mold_id']] = trim((string)($impInvolved['mold_code'] ?? '') . ' - ' . trim((string)($impInvolved['mold_name'] ?? '')));
        }
    }
?>
                    <nav class="operator-subnav" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.subnav.label', 'Production sections')); ?>">
                        <a class="operator-subnav-item" href="/u/<?php echo $_impSubUser; ?>/production"><?php echo htmlspecialchars($this->tr('operator.production.subnav.production', 'Production')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_impSubUser; ?>/parts"><?php echo htmlspecialchars($this->tr('operator.production.subnav.parts', 'Parts')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_impSubUser; ?>/orders"><?php echo htmlspecialchars($this->tr('operator.production.subnav.orders', 'Orders')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_impSubUser; ?>/demand"><?php echo htmlspecialchars($this->tr('operator.production.subnav.demand', 'Demand')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_impSubUser; ?>/coverage"><?php echo htmlspecialchars($this->tr('operator.production.subnav.coverage', 'Coverage')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_impSubUser; ?>/machines"><?php echo htmlspecialchars($this->tr('operator.production.subnav.machines', 'Machines')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_impSubUser; ?>/materials"><?php echo htmlspecialchars($this->tr('operator.production.subnav.materials', 'Materials')); ?></a>
                    </nav>
<section class="coverage-focus-section" aria-label="<?php echo htmlspecialchars($this->tr('operator.impact.title', 'Emergency impact analysis')); ?>">
                    <div class="coverage-focus-header">
                        <div class="ui-block">
                            <h2 class="surface-title"><?php echo htmlspecialchars($this->tr('operator.impact.title', 'Emergency impact analysis')); ?></h2>
                            <p class="recent-focus-subtitle"><?php echo htmlspecialchars($this->tr('operator.impact.intro', 'Select a disrupted machine, material or mold to see connected production effects. Analysis is read-only — nothing is reassigned, rescheduled or dispatched automatically.')); ?></p>
                        </div>
                    </div>
                    <div class="coverage-orders-section">
                        <form method="get" action="/u/<?php echo $_impSubUser; ?>/impact" class="operator-filter-form">
                            <input type="hidden" name="type" value="machine">
                            <label>
                                <span><?php echo htmlspecialchars($this->tr('machine', 'Machine')); ?></span>
                                <select name="id">
                                    <option value="0"><?php echo htmlspecialchars($this->tr('operator.impact.select_machine', 'Select a machine')); ?></option>
                                    <?php foreach ((array)($impOptions['machines'] ?? []) as $impOption): ?>
                                        <?php if (!is_array($impOption)) { continue; } ?>
                                        <option value="<?php echo (int)($impOption['id'] ?? 0); ?>"<?php echo $impType === 'machine' && $impId === (int)($impOption['id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($impOption['machine_no'] ?? '') . ' - ' . trim((string)($impOption['machine_name'] ?? '')))); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit" class="btn-sm"><?php echo htmlspecialchars($this->tr('operator.impact.view', 'View impact')); ?></button>
                        </form>
                        <form method="get" action="/u/<?php echo $_impSubUser; ?>/impact" class="operator-filter-form">
                            <input type="hidden" name="type" value="material">
                            <label>
                                <span><?php echo htmlspecialchars($this->tr('operator.materials.col.material', 'Material')); ?></span>
                                <select name="id">
                                    <option value="0"><?php echo htmlspecialchars($this->tr('operator.impact.select_material', 'Select a material')); ?></option>
                                    <?php foreach ((array)($impOptions['materials'] ?? []) as $impOption): ?>
                                        <?php if (!is_array($impOption)) { continue; } ?>
                                        <option value="<?php echo (int)($impOption['id'] ?? 0); ?>"<?php echo $impType === 'material' && $impId === (int)($impOption['id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($impOption['name'] ?? '') . ' (' . trim((string)($impOption['code'] ?? '')) . ')')); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit" class="btn-sm"><?php echo htmlspecialchars($this->tr('operator.impact.view', 'View impact')); ?></button>
                        </form>
                        <form method="get" action="/u/<?php echo $_impSubUser; ?>/impact" class="operator-filter-form">
                            <input type="hidden" name="type" value="mold">
                            <label>
                                <span><?php echo htmlspecialchars($this->tr('operator.impact.mold', 'Mold')); ?></span>
                                <select name="id">
                                    <option value="0"><?php echo htmlspecialchars($this->tr('operator.impact.select_mold', 'Select a mold')); ?></option>
                                    <?php foreach ((array)($impOptions['molds'] ?? []) as $impOption): ?>
                                        <?php if (!is_array($impOption)) { continue; } ?>
                                        <option value="<?php echo (int)($impOption['id'] ?? 0); ?>"<?php echo $impType === 'mold' && $impId === (int)($impOption['id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($impOption['mold_code'] ?? '') . ' - ' . trim((string)($impOption['mold_name'] ?? '')))); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit" class="btn-sm"><?php echo htmlspecialchars($this->tr('operator.impact.view', 'View impact')); ?></button>
                        </form>
                    </div>
                    <?php if ($impError !== '' && ($imp['state'] ?? '') === 'unavailable'): ?>
                        <p class="coverage-focus-error"><?php echo htmlspecialchars($this->tr($impError, 'Unable to load this data right now.')); ?></p>
                    <?php elseif (($imp['state'] ?? '') === 'available'): ?>
                    <div class="surface-card">
                        <strong>⚠️ <?php echo htmlspecialchars($this->tr('operator.impact.title', 'Emergency impact analysis')); ?></strong>
                        <p class="u-muted-compact">
                            <?php echo htmlspecialchars($this->tr('operator.impact.affected', 'Affected plans')); ?>: <span class="coverage-kpi-value"><?php echo (int)($impTotals['affected_count'] ?? count($impPlans)); ?></span>
                            · <?php echo htmlspecialchars($this->tr('operator.impact.qty_at_risk', 'Quantity at risk')); ?>: <?php echo number_format((float)($impTotals['remaining_qty'] ?? 0), 2); ?>
                            · <?php echo htmlspecialchars($this->tr('operator.qc.col.pending_qty', 'Pending')); ?> QC: <?php echo ($impTotals['pending_qc_qty'] ?? null) === null ? '-' : number_format((float)$impTotals['pending_qc_qty'], 2); ?>
                        </p>
                        <?php if (($impResult['selections'] ?? []) !== []): ?>
                        <p class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.impact.sources', 'Disruption sources')); ?>:</strong>
                            <?php foreach ((array)$impResult['selections'] as $impSelection): ?><?php if (is_array($impSelection)): ?><?php echo htmlspecialchars(trim((string)($impSelection['label'] ?? '')) . ' · ' . (int)($impSelection['affected_count'] ?? 0) . ' · ' . number_format((float)($impSelection['remaining_qty'] ?? 0), 2)); ?><br><?php endif; ?><?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                        <?php if ($impPlans !== []): ?>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.impact.plan', 'Plan')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.materials.col.material', 'Material')); ?></th><th><?php echo htmlspecialchars($this->tr('machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.impact.mold', 'Mold')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan_date', 'Plan Date')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.impact.remaining', 'Remaining')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.pending_qty', 'Pending')); ?> QC</th><th><?php echo htmlspecialchars($this->tr('operator.impact.downstream', 'Downstream')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.impact.window', 'Window')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.impact.disrupted_by', 'Disrupted by')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach ($impPlans as $impPlan): ?>
                                    <?php if (!is_array($impPlan)) { continue; } ?>
                                    <tr>
                                        <td>#<?php echo (int)($impPlan['id'] ?? 0); ?></td>
                                        <td><a href="/u/<?php echo $_impSubUser; ?>/parts/detail?part_id=<?php echo (int)($impPlan['product_id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($impPlan['product_name'] ?? '-')) . ' (' . trim((string)($impPlan['product_number'] ?? '-')) . ')'); ?></a></td>
                                        <td><?php echo htmlspecialchars((string)($impMachineLabels[(int)($impPlan['machine_id'] ?? 0)] ?? '-')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($impMoldLabels[(int)($impPlan['mold_id'] ?? 0)] ?? '-')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($impPlan['date'] ?? '-')); ?></td>
                                        <td class="num"><?php echo number_format((float)($impPlan['remaining_qty'] ?? 0), 2); ?></td>
                                        <td class="num"><?php echo ($impPlan['pending_qc_qty'] ?? null) === null ? '-' : number_format((float)$impPlan['pending_qc_qty'], 2); ?></td>
                                        <td>
                                            <?php $impDownstream = is_array($impPlan['downstream'] ?? null) ? (array)$impPlan['downstream'] : []; ?>
                                            <?php echo htmlspecialchars($this->tr('operator.impact.qc_checked', 'QC checked')); ?>: <?php echo ($impPlan['checked_qty'] ?? null) === null ? '-' : number_format((float)$impPlan['checked_qty'], 2); ?> · <?php echo htmlspecialchars($this->tr('operator.impact.qc_failed', 'QC failed')); ?>: <?php echo ($impPlan['fail_qty'] ?? null) === null ? '-' : number_format((float)$impPlan['fail_qty'], 2); ?> · <?php echo htmlspecialchars($this->tr('operator.impact.qc_open_entries', 'QC open entries')); ?>: <?php echo ($impPlan['pending_qc_entries'] ?? null) === null ? '-' : (int)$impPlan['pending_qc_entries']; ?><br>
                                            <?php echo htmlspecialchars($this->tr('operator.impact.dispatch_recorded', 'Dispatch recorded')); ?>: <?php echo (($impDownstream['dispatch'] ?? null) === null) ? '-' : ((int)(($impDownstream['dispatch'] ?? [])['count'] ?? 0) . ' · ' . number_format((float)(($impDownstream['dispatch'] ?? [])['qty'] ?? 0), 2)); ?><br>
                                            <?php echo htmlspecialchars($this->tr('operator.impact.orders_at_risk', 'Orders at risk')); ?>: <?php echo (($impDownstream['orders'] ?? null) === null) ? '-' : ((int)(($impDownstream['orders'] ?? [])['count'] ?? 0) . ' · ' . number_format((float)(($impDownstream['orders'] ?? [])['shortage_qty'] ?? 0), 2)); ?><br>
                                            <?php if (($impDownstream['assembly']['state'] ?? '') === 'confirmed'): ?><?php echo htmlspecialchars($this->tr('operator.impact.assembly_linked', 'Assembly linked')); ?>: <?php echo (int)(($impDownstream['assembly'] ?? [])['entries'] ?? 0); ?> · <?php echo htmlspecialchars($this->tr('operator.impact.qc_completed_short', 'completed')); ?> <?php echo number_format((float)(($impDownstream['assembly'] ?? [])['completed_qty'] ?? 0), 2); ?><?php else: ?><?php echo htmlspecialchars($this->tr('operator.impact.assembly_unknown', 'Assembly link unknown')); ?><?php endif; ?><br>
                                            <?php if (($impDownstream['people']['state'] ?? '') === 'recorded'): ?><?php echo htmlspecialchars($this->tr('operator.impact.people_recorded', 'Recorded assignments')); ?>: <?php echo (int)(($impDownstream['people'] ?? [])['count'] ?? 0); ?><?php elseif (($impDownstream['people']['state'] ?? '') === 'none_recorded'): ?><?php echo htmlspecialchars($this->tr('operator.impact.people_none', 'No recorded assignments')); ?><?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars((string)($impPlan['status'] ?? '-')); ?></td>
                                        <td>
                                            <?php $impPlanWindow = is_array($impPlan['window'] ?? null) ? (array)$impPlan['window'] : []; ?>
                                            <?php echo htmlspecialchars((string)($impPlanWindow['start'] ?? ($impPlan['date'] ?? '-'))); ?><?php if (($impPlanWindow['runtime_hours'] ?? null) !== null): ?> · <?php echo number_format((float)$impPlanWindow['runtime_hours'], 2); ?>h<?php endif; ?>
                                            <?php if (($impPlanWindow['interventions_state'] ?? '') === 'confirmed_overlap'): ?><br>⚠ <?php echo count((array)($impPlanWindow['interventions'] ?? [])); ?> <?php echo htmlspecialchars($this->tr('operator.impact.interventions', 'intervention overlaps')); ?>: <?php echo htmlspecialchars(implode(', ', array_map(static fn ($r): string => trim((string)($r['reason_code'] ?? '')), array_filter((array)($impPlanWindow['interventions'] ?? []), 'is_array')))); ?>
                                            <?php elseif (($impPlanWindow['interventions_state'] ?? '') === 'none_recorded'): ?><br><?php echo htmlspecialchars($this->tr('operator.impact.no_interventions', 'no intervention overlap recorded')); ?>
                                            <?php else: ?><br><?php echo htmlspecialchars($this->tr('operator.impact.window_unknown', 'Timing evidence unknown')); ?><?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars(implode(', ', array_map('strval', (array)($impPlan['disrupted_by'] ?? [])))); ?></td>
                                        <td><a href="/u/<?php echo $_impSubUser; ?>/production?production_plan_id=<?php echo (int)($impPlan['id'] ?? 0); ?>#productionPlanningPanel"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.impact.none', 'No active plans are affected by this resource.')); ?></p>
                        <?php endif; ?>
                        <?php if ($impMachinesInvolved !== []): ?>
                        <p class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.impact.machines_involved', 'Machines involved')); ?>:</strong>
                            <?php foreach ($impMachinesInvolved as $impInvolved): ?><?php if (is_array($impInvolved)): ?><?php echo htmlspecialchars(trim((string)($impInvolved['machine_no'] ?? '') . ' - ' . trim((string)($impInvolved['machine_name'] ?? ''))) . ' · ' . (int)($impInvolved['plan_count'] ?? 0) . ' · ' . number_format((float)($impInvolved['remaining_qty'] ?? 0), 2)); ?><br><?php endif; ?><?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                        <?php if ($impMoldsInvolved !== []): ?>
                        <p class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.impact.molds_involved', 'Molds involved')); ?>:</strong>
                            <?php foreach ($impMoldsInvolved as $impInvolved): ?><?php if (is_array($impInvolved)): ?><?php echo htmlspecialchars(trim((string)($impInvolved['mold_code'] ?? '') . ' - ' . trim((string)($impInvolved['mold_name'] ?? ''))) . ' · ' . (int)($impInvolved['plan_count'] ?? 0) . ' · ' . number_format((float)($impInvolved['remaining_qty'] ?? 0), 2)); ?><br><?php endif; ?><?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                        <?php if ($impMaterials !== []): ?>
                        <p class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.impact.materials_exposure', 'Materials exposure')); ?>:</strong>
                            <?php foreach ($impMaterials as $impMaterial): ?><?php if (is_array($impMaterial)): ?><a href="/u/<?php echo $_impSubUser; ?>/materials?material_id=<?php echo (int)($impMaterial['material_id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($impMaterial['name'] ?? '-')) . ' (' . trim((string)($impMaterial['code'] ?? '')) . ')'); ?></a>: <?php echo number_format((float)($impMaterial['required_qty'] ?? 0), 2); ?> <?php echo htmlspecialchars((string)($impMaterial['unit'] ?? '')); ?> · <?php echo htmlspecialchars($this->tr('operator.materials.col.on_hand', 'On Hand')); ?> <?php echo ($impMaterial['on_hand_qty'] ?? null) === null ? '-' : number_format((float)$impMaterial['on_hand_qty'], 2); ?><?php if (($impMaterial['shortfall_qty'] ?? null) !== null && (float)$impMaterial['shortfall_qty'] > 0): ?> · <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.impact.shortfall', 'Shortfall')); ?> <?php echo number_format((float)$impMaterial['shortfall_qty'], 2); ?></span><?php endif; ?><br><?php endif; ?><?php endforeach; ?>
                        </p>
                        <?php endif; ?>
                        <?php if (($impAlternatives['state'] ?? '') === 'assessed'): ?>
                        <p class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.impact.alternatives', 'Alternative machines')); ?>:</strong> <?php echo htmlspecialchars($this->tr('operator.impact.assessed_note', 'Technical compatibility only — availability and schedule feasibility are not assessed.')); ?></p>
                        <?php foreach ((array)($impAlternatives['machines'] ?? []) as $impAlt): ?>
                        <?php if (!is_array($impAlt)) { continue; } ?>
                        <p class="u-muted-compact">#<?php echo (int)($impAlt['rank'] ?? 0); ?> <?php echo htmlspecialchars(trim((string)($impAlt['machine_no'] ?? '') . ' - ' . trim((string)($impAlt['machine_name'] ?? '')))); ?> · <?php echo htmlspecialchars($this->tr('operator.impact.class.' . (string)($impAlt['classification'] ?? 'unresolved'), (string)($impAlt['classification'] ?? 'unresolved'))); ?><?php echo !empty($impAlt['eligible']) ? ' · ' . htmlspecialchars($this->tr('operator.impact.eligible', 'product-eligible')) : ''; ?></p>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.impact.unknown', 'People absence and alternative feasibility cannot be determined from current evidence (compatibility and authorization re-evaluation required).')); ?></p>
                    </div>
                    <?php elseif (($imp['state'] ?? '') === 'none'): ?>
                        <p class="coverage-focus-empty"><?php echo htmlspecialchars($this->tr('operator.impact.select_prompt', 'Choose a resource above to see its connected impact.')); ?></p>
                    <?php endif; ?>
                </section>
