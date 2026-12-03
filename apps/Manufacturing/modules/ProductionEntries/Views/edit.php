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
<div class="card"><div class="row u-style-2d7d2729a4"><h2 class="u-style-1169661891"><?= e(t('edit')) ?> Production Entry #<?= (int)$row['id'] ?></h2><a class="btn" href="/production-entries"><?= e(t('back_to_list')) ?></a></div></div>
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
</div>
<?php endif; ?>
<div class="card pe-quality-evidence">
  <h3><?= e(t('production_entries.quality_evidence_title')) ?></h3>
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
<div class="card"><form method="post" action="/production-entries/edit" class="row"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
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
<div class="u-style-2f7ab6d1f3"><label class="muted u-style-98847c28df">Status</label><input class="input" name="status" value="<?= e((string)$row['status']) ?>"></div>
<div class="u-style-4ca11fcb42"><label class="muted u-style-98847c28df"><?= e(t('notes')) ?></label><textarea name="notes"><?= e((string)($row['notes'] ?? '')) ?></textarea></div>
<div class="row u-style-0466783d98"><button class="btn ok" type="submit"><?= e(t('update_production_entry')) ?></button><a class="btn" href="/production-entries"><?= e(t('cancel')) ?></a></div>
</form></div>
<?php if (!empty($activityTimeline)): ?><div class="card"><h3 class="u-style-d462248a40">Activity Timeline</h3><div class="table-wrap"><table><thead><tr><th>When</th><th>Action</th><th>Type</th><th> <?= e($tt('production_entries.state_column')) ?> </th><th>Reason / Note</th><th>Changes</th><th>Actor</th></tr></thead><tbody><?php foreach ($activityTimeline as $event): ?><tr><td><?= e((string)($event['created_at'] ?? '')) ?></td><td><?= e((string)($event['action_name'] ?? '')) ?></td><td><?= e((string)($event['event_type'] ?? '')) ?></td><td><?= e((string)($event['old_state'] ?? '-')) ?> -> <?= e((string)($event['new_state'] ?? '-')) ?></td><td><?= e(trim((string)($event['reason_text'] ?? '')) !== '' ? (string)$event['reason_text'] : (string)($event['note_text'] ?? '')) ?></td><td><?php $diff = is_array($event['diff'] ?? null) ? $event['diff'] : []; ?><?php if (!empty($diff)): ?><?php $items = []; foreach ($diff as $d) { $items[] = (string)($d['field'] ?? '') . ': ' . (string)($d['old'] ?? '-') . ' -> ' . (string)($d['new'] ?? '-'); } ?><?= e(implode(' | ', $items)) ?><?php else: ?>-<?php endif; ?></td><td><?= e((string)($event['actor_label'] ?? 'System')) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
