<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php if (!($readiness['available'] ?? false)): require __DIR__ . '/_read_unavailable.php'; return; endif; ?>

<?php
$tt = static function (string $key): string {
    return t($key);
};
$selectionState = (string)($selection_state ?? 'required');
$organizationId = (int)($organization_id ?? 0);
$eligibleOrganizationIds = array_values(array_map('intval', (array)($eligible_organization_ids ?? [])));
$organizationLabels = is_array($organization_labels ?? null) ? $organization_labels : [];
$categoryAccess = is_array($category_access ?? null) ? $category_access : [];
$filters = is_array($filters ?? null) ? $filters : [];
$defaultTo = (string)($filters['to_date'] ?? date('Y-m-d'));
$defaultFrom = (string)($filters['from_date'] ?? date('Y-m-d', strtotime($defaultTo . ' -13 days')));
$exportBase = [
    'organization_id' => $organizationId,
    'from_date' => $defaultFrom,
    'to_date' => $defaultTo,
    'product_id' => (int)($filters['product_id'] ?? 0) > 0 ? (int)$filters['product_id'] : '',
    'request_status' => (string)($filters['request_status'] ?? ''),
    'po_status' => (string)($filters['po_status'] ?? ''),
    'receipt_status' => (string)($filters['receipt_status'] ?? ''),
];
$statusOptions = static function (array $vocabulary, string $selected): string {
    $options = '<option value=""></option>';
    foreach ($vocabulary as $status) {
        $options .= '<option value="' . e($status) . '"' . ($selected === $status ? ' selected' : '') . '>' . e(ucfirst($status)) . '</option>';
    }

    return $options;
};
$qtyCell = static function ($value): string {
    return $value === null ? '&mdash;' : e((string)$value);
};
?>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e($tt('proc.report.title')) ?></h2>
      <div class="muted"><?= e($tt('proc.report.quantity_note')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/procurement/requests"><?= e($tt('proc.report.workspace_requests')) ?></a>
      <a class="btn" href="/apps/procurement/orders"><?= e($tt('proc.report.workspace_orders')) ?></a>
      <a class="btn" href="/apps/procurement/receipts"><?= e($tt('proc.report.workspace_receipts')) ?></a>
    </div>
  </div>
</div>

<div class="card">
  <form method="get" action="/apps/procurement/report">
    <div class="row">
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('proc.report.organization_label')) ?></span>
        <?php if ($eligibleOrganizationIds !== []): ?>
          <select class="input" name="organization_id">
            <?php foreach ($eligibleOrganizationIds as $eligibleId): ?>
              <?php $orgLabel = trim((string)($organizationLabels[$eligibleId] ?? '')); ?>
              <option value="<?= (int)$eligibleId ?>"<?= $eligibleId === $organizationId ? ' selected' : '' ?>><?= e($orgLabel !== '' ? $orgLabel . ' #' . (int)$eligibleId : '#' . (int)$eligibleId) ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input class="input" name="organization_id" value="<?= $organizationId > 0 ? (int)$organizationId : '' ?>" min="1" type="number">
        <?php endif; ?>
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('proc.report.period_from')) ?></span>
        <input class="input" type="date" name="from_date" value="<?= e($defaultFrom) ?>">
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('proc.report.period_to')) ?></span>
        <input class="input" type="date" name="to_date" value="<?= e($defaultTo) ?>">
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('proc.report.product_label')) ?></span>
        <input class="input" type="number" min="1" name="product_id" value="<?= (int)($filters['product_id'] ?? 0) > 0 ? (int)$filters['product_id'] : '' ?>">
      </label>
      <label class="control-field-compact">
        <span class="control-label">Request <?= e($tt('proc.operator.queue.status')) ?></span>
        <select class="input" name="request_status"><?= $statusOptions(['draft', 'approved', 'closed', 'cancelled'], (string)($filters['request_status'] ?? '')) ?></select>
      </label>
      <label class="control-field-compact">
        <span class="control-label">PO <?= e($tt('proc.operator.queue.status')) ?></span>
        <select class="input" name="po_status"><?= $statusOptions(['draft', 'approved', 'issued', 'partial', 'closed', 'cancelled'], (string)($filters['po_status'] ?? '')) ?></select>
      </label>
      <label class="control-field-compact">
        <span class="control-label">Receipt <?= e($tt('proc.operator.queue.status')) ?></span>
        <select class="input" name="receipt_status"><?= $statusOptions(['received', 'posted', 'cancelled'], (string)($filters['receipt_status'] ?? '')) ?></select>
      </label>
      <div class="control-actions">
        <button class="btn" type="submit"><?= e($tt('proc.report.organization_apply')) ?></button>
      </div>
    </div>
  </form>
</div>

<?php if ($selectionState === 'invalid'): ?>
<div class="card notice-err"><?= e($tt('proc.report.organization_invalid')) ?></div>
<?php elseif ($selectionState === 'denied'): ?>
<div class="card notice-err"><?= e($tt('proc.report.organization_denied')) ?></div>
<?php elseif ($selectionState === 'required'): ?>
<div class="card"><p class="muted"><?= e($tt('proc.report.organization_required')) ?></p></div>
<?php elseif (!empty($filter_invalid)): ?>
<div class="card notice-err"><?= e($tt('proc.report.filter_invalid')) ?></div>
<?php elseif (!empty($evidence_unavailable)): ?>
<div class="card notice-err"><?= e($tt('proc.report.evidence_unavailable')) ?></div>
<?php endif; ?>

<?php if (!empty($trace_active)): ?>
  <?php $trace = is_array($trace ?? null) ? $trace : ['state' => 'unavailable', 'request' => null, 'purchase_orders' => []]; ?>
  <div class="card">
    <h3 class="u-style-d462248a40"><?= e($tt('proc.report.trace_title')) ?></h3>
    <?php if (($trace['state'] ?? '') === 'invalid'): ?>
      <p class="notice-err"><?= e($tt('proc.report.trace_invalid')) ?></p>
    <?php elseif (($trace['state'] ?? '') === 'denied'): ?>
      <p class="muted"><?= e($tt('proc.report.trace_denied')) ?></p>
    <?php elseif (($trace['state'] ?? '') === 'unavailable'): ?>
      <p class="muted"><?= e($tt('proc.report.trace_unavailable')) ?></p>
    <?php elseif (($trace['state'] ?? '') === 'none'): ?>
      <p class="muted"><?= e($tt('proc.report.trace_none')) ?></p>
    <?php else: ?>
      <?php if (is_array($trace['request'] ?? null)): ?>
        <div class="ui-block">
          <strong><?= e($tt('proc.report.trace_request')) ?>:</strong>
          <?= e((string)$trace['request']['request_ref']) ?> ·
          <?= e((string)($trace['request']['request_status'] ?? '')) ?> ·
          <?= e(trim((string)($trace['request']['parts_number'] ?? '')) . ' ' . trim((string)($trace['request']['parts_name'] ?? ''))) ?> ·
          <?= e((string)($trace['request']['requested_qty'] ?? '')) ?> ·
          <?= e((string)($trace['request']['needed_date'] ?? '')) ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($trace['orders_truncated'])): ?>
        <p class="muted"><?= e($tt('proc.report.trace_orders_truncated')) ?></p>
      <?php endif; ?>
      <?php foreach ((array)($trace['purchase_orders'] ?? []) as $tracePo): ?>
        <?php $tracePoRow = is_array($tracePo['po'] ?? null) ? $tracePo['po'] : []; ?>
        <div class="ui-block">
          <strong><?= e($tt('proc.report.trace_order')) ?>:</strong>
          <?= e((string)($tracePoRow['po_ref'] ?? '')) ?> ·
          <?= e((string)($tracePoRow['po_status'] ?? '')) ?> ·
          <?= e((string)($tracePoRow['supplier_name'] ?? '')) ?> ·
          <?= e((string)($tracePoRow['order_date'] ?? '')) ?> ·
          <?= e((string)($tracePoRow['expected_date'] ?? '')) ?>
        </div>
        <?php if ((array)($tracePo['lines'] ?? []) !== []): ?>
          <div class="muted"><?= e($tt('proc.report.trace_lines')) ?></div>
          <div class="table-wrap"><table class="table"><thead><tr><th>Product</th><th>Ordered</th><th>Posted received</th><th>Outstanding</th><th><?= e($tt('proc.operator.queue.status')) ?></th></tr></thead><tbody>
            <?php foreach ((array)$tracePo['lines'] as $traceLine): ?>
              <tr>
                <td><?= e(trim((string)($traceLine['parts_number'] ?? '')) . ' ' . trim((string)($traceLine['parts_name'] ?? ''))) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($traceLine['ordered_qty'] ?? null) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($traceLine['line_posted_received_qty'] ?? null) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($traceLine['outstanding_qty'] ?? null) ?></td>
                <td><?= e((string)($traceLine['line_status'] ?? '')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody></table></div>
          <?php if (!empty($tracePo['lines_truncated'])): ?>
            <p class="muted"><?= e($tt('proc.report.trace_lines_truncated')) ?></p>
          <?php endif; ?>
        <?php endif; ?>
        <?php if (($categoryAccess['receipts'] ?? false) && (array)($tracePo['receipts'] ?? []) !== []): ?>
          <div class="muted"><?= e($tt('proc.report.trace_receipts')) ?></div>
          <div class="table-wrap"><table class="table"><thead><tr><th>Receipt</th><th>Product</th><th><?= e($tt('proc.operator.queue.quantity')) ?></th><th>Date</th><th><?= e($tt('proc.operator.queue.status')) ?></th></tr></thead><tbody>
            <?php foreach ((array)$tracePo['receipts'] as $traceReceipt): ?>
              <tr>
                <td><?= e((string)($traceReceipt['receipt_ref'] ?? '')) ?></td>
                <td><?= e(trim((string)($traceReceipt['parts_number'] ?? '')) . ' ' . trim((string)($traceReceipt['parts_name'] ?? ''))) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($traceReceipt['received_qty'] ?? null) ?></td>
                <td><?= e((string)($traceReceipt['receipt_date'] ?? '')) ?></td>
                <td><?= e((string)($traceReceipt['receipt_status'] ?? '')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody></table></div>
          <?php if (!empty($tracePo['receipts_truncated'])): ?>
            <p class="muted"><?= e($tt('proc.report.trace_receipts_truncated')) ?></p>
          <?php endif; ?>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endif; ?>
    <div class="ui-block">
      <a class="btn" href="/apps/procurement/report?<?= e(http_build_query($exportBase)) ?>"><?= e($tt('proc.report.trace_back')) ?></a>
    </div>
  </div>
<?php endif; ?>

<?php if ($selectionState === 'ready' && empty($evidence_unavailable) && empty($filter_invalid)): ?>
  <?php
    $categorySections = [
        'requests' => [
            'title' => $tt('proc.report.requests_title'),
            'note' => $tt('proc.report.requests_period_note'),
            'summary' => $requests_summary ?? null,
            'preview' => $requests_preview ?? [],
            'truncated' => !empty($requests_truncated),
            'workspace' => '/apps/procurement/requests',
        ],
        'purchase_orders' => [
            'title' => $tt('proc.report.orders_title'),
            'note' => $tt('proc.report.orders_period_note'),
            'summary' => $orders_summary ?? null,
            'preview' => $orders_preview ?? [],
            'truncated' => !empty($orders_truncated),
            'workspace' => '/apps/procurement/orders',
        ],
        'receipts' => [
            'title' => $tt('proc.report.receipts_title'),
            'note' => $tt('proc.report.receipts_period_note'),
            'summary' => $receipts_summary ?? null,
            'preview' => $receipts_preview ?? [],
            'truncated' => !empty($receipts_truncated),
            'workspace' => '/apps/procurement/receipts',
        ],
    ];
  ?>
  <?php foreach ($categorySections as $categoryKey => $section): ?>
    <div class="card">
      <h3 class="u-style-d462248a40"><?= e((string)$section['title']) ?></h3>
      <div class="muted"><?= e((string)$section['note']) ?></div>
      <?php if (!($categoryAccess[$categoryKey] ?? false)): ?>
        <p class="muted"><?= e($tt('proc.report.category_denied')) ?></p>
      <?php elseif (!is_array($section['summary'])): ?>
        <p class="muted"><?= e($tt('proc.report.evidence_unavailable')) ?></p>
      <?php else: ?>
        <?php $summary = $section['summary']; ?>
        <?php if (!empty($summary['totals_overflow']) || ($summary['incomplete_quantity_rows'] ?? 0) > 0): ?>
          <p class="muted"><?= e($tt('proc.report.incomplete_note')) ?></p>
        <?php endif; ?>
        <?php if (!empty($summary['contradictory_line_rows'])): ?>
          <p class="muted"><?= e($tt('proc.report.incomplete_note')) ?></p>
        <?php endif; ?>
        <?php if ($section['truncated']): ?>
          <p class="muted"><?= e($tt('proc.report.export_truncated')) ?></p>
        <?php endif; ?>
        <div class="table-wrap"><table class="table"><thead><tr><th><?= e($tt('proc.operator.queue.status')) ?></th><th class="u-style-54c2afb7ba">Count</th></tr></thead><tbody>
          <?php foreach ((array)($summary['by_status'] ?? []) as $statusLabel => $statusCount): ?>
            <tr><td><?= e((string)$statusLabel) ?></td><td class="u-style-54c2afb7ba"><?= (int)$statusCount ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
        <?php if ((array)($section['preview'] ?? []) === []): ?>
          <p class="muted"><?= e($tt('proc.report.empty')) ?></p>
        <?php elseif ($categoryKey === 'requests'): ?>
          <div class="table-wrap"><table class="table"><thead><tr><th>Reference</th><th>Product</th><th><?= e($tt('proc.operator.queue.quantity')) ?></th><th><?= e($tt('proc.operator.queue.status')) ?></th><th><?= e($tt('proc.operator.queue.needed_date')) ?></th><th><?= e($tt('proc.operator.queue.purchase_order')) ?></th></tr></thead><tbody>
            <?php foreach ((array)$section['preview'] as $r): ?>
              <tr>
                <td><a href="/apps/procurement/report?<?= e(http_build_query(array_merge($exportBase, ['trace_request_ref' => (string)$r['request_ref']]))) ?>"><?= e((string)$r['request_ref']) ?></a></td>
                <td><?= e(trim((string)($r['parts_number'] ?? '')) . ' ' . trim((string)($r['parts_name'] ?? ''))) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($r['requested_qty'] ?? null) ?></td>
                <td><?= e((string)$r['request_status']) ?></td>
                <td><?= e((string)($r['needed_date'] ?? '')) ?></td>
                <td><?= e(trim((string)($r['linked_po_ref'] ?? '')) !== '' ? (string)$r['linked_po_ref'] : $tt('proc.operator.queue.not_linked')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody></table></div>
        <?php elseif ($categoryKey === 'purchase_orders'): ?>
          <div class="table-wrap"><table class="table"><thead><tr><th>PO</th><th>Supplier</th><th>Product</th><th>Ordered</th><th>Posted received</th><th>Outstanding</th><th><?= e($tt('proc.operator.queue.status')) ?></th><th>Request</th></tr></thead><tbody>
            <?php foreach ((array)$section['preview'] as $r): ?>
              <tr>
                <td><a href="/apps/procurement/report?<?= e(http_build_query(array_merge($exportBase, ['trace_po_ref' => (string)$r['po_ref']]))) ?>"><?= e((string)$r['po_ref']) ?></a></td>
                <td><?= e((string)($r['supplier_name'] ?? '')) ?></td>
                <td><?= e(trim((string)($r['parts_number'] ?? '')) . ' ' . trim((string)($r['parts_name'] ?? ''))) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($r['ordered_qty'] ?? null) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($r['line_posted_received_qty'] ?? null) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($r['outstanding_qty'] ?? null) ?></td>
                <td><?= e((string)$r['po_status']) ?></td>
                <td><?= e((string)($r['request_ref'] ?? '')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody></table></div>
        <?php else: ?>
          <div class="table-wrap"><table class="table"><thead><tr><th>Receipt</th><th>PO</th><th>Product</th><th><?= e($tt('proc.operator.queue.quantity')) ?></th><th>Date</th><th><?= e($tt('proc.operator.queue.status')) ?></th></tr></thead><tbody>
            <?php foreach ((array)$section['preview'] as $r): ?>
              <tr>
                <td><?= e((string)$r['receipt_ref']) ?></td>
                <td><?= e((string)($r['po_ref'] ?? '')) ?></td>
                <td><?= e(trim((string)($r['parts_number'] ?? '')) . ' ' . trim((string)($r['parts_name'] ?? ''))) ?></td>
                <td class="u-style-54c2afb7ba"><?= $qtyCell($r['received_qty'] ?? null) ?></td>
                <td><?= e((string)($r['receipt_date'] ?? '')) ?></td>
                <td><?= e((string)$r['receipt_status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody></table></div>
        <?php endif; ?>
        <div class="ui-block">
          <a class="btn" href="/apps/procurement/export?<?= e(http_build_query(array_merge($exportBase, ['category' => $categoryKey]))) ?>"><?= e($tt('proc.report.export_download')) ?></a>
          <a class="btn" href="<?= e((string)$section['workspace']) ?>"><?= e($tt('proc.report.workspace_' . ($categoryKey === 'purchase_orders' ? 'orders' : $categoryKey))) ?></a>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
