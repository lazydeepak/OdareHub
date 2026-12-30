<?php
// Operator Layer View: production
// All composer scope variables available via include.
?>
<?php $production = (array)($data['production_focus'] ?? []); ?>
                    <?php
                        $_prodSubUser = htmlspecialchars(rawurlencode((string)($data['username'] ?? '')));
                        $_prodSubActive = 'plans';
                    ?>
                    <nav class="operator-subnav" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.subnav.label', 'Production sections')); ?>">
                        <a class="operator-subnav-item operator-subnav-item--active" href="/u/<?php echo $_prodSubUser; ?>/production" aria-current="page"><?php echo htmlspecialchars($this->tr('operator.production.subnav.production', 'Production')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_prodSubUser; ?>/parts"><?php echo htmlspecialchars($this->tr('operator.production.subnav.parts', 'Parts')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_prodSubUser; ?>/orders"><?php echo htmlspecialchars($this->tr('operator.production.subnav.orders', 'Orders')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_prodSubUser; ?>/demand"><?php echo htmlspecialchars($this->tr('operator.production.subnav.demand', 'Demand')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_prodSubUser; ?>/coverage"><?php echo htmlspecialchars($this->tr('operator.production.subnav.coverage', 'Coverage')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_prodSubUser; ?>/machines"><?php echo htmlspecialchars($this->tr('operator.production.subnav.machines', 'Machines')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_prodSubUser; ?>/materials"><?php echo htmlspecialchars($this->tr('operator.production.subnav.materials', 'Materials')); ?></a>
                    </nav>
                    <?php $productionSummary = (array)($production['summary'] ?? []); ?>
                    <?php $productionCoverageRows = (array)($production['coverage_rows'] ?? []); ?>
                    <?php $productionQueueRows = (array)($production['queue_rows'] ?? []); ?>
                    <?php $productionProducts = (array)($production['products'] ?? []); ?>
                    <?php $productionMachines = (array)($production['machines'] ?? []); ?>
                    <section class="recent-focus" aria-label="<?php echo htmlspecialchars((string)($production['title'] ?? $this->tr('operator.production.title', 'Production'))); ?>">
                        <h2 class="dashboard-top-title"><?php echo htmlspecialchars((string)($production['title'] ?? $this->tr('operator.production.title', 'Production'))); ?></h2>
                        <p class="recent-focus-subtitle"><?php echo htmlspecialchars((string)($production['subtitle'] ?? $this->tr('operator.production.subtitle', 'Plans queue, coverage, and quick plan creation in one workspace.'))); ?></p>
                        <?php if (($production['flash'] ?? '') !== ''): ?><div class="flash-ok" role="status"><?php echo htmlspecialchars((string)$production['flash']); ?></div><?php endif; ?>
                        <?php if (($production['error'] ?? '') !== ''): ?><div class="flash-err" role="alert"><?php echo htmlspecialchars((string)$production['error']); ?></div><?php endif; ?>

                        <div class="coverage-kpi-strip no-print">
                            <div class="coverage-kpi-card<?php echo (int)($productionSummary['low_coverage'] ?? 0) > 0 ? ' coverage-kpi-card--warn' : ''; ?>">
                                <span class="coverage-kpi-label">📶 <?php if ((int)($productionSummary['low_coverage'] ?? 0) > 0): ?><a href="/u/<?php echo $_prodSubUser; ?>/coverage"><?php echo htmlspecialchars($this->tr('operator.production.coverage.low_count', 'Low Coverage')); ?></a><?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.coverage.low_count', 'Low Coverage')); ?><?php endif; ?></span>
                                <span class="coverage-kpi-value"><?php echo (int)($productionSummary['low_coverage'] ?? 0); ?></span>
                            </div>
                            <div class="coverage-kpi-card<?php echo (int)($productionSummary['shortage_parts'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                                <span class="coverage-kpi-label">⚠️ <?php if ((int)($productionSummary['shortage_parts'] ?? 0) > 0): ?><a href="/u/<?php echo $_prodSubUser; ?>/coverage"><?php echo htmlspecialchars($this->tr('operator.production.coverage.shortage_count', 'Shortage Parts')); ?></a><?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.coverage.shortage_count', 'Shortage Parts')); ?><?php endif; ?></span>
                                <span class="coverage-kpi-value"><?php echo (int)($productionSummary['shortage_parts'] ?? 0); ?></span>
                            </div>
                            <div class="coverage-kpi-card<?php echo (int)($productionSummary['at_risk_today'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                                <span class="coverage-kpi-label">🔥 <?php if ((int)($productionSummary['at_risk_today'] ?? 0) > 0): ?><a href="/u/<?php echo $_prodSubUser; ?>/coverage"><?php echo htmlspecialchars($this->tr('operator.production.coverage.risk_count', 'At Risk Today')); ?></a><?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.coverage.risk_count', 'At Risk Today')); ?><?php endif; ?></span>
                                <span class="coverage-kpi-value"><?php echo (int)($productionSummary['at_risk_today'] ?? 0); ?></span>
                            </div>
                            <div class="coverage-kpi-card<?php echo (int)($productionSummary['overstock_parts'] ?? 0) > 0 ? ' coverage-kpi-card--warn' : ''; ?>">
                                <span class="coverage-kpi-label">📦 <?php if ((int)($productionSummary['overstock_parts'] ?? 0) > 0): ?><a href="/u/<?php echo $_prodSubUser; ?>/parts"><?php echo htmlspecialchars($this->tr('operator.production.coverage.overstock_count', 'Overstocked Parts')); ?></a><?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.coverage.overstock_count', 'Overstocked Parts')); ?><?php endif; ?></span>
                                <span class="coverage-kpi-value"><?php echo (int)($productionSummary['overstock_parts'] ?? 0); ?></span>
                            </div>
                            <div class="coverage-kpi-card">
                                <span class="coverage-kpi-label">🏭 <?php echo htmlspecialchars($this->tr('operator.production.performance.posted_good', 'Posted good today')); ?></span>
                                <span class="coverage-kpi-value"><?php echo number_format((float)($productionSummary['posted_good_today'] ?? 0), 2); ?></span>
                            </div>
                            <div class="coverage-kpi-card<?php echo ($productionSummary['scrap_rate_pct'] ?? null) !== null && (float)$productionSummary['scrap_rate_pct'] > 5 ? ' coverage-kpi-card--warn' : ''; ?>">
                                <span class="coverage-kpi-label">🗑 <?php echo htmlspecialchars($this->tr('operator.production.performance.scrap_rate', 'Scrap rate')); ?></span>
                                <span class="coverage-kpi-value"><?php echo ($productionSummary['scrap_rate_pct'] ?? null) === null ? '-' : number_format((float)$productionSummary['scrap_rate_pct'], 2) . '%'; ?></span>
                            </div>
                            <div class="coverage-kpi-card<?php echo ($productionSummary['first_pass_yield_pct'] ?? null) !== null && (float)$productionSummary['first_pass_yield_pct'] < 95 ? ' coverage-kpi-card--warn' : ''; ?>">
                                <span class="coverage-kpi-label">✅ <?php echo htmlspecialchars($this->tr('operator.production.performance.first_pass_yield', 'First-pass yield')); ?></span>
                                <span class="coverage-kpi-value"><?php echo ($productionSummary['first_pass_yield_pct'] ?? null) === null ? '-' : number_format((float)$productionSummary['first_pass_yield_pct'], 2) . '%'; ?></span>
                            </div>
                            <div class="coverage-kpi-card<?php echo (int)($productionSummary['downtime_minutes_today'] ?? 0) > 0 ? ' coverage-kpi-card--warn' : ''; ?>">
                                <span class="coverage-kpi-label">⛔ <?php echo htmlspecialchars($this->tr('operator.production.performance.downtime', 'Loss minutes today')); ?></span>
                                <span class="coverage-kpi-value"><?php echo number_format((float)($productionSummary['downtime_minutes_today'] ?? 0), 2); ?></span>
                            </div>
                            <div class="coverage-kpi-card<?php echo (int)($productionSummary['open_interventions'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                                <span class="coverage-kpi-label">🔧 <?php if ((int)($productionSummary['open_interventions'] ?? 0) > 0): ?><a href="/u/<?php echo $_prodSubUser; ?>/machines"><?php echo htmlspecialchars($this->tr('operator.production.performance.open_interventions', 'Open interventions')); ?></a><?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.performance.open_interventions', 'Open interventions')); ?><?php endif; ?></span>
                                <span class="coverage-kpi-value"><?php echo (int)($productionSummary['open_interventions'] ?? 0); ?></span>
                            </div>
                            <?php if ((array)($production['urgent_parts'] ?? []) !== []): ?>
                            <a class="coverage-kpi-card coverage-kpi-card--danger" href="#productionUrgentPanel">
                                <span class="coverage-kpi-label">🚨 <?php echo htmlspecialchars($this->tr('operator.production.urgent.title', 'Parts needing plans soon')); ?></span>
                                <span class="coverage-kpi-value"><?php echo count((array)$production['urgent_parts']); ?></span>
                            </a>
                            <?php endif; ?>
                            <?php if ((array)($production['leave_alerts'] ?? []) !== []): ?>
                            <a class="coverage-kpi-card coverage-kpi-card--danger" href="#productionLeavePanel">
                                <span class="coverage-kpi-label">🔴 <?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.title', 'Leave impact alerts')); ?></span>
                                <span class="coverage-kpi-value"><?php echo count((array)$production['leave_alerts']); ?></span>
                            </a>
                            <?php endif; ?>
                        </div>
                        <p class="u-muted-compact no-print"><?php echo htmlspecialchars($this->tr('operator.production.kpi_scope_note', 'Coverage tiles count open orders for today. The plan queue below covers all active plans; plan-level coverage is not calculated.')); ?></p>
                        <div class="production-focus-actions no-print">
                            <form method="get" action="/u/<?php echo $_prodSubUser; ?>/production" class="u-inline-form">
                                <label><?php echo htmlspecialchars($this->tr('operator.production.record.date', 'Date')); ?><input type="date" name="print_date" value="<?php echo htmlspecialchars((string)(($production['print_date'] ?? '') !== '' ? $production['print_date'] : date('Y-m-d'))); ?>"></label>
                                <button class="btn" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.print.show', 'Show print pack')); ?></button>
                            </form>
                            <?php if (!empty($production['print_date_invalid'])): ?>
                                <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.print.invalid_date', 'Invalid print date — pick a valid date.')); ?></span>
                            <?php endif; ?>
                            <?php if ((array)($production['print_pack'] ?? []) !== []): ?>
                                <button class="btn ok" type="button" onclick="window.print()"><?php echo htmlspecialchars($this->tr('operator.production.print.print', 'Print')); ?></button>
                            <?php endif; ?>
                        </div>

                        <?php if ((array)($production['urgent_parts'] ?? []) !== []): ?>
                        <section class="surface-card no-print" id="productionUrgentPanel" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.urgent.title', 'Parts needing plans soon')); ?>">
                            <h3 class="work-entry-embed-title">🚨 <?php echo htmlspecialchars($this->tr('operator.production.urgent.title', 'Parts needing plans soon')); ?></h3>
                            <p class="work-entry-embed-subtitle"><?php echo htmlspecialchars($this->tr('operator.production.urgent.note', 'Urgent demand or shortage with no planned supply yet. Create a plan before stock runs out.')); ?></p>
                            <div class="recent-focus-table-wrap">
                                <table class="recent-focus-table">
                                    <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.production.plan.part', 'Part')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.urgent.demand', 'Demand')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.urgent.earliest', 'Earliest required')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                    <tbody>
                                        <?php foreach ((array)$production['urgent_parts'] as $urgentPart): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars((string)($urgentPart['part'] ?? '-')); ?><?php if (is_numeric($urgentPart['shortage_qty'] ?? null) && (float)$urgentPart['shortage_qty'] > 0): ?> <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.planning.shortage', 'Shortage')); ?> <?php echo number_format((float)$urgentPart['shortage_qty']); ?></span><?php endif; ?>
                                                    <?php if (is_numeric($urgentPart['demand_qty'] ?? null) && (float)$urgentPart['demand_qty'] > 0): ?>
                                                        <?php $urgentStockPct = is_numeric($urgentPart['stock_qty'] ?? null) ? min(100.0, ((float)$urgentPart['stock_qty'] / (float)$urgentPart['demand_qty']) * 100.0) : 0.0; ?>
                                                        <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.stock', 'Stock')); ?> / <?php echo htmlspecialchars($this->tr('operator.production.planning.gap', 'Gap to plan')); ?>">
                                                            <?php if ($urgentStockPct > 0): ?><div class="h-bar-fill h-bar-fill--stock" style="width:<?php echo number_format($urgentStockPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($urgentStockPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                            <div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(max(0.0, 100.0 - $urgentStockPct), 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(max(0.0, 100.0 - $urgentStockPct), 2, '.', ''); ?>"></div>
                                                        </div>
                                                    <?php endif; ?></td>
                                                <td><?php echo htmlspecialchars(is_numeric($urgentPart['demand_qty'] ?? null) ? number_format((float)$urgentPart['demand_qty']) : '-'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($urgentPart['earliest_required_date'] ?? '-')); ?></td>
                                                <td>
                                                    <?php if (!empty($production['can_mutate'])): ?>
                                                        <a class="btn ok" href="/u/<?php echo $_prodSubUser; ?>/production?create_product_id=<?php echo (int)($urgentPart['product_id'] ?? 0); ?>&amp;create_date=<?php echo urlencode((string)($urgentPart['earliest_required_date'] ?? date('Y-m-d'))); ?>#productionCreatePanel"><?php echo htmlspecialchars($this->tr('operator.production.urgent.create', 'Create plan')); ?></a>
                                                    <?php else: ?>
                                                        <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.action.none', 'No action available')); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                        <?php endif; ?>

                        <?php if ((array)($production['leave_alerts'] ?? []) !== []): ?>
                        <section class="surface-card no-print" id="productionLeavePanel" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.title', 'Leave impact alerts')); ?>">
                            <h3 class="work-entry-embed-title">🔴 <?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.title', 'Leave impact alerts')); ?></h3>
                            <p class="work-entry-embed-subtitle"><?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.note', 'Scheduled staff are on leave for these plan dates and available staff fall short of machines in use. Open a plan and adjust it based on demand and supply.')); ?></p>
                            <div class="recent-focus-table-wrap">
                                <table class="recent-focus-table">
                                    <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.production.plan.part', 'Part')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.plan.date', 'Plan Date')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.shortfall', 'Scheduled vs required')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.on_leave', 'On leave')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                    <tbody>
                                        <?php foreach ((array)$production['leave_alerts'] as $leaveAlert): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars((string)($leaveAlert['part'] ?? '-')); ?> #<?php echo (int)($leaveAlert['plan_id'] ?? 0); ?></td>
                                                <td><?php echo htmlspecialchars((string)($leaveAlert['date'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars((string)($leaveAlert['machine'] ?? '-')); ?></td>
                                                <td><span class="badge badge--danger"><?php echo (int)($leaveAlert['scheduled_available'] ?? 0); ?>/<?php echo (int)($leaveAlert['required_machines'] ?? 0); ?></span></td>
                                                <td><?php $leaveAlertNames = array_values(array_filter(array_map('strval', (array)($leaveAlert['leave_names'] ?? [])))); echo htmlspecialchars(implode(', ', array_slice($leaveAlertNames, 0, 5))); ?><?php if (count($leaveAlertNames) > 5): ?> +<?php echo count($leaveAlertNames) - 5; ?><?php endif; ?></td>
                                                <td><a class="btn ok" href="/u/<?php echo $_prodSubUser; ?>/production?production_plan_id=<?php echo (int)($leaveAlert['plan_id'] ?? 0); ?>#plan-row-<?php echo (int)($leaveAlert['plan_id'] ?? 0); ?>"><?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.open', 'Open plan')); ?></a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                        <?php endif; ?>

                        <?php if (!empty($production['can_mutate'])): ?>
                        <section class="surface-card no-print" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.create.title', 'Create Production Plan')); ?>">
                            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.production.create.title', 'Create Production Plan')); ?></h3>
                            <div class="production-focus-actions u-mb-10">
                                <button class="btn ok" type="button" data-panel-toggle="productionCreatePanel" aria-expanded="<?php echo (((int)($production['create_product_id'] ?? 0) > 0) || ((int)($production['create_machine_id'] ?? 0) > 0) || (trim((string)($production['create_date'] ?? '')) !== '')) ? 'true' : 'false'; ?>"><?php echo htmlspecialchars($this->tr('operator.production.create.button', 'Create Production Plan')); ?></button>
                            </div>
                            <div class="ui-block" id="productionCreatePanel"<?php echo (((int)($production['create_product_id'] ?? 0) > 0) || ((int)($production['create_machine_id'] ?? 0) > 0) || (trim((string)($production['create_date'] ?? '')) !== '')) ? '' : ' hidden'; ?>>
                            <p class="work-entry-embed-subtitle"><?php echo htmlspecialchars($this->tr('operator.production.create.subtitle', 'Create a plan quickly and continue from the same queue view.')); ?></p>
                            <?php $prefillProductId = (int)($currentQuery['create_product_id'] ?? $currentQuery['prefill_product_id'] ?? $production['create_product_id'] ?? 0); ?>
                            <?php $createBriefing = is_array($production['create_briefing'] ?? null) ? $production['create_briefing'] : []; ?>
                            <?php $briefProductRow = []; foreach ($productionProducts as $briefProductCandidate) { if ((int)($briefProductCandidate['id'] ?? 0) === (int)($production['create_product_id'] ?? 0)) { $briefProductRow = $briefProductCandidate; break; } } ?>
                            <div class="ui-block">
                                <strong>🔎 <?php echo htmlspecialchars($this->tr('operator.production.create_briefing.title', 'Evidence for your selections')); ?></strong>
                                <form method="get" action="/u/<?php echo $_prodSubUser; ?>/production" class="production-focus-form">
                                    <label class="production-focus-field">
                                        <span><?php echo htmlspecialchars($this->tr('operator.production.record.date', 'Date')); ?></span>
                                        <input class="daily-order-date-input" type="date" name="create_date" value="<?php echo htmlspecialchars((string)(($production['create_date'] ?? '') !== '' ? $production['create_date'] : ($production['today'] ?? date('Y-m-d')))); ?>">
                                    </label>
                                    <label class="production-focus-field">
                                        <span><?php echo htmlspecialchars($this->tr('machine', 'Machine')); ?></span>
                                        <select class="daily-order-select" name="create_machine_id">
                                            <option value="0"><?php echo htmlspecialchars($this->tr('select_machine', 'Select Machine')); ?></option>
                                            <?php foreach ($productionMachines as $briefMachine): ?>
                                                <option value="<?php echo (int)($briefMachine['id'] ?? 0); ?>"<?php echo (int)($briefMachine['id'] ?? 0) === (int)($production['create_machine_id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($briefMachine['machine_no'] ?? '')) . ' - ' . trim((string)($briefMachine['machine_name'] ?? ''))); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="production-focus-field">
                                        <span><?php echo htmlspecialchars($this->tr('part', 'Part')); ?></span>
                                        <select class="daily-order-select" name="create_product_id">
                                            <option value="0"><?php echo htmlspecialchars($this->tr('select_part', 'Select Part')); ?></option>
                                            <?php foreach ($productionProducts as $briefProduct): ?>
                                                <option value="<?php echo (int)($briefProduct['id'] ?? 0); ?>"<?php echo (int)($briefProduct['id'] ?? 0) === (int)($production['create_product_id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($briefProduct['parts_name'] ?? '')) . ' (' . trim((string)($briefProduct['parts_number'] ?? '-')) . ')'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="production-focus-field">
                                        <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.mold', 'Mold')); ?></span>
                                        <select class="daily-order-select" name="create_mold_id">
                                            <option value="0"><?php echo htmlspecialchars($this->tr('select_mold', 'Select Mold')); ?></option>
                                            <?php foreach ((array)($briefProductRow['mold_options'] ?? []) as $briefMold): ?>
                                                <option value="<?php echo (int)($briefMold['id'] ?? 0); ?>"<?php echo (int)($briefMold['id'] ?? 0) === (int)($production['create_mold_id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($briefMold['mold_code'] ?? '')) . ' - ' . trim((string)($briefMold['mold_name'] ?? ''))); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="production-focus-field">
                                        <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.revision', 'Revision')); ?></span>
                                        <select class="daily-order-select" name="create_revision_id">
                                            <option value="0"><?php echo htmlspecialchars($this->tr('select_revision', 'Select Revision')); ?></option>
                                            <?php foreach ((array)($briefProductRow['revision_options'] ?? []) as $briefRevisionOption): ?>
                                                <?php if ((int)($production['create_mold_id'] ?? 0) > 0 && (int)($briefRevisionOption['mold_id'] ?? 0) !== (int)($production['create_mold_id'] ?? 0)) { continue; } ?>
                                                <option value="<?php echo (int)($briefRevisionOption['revision_id'] ?? 0); ?>"<?php echo (int)($briefRevisionOption['revision_id'] ?? 0) === (int)($production['create_revision_id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($this->tr('operator.production.create_briefing.revision', 'Revision')) . ' ' . (string)($briefRevisionOption['revision_no'] ?? '')) . (trim((string)($briefRevisionOption['released_at'] ?? '')) !== '' ? ' · ' . trim((string)($briefRevisionOption['released_at'])) : '')); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="production-focus-field">
                                        <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.runtime', 'Runtime (hours)')); ?></span>
                                        <input class="daily-order-date-input" type="number" step="0.01" min="0.01" name="create_runtime" value="<?php echo htmlspecialchars((string)(($production['create_runtime'] ?? 0) > 0 ? number_format((float)$production['create_runtime'], 2, '.', '') : '')); ?>">
                                    </label>
                                    <label class="production-focus-field">
                                        <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.sequence', 'Sequence')); ?></span>
                                        <input class="daily-order-date-input" type="number" min="1" step="1" name="create_sequence_no" value="<?php echo htmlspecialchars((string)(($production['create_sequence_no'] ?? 0) > 0 ? (int)$production['create_sequence_no'] : '')); ?>" placeholder="<?php echo htmlspecialchars($this->tr('operator.production.create_briefing.sequence_auto', 'Auto')); ?>">
                                    </label>
                                    <div class="production-focus-actions">
                                        <button class="btn" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.check', 'Check evidence')); ?></button>
                                    </div>
                                </form>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.note', 'Change date, machine or part and check again to refresh here — no need to leave this page.')); ?></p>
                                <?php if (!empty($production['create_date_invalid'])): ?>
                                    <p><span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.invalid_date', 'Invalid date — using today.')); ?></span></p>
                                <?php endif; ?>
                                <?php if ($createBriefing !== []): ?>
                                    <?php
                                        $briefComparisonRow = is_array($createBriefing['comparison_row'] ?? null) ? $createBriefing['comparison_row'] : [];
                                        $briefBuckets = is_array($briefComparisonRow['demand_buckets'] ?? null) ? $briefComparisonRow['demand_buckets'] : [];
                                        $briefQty = static function ($component): string {
                                            if (!is_array($component)) {
                                                return '-';
                                            }
                                            $value = $component['value'] ?? $component['qty'] ?? null;
                                            return is_numeric($value) ? number_format((float)$value) : '-';
                                        };
                                        $briefDemandComponent = $briefComparisonRow['open_order_demand'] ?? null;
                                        $briefPlannedComponent = $briefComparisonRow['planned_supply_intention'] ?? null;
                                        $briefDemandQty = is_array($briefDemandComponent) && is_numeric($briefDemandComponent['value'] ?? $briefDemandComponent['qty'] ?? null) ? (float)($briefDemandComponent['value'] ?? $briefDemandComponent['qty']) : null;
                                        $briefPlannedQty = is_array($briefPlannedComponent) && is_numeric($briefPlannedComponent['value'] ?? $briefPlannedComponent['qty'] ?? null) ? (float)($briefPlannedComponent['value'] ?? $briefPlannedComponent['qty']) : null;
                                        $briefGap = ($briefDemandQty !== null && $briefPlannedQty !== null) ? max(0.0, $briefDemandQty - $briefPlannedQty) : null;
                                        $briefRoster = is_array($createBriefing['roster'] ?? null) ? $createBriefing['roster'] : [];
                                        $briefMachine = is_array($createBriefing['machine_availability'] ?? null) ? $createBriefing['machine_availability'] : [];
                                    ?>
                                    <div class="u-muted-compact">
                                        <strong>📶 <?php echo htmlspecialchars($this->tr('operator.production.planning.demand_stock', 'Demand and stock')); ?>:</strong>
                                        <?php if ($briefComparisonRow === []): ?>
                                            <?php echo htmlspecialchars($this->tr('operator.production.create_briefing.unavailable', 'Evidence is not available for these selections.')); ?>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_overdue', 'Overdue')); ?>: <?php echo htmlspecialchars($briefQty($briefBuckets['overdue'] ?? null)); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_in_window', 'In window')); ?>: <?php echo htmlspecialchars($briefQty($briefBuckets['in_window'] ?? null)); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_later', 'Later')); ?>: <?php echo htmlspecialchars($briefQty($briefBuckets['later'] ?? null)); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_undated', 'Undated')); ?>: <?php echo htmlspecialchars($briefQty($briefBuckets['undated'] ?? null)); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.stock', 'Stock')); ?>: <?php echo htmlspecialchars($briefQty($briefComparisonRow['stock_observation'] ?? null)); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.shortage', 'Shortage')); ?>: <?php echo htmlspecialchars($briefQty($briefComparisonRow['shortage_observation'] ?? null)); ?>
                                            <?php if ($briefGap !== null): ?>· <?php echo htmlspecialchars($this->tr('operator.production.planning.gap', 'Gap to plan')); ?>: <span class="coverage-kpi-value"><?php echo number_format($briefGap, 2); ?></span> · <?php echo htmlspecialchars($this->tr('operator.production.planning.suggested', 'Suggested quantity')); ?>: <?php echo number_format($briefGap, 2); ?><?php endif; ?>
                                        <?php $briefEarliest = trim((string)($briefComparisonRow['urgency']['earliest_required_date'] ?? $briefComparisonRow['coverage_observation']['required_date'] ?? '')); ?>
                                        <?php if ($briefEarliest !== ''): ?>· <?php echo htmlspecialchars($this->tr('operator.production.urgent.earliest', 'Earliest required')); ?>: <?php echo htmlspecialchars($briefEarliest); ?><?php endif; ?>
                                        <?php if ($briefDemandQty !== null && $briefDemandQty > 0 && $briefPlannedQty !== null): ?>
                                            <?php $briefPlannedPct = min(100.0, ($briefPlannedQty / $briefDemandQty) * 100.0); ?>
                                            <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.planned_supply', 'Planned supply')); ?> / <?php echo htmlspecialchars($this->tr('operator.production.planning.gap', 'Gap to plan')); ?>">
                                                <?php if ($briefPlannedPct > 0): ?><div class="h-bar-fill h-bar-fill--supply" style="width:<?php echo number_format($briefPlannedPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($briefPlannedPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                <div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(max(0.0, 100.0 - $briefPlannedPct), 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(max(0.0, 100.0 - $briefPlannedPct), 2, '.', ''); ?>"></div>
                                            </div>
                                            <div class="u-muted-compact"><span class="badge badge--success"><?php echo htmlspecialchars($this->tr('operator.production.planning.planned_supply', 'Planned supply')); ?></span> <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.planning.gap', 'Gap to plan')); ?></span></div>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="u-muted-compact">
                                        <strong>📦 <?php echo htmlspecialchars($this->tr('operator.production.planning.supplies', 'Supplies and materials')); ?>:</strong>
                                        <?php $briefMaterial = is_array($createBriefing['material_estimate'] ?? null) ? $createBriefing['material_estimate'] : []; ?>
                                        <?php if ($briefMaterial !== []): ?>
                                            <?php echo htmlspecialchars($this->tr('operator.production.planning.gross', 'Gross')); ?>: <?php echo htmlspecialchars(is_numeric($briefMaterial['gross_material'] ?? null) ? number_format((float)$briefMaterial['gross_material'], 2) : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.net', 'Net')); ?>: <?php echo htmlspecialchars(is_numeric($briefMaterial['net_material'] ?? null) ? number_format((float)$briefMaterial['net_material'], 2) : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.virgin', 'Virgin')); ?>: <?php echo htmlspecialchars(is_numeric($briefMaterial['virgin_material'] ?? null) ? number_format((float)$briefMaterial['virgin_material'], 2) : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.regrind', 'Regrind')); ?>: <?php echo htmlspecialchars(is_numeric($briefMaterial['regrind_material'] ?? null) ? number_format((float)$briefMaterial['regrind_material'], 2) : '-'); ?>
                                            <?php if (trim((string)($briefMaterial['unit'] ?? '')) !== ''): ?>(<?php echo htmlspecialchars((string)$briefMaterial['unit']); ?>)<?php endif; ?>
                                            <?php $briefVirginQty = is_numeric($briefMaterial['virgin_material'] ?? null) ? (float)$briefMaterial['virgin_material'] : 0.0; $briefRegrindQty = is_numeric($briefMaterial['regrind_material'] ?? null) ? (float)$briefMaterial['regrind_material'] : 0.0; $briefMixTotal = $briefVirginQty + $briefRegrindQty; ?>
                                            <?php if ($briefMixTotal > 0): ?>
                                                <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.virgin', 'Virgin')); ?> / <?php echo htmlspecialchars($this->tr('operator.production.planning.regrind', 'Regrind')); ?>">
                                                    <?php if ($briefVirginQty > 0): ?><div class="h-bar-fill h-bar-fill--virgin" style="width:<?php echo number_format(($briefVirginQty / $briefMixTotal) * 100.0, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(($briefVirginQty / $briefMixTotal) * 100.0, 2, '.', ''); ?>"></div><?php endif; ?>
                                                    <?php if ($briefRegrindQty > 0): ?><div class="h-bar-fill h-bar-fill--regrind" style="width:<?php echo number_format(($briefRegrindQty / $briefMixTotal) * 100.0, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(($briefRegrindQty / $briefMixTotal) * 100.0, 2, '.', ''); ?>"></div><?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($this->tr('operator.production.create_briefing.unavailable', 'Evidence is not available for these selections.')); ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (($createBriefing['runtime_overflow'] ?? false) === true): ?>
                                        <div><span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.day_overflow', 'Day capacity exceeded')); ?></span></div>
                                    <?php endif; ?>
                                    <?php if (is_numeric($createBriefing['machine_catalog_capacity'] ?? null)): ?>
                                        <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.catalog_capacity', 'Catalog capacity')); ?>: <?php echo number_format((float)$createBriefing['machine_catalog_capacity'], 2); ?>/h</div>
                                    <?php endif; ?>
                                    <div class="u-muted-compact">
                                        <strong>👥 <?php echo htmlspecialchars($this->tr('operator.production.print.hr', 'Human resources by shift')); ?>:</strong>
                                        <?php echo htmlspecialchars($this->tr('operator.production.print.day', 'Day shift')); ?>: <span class="badge"><?php echo htmlspecialchars(is_numeric($briefRoster['day_count'] ?? null) ? (string)(int)$briefRoster['day_count'] : '-'); ?></span>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.print.night', 'Night shift')); ?>: <span class="badge"><?php echo htmlspecialchars(is_numeric($briefRoster['night_count'] ?? null) ? (string)(int)$briefRoster['night_count'] : '-'); ?></span>
                                        <?php $briefOnLeave = is_array($createBriefing['on_leave'] ?? null) ? $createBriefing['on_leave'] : []; ?>
                                        <?php if ((int)($briefOnLeave['count'] ?? 0) > 0): ?>
                                            <?php $briefLeaveNames = []; foreach ((array)($briefOnLeave['rows'] ?? []) as $briefLeaveRow): if (is_array($briefLeaveRow) && trim((string)($briefLeaveRow['name'] ?? '')) !== '') { $briefLeaveNames[] = (string)$briefLeaveRow['name']; } endforeach; ?>
                                            · <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.leave_alerts.on_leave', 'On leave')); ?>: <?php echo (int)$briefOnLeave['count']; ?><?php if ($briefLeaveNames !== []): ?> (<?php echo htmlspecialchars(implode(', ', array_slice($briefLeaveNames, 0, 5))); ?><?php if (count($briefLeaveNames) > 5): ?> +<?php echo count($briefLeaveNames) - 5; ?><?php endif; ?>)<?php endif; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="u-muted-compact">
                                        <strong>🛠️ <?php echo htmlspecialchars($this->tr('operator.production.planning.machine', 'Machine')); ?>:</strong>
                                        <?php echo htmlspecialchars($this->tr('operator.production.planning.state.' . (string)($briefMachine['state'] ?? 'unavailable'), (string)($briefMachine['state'] ?? 'unavailable'))); ?>
                                        <?php if (trim((string)($briefMachine['reason'] ?? '')) !== ''): ?>· <?php echo htmlspecialchars($this->tr('operator.machines.availability.reason.' . trim((string)$briefMachine['reason']), (string)$briefMachine['reason'])); ?><?php endif; ?>
                                        <?php if (trim((string)($briefMachine['operational_state_observed_at'] ?? $briefMachine['observed_at'] ?? '')) !== ''): ?>· <?php echo htmlspecialchars((string)($briefMachine['operational_state_observed_at'] ?? $briefMachine['observed_at'])); ?><?php endif; ?>
                                        <?php $briefSchedule = is_array($createBriefing['machine_schedule'] ?? null) ? $createBriefing['machine_schedule'] : []; ?>
                                        <?php if ($briefSchedule !== []): ?>
                                            <div>
                                                <strong><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.schedule', 'Machine schedule for this date')); ?>:</strong>
                                                <div class="recent-focus-table-wrap"><table class="recent-focus-table"><thead><tr><th>#</th><th><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.sequence', 'Sequence')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.plan.part', 'Part')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.plan.qty', 'Planned Qty')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.runtime', 'Runtime (hours)')); ?></th><th><?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?></th></tr></thead><tbody>
                                                <?php foreach ($briefSchedule as $briefScheduled): ?>
                                                    <tr><td><?php echo (int)($briefScheduled['id'] ?? 0); ?></td><td><?php echo (int)($briefScheduled['sequence_no'] ?? 0); ?></td><td><?php echo htmlspecialchars(trim((string)($briefScheduled['parts_name'] ?? '-')) . ' (' . trim((string)($briefScheduled['parts_number'] ?? '-')) . ')'); ?></td><td><?php echo htmlspecialchars((string)($briefScheduled['planned_qty'] ?? '0')); ?></td><td><?php echo htmlspecialchars(is_numeric($briefScheduled['runtime'] ?? null) ? number_format((float)$briefScheduled['runtime'], 2) . 'h' : '-'); ?></td><td><?php echo htmlspecialchars((string)($briefScheduled['status'] ?? '-')); ?></td></tr>
                                                <?php endforeach; ?>
                                                </tbody></table></div>
                                                <?php if (is_numeric($createBriefing['day_runtime_total'] ?? null)): ?>
                                                    <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.runtime', 'Runtime (hours)')); ?>: <?php echo number_format((float)$createBriefing['day_runtime_total'], 2); ?>h</div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (($createBriefing['slot_state'] ?? '') === 'free'): ?>
                                            <div><span class="badge badge--success"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.slot_free', 'Time slot is free')); ?></span><?php if ((int)($createBriefing['sequence_no'] ?? 0) === 0 && is_numeric($createBriefing['next_free_sequence'] ?? null)): ?> <span class="u-muted-compact">· <?php echo htmlspecialchars($this->tr('operator.production.create_briefing.sequence', 'Sequence')); ?> <?php echo (int)$createBriefing['next_free_sequence']; ?> (<?php echo htmlspecialchars($this->tr('operator.production.create_briefing.sequence_auto', 'Auto')); ?>)</span><?php endif; ?></div>
                                        <?php elseif (($createBriefing['slot_state'] ?? '') === 'occupied'): ?>
                                            <div><span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.slot_occupied', 'Time slot is occupied')); ?></span></div>
                                        <?php endif; ?>
                                        <?php $briefFreeMachines = is_array($createBriefing['free_machines'] ?? null) ? $createBriefing['free_machines'] : []; ?>
                                        <?php if ($briefFreeMachines !== []): ?>
                                            <div>
                                                <?php echo htmlspecialchars($this->tr('operator.production.create_briefing.free_machines', 'Free machines for this slot')); ?>:
                                                <?php foreach ($briefFreeMachines as $briefFreeMachine): ?>
                                                    <a class="badge badge--success" href="/u/<?php echo $_prodSubUser; ?>/production?create_date=<?php echo urlencode((string)($createBriefing['date'] ?? $production['create_date'] ?? date('Y-m-d'))); ?>&amp;create_machine_id=<?php echo (int)($briefFreeMachine['id'] ?? 0); ?>&amp;create_product_id=<?php echo (int)($production['create_product_id'] ?? 0); ?>&amp;create_sequence_no=<?php echo (int)($production['create_sequence_no'] ?? 0); ?>&amp;create_mold_id=<?php echo (int)($production['create_mold_id'] ?? 0); ?>&amp;create_revision_id=<?php echo (int)($production['create_revision_id'] ?? 0); ?>&amp;create_runtime=<?php echo urlencode((string)(($production['create_runtime'] ?? 0) > 0 ? number_format((float)$production['create_runtime'], 2, '.', '') : '')); ?>#productionCreatePanel"><?php echo htmlspecialchars((string)($briefFreeMachine['label'] ?? '')); ?> · <?php echo htmlspecialchars((string)($briefFreeMachine['state'] ?? 'unresolved')); ?></a>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <form method="post" action="<?php echo htmlspecialchars((string)($production['create_action'] ?? '')); ?>" class="production-focus-form">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">

                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('module.production_plans.plan_date_required', 'Plan Date *')); ?></span>
                                    <input class="daily-order-date-input" type="date" name="plan_date" value="<?php echo htmlspecialchars((string)(($production['create_date'] ?? '') !== '' ? $production['create_date'] : ($production['today'] ?? ''))); ?>" required>
                                </label>

                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('machine', 'Machine')); ?> *</span>
                                    <select class="daily-order-select" name="machine_id" required>
                                        <option value=""><?php echo htmlspecialchars($this->tr('select_machine', 'Select Machine')); ?></option>
                                        <?php foreach ($productionMachines as $machine): ?>
                                            <option value="<?php echo (int)($machine['id'] ?? 0); ?>"<?php echo (int)($machine['id'] ?? 0) === (int)($production['create_machine_id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($machine['machine_no'] ?? '')) . ' - ' . trim((string)($machine['machine_name'] ?? ''))); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>

                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('part', 'Part')); ?> *</span>
                                    <select class="daily-order-select" name="product_id" required>
                                        <option value=""><?php echo htmlspecialchars($this->tr('select_part', 'Select Part')); ?></option>
                                        <?php foreach ($productionProducts as $product): ?>
                                            <option value="<?php echo (int)($product['id'] ?? 0); ?>"<?php if ($prefillProductId > 0 && (int)($product['id'] ?? 0) === $prefillProductId): ?> selected<?php endif; ?>><?php echo htmlspecialchars(trim((string)($product['parts_name'] ?? '')) . ' (' . trim((string)($product['parts_number'] ?? '-')) . ')'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>

                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.mold', 'Mold')); ?></span>
                                    <select class="daily-order-select" name="mold_id">
                                        <option value="0"><?php echo htmlspecialchars($this->tr('select_mold', 'Select Mold')); ?></option>
                                        <?php foreach ((array)($briefProductRow['mold_options'] ?? []) as $postMold): ?>
                                            <option value="<?php echo (int)($postMold['id'] ?? 0); ?>"<?php echo (int)($postMold['id'] ?? 0) === (int)($production['create_mold_id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($postMold['mold_code'] ?? '')) . ' - ' . trim((string)($postMold['mold_name'] ?? ''))); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.revision', 'Revision')); ?></span>
                                    <select class="daily-order-select" name="mold_revision_id">
                                        <option value="0"><?php echo htmlspecialchars($this->tr('select_revision', 'Select Revision')); ?></option>
                                        <?php foreach ((array)($briefProductRow['revision_options'] ?? []) as $postRevisionOption): ?>
                                            <?php if ((int)($production['create_mold_id'] ?? 0) > 0 && (int)($postRevisionOption['mold_id'] ?? 0) !== (int)($production['create_mold_id'] ?? 0)) { continue; } ?>
                                            <option value="<?php echo (int)($postRevisionOption['revision_id'] ?? 0); ?>"<?php echo (int)($postRevisionOption['revision_id'] ?? 0) === (int)($production['create_revision_id'] ?? 0) ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($this->tr('operator.production.create_briefing.revision', 'Revision')) . ' ' . (string)($postRevisionOption['revision_no'] ?? '')) . (trim((string)($postRevisionOption['released_at'] ?? '')) !== '' ? ' · ' . trim((string)($postRevisionOption['released_at'])) : '')); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('module.production_plans.planned_qty_required', 'Planned Qty *')); ?></span>
                                    <input class="daily-order-date-input" type="number" step="0.01" min="0.01" name="planned_qty" required value="<?php echo htmlspecialchars(($briefGap ?? null) !== null && $briefGap > 0 ? number_format($briefGap, 2, '.', '') : ''); ?>">
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.sequence', 'Sequence')); ?></span>
                                    <input class="daily-order-date-input" type="number" min="1" step="1" name="sequence_no" value="<?php echo htmlspecialchars((string)(($production['create_sequence_no'] ?? 0) > 0 ? (int)$production['create_sequence_no'] : '')); ?>" placeholder="<?php echo htmlspecialchars($this->tr('operator.production.create_briefing.sequence_auto', 'Auto')); ?>">
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.create_briefing.runtime', 'Runtime (hours)')); ?></span>
                                    <input class="daily-order-date-input" type="number" step="0.01" min="0.01" name="runtime" value="<?php echo htmlspecialchars((string)(($production['create_runtime'] ?? 0) > 0 ? number_format((float)$production['create_runtime'], 2, '.', '') : '')); ?>">
                                </label>

                                <label class="production-focus-field production-focus-field-wide">
                                    <span><?php echo htmlspecialchars($this->tr('notes', 'Notes')); ?></span>
                                    <input class="header-search" type="text" name="notes" value="">
                                </label>

                                <div class="production-focus-actions">
                                    <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('save_production_plan', 'Save Production Plan')); ?></button>
                                    <a class="btn" href="<?php echo htmlspecialchars((string)($production['queue_url'] ?? '/u/' . urlencode((string)($data['username'] ?? '')) . '/production')); ?>"><?php echo htmlspecialchars($this->tr('module.production_queue.title', 'Production Queue')); ?></a>
                                    <a class="btn" href="<?php echo htmlspecialchars((string)($production['list_url'] ?? '/u/' . urlencode((string)($data['username'] ?? '')) . '/production')); ?>"><?php echo htmlspecialchars($this->tr('module.production_plans.title', 'Production Plans')); ?></a>
                                </div>
                            </form>
                            </div>
                        </section>
                        <?php endif; ?>

                        <?php if (!empty($production['transfer_can_create'])): ?>
                        <section class="recent-focus" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.transfer.title', 'Stock Transfer Draft')); ?>">
                            <h3 class="dashboard-top-title"><?php echo htmlspecialchars($this->tr('operator.production.transfer.title', 'Stock Transfer Draft')); ?></h3>
                            <form method="post" action="/u/<?php echo $_prodSubUser; ?>/stock-transfers/draft" class="production-focus-form">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                <input type="hidden" name="redirect_to" value="/u/<?php echo $_prodSubUser; ?>/production">
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.transfer.product', 'Part')); ?> *</span>
                                    <select class="daily-order-select" name="product_id" required>
                                        <option value=""><?php echo htmlspecialchars($this->tr('select_part', 'Select Part')); ?></option>
                                        <?php foreach ((array)($production['transfer_products'] ?? []) as $transferProduct): ?>
                                            <option value="<?php echo (int)($transferProduct['id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($transferProduct['parts_name'] ?? '')) . ' (' . trim((string)($transferProduct['parts_number'] ?? '-')) . ')'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.transfer.from_location', 'From Location')); ?></span>
                                    <select class="daily-order-select" name="from_location_id">
                                        <option value=""><?php echo htmlspecialchars($this->tr('operator.production.transfer.unlocated', 'Unlocated (put-away source)')); ?></option>
                                        <?php foreach ((array)($production['transfer_locations'] ?? []) as $transferLocation): ?>
                                            <option value="<?php echo (int)($transferLocation['id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($transferLocation['code'] ?? '')) . ' - ' . trim((string)($transferLocation['name'] ?? ''))); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.transfer.to_location', 'To Location')); ?> *</span>
                                    <select class="daily-order-select" name="to_location_id" required>
                                        <option value=""><?php echo htmlspecialchars($this->tr('operator.production.transfer.to_location', 'To Location')); ?></option>
                                        <?php foreach ((array)($production['transfer_locations'] ?? []) as $transferLocation): ?>
                                            <option value="<?php echo (int)($transferLocation['id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($transferLocation['code'] ?? '')) . ' - ' . trim((string)($transferLocation['name'] ?? ''))); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.transfer.quantity', 'Quantity')); ?> *</span>
                                    <input class="daily-order-date-input" type="number" step="0.01" min="0.01" name="qty" required>
                                </label>
                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('operator.production.transfer.reference', 'Reference (Optional)')); ?></span>
                                    <input class="header-search" type="text" name="reference_no" maxlength="120">
                                </label>
                                <div class="production-focus-actions">
                                    <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.transfer.submit', 'Create Draft')); ?></button>
                                </div>
                            </form>
                        </section>
                        <?php endif; ?>

                        <?php if (!empty($production['plan_filter_invalid'])): ?>
                            <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.invalid', 'The selected production plan is not available.')); ?> <a href="<?php echo htmlspecialchars((string)($production['list_url'] ?? '/u/' . urlencode((string)($data['username'] ?? '')) . '/production')); ?>"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.clear', 'Clear filter')); ?></a></p>
                        <?php elseif ((int)($production['production_plan_id'] ?? 0) > 0): ?>
                            <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.active', 'Showing plan')); ?> #<?php echo (int)$production['production_plan_id']; ?> <a href="<?php echo htmlspecialchars((string)($production['list_url'] ?? '/u/' . urlencode((string)($data['username'] ?? '')) . '/production')); ?>"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.clear', 'Clear filter')); ?></a></p>
                        <?php endif; ?>

                        <?php if ($productionQueueRows !== [] || (string)($production['plan_status_filter'] ?? '') !== ''): ?>
                            <p class="u-muted-compact no-print"><?php echo htmlspecialchars($this->tr('operator.production.coverage_scope_note', 'Plan-level coverage is not calculated. Order-level coverage is shown on the Coverage tab.')); ?></p>
                            <?php if ((int)($production['production_plan_id'] ?? 0) === 0): ?>
                            <div class="production-focus-actions no-print" role="group" aria-label="<?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?>">
                                <?php foreach ([['', 'operator.production.plan_filter_status.all', 'All Status'], ['draft', 'operator.production.plan_filter_status.draft', 'Draft'], ['planned', 'operator.production.plan_filter_status.planned', 'Planned'], ['inprogress', 'operator.production.plan_filter_status.in_progress', 'In Progress']] as [$statusChipKey, $statusChipLabelKey, $statusChipFallback]): ?>
                                    <a class="btn<?php echo (string)($production['plan_status_filter'] ?? '') === $statusChipKey ? ' ok' : ''; ?>" href="/u/<?php echo $_prodSubUser; ?>/production<?php echo $statusChipKey !== '' ? '?plan_status=' . urlencode($statusChipKey) : ''; ?>"><?php echo htmlspecialchars($this->tr($statusChipLabelKey, $statusChipFallback)); ?></a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <div class="recent-focus-table-wrap no-print">
                            <table class="recent-focus-table">
                                <thead>
                                    <tr>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.part', 'Part')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.date', 'Plan Date')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.qty', 'Planned Qty')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.actions', 'Actions')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.coverage', 'Coverage')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($productionQueueRows === []): ?>
                                        <tr>
                                            <td colspan="7"><?php echo htmlspecialchars((string)($production['plan_status_filter'] ?? '') !== '' ? $this->tr('operator.production.plan_filter_status.empty', 'No plans with this status right now.') : $this->tr('operator.production.plan.empty', 'No production plans in queue.')); ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($productionQueueRows as $planRow): ?>
                                            <tr id="plan-row-<?php echo (int)($planRow['id'] ?? 0); ?>"<?php echo ((int)($production['production_plan_id'] ?? 0) > 0 && (int)($production['production_plan_id'] ?? 0) === (int)($planRow['id'] ?? 0)) ? ' class="row-selected"' : ''; ?>>
                                                <td><?php echo htmlspecialchars(trim((string)($planRow['part_name'] ?? '-')) . ' (' . trim((string)($planRow['part_number'] ?? '-')) . ')'); ?><div class="u-muted-compact">#<?php echo (int)($planRow['id'] ?? 0); ?><?php if ((int)($planRow['mold_revision_id'] ?? 0) > 0): ?> · <?php echo htmlspecialchars(sprintf($this->tr('operator.production.plan.mold_revision', 'Mold #%d · Rev #%d'), (int)($planRow['mold_id'] ?? 0), (int)$planRow['mold_revision_id'])); ?><?php endif; ?></div></td>
                                                <td class="mfg-plan-date-nowrap"><?php echo htmlspecialchars((string)($planRow['plan_date'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars((string)($planRow['planned_qty'] ?? '0')); ?>
                                                    <?php $planPlannedQtyVal = is_numeric($planRow['planned_qty'] ?? null) ? (float)$planRow['planned_qty'] : 0.0; $planPostedQtyVal = is_numeric($planRow['posted_good_qty'] ?? null) ? (float)$planRow['posted_good_qty'] : 0.0; ?>
                                                    <?php if ($planPlannedQtyVal > 0): ?>
                                                        <?php $planProgressPct = min(100.0, ($planPostedQtyVal / $planPlannedQtyVal) * 100.0); ?>
                                                        <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>">
                                                            <?php if ($planProgressPct > 0): ?><div class="h-bar-fill h-bar-fill--progress" style="width:<?php echo number_format($planProgressPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($planProgressPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                            <?php if ($planProgressPct < 100.0): ?><div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(100.0 - $planProgressPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(100.0 - $planProgressPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                        </div>
                                                        <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>: <?php echo number_format($planPostedQtyVal, 2); ?> · <?php echo htmlspecialchars($this->tr('operator.production.planning.remaining', 'Remaining')); ?>: <?php echo number_format(max(0.0, $planPlannedQtyVal - $planPostedQtyVal), 2); ?><?php if ($planPostedQtyVal > $planPlannedQtyVal): ?> <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.production.planning.overproduced', 'Overproduced')); ?>: <?php echo number_format($planPostedQtyVal - $planPlannedQtyVal, 2); ?></span><?php endif; ?></div>
                                                    <?php endif; ?></td>
                                                <td><?php echo htmlspecialchars((string)($planRow['machine_label'] ?? '-')); ?></td>
                                                <td><span class="badge<?php echo match (strtolower(trim((string)($planRow['status'] ?? '')))) { 'completed' => ' badge--success', 'inprogress', 'in progress' => ' badge--active', 'planned' => ' badge--warn', 'cancelled', 'canceled' => ' badge--danger', default => '' }; ?>"><?php echo htmlspecialchars((string)($planRow['status'] ?? '-')); ?></span><?php if (trim((string)($planRow['plan_date'] ?? '')) !== '' && (string)($planRow['plan_date'] ?? '') < date('Y-m-d') && in_array(strtolower(trim((string)($planRow['status'] ?? ''))), ['planned', 'inprogress', 'in progress'], true)): ?> <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_overdue', 'Overdue')); ?></span><?php endif; ?><?php if (isset($planRow['workflow_state']) && (string)$planRow['workflow_state'] !== '' && (string)$planRow['workflow_state'] !== 'draft'): ?><div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.workflow.' . (string)$planRow['workflow_state'], ucfirst((string)$planRow['workflow_state']))); ?></div><?php endif; ?><?php if (($planRow['first_piece'] ?? '') === 'pass'): ?> <span class="badge badge--success"><?php echo htmlspecialchars($this->tr('operator.production.first_piece.pass', 'First-piece pass')); ?></span><?php elseif (($planRow['first_piece'] ?? '') === 'fail'): ?> <a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production?production_plan_id=<?php echo (int)($planRow['id'] ?? 0); ?>&qc_type=FirstPiece"><span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.first_piece.fail', 'First-piece fail')); ?></span></a><?php endif; ?><?php if (!empty($planRow['setup_in_progress'])): ?> <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.production.setup.in_progress', 'Setup in progress')); ?></span><?php endif; ?></td>
                                                <td>
                                                    <?php
                                                        $planStatus = strtolower(trim((string)($planRow['status'] ?? '')));
                                                        $planId = (int)($planRow['id'] ?? 0);
                                                        $productionReturnUrl = '/u/' . urlencode((string)($data['username'] ?? '')) . '/production';
                                                    ?>
                                                    <a class="btn" href="/u/<?php echo $_prodSubUser; ?>/production?production_plan_id=<?php echo $planId; ?>#productionPlanningPanel"><?php echo htmlspecialchars($this->tr('operator.production.planning.open', 'Planning')); ?></a>
                                                    <?php if (!empty($production['can_mutate']) && !empty($planRow['can_edit'])): ?>
                                                        <?php
                                                            $editOld = $production['plan_edit_old'] ?? [];
                                                            $editMatchesPlan = $planId > 0 && (int)($editOld['plan_id'] ?? 0) === $planId;
                                                            $editPlanDate = $editMatchesPlan ? (string)($editOld['plan_date'] ?? '') : (string)($planRow['plan_date'] ?? '');
                                                            $editPlannedQty = $editMatchesPlan ? (string)($editOld['planned_qty'] ?? '') : (string)($planRow['planned_qty'] ?? '');
                                                            $editMachineId = $editMatchesPlan ? (int)($editOld['machine_id'] ?? 0) : (int)($planRow['machine_id'] ?? 0);
                                                            $editNotes = $editMatchesPlan ? (string)($editOld['notes'] ?? '') : (string)($planRow['notes'] ?? '');
                                                        ?>
                                                        <details class="u-inline-form plan-edit-details">
                                                            <summary><?php echo htmlspecialchars($this->tr('operator.production.action.edit', 'Edit')); ?> #<?php echo $planId; ?></summary>
                                                            <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/edit" class="u-inline-form">
                                                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                                <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                                <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.record.date', 'Date')); ?><input type="date" name="plan_date" required value="<?php echo htmlspecialchars($editPlanDate); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.plan.qty', 'Planned Qty')); ?><input type="number" step="0.01" min="0.01" name="planned_qty" required value="<?php echo htmlspecialchars($editPlannedQty); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?><select name="machine_id"><?php $editMachineOffered = false; foreach ((array)($production['machines'] ?? []) as $editMachineCandidate) { if ((int)($editMachineCandidate['id'] ?? 0) === $editMachineId) { $editMachineOffered = true; break; } } ?><?php if (!$editMachineOffered && $editMachineId > 0): ?><option value="<?php echo $editMachineId; ?>" selected><?php echo htmlspecialchars((string)($planRow['machine_label'] ?? ('#' . $editMachineId))); ?></option><?php endif; ?><?php foreach ((array)($production['machines'] ?? []) as $editMachine): ?><option value="<?php echo (int)($editMachine['id'] ?? 0); ?>"<?php echo (int)($editMachine['id'] ?? 0) === $editMachineId ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($editMachine['machine_name'] ?? '')) . ' (' . trim((string)($editMachine['machine_no'] ?? '')) . ')'); ?></option><?php endforeach; ?></select></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.record.notes', 'Notes')); ?><input type="text" name="notes" maxlength="1000" value="<?php echo htmlspecialchars($editNotes); ?>"></label>
                                                                <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.edit', 'Edit')); ?></button>
                                                            </form>
                                                            <?php if ((int)($planRow['product_id'] ?? 0) > 0): ?>
                                                                <a class="u-muted-compact" href="/u/<?php echo $_prodSubUser; ?>/production?create_date=<?php echo urlencode((string)($planRow['plan_date'] ?? '')); ?>&amp;create_machine_id=<?php echo (int)($planRow['machine_id'] ?? 0); ?>&amp;create_product_id=<?php echo (int)($planRow['product_id'] ?? 0); ?>&amp;create_mold_id=<?php echo (int)($planRow['mold_id'] ?? 0); ?>&amp;create_revision_id=<?php echo (int)($planRow['mold_revision_id'] ?? 0); ?>#productionCreatePanel"><?php echo htmlspecialchars($this->tr('operator.production.action.edit_evidence', 'Check evidence before editing')); ?></a>
                                                            <?php endif; ?>
                                                        </details>
                                                    <?php endif; ?>
                                                    <?php if (!empty($production['can_mutate']) && !empty($planRow['can_submit'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="action" value="submit">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.submit', 'Submit')); ?></button>
                                                        </form>
                                                    <?php elseif (!empty($production['can_mutate']) && !empty($planRow['can_start']) && !empty($planRow['setup_in_progress'])): ?>
                                                        <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.setup.blocked_hint', 'Start blocked until mold setup is completed.')); ?></span>
                                                        <a class="btn" href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/machines"><?php echo htmlspecialchars($this->tr('operator.production.setup.open_machines', 'Open Machines setup')); ?></a>
                                                    <?php elseif (!empty($production['can_mutate']) && !empty($planRow['can_start']) && empty($planRow['setup_in_progress'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="new_status" value="InProgress">
                                                            <input type="hidden" name="expected_status" value="<?php echo htmlspecialchars((string)($planRow['status'] ?? '')); ?>">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.start', 'Start')); ?></button>
                                                        </form>
                                                    <?php elseif (!empty($production['can_mutate']) && !empty($planRow['can_complete'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="new_status" value="Completed">
                                                            <input type="hidden" name="expected_status" value="<?php echo htmlspecialchars((string)($planRow['status'] ?? '')); ?>">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.action.complete_reason', 'Completion note (optional)')); ?><input type="text" name="reason" maxlength="500"></label>
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.complete', 'Complete')); ?></button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.action.none', 'No action available')); ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($production['can_mutate']) && !empty($planRow['can_cancel'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="new_status" value="Cancelled">
                                                            <input type="hidden" name="expected_status" value="<?php echo htmlspecialchars((string)($planRow['status'] ?? '')); ?>">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.action.cancel_reason', 'Cancellation reason')); ?><input type="text" name="reason" maxlength="500" required></label>
                                                            <button class="btn" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.cancel', 'Cancel plan')); ?></button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if (!empty($production['can_mutate']) && !empty($planRow['can_hold'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="new_status" value="Hold">
                                                            <input type="hidden" name="expected_status" value="<?php echo htmlspecialchars((string)($planRow['status'] ?? '')); ?>">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.action.hold_reason', 'Hold reason')); ?><input type="text" name="reason" maxlength="500" required></label>
                                                            <button class="btn" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.hold', 'Hold')); ?></button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if (!empty($production['can_mutate']) && !empty($planRow['can_resume'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="new_status" value="Resume">
                                                            <input type="hidden" name="expected_status" value="<?php echo htmlspecialchars((string)($planRow['status'] ?? '')); ?>">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.resume', 'Resume')); ?></button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if (!empty($planRow['can_record'])): ?>
                                                        <?php
                                                            $recordOld = is_array($production['record_old'] ?? null) ? $production['record_old'] : [];
                                                            $recordMatchesPlan = $planId > 0 && (int)($recordOld['production_plan_id'] ?? 0) === $planId;
                                                            $recordIdentity = $recordMatchesPlan && is_string($recordOld['submission_identity'] ?? null) && trim($recordOld['submission_identity']) !== ''
                                                                ? $recordOld['submission_identity']
                                                                : 'ipm-' . bin2hex(random_bytes(16));
                                                            $recordReturnUrl = $productionReturnUrl . '?production_plan_id=' . $planId;
                                                        ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/record" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="production_plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="submission_identity" value="<?php echo htmlspecialchars($recordIdentity); ?>">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($recordReturnUrl); ?>">
                                                            <?php if (is_numeric($planRow['planned_qty'] ?? null) && (float)$planRow['planned_qty'] > 0): ?><?php $recordPlannedVal = (float)$planRow['planned_qty']; $recordPostedVal = is_numeric($planRow['posted_good_qty'] ?? null) ? (float)$planRow['posted_good_qty'] : 0.0; ?><div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>: <?php echo number_format($recordPostedVal, 2); ?> · <?php echo htmlspecialchars($this->tr('operator.production.planning.remaining', 'Remaining')); ?>: <?php echo number_format(max(0.0, $recordPlannedVal - $recordPostedVal), 2); ?><?php if ($recordPostedVal > $recordPlannedVal): ?> <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.production.planning.overproduced', 'Overproduced')); ?>: <?php echo number_format($recordPostedVal - $recordPlannedVal, 2); ?></span><?php endif; ?></div><?php endif; ?>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.date', 'Date')); ?><input type="date" name="production_date" required value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['production_date'] ?? date('Y-m-d')) : date('Y-m-d')); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.shift', 'Shift')); ?><input type="text" name="shift" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['shift'] ?? 'Day') : 'Day'); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.produced', 'Produced qty')); ?><input type="number" step="0.01" min="0" name="produced_qty" required value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['produced_qty'] ?? '') : ''); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.rejected', 'Rejected qty')); ?><input type="number" step="0.01" min="0" name="rejected_qty" required value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['rejected_qty'] ?? '0') : '0'); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.notes', 'Notes')); ?><input type="text" name="notes" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['notes'] ?? '') : ''); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.setup', 'Setup (min)')); ?><input type="number" step="0.01" min="0" name="setup_minutes" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['setup_minutes'] ?? '') : ''); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.changeover', 'Changeover (min)')); ?><input type="number" step="0.01" min="0" name="changeover_minutes" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['changeover_minutes'] ?? '') : ''); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.downtime', 'Downtime (min)')); ?><input type="number" step="0.01" min="0" name="downtime_minutes" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['downtime_minutes'] ?? '') : ''); ?>"></label>
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.record.submit', 'Record output')); ?></button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.coverage_not_calculated', 'Not calculated')); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php
                        // OH-IPM-SETUP-EVIDENCE-01: confined operator setup evidence display.
                        // Manufacturing-owned projection; Shell renders prepared values only.
                        $operatorSetupRows = [];
                        foreach ($productionQueueRows as $oqr) {
                            if (!empty($oqr['setup_evidence']) && is_array($oqr['setup_evidence'])) {
                                $operatorSetupRows[] = $oqr;
                            }
                        }
                        ?>
                        <?php if ($operatorSetupRows !== []): ?>
                        <section class="surface-card" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.title', 'Pinned engineering reference')); ?>">
                            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.title', 'Pinned engineering reference')); ?></h3>
                            <p class="work-entry-embed-subtitle"><?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.note', 'Historical engineering reference only; not a certified production instruction.')); ?></p>
                            <?php foreach ($operatorSetupRows as $oseRow): ?>
                            <?php $ose = (array)$oseRow['setup_evidence']; $oseFields = (array)($ose['fields'] ?? []); ?>
                            <div class="ui-block ose-block u-mb-10">
                                <strong><?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.plan', 'Plan')); ?> #<?php echo (int)($oseRow['id'] ?? 0); ?></strong>
                                — <?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.revision', 'Revision')); ?> #<?php echo (int)($ose['revision_id'] ?? 0); ?>
                                <?php if (($ose['mold_id'] ?? 0) > 0): ?> (mold #<?php echo (int)$ose['mold_id']; ?>)<?php endif; ?>
                                <div class="muted ose-detail">
                                    <?php
                                    $oseFmt = static function (mixed $v): string {
                                        if ($v === null || $v === '') return '-';
                                        return (string)$v;
                                    };
                                    ?>
                                    <?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.cavity', 'Cavity')); ?>: <?php echo htmlspecialchars($oseFmt($oseFields['cavity_count'] ?? null)); ?>
                                    | <?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.cycle', 'Cycle (s)')); ?>: <?php echo htmlspecialchars($oseFmt($oseFields['cycle_time_sec'] ?? null)); ?>
                                    | <?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.shot', 'Shot (g)')); ?>: <?php echo htmlspecialchars($oseFmt($oseFields['min_shot_g_required'] ?? null)); ?>
                                    | <?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.clamp', 'Clamp (ton)')); ?>: <?php echo htmlspecialchars($oseFmt($oseFields['min_clamp_ton_required'] ?? null)); ?>
                                    | <?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.runner', 'Runner')); ?>: <?php echo htmlspecialchars($oseFmt($oseFields['runner_type'] ?? null)); ?>
                                    | <?php echo htmlspecialchars($this->tr('operator.production.setup_evidence.changeover', 'Changeover (s)')); ?>: <?php echo htmlspecialchars($oseFmt($oseFields['mold_changeover_duration_sec'] ?? null)); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </section>
                        <?php endif; ?>

                        <?php $printPack = is_array($production['print_pack'] ?? null) ? $production['print_pack'] : []; ?>
                        <?php if (trim((string)($production['print_date'] ?? '')) !== ''): ?>
                        <section class="surface-card leader-print-pack" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.print.title', 'Leader print pack')); ?>">
                            <h3 class="work-entry-embed-title">🖨️ <?php echo htmlspecialchars($this->tr('operator.production.print.title', 'Leader print pack')); ?> · <?php echo htmlspecialchars((string)$production['print_date']); ?></h3>
                            <?php if (($printPack['state'] ?? '') !== 'available'): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.print.unavailable', 'Print pack is not available for this date.')); ?></p>
                            <?php else: ?>
                                <div class="ui-block">
                                    <strong>🏭 <?php echo htmlspecialchars($this->tr('operator.production.print.plans', 'Production plans')); ?></strong>
                                    <?php if ((array)($printPack['plans'] ?? []) === []): ?>
                                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.print.empty_plans', 'No production plans for this date.')); ?></p>
                                    <?php else: ?>
                                        <div class="recent-focus-table-wrap">
                                            <table class="recent-focus-table">
                                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.production.plan.part', 'Part')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.plan.qty', 'Planned Qty')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?></th></tr></thead>
                                                <tbody>
                                                    <?php foreach ((array)$printPack['plans'] as $printPlan): ?>
                                                        <?php $printPlannedVal = is_numeric($printPlan['planned_qty'] ?? null) ? (float)$printPlan['planned_qty'] : 0.0; $printPostedVal = is_numeric($printPlan['posted_good_qty'] ?? null) ? (float)$printPlan['posted_good_qty'] : 0.0; ?>
                                                        <tr><td><?php echo htmlspecialchars((string)($printPlan['part'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($printPlan['planned_qty'] ?? '0')); ?><?php if ($printPlannedVal > 0): ?><?php $printProgressPct = min(100.0, ($printPostedVal / $printPlannedVal) * 100.0); ?><div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>"><?php if ($printProgressPct > 0): ?><div class="h-bar-fill h-bar-fill--progress" style="width:<?php echo number_format($printProgressPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($printProgressPct, 2, '.', ''); ?>"></div><?php endif; ?><?php if ($printProgressPct < 100.0): ?><div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(100.0 - $printProgressPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(100.0 - $printProgressPct, 2, '.', ''); ?>"></div><?php endif; ?></div><div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>: <?php echo number_format($printPostedVal, 2); ?></div><?php endif; ?></td><td><?php echo htmlspecialchars((string)($printPlan['machine'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($printPlan['status'] ?? '-')); ?></td></tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ui-block">
                                    <strong>🛠️ <?php echo htmlspecialchars($this->tr('operator.production.print.assignments', 'Machine assignments')); ?></strong>
                                    <?php if ((array)($printPack['assignments'] ?? []) === []): ?>
                                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.print.empty_plans', 'No production plans for this date.')); ?></p>
                                    <?php else: ?>
                                        <div class="recent-focus-table-wrap">
                                            <table class="recent-focus-table">
                                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.print.plans', 'Production plans')); ?></th></tr></thead>
                                                <tbody>
                                                    <?php foreach ((array)$printPack['assignments'] as $printAssignment): ?>
                                                        <tr><td><?php echo htmlspecialchars((string)($printAssignment['machine'] ?? '-')); ?> <span class="badge"><?php echo count((array)($printAssignment['plans'] ?? [])); ?></span></td><td><?php echo htmlspecialchars(implode('; ', (array)($printAssignment['plans'] ?? []))); ?></td></tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ui-block">
                                    <strong>📶 <?php echo htmlspecialchars($this->tr('operator.production.print.stock', 'Stock and coverage')); ?></strong>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.print.coverage_basis', 'Coverage risk counts open orders for today.')); ?></p>
                                    <?php if ((array)($printPack['coverage_rows'] ?? []) === []): ?>
                                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.coverage.empty', 'No coverage risk items for today.')); ?></p>
                                    <?php else: ?>
                                        <div class="recent-focus-table-wrap">
                                            <table class="recent-focus-table">
                                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.production.coverage.part', 'Coverage Part')); ?></th><th><?php echo htmlspecialchars($this->tr('common.coverage', 'Coverage')); ?></th><th><?php echo htmlspecialchars($this->tr('common.shortage', 'Shortage')); ?></th></tr></thead>
                                                <tbody>
                                                    <?php foreach ((array)$printPack['coverage_rows'] as $printCoverageRow): ?>
                                                        <tr><td><?php echo htmlspecialchars(trim((string)($printCoverageRow['part_name'] ?? '-')) . ' (' . trim((string)($printCoverageRow['part_number'] ?? '-')) . ')'); ?></td><td><?php echo htmlspecialchars((string)($printCoverageRow['coverage_pct'] ?? '0')); ?>%</td><td><?php echo htmlspecialchars((string)($printCoverageRow['shortage_qty'] ?? '0')); ?></td></tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ui-block">
                                    <strong>👥 <?php echo htmlspecialchars($this->tr('operator.production.print.hr', 'Human resources by shift')); ?></strong>
                                    <?php $printRoster = is_array($printPack['roster'] ?? null) ? $printPack['roster'] : []; ?>
                                    <?php foreach (['day' => 'operator.production.print.day', 'night' => 'operator.production.print.night'] as $shiftKey => $shiftLabelKey): ?>
                                        <?php $shiftRows = is_array($printRoster[$shiftKey] ?? null) ? $printRoster[$shiftKey] : []; ?>
                                        <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr($shiftLabelKey, $shiftKey === 'day' ? 'Day shift' : 'Night shift')); ?> <span class="badge"><?php echo count($shiftRows); ?></span></div>
                                        <?php if ($shiftRows === []): ?>
                                            <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.print.empty_roster', 'No scheduled staff found for this date.')); ?></p>
                                        <?php else: ?>
                                            <div class="recent-focus-table-wrap">
                                                <table class="recent-focus-table">
                                                    <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.production.print.name', 'Name')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.print.shift_time', 'Shift time')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.production.print.job', 'Assignment')); ?></th></tr></thead>
                                                    <tbody>
                                                        <?php foreach ($shiftRows as $rosterRow): ?>
                                                            <tr><td><?php echo htmlspecialchars((string)($rosterRow['name'] ?? '-')); ?></td><td><?php echo htmlspecialchars(trim((string)($rosterRow['start'] ?? '')) . '–' . trim((string)($rosterRow['end'] ?? ''))); ?></td><td><?php echo htmlspecialchars((string)($rosterRow['job_label'] ?? '-')); ?></td></tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>
                        <?php endif; ?>

                        <?php if ((int)($production['production_plan_id'] ?? 0) > 0): ?>
                        <?php
                            $planPlanning = (array)($production['planning'] ?? []);
                            $planComparisonRow = is_array($planPlanning['comparison_row'] ?? null) ? $planPlanning['comparison_row'] : [];
                            $planReadiness = is_array($planPlanning['readiness'] ?? null) ? $planPlanning['readiness'] : [];
                            $planResources = is_array($planReadiness['resources'] ?? null) ? $planReadiness['resources'] : [];
                            $planSelectedRow = [];
                            foreach ($productionQueueRows as $planQueueRow) {
                                if ((int)($planQueueRow['id'] ?? 0) === (int)$production['production_plan_id']) {
                                    $planSelectedRow = $planQueueRow;
                                    break;
                                }
                            }
                            $planQty = static function ($component): string {
                                if (!is_array($component)) {
                                    return '-';
                                }
                                $value = $component['value'] ?? $component['qty'] ?? null;
                                return is_numeric($value) ? number_format((float)$value) : '-';
                            };
                            $planState = static function ($lane): string {
                                return is_array($lane) ? (string)($lane['state'] ?? 'unavailable') : 'unavailable';
                            };
                            $planBadge = function ($lane) use ($planState): string {
                                $state = $planState($lane);
                                $tone = in_array($state, ['available', 'recorded', 'calculated', 'historical_evidence', 'complete'], true)
                                    ? 'badge--success'
                                    : (in_array($state, ['unresolved', 'incomplete', 'not_authorized'], true) ? 'badge--warn' : '');
                                return '<span class="badge' . ($tone !== '' ? ' ' . $tone : '') . '">' . htmlspecialchars($this->tr('operator.production.planning.state.' . $state, $state)) . '</span>';
                            };
                            $demandBuckets = is_array($planComparisonRow['demand_buckets'] ?? null) ? $planComparisonRow['demand_buckets'] : [];
                            $stockObservation = is_array($planComparisonRow['stock_observation'] ?? null) ? $planComparisonRow['stock_observation'] : [];
                            $shortageObservation = is_array($planComparisonRow['shortage_observation'] ?? null) ? $planComparisonRow['shortage_observation'] : [];
                            $coverageObservation = is_array($planComparisonRow['coverage_observation'] ?? null) ? $planComparisonRow['coverage_observation'] : [];
                        ?>
                        <section class="surface-card no-print" id="productionPlanningPanel" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.title', 'Planning workspace')); ?>">
                            <h3 class="work-entry-embed-title">🏭 <?php echo htmlspecialchars($this->tr('operator.production.planning.title', 'Planning workspace')); ?> #<?php echo (int)$production['production_plan_id']; ?></h3>
                            <p class="work-entry-embed-subtitle"><?php echo htmlspecialchars($this->tr('operator.production.planning.subtitle', 'Demand, stock, supplies, people and machine evidence for the selected plan in one place. Figures keep their own date and scope basis.')); ?></p>
                            <?php if ($planPlanning === []): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.unavailable', 'Planning evidence is not available for this plan.')); ?></p>
                            <?php else: ?>
                                <div class="surface-card">
                                    <strong>📶 <?php echo htmlspecialchars($this->tr('operator.production.planning.demand_stock', 'Demand and stock')); ?></strong>
                                    <div class="u-muted-compact">
                                        <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_overdue', 'Overdue')); ?>: <?php echo htmlspecialchars($planQty($demandBuckets['overdue'] ?? null)); ?>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_in_window', 'In window')); ?>: <?php echo htmlspecialchars($planQty($demandBuckets['in_window'] ?? null)); ?>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_later', 'Later')); ?>: <?php echo htmlspecialchars($planQty($demandBuckets['later'] ?? null)); ?>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.bucket_undated', 'Undated')); ?>: <?php echo htmlspecialchars($planQty($demandBuckets['undated'] ?? null)); ?>
                                    </div>
                                    <?php
                                        $planDemandComponent = $planComparisonRow['open_order_demand'] ?? null;
                                        $planPlannedComponent = $planComparisonRow['planned_supply_intention'] ?? null;
                                        $planDemandQty = is_array($planDemandComponent) && is_numeric($planDemandComponent['value'] ?? $planDemandComponent['qty'] ?? null) ? (float)($planDemandComponent['value'] ?? $planDemandComponent['qty']) : null;
                                        $planPlannedQty = is_array($planPlannedComponent) && is_numeric($planPlannedComponent['value'] ?? $planPlannedComponent['qty'] ?? null) ? (float)($planPlannedComponent['value'] ?? $planPlannedComponent['qty']) : null;
                                        $planGap = ($planDemandQty !== null && $planPlannedQty !== null) ? max(0.0, $planDemandQty - $planPlannedQty) : null;
                                    ?>
                                    <div class="u-muted-compact">
                                        <?php echo htmlspecialchars($this->tr('operator.production.planning.planned_supply', 'Planned supply')); ?>: <?php echo htmlspecialchars($planQty($planComparisonRow['planned_supply_intention'] ?? null)); ?>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.posted_actual', 'Posted actual')); ?>: <?php echo htmlspecialchars($planQty($planComparisonRow['posted_actual'] ?? null)); ?><?php if ((string)($planComparisonRow['posted_actual']['state'] ?? '') !== 'recorded'): ?> (<?php echo htmlspecialchars($this->tr('operator.production.planning.state.' . (string)($planComparisonRow['posted_actual']['state'] ?? 'unavailable'), (string)($planComparisonRow['posted_actual']['state'] ?? 'unavailable'))); ?>)<?php endif; ?>
                                        <?php if ($planGap !== null): ?>· <?php echo htmlspecialchars($this->tr('operator.production.planning.gap', 'Gap to plan')); ?>: <span class="coverage-kpi-value"><?php echo number_format($planGap, 2); ?></span> · <?php echo htmlspecialchars($this->tr('operator.production.planning.suggested', 'Suggested quantity')); ?>: <?php echo number_format($planGap, 2); ?><?php endif; ?>
                                        <?php $planEarliest = trim((string)($planComparisonRow['urgency']['earliest_required_date'] ?? $planComparisonRow['coverage_observation']['required_date'] ?? '')); ?>
                                        <?php if ($planEarliest !== ''): ?>· <?php echo htmlspecialchars($this->tr('operator.production.urgent.earliest', 'Earliest required')); ?>: <?php echo htmlspecialchars($planEarliest); ?><?php endif; ?>
                                    </div>
                                    <?php if ($planDemandQty !== null && $planDemandQty > 0 && $planPlannedQty !== null): ?>
                                        <?php $planPlannedPct = min(100.0, ($planPlannedQty / $planDemandQty) * 100.0); ?>
                                        <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.planned_supply', 'Planned supply')); ?> / <?php echo htmlspecialchars($this->tr('operator.production.planning.gap', 'Gap to plan')); ?>">
                                            <?php if ($planPlannedPct > 0): ?><div class="h-bar-fill h-bar-fill--supply" style="width:<?php echo number_format($planPlannedPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($planPlannedPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                            <div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(max(0.0, 100.0 - $planPlannedPct), 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(max(0.0, 100.0 - $planPlannedPct), 2, '.', ''); ?>"></div>
                                        </div>
                                        <div class="u-muted-compact"><span class="badge badge--success"><?php echo htmlspecialchars($this->tr('operator.production.planning.planned_supply', 'Planned supply')); ?></span> <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.planning.gap', 'Gap to plan')); ?></span></div>
                                    <?php endif; ?>
                                    <div class="u-muted-compact">
                                        <?php echo htmlspecialchars($this->tr('operator.production.planning.stock', 'Stock')); ?>: <?php echo htmlspecialchars(is_numeric($stockObservation['value'] ?? null) ? number_format((float)$stockObservation['value']) : '-'); ?> (<?php echo htmlspecialchars($this->tr('operator.production.planning.state.' . (string)($stockObservation['state'] ?? 'unavailable'), (string)($stockObservation['state'] ?? 'unavailable'))); ?><?php if (trim((string)($stockObservation['observed_at'] ?? '')) !== ''): ?> · <?php echo htmlspecialchars((string)$stockObservation['observed_at']); ?><?php endif; ?>)
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.shortage', 'Shortage')); ?>: <?php echo htmlspecialchars(is_numeric($shortageObservation['value'] ?? null) ? number_format((float)$shortageObservation['value']) : '-'); ?> (<?php echo htmlspecialchars($this->tr('operator.production.planning.state.' . (string)($shortageObservation['state'] ?? 'unavailable'), (string)($shortageObservation['state'] ?? 'unavailable'))); ?>)
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.coverage', 'Order coverage')); ?>: <?php echo htmlspecialchars(is_numeric($coverageObservation['value'] ?? null) ? number_format((float)$coverageObservation['value'], 1) . '%' : '-'); ?>
                                    </div>
                                </div>
                                <?php if ($planReadiness === []): ?>
                                <div class="surface-card">
                                    <strong>🧭 <?php echo htmlspecialchars(((string)($planPlanning['readiness_state'] ?? '') === 'legacy_plan') ? $this->tr('operator.production.planning.readiness_legacy', 'Legacy plan readiness') : $this->tr('operator.production.planning.readiness_membership', 'Organization membership required')); ?></strong>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars(((string)($planPlanning['readiness_state'] ?? '') === 'legacy_plan') ? $this->tr('operator.production.planning.readiness_legacy_note', 'This is a legacy plan without an organization. Supplies, people, machine and execution readiness need an admitted organization context and are not shown; demand and stock evidence above remains available.') : $this->tr('operator.production.planning.readiness_membership_note', 'Readiness lanes need an admitted organization membership for this plan and are not shown. Demand and stock evidence above remains available.')); ?></p>
                                </div>
                                <?php else: ?>
                                <div class="surface-card">
                                    <strong>📦 <?php echo htmlspecialchars($this->tr('operator.production.planning.supplies', 'Supplies and materials')); ?></strong>
                                    <div class="u-muted-compact">
                                        <?php echo $planBadge($planResources['material_requirements'] ?? null); ?>
                                        <?php if (isset($planResources['material_live_estimate'])): ?>· <?php echo $planBadge($planResources['material_live_estimate']); ?><?php endif; ?>
                                        · <?php echo $planBadge($planResources['inventory'] ?? null); ?>
                                    </div>
                                    <?php $materialEstimate = is_array($planResources['material_requirements']['estimate'] ?? null) ? $planResources['material_requirements']['estimate'] : []; ?>
                                    <?php if ($materialEstimate !== []): ?>
                                        <div class="u-muted-compact">
                                            <?php echo htmlspecialchars($this->tr('operator.production.planning.gross', 'Gross')); ?>: <?php echo htmlspecialchars(is_numeric($materialEstimate['gross_material'] ?? null) ? number_format((float)$materialEstimate['gross_material'], 2) : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.net', 'Net')); ?>: <?php echo htmlspecialchars(is_numeric($materialEstimate['net_material'] ?? null) ? number_format((float)$materialEstimate['net_material'], 2) : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.virgin', 'Virgin')); ?>: <?php echo htmlspecialchars(is_numeric($materialEstimate['virgin_material'] ?? null) ? number_format((float)$materialEstimate['virgin_material'], 2) : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.regrind', 'Regrind')); ?>: <?php echo htmlspecialchars(is_numeric($materialEstimate['regrind_material'] ?? null) ? number_format((float)$materialEstimate['regrind_material'], 2) : '-'); ?>
                                            <?php if (trim((string)($materialEstimate['unit'] ?? '')) !== ''): ?>(<?php echo htmlspecialchars((string)$materialEstimate['unit']); ?>)<?php endif; ?>
                                            <?php $virginQty = is_numeric($materialEstimate['virgin_material'] ?? null) ? (float)$materialEstimate['virgin_material'] : 0.0; $regrindQty = is_numeric($materialEstimate['regrind_material'] ?? null) ? (float)$materialEstimate['regrind_material'] : 0.0; $materialMixTotal = $virginQty + $regrindQty; ?>
                                            <?php if ($materialMixTotal > 0): ?>
                                                <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.virgin', 'Virgin')); ?> / <?php echo htmlspecialchars($this->tr('operator.production.planning.regrind', 'Regrind')); ?>">
                                                    <?php if ($virginQty > 0): ?><div class="h-bar-fill h-bar-fill--virgin" style="width:<?php echo number_format(($virginQty / $materialMixTotal) * 100.0, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(($virginQty / $materialMixTotal) * 100.0, 2, '.', ''); ?>"></div><?php endif; ?>
                                                    <?php if ($regrindQty > 0): ?><div class="h-bar-fill h-bar-fill--regrind" style="width:<?php echo number_format(($regrindQty / $materialMixTotal) * 100.0, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(($regrindQty / $materialMixTotal) * 100.0, 2, '.', ''); ?>"></div><?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="surface-card">
                                    <strong>👥 <?php echo htmlspecialchars($this->tr('operator.production.planning.people', 'People')); ?></strong>
                                    <div class="u-muted-compact"><?php echo $planBadge($planResources['staffing'] ?? null); ?> · <?php echo $planBadge($planResources['production_capacity'] ?? null); ?></div>
                                    <?php
                                        $laborLive = is_array($planResources['production_capacity_live']['labor'] ?? null) ? $planResources['production_capacity_live']['labor'] : [];
                                        $laborHist = is_array($planResources['production_capacity']['labor'] ?? null) ? $planResources['production_capacity']['labor'] : [];
                                        $laborUse = $laborLive !== [] ? $laborLive : $laborHist;
                                    ?>
                                    <?php if ($laborUse !== []): ?>
                                        <div class="u-muted-compact">
                                            <?php echo htmlspecialchars($this->tr('operator.production.planning.operators', 'Operators / machine')); ?>: <?php echo htmlspecialchars(is_numeric($laborUse['operators_per_machine'] ?? null) ? (string)(int)$laborUse['operators_per_machine'] : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.operator_hours', 'Operator hours')); ?>: <?php echo htmlspecialchars(is_numeric($laborUse['required_operator_hours'] ?? null) ? number_format((float)$laborUse['required_operator_hours'], 2) : '-'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (isset($planResources['staffing']['scheduled_count'])): ?>
                                        <div class="u-muted-compact">
                                            <?php echo htmlspecialchars($this->tr('operator.production.planning.scheduled_staff', 'Scheduled staff')); ?>: <?php echo htmlspecialchars((string)(int)$planResources['staffing']['scheduled_count']); ?><?php if (trim((string)($planResources['staffing']['scheduled_date'] ?? '')) !== ''): ?> (<?php echo htmlspecialchars((string)$planResources['staffing']['scheduled_date']); ?>)<?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="surface-card">
                                    <strong>🛠️ <?php echo htmlspecialchars($this->tr('operator.production.planning.machine', 'Machine')); ?></strong>
                                    <div class="u-muted-compact">
                                        <?php echo $planBadge($planResources['machine_availability'] ?? null); ?>
                                        · <?php echo $planBadge($planResources['machine_compatibility'] ?? null); ?>
                                    </div>
                                    <?php
                                        $machineAvailability = is_array($planResources['machine_availability'] ?? null) ? $planResources['machine_availability'] : [];
                                        $machineDetailParts = [];
                                        if (trim((string)($machineAvailability['reason'] ?? '')) !== '') {
                                            $machineDetailParts[] = $this->tr('operator.machines.availability.reason.' . trim((string)$machineAvailability['reason']), (string)$machineAvailability['reason']);
                                        }
                                        if (trim((string)($machineAvailability['observed_at'] ?? '')) !== '') {
                                            $machineDetailParts[] = (string)$machineAvailability['observed_at'];
                                        }
                                        if (is_array($machineAvailability['open_intervention'] ?? null) && trim((string)($machineAvailability['open_intervention']['reason_code'] ?? '')) !== '') {
                                            $machineDetailParts[] = (string)$machineAvailability['open_intervention']['reason_code'];
                                        }
                                    ?>
                                    <?php if ($machineDetailParts !== []): ?>
                                        <div class="u-muted-compact"><?php echo htmlspecialchars(implode(' · ', $machineDetailParts)); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="surface-card">
                                    <strong>🏭 <?php echo htmlspecialchars($this->tr('operator.production.planning.execution', 'Execution')); ?></strong>
                                    <div class="u-muted-compact"><?php echo $planBadge($planReadiness['execution'] ?? null); ?> · <?php echo $planBadge($planReadiness['release'] ?? null); ?></div>
                                    <?php
                                        $executionPostedQty = $planReadiness['execution']['posted_good_qty'] ?? null;
                                        $executionRemainingQty = $planReadiness['execution']['remaining_target_qty'] ?? null;
                                        $executionPct = (is_numeric($executionPostedQty) && is_numeric($executionRemainingQty) && ((float)$executionPostedQty + (float)$executionRemainingQty) > 0)
                                            ? round(((float)$executionPostedQty / ((float)$executionPostedQty + (float)$executionRemainingQty)) * 100, 1)
                                            : null;
                                    ?>
                                    <?php if ($executionPct !== null || is_numeric($executionPostedQty) || is_numeric($executionRemainingQty)): ?>
                                        <div class="u-muted-compact">
                                            <?php if ($executionPct !== null): ?><span class="coverage-kpi-value"><?php echo number_format($executionPct, 1); ?>%</span> · <?php endif; ?>
                                        <?php if ($executionPct !== null): ?><div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>"><div class="h-bar-fill h-bar-fill--progress" style="width:<?php echo number_format($executionPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($executionPct, 2, '.', ''); ?>"></div></div><?php endif; ?><?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>: <?php echo htmlspecialchars(is_numeric($executionPostedQty) ? number_format((float)$executionPostedQty, 2) : '-'); ?>
                                            · <?php echo htmlspecialchars($this->tr('operator.production.planning.remaining', 'Remaining')); ?>: <?php echo htmlspecialchars(is_numeric($executionRemainingQty) ? number_format((float)$executionRemainingQty, 2) : '-'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php $disruptionImpact = is_array($planPlanning['disruption_impact'] ?? null) ? $planPlanning['disruption_impact'] : []; ?>
                                <?php if (($disruptionImpact['state'] ?? '') === 'available'): ?>
                                <div class="surface-card">
                                    <strong>⚠️ <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.title', 'Disruption impact')); ?></strong>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.intro', 'If a key resource for this plan becomes unavailable, the effects below are derived from current assignments. Nothing is reassigned automatically.')); ?></p>
                                    <?php
                                        $impactMachine = is_array($disruptionImpact['machine'] ?? null) ? $disruptionImpact['machine'] : [];
                                        $impactMold = is_array($disruptionImpact['mold'] ?? null) ? $disruptionImpact['mold'] : [];
                                        $impactMaterials = is_array($disruptionImpact['materials'] ?? null) ? $disruptionImpact['materials'] : [];
                                        $impactLine = static function (array $sibling): string {
                                            return '#' . (int)($sibling['id'] ?? 0) . ' · ' . (string)($sibling['date'] ?? '') . ' · ' . trim((string)($sibling['product_name'] ?? '') . ' (' . trim((string)($sibling['product_number'] ?? '')) . ')', ' ()') . ' · ' . (string)($sibling['status'] ?? '') . ' · ' . number_format((float)($sibling['remaining_qty'] ?? 0), 2);
                                        };
                                    ?>
                                    <?php
                                        $impactMachineQty = 0.0;
                                        foreach ((array)($impactMachine['siblings'] ?? []) as $impactSiblingRow) {
                                            if (is_array($impactSiblingRow)) { $impactMachineQty += (float)($impactSiblingRow['remaining_qty'] ?? 0); }
                                        }
                                        $impactMoldQty = 0.0;
                                        foreach ((array)($impactMold['siblings'] ?? []) as $impactSiblingRow) {
                                            if (is_array($impactSiblingRow)) { $impactMoldQty += (float)($impactSiblingRow['remaining_qty'] ?? 0); }
                                        }
                                        $impactShortMaterials = array_values(array_filter((array)($impactMaterials['rows'] ?? []), static fn ($m): bool => is_array($m) && ($m['shortfall_qty'] ?? null) !== null && (float)$m['shortfall_qty'] > 0));
                                    ?>
                                    <div class="u-muted-compact">
                                        <strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.cross_title', 'Cross-resource impact')); ?></strong>:
                                        <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.machine', 'Same-machine plans')); ?> <?php echo count((array)($impactMachine['siblings'] ?? [])); ?> · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.qty_at_risk', 'Quantity at risk')); ?> <?php echo number_format($impactMachineQty, 2); ?><?php if ((int)(($disruptionImpact['plan'] ?? [])['machine_id'] ?? 0) > 0): ?> · <a href="/u/<?php echo $_prodSubUser; ?>/machines?machine_id=<?php echo (int)(($disruptionImpact['plan'] ?? [])['machine_id'] ?? 0); ?>"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.view_machine', 'View machine impact')); ?></a><?php endif; ?>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.mold', 'Same-mold plans')); ?> <?php echo ($impactMold['state'] ?? '') === 'not_pinned' ? htmlspecialchars($this->tr('operator.production.planning.disrupt.not_pinned', 'This plan has no pinned mold.')) : (count((array)($impactMold['siblings'] ?? [])) . ' · ' . htmlspecialchars($this->tr('operator.production.planning.disrupt.qty_at_risk', 'Quantity at risk')) . ' ' . number_format($impactMoldQty, 2)); ?>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.materials', 'Materials for remaining quantity')); ?>: <?php echo count($impactShortMaterials); ?> <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.shortfall', 'Shortfall')); ?><?php foreach ($impactShortMaterials as $impactShortMaterial): ?> · <a href="/u/<?php echo $_prodSubUser; ?>/materials?material_id=<?php echo (int)($impactShortMaterial['material_id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($impactShortMaterial['name'] ?? '-'))); ?></a><?php endforeach; ?>
                                    </div>
                                    <div class="u-muted-compact">
                                        <strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.machine', 'Same-machine plans')); ?></strong>:
                                        <?php if (($impactMachine['siblings'] ?? []) !== []): ?>
                                            <?php foreach ((array)$impactMachine['siblings'] as $impactSibling): ?><?php if (is_array($impactSibling)): ?><?php echo htmlspecialchars($impactLine($impactSibling)); ?><br><?php endif; ?><?php endforeach; ?>
                                        <?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.none', 'No other active plans share this resource.')); ?><?php endif; ?>
                                    </div>
                                    <div class="u-muted-compact">
                                        <strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.mold', 'Same-mold plans')); ?></strong>:
                                        <?php if (($impactMold['state'] ?? '') === 'not_pinned'): ?><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.not_pinned', 'This plan has no pinned mold.')); ?>
                                        <?php elseif (($impactMold['siblings'] ?? []) !== []): ?>
                                            <?php foreach ((array)$impactMold['siblings'] as $impactSibling): ?><?php if (is_array($impactSibling)): ?><?php echo htmlspecialchars($impactLine($impactSibling)); ?><br><?php endif; ?><?php endforeach; ?>
                                        <?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.none', 'No other active plans share this resource.')); ?><?php endif; ?>
                                        <?php if ((int)(($disruptionImpact['plan'] ?? [])['mold_id'] ?? 0) > 0): ?><br><a href="/u/<?php echo $_prodSubUser; ?>/production?production_plan_id=<?php echo (int)$production['production_plan_id']; ?>&mold_id=<?php echo (int)(($disruptionImpact['plan'] ?? [])['mold_id'] ?? 0); ?>#productionPlanningPanel"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.view_mold', 'View mold impact')); ?></a><?php endif; ?>
                                    </div>
                                    <div class="u-muted-compact">
                                        <strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.materials', 'Materials for remaining quantity')); ?></strong>:
                                        <?php if (($impactMaterials['rows'] ?? []) !== []): ?>
                                            <?php foreach ((array)$impactMaterials['rows'] as $impactMaterial): ?><?php if (is_array($impactMaterial)): ?><?php echo htmlspecialchars(trim((string)($impactMaterial['name'] ?? '-')) . ' (' . trim((string)($impactMaterial['code'] ?? '')) . ')'); ?>: <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.required', 'Required')); ?> <?php echo number_format((float)($impactMaterial['required_qty'] ?? 0), 2); ?> <?php echo htmlspecialchars((string)($impactMaterial['unit'] ?? '')); ?> · <?php echo htmlspecialchars($this->tr('operator.materials.col.on_hand', 'On Hand')); ?> <?php echo $impactMaterial['on_hand_qty'] === null ? '-' : number_format((float)$impactMaterial['on_hand_qty'], 2); ?><?php if (($impactMaterial['shortfall_qty'] ?? null) !== null && (float)$impactMaterial['shortfall_qty'] > 0): ?> · <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.shortfall', 'Shortfall')); ?> <?php echo number_format((float)$impactMaterial['shortfall_qty'], 2); ?></span><?php endif; ?><br><?php endif; ?><?php endforeach; ?>
                                        <?php else: ?><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.none', 'No other active plans share this resource.')); ?><?php endif; ?>
                                    </div>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.unknown', 'People absence and alternative feasibility cannot be determined from current evidence (compatibility and authorization re-evaluation required).')); ?></p>
                                </div>
                                <?php endif; ?>
                                <?php $moldImpact = is_array($planPlanning['mold_impact'] ?? null) ? $planPlanning['mold_impact'] : []; ?>
                                <?php if (($moldImpact['state'] ?? '') === 'available'): ?>
                                <div class="surface-card">
                                    <strong>⚠️ <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.mold_title', 'If this mold becomes unavailable')); ?></strong>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars(trim((string)(($moldImpact['mold'] ?? [])['name'] ?? '')) . ' (' . trim((string)(($moldImpact['mold'] ?? [])['code'] ?? '')) . ')'); ?> · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.mold_intro', 'Active plans pinned to this mold, with changeover estimates from pinned revisions. Nothing is reassigned automatically.')); ?></p>
                                    <p class="u-muted-compact"><a href="/u/<?php echo $_prodSubUser; ?>/impact?type=mold&id=<?php echo (int)(($moldImpact['mold'] ?? [])['id'] ?? 0); ?>"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.view_mold', 'View mold impact')); ?></a></p>
                                    <p class="u-muted-compact">
                                        <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.affected', 'Affected plans')); ?>: <span class="coverage-kpi-value"><?php echo (int)(($moldImpact['totals'] ?? [])['affected_count'] ?? 0); ?></span>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.qty_at_risk', 'Quantity at risk')); ?>: <?php echo number_format((float)(($moldImpact['totals'] ?? [])['remaining_qty'] ?? 0), 2); ?>
                                        · <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.changeover', 'Changeover estimate')); ?>: <?php echo number_format((float)(($moldImpact['totals'] ?? [])['changeover_total_sec'] ?? 0), 0); ?>s (<?php echo (int)(($moldImpact['totals'] ?? [])['changeover_known_count'] ?? 0); ?> <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.known', 'known')); ?> · <?php echo (int)(($moldImpact['totals'] ?? [])['changeover_unknown_count'] ?? 0); ?> <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.unknown_short', 'unknown')); ?>)
                                    </p>
                                    <?php if ((array)($moldImpact['plans'] ?? []) !== []): ?>
                                    <div class="coverage-orders-table-wrap">
                                        <table class="coverage-orders-table">
                                            <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan', 'Plan')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.materials.col.material', 'Material')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.plan_date', 'Plan Date')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.production.planning.remaining', 'Remaining')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.changeover', 'Changeover estimate')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.machines.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                            <tbody>
                                                <?php foreach ((array)$moldImpact['plans'] as $moldPlan): ?>
                                                <?php if (!is_array($moldPlan)) { continue; } ?>
                                                <tr>
                                                    <td>#<?php echo (int)($moldPlan['id'] ?? 0); ?></td>
                                                    <td><a href="/u/<?php echo $_prodSubUser; ?>/parts/detail?part_id=<?php echo (int)($moldPlan['product_id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($moldPlan['product_name'] ?? '-')) . ' (' . trim((string)($moldPlan['product_number'] ?? '-')) . ')'); ?></a></td>
                                                    <td><?php echo htmlspecialchars((string)($moldPlan['date'] ?? '-')); ?></td>
                                                    <td class="num"><?php echo number_format((float)($moldPlan['remaining_qty'] ?? 0), 2); ?></td>
                                                    <td class="num"><?php echo ($moldPlan['changeover_sec'] ?? null) === null ? '-' : number_format((float)$moldPlan['changeover_sec'], 0) . 's'; ?></td>
                                                    <td><?php echo htmlspecialchars((string)($moldPlan['status'] ?? '-')); ?></td>
                                                    <td><a href="/u/<?php echo $_prodSubUser; ?>/production?production_plan_id=<?php echo (int)($moldPlan['id'] ?? 0); ?>#productionPlanningPanel"><?php echo htmlspecialchars($this->tr('operator.machines.exceptions.open', 'Open')); ?></a></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php else: ?>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.none', 'No other active plans share this resource.')); ?></p>
                                    <?php endif; ?>
                                    <?php if ((($moldImpact['alternatives'] ?? [])['state'] ?? '') === 'assessed'): ?>
                                    <?php
                                        $moldAltMachines = (array)(($moldImpact['alternatives'] ?? [])['machines'] ?? []);
                                        $moldAltGrouped = ['compatible_represented' => [], 'incompatible' => [], 'unresolved' => []];
                                        foreach ($moldAltMachines as $altMachine) {
                                            if (!is_array($altMachine)) { continue; }
                                            $moldAltClass = (string)($altMachine['classification'] ?? 'unresolved');
                                            $moldAltGrouped[$moldAltClass][] = $altMachine;
                                        }
                                        $moldAltLine = function (array $altMachine): string {
                                            $reasonLabels = [];
                                            foreach (array_slice((array)($altMachine['reasons'] ?? []), 0, 3) as $reasonCode) {
                                                $reasonLabels[] = $this->tr('operator.machines.availability.reason.' . $reasonCode, (string)$reasonCode);
                                            }
                                            $line = trim((string)($altMachine['machine_no'] ?? '') . ' - ' . trim((string)($altMachine['machine_name'] ?? ''))) . ($reasonLabels !== [] ? ' · ' . implode(' · ', $reasonLabels) : '');
                                            $altAvailability = is_array($altMachine['availability'] ?? null) ? (array)$altMachine['availability'] : [];
                                            $altState = trim((string)($altAvailability['state'] ?? ''));
                                            if ($altState !== '') {
                                                $line .= ' · ' . $this->tr('operator.machines.availability.' . $altState, $altState);
                                            }
                                            if (is_array($altAvailability['open_intervention'] ?? null)) {
                                                $line .= ' · ' . $this->tr('operator.machines.availability.reason.' . trim((string)(($altAvailability['open_intervention'] ?? [])['reason_code'] ?? '')), trim((string)(($altAvailability['open_intervention'] ?? [])['reason_code'] ?? '')));
                                            }
                                            $altWorkload = is_array($altMachine['workload'] ?? null) ? (array)$altMachine['workload'] : [];
                                            if (($altWorkload['active_count'] ?? null) !== null) {
                                                $line .= ' · ' . (int)$altWorkload['active_count'] . ' ' . $this->tr('operator.production.planning.disrupt.workload', 'active plans');
                                                if (($altWorkload['overlap_count'] ?? null) !== null) {
                                                    $line .= ' · ' . (int)$altWorkload['overlap_count'] . ' ' . $this->tr('operator.production.planning.disrupt.overlapping', 'overlapping');
                                                }
                                                if (($altWorkload['overlap_est_hours'] ?? null) !== null && (float)$altWorkload['overlap_est_hours'] > 0) {
                                                    $line .= ' · ' . $this->tr('operator.production.planning.disrupt.est_hours', 'est.') . ' ' . number_format((float)$altWorkload['overlap_est_hours'], 2) . 'h';
                                                }
                                            }
                                            $altInterventions = is_array($altMachine['interventions'] ?? null) ? (array)$altMachine['interventions'] : [];
                                            if (($altInterventions['state'] ?? '') === 'confirmed_overlap') {
                                                $interventionReasons = [];
                                                foreach (array_slice((array)($altInterventions['overlapping'] ?? []), 0, 3) as $interventionRow) {
                                                    if (is_array($interventionRow) && trim((string)($interventionRow['reason_code'] ?? '')) !== '') {
                                                        $interventionReasons[] = $this->tr('operator.machines.availability.reason.' . trim((string)$interventionRow['reason_code']), trim((string)$interventionRow['reason_code']));
                                                    }
                                                }
                                                $line .= ' · ' . count((array)($altInterventions['overlapping'] ?? [])) . ' ' . $this->tr('operator.production.planning.disrupt.interventions', 'intervention overlaps') . ($interventionReasons !== [] ? ': ' . implode(', ', $interventionReasons) : '');
                                            } elseif (($altInterventions['state'] ?? '') === 'none_recorded') {
                                                $line .= ' · ' . $this->tr('operator.production.planning.disrupt.no_interventions', 'no intervention overlap recorded');
                                            }
                                            if (($altMachine['mold_changeover_duration_sec'] ?? null) !== null && trim((string)$altMachine['mold_changeover_duration_sec']) !== '') {
                                                $line .= ' · ' . $this->tr('operator.production.planning.disrupt.changeover', 'Changeover estimate') . ' ' . number_format((float)$altMachine['mold_changeover_duration_sec'], 0) . 's';
                                            }
                                            return (isset($altMachine['rank']) ? '#' . (int)$altMachine['rank'] . ' ' : '') . $line;
                                        };
                                    ?>
                                    <p class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.assessed_title', 'Compatibility-assessed machines')); ?></strong> <?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.assessed_note', 'Technical compatibility only — availability and schedule feasibility are not assessed.')); ?></p>
                                    <div class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.compatible', 'Compatible (represented checks passed)')); ?></strong> (<?php echo count($moldAltGrouped['compatible_represented']); ?>):
                                        <?php foreach ($moldAltGrouped['compatible_represented'] as $altMachine): ?><?php echo htmlspecialchars($moldAltLine($altMachine)); ?><?php echo !empty($altMachine['eligible']) ? ' · ' . htmlspecialchars($this->tr('operator.production.planning.disrupt.eligible', 'product-eligible')) : ''; ?><br><?php endforeach; ?>
                                    </div>
                                    <div class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.incompatible', 'Incompatible')); ?></strong> (<?php echo count($moldAltGrouped['incompatible']); ?>):
                                        <?php foreach ($moldAltGrouped['incompatible'] as $altMachine): ?><?php echo htmlspecialchars($moldAltLine($altMachine)); ?><br><?php endforeach; ?>
                                    </div>
                                    <div class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.unresolved', 'Unresolved')); ?></strong> (<?php echo count($moldAltGrouped['unresolved']); ?>):
                                        <?php foreach ($moldAltGrouped['unresolved'] as $altMachine): ?><?php echo htmlspecialchars($moldAltLine($altMachine)); ?><br><?php endforeach; ?>
                                    </div>
                                    <?php elseif ((($moldImpact['alternatives'] ?? [])['state'] ?? '') === 'estimated' && ((($moldImpact['alternatives'] ?? [])['machines'] ?? []) !== [])): ?>
                                    <p class="u-muted-compact"><strong><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.eligible_machines', 'Product-eligible machines (mold fit not assessed)')); ?>:</strong>
                                        <?php foreach ((array)(($moldImpact['alternatives'] ?? [])['machines'] ?? []) as $altMachine): ?><?php if (is_array($altMachine)): ?><?php echo htmlspecialchars(trim((string)($altMachine['machine_no'] ?? '') . ' - ' . trim((string)($altMachine['machine_name'] ?? '')))); ?><br><?php endif; ?><?php endforeach; ?>
                                    </p>
                                    <?php else: ?>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.disrupt.unknown', 'People absence and alternative feasibility cannot be determined from current evidence (compatibility and authorization re-evaluation required).')); ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($planSelectedRow !== []): ?>
                                <div class="surface-card">
                                    <strong><?php echo htmlspecialchars($this->tr('operator.production.planning.current', 'Current plan')); ?></strong>
                                    <div class="u-muted-compact">
                                        <?php echo htmlspecialchars((string)($planSelectedRow['plan_date'] ?? '')); ?>
                                        · <?php echo htmlspecialchars((string)($planSelectedRow['planned_qty'] ?? '0')); ?>
                                        · <?php echo htmlspecialchars((string)($planSelectedRow['machine_label'] ?? '-')); ?>
                                        · <?php echo htmlspecialchars((string)($planSelectedRow['status'] ?? '-')); ?>
                                    </div>
                                    <?php $currentPlannedVal = is_numeric($planSelectedRow['planned_qty'] ?? null) ? (float)$planSelectedRow['planned_qty'] : 0.0; $currentPostedVal = is_numeric($planSelectedRow['posted_good_qty'] ?? null) ? (float)$planSelectedRow['posted_good_qty'] : 0.0; ?>
                                    <?php if ($currentPlannedVal > 0): ?>
                                        <?php $currentProgressPct = min(100.0, ($currentPostedVal / $currentPlannedVal) * 100.0); ?>
                                        <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>">
                                            <?php if ($currentProgressPct > 0): ?><div class="h-bar-fill h-bar-fill--progress" style="width:<?php echo number_format($currentProgressPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($currentProgressPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                            <?php if ($currentProgressPct < 100.0): ?><div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(100.0 - $currentProgressPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(100.0 - $currentProgressPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                        </div>
                                        <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.planning.posted_good', 'Posted good')); ?>: <?php echo number_format($currentPostedVal, 2); ?> · <?php echo htmlspecialchars($this->tr('operator.production.planning.remaining', 'Remaining')); ?>: <?php echo number_format(max(0.0, $currentPlannedVal - $currentPostedVal), 2); ?><?php if ($currentPostedVal > $currentPlannedVal): ?> <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.production.planning.overproduced', 'Overproduced')); ?>: <?php echo number_format($currentPostedVal - $currentPlannedVal, 2); ?></span><?php endif; ?></div>
                                    <?php endif; ?>
                                    <div class="production-focus-actions u-mt-6">
                                        <?php if (!empty($planSelectedRow['can_edit'])): ?>
                                            <a class="btn ok" href="#plan-row-<?php echo (int)($planSelectedRow['id'] ?? 0); ?>"><?php echo htmlspecialchars($this->tr('operator.production.planning.adjust', 'Adjust this plan')); ?></a>
                                        <?php else: ?>
                                            <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.action.none', 'No action available')); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </section>
                        <?php endif; ?>

                        <?php if ((int)($production['production_plan_id'] ?? 0) > 0): ?>
                        <div class="recent-focus-table-wrap no-print">
                            <h3><?php echo htmlspecialchars($this->tr('operator.production.recorded.title', 'Recorded entries')); ?> #<?php echo (int)$production['production_plan_id']; ?></h3>
                            <?php if ((string)($production['recorded_entries_state'] ?? '') === 'denied'): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.denied', 'Recorded entries are not available for your assignments.')); ?></p>
                                <p class="u-muted-compact"><a href="/u/<?php echo $_prodSubUser; ?>/qc<?php echo (int)($production['production_plan_id'] ?? 0) > 0 ? '?production_plan_id=' . (int)$production['production_plan_id'] : ''; ?>"><?php echo htmlspecialchars($this->tr('operator.production.recorded.denied_qc_hint', 'See inspection status in the QC workspace')); ?></a></p>
                            <?php elseif ((string)($production['recorded_entries_state'] ?? '') === 'unavailable'): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.unavailable', 'Recorded entries are not available for this plan.')); ?></p>
                            <?php elseif ((string)($production['recorded_entries_state'] ?? '') === 'ready'): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.preview_note', 'Showing the 20 most recent entries; status counts cover all recorded entries for this plan.')); ?></p>
                                <?php if ((array)($production['recorded_status_summary'] ?? []) !== []): ?>
                                    <div class="u-muted-compact">
                                        <?php foreach ((array)$production['recorded_status_summary'] as $recordedStatusRow): ?>
                                            <span><?php echo htmlspecialchars((string)($recordedStatusRow['status'] ?? '-')); ?>: <?php echo (int)($recordedStatusRow['n'] ?? 0); ?><?php if ((string)($recordedStatusRow['status'] ?? '') === 'Posted'): ?><?php if (!empty($recordedStatusRow['incomplete_posted'])): ?> <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.recorded.posted_incomplete', 'quantities incomplete')); ?></span><?php else: ?> (<?php echo number_format((float)($recordedStatusRow['posted_good_qty'] ?? 0)) . ' ' . htmlspecialchars($this->tr('operator.production.recorded.posted_good', 'posted good qty')); ?>)<?php endif; ?><?php endif; ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php $lifecycleEntries = array_values(array_filter((array)$production['recorded_entries'], static fn($row): bool => is_array($row) && (array)($row['lifecycle_actions'] ?? []) !== [])); ?>
                                <?php if ($lifecycleEntries !== []): ?>
                                    <div class="u-muted-compact">
                                        <strong><?php echo htmlspecialchars($this->tr('operator.production.entry_actions.title', 'Entry status actions')); ?></strong>
                                        <?php foreach ($lifecycleEntries as $lifecycleEntry): ?>
                                            <div>
                                                #<?php echo (int)($lifecycleEntry['id'] ?? 0); ?> (<?php echo htmlspecialchars((string)($lifecycleEntry['status'] ?? '')); ?>):
                                                <?php foreach ((array)$lifecycleEntry['lifecycle_actions'] as $lifecycleAction): ?>
                                                    <?php $lifecycleTarget = (string)($lifecycleAction['target'] ?? ''); ?>
                                                    <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/entry/lifecycle" class="u-inline-form">
                                                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                        <input type="hidden" name="id" value="<?php echo (int)($lifecycleEntry['id'] ?? 0); ?>">
                                                        <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars('/u/' . urlencode((string)($data['username'] ?? '')) . '/production?production_plan_id=' . (int)($production['production_plan_id'] ?? 0)); ?>">
                                                        <input type="hidden" name="expected_status" value="<?php echo htmlspecialchars((string)($lifecycleEntry['status'] ?? '')); ?>">
                                                        <input type="hidden" name="target_status" value="<?php echo htmlspecialchars($lifecycleTarget); ?>">
                                                        <button class="btn" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.entry_action.' . strtolower($lifecycleTarget), $lifecycleTarget)); ?></button>
                                                    </form>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($production['can_prepare_dispatch_draft'])): ?>
                                    <div class="u-muted-compact">
                                        <strong><?php echo htmlspecialchars($this->tr('operator.dispatch.draft_action.title', 'Prepare Draft dispatch')); ?></strong>
                                        <?php foreach ((array)$production['recorded_entries'] as $prepEntry): ?>
                                            <?php if (empty($prepEntry['can_prepare_dispatch_draft'])) { continue; } ?>
                                            <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/dispatch/create" class="u-inline-form">
                                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                <input type="hidden" name="production_entry_id" value="<?php echo (int)($prepEntry['id'] ?? 0); ?>">
                                                <input type="hidden" name="dispatch_date" value="<?php echo date('Y-m-d'); ?>">
                                                <input type="hidden" name="dispatchable_qty" value="<?php echo htmlspecialchars((string)($prepEntry['good_qty'] ?? 0)); ?>">
                                                <input type="hidden" name="remarks" value="Draft preparation from recorded entry">
                                                <button class="btn" type="submit">#<?php echo (int)($prepEntry['id'] ?? 0); ?> <?php echo htmlspecialchars($this->tr('operator.dispatch.draft_action.submit', 'Prepare Draft')); ?></button>
                                            </form>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ((array)($production['recorded_entries'] ?? []) === []): ?>
                                    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.empty', 'No production recorded for this plan yet.')); ?></p>
                                <?php else: ?>
                                    <table class="recent-focus-table">
                                        <thead>
                                            <tr>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.recorded.date', 'Date')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.recorded.shift', 'Shift')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.record.produced', 'Produced qty')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.record.rejected', 'Rejected qty')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.recorded.good', 'Good qty')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.recorded.setup', 'Setup (min)')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.recorded.changeover', 'Changeover (min)')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?></th>
                                                <th><?php echo htmlspecialchars($this->tr('operator.production.recorded.qc', 'QC evidence')); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ((array)$production['recorded_entries'] as $recordedEntry): ?>
                                                <?php $qcEvidence = is_array($recordedEntry['qc_evidence'] ?? null) ? $recordedEntry['qc_evidence'] : ['state' => 'unavailable_under_authorization', 'rows' => []]; ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['production_date'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['shift'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['produced_qty'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['rejected_qty'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['good_qty'] ?? '')); ?>
                                                        <?php $entryProducedVal = is_numeric($recordedEntry['produced_qty'] ?? null) ? (float)$recordedEntry['produced_qty'] : 0.0; $entryGoodVal = is_numeric($recordedEntry['good_qty'] ?? null) ? (float)$recordedEntry['good_qty'] : 0.0; $entryRejectedVal = is_numeric($recordedEntry['rejected_qty'] ?? null) ? (float)$recordedEntry['rejected_qty'] : 0.0; ?>
                                                        <?php if ($entryProducedVal > 0): ?>
                                                            <?php $entryGoodPct = min(100.0, ($entryGoodVal / $entryProducedVal) * 100.0); $entryRejectedPct = min(100.0 - $entryGoodPct, ($entryRejectedVal / $entryProducedVal) * 100.0); ?>
                                                            <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.recorded.good', 'Good qty')); ?>">
                                                                <?php if ($entryGoodPct > 0): ?><div class="h-bar-fill h-bar-fill--progress" style="width:<?php echo number_format($entryGoodPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($entryGoodPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                                <?php if ($entryRejectedPct > 0): ?><div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format($entryRejectedPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($entryRejectedPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                            </div>
                                                        <?php endif; ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['setup_minutes'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['changeover_minutes'] ?? '')); ?></td>
                                                    <td><span class="badge<?php echo match (strtolower(trim((string)($recordedEntry['status'] ?? '')))) { 'posted' => ' badge--success', 'open' => ' badge--active', 'draft' => ' badge--warn', 'cancelled', 'canceled' => ' badge--danger', default => '' }; ?>"><?php echo htmlspecialchars((string)($recordedEntry['status'] ?? '-')); ?></span></td>
                                                    <td><?php echo htmlspecialchars(trim((string)($recordedEntry['machine_no'] ?? '')) . ' ' . trim((string)($recordedEntry['machine_name'] ?? ''))); ?></td>
                                                    <td>
                                                        <?php if (($qcEvidence['state'] ?? '') === 'available'): ?>
                                                            <?php foreach (array_slice((array)($qcEvidence['rows'] ?? []), 0, 10) as $qcRow): ?>
                                                                <?php
                                                                    $qcGovernance = is_array($qcRow['qc_governance'] ?? null) ? $qcRow['qc_governance'] : ['locked' => false, 'actions' => []];
                                                                    $qcApprovalOld = is_array($production['qc_approval_old'] ?? null) ? $production['qc_approval_old'] : [];
                                                                    $qcApprovalMatches = ((int)($qcApprovalOld['qc_entry_id'] ?? 0)) === (int)($qcRow['qc_entry_id'] ?? 0) && (int)($qcRow['qc_entry_id'] ?? 0) > 0;
                                                                    $qcApprovalReturnUrl = '/u/' . urlencode((string)($data['username'] ?? '')) . '/production?production_plan_id=' . (int)($production['production_plan_id'] ?? 0);
                                                                ?>
                                                                <div class="u-muted-compact">#<?php echo (int)($qcRow['qc_entry_id'] ?? 0); ?> <?php echo htmlspecialchars((string)($qcRow['qc_type'] ?? '')); ?> · <?php echo htmlspecialchars((string)($qcRow['quality_state'] ?? '') === 'approved' ? $this->tr('operator.production.recorded.qc_approved', 'Approved') : $this->tr('operator.production.recorded.qc_not_final', 'Not final')); ?> · <?php echo htmlspecialchars((string)($qcRow['checked_qty'] ?? '')); ?>/<?php echo htmlspecialchars((string)($qcRow['pass_qty'] ?? '')); ?>/<?php echo htmlspecialchars((string)($qcRow['fail_qty'] ?? '')); ?><?php if ((string)($qcRow['historical_ipm_state'] ?? '') === 'incomplete_snapshot_chain'): ?> · <?php echo htmlspecialchars($this->tr('operator.production.recorded.qc_incomplete', 'Incomplete attribution')); ?><?php endif; ?></div>
                                                                <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?>: <?php echo htmlspecialchars((string)($qcRow['qc_status'] ?? '-')); ?> · <?php echo htmlspecialchars($this->tr('operator.production.qc_approval.workflow', 'Workflow')); ?>: <?php echo htmlspecialchars(trim((string)($qcRow['workflow_state'] ?? '')) !== '' ? (string)$qcRow['workflow_state'] : '-'); ?> · <?php echo htmlspecialchars($this->tr('operator.production.qc_approval.approval', 'Approval')); ?>: <?php echo htmlspecialchars(trim((string)($qcRow['approval_status'] ?? '')) !== '' ? (string)$qcRow['approval_status'] : '-'); ?> · <?php echo htmlspecialchars(!empty($qcGovernance['locked']) ? $this->tr('operator.production.qc_approval.locked', 'Locked') : $this->tr('operator.production.qc_approval.unlocked', 'Not locked')); ?></div>
                                                                <?php if ((array)($qcGovernance['actions'] ?? []) !== []): ?>
                                                                    <details<?php echo $qcApprovalMatches ? ' open' : ''; ?>>
                                                                        <summary class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.qc_approval.governance', 'Governance actions')); ?></summary>
                                                                        <?php foreach ((array)$qcGovernance['actions'] as $qcActionOption): ?>
                                                                            <?php
                                                                                $qcActionName = (string)($qcActionOption['action'] ?? '');
                                                                                $qcActionMatchesOld = $qcApprovalMatches && (string)($qcApprovalOld['action'] ?? '') === $qcActionName;
                                                                            ?>
                                                                            <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/qc/approval-action" class="u-inline-form">
                                                                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                                                <input type="hidden" name="qc_entry_id" value="<?php echo (int)($qcRow['qc_entry_id'] ?? 0); ?>">
                                                                                <input type="hidden" name="production_entry_id" value="<?php echo (int)($recordedEntry['id'] ?? 0); ?>">
                                                                                <input type="hidden" name="action" value="<?php echo htmlspecialchars($qcActionName); ?>">
                                                                                <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($qcApprovalReturnUrl); ?>">
                                                                                <?php if (!empty($qcActionOption['requires_reason'])): ?><label><?php echo htmlspecialchars($this->tr('operator.production.qc_approval.reason', 'Reason')); ?><input type="text" name="reason" required value="<?php echo htmlspecialchars($qcActionMatchesOld ? (string)($qcApprovalOld['reason'] ?? '') : ''); ?>"></label><?php endif; ?>
                                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_approval.note', 'Note')); ?><input type="text" name="note" value="<?php echo htmlspecialchars($qcActionMatchesOld ? (string)($qcApprovalOld['note'] ?? '') : ''); ?>"></label>
                                                                                <button class="btn" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.qc_approval.action.' . $qcActionName, ucfirst(str_replace('_', ' ', $qcActionName)))); ?></button>
                                                                            </form>
                                                                        <?php endforeach; ?>
                                                                    </details>
                                                                <?php endif; ?>
                                                            <?php endforeach; ?>
                                                            <?php if (count((array)($qcEvidence['rows'] ?? [])) > 10): ?><div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.qc_preview_limited', 'Showing the 10 most recent linked inspections.')); ?></div><?php endif; ?>
                                                        <?php elseif (($qcEvidence['state'] ?? '') === 'no_exact_linked_evidence'): ?>
                                                            <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.qc_none', 'No linked inspection')); ?></span>
                                                        <?php elseif (($qcEvidence['state'] ?? '') === 'read_model_unavailable'): ?>
                                                            <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.qc_read_model_unavailable', 'Inspection evidence unavailable')); ?></span>
                                                        <?php else: ?>
                                                            <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.qc_unavailable', 'Inspection evidence not authorized')); ?></span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($recordedEntry['can_record_qc'])): ?>
                                                            <?php
                                                                $qcOld = is_array($production['qc_old'] ?? null) ? $production['qc_old'] : [];
                                                                $qcMatchesEntry = (int)($qcOld['production_entry_id'] ?? 0) === (int)($recordedEntry['id'] ?? 0) && (int)($recordedEntry['id'] ?? 0) > 0;
                                                                $qcReturnUrl = '/u/' . urlencode((string)($data['username'] ?? '')) . '/production?production_plan_id=' . (int)($production['production_plan_id'] ?? 0);
                                                            ?>
                                                            <?php require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php'; ?>
                                                            <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/qc/record" class="u-inline-form">
                                                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                                <input type="hidden" name="submission_token" value="<?php echo htmlspecialchars(\Plugins\QCEntries\Services\QcSubmissionTokenService::issue()); ?>">
                                                                <input type="hidden" name="production_entry_id" value="<?php echo (int)($recordedEntry['id'] ?? 0); ?>">
                                                                <?php if ((int)($production['qc_plan_id'] ?? 0) > 0): ?><input type="hidden" name="qc_plan_id" value="<?php echo (int)$production['qc_plan_id']; ?>"><span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.qc.recording_for_plan', 'Recording for QC plan')); ?> #<?php echo (int)$production['qc_plan_id']; ?></span><?php endif; ?>
                                                                <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($qcReturnUrl); ?>">
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.type', 'Inspection type')); ?><select name="qc_type"><?php $qcTypeCurrent = $qcMatchesEntry ? (string)($qcOld['qc_type'] ?? 'Final') : (!empty($production['qc_type_preset']) ? (string)$production['qc_type_preset'] : 'Final'); ?><?php foreach (['Final', 'FirstPiece', 'InProcess'] as $qcTypeOption): ?><option value="<?php echo htmlspecialchars($qcTypeOption); ?>"<?php echo $qcTypeCurrent === $qcTypeOption ? ' selected' : ''; ?>><?php echo htmlspecialchars($qcTypeOption); ?></option><?php endforeach; ?><?php if (!in_array($qcTypeCurrent, ['Final', 'FirstPiece', 'InProcess'], true) && $qcTypeCurrent !== ''): ?><option value="<?php echo htmlspecialchars($qcTypeCurrent); ?>" selected><?php echo htmlspecialchars($qcTypeCurrent); ?></option><?php endif; ?></select></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.checked', 'Checked qty')); ?><input type="number" step="0.01" min="0" name="checked_qty" required value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['checked_qty'] ?? '') : (is_numeric($recordedEntry['good_qty'] ?? null) && (float)$recordedEntry['good_qty'] > 0 ? number_format((float)$recordedEntry['good_qty'], 2, '.', '') : '')); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.pass', 'Passed qty')); ?><input type="number" step="0.01" min="0" name="pass_qty" required value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['pass_qty'] ?? '') : ''); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.fail', 'Failed qty')); ?><input type="number" step="0.01" min="0" name="fail_qty" required value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['fail_qty'] ?? '') : ''); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.remarks', 'Remarks')); ?><input type="text" name="remarks" value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['remarks'] ?? '') : ''); ?>"></label>
                                                                <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.qc_record.submit', 'Record inspection')); ?></button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <?php if (in_array(strtolower(trim((string)($recordedEntry['status'] ?? ''))), ['draft', 'open'], true)): ?>
                                                            <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/entry/update" class="u-inline-form">
                                                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                                <input type="hidden" name="id" value="<?php echo (int)($recordedEntry['id'] ?? 0); ?>">
                                                                <input type="hidden" name="production_date" value="<?php echo htmlspecialchars((string)($recordedEntry['production_date'] ?? '')); ?>">
                                                                <input type="hidden" name="shift" value="<?php echo htmlspecialchars((string)($recordedEntry['shift'] ?? 'Day')); ?>">
                                                                <input type="hidden" name="machine_id" value="<?php echo (int)($recordedEntry['machine_id'] ?? 0); ?>">
                                                                <input type="hidden" name="product_id" value="<?php echo (int)($recordedEntry['product_id'] ?? 0); ?>">
                                                                <input type="hidden" name="production_plan_id" value="<?php echo (int)($recordedEntry['production_plan_id'] ?? 0); ?>">
                                                                <input type="hidden" name="status" value="<?php echo htmlspecialchars((string)($recordedEntry['status'] ?? 'Draft')); ?>">
                                                                <input type="hidden" name="notes" value="<?php echo htmlspecialchars((string)($recordedEntry['notes'] ?? '')); ?>">
                                                                <input type="hidden" name="setup_minutes" value="<?php echo htmlspecialchars((string)($recordedEntry['setup_minutes'] ?? '')); ?>">
                                                                <input type="hidden" name="changeover_minutes" value="<?php echo htmlspecialchars((string)($recordedEntry['changeover_minutes'] ?? '')); ?>">
                                                                <input type="hidden" name="downtime_minutes" value="<?php echo htmlspecialchars((string)($recordedEntry['downtime_minutes'] ?? '')); ?>">
                                                                <input type="hidden" name="start_at" value="<?php echo htmlspecialchars((string)($recordedEntry['start_at'] ?? '')); ?>">
                                                                <input type="hidden" name="finish_at" value="<?php echo htmlspecialchars((string)($recordedEntry['finish_at'] ?? '')); ?>">
                                                                <input type="hidden" name="duration_minutes" value="<?php echo htmlspecialchars((string)($recordedEntry['duration_minutes'] ?? '')); ?>">
                                                                <input type="hidden" name="recorded_cycles" value="<?php echo htmlspecialchars((string)($recordedEntry['recorded_cycles'] ?? '')); ?>">
                                                                <input type="hidden" name="rejection_reason" value="<?php echo htmlspecialchars((string)($recordedEntry['rejection_reason'] ?? '')); ?>">
                                                                <input type="hidden" name="exception_notes" value="<?php echo htmlspecialchars((string)($recordedEntry['exception_notes'] ?? '')); ?>">
                                                                <input type="hidden" name="redirect_to" value="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production?production_plan_id=<?php echo (int)($production['production_plan_id'] ?? 0); ?>">
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.record.produced', 'Produced qty')); ?><input type="number" step="0.01" min="0" name="produced_qty" required value="<?php echo htmlspecialchars((string)($recordedEntry['produced_qty'] ?? '')); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.record.rejected', 'Rejected qty')); ?><input type="number" step="0.01" min="0" name="rejected_qty" required value="<?php echo htmlspecialchars((string)($recordedEntry['rejected_qty'] ?? '0')); ?>"></label>
                                                                <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.record.correct', 'Correct quantities')); ?></button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <?php $entryHandoff = is_array($recordedEntry['handoff'] ?? null) ? $recordedEntry['handoff'] : ['state' => 'unavailable', 'production_to_qc' => null, 'dispatches' => []]; ?>
                                                        <?php if (($entryHandoff['state'] ?? '') === 'unavailable_under_authorization'): ?>
                                                            <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.handoff.unavailable_authorization', 'Handoff evidence not authorized.')); ?></div>
                                                        <?php elseif (($entryHandoff['state'] ?? '') === 'unavailable'): ?>
                                                            <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.handoff.unavailable', 'Handoff evidence unavailable.')); ?></div>
                                                        <?php else: ?>
                                                            <?php
                                                                $handoffProduction = is_array($entryHandoff['production_to_qc'] ?? null) ? $entryHandoff['production_to_qc'] : null;
                                                                $handoffDispatches = is_array($entryHandoff['dispatches'] ?? null) ? $entryHandoff['dispatches'] : [];
                                                                $handoffQcRows = [];
                                                                foreach ((array)($qcEvidence['rows'] ?? []) as $handoffQcRow) {
                                                                    if (is_array($handoffQcRow['handoff_tracking'] ?? null)) {
                                                                        $handoffQcRows[] = $handoffQcRow;
                                                                    }
                                                                }
                                                            ?>
                                                            <?php if ($handoffProduction !== null || $handoffQcRows !== [] || $handoffDispatches !== []): ?>
                                                                <details>
                                                                    <summary class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.handoff.title', 'Handoff')); ?></summary>
                                                                    <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.handoff.note', 'Tracking evidence only. It does not prove posting, approval, release, or dispatch.')); ?></div>
                                                                    <?php if ($handoffProduction !== null): ?>
                                                                        <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.handoff.stage_production_qc', 'Production to QC')); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.state.' . (string)($handoffProduction['state'] ?? 'entered'), (string)($handoffProduction['state'] ?? ''))); ?> · <?php echo htmlspecialchars((string)($handoffProduction['owner_role'] ?? '')); ?> (<?php echo htmlspecialchars(!empty($handoffProduction['owner_explicit']) ? $this->tr('operator.production.handoff.assigned', 'Assigned') : $this->tr('operator.production.handoff.implied', 'Stage default')); ?>)<?php if (trim((string)($handoffProduction['stage_since_at'] ?? '')) !== ''): ?> · <?php echo htmlspecialchars((string)$handoffProduction['stage_since_at']); ?><?php endif; ?><?php if (($handoffProduction['state'] ?? '') !== 'released' && ($handoffProduction['sla_level'] ?? '') === 'warning'): ?> · <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_warning', 'SLA warning')); ?></span><?php endif; ?><?php if (($handoffProduction['state'] ?? '') !== 'released' && ($handoffProduction['sla_level'] ?? '') === 'breach'): ?> · <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_breach', 'SLA breach')); ?></span><?php endif; ?></div>
                                                                    <?php endif; ?>
                                                                    <?php foreach ($handoffQcRows as $handoffQcRow): ?>
                                                                        <?php $qcTracking = (array)$handoffQcRow['handoff_tracking']; $qcState = (string)($qcTracking['state'] ?? 'entered'); $qcQualityState = trim((string)($handoffQcRow['quality_state'] ?? '')); ?>
                                                                        <div class="u-muted-compact">QC #<?php echo (int)($handoffQcRow['qc_entry_id'] ?? 0); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.stage_qc_dispatch', 'QC to Dispatch')); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.qc_quantity_readiness', 'QC quantity readiness')); ?>: <?php echo htmlspecialchars($this->tr('operator.production.handoff.state.' . $qcState, $qcState)); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.qc_quantity_readiness_note', 'Quantity readiness only; does not authorize dispatch or establish QC approval.')); ?><?php if ($qcQualityState !== ''): ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.quality_state', 'QC quality state')); ?>: <?php echo htmlspecialchars($qcQualityState); ?><?php endif; ?> · <?php echo htmlspecialchars((string)($qcTracking['owner_role'] ?? '')); ?> (<?php echo htmlspecialchars(!empty($qcTracking['owner_explicit']) ? $this->tr('operator.production.handoff.assigned', 'Assigned') : $this->tr('operator.production.handoff.implied', 'Stage default')); ?>)<?php if (trim((string)($qcTracking['stage_since_at'] ?? '')) !== ''): ?> · <?php echo htmlspecialchars((string)$qcTracking['stage_since_at']); ?><?php endif; ?><?php if ($qcState !== 'released' && ($qcTracking['sla_level'] ?? '') === 'warning'): ?> · <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_warning', 'SLA warning')); ?></span><?php endif; ?><?php if ($qcState !== 'released' && ($qcTracking['sla_level'] ?? '') === 'breach'): ?> · <span class="badge badge--danger"><?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_breach', 'SLA breach')); ?></span><?php endif; ?></div>
                                                                    <?php endforeach; ?>
                                                                    <?php foreach ($handoffDispatches as $handoffDispatchRow): ?>
                                                                        <div class="u-muted-compact"><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/fulfillment?tab=dispatch&amp;dispatch_entry_id=<?php echo (int)($handoffDispatchRow['id'] ?? 0); ?>"><?php echo htmlspecialchars($this->tr('operator.production.handoff.dispatch', 'Dispatch')); ?> #<?php echo (int)($handoffDispatchRow['id'] ?? 0); ?></a> · <?php echo htmlspecialchars((string)($handoffDispatchRow['dispatch_status'] ?? '')); ?> · <?php echo htmlspecialchars((string)($handoffDispatchRow['dispatchable_qty'] ?? '')); ?><?php if ((int)($handoffDispatchRow['qc_entry_id'] ?? 0) > 0): ?> · QC #<?php echo (int)$handoffDispatchRow['qc_entry_id']; ?><?php endif; ?><?php if (is_array($handoffDispatchRow['tracking'] ?? null)): ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.stage_dispatch_completion', 'Dispatch to Completion')); ?>: <?php echo htmlspecialchars($this->tr('operator.production.handoff.state.' . (string)($handoffDispatchRow['tracking']['state'] ?? 'entered'), (string)($handoffDispatchRow['tracking']['state'] ?? ''))); ?><?php endif; ?></div>
                                                                    <?php endforeach; ?>
                                                                    <?php if (!empty($entryHandoff['dispatches_limited'])): ?>
                                                                        <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.handoff.dispatch_preview_limited', 'Showing the 20 most recent linked dispatch records.')); ?></div>
                                                                    <?php endif; ?>
                                                                </details>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                        <?php $dispSummary = is_array($recordedEntry['disposition_summary'] ?? null) ? $recordedEntry['disposition_summary'] : []; ?>
                                                        <?php if (($dispSummary['state'] ?? '') === 'unavailable'): ?>
                                                            <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.disposition.unavailable', 'Disposition evidence unavailable.')); ?></div>
                                                        <?php else: ?>
                                                            <div class="u-muted-compact">
                                                                <?php echo htmlspecialchars($this->tr('operator.production.disposition.disposed', 'Dispositioned')); ?>: <?php echo htmlspecialchars((string)($dispSummary['disposed_quantity'] ?? '0')); ?> · <?php echo htmlspecialchars($this->tr('operator.production.disposition.remaining', 'Remaining')); ?>: <?php echo htmlspecialchars((string)($dispSummary['remaining_quantity'] ?? '0')); ?><?php if ((float)($dispSummary['rework_quantity'] ?? 0) > 0): ?> · <?php echo htmlspecialchars($this->tr('operator.production.disposition.kind.rework', 'Rework')); ?>: <?php echo htmlspecialchars((string)$dispSummary['rework_quantity']); ?><?php endif; ?><?php if ((float)($dispSummary['reject_quantity'] ?? 0) > 0): ?> · <?php echo htmlspecialchars($this->tr('operator.production.disposition.kind.reject', 'Reject')); ?>: <?php echo htmlspecialchars((string)$dispSummary['reject_quantity']); ?><?php endif; ?><?php if ((float)($dispSummary['scrap_quantity'] ?? 0) > 0): ?> · <?php echo htmlspecialchars($this->tr('operator.production.disposition.kind.scrap', 'Scrap')); ?>: <?php echo htmlspecialchars((string)$dispSummary['scrap_quantity']); ?><?php endif; ?><?php if ((float)($dispSummary['unknown_quantity'] ?? 0) > 0): ?> · <?php echo htmlspecialchars($this->tr('operator.production.disposition.kind.unknown', 'Unknown')); ?>: <?php echo htmlspecialchars((string)$dispSummary['unknown_quantity']); ?><?php endif; ?>
                                                            </div>
                                                            <?php $dispDisposedVal = is_numeric($dispSummary['disposed_quantity'] ?? null) ? (float)$dispSummary['disposed_quantity'] : 0.0; $dispRemainingVal = is_numeric($dispSummary['remaining_quantity'] ?? null) ? (float)$dispSummary['remaining_quantity'] : 0.0; $dispTotalVal = $dispDisposedVal + $dispRemainingVal; ?>
                                                            <?php if ($dispTotalVal > 0): ?>
                                                                <?php $dispDisposedPct = min(100.0, ($dispDisposedVal / $dispTotalVal) * 100.0); ?>
                                                                <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.disposition.disposed', 'Dispositioned')); ?>">
                                                                    <?php if ($dispDisposedPct > 0): ?><div class="h-bar-fill h-bar-fill--progress" style="width:<?php echo number_format($dispDisposedPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($dispDisposedPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                                    <?php if ($dispDisposedPct < 100.0): ?><div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(100.0 - $dispDisposedPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(100.0 - $dispDisposedPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                                </div>
                                                            <?php endif; ?>
                                                            <?php if ((array)($recordedEntry['disposition_preview'] ?? []) === []): ?>
                                                                <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.disposition.none', 'No dispositions recorded.')); ?></div>
                                                            <?php else: ?>
                                                                <?php foreach ((array)$recordedEntry['disposition_preview'] as $dispositionRow): ?>
                                                                    <div class="u-muted-compact">#<?php echo (int)($dispositionRow['id'] ?? 0); ?> <?php echo htmlspecialchars($this->tr('operator.production.disposition.kind.' . (string)($dispositionRow['disposition'] ?? 'unknown'), (string)($dispositionRow['disposition'] ?? ''))); ?> <?php echo htmlspecialchars((string)($dispositionRow['quantity'] ?? '')); ?> · <?php echo htmlspecialchars((string)($dispositionRow['reason_code'] ?? '')); ?><?php if ((int)($dispositionRow['qc_entry_id'] ?? 0) > 0): ?> · QC #<?php echo (int)$dispositionRow['qc_entry_id']; ?><?php endif; ?> · <?php echo htmlspecialchars((string)($dispositionRow['decided_at'] ?? '')); ?></div>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                            <?php if (!empty($recordedEntry['can_disposition'])): ?>
                                                                <?php
                                                                    $dispOld = is_array($production['disposition_old'] ?? null) ? $production['disposition_old'] : [];
                                                                    $dispMatchesEntry = (int)($dispOld['production_entry_id'] ?? 0) === (int)($recordedEntry['id'] ?? 0) && (int)($recordedEntry['id'] ?? 0) > 0;
                                                                    $dispReturnUrl = '/u/' . urlencode((string)($data['username'] ?? '')) . '/production?production_plan_id=' . (int)($production['production_plan_id'] ?? 0);
                                                                ?>
                                                                <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/disposition/record" class="u-inline-form">
                                                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                                    <input type="hidden" name="production_entry_id" value="<?php echo (int)($recordedEntry['id'] ?? 0); ?>">
                                                                    <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($dispReturnUrl); ?>">
                                                                    <label><?php echo htmlspecialchars($this->tr('operator.production.disposition.kind', 'Disposition')); ?><select name="disposition" required><?php foreach (['rework', 'reject', 'scrap'] as $dispKind): ?><option value="<?php echo htmlspecialchars($dispKind); ?>"<?php echo $dispMatchesEntry && (string)($dispOld['disposition'] ?? '') === $dispKind ? ' selected' : ''; ?>><?php echo htmlspecialchars($this->tr('operator.production.disposition.kind.' . $dispKind, ucfirst($dispKind))); ?></option><?php endforeach; ?></select></label>
                                                                    <label><?php echo htmlspecialchars($this->tr('operator.production.disposition.quantity', 'Quantity')); ?><input type="number" step="0.0001" min="0.0001" max="<?php echo htmlspecialchars((string)($dispSummary['remaining_quantity'] ?? '')); ?>" name="quantity" required value="<?php echo htmlspecialchars($dispMatchesEntry ? (string)($dispOld['quantity'] ?? '') : ''); ?>"></label>
                                                                    <label><?php echo htmlspecialchars($this->tr('operator.production.disposition.reason', 'Reason code')); ?><input type="text" name="reason_code" maxlength="40" required value="<?php echo htmlspecialchars($dispMatchesEntry ? (string)($dispOld['reason_code'] ?? '') : ''); ?>"></label>
                                                                    <?php if (($recordedEntry['qc_evidence']['state'] ?? '') === 'available'): ?>
                                                                        <label><?php echo htmlspecialchars($this->tr('operator.production.disposition.qc_reference', 'QC reference')); ?><select name="qc_entry_id"><option value=""></option><?php foreach ((array)($recordedEntry['qc_evidence']['rows'] ?? []) as $qcOptionRow): ?><option value="<?php echo (int)($qcOptionRow['qc_entry_id'] ?? 0); ?>"<?php echo $dispMatchesEntry && (int)($dispOld['qc_entry_id'] ?? 0) === (int)($qcOptionRow['qc_entry_id'] ?? 0) ? ' selected' : ''; ?>>#<?php echo (int)($qcOptionRow['qc_entry_id'] ?? 0); ?> <?php echo htmlspecialchars((string)($qcOptionRow['qc_type'] ?? '')); ?></option><?php endforeach; ?></select></label>
                                                                    <?php endif; ?>
                                                                    <label><?php echo htmlspecialchars($this->tr('operator.production.disposition.note', 'Note')); ?><input type="text" name="note" maxlength="255" value="<?php echo htmlspecialchars($dispMatchesEntry ? (string)($dispOld['note'] ?? '') : ''); ?>"></label>
                                                                    <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.disposition.submit', 'Record disposition')); ?></button>
                                                                </form>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <div class="recent-focus-table-wrap no-print">
                            <table class="recent-focus-table">
                                <thead>
                                    <tr>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.coverage.part', 'Coverage Part')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.coverage', 'Coverage')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.shortage', 'Shortage')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($productionCoverageRows === []): ?>
                                        <tr>
                                            <td colspan="4"><?php echo htmlspecialchars($this->tr('operator.production.coverage.empty', 'No coverage risk items for today.')); ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($productionCoverageRows as $coverageRow): ?>
                                            <?php $cvRowPartId = (int)($coverageRow['part_id'] ?? 0); $cvRowHref = $cvRowPartId > 0 ? '/u/' . urlencode((string)($data['username'] ?? '')) . '/parts/detail?part_id=' . $cvRowPartId : ''; ?>
                                            <tr<?php if ($cvRowHref !== ''): ?> data-href="<?php echo htmlspecialchars($cvRowHref); ?>" tabindex="0"<?php endif; ?>>
                                                <td><?php echo htmlspecialchars(trim((string)($coverageRow['part_name'] ?? '-')) . ' (' . trim((string)($coverageRow['part_number'] ?? '-')) . ')'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($coverageRow['coverage_pct'] ?? '0')); ?>%
                                                    <?php $cvPct = is_numeric($coverageRow['coverage_pct'] ?? null) ? max(0.0, min(100.0, (float)$coverageRow['coverage_pct'])) : 0.0; ?>
                                                    <div class="h-bar-track" role="img" aria-label="<?php echo htmlspecialchars($this->tr('common.coverage', 'Coverage')); ?>">
                                                        <?php if ($cvPct > 0): ?><div class="h-bar-fill h-bar-fill--supply" style="width:<?php echo number_format($cvPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format($cvPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                        <?php if ($cvPct < 100.0): ?><div class="h-bar-fill h-bar-fill--gap" style="width:<?php echo number_format(100.0 - $cvPct, 2, '.', ''); ?>%" data-bar-width="<?php echo number_format(100.0 - $cvPct, 2, '.', ''); ?>"></div><?php endif; ?>
                                                    </div></td>
                                                <td><?php echo htmlspecialchars((string)($coverageRow['shortage_qty'] ?? '0')); ?></td>
                                                <td>
                                                    <?php if (!empty($production['can_mutate']) && $cvRowPartId > 0): ?>
                                                        <a class="btn ok" href="/u/<?php echo $_prodSubUser; ?>/production?create_product_id=<?php echo $cvRowPartId; ?>&amp;create_date=<?php echo urlencode(date('Y-m-d')); ?>#productionCreatePanel"><?php echo htmlspecialchars($this->tr('operator.production.urgent.create', 'Create plan')); ?></a>
                                                    <?php else: ?>
                                                        <span class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.action.none', 'No action available')); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    </section>
