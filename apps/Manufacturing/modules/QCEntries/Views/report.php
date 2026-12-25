<?php
$tt = static function (string $key): string {
  return t($key);
};
$report = $report ?? null;
$selectionState = (string)($selection_state ?? 'required');
$organizationId = (int)($organization_id ?? 0);
$eligibleOrganizationIds = array_values(array_map('intval', (array)($eligible_organization_ids ?? [])));
$organizationLabels = is_array($organization_labels ?? null) ? $organization_labels : [];
$filters = is_array($filters ?? null) ? $filters : null;
$filterInvalid = !empty($filter_invalid);
$summary = is_array($summary ?? null) ? $summary : null;
$byType = is_array($by_type ?? null) ? $by_type : [];
$byQualityState = is_array($by_quality_state ?? null) ? $by_quality_state : [];
$recent = is_array($recent ?? null) ? $recent : [];
$evidenceUnavailable = !empty($evidence_unavailable);
$exportTruncated = !empty($export_truncated);
$ready = $selectionState === 'ready' && $summary !== null && !$evidenceUnavailable && !$filterInvalid;

$defaultTo = (string)($filters['to_date'] ?? date('Y-m-d'));
$defaultFrom = (string)($filters['from_date'] ?? date('Y-m-d', strtotime($defaultTo . ' -13 days')));
$reportQuery = http_build_query([
    'organization_id' => $organizationId,
    'from_date' => $defaultFrom,
    'to_date' => $defaultTo,
    'qc_type' => (string)($filters['qc_type'] ?? ''),
    'quality_state' => (string)($filters['quality_state'] ?? ''),
    'product_id' => (int)($filters['product_id'] ?? 0) > 0 ? (int)$filters['product_id'] : '',
    'production_entry_id' => (int)($filters['production_entry_id'] ?? 0) > 0 ? (int)$filters['production_entry_id'] : '',
]);
?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"> <?= e($tt('q_c_entries.qc_entries_report_title')) ?> </h2>
      <div class="muted"> <?= e($tt('q_c_entries.report_scope_exact')) ?> </div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/qc-entries">&larr; <?= e($tt('app.manufacturing.qc_entries.index.table.display_name')) ?></a>
    </div>
  </div>
</div>

<?php if (!is_array($report)): ?>
<div class="card notice-err"><?= e($tt('q_c_entries.report_unavailable_message')) ?></div>
<?php else: ?>
<div class="card">
  <form method="get" action="/apps/manufacturing/qc-entries/report">
    <div class="row">
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('q_c_entries.report_organization_label')) ?></span>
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
        <span class="control-label"><?= e($tt('q_c_entries.report_period_from')) ?></span>
        <input class="input" type="date" name="from_date" value="<?= e($defaultFrom) ?>">
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('q_c_entries.report_period_to')) ?></span>
        <input class="input" type="date" name="to_date" value="<?= e($defaultTo) ?>">
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('q_c_entries.report_type_label')) ?></span>
        <input class="input" type="text" name="qc_type" value="<?= e((string)($filters['qc_type'] ?? '')) ?>">
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('q_c_entries.report_quality_state_label')) ?></span>
        <select class="input" name="quality_state">
          <option value=""><?= e($tt('q_c_entries.report_any_state')) ?></option>
          <option value="approved"<?= (string)($filters['quality_state'] ?? '') === 'approved' ? ' selected' : '' ?>><?= e($tt('q_c_entries.report_state_approved')) ?></option>
          <option value="not_final"<?= (string)($filters['quality_state'] ?? '') === 'not_final' ? ' selected' : '' ?>><?= e($tt('q_c_entries.report_state_not_final')) ?></option>
        </select>
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('q_c_entries.report_product_label')) ?></span>
        <input class="input" type="number" min="1" name="product_id" value="<?= (int)($filters['product_id'] ?? 0) > 0 ? (int)$filters['product_id'] : '' ?>">
      </label>
      <label class="control-field-compact">
        <span class="control-label"><?= e($tt('q_c_entries.report_entry_label')) ?></span>
        <input class="input" type="number" min="1" name="production_entry_id" value="<?= (int)($filters['production_entry_id'] ?? 0) > 0 ? (int)$filters['production_entry_id'] : '' ?>">
      </label>
      <div class="control-actions">
        <button class="btn" type="submit"><?= e($tt('q_c_entries.report_organization_apply')) ?></button>
      </div>
    </div>
  </form>
</div>

<?php if ($selectionState === 'invalid'): ?>
<div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($selectionState === 'denied'): ?>
<div class="card notice-err"><?= e($tt('q_c_entries.report_organization_denied')) ?></div>
<?php elseif ($selectionState === 'required'): ?>
<div class="card"><p class="muted"><?= e($tt('q_c_entries.report_organization_required')) ?></p></div>
<?php elseif ($filterInvalid): ?>
<div class="card notice-err"><?= e($tt('q_c_entries.report_filter_invalid')) ?></div>
<?php elseif ($evidenceUnavailable || $summary === null): ?>
<div class="card notice-err"><?= e($tt('q_c_entries.report_evidence_unavailable')) ?></div>
<?php endif; ?>

<?php if ($ready): ?>
<div class="card">
  <div class="row u-style-f679ea63c2">
    <div class="ui-block">
      <div class="ui-block"><strong><?= e($tt('q_c_entries.report_key_label')) ?></strong> <?= e((string)($report['report_key'] ?? '-')) ?></div>
      <div class="muted"><strong>Owner:</strong> <?= e((string)($report['owner'] ?? 'module')) ?> &middot; <strong>Scope:</strong> <?= e((string)($report['scope'] ?? '-')) ?></div>
      <div class="muted"><?= e($tt('q_c_entries.report_scope_exact')) ?></div>
      <div class="muted"><?= e($tt('q_c_entries.report_quantity_note')) ?></div>
      <?php if (($summary['incomplete_quantity_rows'] ?? 0) > 0 || ($summary['contradictory_quantity_rows'] ?? 0) > 0): ?>
        <div class="muted"><?= e($tt('q_c_entries.report_incomplete_note')) ?></div>
      <?php endif; ?>
      <?php if (!empty($summary['totals_overflow'])): ?>
        <div class="muted"><?= e($tt('q_c_entries.report_totals_unavailable')) ?></div>
      <?php endif; ?>
      <?php if ($exportTruncated): ?>
        <div class="muted"><?= e($tt('q_c_entries.report_export_truncated')) ?></div>
      <?php endif; ?>
    </div>
    <div class="ui-block">
      <a class="btn" href="/apps/manufacturing/qc-entries/export?<?= e($reportQuery) ?>"><?= e($tt('q_c_entries.report_export_download')) ?></a>
      <a class="btn" href="/apps/manufacturing/qc-entries/print?<?= e($reportQuery) ?>" target="_blank" rel="noopener"><?= e($tt('common.print_page')) ?></a>
      <a class="btn" href="/apps/manufacturing/qc-entries/print-pdf?<?= e($reportQuery) ?>"><?= e($tt('q_c_entries.report_pdf_download')) ?></a>
    </div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"> <?= e($tt('q_c_entries.14_day_snapshot_title')) ?> </h3>
  <div class="row u-style-034ef58065">
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_total_records')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['total_records'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_approved_records')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['approved_records'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_not_final_records')) ?></div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['not_final_records'] ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_checked_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= ($summary['checked_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['checked_qty']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_passed_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= ($summary['passed_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['passed_qty']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_failed_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= ($summary['failed_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['failed_qty']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_unclassified_qty')) ?></div><div class="u-style-b9199e22b2"><strong><?= ($summary['unclassified_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['unclassified_qty']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_pass_share')) ?></div><div class="u-style-b9199e22b2"><strong><?= ($summary['recorded_pass_share_percent'] ?? null) === null ? '&mdash;' : e(number_format((float)$summary['recorded_pass_share_percent'], 1)) . '%' ?></strong></div></div>
  </div>
</div>

<div class="card">
  <div class="row u-style-3fe271b1ae">
    <div class="u-style-a58e8b24d9">
      <h4 class="u-style-ad7f18b19e"> <?= e($tt('q_c_entries.report_by_type_title')) ?> </h4>
      <?php if (!$byType): ?><p class="muted"><?= e($tt('q_c_entries.report_empty')) ?></p>
      <?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th><?= e($tt('q_c_entries.report_type_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('q_c_entries.report_count_column')) ?></th></tr></thead><tbody>
          <?php foreach ($byType as $typeLabel => $typeCount): ?>
            <tr><td><?= e((string)$typeLabel) ?></td><td class="u-style-54c2afb7ba"><?= (int)$typeCount ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
    <div class="u-style-a58e8b24d9">
      <h4 class="u-style-ad7f18b19e"> <?= e($tt('q_c_entries.report_by_state_title')) ?> </h4>
        <div class="table-wrap"><table class="table"><thead><tr><th><?= e($tt('q_c_entries.report_quality_state_label')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('q_c_entries.report_count_column')) ?></th></tr></thead><tbody>
          <tr><td><?= e($tt('q_c_entries.report_state_approved')) ?></td><td class="u-style-54c2afb7ba"><?= (int)($byQualityState['approved'] ?? 0) ?></td></tr>
          <tr><td><?= e($tt('q_c_entries.report_state_not_final')) ?></td><td class="u-style-54c2afb7ba"><?= (int)($byQualityState['not_final'] ?? 0) ?></td></tr>
        </tbody></table></div>
    </div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"><?= e($tt('q_c_entries.report_recent_title')) ?></h3>
  <?php if (!$recent): ?><p class="muted u-style-1169661891"><?= e($tt('q_c_entries.report_empty')) ?></p>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= e($tt('q_c_entries.report_entry_column')) ?></th><th><?= e($tt('q_c_entries.report_date_column')) ?></th><th><?= e($tt('q_c_entries.report_part_column')) ?></th><th><?= e($tt('q_c_entries.report_type_column')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('q_c_entries.report_checked_qty')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('q_c_entries.report_passed_qty')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('q_c_entries.report_failed_qty')) ?></th><th class="u-style-54c2afb7ba"><?= e($tt('q_c_entries.report_unclassified_qty')) ?></th><th><?= e($tt('common.status_label')) ?></th><th><?= e($tt('q_c_entries.report_workflow_column')) ?></th><th><?= e($tt('q_c_entries.report_approval_column')) ?></th><th><?= e($tt('q_c_entries.report_quality_state_label')) ?></th><th><?= e($tt('q_c_entries.report_attribution_column')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><a href="/apps/manufacturing/qc-entries/edit?id=<?= (int)$r['qc_entry_id'] ?>">#<?= (int)$r['qc_entry_id'] ?></a></td>
            <td><?= e((string)$r['inspection_at']) ?></td>
            <td><?= e((string)$r['parts_number']) ?> &middot; <span class="muted"><?= e((string)$r['parts_name']) ?></span></td>
            <td><?= e((string)$r['qc_type']) ?></td>
            <td class="u-style-54c2afb7ba"><?= e((string)$r['checked_qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= e((string)$r['pass_qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= e((string)$r['failed_qty'] ?? $r['fail_qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= e((string)($r['unclassified_qty'] ?? '')) ?></td>
            <td><?= e((string)$r['qc_status']) ?></td>
            <td><?= e((string)($r['workflow_state'] ?? '')) ?></td>
            <td><?= e((string)$r['approval_status']) ?></td>
            <td><?= e((string)$r['quality_state']) ?></td>
            <td><?= e((string)$r['historical_ipm_state']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
