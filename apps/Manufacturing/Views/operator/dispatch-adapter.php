<?php
// Operator Layer View: dispatch-adapter
// All composer scope variables available via include.
?>
<?php
                    $dsp = (array)($data['dispatch_adapter_focus'] ?? []);
                    $dspKpi = (array)($dsp['kpi'] ?? []);
                    $dspReady = (array)($dsp['ready_now'] ?? []);
                    $dspBlocked = (array)($dsp['blocked_hold'] ?? []);
                    $dspAging = (array)($dsp['aging_overdue'] ?? []);
                    $dspPartial = (array)($dsp['partial_queue'] ?? []);
                    $dspCandidates = (array)($dsp['release_candidates'] ?? []);
                    $dspEmpty = (bool)($dsp['empty'] ?? true);
                    $dspError = (string)($dsp['error'] ?? '');
?>
<section class="coverage-focus-section" aria-label="<?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.page_title', 'Dispatch')); ?>">
                    <div class="coverage-focus-header">
                        <h2 class="surface-title"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.page_title', 'Dispatch Queue')); ?></h2>
                        <a class="btn-sm" href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/fulfillment?tab=dispatch"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.open_full', 'Full Dispatch Log')); ?></a>
                    </div>
                    <?php if ($dspError !== ''): ?><p class="coverage-focus-error"><?php echo htmlspecialchars($dspError); ?></p><?php endif; ?>
                    <?php if ($dspEmpty && $dspError === ''): ?>
                        <p class="coverage-focus-empty"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.empty', 'No dispatch entries found.')); ?></p>
                    <?php else: ?>
                    <div class="coverage-kpi-strip">
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.kpi.ready_now', 'Ready Now')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($dspKpi['ready_now'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($dspKpi['blocked_hold'] ?? 0) > 0 ? ' coverage-kpi-card--warn' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.kpi.blocked', 'Blocked/Hold')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($dspKpi['blocked_hold'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($dspKpi['aging_overdue'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.kpi.overdue', 'Aging/Overdue')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($dspKpi['aging_overdue'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.kpi.partial', 'Partial Queue')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($dspKpi['partial_queue'] ?? 0); ?></span>
                        </div>
                        <div class="coverage-kpi-card<?php echo (int)($dspKpi['urgent'] ?? 0) > 0 ? ' coverage-kpi-card--danger' : ''; ?>">
                            <span class="coverage-kpi-label"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.kpi.urgent', 'Urgent')); ?></span>
                            <span class="coverage-kpi-value"><?php echo (int)($dspKpi['urgent'] ?? 0); ?></span>
                        </div>
                    </div>
                    <?php if (!empty($dspReady)): ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.ready_now', 'Ready to Dispatch')); ?> <span class="coverage-orders-count"><?php echo count($dspReady); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.qty', 'Awaiting Dispatch')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.destination', 'Destination')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.due', 'Due')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach (array_slice($dspReady, 0, 20) as $dRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($dRow['product_name'] ?? $dRow['parts_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($dRow['dispatchable_qty'] ?? $dRow['qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($dRow['destination'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($dRow['required_date'] ?? $dRow['order_date'] ?? '-')); ?></td><td><?php if ((int)($dRow['daily_order_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/orders?q=<?php echo (int)$dRow['daily_order_id']; ?>"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.open_order', 'Open order')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($dspBlocked)): ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title coverage-orders-title--warn"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.blocked', 'Blocked / Hold')); ?> <span class="coverage-orders-count"><?php echo count($dspBlocked); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.qty', 'Awaiting Dispatch')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach (array_slice($dspBlocked, 0, 20) as $dRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($dRow['product_name'] ?? $dRow['parts_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($dRow['dispatchable_qty'] ?? $dRow['qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($dRow['dispatch_status'] ?? $dRow['status'] ?? '-')); ?></td><td><?php if ((int)($dRow['daily_order_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/orders?q=<?php echo (int)$dRow['daily_order_id']; ?>"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.open_order', 'Open order')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.partial', 'Partial Dispatch')); ?> <span class="coverage-orders-count"><?php echo count($dspPartial); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.demand', 'Demand')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.dispatched', 'Dispatched')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.outstanding', 'Outstanding')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.deadline', 'Deadline')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($dspPartial === []): ?>
                                    <tr><td colspan="6"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.partial.empty', 'No partially dispatched orders.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($dspPartial, 0, 20) as $dRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($dRow['parts_name'] ?? $dRow['product_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($dRow['demand_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($dRow['dispatched_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($dRow['balance_qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($dRow['dispatch_deadline'] ?? $dRow['required_date'] ?? '-')); ?></td><td><?php if ((int)($dRow['daily_order_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/orders?q=<?php echo (int)$dRow['daily_order_id']; ?>"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.open_order', 'Open order')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($dspPartial) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($dspPartial))); ?></p><?php endif; ?>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title coverage-orders-title--warn"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.aging', 'Aging / Overdue')); ?> <span class="coverage-orders-count"><?php echo count($dspAging); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.product', 'Product')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.dispatch_date', 'Dispatch Date')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.deadline', 'Deadline')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.qty', 'Awaiting Dispatch')); ?></th><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.status', 'Status')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($dspAging === []): ?>
                                    <tr><td colspan="6"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.aging.empty', 'No aging or overdue dispatch entries.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($dspAging, 0, 20) as $dRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($dRow['parts_name'] ?? $dRow['product_name'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($dRow['dispatch_date'] ?? '-')); ?></td><td><?php echo htmlspecialchars((string)($dRow['dispatch_deadline'] ?? $dRow['required_date'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($dRow['dispatchable_qty'] ?? $dRow['qty'] ?? 0)); ?></td><td><?php echo htmlspecialchars((string)($dRow['dispatch_status'] ?? $dRow['status'] ?? '-')); ?></td><td><?php if ((int)($dRow['daily_order_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/orders?q=<?php echo (int)$dRow['daily_order_id']; ?>"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.open_order', 'Open order')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($dspAging) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($dspAging))); ?></p><?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.aging_basis', 'Overdue when the dispatch date or the order deadline/required date has passed.')); ?></p>
                    </div>
                    <div class="coverage-orders-section">
                        <h3 class="coverage-orders-title"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.release_candidates', 'Recorded Pass Awaiting Dispatch')); ?> <span class="coverage-orders-count"><?php echo count($dspCandidates); ?></span></h3>
                        <div class="coverage-orders-table-wrap">
                            <table class="coverage-orders-table">
                                <thead><tr><th><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.product', 'Product')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.recorded_pass', 'Recorded Pass')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.dispatched', 'Dispatched')); ?></th><th class="num"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.col.not_dispatched', 'Not Yet Dispatched')); ?></th><th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th></tr></thead>
                                <tbody>
                                    <?php if ($dspCandidates === []): ?>
                                    <tr><td colspan="5"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.release.empty', 'No recorded QC pass quantity awaiting dispatch.')); ?></td></tr>
                                    <?php else: ?>
                                    <?php foreach (array_slice($dspCandidates, 0, 20) as $dRow): ?>
                                    <tr><td><?php echo htmlspecialchars((string)($dRow['parts_name'] ?? $dRow['product_name'] ?? '-')); ?></td><td class="num"><?php echo number_format((float)($dRow['pass_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($dRow['dispatched_qty'] ?? 0)); ?></td><td class="num"><?php echo number_format((float)($dRow['releasable_qty'] ?? 0)); ?></td><td><?php if ((int)($dRow['daily_order_id'] ?? 0) > 0): ?><a href="/u/<?php echo urlencode((string)($data['username'] ?? '')); ?>/orders?q=<?php echo (int)$dRow['daily_order_id']; ?>"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.open_order', 'Open order')); ?></a><?php endif; ?></td></tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (count($dspCandidates) > 20): ?><p class="u-muted-compact"><?php echo htmlspecialchars(sprintf($this->tr('operator.qc.showing_first', 'Showing first %d of %d'), 20, count($dspCandidates))); ?></p><?php endif; ?>
                        <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.release_note', 'Recorded QC pass quantity not yet dispatched. This is inspection evidence, not dispatch authorization.')); ?></p>
                    </div>
                    <?php endif; /* !$dspEmpty */ ?>
                </section>
