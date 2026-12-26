<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>

<?php $statusOptions = ['Draft', 'Planned', 'InProgress', 'Completed', 'Closed', 'Cancelled']; ?>
<?php $auditSummary = is_array($audit_summary ?? null) ? $audit_summary : []; ?>
<?php
$statusLabelMap = [
  'Draft' => t('module.production_plans.status.draft'),
  'Planned' => t('module.production_plans.status.planned'),
  'InProgress' => t('module.production_plans.status.in_progress'),
  'In Progress' => t('module.production_plans.status.in_progress'),
  'Completed' => t('module.production_plans.status.completed'),
  'Closed' => t('module.production_plans.status.closed'),
  'On Hold' => t('module.production_plans.status.on_hold'),
  'Cancelled' => t('module.production_plans.status.cancelled'),
];
?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e(t('module.production_plans.title')) ?></h2>
      <div class="muted"><?= e(t('module.production_plans.subtitle')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/production-plans/print-next-two-weeks-pdf" target="_blank" rel="noopener"><?= e(t('module.production_plans.print')) ?></a>
      <a class="btn ok" href="/apps/manufacturing/production-plans/add"><?= e(t('module.production_plans.add')) ?></a>
    </div>
  </div>
</div>
<?php if (!empty($flash ?? '')): ?><div class="card notice-ok"><?= e((string)$flash) ?></div><?php endif; ?>
<?php if (!empty($error ?? '')): ?><div class="card notice-err"><?= e((string)$error) ?></div><?php endif; ?>
<?php $comparison = is_array($planning_comparison ?? null) ? $planning_comparison : []; ?>
<?php $comparisonRows = is_array($comparison['rows'] ?? null) ? $comparison['rows'] : []; ?>
<?php if (($comparison['state'] ?? '') === 'available' && $comparisonRows === []): ?><div class="card"><div class="muted"><?= e(t('module.production_plans.comparison.empty')) ?></div></div><?php endif; ?>
<?php if (($comparison['state'] ?? '') === 'available' && $comparisonRows !== []): ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e(t('module.production_plans.comparison.title')) ?></h2>
      <div class="muted"><?= e(t('module.production_plans.comparison.subtitle')) ?></div>
      <?php if (($comparison['complete'] ?? true) === false): ?><div class="muted"><?= e(t('module.production_plans.follow_up.incomplete')) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="table-wrap"><table><thead><tr><th><?= e(t('common.part')) ?></th><th><?= e(t('module.production_plans.comparison.open_demand')) ?></th><th><?= e(t('module.production_plans.comparison.stock')) ?></th><th><?= e(t('module.production_plans.comparison.shortage')) ?></th><th><?= e(t('module.production_plans.comparison.part_demand')) ?></th><th><?= e(t('module.production_plans.comparison.planned')) ?></th><th><?= e(t('module.production_plans.comparison.posted')) ?></th><th><?= e(t('module.production_plans.comparison.urgency')) ?></th></tr></thead><tbody>
  <?php foreach ($comparisonRows as $comparisonRow): ?>
    <?php $demand = (array)($comparisonRow['open_order_demand'] ?? []); ?>
    <?php $stock = (array)($comparisonRow['stock_observation'] ?? []); ?>
    <?php $shortage = (array)($comparisonRow['shortage_observation'] ?? []); ?>
    <?php $planned = (array)($comparisonRow['planned_supply_intention'] ?? []); ?>
    <?php $posted = (array)($comparisonRow['posted_actual'] ?? []); ?>
    <?php $urgency = (array)($comparisonRow['urgency'] ?? []); ?>
    <tr>
      <td><?= e((string)($comparisonRow['product_name'] ?? '')) ?> <span class="muted">(<?= e((string)($comparisonRow['product_number'] ?? '')) ?>)</span></td>
      <td><?= ($demand['state'] ?? '') === 'recorded' ? e((string)$demand['value']) : e(t('module.production_plans.comparison.unavailable')) ?><?php $buckets = (array)($comparisonRow['demand_buckets'] ?? []); ?><span class="muted"><br><?= e(t('module.production_plans.comparison.bucket.overdue')) ?>: <?= e((string)(($buckets['overdue'] ?? [])['value'] ?? '—')) ?> · <?= e(t('module.production_plans.comparison.bucket.in_window')) ?>: <?= e((string)(($buckets['in_window'] ?? [])['value'] ?? '—')) ?> · <?= e(t('module.production_plans.comparison.bucket.later')) ?>: <?= e((string)(($buckets['later'] ?? [])['value'] ?? '—')) ?> · <?= e(t('module.production_plans.comparison.bucket.undated')) ?>: <?= e((string)(($buckets['undated'] ?? [])['value'] ?? '—')) ?></span></td>
      <td><?= ($stock['state'] ?? '') === 'recorded' ? e((string)$stock['value']) : (($stock['state'] ?? '') === 'conflicted' ? e(t('module.production_plans.comparison.conflicted')) : e(t('module.production_plans.comparison.unavailable'))) ?><?php if (($stock['state'] ?? '') === 'recorded' && ($stock['observed_at'] ?? null) !== null): ?> <span class="muted">(<?= e((string)$stock['observed_at']) ?>)</span><?php endif; ?></td>
      <td><?= ($shortage['state'] ?? '') === 'recorded' ? e((string)$shortage['value']) : e(t('module.production_plans.comparison.unavailable')) ?></td>
      <td><?php $partDemand = (array)($comparisonRow['part_demand'] ?? []); ?><?= e((string)(($partDemand['production'] ?? [])['value'] ?? '')) ?> / <?= e((string)(($partDemand['assembly'] ?? [])['value'] ?? '')) ?> / <?= e((string)(($partDemand['qc'] ?? [])['value'] ?? '')) ?> <span class="muted">(<?= e(t('module.production_plans.comparison.unit_pcs')) ?>)</span></td>
      <td><?= ($planned['state'] ?? '') === 'recorded' ? e((string)$planned['value']) : e(t('module.production_plans.comparison.unavailable')) ?></td>
      <td><?= ($posted['state'] ?? '') === 'recorded' ? e((string)$posted['value']) : e(t('module.production_plans.comparison.unavailable')) ?></td>
      <td><?= e((string)($urgency['earliest_required_date'] ?? '')) ?><?php if (($urgency['state'] ?? '') !== ''): ?> <span class="muted"><?= e(t('module.production_plans.comparison.urgency.' . (string)$urgency['state'])) ?></span><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
<?php $recommendations = is_array($recommendations ?? null) ? $recommendations : []; ?>
<?php $recommendationRows = is_array($recommendations['rows'] ?? null) ? $recommendations['rows'] : []; ?>
<?php if (($recommendations['state'] ?? '') === 'available' && $recommendationRows === [] && ($recommendations['complete'] ?? true) === true): ?><div class="card"><div class="muted"><?= e(t('module.production_plans.recommendations.empty')) ?></div></div><?php endif; ?>
<?php if (($recommendations['state'] ?? '') === 'available' && ($recommendationRows !== [] || ($recommendations['complete'] ?? true) === false)): ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e(t('module.production_plans.recommendations.title')) ?></h2>
      <div class="muted"><?= e(t('module.production_plans.recommendations.subtitle')) ?></div>
      <?php if (($recommendations['complete'] ?? true) === false): ?><div class="muted"><?= e(t('module.production_plans.follow_up.incomplete')) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="table-wrap"><table><thead><tr><th><?= e(t('module.production_plans.recommendations.severity')) ?></th><th><?= e(t('module.production_plans.recommendations.recommendation')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead><tbody>
  <?php foreach ($recommendationRows as $recommendationRow): ?>
    <tr>
      <td><?= e(t('module.production_plans.recommendations.severity.' . (string)($recommendationRow['severity'] ?? ''))) ?></td>
      <td><strong><?= e(t((string)($recommendationRow['title_key'] ?? ''))) ?></strong>
        <?php if ((string)($recommendationRow['product_label'] ?? '') !== ''): ?><br><?= e((string)$recommendationRow['product_label']) ?><?php endif; ?>
        <?php if ((int)($recommendationRow['plan_id'] ?? 0) > 0): ?> <span class="muted">#<?= (int)$recommendationRow['plan_id'] ?><?php if ((string)($recommendationRow['plan_date'] ?? '') !== ''): ?> · <?= e((string)$recommendationRow['plan_date']) ?><?php endif; ?></span><?php endif; ?>
        <br><span class="muted"><?= e((string)($recommendationRow['evidence_summary'] ?? '')) ?></span>
        <br><span class="muted"><?= e((string)($recommendationRow['reason'] ?? '')) ?> · <?= e((string)($recommendationRow['uncertainty'] ?? '')) ?></span></td>
      <td><a class="btn" href="<?= e((string)(($recommendationRow['next_action'] ?? [])['url'] ?? '')) ?>"><?= e(t('module.production_plans.recommendations.review')) ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
<?php $followUp = is_array($follow_up ?? null) ? $follow_up : []; ?>
<?php $followUpRows = is_array($followUp['rows'] ?? null) ? $followUp['rows'] : []; ?>
<?php if (($followUp['state'] ?? '') === 'available' && ($followUpRows !== [] || ($followUp['complete'] ?? true) === false)): ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e(t('module.production_plans.follow_up.title')) ?></h2>
      <div class="muted"><?= e(t('module.production_plans.follow_up.subtitle')) ?></div>
    </div>
  </div>
  <?php if (($followUp['complete'] ?? true) === false): ?><div class="card notice-err"><?= e(t('module.production_plans.follow_up.incomplete')) ?></div><?php endif; ?>
  <div class="table-wrap"><table><thead><tr><th><?= e(t('common.id')) ?></th><th><?= e(t('common.date')) ?></th><th><?= e(t('common.part')) ?></th><th><?= e(t('common.machine')) ?></th><th><?= e(t('common.qty')) ?></th><th><?= e(t('module.production_plans.approval')) ?></th><th><?= e(t('module.production_plans.lock')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead><tbody>
  <?php foreach ($followUpRows as $followUpRow): ?>
    <tr>
      <td><?= (int)($followUpRow['id'] ?? 0) ?></td>
      <td><?= e((string)($followUpRow['plan_date'] ?? '')) ?></td>
      <td><?= e((string)($followUpRow['product_name'] ?? '')) ?> <span class="muted">(<?= e((string)($followUpRow['product_number'] ?? '')) ?>)</span></td>
      <td><?= e((string)($followUpRow['machine_label'] ?? '')) ?></td>
      <td><?= e((string)($followUpRow['planned_qty'] ?? '')) ?></td>
      <td><?= e((string)($followUpRow['approval_status'] ?? '')) ?></td>
      <td><?= !empty($followUpRow['locked']) ? e(t('module.production_plans.locked')) : e(t('module.production_plans.open')) ?></td>
      <td><div class="control-actions">
        <?php foreach ((array)($followUpRow['actions'] ?? []) as $followUpAction): ?>
          <a class="btn" href="<?= e((string)($followUpAction['url'] ?? '')) ?>"><?= e(t((string)($followUpAction['label_key'] ?? ''))) ?></a>
        <?php endforeach; ?>
        <a class="btn" href="/apps/manufacturing/production-plans/edit?id=<?= (int)($followUpRow['id'] ?? 0) ?>"><?= e(t('common.edit')) ?></a>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
</div>
<?php endif; ?>
<div class="card">
  <form method="get" action="/apps/manufacturing/production-plans" class="control-row pp-filter-row">
    <label class="control-field-compact pp-filter-date">
      <span class="control-label"><?= e(t('module.production_plans.plan_date')) ?></span>
      <input class="input" type="date" name="plan_date" value="<?= e((string)$plan_date) ?>">
    </label>
    <label class="control-field pp-filter-machine">
      <span class="control-label"><?= e(t('common.machine')) ?></span>
      <select name="machine_id">
        <option value="0"><?= e(t('common.all')) ?></option>
        <?php foreach ($machines as $m): ?>
          <option value="<?= (int)$m['id'] ?>" <?= ((int)$machine_id === (int)$m['id']) ? 'selected' : '' ?>><?= e((string)$m['machine_no']) ?> - <?= e((string)$m['machine_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="control-field-compact pp-filter-status">
      <span class="control-label"><?= e(t('common.status')) ?></span>
      <select name="status">
        <option value=""><?= e(t('common.all')) ?></option>
        <?php foreach ($statusOptions as $opt): ?>
          <option value="<?= e($opt) ?>" <?= ((string)$status === $opt) ? 'selected' : '' ?>><?= e((string)($statusLabelMap[$opt] ?? $opt)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="control-actions">
      <button class="btn" type="submit"><?= e(t('common.filter')) ?></button>
      <a class="btn" href="/apps/manufacturing/production-plans"><?= e(t('common.reset')) ?></a>
    </div>
  </form>
</div>
<div class="card"><div class="table-wrap"><table><thead><tr><th><?= e(t('common.id')) ?></th><th><?= e(t('common.date')) ?></th><th><?= e(t('common.machine')) ?></th><th><?= e(t('common.part')) ?></th><th><?= e(t('common.qty')) ?></th><th><?= e(t('common.sequence')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('module.production_plans.approval')) ?></th><th><?= e(t('module.production_plans.lock')) ?></th><th><?= e(t('common.coverage')) ?></th><th><?= e(t('common.shortage')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= (int)$r['id'] ?></td><td><?= e((string)$r['plan_date']) ?></td><td><?= e((string)$r['machine_no']) ?> - <?= e((string)$r['machine_name']) ?></td><td><?= e((string)$r['parts_name']) ?> <span class="muted">(<?= e((string)$r['parts_number']) ?>)</span></td><td><?= e((string)$r['planned_qty']) ?></td><td><?= (int)$r['sequence_no'] ?></td><td><?= e((string)($statusLabelMap[(string)$r['status']] ?? (string)$r['status'])) ?></td><td><?= e((string)($statusLabelMap[(string)($r['approval_status'] ?? 'Draft')] ?? (string)($r['approval_status'] ?? 'Draft'))) ?></td><td><?= trim((string)($r['locked_at'] ?? '')) !== '' ? e(t('module.production_plans.locked')) : e(t('module.production_plans.open')) ?></td><td><?= e((string)$r['coverage_pct']) ?></td><td><?= e((string)$r['shortage_qty']) ?></td><td><div class="control-actions"><a class="btn" href="/apps/manufacturing/production-plans/edit?id=<?= (int)$r['id'] ?>"><?= e(t('common.edit')) ?></a><form method="post" action="/apps/manufacturing/production-plans/delete" onsubmit="return confirm('<?= e(t('module.production_plans.delete_confirm')) ?>');"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn danger" type="submit"><?= e(t('common.delete')) ?></button></form></div></td></tr><?php endforeach; ?>
<?php if (empty($rows)): ?><tr><td colspan="12" class="muted"><?= e(t('module.production_plans.none')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
