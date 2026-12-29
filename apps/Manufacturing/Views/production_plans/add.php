<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php $canEditAddedBy = !empty($can_edit_added_by); ?>
<div class="card"><div class="row u-style-2d7d2729a4"><h2 class="u-style-1169661891"><?= e(t('module.production_plans.add')) ?></h2><a class="btn" href="/apps/manufacturing/production-plans"><?= e(t('common.back_to_list')) ?></a></div></div>
<?php $error = isset($error) ? (string)$error : ''; ?>
<?php if ($error !== ''): ?><div class="card dsp-flash-err"><?= e($error) ?></div><?php endif; ?>
<div class="card"><form method="post" action="/apps/manufacturing/production-plans/add" class="row"><input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
<div class="u-style-a17b2f9a1e"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.plan_date_required')) ?></label><input class="input" type="date" name="plan_date" required value="<?= e((string)($old['plan_date'] ?? '')) ?>"></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('common.machine')) ?><span class="machine-required-marker" data-machine-required<?=(($old['production_by'] ?? '') === 'third_party') ? ' style="display:none"' : '' ?>> *</span></label><select class="u-style-81a7ab4e7d" name="machine_id"><option value=""><?= e(t('select_machine')) ?></option><?php foreach ($machines as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ((int)($old['machine_id'] ?? 0) === (int)$m['id']) ? 'selected' : '' ?>><?= e((string)$m['machine_no']) ?> - <?= e((string)$m['machine_name']) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('plans.stage_production')) ?></label><select class="u-style-81a7ab4e7d" name="production_by"><?php foreach (['' => 'plans.stage_inherit', 'in_house' => 'plans.stage_in_house', 'third_party' => 'plans.stage_third_party'] as $stageValue => $stageKey): ?><option value="<?= e($stageValue) ?>" <?= (($old['production_by'] ?? '') === $stageValue) ? 'selected' : '' ?>><?= e(t($stageKey)) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('plans.stage_processing')) ?></label><select class="u-style-81a7ab4e7d" name="processing_by"><?php foreach (['' => 'plans.stage_inherit', 'in_house' => 'plans.stage_in_house', 'third_party' => 'plans.stage_third_party'] as $stageValue => $stageKey): ?><option value="<?= e($stageValue) ?>" <?= (($old['processing_by'] ?? '') === $stageValue) ? 'selected' : '' ?>><?= e(t($stageKey)) ?></option><?php endforeach; ?></select></div>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('plans.stage_dispatch')) ?></label><select class="u-style-81a7ab4e7d" name="dispatch_by"><?php foreach (['' => 'plans.stage_inherit', 'in_house' => 'plans.stage_in_house', 'third_party' => 'plans.stage_third_party'] as $stageValue => $stageKey): ?><option value="<?= e($stageValue) ?>" <?= (($old['dispatch_by'] ?? '') === $stageValue) ? 'selected' : '' ?>><?= e(t($stageKey)) ?></option><?php endforeach; ?></select></div>
<?php require __DIR__ . '/_plan_identity.php'; ?>
<div class="u-style-aae0403196"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.planned_qty_required')) ?></label><input class="input" type="number" step="0.01" name="planned_qty" required value="<?= e((string)($old['planned_qty'] ?? '')) ?>"></div>
<div class="u-style-f09611ef0f"><label class="muted u-style-98847c28df"><?= e(t('common.sequence')) ?></label><input class="input" type="number" name="sequence_no" value="<?= e((string)($old['sequence_no'] ?? '1')) ?>"></div>
<div class="u-style-ead6a4fcdb"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.runtime')) ?></label><input class="input" type="number" step="0.01" name="runtime" value="<?= e((string)($old['runtime'] ?? '')) ?>"></div>
<div class="muted"><?= e(t('module.production_plans.starts_as_draft')) ?></div>
<div class="u-style-4ad81db508"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.plan_type')) ?></label><select class="u-style-81a7ab4e7d" name="plan_type"><option value="Manual" <?= ((string)($old['plan_type'] ?? 'Manual') === 'Manual') ? 'selected' : '' ?>>Manual</option><option value="Recovery" <?= ((string)($old['plan_type'] ?? '') === 'Recovery') ? 'selected' : '' ?>>Recovery</option></select></div>
<div class="u-style-a17b2f9a1e"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.reference_doctype')) ?></label><select class="u-style-81a7ab4e7d" name="reference_doctype"><option value="" <?= ((string)($old['reference_doctype'] ?? '') === '') ? 'selected' : '' ?>><?= e(t('common.none')) ?></option><option value="DailyOrder" <?= ((string)($old['reference_doctype'] ?? '') === 'DailyOrder') ? 'selected' : '' ?>>DailyOrder</option></select></div>
<div class="u-style-a17b2f9a1e"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.reference_name')) ?></label><input class="input" name="reference_name" value="<?= e((string)($old['reference_name'] ?? '')) ?>"></div>
<?php if ($canEditAddedBy): ?><div class="u-style-9405df25bc"><label class="muted u-style-98847c28df"><?= e(t('module.production_plans.added_by')) ?></label><input class="input" name="added_by" value="<?= e((string)($old['added_by'] ?? '')) ?>"></div><?php endif; ?>
<div class="u-style-4ca11fcb42"><label class="muted u-style-98847c28df"><?= e(t('notes')) ?></label><textarea name="notes"><?= e((string)($old['notes'] ?? '')) ?></textarea></div>
<div class="row u-style-0466783d98"><button class="btn ok" type="submit" <?= !empty($source_revision_mismatch) ? 'disabled' : '' ?>><?= e(t('save_production_plan')) ?></button><a class="btn" href="/apps/manufacturing/production-plans"><?= e(t('common.cancel')) ?></a></div>
</form></div>
<script>
(function () {
  var sel = document.querySelector('select[name="production_by"]');
  if (!sel) { return; }
  var marker = sel.form ? sel.form.querySelector('[data-machine-required]') : document.querySelector('[data-machine-required]');
  if (!marker) { return; }
  var sync = function () { marker.style.display = sel.value === 'third_party' ? 'none' : ''; };
  sel.addEventListener('change', sync);
  sync();
}());
</script>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
