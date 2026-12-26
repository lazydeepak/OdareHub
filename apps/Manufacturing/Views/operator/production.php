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

                        <div class="recent-focus-summary">
                            <div class="recent-focus-kpi">
                                <span class="recent-focus-kpi-label"><?php echo htmlspecialchars($this->tr('operator.production.coverage.low_count', 'Low Coverage')); ?></span>
                                <span class="recent-focus-kpi-value"><?php echo (int)($productionSummary['low_coverage'] ?? 0); ?></span>
                            </div>
                            <div class="recent-focus-kpi">
                                <span class="recent-focus-kpi-label"><?php echo htmlspecialchars($this->tr('operator.production.coverage.shortage_count', 'Shortage Parts')); ?></span>
                                <span class="recent-focus-kpi-value"><?php echo (int)($productionSummary['shortage_parts'] ?? 0); ?></span>
                            </div>
                            <div class="recent-focus-kpi">
                                <span class="recent-focus-kpi-label"><?php echo htmlspecialchars($this->tr('operator.production.coverage.risk_count', 'At Risk Today')); ?></span>
                                <span class="recent-focus-kpi-value"><?php echo (int)($productionSummary['at_risk_today'] ?? 0); ?></span>
                            </div>
                            <div class="recent-focus-kpi">
                                <span class="recent-focus-kpi-label"><?php echo htmlspecialchars($this->tr('operator.production.coverage.overstock_count', 'Overstocked Parts')); ?></span>
                                <span class="recent-focus-kpi-value"><?php echo (int)($productionSummary['overstock_parts'] ?? 0); ?></span>
                            </div>
                        </div>

                        <?php if (!empty($production['can_mutate'])): ?>
                        <section class="surface-card" aria-label="<?php echo htmlspecialchars($this->tr('operator.production.create.title', 'Create Production Plan')); ?>">
                            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.production.create.title', 'Create Production Plan')); ?></h3>
                            <div class="production-focus-actions u-mb-10">
                                <button class="btn ok" type="button" data-panel-toggle="productionCreatePanel" aria-expanded="false"><?php echo htmlspecialchars($this->tr('operator.production.create.button', 'Create Production Plan')); ?></button>
                            </div>
                            <div class="ui-block" id="productionCreatePanel" hidden>
                            <p class="work-entry-embed-subtitle"><?php echo htmlspecialchars($this->tr('operator.production.create.subtitle', 'Create a plan quickly and continue from the same queue view.')); ?></p>
                            <?php $prefillProductId = (int)($currentQuery['prefill_product_id'] ?? 0); ?>
                            <form method="post" action="<?php echo htmlspecialchars((string)($production['create_action'] ?? '')); ?>" class="production-focus-form">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">

                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('module.production_plans.plan_date_required', 'Plan Date *')); ?></span>
                                    <input class="daily-order-date-input" type="date" name="plan_date" value="<?php echo htmlspecialchars((string)($production['today'] ?? '')); ?>" required>
                                </label>

                                <label class="production-focus-field">
                                    <span><?php echo htmlspecialchars($this->tr('machine', 'Machine')); ?> *</span>
                                    <select class="daily-order-select" name="machine_id" required>
                                        <option value=""><?php echo htmlspecialchars($this->tr('select_machine', 'Select Machine')); ?></option>
                                        <?php foreach ($productionMachines as $machine): ?>
                                            <option value="<?php echo (int)($machine['id'] ?? 0); ?>"><?php echo htmlspecialchars(trim((string)($machine['machine_no'] ?? '')) . ' - ' . trim((string)($machine['machine_name'] ?? ''))); ?></option>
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
                                    <span><?php echo htmlspecialchars($this->tr('module.production_plans.planned_qty_required', 'Planned Qty *')); ?></span>
                                    <input class="daily-order-date-input" type="number" step="0.01" min="0.01" name="planned_qty" required>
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

                        <?php if (!empty($production['plan_filter_invalid'])): ?>
                            <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.invalid', 'The selected production plan is not available.')); ?> <a href="<?php echo htmlspecialchars((string)($production['list_url'] ?? '/u/' . urlencode((string)($data['username'] ?? '')) . '/production')); ?>"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.clear', 'Clear filter')); ?></a></p>
                        <?php elseif ((int)($production['production_plan_id'] ?? 0) > 0): ?>
                            <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.active', 'Showing plan')); ?> #<?php echo (int)$production['production_plan_id']; ?> <a href="<?php echo htmlspecialchars((string)($production['list_url'] ?? '/u/' . urlencode((string)($data['username'] ?? '')) . '/production')); ?>"><?php echo htmlspecialchars($this->tr('operator.production.plan_filter.clear', 'Clear filter')); ?></a></p>
                        <?php endif; ?>

                        <div class="recent-focus-table-wrap">
                            <table class="recent-focus-table">
                                <thead>
                                    <tr>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.part', 'Part')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.date', 'Plan Date')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.qty', 'Planned Qty')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.coverage', 'Coverage')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.actions', 'Actions')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($productionQueueRows === []): ?>
                                        <tr>
                                            <td colspan="7"><?php echo htmlspecialchars($this->tr('operator.production.plan.empty', 'No production plans in queue.')); ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($productionQueueRows as $planRow): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(trim((string)($planRow['part_name'] ?? '-')) . ' (' . trim((string)($planRow['part_number'] ?? '-')) . ')'); ?><div class="u-muted-compact">#<?php echo (int)($planRow['id'] ?? 0); ?></div></td>
                                                <td><?php echo htmlspecialchars((string)($planRow['plan_date'] ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars((string)($planRow['planned_qty'] ?? '0')); ?></td>
                                                <td><?php echo htmlspecialchars((string)($planRow['machine_label'] ?? '-')); ?></td>
                                                <td><?php echo htmlspecialchars((string)($planRow['status'] ?? '-')); ?><?php if (isset($planRow['workflow_state']) && (string)$planRow['workflow_state'] !== '' && (string)$planRow['workflow_state'] !== 'draft'): ?><div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.workflow.' . (string)$planRow['workflow_state'], ucfirst((string)$planRow['workflow_state']))); ?></div><?php endif; ?></td>
                                                <td><?php echo htmlspecialchars((string)($planRow['coverage_pct'] ?? '0')); ?>%</td>
                                                <td>
                                                    <?php
                                                        $planStatus = strtolower(trim((string)($planRow['status'] ?? '')));
                                                        $planId = (int)($planRow['id'] ?? 0);
                                                        $productionReturnUrl = '/u/' . urlencode((string)($data['username'] ?? '')) . '/production';
                                                    ?>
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
                                                            <summary><?php echo htmlspecialchars($this->tr('operator.production.action.edit', 'Edit')); ?></summary>
                                                            <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/edit" class="u-inline-form">
                                                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                                <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                                <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl . '?production_plan_id=' . $planId); ?>">
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.record.date', 'Date')); ?><input type="date" name="plan_date" required value="<?php echo htmlspecialchars($editPlanDate); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.plan.qty', 'Planned Qty')); ?><input type="number" step="0.01" min="0.01" name="planned_qty" required value="<?php echo htmlspecialchars($editPlannedQty); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.plan.machine', 'Machine')); ?><select name="machine_id"><?php foreach ((array)($production['machines'] ?? []) as $editMachine): ?><option value="<?php echo (int)($editMachine['id'] ?? 0); ?>"<?php echo (int)($editMachine['id'] ?? 0) === $editMachineId ? ' selected' : ''; ?>><?php echo htmlspecialchars(trim((string)($editMachine['machine_name'] ?? '')) . ' (' . trim((string)($editMachine['machine_no'] ?? '')) . ')'); ?></option><?php endforeach; ?></select></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.record.notes', 'Notes')); ?><input type="text" name="notes" maxlength="1000" value="<?php echo htmlspecialchars($editNotes); ?>"></label>
                                                                <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.edit', 'Edit')); ?></button>
                                                            </form>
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
                                                    <?php elseif (!empty($production['can_mutate']) && !empty($planRow['can_start'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="new_status" value="InProgress">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl); ?>">
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.start', 'Start')); ?></button>
                                                        </form>
                                                    <?php elseif (!empty($production['can_mutate']) && !empty($planRow['can_complete'])): ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/status" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="new_status" value="Completed">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($productionReturnUrl); ?>">
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.action.complete', 'Complete')); ?></button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="u-muted-compact"><?php echo htmlspecialchars((string)($planRow['status'] ?? '-')); ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($planRow['can_record'])): ?>
                                                        <?php
                                                            $recordOld = is_array($production['record_old'] ?? null) ? $production['record_old'] : [];
                                                            $recordMatchesPlan = $planId > 0 && (int)($recordOld['production_plan_id'] ?? 0) === $planId;
                                                            $recordIdentity = $recordMatchesPlan && is_string($recordOld['submission_identity'] ?? null) && trim($recordOld['submission_identity']) !== ''
                                                                ? $recordOld['submission_identity']
                                                                : 'ipm-' . bin2hex(random_bytes(16));
                                                            $recordReturnUrl = $productionReturnUrl . ((int)($production['production_plan_id'] ?? 0) > 0 ? '?production_plan_id=' . (int)$production['production_plan_id'] : '');
                                                        ?>
                                                        <form method="post" action="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production/plan/record" class="u-inline-form">
                                                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars((string)\App\Core\Auth::csrfToken()); ?>">
                                                            <input type="hidden" name="production_plan_id" value="<?php echo $planId; ?>">
                                                            <input type="hidden" name="submission_identity" value="<?php echo htmlspecialchars($recordIdentity); ?>">
                                                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($recordReturnUrl); ?>">
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.date', 'Date')); ?><input type="date" name="production_date" required value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['production_date'] ?? date('Y-m-d')) : date('Y-m-d')); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.shift', 'Shift')); ?><input type="text" name="shift" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['shift'] ?? 'Day') : 'Day'); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.produced', 'Produced qty')); ?><input type="number" step="0.01" min="0" name="produced_qty" required value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['produced_qty'] ?? '') : ''); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.rejected', 'Rejected qty')); ?><input type="number" step="0.01" min="0" name="rejected_qty" required value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['rejected_qty'] ?? '0') : '0'); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.notes', 'Notes')); ?><input type="text" name="notes" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['notes'] ?? '') : ''); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.setup', 'Setup (min)')); ?><input type="number" step="0.01" min="0" name="setup_minutes" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['setup_minutes'] ?? '') : ''); ?>"></label>
                                                            <label><?php echo htmlspecialchars($this->tr('operator.production.record.changeover', 'Changeover (min)')); ?><input type="number" step="0.01" min="0" name="changeover_minutes" value="<?php echo htmlspecialchars($recordMatchesPlan ? (string)($recordOld['changeover_minutes'] ?? '') : ''); ?>"></label>
                                                            <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.record.submit', 'Record output')); ?></button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ((int)($production['production_plan_id'] ?? 0) > 0): ?>
                        <div class="recent-focus-table-wrap">
                            <h3><?php echo htmlspecialchars($this->tr('operator.production.recorded.title', 'Recorded entries')); ?> #<?php echo (int)$production['production_plan_id']; ?></h3>
                            <?php if ((string)($production['recorded_entries_state'] ?? '') === 'denied'): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.denied', 'Recorded entries are not available for your assignments.')); ?></p>
                            <?php elseif ((string)($production['recorded_entries_state'] ?? '') === 'unavailable'): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.unavailable', 'Recorded entries are not available for this plan.')); ?></p>
                            <?php elseif ((string)($production['recorded_entries_state'] ?? '') === 'ready'): ?>
                                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.recorded.preview_note', 'Showing the 20 most recent entries; status counts cover all recorded entries for this plan.')); ?></p>
                                <?php if ((array)($production['recorded_status_summary'] ?? []) !== []): ?>
                                    <div class="u-muted-compact">
                                        <?php foreach ((array)$production['recorded_status_summary'] as $recordedStatusRow): ?>
                                            <span><?php echo htmlspecialchars((string)($recordedStatusRow['status'] ?? '-')); ?>: <?php echo (int)($recordedStatusRow['n'] ?? 0); ?><?php if ((string)($recordedStatusRow['status'] ?? '') === 'Posted'): ?> (<?php echo !empty($recordedStatusRow['incomplete_posted']) ? htmlspecialchars($this->tr('operator.production.recorded.posted_incomplete', 'quantities incomplete')) : number_format((float)($recordedStatusRow['posted_good_qty'] ?? 0)) . ' ' . htmlspecialchars($this->tr('operator.production.recorded.posted_good', 'posted good qty')); ?>)<?php endif; ?></span>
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
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['good_qty'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['setup_minutes'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['changeover_minutes'] ?? '')); ?></td>
                                                    <td><?php echo htmlspecialchars((string)($recordedEntry['status'] ?? '-')); ?></td>
                                                    <td><?php echo htmlspecialchars(trim((string)($recordedEntry['machine_no'] ?? '')) . ' ' . trim((string)($recordedEntry['machine_name'] ?? ''))); ?></td>
                                                    <td>
                                                        <?php if (($qcEvidence['state'] ?? '') === 'available'): ?>
                                                            <?php foreach ((array)($qcEvidence['rows'] ?? []) as $qcRow): ?>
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
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.type', 'Inspection type')); ?><input type="text" name="qc_type" value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['qc_type'] ?? 'Final') : 'Final'); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.checked', 'Checked qty')); ?><input type="number" step="0.01" min="0" name="checked_qty" required value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['checked_qty'] ?? '') : ''); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.pass', 'Passed qty')); ?><input type="number" step="0.01" min="0" name="pass_qty" required value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['pass_qty'] ?? '') : ''); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.fail', 'Failed qty')); ?><input type="number" step="0.01" min="0" name="fail_qty" required value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['fail_qty'] ?? '') : ''); ?>"></label>
                                                                <label><?php echo htmlspecialchars($this->tr('operator.production.qc_record.remarks', 'Remarks')); ?><input type="text" name="remarks" value="<?php echo htmlspecialchars($qcMatchesEntry ? (string)($qcOld['remarks'] ?? '') : ''); ?>"></label>
                                                                <button class="btn ok" type="submit"><?php echo htmlspecialchars($this->tr('operator.production.qc_record.submit', 'Record inspection')); ?></button>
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
                                                                        <div class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.production.handoff.stage_production_qc', 'Production to QC')); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.state.' . (string)($handoffProduction['state'] ?? 'entered'), (string)($handoffProduction['state'] ?? ''))); ?> · <?php echo htmlspecialchars((string)($handoffProduction['owner_role'] ?? '')); ?> (<?php echo htmlspecialchars(!empty($handoffProduction['owner_explicit']) ? $this->tr('operator.production.handoff.assigned', 'Assigned') : $this->tr('operator.production.handoff.implied', 'Stage default')); ?>)<?php if (trim((string)($handoffProduction['stage_since_at'] ?? '')) !== ''): ?> · <?php echo htmlspecialchars((string)$handoffProduction['stage_since_at']); ?><?php endif; ?><?php if (($handoffProduction['state'] ?? '') !== 'released' && ($handoffProduction['sla_level'] ?? '') === 'warning'): ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_warning', 'SLA warning')); ?><?php endif; ?><?php if (($handoffProduction['state'] ?? '') !== 'released' && ($handoffProduction['sla_level'] ?? '') === 'breach'): ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_breach', 'SLA breach')); ?><?php endif; ?></div>
                                                                    <?php endif; ?>
                                                                    <?php foreach ($handoffQcRows as $handoffQcRow): ?>
                                                                        <?php $qcTracking = (array)$handoffQcRow['handoff_tracking']; $qcState = (string)($qcTracking['state'] ?? 'entered'); $qcQualityState = trim((string)($handoffQcRow['quality_state'] ?? '')); ?>
                                                                        <div class="u-muted-compact">QC #<?php echo (int)($handoffQcRow['qc_entry_id'] ?? 0); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.stage_qc_dispatch', 'QC to Dispatch')); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.qc_quantity_readiness', 'QC quantity readiness')); ?>: <?php echo htmlspecialchars($this->tr('operator.production.handoff.state.' . $qcState, $qcState)); ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.qc_quantity_readiness_note', 'Quantity readiness only; does not authorize dispatch or establish QC approval.')); ?><?php if ($qcQualityState !== ''): ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.quality_state', 'QC quality state')); ?>: <?php echo htmlspecialchars($qcQualityState); ?><?php endif; ?> · <?php echo htmlspecialchars((string)($qcTracking['owner_role'] ?? '')); ?> (<?php echo htmlspecialchars(!empty($qcTracking['owner_explicit']) ? $this->tr('operator.production.handoff.assigned', 'Assigned') : $this->tr('operator.production.handoff.implied', 'Stage default')); ?>)<?php if (trim((string)($qcTracking['stage_since_at'] ?? '')) !== ''): ?> · <?php echo htmlspecialchars((string)$qcTracking['stage_since_at']); ?><?php endif; ?><?php if ($qcState !== 'released' && ($qcTracking['sla_level'] ?? '') === 'warning'): ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_warning', 'SLA warning')); ?><?php endif; ?><?php if ($qcState !== 'released' && ($qcTracking['sla_level'] ?? '') === 'breach'): ?> · <?php echo htmlspecialchars($this->tr('operator.production.handoff.sla_breach', 'SLA breach')); ?><?php endif; ?></div>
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

                        <div class="recent-focus-table-wrap">
                            <table class="recent-focus-table">
                                <thead>
                                    <tr>
                                        <th><?php echo htmlspecialchars($this->tr('operator.production.coverage.part', 'Coverage Part')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.coverage', 'Coverage')); ?></th>
                                        <th><?php echo htmlspecialchars($this->tr('common.shortage', 'Shortage')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($productionCoverageRows === []): ?>
                                        <tr>
                                            <td colspan="3"><?php echo htmlspecialchars($this->tr('operator.production.coverage.empty', 'No coverage risk items for today.')); ?></td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($productionCoverageRows as $coverageRow): ?>
                                            <?php $cvRowPartId = (int)($coverageRow['part_id'] ?? 0); $cvRowHref = $cvRowPartId > 0 ? '/u/' . urlencode((string)($data['username'] ?? '')) . '/parts/detail?part_id=' . $cvRowPartId : ''; ?>
                                            <tr<?php if ($cvRowHref !== ''): ?> data-href="<?php echo htmlspecialchars($cvRowHref); ?>" tabindex="0"<?php endif; ?>>
                                                <td><?php echo htmlspecialchars(trim((string)($coverageRow['part_name'] ?? '-')) . ' (' . trim((string)($coverageRow['part_number'] ?? '-')) . ')'); ?></td>
                                                <td><?php echo htmlspecialchars((string)($coverageRow['coverage_pct'] ?? '0')); ?>%</td>
                                                <td><?php echo htmlspecialchars((string)($coverageRow['shortage_qty'] ?? '0')); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    </section>
