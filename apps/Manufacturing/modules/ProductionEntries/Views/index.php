<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php $auditSummary = is_array($audit_summary ?? null) ? $audit_summary : []; ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e(t('module.production_entries.title')) ?></h2>
      <div class="muted"><?= e(t('module.production_entries.subtitle')) ?></div>
    </div>
    <div class="module-header-actions">
      <?php if ((int)($monitoring_organization_id ?? 0) > 0): ?><a class="btn" href="/apps/manufacturing/production-entries/export?organization_id=<?= (int)$monitoring_organization_id ?>"><?= e(t('common.export')) ?></a><?php endif; ?>
      <a class="btn ok" href="/apps/manufacturing/production-entries/add"><?= e(t('module.production_entries.add')) ?></a>
    </div>
  </div>
</div>
<?php if (!empty($flash ?? '')): ?><div class="card notice-ok"><?= e((string)$flash) ?></div><?php endif; ?>
<?php if (!empty($error ?? '')): ?><div class="card notice-err"><?= e((string)$error) ?></div><?php endif; ?>
<div class="card">
  <form method="get" action="/apps/manufacturing/production-entries" class="control-row">
    <label class="control-field-compact">
      <span class="control-label"><?= e(t('common.date')) ?></span>
      <input class="input" type="date" name="production_date" value="<?= e((string)$production_date) ?>">
    </label>
    <label class="control-field">
      <span class="control-label"><?= e(t('common.machine')) ?></span>
      <select name="machine_id">
        <option value="0"><?= e(t('common.all')) ?></option>
        <?php foreach ($machines as $m): ?>
          <option value="<?= (int)$m['id'] ?>" <?= ((int)$machine_id === (int)$m['id']) ? 'selected' : '' ?>><?= e((string)$m['machine_no']) ?> - <?= e((string)$m['machine_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="control-field">
      <span class="control-label"><?= e(t('common.part')) ?></span>
      <select name="product_id">
        <option value="0"><?= e(t('common.all')) ?></option>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= ((int)$product_id === (int)$p['id']) ? 'selected' : '' ?>><?= e((string)$p['parts_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="control-field-compact">
      <span class="control-label"><?= e(t('common.status')) ?></span>
      <select class="input" name="status">
        <option value=""<?= (string)$status === '' ? ' selected' : '' ?>><?= e(t('common.all')) ?></option>
        <?php foreach (['Draft', 'Posted'] as $statusOption): ?>
          <option value="<?= e($statusOption) ?>"<?= (string)$status === $statusOption ? ' selected' : '' ?>><?= e(t('production_entries.status.' . strtolower($statusOption))) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="control-field-compact">
      <span class="control-label"><?= e(t('production_entries.organization_id_label')) ?></span>
      <select name="organization_id">
        <option value=""<?= (int)($organization_requested_id ?? 0) === 0 ? ' selected' : '' ?>><?= e(t('production_entries.organization_legacy_label')) ?></option>
        <?php $eligibleOrganizationIds = array_map('intval', (array)($organization_eligible_ids ?? [])); ?>
        <?php foreach ($eligibleOrganizationIds as $eligibleOrganizationId): ?>
          <option value="<?= (int)$eligibleOrganizationId ?>"<?= (int)($organization_requested_id ?? 0) === (int)$eligibleOrganizationId ? ' selected' : '' ?>>#<?= (int)$eligibleOrganizationId ?></option>
        <?php endforeach; ?>
        <?php if ((int)($organization_requested_id ?? 0) > 0 && !in_array((int)$organization_requested_id, $eligibleOrganizationIds, true)): ?>
          <option value="<?= (int)$organization_requested_id ?>" selected>#<?= (int)$organization_requested_id ?></option>
        <?php endif; ?>
      </select>
    </label>
    <div class="control-actions">
      <button class="btn" type="submit"><?= e(t('common.filter')) ?></button>
      <a class="btn" href="/apps/manufacturing/production-entries"><?= e(t('common.reset')) ?></a>
    </div>
  </form>
</div>
<?php if (!empty($production_plan_filter_requested)): ?>
<?php if (($production_plan_filter_state ?? null) === 'ready'): ?>
<div class="card"><div class="row"><span class="muted"><?= e(sprintf((string)t('production_entries.plan_filter_active'), (int)($production_plan_filter_id ?? 0))) ?></span><a class="btn" href="/apps/manufacturing/production-entries<?= (int)($monitoring_organization_id ?? 0) > 0 ? ('?organization_id=' . (int)$monitoring_organization_id) : '' ?>"><?= e(t('common.reset')) ?></a></div></div>
<?php elseif (($production_plan_filter_state ?? null) === 'invalid'): ?>
<div class="card notice-err"><?= e(t('production_entries.plan_filter_invalid')) ?></div>
<?php elseif (($production_plan_filter_state ?? null) === 'denied'): ?>
<div class="card notice-err"><?= e(t('production_entries.plan_filter_denied')) ?></div>
<?php endif; ?>
<?php endif; ?>
<?php if (is_array($monitoring ?? null)): ?>
<div class="card">
  <h3><?= e(t('production_entries.monitoring_title')) ?></h3>
  <div class="muted"><?= e(t('production_entries.monitoring_scope')) ?> #<?= (int)($monitoring_organization_id ?? 0) ?></div>
  <div class="stat-row">
    <div class="stat-box"><div class="stat-box-label"><?= e(t('production_entries.monitoring_plans')) ?></div><div class="stat-box-value"><?= (int)$monitoring['plan_count'] ?></div></div>
     <div class="stat-box"><div class="stat-box-label"><?= e(t('production_entries.monitoring_planned')) ?></div><div class="stat-box-value"><?= number_format((float)$monitoring['planned_qty'], 2) ?></div></div>
     <div class="stat-box"><div class="stat-box-label"><?= e(t('production_entries.monitoring_posted_good')) ?></div><div class="stat-box-value"><?= $monitoring['posted_good_qty'] === null ? e(t('production_entries.monitoring_incomplete_value')) : number_format((float)$monitoring['posted_good_qty'], 2) ?></div></div>
    <div class="stat-box"><div class="stat-box-label"><?= e(t('production_entries.monitoring_incomplete')) ?></div><div class="stat-box-value"><?= (int)$monitoring['incomplete_entry_count'] ?></div></div>
  </div>
  <div class="muted"><?= e(t('production_entries.monitoring_posted_only')) ?> · <?= e(t('production_entries.monitoring_legacy_excluded')) ?></div>
</div>
<?php elseif (!empty($organization_invalid)): ?>
<div class="card notice-err"><?= e(t('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif (!empty($monitoring_denied)): ?>
<div class="card notice-err"><?= e(t('production_entries.monitoring_organization_required')) ?></div>
<?php endif; ?>
<div class="card"><div class="table-wrap"><table><thead><tr><th><?= e(t('common.id')) ?></th><th><?= e(t('common.date')) ?></th><th><?= e(t('module.production_entries.shift')) ?></th><th><?= e(t('common.machine')) ?></th><th><?= e(t('common.part')) ?></th><th><?= e(t('module.production_entries.produced_qty')) ?></th><th><?= e(t('module.production_entries.rejected_qty')) ?></th><th><?= e(t('module.production_entries.good_qty')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('module.production_plans.last_activity')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><?php $summary = $auditSummary[(int)$r['id']] ?? []; ?><tr><td><?= (int)$r['id'] ?></td><td><?= e((string)$r['production_date']) ?></td><td><?= e((string)$r['shift']) ?></td><td><?= e((string)$r['machine_no']) ?> - <?= e((string)$r['machine_name']) ?></td><td><?= e((string)$r['parts_name']) ?> <span class="muted">(<?= e((string)$r['parts_number']) ?>)</span></td><td><?= e((string)$r['produced_qty']) ?></td><td><?= e((string)$r['rejected_qty']) ?></td><td><?= e((string)$r['good_qty']) ?></td><td><?= e((string)$r['status']) ?></td><td><?php if (!empty($summary)): ?><div class="ui-block"><?= e((string)($summary['action'] ?? '')) ?></div><div class="muted u-style-3995822e95"><?= e((string)($summary['actor'] ?? t('common.system'))) ?> @ <?= e((string)($summary['at'] ?? '')) ?></div><?php else: ?><span class="muted">-</span><?php endif; ?></td><td><div class="control-actions"><a class="btn" href="/apps/manufacturing/products/360?id=<?= (int)$r['product_id'] ?>"><?= e(t('ops.supervisor_cockpit.order_360')) ?></a><a class="btn" href="/apps/manufacturing/production-entries/edit?id=<?= (int)$r['id'] ?>"><?= e(t('common.edit')) ?></a><a class="btn" href="/apps/manufacturing/ledger?product_id=<?= (int)$r['product_id'] ?>&source_module=ProductionEntries&source_id=<?= (int)$r['id'] ?>"><?= e(t('nav.stock_ledger')) ?></a><form method="post" action="/apps/manufacturing/production-entries/delete" onsubmit="return confirm('<?= e(t('module.production_entries.delete_confirm')) ?>');"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn danger" type="submit"><?= e(t('common.delete')) ?></button></form></div></td></tr><?php endforeach; ?>
<?php if (empty($rows)): ?><tr><td colspan="11" class="muted"><?= e(t('module.production_entries.none')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
