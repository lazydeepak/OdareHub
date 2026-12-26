<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$tt = static function (string $key): string {
  return t($key);
};
?>
<?php $activityTimeline = is_array($activity_timeline ?? null) ? $activity_timeline : []; ?>
<?php $qualityEvidence = is_array($quality_evidence ?? null) ? $quality_evidence : ['state' => 'unavailable_under_authorization', 'rows' => [], 'limit' => 200]; ?>
<?php
$qualityStateLabel = static function (string $state): string {
  return match ($state) {
    'approved' => t('production_entries.quality_evidence_approved'),
    'attributed' => t('production_entries.quality_evidence_attributed'),
    'incomplete_snapshot_chain' => t('production_entries.quality_evidence_incomplete_snapshot'),
    'not_final' => t('production_entries.quality_evidence_not_final'),
    default => $state,
  };
};
$qualityQuantity = static function (mixed $value): string {
  return $value === null || $value === '' ? t('production_entries.quality_evidence_missing_quantity') : (string)$value;
};
?>
<div class="card"><div class="row u-style-2d7d2729a4"><h2 class="u-style-1169661891"><?= e(t('edit')) ?> Production Entry #<?= (int)$row['id'] ?></h2><a class="btn" href="/apps/manufacturing/production-entries"><?= e(t('back_to_list')) ?></a></div></div>
<?php if (!empty($error ?? '')): ?><div class="card u-style-64e7e2c551"><?= e((string)$error) ?></div><?php endif; ?>
<?php $ownership_title = 'Operational Ownership'; require APP_ROOT . '/public/views/partials/ownership_summary.php'; ?>
<?php if ((int)($row['production_plan_id'] ?? 0) > 0): ?>
<div class="card">
  <h3><?= e(t('production_entries.ipm_reference_title')) ?></h3>
  <div class="muted"><?= e(t('production_entries.ipm_reference_planning_only')) ?></div>
  <div class="control-row">
    <div class="ui-block"><strong><?= e(t('production_entries.plan_id_label')) ?></strong> #<?= (int)$row['production_plan_id'] ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.planned_qty_label')) ?></strong> <?= e((string)($row['planned_qty_snapshot'] ?? '')) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.revision_label')) ?></strong> #<?= (int)($row['ipm_mold_revision_id'] ?? 0) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.reference_state_label')) ?></strong> <?= e((string)($row['execution_reference_state'] ?? '')) ?></div>
  </div>
  <?php
  require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntrySetupEvidenceProjection.php';
  $setupEvidence = \Plugins\ProductionEntries\Services\ProductionEntrySetupEvidenceProjection::fromEntry($row);
  ?>
  <?php if ($setupEvidence['available']): ?>
  <?php $seFields = $setupEvidence['fields']; ?>
  <div style="width:100%;margin-top:0.5rem;">
    <strong><?= e(t('production_entries.setup_evidence_title')) ?></strong>
    <div class="muted"><?= e(t('production_entries.setup_evidence_note')) ?></div>
  </div>
  <div class="control-row">
    <div class="ui-block"><strong><?= e(t('production_entries.revision_label')) ?></strong> #<?= (int)$setupEvidence['revision_id'] ?><?php if ($setupEvidence['mold_id']): ?> (mold #<?= (int)$setupEvidence['mold_id'] ?>)<?php endif; ?></div>
    <?php
    $fmt = static function (mixed $v): string {
        if ($v === null || $v === '') return t('production_entries.setup_evidence_missing');
        return (string)$v;
    };
    ?>
    <div class="ui-block"><strong><?= e(t('production_entries.cavity_count_label')) ?></strong> <?= e($fmt($seFields['cavity_count'] ?? null)) ?><?php if (isset($seFields['effective_cavity_count']) && $seFields['effective_cavity_count'] !== null): ?> (<?= e(t('production_entries.effective_cavity_label')) ?>: <?= e($fmt($seFields['effective_cavity_count'])) ?>)<?php endif; ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.cycle_time_label')) ?></strong> <?= e($fmt($seFields['cycle_time_sec'] ?? null)) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.shot_weight_label')) ?></strong> <?= e($fmt($seFields['min_shot_g_required'] ?? null)) ?><?php if (isset($seFields['part_weight_g']) && $seFields['part_weight_g'] !== null): ?> (part: <?= e($fmt($seFields['part_weight_g'])) ?>g, runner: <?= e($fmt($seFields['runner_sprue_weight_g'] ?? null)) ?>g)<?php endif; ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.clamp_force_label')) ?></strong> <?= e($fmt($seFields['min_clamp_ton_required'] ?? null)) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.runner_type_label')) ?></strong> <?= e(isset($seFields['runner_type']) && $seFields['runner_type'] !== null ? $seFields['runner_type'] : t('production_entries.setup_evidence_missing')) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.mold_dimensions_label')) ?></strong> <?= e($fmt($seFields['mold_width_mm'] ?? null)) ?> × <?= e($fmt($seFields['mold_height_mm'] ?? null)) ?> × <?= e($fmt($seFields['mold_thickness_mm'] ?? null)) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.changeover_estimate_label')) ?></strong> <?= e($fmt($seFields['mold_changeover_duration_sec'] ?? null)) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.setup_duration_label')) ?></strong> <?= e($fmt($seFields['setup_duration_sec'] ?? null)) ?></div>
  </div>
  <?php elseif ($setupEvidence['reason'] === 'unlinked'): ?>
  <div class="muted"><?= e(t('production_entries.setup_evidence_unlinked')) ?></div>
  <?php elseif (in_array($setupEvidence['reason'], ['identity_mismatch', 'unsupported_contract', 'incomplete_snapshot'], true)): ?>
  <div class="muted"><?= e(t('production_entries.setup_evidence_inconsistent')) ?></div>
  <?php else: ?>
  <div class="muted"><?= e(t('production_entries.setup_evidence_unavailable')) ?></div>
  <?php endif; ?>
</div>
<?php endif; ?>
<div class="card pe-quality-evidence">
  <h3><?= e(t('production_entries.quality_evidence_title')) ?></h3>
  <?php if (!empty($can_open_qc) && (int)($row['organization_id'] ?? 0) > 0 && (int)($row['production_plan_id'] ?? 0) > 0): ?>
    <div class="control-actions"><a class="btn ok" href="/apps/manufacturing/qc-entries/add?production_entry_id=<?= (int)$row['id'] ?>&organization_id=<?= (int)$row['organization_id'] ?>"><?= e(t('production_entries.quality_evidence_record_link')) ?></a></div>
  <?php endif; ?>
  <div class="muted"><?= e(t('production_entries.quality_evidence_description')) ?></div>
  <?php if (($qualityEvidence['state'] ?? '') === 'available' && !empty($qualityEvidence['rows'])): ?>
    <div class="muted pe-quality-evidence-bound"><?= e(str_replace('{limit}', (string)(int)($qualityEvidence['limit'] ?? 200), t('production_entries.quality_evidence_bounded'))) ?></div>
    <div class="table-wrap"><table class="pe-quality-evidence-table">
      <thead><tr>
        <th><?= e(t('production_entries.quality_evidence_identity')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_type')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_lifecycle')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_quality_state')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_checked_qty')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_pass_qty')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_fail_qty')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_history')) ?></th>
        <th><?= e(t('production_entries.quality_evidence_production_qty')) ?></th>
      </tr></thead>
      <tbody><?php foreach ((array)$qualityEvidence['rows'] as $qualityRow): ?>
        <tr>
          <td>#<?= (int)($qualityRow['qc_entry_id'] ?? 0) ?></td>
          <td><?= e((string)($qualityRow['qc_type'] ?? '')) ?></td>
          <td><?= e((string)($qualityRow['qc_status'] ?? '')) ?></td>
          <td><?= e($qualityStateLabel((string)($qualityRow['quality_state'] ?? 'not_final'))) ?></td>
          <td><?= e($qualityQuantity($qualityRow['checked_qty'] ?? null)) ?></td>
          <td><?= e($qualityQuantity($qualityRow['pass_qty'] ?? null)) ?></td>
          <td><?= e($qualityQuantity($qualityRow['fail_qty'] ?? null)) ?></td>
          <td><?= e($qualityStateLabel((string)($qualityRow['historical_ipm_state'] ?? 'incomplete_snapshot_chain'))) ?></td>
          <td><?= e((int)($qualityRow['production_quantity_incomplete'] ?? 1) === 1 ? t('production_entries.quality_evidence_production_incomplete') : t('production_entries.quality_evidence_production_complete')) ?></td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php else: ?>
    <div class="pe-quality-evidence-state"><?= e(match ((string)($qualityEvidence['state'] ?? 'unavailable_under_authorization')) {
      'no_exact_linked_evidence' => t('production_entries.quality_evidence_no_exact_link'),
      'unavailable_organization_context' => t('production_entries.quality_evidence_unavailable_organization'),
      'read_model_unavailable' => t('production_entries.quality_evidence_unavailable_read_model'),
      default => t('production_entries.quality_evidence_unavailable_authorization'),
    }) ?></div>
  <?php endif; ?>
</div>
<?php
$dispositionRows = is_array($dispositions ?? null) ? $dispositions : [];
$dispositionSummary = is_array($disposition_summary ?? null) ? $disposition_summary : [];
$dispositionAvailable = (string)($disposition_state ?? '') === 'available';
$canRecordDisposition = (bool)($can_record_disposition ?? false);
$dispositionLabel = static function (string $value): string {
  $key = 'production_entries.disposition.kind.' . strtolower(trim($value));
  $label = t($key);
  return $label === $key ? $value : $label;
};
?>
<div class="card pe-dispositions">
  <h3><?= e(t('production_entries.disposition.title')) ?></h3>
  <div class="muted"><?= e(t('production_entries.disposition.description')) ?></div>
  <div class="control-row">
    <div class="ui-block"><strong><?= e(t('production_entries.disposition.rejected')) ?></strong> <?= e((string)($dispositionSummary['rejected_quantity'] ?? '0.0000')) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.disposition.disposed')) ?></strong> <?= e((string)($dispositionSummary['disposed_quantity'] ?? '0.0000')) ?></div>
    <div class="ui-block"><strong><?= e(t('production_entries.disposition.remaining')) ?></strong> <?= e((string)($dispositionSummary['remaining_quantity'] ?? '0.0000')) ?></div>
  </div>
  <?php if ($dispositionRows !== []): ?>
    <div class="table-wrap"><table>
      <thead><tr>
        <th><?= e(t('production_entries.disposition.quantity')) ?></th>
        <th><?= e(t('production_entries.disposition.kind')) ?></th>
        <th><?= e(t('production_entries.disposition.reason')) ?></th>
        <th><?= e(t('production_entries.disposition.qc_link')) ?></th>
        <th><?= e(t('production_entries.disposition.decided_at')) ?></th>
      </tr></thead>
      <tbody><?php foreach ($dispositionRows as $disposition): ?>
        <tr>
          <td><?= e((string)($disposition['quantity'] ?? '')) ?></td>
          <td><?= e($dispositionLabel((string)($disposition['disposition'] ?? ''))) ?></td>
          <td><?= e((string)($disposition['reason_code'] ?? '')) ?></td>
          <td><?= (int)($disposition['qc_entry_id'] ?? 0) > 0 ? '#' . (int)$disposition['qc_entry_id'] : '-' ?></td>
          <td><?= e((string)($disposition['decided_at'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php else: ?>
    <div class="muted"><?= e(t('production_entries.disposition.none')) ?></div>
  <?php endif; ?>
  <?php if (!$dispositionAvailable): ?>
    <div class="muted"><?= e(t('production_entries.disposition.unavailable')) ?></div>
  <?php elseif ($canRecordDisposition): ?>
    <form method="post" action="/apps/manufacturing/production-entries/disposition" class="row">
      <input type="hidden" name="csrf" value="<?= e((string)($csrf ?? '')) ?>">
      <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
      <div><label class="muted"><?= e(t('production_entries.disposition.quantity')) ?></label><input class="input" type="number" name="quantity" min="0.0001" step="0.0001" required></div>
      <div><label class="muted"><?= e(t('production_entries.disposition.kind')) ?></label><select class="input" name="disposition"><?php foreach (['rework', 'reject', 'scrap'] as $kind): ?><option value="<?= e($kind) ?>"><?= e($dispositionLabel($kind)) ?></option><?php endforeach; ?></select></div>
      <div><label class="muted"><?= e(t('production_entries.disposition.reason')) ?></label><input class="input" name="reason_code" maxlength="40" required></div>
      <div><label class="muted"><?= e(t('production_entries.disposition.qc_link')) ?></label><select class="input" name="qc_entry_id"><option value="">-</option><?php foreach ((array)($qualityEvidence['rows'] ?? []) as $qualityRow): ?><option value="<?= (int)($qualityRow['qc_entry_id'] ?? 0) ?>">#<?= (int)($qualityRow['qc_entry_id'] ?? 0) ?></option><?php endforeach; ?></select></div>
      <div><label class="muted"><?= e(t('production_entries.disposition.note')) ?></label><input class="input" name="note" maxlength="255"></div>
      <button class="btn ok" type="submit"><?= e(t('production_entries.disposition.record')) ?></button>
    </form>
  <?php endif; ?>
</div>
<?php if (!empty($activityTimeline)): ?><div class="card"><h3 class="u-style-d462248a40"><?= e(t('production_entries.timeline_title')) ?></h3><div class="table-wrap"><table><thead><tr><th><?= e(t('production_entries.timeline_when')) ?></th><th><?= e(t('common.action')) ?></th><th><?= e(t('production_entries.timeline_type')) ?></th><th> <?= e($tt('production_entries.state_column')) ?> </th><th><?= e(t('production_entries.timeline_reason')) ?></th><th><?= e(t('production_entries.timeline_changes')) ?></th><th><?= e(t('production_entries.timeline_actor')) ?></th></tr></thead><tbody><?php foreach ($activityTimeline as $event): ?><tr><td><?= e((string)($event['created_at'] ?? '')) ?></td><td><?= e((string)($event['action_name'] ?? '')) ?></td><td><?= e((string)($event['event_type'] ?? '')) ?></td><td><?= e((string)($event['old_state'] ?? '-')) ?> -> <?= e((string)($event['new_state'] ?? '-')) ?></td><td><?= e(trim((string)($event['reason_text'] ?? '')) !== '' ? (string)$event['reason_text'] : (string)($event['note_text'] ?? '')) ?></td><td><?php $diff = is_array($event['diff'] ?? null) ? $event['diff'] : []; ?><?php if (!empty($diff)): ?><?php $items = []; foreach ($diff as $d) { $items[] = (string)($d['field'] ?? '') . ': ' . (string)($d['old'] ?? '-') . ' -> ' . (string)($d['new'] ?? '-'); } ?><?= e(implode(' | ', $items)) ?><?php else: ?>-<?php endif; ?></td><td><?= e((string)($event['actor_label'] ?? t('common.system'))) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php if (!empty($can_edit_entry) && !empty($status_options)): ?>
<div class="card">
  <h3><?= e(t('production_entries.lifecycle_title')) ?></h3>
  <div class="muted"><?= e(t('production_entries.lifecycle_current_label')) ?>: <strong><?= e((string)$row['status']) ?></strong></div>
  <div class="control-row">
  <?php foreach ((array)$status_options as $targetStatus): ?>
    <?php $lifecycleActionLabelKey = 'production_entries.lifecycle_action_' . strtolower((string)$targetStatus); ?>
    <form method="post" action="/apps/manufacturing/production-entries/lifecycle" onsubmit="return confirm('<?= e(str_replace(['{from}', '{to}'], [(string)$row['status'], (string)$targetStatus], t('production_entries.lifecycle_confirm'))) ?>')">
      <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
      <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
      <input type="hidden" name="expected_status" value="<?= e((string)$row['status']) ?>">
      <input type="hidden" name="target_status" value="<?= e((string)$targetStatus) ?>">
      <button class="btn ok" type="submit"><?= e(t($lifecycleActionLabelKey)) ?></button>
    </form>
  <?php endforeach; ?>
  </div>
  <div class="muted"><?= e(t('production_entries.lifecycle_separation_note')) ?></div>
</div>
<?php endif; ?>
<?php if (empty($can_edit_entry)): ?>
<div class="card"><div class="notice-err"><?= e(t('production_entries.lifecycle_locked_notice')) ?></div></div>
<?php else: ?>
<div class="card"><form method="post" action="/apps/manufacturing/production-entries/edit" class="row"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
<div class="u-style-eb62184e30"><label class="muted u-style-98847c28df">Production Date *</label><input class="input" type="date" name="production_date" required value="<?= e((string)$row['production_date']) ?>"></div>
<div class="u-style-aae0403196"><label class="muted u-style-98847c28df">Shift</label><input class="input" name="shift" value="<?= e((string)$row['shift']) ?>"></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('machine')) ?> *</label><select class="u-style-81a7ab4e7d" name="machine_id" required><?php foreach ($machines as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ((int)$row['machine_id'] === (int)$m['id']) ? 'selected' : '' ?>><?= e((string)$m['machine_no']) ?> - <?= e((string)$m['machine_name']) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('part')) ?> *</label><select class="u-style-81a7ab4e7d" name="product_id" required><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= ((int)$row['product_id'] === (int)$p['id']) ? 'selected' : '' ?>><?= e((string)$p['parts_name']) ?> (<?= e((string)$p['parts_number']) ?>)</option><?php endforeach; ?></select></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.produced_qty_label')) ?></label><input class="input" type="number" step="0.01" name="produced_qty" required value="<?= e((string)$row['produced_qty']) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.rejected_qty_label')) ?></label><input class="input" type="number" step="0.01" name="rejected_qty" required value="<?= e((string)$row['rejected_qty']) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.start_at_label')) ?></label><input class="input" type="datetime-local" name="start_at" value="<?= e((string)($row['start_at'] ?? '')) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.finish_at_label')) ?></label><input class="input" type="datetime-local" name="finish_at" value="<?= e((string)($row['finish_at'] ?? '')) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.duration_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="duration_minutes" value="<?= e((string)($row['duration_minutes'] ?? '')) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.setup_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="setup_minutes" value="<?= e((string)($row['setup_minutes'] ?? '')) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.changeover_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="changeover_minutes" value="<?= e((string)($row['changeover_minutes'] ?? '')) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.downtime_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="downtime_minutes" value="<?= e((string)($row['downtime_minutes'] ?? '')) ?>"></div>
 <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.recorded_cycles_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="recorded_cycles" value="<?= e((string)($row['recorded_cycles'] ?? '')) ?>"></div>
 <div class="u-style-4ca11fcb42"><label class="muted u-style-98847c28df"><?= e(t('production_entries.rejection_reason_label')) ?></label><input class="input" name="rejection_reason" value="<?= e((string)($row['rejection_reason'] ?? '')) ?>"></div>
 <div class="u-style-4ca11fcb42"><label class="muted u-style-98847c28df"><?= e(t('production_entries.exception_notes_label')) ?></label><input class="input" name="exception_notes" value="<?= e((string)($row['exception_notes'] ?? '')) ?>"></div>
<div class="u-style-2f7ab6d1f3"><label class="muted u-style-98847c28df"><?= e(t('production_entries.lifecycle_status_label')) ?></label><select class="input" name="status"><?php $statusLabelFor = static function (string $code) use ($tt): string { $k = 'production_entries.status.' . strtolower(trim($code)); $v = $tt($k); return $v === $k ? $code : $v; }; ?><option value="<?= e((string)$row['status']) ?>" selected><?= e($statusLabelFor((string)$row['status'])) ?></option><?php foreach ((array)($status_options ?? []) as $statusOption): ?><?php if ((string)$statusOption !== (string)$row['status']): ?><option value="<?= e((string)$statusOption) ?>"><?= e($statusLabelFor((string)$statusOption)) ?></option><?php endif; ?><?php endforeach; ?></select></div>
<div class="u-style-4ca11fcb42"><label class="muted u-style-98847c28df"><?= e(t('notes')) ?></label><textarea name="notes"><?= e((string)($row['notes'] ?? '')) ?></textarea></div>
<div class="row u-style-0466783d98"><button class="btn ok" type="submit"><?= e(t('update_production_entry')) ?></button><a class="btn" href="/apps/manufacturing/production-entries"><?= e(t('cancel')) ?></a></div>
</form></div>
<?php endif; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
