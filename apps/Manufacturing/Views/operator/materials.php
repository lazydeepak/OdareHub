<?php
// Operator Layer View: materials
// All composer scope variables available via include.
?>
<?php
                    $mat = (array)($data['materials_focus'] ?? []);
                    $matKpi = (array)($mat['kpi'] ?? []);
                    $matLowStock = (array)($mat['low_stock'] ?? []);
                    $matOpenOrders = (array)($mat['open_orders'] ?? []);
                    $matCritical = (array)($mat['critical_shortage'] ?? []);
                    $matEmpty = (bool)($mat['empty'] ?? true);
                    $matError = (string)($mat['error'] ?? '');
                    $matDisruption = is_array($mat['disruption'] ?? null) ? (array)$mat['disruption'] : [];
?>
<?php $_matSubUser = htmlspecialchars(rawurlencode((string)($data['username'] ?? ''))); ?>
<nav class="operator-subnav" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.subnav.label', 'Production sections')); ?>">
    <a class="operator-subnav-item" href="/u/<?php echo $_matSubUser; ?>/production"><?php echo htmlspecialchars($this->tr('operator.production.subnav.production', 'Production')); ?></a>
    <a class="operator-subnav-item" href="/u/<?php echo $_matSubUser; ?>/parts"><?php echo htmlspecialchars($this->tr('operator.production.subnav.parts', 'Parts')); ?></a>
    <a class="operator-subnav-item" href="/u/<?php echo $_matSubUser; ?>/orders"><?php echo htmlspecialchars($this->tr('operator.production.subnav.orders', 'Orders')); ?></a>
    <a class="operator-subnav-item" href="/u/<?php echo $_matSubUser; ?>/demand"><?php echo htmlspecialchars($this->tr('operator.production.subnav.demand', 'Demand')); ?></a>
    <a class="operator-subnav-item" href="/u/<?php echo $_matSubUser; ?>/coverage"><?php echo htmlspecialchars($this->tr('operator.production.subnav.coverage', 'Coverage')); ?></a>
    <a class="operator-subnav-item" href="/u/<?php echo $_matSubUser; ?>/machines"><?php echo htmlspecialchars($this->tr('operator.production.subnav.machines', 'Machines')); ?></a>
    <a class="operator-subnav-item operator-subnav-item--active" href="/u/<?php echo $_matSubUser; ?>/materials" aria-current="page"><?php echo htmlspecialchars($this->tr('operator.production.subnav.materials', 'Materials')); ?></a>
</nav>
<section class="coverage-focus-section" aria-label="<?php echo htmlspecialchars($this->tr('operator.materials.page_title', 'Materials')); ?>">
                    <div class="coverage-focus-header">
                        <h2 class="surface-title"><?php echo htmlspecialchars($this->tr('operator.materials.page_title', 'Materials')); ?></h2>
                    </div>
                    <?php if ($matError !== ''): ?><p class="coverage-focus-error"><?php echo htmlspecialchars($this->tr($matError, 'Unable to load this data right now.')); ?></p><?php endif; ?>
                    <?php if ($matEmpty && $matError === ''): ?>
                        <p class="coverage-focus-empty"><?php echo htmlspecialchars($this->tr('operator.materials.empty', 'No materials found.')); ?></p>
                    <?php else: ?>
                    <div class="coverage-kpi-strip">
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.materials.kpi.total', 'Total Materials')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($matKpi['total_materials'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($matKpi['low_stock_count'] ?? 0) > 0 ? ' coverage-kpi-card--warn' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.materials.kpi.low_stock', 'Low Stock')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($matKpi['low_stock_count'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($matKpi['zero_stock_count'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.materials.kpi.zero_stock', 'Zero Stock')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($matKpi['zero_stock_count'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($matKpi['critical_shortage'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.materials.kpi.critical', 'Critical Shortage')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($matKpi['critical_shortage'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.materials.kpi.open_orders', 'Open Orders')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($matKpi['open_orders_count'] ?? 0); ?></span>
                        </div>
                    </div>
                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.materials.global_pool_note', 'Quantities are global pool values shared across organizations for this material.')); ?></p>
                    <?php if (($matDisruption['state'] ?? '') === 'available'): ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.material_title', 'If this material becomes unavailable')); ?> <span class="badge badge--warn"><?php echo (int)(($matDisruption['totals'] ?? [])['affected_count'] ?? 0); ?></span></h3>
                        <p class="u-muted-compact"><?php echo htmlspecialchars(trim((string)(($matDisruption['material'] ?? [])['name'] ?? '')) . ' (' . trim((string)(($matDisruption['material'] ?? [])['code'] ?? '')) . ')'); ?> · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.material_intro', 'Active plans consuming this material, with required quantities for their remaining work. Nothing is reassigned automatically.')); ?></p>
                        <p class="u-muted-compact"><a href="/u/<?php echo $_matSubUser; ?>/impact?type=material&id=<?php echo (int)(($matDisruption['material'] ?? [])['id'] ?? 0); ?>"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.view_material', 'View material impact')); ?></a></p>
                        <p class="u-muted-compact">
                            <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.total_required', 'Total required')); ?>: <?php echo number_format((float)(($matDisruption['totals'] ?? [])['required_qty'] ?? 0), 2); ?> <?php echo htmlspecialchars((string)(($matDisruption['material'] ?? [])['unit'] ?? '')); ?>
                            · <?php echo htmlspecialchars($this->tr('operator.materials.col.on_hand', 'On Hand')); ?>: <?php echo (($matDisruption['totals'] ?? [])['on_hand_qty'] ?? null) === null ? '-' : number_format((float)(($matDisruption['totals'] ?? [])['on_hand_qty'] ?? 0), 2); ?>
                            <?php if ((($matDisruption['totals'] ?? [])['shortfall_qty'] ?? null) !== null && (float)(($matDisruption['totals'] ?? [])['shortfall_qty'] ?? 0) > 0): ?> · <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.shortfall', 'Shortfall')); ?> <?php echo number_format((float)(($matDisruption['totals'] ?? [])['shortfall_qty'] ?? 0), 2); ?></span><?php endif; ?>
                        </p>
                        <?php if ((array)($matDisruption['plans'] ?? []) !== []): ?>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan', 'Plan')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.materials.col.material', 'Material')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan_date', 'Plan Date')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.production.planning.remaining', 'Remaining')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.required', 'Required')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach ((array)$matDisruption['plans'] as $matPlan): ?>
                                    <?php if (!is_array($matPlan)) { continue; } ?>
                                    <tr>
                                        <td>#<?php echo (int)($matPlan['id'] ?? 0); ?></td>
                                        <td><a href="/u/<?php echo $_matSubUser; ?>/parts/detail?part_id=<?php echo (int)($matPlan['product_id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($matPlan['product_name'] ?? '-')) . ' (' . trim((string)($matPlan['product_number'] ?? '-')) . ')'); ?></a></td>
                                        <td><?php echo htmlspecialchars((string)($matPlan['date'] ?? '-')); ?></td>
                                        <td class="num"><?php echo number_format((float)($matPlan['remaining_qty'] ?? 0), 2); ?></td>
                                        <td class="num"><?php echo number_format((float)($matPlan['required_qty'] ?? 0), 2); ?> <?php echo htmlspecialchars((string)(($matDisruption['material'] ?? [])['unit'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars((string)($matPlan['status'] ?? '-')); ?></td>
                                        <td><a href="/u/<?php echo $_matSubUser; ?>/production?production_plan_id=<?php echo (int)($matPlan['id'] ?? 0); ?>#productionPlanningPanel"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a></td>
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
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.materials.critical_shortage', 'Critical Shortage')); ?> <span class="badge badge--danger"><?php echo count($matCritical); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.materials.col.material', 'Material')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.materials.col.code', 'Code')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.materials.col.on_hand', 'On Hand')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.materials.col.reserved', 'Reserved')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.materials.col.net', 'Net')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.materials.col.projected_requirement', 'Projected Requirement')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($matCritical === []): ?>
                                    <tr><td colspan="6"><?php echo htmlspecialchars($this->tr('operator.materials.critical.empty', 'No critical shortages.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach ($matCritical as $mRow): ?>
                                    <tr class="coverage-orders-row coverage-orders-row--danger"><td><a href="/u/<?php echo $_matSubUser; ?>/materials?material_id=<?php echo (int)($mRow['id'] ?? 0); ?>"><?php echo htmlspecialchars((string)($mRow['material_name'] ?? '-')); ?></a></td><td><?php echo htmlspecialchars((string)($mRow['material_code'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($mRow['on_hand_qty'] ?? 0), 2); ?></td><td class="num"><?php echo number_format((float)($mRow['reserved_qty'] ?? 0), 2); ?></td><td class="num"><?php echo number_format((float)($mRow['net_qty'] ?? 0), 2); ?></td><td class="num"><?php echo isset($mRow['projected_requirement']) && $mRow['projected_requirement'] !== null ? number_format((float)$mRow['projected_requirement'], 2) : '-'; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.materials.low_stock', 'Low Stock')); ?> <span class="badge badge--warn"><?php echo count($matLowStock); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.materials.col.material', 'Material')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.materials.col.unit', 'Unit')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.materials.col.on_hand', 'On Hand')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.materials.col.reorder', 'Reorder Point')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.materials.col.projected_requirement', 'Projected Requirement')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($matLowStock === []): ?>
                                    <tr><td colspan="5"><?php echo htmlspecialchars($this->tr('operator.materials.low_stock.empty', 'No low stock materials.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach ($matLowStock as $mRow): ?>
                                    <tr id="mat-stock-<?php echo (int)($mRow['id'] ?? 0); ?>" class="coverage-orders-row coverage-orders-row--warn"><td><a href="/u/<?php echo $_matSubUser; ?>/materials?material_id=<?php echo (int)($mRow['id'] ?? 0); ?>"><?php echo htmlspecialchars((string)($mRow['material_name'] ?? '-')); ?></a></td><td><?php echo htmlspecialchars((string)($mRow['unit'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($mRow['on_hand_qty'] ?? 0), 2); ?></td><td class="num"><?php $mReorderQty = (float)($mRow['reorder_point_qty'] ?? $mRow['reorder_point'] ?? 0); echo number_format($mReorderQty, 2); ?><?php if ($mReorderQty <= 0.0): ?> <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.materials.reorder_not_set', '(no reorder point set)')); ?></span><?php endif; ?></td><td class="num"><?php echo isset($mRow['projected_requirement']) && $mRow['projected_requirement'] !== null ? number_format((float)$mRow['projected_requirement'], 2) : '-'; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; /* !$matEmpty */ ?>
                </section>
