<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$tt = static function (string $key): string {
  return t($key);
};
?>
<?php
$quickUpdate = !empty($quick_update);
$redirect = (string)($redirect ?? '');
$old = is_array($old ?? null) ? $old : [];
$machines = is_array($machines ?? null) ? $machines : [];
$products = is_array($products ?? null) ? $products : [];
$productionPlan = is_array($production_plan ?? null) ? $production_plan : null;
$planReference = is_array($plan_reference ?? null) ? $plan_reference : [];
$planReferenceError = (string)($plan_reference_error ?? '');
$selectedMachineId = (int)($old['machine_id'] ?? 0);
$linkedContextFailed = !empty($linked_context_failed);
$rawPlanId = (string)($old['production_plan_id'] ?? '');
$planLinked = $rawPlanId !== '';
$organizationEligibleIds = array_map('intval', (array)($organization_eligible_ids ?? []));
$organizationRequestedId = (int)($organization_requested_id ?? 0);
$timingOpen = $planReferenceError !== ''
  || (string)($error ?? '') !== ''
  || (string)($old['start_at'] ?? '') !== ''
  || (string)($old['finish_at'] ?? '') !== ''
  || (string)($old['duration_minutes'] ?? '') !== ''
  || (string)($old['setup_minutes'] ?? '') !== ''
  || (string)($old['changeover_minutes'] ?? '') !== ''
  || (string)($old['downtime_minutes'] ?? '') !== ''
  || (string)($old['recorded_cycles'] ?? '') !== ''
  || (string)($old['rejection_reason'] ?? '') !== ''
  || (string)($old['exception_notes'] ?? '') !== '';
?>

<?php if (!$planLinked && !$linkedContextFailed): ?>
<?php require __DIR__ . '/_organization_filter.php'; ?>
<?php endif; ?>

<?php if ($linkedContextFailed): ?>
<div class="card">
  <div class="control-actions">
    <?php if ($redirect !== ''): ?>
      <a class="btn" href="<?= e($redirect) ?>"><?= e($tt('common.cancel_action')) ?></a>
    <?php else: ?>
      <a class="btn" href="/apps/manufacturing/production-entries"><?= e($tt('common.cancel_action')) ?></a>
    <?php endif; ?>
  </div>
</div>
<?php elseif ($quickUpdate): ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891">Update Production Output</h2>
      <div class="muted">Fast production update for assigned parts and machines only.</div>
    </div>
    <div class="module-header-actions">
      <?php if ($redirect !== ''): ?>
        <a class="btn" href="<?= e($redirect) ?>">Back</a>
      <?php else: ?>
        <a class="btn" href="/apps/manufacturing/production-entries">Back to Entries</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e(t('add_production_entry')) ?></h2>
      <div class="muted">Record actual production output and keep ledger-backed stock in sync.</div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/production-entries"><?= e(t('back_to_list')) ?></a>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (!empty($error ?? '')): ?>
  <div class="card notice-err"><?= e((string)$error) ?></div>
<?php endif; ?>
<?php if ($planReferenceError !== ''): ?>
  <div class="card notice-err"><?= e($planReferenceError) ?></div>
<?php elseif ($productionPlan !== null): ?>
  <div class="card">
    <h3><?= e(t('production_entries.ipm_reference_title')) ?></h3>
    <div class="muted"><?= e(t('production_entries.ipm_reference_planning_only')) ?></div>
    <div class="control-row">
      <div class="ui-block"><strong><?= e(t('production_entries.plan_id_label')) ?></strong> #<?= (int)($productionPlan['id'] ?? 0) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.plan_status_label')) ?></strong> <?= e((string)($productionPlan['status'] ?? '')) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.planned_qty_label')) ?></strong> <?= e((string)($productionPlan['planned_qty'] ?? '')) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.revision_label')) ?></strong> #<?= (int)($productionPlan['mold_revision_id'] ?? 0) ?></div>
    </div>
    <?php
    require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntrySetupEvidenceProjection.php';
    $addEvidence = \Plugins\ProductionEntries\Services\ProductionEntrySetupEvidenceProjection::fromPlan($productionPlan);
    ?>
    <?php if ($addEvidence['available']): ?>
    <?php $aeFields = $addEvidence['fields']; ?>
    <div style="width:100%;margin-top:0.5rem;">
      <strong><?= e(t('production_entries.setup_evidence_title')) ?></strong>
      <div class="muted"><?= e(t('production_entries.setup_evidence_note')) ?></div>
    </div>
    <div class="control-row">
      <div class="ui-block"><strong><?= e(t('production_entries.revision_label')) ?></strong> #<?= (int)$addEvidence['revision_id'] ?><?php if ($addEvidence['mold_id']): ?> (mold #<?= (int)$addEvidence['mold_id'] ?>)<?php endif; ?></div>
      <?php
      $afmt = static function (mixed $v): string {
          if ($v === null || $v === '') return t('production_entries.setup_evidence_missing');
          return (string)$v;
      };
      ?>
      <div class="ui-block"><strong><?= e(t('production_entries.cavity_count_label')) ?></strong> <?= e($afmt($aeFields['cavity_count'] ?? null)) ?><?php if (isset($aeFields['effective_cavity_count']) && $aeFields['effective_cavity_count'] !== null): ?> (<?= e(t('production_entries.effective_cavity_label')) ?>: <?= e($afmt($aeFields['effective_cavity_count'])) ?>)<?php endif; ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.cycle_time_label')) ?></strong> <?= e($afmt($aeFields['cycle_time_sec'] ?? null)) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.shot_weight_label')) ?></strong> <?= e($afmt($aeFields['min_shot_g_required'] ?? null)) ?><?php if (isset($aeFields['part_weight_g']) && $aeFields['part_weight_g'] !== null): ?> (part: <?= e($afmt($aeFields['part_weight_g'])) ?>g, runner: <?= e($afmt($aeFields['runner_sprue_weight_g'] ?? null)) ?>g)<?php endif; ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.clamp_force_label')) ?></strong> <?= e($afmt($aeFields['min_clamp_ton_required'] ?? null)) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.runner_type_label')) ?></strong> <?= e(isset($aeFields['runner_type']) && $aeFields['runner_type'] !== null ? $aeFields['runner_type'] : t('production_entries.setup_evidence_missing')) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.mold_dimensions_label')) ?></strong> <?= e($afmt($aeFields['mold_width_mm'] ?? null)) ?> × <?= e($afmt($aeFields['mold_height_mm'] ?? null)) ?> × <?= e($afmt($aeFields['mold_thickness_mm'] ?? null)) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.changeover_estimate_label')) ?></strong> <?= e($afmt($aeFields['mold_changeover_duration_sec'] ?? null)) ?></div>
      <div class="ui-block"><strong><?= e(t('production_entries.setup_duration_label')) ?></strong> <?= e($afmt($aeFields['setup_duration_sec'] ?? null)) ?></div>
    </div>
    <?php elseif ($addEvidence['reason'] === 'unlinked'): ?>
    <div class="muted"><?= e(t('production_entries.setup_evidence_unlinked')) ?></div>
    <?php elseif (in_array($addEvidence['reason'], ['identity_mismatch', 'unsupported_contract', 'incomplete_snapshot', 'malformed_snapshot'], true)): ?>
    <div class="muted"><?= e(t('production_entries.setup_evidence_inconsistent')) ?></div>
    <?php else: ?>
    <div class="muted"><?= e(t('production_entries.setup_evidence_unavailable')) ?></div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($quickUpdate): ?>
<div class="card">
  <form method="post" action="/apps/manufacturing/production-entries/add" class="control-row">
     <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
     <?php if ($planLinked): ?>
       <input type="hidden" name="production_plan_id" value="<?= e($rawPlanId) ?>">
        <input type="hidden" name="organization_id" value="<?= e((string)($old['organization_id'] ?? '')) ?>">
        <input type="hidden" name="submission_identity" value="<?= e((string)($old['submission_identity'] ?? '')) ?>">
     <?php else: ?>
        <input type="hidden" name="organization_id" value="<?= e((string)$organizationRequestedId) ?>">
     <?php endif; ?>
    <?php if ($redirect !== ''): ?>
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
    <?php endif; ?>
    <input type="hidden" name="production_date" value="<?= e((string)($old['production_date'] ?? date('Y-m-d'))) ?>">
    <input type="hidden" name="shift" value="<?= e((string)($old['shift'] ?? 'Day')) ?>">
    <input type="hidden" name="rejected_qty" value="<?= e((string)($old['rejected_qty'] ?? '0')) ?>">
    <input type="hidden" name="status" value="Draft">
    <input type="hidden" name="notes" value="<?= e((string)($old['notes'] ?? '')) ?>">

    <?php if (count($machines) === 1): ?>
      <input type="hidden" name="machine_id" value="<?= (int)($machines[0]['id'] ?? 0) ?>">
      <div class="control-field">
        <span class="control-label">Machine</span>
        <div class="ui-block"><?= e((string)($machines[0]['machine_no'] ?? '')) ?> - <?= e((string)($machines[0]['machine_name'] ?? '')) ?></div>
      </div>
    <?php else: ?>
      <label class="control-field">
        <span class="control-label"><?= e(t('machine')) ?></span>
        <select name="machine_id" required>
          <option value=""><?= e(t('select_machine')) ?></option>
          <?php foreach ($machines as $m): ?>
            <option value="<?= (int)$m['id'] ?>" <?= $selectedMachineId === (int)$m['id'] ? 'selected' : '' ?>>
              <?= e((string)$m['machine_no']) ?> - <?= e((string)$m['machine_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>

    <label class="control-field">
      <span class="control-label"><?= e(t('part')) ?></span>
      <select name="product_id" required>
        <option value=""><?= e(t('select_part')) ?></option>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= ((int)($old['product_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?>>
            <?= e((string)$p['parts_name']) ?> (<?= e((string)$p['parts_number']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="control-field-compact">
      <span class="control-label">Good Output</span>
      <input class="input" type="number" step="0.01" min="0" name="produced_qty" required value="<?= e((string)($old['produced_qty'] ?? '')) ?>" placeholder="0">
    </label>

    <div class="control-actions">
      <button class="btn ok" type="submit"> <?= e($tt('production_entries.save_action')) ?> </button>
      <?php if ($redirect !== ''): ?>
        <a class="btn" href="<?= e($redirect) ?>"> <?= e($tt('common.cancel_action')) ?> </a>
      <?php else: ?>
        <a class="btn" href="/apps/manufacturing/production-entries"> <?= e($tt('common.cancel_action')) ?> </a>
      <?php endif; ?>
    </div>
  </form>
</div>
<?php else: ?>
<div class="card">
  <form method="post" action="/apps/manufacturing/production-entries/add" class="row">
     <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
     <?php if ($planLinked): ?>
       <input type="hidden" name="production_plan_id" value="<?= e($rawPlanId) ?>">
        <input type="hidden" name="organization_id" value="<?= e((string)($old['organization_id'] ?? '')) ?>">
        <input type="hidden" name="submission_identity" value="<?= e((string)($old['submission_identity'] ?? '')) ?>">
     <?php else: ?>
        <input type="hidden" name="organization_id" value="<?= e((string)$organizationRequestedId) ?>">
     <?php endif; ?>
    <?php if ($redirect !== ''): ?>
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
    <?php endif; ?>
    <div class="u-style-eb62184e30"><label class="muted u-style-98847c28df">Production Date *</label><input class="input" type="date" name="production_date" required value="<?= e((string)($old['production_date'] ?? '')) ?>"></div>
    <div class="u-style-aae0403196"><label class="muted u-style-98847c28df">Shift</label><input class="input" name="shift" value="<?= e((string)($old['shift'] ?? 'Day')) ?>"></div>
    <div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('machine')) ?> *</label><select class="u-style-81a7ab4e7d" name="machine_id" required><option value=""><?= e(t('select_machine')) ?></option><?php foreach ($machines as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ((int)($old['machine_id'] ?? 0) === (int)$m['id']) ? 'selected' : '' ?>><?= e((string)$m['machine_no']) ?> - <?= e((string)$m['machine_name']) ?></option><?php endforeach; ?></select></div>
    <div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('part')) ?> *</label><select class="u-style-81a7ab4e7d" name="product_id" required><option value=""><?= e(t('select_part')) ?></option><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>" <?= ((int)($old['product_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?>><?= e((string)$p['parts_name']) ?> (<?= e((string)$p['parts_number']) ?>)</option><?php endforeach; ?></select></div>
    <div class="u-style-aae0403196"><label class="muted u-style-98847c28df">Produced Qty *</label><input class="input" type="number" step="0.01" name="produced_qty" required value="<?= e((string)($old['produced_qty'] ?? '')) ?>"></div>
     <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"> <?= e($tt('production_entries.rejected_qty_label')) ?> </label><input class="input" type="number" step="0.01" name="rejected_qty" required value="<?= e((string)($old['rejected_qty'] ?? '')) ?>"></div>
     <details<?php if ($timingOpen): ?> open<?php endif; ?>>
     <summary><?= e(t('production_entries.timing_details_label')) ?></summary>
     <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.start_at_label')) ?></label><input class="input" type="datetime-local" name="start_at" value="<?= e((string)($old['start_at'] ?? '')) ?>"></div>
     <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.finish_at_label')) ?></label><input class="input" type="datetime-local" name="finish_at" value="<?= e((string)($old['finish_at'] ?? '')) ?>"></div>
     <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.duration_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="duration_minutes" value="<?= e((string)($old['duration_minutes'] ?? '')) ?>"></div>
     <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.setup_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="setup_minutes" value="<?= e((string)($old['setup_minutes'] ?? '')) ?>"></div>
     <div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('production_entries.changeover_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="changeover_minutes" value="<?= e((string)($old['changeover_minutes'] ?? '')) ?>"></div>
     <div class="u-style-aae0403196"><label class="muted u-style-98847ab7d5"><?= e(t('production_entries.downtime_minutes_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="downtime_minutes" value="<?= e((string)($old['downtime_minutes'] ?? '')) ?>"></div>
     <div class="u-style-aae0403196"><label class="muted u-style-98847ab7d5"><?= e(t('production_entries.recorded_cycles_label')) ?></label><input class="input" type="number" min="0" step="0.01" name="recorded_cycles" value="<?= e((string)($old['recorded_cycles'] ?? '')) ?>"></div>
     <div class="u-style-4ca11fcb42"><label class="muted u-style-98847ab7d5"><?= e(t('production_entries.rejection_reason_label')) ?></label><input class="input" name="rejection_reason" value="<?= e((string)($old['rejection_reason'] ?? '')) ?>"></div>
     <div class="u-style-4ca11fcb42"><label class="muted u-style-98847ab7d5"><?= e(t('production_entries.exception_notes_label')) ?></label><input class="input" name="exception_notes" value="<?= e((string)($old['exception_notes'] ?? '')) ?>"></div>
     </details>
    <div class="u-style-2f7ab6d1f3"><label class="muted u-style-98847c28df"> <?= e($tt('common.status_label')) ?> </label><input class="input" name="status" value="Draft" readonly></div>
    <div class="u-style-4ca11fcb42"><label class="muted u-style-98847c28df"><?= e(t('notes')) ?></label><textarea name="notes"><?= e((string)($old['notes'] ?? '')) ?></textarea></div>
    <div class="row u-style-0466783d98"><button class="btn ok" type="submit"><?= e(t('save_production_entry')) ?></button><?php if ($redirect !== ''): ?><a class="btn" href="<?= e($redirect) ?>"> <?= e($tt('common.cancel_action')) ?> </a><?php endif; ?></div>
  </form>
</div>
<?php endif; ?>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
