<?php
// Operator Layer View: qc
// All composer scope variables available via include.
?>
<?php
$_qcSubUser = htmlspecialchars(rawurlencode((string)($data['username'] ?? '')));
$qc = (array)($data['qc_focus'] ?? []);
$qcKpi = (array)($qc['kpi'] ?? []);
$qcRunNow = (array)($qc['run_now'] ?? []);
$qcPending = (array)($qc['pending_qc'] ?? []);
$qcFailed = (array)($qc['failed_recheck'] ?? []);
$qcReady = (array)($qc['ready_dispatch'] ?? []);
$qcEmpty = (bool)($qc['empty'] ?? true);
$qcError = (string)($qc['error'] ?? '');
$qcDays = (int)($qc['days'] ?? 0);
$qcPlanId = (int)($qc['production_plan_id'] ?? 0);
$qcRange = $qcDays === 7 ? '7d' : ($qcDays === 30 ? '30d' : 'today');
$qcRangeQuery = '?date_range=' . rawurlencode($qcRange);
$qcEmptyMsg = $qcDays > 0
    ? $this->tr('operator.qc.empty.range', 'No QC items found in the selected period.')
    : $this->tr('operator.qc.empty', 'No QC entries found for today.');
?>
                    <nav class="operator-subnav" aria-label="<?php echo htmlspecialchars($this->tr('operator.processing.subnav.label', 'Processing sections')); ?>">
                        <a class="operator-subnav-item" href="/u/<?php echo $_qcSubUser; ?>/processing"><?php echo htmlspecialchars($this->tr('operator.processing.subnav.hub', 'Overview')); ?></a>
                        <a class="operator-subnav-item" href="/u/<?php echo $_qcSubUser; ?>/assembly<?php echo htmlspecialchars($qcRangeQuery); ?>"><?php echo htmlspecialchars($this->tr('operator.processing.subnav.assembly', 'Assembly')); ?></a>
                        <a class="operator-subnav-item operator-subnav-item--active" href="/u/<?php echo $_qcSubUser; ?>/qc<?php echo htmlspecialchars($qcRangeQuery); ?>" aria-current="page"><?php echo htmlspecialchars($this->tr('operator.processing.subnav.qc', 'QC')); ?></a>
                    </nav>
<section class="coverage-focus-section" aria-label="<?php echo htmlspecialchars($this->tr('operator.qc.page_title', 'QC')); ?>">
                     <div class="coverage-focus-header">
                         <h2 class="surface-title"><?php echo htmlspecialchars($this->tr('operator.qc.page_title', 'Quality Control')); ?></h2>
                         <form method="get" action="/u/<?php echo $_qcSubUser; ?>/qc" class="prefs-select-group operator-date-range-form">
                             <label for="qc-date-range" class="prefs-profile-label"><?php echo htmlspecialchars($this->tr('operator.workflow.date_range.label', 'View range')); ?></label>
                             <select id="qc-date-range" name="date_range" class="prefs-select" aria-label="<?php echo htmlspecialchars($this->tr('operator.workflow.date_range.label', 'View range')); ?>">
                                 <option value="today"<?php echo $qcDays === 0 ? ' selected' : ''; ?>><?php echo htmlspecialchars($this->tr('operator.workflow.date_range.today', 'Today only')); ?></option>
                                 <option value="7d"<?php echo $qcDays === 7 ? ' selected' : ''; ?>><?php echo htmlspecialchars($this->tr('operator.workflow.date_range.7d', 'Last 7 days')); ?></option>
                                 <option value="30d"<?php echo $qcDays === 30 ? ' selected' : ''; ?>><?php echo htmlspecialchars($this->tr('operator.workflow.date_range.30d', 'Last 30 days')); ?></option>
                             </select>
                             <?php if ($qcPlanId > 0): ?><input type="hidden" name="production_plan_id" value="<?php echo $qcPlanId; ?>"><?php endif; ?>
                             <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($this->tr('operator.workflow.date_range.apply', 'Apply')); ?></button>
                         </form>
                     </div>
                    <?php if ($qcError !== ''): ?><p class="coverage-focus-error"><?php echo htmlspecialchars($qcError); ?></p><?php endif; ?>
                    <?php if ($qcPlanId > 0): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.plan_filter.active', 'Showing inspection for plan #%d'), $qcPlanId)); ?> · <a href="/u/<?php echo $_qcSubUser; ?>/qc<?php echo htmlspecialchars($qcRangeQuery); ?>"><?php echo htmlspecialchars($this->tr('operator.qc.plan_filter.clear', 'Clear plan filter')); ?></a></p><?php endif; ?>
                    <?php if ($qcEmpty && $qcError === ''): ?>
                        <p class="coverage-focus-empty"><?php echo htmlspecialchars($qcEmptyMsg); ?></p>
                    <?php else: ?>
                    <div class="coverage-kpi-strip">
                        <div class="coverage-kpi-card<?php echo (int)($qcKpi['urgent'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.urgent', 'Urgent')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($qcKpi['urgent'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.run_now', 'Run Now')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($qcKpi['run_now'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.pending', 'Pending')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($qcKpi['pending_qc'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($qcKpi['failed_recheck'] ?? 0) > 0 ? ' coverage-kpi-card--warn' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.failed', 'Failed/Recheck')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($qcKpi['failed_recheck'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.ready_dispatch', 'Ready to Dispatch')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($qcKpi['ready_dispatch'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($qcKpi['overdue'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.overdue', 'Overdue')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($qcKpi['overdue'] ?? 0); ?></span>
                        </div>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.qc.run_now', 'Run Now')); ?> <span class="badge badge--danger"><?php echo count($qcRunNow); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.qc.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.qty', 'Planned')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.checked', 'Checked')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.remaining', 'Remaining')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.pass_qty', 'Pass')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.fail_qty', 'Fail Qty')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.plan_date', 'Plan Date')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($qcRunNow === []): ?>
                                    <tr><td colspan="9"><?php echo htmlspecialchars($this->tr('operator.qc.run_now.empty', 'No inspections due now.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($qcRunNow, 0, 20) as $qcRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($qcRow['product_name'] ?? $qcRow['parts_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($qcRow['planned_qty'] ?? $qcRow['qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['checked_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['remaining_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['pass_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['fail_qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($qcRow['status'] ?? '-')); ?></td><td><span class="mfg-plan-date-nowrap"><?php echo htmlspecialchars((string)($qcRow['plan_date'] ?? $qcRow['qc_date'] ?? '-')); ?></span></td><td><?php if ((int)($qcRow['production_plan_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production?production_plan_id=<?php echo (int)$qcRow['production_plan_id']; ?>&qc_plan_id=<?php echo (int)($qcRow['id'] ?? 0); ?>"><?php echo htmlspecialchars($this->tr('operator.qc.record_inspection', 'Record inspection')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($qcRunNow) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($qcRunNow))); ?></p><?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.qc.recorded_note', 'Recorded quantities include all inspection records regardless of verification or approval state; zero remaining does not mean approved.')); ?></p>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.pending', 'Pending')); ?> <span class="badge badge--warn"><?php echo count($qcPending); ?></span></h3>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.qc.pending_scope_note', 'Pending QC includes unfinished inspection work from earlier dates, independently of the selected date range. The selected date still drives overdue classification.')); ?></p>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.qc.col.product', 'Product')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.machine', 'Machine')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.production_date', 'Production Date')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.good_qty', 'Good Qty')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.checked', 'Checked')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.pending_qty', 'Pending')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($qcPending === []): ?>
                                    <tr><td colspan="7"><?php echo htmlspecialchars($this->tr('operator.qc.pending.empty', 'No pending inspections.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($qcPending, 0, 20) as $qcRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($qcRow['parts_name'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($qcRow['machine_label'] ?? '-')); ?></td><td><span class="mfg-plan-date-nowrap"><?php echo htmlspecialchars((string)($qcRow['production_date'] ?? '-')); ?></span><?php if (!empty($qcRow['is_overdue'])): ?> <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.qc.overdue', 'Overdue')); ?></span><?php endif; ?></td><td class="num"><?php echo number_format((float)($qcRow['good_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['checked_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['pending_qty'] ?? 0)); ?></td><td><?php if ((int)($qcRow['production_plan_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production?production_plan_id=<?php echo (int)$qcRow['production_plan_id']; ?>&qc_type=Final"><?php echo htmlspecialchars($this->tr('operator.qc.record_inspection', 'Record inspection')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($qcPending) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($qcPending))); ?></p><?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.qc.recorded_note', 'Recorded quantities include all inspection records regardless of verification or approval state; zero remaining does not mean approved.')); ?></p>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.qc.failed_recheck', 'Failed / Recheck')); ?> <span class="badge badge--warn"><?php echo count($qcFailed); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.qc.col.product', 'Product')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.machine', 'Machine')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.fail_qty', 'Fail Qty')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.pass_qty', 'Pass')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.updated', 'Updated')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($qcFailed === []): ?>
                                    <tr><td colspan="7"><?php echo htmlspecialchars($this->tr('operator.qc.failed.empty', 'No failed or recheck inspections.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($qcFailed, 0, 20) as $qcRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($qcRow['product_name'] ?? $qcRow['parts_name'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($qcRow['machine_label'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($qcRow['fail_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['pass_qty'] ?? 0)); ?></td><td><span class="mfg-plan-date-nowrap"><?php echo htmlspecialchars(substr((string)($qcRow['updated_at'] ?? '-'), 0, 16)); ?></span></td><td><?php echo htmlspecialchars((string)($qcRow['status'] ?? '-')); ?><?php if (!empty($qcRow['stale'])): ?> <span class="badge badge--warn"><?php echo htmlspecialchars($this->tr('operator.qc.stale', 'Stale')); ?></span><?php endif; ?></td><td><?php if ((int)($qcRow['production_plan_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/production?production_plan_id=<?php echo (int)$qcRow['production_plan_id']; ?><?php echo (int)($qcRow['qc_plan_id'] ?? 0) > 0 ? '&qc_plan_id=' . (int)$qcRow['qc_plan_id'] : ''; ?>&qc_type=Final"><?php echo htmlspecialchars($this->tr('operator.qc.record_inspection', 'Record inspection')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($qcFailed) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($qcFailed))); ?></p><?php endif; ?>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.qc.kpi.ready_dispatch', 'Ready to Dispatch')); ?> <span class="badge badge--success"><?php echo count($qcReady); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.qc.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.ready_qty', 'Ready Qty')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.pass_qty', 'Pass')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.qc.col.dispatched_qty', 'Dispatched')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.qc.col.updated', 'Updated')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($qcReady === []): ?>
                                    <tr><td colspan="6"><?php echo htmlspecialchars($this->tr('operator.qc.ready.empty', 'No recorded QC pass quantity awaiting dispatch.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($qcReady, 0, 20) as $qcRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($qcRow['parts_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($qcRow['ready_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['pass_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($qcRow['dispatched_qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($qcRow['updated_at'] ?? '-')); ?></td><td><?php if ((int)($qcRow['daily_order_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/orders?q=<?php echo (int)$qcRow['daily_order_id']; ?>"><?php echo htmlspecialchars($this->tr('operator.qc.open_order', 'Open order')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($qcReady) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($qcReady))); ?></p><?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.qc.ready_note', 'Recorded QC pass quantity not yet dispatched. Dispatch authorization is separate.')); ?></p>
                    </div>
                    <?php endif; /* !$qcEmpty */ ?>
                </section>
