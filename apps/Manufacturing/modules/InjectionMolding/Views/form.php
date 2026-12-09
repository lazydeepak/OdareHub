<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$edit = !empty($edit);
$row = is_array($row ?? null) ? $row : [];
$context = $context ?? null;
$orgId = $context ? (int)$context->organizationId() : (int)($row['organization_id'] ?? 0);
$molds = is_array($molds ?? null) ? $molds : [];
$materialOptions = is_array($material_options ?? null) ? $material_options : [];
$moldId = (int)($row['mold_id'] ?? ($_GET['mold_id'] ?? 0));
$value = static function (string $key, mixed $default = '') use ($row): mixed {
    return array_key_exists($key, $row) ? $row[$key] : $default;
};
?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2><?= e((string)$pageTitle) ?></h2>
      <div class="muted"><?= e(t('module.injection_molding.form_subtitle')) ?></div>
    </div>
    <a class="btn" href="/apps/manufacturing/injection-molding/revisions?organization_id=<?= $orgId ?>&mold_id=<?= $moldId ?>"><?= e(t('common.cancel_action')) ?></a>
  </div>
</div>
<?php if (!empty($error ?? '')): ?><div class="card notice-err"><?= e(t((string)$error)) ?></div><?php endif; ?>

<?php if (!$context || empty($mutation_enabled)): ?>
  <div class="card notice-err">
    <?= e(t(!$context ? 'module.injection_molding.organization_required' : 'module.injection_molding.unavailable')) ?>
  </div>
<?php else: ?>
<div class="card">
  <form method="post" action="<?= $edit ? '/apps/manufacturing/injection-molding/revisions/edit' : '/apps/manufacturing/injection-molding/revisions/new' ?>">
    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
    <input type="hidden" name="organization_id" value="<?= $orgId ?>">
    <input type="hidden" name="mold_id" value="<?= $moldId ?>">
    <?php if ($edit): ?>
      <input type="hidden" name="revision_id" value="<?= (int)($row['revision_id'] ?? 0) ?>">
      <div class="row">
        <div><strong><?= e(t('module.injection_molding.revision_no')) ?>:</strong> <?= (int)($row['revision_no'] ?? 0) ?></div>
        <div><strong><?= e(t('common.status_label')) ?>:</strong> <?= e((string)($row['status'] ?? '')) ?></div>
        <div class="muted"><?= e(t('module.injection_molding.identity_locked')) ?></div>
      </div>
    <?php else: ?>
      <label><?= e(t('module.injection_molding.mold')) ?>
        <select name="mold_id" required>
          <option value="0"><?= e(t('module.injection_molding.select_mold')) ?></option>
          <?php foreach ($molds as $mold): ?>
            <option value="<?= (int)$mold['id'] ?>"<?= (int)$mold['id'] === $moldId ? ' selected' : '' ?>>
              <?= e((string)$mold['mold_code']) ?> — <?= e((string)$mold['mold_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>
    <div class="row">
      <label><?= e(t('module.injection_molding.cavity_count')) ?><input name="cavity_count" type="number" min="1" max="100000" value="<?= e((string)$value('cavity_count', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.effective_cavity_count')) ?><input name="effective_cavity_count" type="number" min="1" max="100000" value="<?= e((string)$value('effective_cavity_count', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.family_mold')) ?>
        <select name="is_family_mold">
          <option value=""><?= e(t('module.injection_molding.none_value')) ?></option>
          <option value="0"<?= (string)$value('is_family_mold', '') === '0' ? ' selected' : '' ?>>0</option>
          <option value="1"<?= (string)$value('is_family_mold', '') === '1' ? ' selected' : '' ?>>1</option>
        </select>
      </label>
      <label><?= e(t('module.injection_molding.tool_weight')) ?><input name="tool_weight_kg" inputmode="decimal" value="<?= e((string)$value('tool_weight_kg', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.cycle_time')) ?><input name="cycle_time_sec" inputmode="decimal" value="<?= e((string)$value('cycle_time_sec', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.setup_duration')) ?><input name="setup_duration_sec" inputmode="decimal" value="<?= e((string)$value('setup_duration_sec', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.changeover_duration')) ?><input name="mold_changeover_duration_sec" inputmode="decimal" value="<?= e((string)$value('mold_changeover_duration_sec', '')) ?>"></label>
    </div>
    <div class="row">
      <label><?= e(t('module.injection_molding.process_loss')) ?><input name="expected_process_loss_pct" inputmode="decimal" value="<?= e((string)$value('expected_process_loss_pct', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.part_weight')) ?><input name="part_weight_g" inputmode="decimal" value="<?= e((string)$value('part_weight_g', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.runner_sprue_weight')) ?><input name="runner_sprue_weight_g" inputmode="decimal" value="<?= e((string)$value('runner_sprue_weight_g', '')) ?>"></label>
    </div>
    <div class="card">
      <h3><?= e(t('module.injection_molding.material_configuration_title')) ?></h3>
      <p class="muted"><?= e(t('module.injection_molding.material_configuration_subtitle')) ?></p>
      <?php if ($materialOptions === []): ?>
        <p class="notice-warn"><?= e(t('module.injection_molding.material_mapping_unavailable')) ?></p>
      <?php endif; ?>
      <div class="row">
        <label><?= e(t('module.injection_molding.material_mapping')) ?>
          <select name="material_mapping_id">
            <option value=""><?= e(t('module.injection_molding.material_not_linked')) ?></option>
            <?php foreach ($materialOptions as $option): ?>
              <option value="<?= (int)$option['id'] ?>"<?= (string)$value('material_mapping_id', '') === (string)$option['id'] ? ' selected' : '' ?>>
                <?= e((string)($option['material_number'] ?? '')) ?> — <?= e((string)($option['material_name'] ?? '')) ?>
                (<?= e((string)($option['qty_per_part'] ?? '')) ?> <?= e((string)($option['uom'] ?? '')) ?> <?= e(t('module.injection_molding.material_per_part')) ?>)
                <?php if (($option['eligible'] ?? true) !== true): ?>— <?= e(t('module.injection_molding.material_mapping_ineffective_option')) ?><?php endif; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label><?= e(t('module.injection_molding.material_loss_mode')) ?>
          <select name="material_loss_mode">
            <option value=""><?= e(t('module.injection_molding.none_value')) ?></option>
            <option value="combined"<?= (string)$value('material_loss_mode', '') === 'combined' ? ' selected' : '' ?>><?= e(t('module.injection_molding.material_loss_mode_combined')) ?></option>
            <option value="decomposed"<?= (string)$value('material_loss_mode', '') === 'decomposed' ? ' selected' : '' ?>><?= e(t('module.injection_molding.material_loss_mode_decomposed')) ?></option>
          </select>
        </label>
        <label><?= e(t('module.injection_molding.material_rejection')) ?><input name="material_rejection_pct" inputmode="decimal" value="<?= e((string)$value('material_rejection_pct', '')) ?>"></label>
        <label><?= e(t('module.injection_molding.material_regrind_ratio')) ?><input name="material_regrind_ratio_pct" inputmode="decimal" value="<?= e((string)$value('material_regrind_ratio_pct', '')) ?>"></label>
      </div>
      <p class="muted"><?= e(t('module.injection_molding.material_combined_help')) ?></p>
      <p class="muted"><?= e(t('module.injection_molding.material_decomposed_help')) ?></p>
      <p class="muted"><?= e(t('module.injection_molding.material_regrind_help')) ?></p>
    </div>
    <div class="row">
      <label><?= e(t('module.injection_molding.width')) ?><input name="mold_width_mm" inputmode="decimal" value="<?= e((string)$value('mold_width_mm', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.height')) ?><input name="mold_height_mm" inputmode="decimal" value="<?= e((string)$value('mold_height_mm', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.thickness')) ?><input name="mold_thickness_mm" inputmode="decimal" value="<?= e((string)$value('mold_thickness_mm', '')) ?>"></label>
    </div>
    <div class="row">
      <label><?= e(t('module.injection_molding.min_clamp')) ?><input name="min_clamp_ton_required" inputmode="decimal" value="<?= e((string)$value('min_clamp_ton_required', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.min_shot')) ?><input name="min_shot_g_required" inputmode="decimal" value="<?= e((string)$value('min_shot_g_required', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.runner')) ?><input name="runner_type" maxlength="80" value="<?= e((string)$value('runner_type', '')) ?>"></label>
    </div>
    <div class="row">
      <label><?= e(t('module.injection_molding.machine_group')) ?><input name="preferred_machine_group" maxlength="50" value="<?= e((string)$value('preferred_machine_group', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.machine_type')) ?><input name="preferred_machine_type" maxlength="80" value="<?= e((string)$value('preferred_machine_type', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.effective_from')) ?><input name="effective_from" type="date" value="<?= e((string)$value('effective_from', '')) ?>"></label>
      <label><?= e(t('module.injection_molding.effective_to')) ?><input name="effective_to" type="date" value="<?= e((string)$value('effective_to', '')) ?>"></label>
    </div>
    <label><?= e(t('module.injection_molding.spec_notes')) ?><textarea name="spec_notes" maxlength="65535" rows="5"><?= e((string)$value('spec_notes', '')) ?></textarea></label>
    <p class="muted"><?= e(t('module.injection_molding.draft_only_notice')) ?></p>
    <button class="btn ok" type="submit"><?= e($edit ? t('module.injection_molding.save') : t('module.injection_molding.create_draft')) ?></button>
  </form>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
