<?php
// Operator Layer View: fulfillment (unified Preparation + Dispatch)
// All composer scope variables available via include.
?>
<?php
    $preparation = (array)($data['preparation_focus'] ?? []);
    $readyRows = (array)($preparation['ready_rows'] ?? []);
    $readyIndex = (array)($preparation['ready_index'] ?? []);
    $bundleRows = (array)($preparation['bundle_rows'] ?? []);
    $preparationDate = (string)($preparation['selected_date'] ?? date('Y-m-d'));
    $preparationProductId = (int)($preparation['selected_product_id'] ?? 0);
    $preparationDestinations = (array)($preparation['destinations'] ?? []);
    $preparationDestinationDefaults = (array)($preparation['destination_defaults'] ?? []);
    $preparationDefaultDriver = trim((string)($preparation['default_driver_name'] ?? ''));
    $preparationDefaultTruck = trim((string)($preparation['default_truck_no'] ?? ''));
    $preparationFlash = trim((string)($preparation['flash'] ?? ''));
    $preparationError = trim((string)($preparation['error'] ?? ''));

    $dispatch = (array)($data['dispatch_focus'] ?? []);
    $dispatchRows = (array)($dispatch['rows'] ?? []);
    // Preparation bundle evidence: the preparation focus payload supplies
    // no bundle dataset, so fall back to the already actor-scoped bundle
    // summaries from the dispatch window (same records, bundle grain).
    if ($bundleRows === [] && $dispatchRows !== []) {
        $bundleRows = array_map(static fn (array $row): array => [
            'bundle_id' => (int)($row['bundle_id'] ?? 0),
            'bundle_code' => (string)($row['load_reference'] ?? '-'),
            'pallet_code' => trim((string)($row['pallet_code'] ?? '')) !== '' ? (string)$row['pallet_code'] : '-',
            'destination' => (string)($row['destination'] ?? '-'),
            'parts_summary' => (string)($row['part_name'] ?? '-'),
            'total_qty' => $row['dispatchable_qty'] ?? 0,
            'eta_load_at' => (string)($row['eta_load_at'] ?? '-'),
            'driver_name' => (string)($row['driver_name'] ?? '-'),
            'truck_no' => (string)($row['truck_no'] ?? '-'),
            'status' => (string)($row['bundle_status'] ?? 'draft'),
        ], $dispatchRows);
    }
    $dispatchProducts = (array)($dispatch['products'] ?? []);
    $dispatchDestinations = (array)($dispatch['destinations'] ?? []);
    $dispatchDate = (string)($dispatch['selected_date'] ?? date('Y-m-d'));
    $dispatchToDate = (string)($dispatch['selected_to_date'] ?? $dispatchDate);
    $dispatchProductId = (int)($dispatch['selected_product_id'] ?? 0);
    $dispatchDefaultDriver = trim((string)($dispatch['default_driver_name'] ?? ''));
    $dispatchDefaultTruck = trim((string)($dispatch['default_truck_no'] ?? ''));
    $dispatchFlash = trim((string)($dispatch['flash'] ?? ''));
    $dispatchError = trim((string)($dispatch['error'] ?? ''));

    $currentQuery = (array)($data['current_query'] ?? []);
    $activeTab = trim((string)($currentQuery['tab'] ?? 'prepare'));
    if (!in_array($activeTab, ['prepare', 'dispatch'], true)) {
        $activeTab = 'prepare';
    }
    $uUser = urlencode((string)($data['username'] ?? ''));
    $fulfillmentBase = '/u/' . $uUser . '/fulfillment';
?>
<section class="recent-focus" aria-label="<?php echo htmlspecialchars($this->tr('operator.fulfillment.title', 'Fulfillment')); ?>">
    <h2 class="dashboard-top-title"><?php echo htmlspecialchars($this->tr('operator.fulfillment.title', 'Fulfillment')); ?></h2>
    <p class="recent-focus-subtitle"><?php echo htmlspecialchars($this->tr('operator.fulfillment.subtitle', 'Manage preparation bundles and dispatch queue in one place.')); ?></p>

    <!-- Sub-nav tabs (pill style matching production/processing) -->
    <nav class="operator-subnav" aria-label="<?php echo htmlspecialchars($this->tr('operator.fulfillment.tabs.label', 'Fulfillment sections')); ?>">
        <a
            href="<?php echo htmlspecialchars($fulfillmentBase . '?tab=prepare'); ?>"
            class="operator-subnav-item<?php echo $activeTab === 'prepare' ? ' operator-subnav-item--active' : ''; ?>"
            <?php echo $activeTab === 'prepare' ? 'aria-current="page"' : ''; ?>
        ><?php echo htmlspecialchars($this->tr('operator.fulfillment.tab.prepare', 'Preparation')); ?></a>
        <a
            href="<?php echo htmlspecialchars($fulfillmentBase . '?tab=dispatch'); ?>"
            class="operator-subnav-item<?php echo $activeTab === 'dispatch' ? ' operator-subnav-item--active' : ''; ?>"
            <?php echo $activeTab === 'dispatch' ? 'aria-current="page"' : ''; ?>
        ><?php echo htmlspecialchars($this->tr('operator.fulfillment.tab.dispatch', 'Dispatch')); ?></a>
    </nav>

    <?php if ($activeTab === 'prepare'): ?>

        <?php if ($preparationFlash !== ''): ?>
            <div class="surface-card">
                <p class="u-m-0"><?php echo htmlspecialchars($preparationFlash); ?></p>
            </div>
        <?php endif; ?>
        <?php if ($preparationError !== ''): ?>
            <div class="surface-card">
                <p class="u-m-0"><?php echo htmlspecialchars($this->tr($preparationError, 'Unable to load this data right now.')); ?></p>
            </div>
        <?php endif; ?>

        <section class="surface-card" aria-label="<?php echo htmlspecialchars($this->tr('operator.preparation.form.title', 'Prepare Order')); ?>">
            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.preparation.form.title', 'Prepare Order')); ?></h3>
            <div class="production-focus-actions u-mb-10">
                <button
                    class="btn ok"
                    type="button"
                    data-panel-toggle="preparationCreatePanel"
                    aria-expanded="false"
                ><?php echo htmlspecialchars($this->tr('operator.preparation.form.create', 'Prepare Order')); ?></button>
            </div>
            <div class="ui-block" id="preparationCreatePanel" hidden>
                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.unavailable_action', 'This action is not available from this workspace.')); ?></p>
            </div>
        </section>

        <section class="surface-card" aria-label="<?php echo htmlspecialchars($this->tr('operator.preparation.ready_table.title', 'Ready to Dispatch')); ?>">
            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.preparation.ready_table.title', 'Ready to Dispatch')); ?></h3>
            <div class="recent-focus-table-wrap">
                <table class="recent-focus-table">
                    <thead>
                        <tr>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.table.destination', 'Destination')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.table.dispatch_date', 'Dispatch Date')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.table.part', 'Part')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.table.qty', 'Ready Qty')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($readyRows === []): ?>
                            <tr>
                                <td colspan="4"><?php echo htmlspecialchars($this->tr('operator.preparation.ready_table.empty', 'No dispatch-ready orders found in current window.')); ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($readyRows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string)($row['destination'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['dispatch_date'] ?? '')); ?></td>
                                    <td><?php if ((int)($row['product_id'] ?? 0) > 0): ?><a href="/u/<?php echo $uUser; ?>/parts/detail?part_id=<?php echo (int)$row['product_id']; ?>"><?php echo htmlspecialchars(trim((string)($row['part_name'] ?? '-')) . ' (' . trim((string)($row['part_number'] ?? '-')) . ')'); ?></a><?php else: ?><?php echo htmlspecialchars(trim((string)($row['part_name'] ?? '-')) . ' (' . trim((string)($row['part_number'] ?? '-')) . ')'); ?><?php endif; ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['ready_qty'] ?? '0')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="surface-card" aria-label="<?php echo htmlspecialchars($this->tr('operator.preparation.bundle_table.title', 'Dispatch Ready Bundles')); ?>">
            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.preparation.bundle_table.title', 'Dispatch Ready Bundles')); ?></h3>
            <div class="recent-focus-table-wrap">
                <table class="recent-focus-table">
                    <thead>
                        <tr>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.bundle.bundle_code', 'Bundle')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.bundle.pallet_code', 'Pallet')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.table.destination', 'Destination')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.bundle.parts', 'Parts')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.bundle.total_qty', 'Total Qty')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.form.eta_load_at', 'Estimated Load Time')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.form.driver', 'Driver')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.preparation.form.truck', 'Truck')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('common.status', 'Status')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('common.action', 'Action')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($bundleRows === []): ?>
                            <tr>
                                <td colspan="10"><?php echo htmlspecialchars($this->tr('operator.preparation.bundle_table.empty', 'No preparation bundles found in current window.')); ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bundleRows as $row): ?>
                                <tr<?php if ((int)($row['bundle_id'] ?? 0) > 0): ?> class="operator-clickable-row" data-href="/u/<?php echo $uUser; ?>/dispatch/detail?bundle_id=<?php echo (int)$row['bundle_id']; ?>" title="<?php echo htmlspecialchars($this->tr('operator.dispatch.table.open_detail', 'Open detail')); ?>"<?php endif; ?>>
                                    <td><?php echo htmlspecialchars((string)($row['bundle_code'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['pallet_code'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['destination'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['parts_summary'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['total_qty'] ?? '0')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['eta_load_at'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['driver_name'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['truck_no'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['status'] ?? 'draft')); ?></td>
                                    <td><?php if ((int)($row['bundle_id'] ?? 0) > 0): ?><a href="/u/<?php echo $uUser; ?>/dispatch/detail?bundle_id=<?php echo (int)$row['bundle_id']; ?>"><?php echo htmlspecialchars($this->tr('operator.dispatch.table.open_detail', 'Open detail')); ?></a><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php elseif ($activeTab === 'dispatch'): ?>

        <?php if ($dispatchFlash !== ''): ?>
            <div class="surface-card">
                <p class="u-m-0"><?php echo htmlspecialchars($dispatchFlash); ?></p>
            </div>
        <?php endif; ?>
        <?php if ($dispatchError !== ''): ?>
            <div class="surface-card">
                <p class="u-m-0"><?php echo htmlspecialchars($this->tr($dispatchError, 'Unable to load this data right now.')); ?></p>
            </div>
        <?php endif; ?>

        <p class="recent-focus-subtitle"><?php echo htmlspecialchars($this->tr('operator.dispatch.window.subtitle', 'Showing 7-day window: {from} to {to}', ['from' => $dispatchDate, 'to' => $dispatchToDate])); ?></p>

        <section class="surface-card" aria-label="<?php echo htmlspecialchars($this->tr('operator.dispatch.form.title', 'Dispatch Entry')); ?>">
            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.dispatch.form.title', 'Dispatch Entry')); ?></h3>
            <div class="production-focus-actions u-mb-10">
                <button class="btn ok" type="button" data-panel-toggle="dispatchCreatePanel" aria-expanded="false"><?php echo htmlspecialchars($this->tr('operator.dispatch.form.create', 'Add Dispatch Entry')); ?></button>
            </div>
            <div class="ui-block" id="dispatchCreatePanel" hidden>
                <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.unavailable_action', 'This action is not available from this workspace.')); ?></p>
            </div>
        </section>

        <section class="surface-card" aria-label="<?php echo htmlspecialchars($this->tr('operator.dispatch.table.title', 'Dispatch Queue')); ?>">
            <h3 class="work-entry-embed-title"><?php echo htmlspecialchars($this->tr('operator.dispatch.table.title', 'Dispatch Queue')); ?></h3>
            <div class="recent-focus-table-wrap operator-table-scroll">
                <table class="recent-focus-table">
                    <thead>
                        <tr>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.date', 'Dispatch Date')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.destination', 'Destination')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.part', 'Part')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.bundle_qty', 'Bundle Qty')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.driver', 'Driver')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.truck', 'Truck')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.status', 'Status')); ?></th>
                            <th><?php echo htmlspecialchars($this->tr('operator.dispatch.table.load_reference', 'Load Ref')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($dispatchRows === []): ?>
                            <tr>
                                <td colspan="8"><?php echo htmlspecialchars($this->tr('operator.dispatch.table.empty', 'No dispatch entries found in current window.')); ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dispatchRows as $row): ?>
                                <?php $bundleId = (int)($row['bundle_id'] ?? 0); ?>
                                <tr
                                    <?php if ($bundleId > 0): ?>
                                    class="operator-clickable-row"
                                    data-href="/u/<?php echo $uUser; ?>/dispatch/detail?bundle_id=<?php echo $bundleId; ?>"
                                    title="<?php echo htmlspecialchars($this->tr('operator.dispatch.table.open_detail', 'Open detail')); ?>"
                                    <?php endif; ?>
                                >
                                    <td><?php echo htmlspecialchars((string)($row['dispatch_date'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['destination'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['part_name'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['dispatchable_qty'] ?? '0')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['driver_name'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['truck_no'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['bundle_status'] ?? $row['status'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['load_reference'] ?? '-')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php endif; ?>
</section>
