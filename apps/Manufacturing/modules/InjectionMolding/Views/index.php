<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$context = $context ?? null;
$molds = is_array($molds ?? null) ? $molds : [];
$moldPage = is_array($mold_page ?? null) ? $mold_page : [];
$page = is_array($page ?? null) ? $page : [];
$rows = is_array($page['rows'] ?? null) ? $page['rows'] : [];
$mold = is_array($mold ?? null) ? $mold : null;
$compatibility = is_array($compatibility ?? null) ? $compatibility : [];
$orgId = $context ? (int)$context->organizationId() : 0;
$moldId = (int)($mold_id ?? 0);
$query = (string)($query ?? '');
$statusFilter = (string)($status_filter ?? 'all');
$mutationEnabled = !empty($mutation_enabled);

$workspaceUrl = static function (array $extra = []) use ($orgId, $query, $statusFilter): string {
    return '/apps/manufacturing/injection-molding/revisions?' . http_build_query(array_merge([
        'organization_id' => $orgId,
        'q' => $query,
        'status' => $statusFilter,
    ], $extra));
};
$moldPageUrl = static function (int $offset) use ($workspaceUrl): string {
    return $workspaceUrl(['offset' => $offset]);
};
$revisionPageUrl = static function (int $offset) use ($workspaceUrl, $moldId): string {
    return $workspaceUrl(['mold_id' => $moldId, 'revision_offset' => $offset]);
};
$display = static function (mixed $value): string {
    $value = trim((string)($value ?? ''));
    return $value === '' ? t('module.injection_molding.not_available') : $value;
};
$statusLabel = static function (mixed $status): string {
    $key = 'module.injection_molding.status_' . strtolower(trim((string)$status));
    return t($key);
};
$compatibilityValue = static function (mixed $value): string {
    $value = trim((string)($value ?? ''));
    return $value === '' ? t('module.injection_molding.not_available') : $value;
};
$compatibilityParameterLabel = static function (string $key): string {
    return t('module.injection_molding.compatibility_parameter_' . $key);
};
$processSummary = is_array($process_summary ?? null) ? $process_summary : [];
$calculation = is_array($calculation ?? null) ? $calculation : [];
$productionRequirement = is_array($production_requirement ?? null) ? $production_requirement : [];
$productionAssumptions = is_array($production_assumptions ?? null) ? $production_assumptions : [];
$reqQuantity = is_array($productionRequirement['quantity'] ?? null) ? $productionRequirement['quantity'] : [];
$reqTime = is_array($productionRequirement['time'] ?? null) ? $productionRequirement['time'] : [];
$reqCapacity = is_array($productionRequirement['capacity'] ?? null) ? $productionRequirement['capacity'] : [];
$reqMachine = is_array($productionRequirement['machine'] ?? null) ? $productionRequirement['machine'] : [];
$reqLabor = is_array($productionRequirement['labor'] ?? null) ? $productionRequirement['labor'] : [];
$reqFeasibility = is_array($productionRequirement['feasibility'] ?? null) ? $productionRequirement['feasibility'] : [];
$requirementReasonLabel = static function (mixed $reason): string {
    return t('module.injection_molding.requirement_reason_' . strtolower(trim((string)$reason)));
};
$materialContext = is_array($material_context ?? null) ? $material_context : [];
$materialMapping = is_array($materialContext['mapping'] ?? null) ? $materialContext['mapping'] : [];
$materialCalculation = is_array($materialContext['calculation'] ?? null) ? $materialContext['calculation'] : [];
$bomContext = is_array($materialContext['bom_context'] ?? null) ? $materialContext['bom_context'] : [];
$referenceRevision = is_array($compatibility['reference_revision'] ?? null)
    ? $compatibility['reference_revision']
    : [];
$processValue = static function (mixed $value): string {
    return $value === null || $value === '' ? t('module.injection_molding.not_available') : (string)$value;
};
$processFieldLabel = static function (string $key): string {
    $labels = [
        'effective_cavity_count' => 'module.injection_molding.effective_cavity_count',
        'cycle_time_sec' => 'module.injection_molding.cycle_time',
    ];
    return t($labels[$key] ?? 'module.injection_molding.process_configuration_title');
};
$materialValue = static function (mixed $value): string {
    return $value === null || $value === '' ? t('module.injection_molding.not_available') : (string)$value;
};
$materialStatusLabel = static function (mixed $status): string {
    return t('module.injection_molding.material_status_' . strtolower(trim((string)$status)));
};
$materialReasonLabel = static function (mixed $reason): string {
    return t('module.injection_molding.material_reason_' . strtolower(trim((string)$reason)));
};
?>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2><?= e(t('module.injection_molding.title')) ?></h2>
      <div class="muted"><?= e(t('module.injection_molding.subtitle')) ?></div>
    </div>
    <div class="module-header-actions">
      <?php if ($context && $mutationEnabled): ?>
        <a class="btn ok" href="/apps/manufacturing/injection-molding/revisions/new?organization_id=<?= $orgId ?>"><?= e(t('module.injection_molding.create')) ?></a>
      <?php else: ?>
        <span class="muted"><?= e(t('module.injection_molding.read_only_workspace')) ?></span>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php if (!empty($flash ?? '')): ?><div class="card notice-ok"><?= e(t((string)$flash)) ?></div><?php endif; ?>
<?php if (!empty($error ?? '')): ?><div class="card notice-err"><?= e(t((string)$error)) ?></div><?php endif; ?>
<?php if (!empty($read_error ?? '')): ?><div class="card notice-err"><?= e(t((string)$read_error)) ?></div><?php endif; ?>

<?php if (!$context): ?>
  <div class="card notice-err"><?= e(t('module.injection_molding.organization_required')) ?></div>
<?php else: ?>
  <?php if (!$mutationEnabled): ?>
    <div class="card notice-warn">
      <strong><?= e(t('module.injection_molding.unavailable')) ?></strong>
      <p class="muted"><?= e(t('module.injection_molding.inactive_detail')) ?></p>
    </div>
  <?php endif; ?>

  <div class="card">
    <form method="get" action="/apps/manufacturing/injection-molding/revisions" class="row">
      <input type="hidden" name="organization_id" value="<?= $orgId ?>">
      <?php if ($moldId > 0): ?><input type="hidden" name="mold_id" value="<?= $moldId ?>"><?php endif; ?>
      <label for="ipm-mold-search"><?= e(t('common.search')) ?>
        <input id="ipm-mold-search" name="q" value="<?= e($query) ?>" maxlength="120" placeholder="<?= e(t('module.injection_molding.search_placeholder')) ?>">
      </label>
      <label for="ipm-status-filter"><?= e(t('common.status')) ?>
        <select id="ipm-status-filter" name="status">
          <option value="all"<?= $statusFilter === 'all' ? ' selected' : '' ?>><?= e(t('common.all')) ?></option>
          <?php foreach (['draft', 'released', 'superseded', 'archived'] as $status): ?>
            <option value="<?= e($status) ?>"<?= $statusFilter === $status ? ' selected' : '' ?>><?= e($statusLabel($status)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn" type="submit"><?= e(t('common.filter')) ?></button>
      <a class="btn" href="<?= e($workspaceUrl()) ?>"><?= e(t('common.reset')) ?></a>
    </form>
  </div>

  <div class="card">
    <h3><?= e(t('module.injection_molding.molds_title')) ?></h3>
    <?php if ($molds === []): ?>
      <p class="muted"><?= e(t('module.injection_molding.no_molds')) ?></p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr>
            <th><?= e(t('module.injection_molding.mold')) ?></th>
            <th><?= e(t('module.injection_molding.product')) ?></th>
            <th><?= e(t('module.injection_molding.cavity_count')) ?></th>
            <th><?= e(t('common.status_label')) ?></th>
            <th><?= e(t('common.open_action')) ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($molds as $option): ?>
            <?php $optionId = (int)($option['id'] ?? 0); ?>
            <tr<?= $optionId === $moldId ? ' aria-current="true"' : '' ?>>
              <td><strong><?= e((string)($option['mold_code'] ?? '')) ?></strong><br><span class="muted"><?= e((string)($option['mold_name'] ?? '')) ?></span></td>
              <td>
                <a href="/apps/manufacturing/products/360?id=<?= (int)($option['product_id'] ?? 0) ?>&organization_id=<?= $orgId ?>">
                  <?= e($display($option['product_parts_name'] ?? null)) ?>
                </a>
                <br><span class="muted"><?= e($display($option['product_parts_number'] ?? null)) ?></span>
              </td>
              <td><?= e($display($option['cavity_count'] ?? null)) ?></td>
              <td><?= e($statusLabel($option['status'] ?? null)) ?></td>
              <td><a class="btn" href="<?= e($workspaceUrl(['mold_id' => $optionId, 'revision_offset' => 0])) ?>"><?= e(t('common.open_action')) ?></a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="row">
        <span class="muted"><?= e(t('module.injection_molding.page_bounded')) ?></span>
        <?php if ((bool)($moldPage['has_more'] ?? false)): ?>
          <a class="btn" href="<?= e($moldPageUrl((int)$moldPage['next_offset'])) ?>"><?= e(t('common.next')) ?></a>
        <?php endif; ?>
        <?php if ((int)($moldPage['offset'] ?? 0) > 0): ?>
          <a class="btn" href="<?= e($moldPageUrl(max(0, (int)$moldPage['offset'] - (int)($moldPage['limit'] ?? 50)))) ?>"><?= e(t('common.previous')) ?></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($moldId > 0 && $mold !== null): ?>
    <div class="card">
      <div class="module-header">
        <div class="module-header-info">
          <h3><?= e((string)($mold['mold_code'] ?? '')) ?> — <?= e((string)($mold['mold_name'] ?? '')) ?></h3>
          <div class="muted"><?= e(t('module.injection_molding.mold_detail_subtitle')) ?></div>
        </div>
        <a class="btn" href="/apps/manufacturing/products/360?id=<?= (int)($mold['product_id'] ?? 0) ?>&organization_id=<?= $orgId ?>"><?= e(t('module.injection_molding.open_product')) ?></a>
      </div>
      <div class="row">
        <div><strong><?= e(t('module.injection_molding.product')) ?>:</strong> <?= e($display($mold['product_parts_name'] ?? null)) ?> (<?= e($display($mold['product_parts_number'] ?? null)) ?>)</div>
        <div><strong><?= e(t('module.injection_molding.cavity_count')) ?>:</strong> <?= e($display($mold['cavity_count'] ?? null)) ?></div>
        <div><strong><?= e(t('common.status_label')) ?>:</strong> <?= e($display($mold['status'] ?? null)) ?></div>
      </div>
    </div>

    <div class="card">
      <div class="module-header">
        <div class="module-header-info">
          <h3><?= e(t('module.injection_molding.compatibility_title')) ?></h3>
          <div class="muted"><?= e(t('module.injection_molding.compatibility_subtitle')) ?></div>
        </div>
        <span class="muted"><?= e(t('module.injection_molding.compatibility_status_unassessed')) ?></span>
      </div>
      <div class="notice-warn">
        <strong><?= e(t('module.injection_molding.compatibility_unresolved')) ?></strong>
        <p><?= e(t('module.injection_molding.compatibility_unresolved_detail')) ?></p>
        <p class="muted"><?= e(t('module.injection_molding.compatibility_not_safety_certification')) ?></p>
      </div>
      <?php if (is_array($compatibility['reference_revision'] ?? null)): ?>
        <p class="muted">
          <?= e(t('module.injection_molding.compatibility_reference_revision')) ?>:
          <?= e((string)($compatibility['reference_revision']['revision_no'] ?? '')) ?>
          (<?= e($statusLabel($compatibility['reference_revision']['status'] ?? null)) ?>)
        </p>
      <?php else: ?>
        <p class="muted"><?= e(t('module.injection_molding.compatibility_no_revision')) ?></p>
      <?php endif; ?>
      <div class="table-wrap">
        <table>
          <thead><tr>
            <th><?= e(t('module.injection_molding.compatibility_parameter')) ?></th>
            <th><?= e(t('module.injection_molding.compatibility_value')) ?></th>
            <th><?= e(t('module.injection_molding.compatibility_data_status')) ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ((array)($compatibility['requirements'] ?? []) as $requirement): ?>
            <?php $requirementKey = (string)($requirement['key'] ?? ''); ?>
            <tr>
              <td><?= e($compatibilityParameterLabel($requirementKey)) ?></td>
              <td><?= e($compatibilityValue($requirement['value'] ?? null)) ?></td>
              <td><?= e(t('module.injection_molding.compatibility_data_' . ((string)($requirement['status'] ?? 'missing')))) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="row">
        <a class="btn" href="/machines"><?= e(t('module.injection_molding.open_machines')) ?></a>
        <a class="btn" href="/part-machine-map"><?= e(t('module.injection_molding.open_product_machine_map')) ?></a>
      </div>
      <p class="muted"><?= e(t('module.injection_molding.compatibility_map_boundary')) ?></p>
    </div>

    <div class="card">
      <div class="module-header">
        <div class="module-header-info">
          <h3><?= e(t('module.injection_molding.process_configuration_title')) ?></h3>
          <div class="muted"><?= e(t('module.injection_molding.process_configuration_subtitle')) ?></div>
        </div>
        <span class="muted"><?= e(t('module.injection_molding.process_status_' . ((string)($processSummary['status'] ?? 'incomplete')))) ?></span>
      </div>
      <div class="row">
        <div><strong><?= e(t('module.injection_molding.effective_cavity_count')) ?>:</strong> <?= e($processValue($referenceRevision['effective_cavity_count'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.cycle_time')) ?>:</strong> <?= e($processValue($referenceRevision['cycle_time_sec'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.setup_duration')) ?>:</strong> <?= e($processValue($referenceRevision['setup_duration_sec'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.changeover_duration')) ?>:</strong> <?= e($processValue($referenceRevision['mold_changeover_duration_sec'] ?? null)) ?></div>
      </div>
      <div class="row">
        <div><strong><?= e(t('module.injection_molding.process_loss')) ?>:</strong> <?= e($processValue($referenceRevision['expected_process_loss_pct'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.part_weight')) ?>:</strong> <?= e($processValue($referenceRevision['part_weight_g'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.runner_sprue_weight')) ?>:</strong> <?= e($processValue($referenceRevision['runner_sprue_weight_g'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.theoretical_output_hour')) ?>:</strong> <?= e($processValue($processSummary['theoretical_output_per_hour'] ?? null)) ?></div>
      </div>
      <?php if (($processSummary['status'] ?? '') !== 'calculable'): ?>
        <div class="notice-warn">
          <?= e(t('module.injection_molding.process_missing_inputs')) ?>:
          <?= e(implode(', ', array_map(
              static fn (mixed $key): string => $processFieldLabel((string)$key),
              (array)($processSummary['missing'] ?? [])
          ))) ?>
        </div>
      <?php endif; ?>
      <form method="get" action="/apps/manufacturing/injection-molding/revisions" class="row">
        <input type="hidden" name="organization_id" value="<?= $orgId ?>">
        <input type="hidden" name="mold_id" value="<?= $moldId ?>">
        <label><?= e(t('module.injection_molding.target_good_parts')) ?><input name="target_good_parts" inputmode="decimal" value="<?= e((string)($target_good_parts ?? '')) ?>"></label>
        <label><?= e(t('module.injection_molding.duration_hours')) ?><input name="duration_hours" inputmode="decimal" value="<?= e((string)($duration_hours ?? '')) ?>"></label>
        <button class="btn" type="submit"><?= e(t('module.injection_molding.calculate')) ?></button>
      </form>
      <?php if (($calculation['theoretical_output'] ?? null) !== null || ($calculation['required_cycles'] ?? null) !== null): ?>
        <div class="row">
          <div><strong><?= e(t('module.injection_molding.theoretical_output')) ?>:</strong> <?= e($processValue($calculation['theoretical_output'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.required_cycles')) ?>:</strong> <?= e($processValue($calculation['required_cycles'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.gross_material')) ?>:</strong> <?= e($processValue($calculation['gross_material_kg'] ?? null)) ?></div>
        </div>
        <p class="muted"><?= e(t('module.injection_molding.process_gross_material_note')) ?></p>
      <?php endif; ?>
      <p class="muted"><?= e(t('module.injection_molding.calculation_assumptions')) ?></p>
      <p class="muted"><?= e(t('module.injection_molding.process_deferred_boundary')) ?></p>
    </div>

    <div class="card">
      <div class="module-header">
        <div class="module-header-info">
          <h3><?= e(t('module.injection_molding.production_requirement_title')) ?></h3>
          <div class="muted"><?= e(t('module.injection_molding.production_requirement_subtitle')) ?></div>
        </div>
        <span class="muted"><?= e(t('module.injection_molding.requirement_status_' . ((string)($productionRequirement['status'] ?? 'incomplete')))) ?></span>
      </div>

      <form method="get" action="/apps/manufacturing/injection-molding/revisions" class="row">
        <input type="hidden" name="organization_id" value="<?= $orgId ?>">
        <input type="hidden" name="mold_id" value="<?= $moldId ?>">
        <label><?= e(t('module.injection_molding.target_good_parts')) ?><input name="target_good_parts" inputmode="decimal" value="<?= e((string)($target_good_parts ?? '')) ?>"></label>
        <label><?= e(t('module.injection_molding.assumption_yield_pct')) ?><input name="yield_pct" inputmode="decimal" value="<?= e((string)($productionAssumptions['yield_pct'] ?? '')) ?>"></label>
        <label><?= e(t('module.injection_molding.assumption_utilization_pct')) ?><input name="utilization_pct" inputmode="decimal" value="<?= e((string)($productionAssumptions['utilization_pct'] ?? '')) ?>"></label>
        <label><?= e(t('module.injection_molding.assumption_shift_hours')) ?><input name="shift_duration_hours" inputmode="decimal" value="<?= e((string)($productionAssumptions['shift_duration_hours'] ?? '')) ?>"></label>
        <label><?= e(t('module.injection_molding.assumption_operators')) ?><input name="operators_per_machine" inputmode="numeric" value="<?= e((string)($productionAssumptions['operators_per_machine'] ?? '')) ?>"></label>
        <label><?= e(t('module.injection_molding.assumption_available_machine_hours')) ?><input name="available_machine_hours" inputmode="decimal" value="<?= e((string)($productionAssumptions['available_machine_hours'] ?? '')) ?>"></label>
        <button class="btn" type="submit"><?= e(t('module.injection_molding.calculate')) ?></button>
      </form>
      <p class="muted"><?= e(t('module.injection_molding.requirement_assumption_note')) ?></p>

      <?php if ((array)($productionRequirement['missing'] ?? []) !== []): ?>
        <div class="notice-warn">
          <?= e(t('module.injection_molding.requirement_missing_inputs')) ?>:
          <?= e(implode(', ', array_map(
              static fn (mixed $key): string => $processFieldLabel((string)$key),
              (array)$productionRequirement['missing']
          ))) ?>
        </div>
      <?php endif; ?>
      <?php if ((array)($productionRequirement['invalid'] ?? []) !== []): ?>
        <div class="notice-err">
          <?= e(t('module.injection_molding.requirement_invalid_inputs')) ?>:
          <?= e(implode(', ', array_map($requirementReasonLabel, (array)$productionRequirement['invalid']))) ?>
        </div>
      <?php endif; ?>

      <?php if (($productionRequirement['status'] ?? '') === 'calculated'): ?>
        <h4><?= e(t('module.injection_molding.requirement_quantity_title')) ?></h4>
        <div class="row">
          <div><strong><?= e(t('module.injection_molding.requirement_required_good_parts')) ?>:</strong> <?= e($processValue($reqQuantity['required_good_parts'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.effective_cavity_count')) ?>:</strong> <?= e($processValue($reqQuantity['effective_parts_per_cycle'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.required_cycles')) ?>:</strong> <?= e($processValue($reqQuantity['required_cycles'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_planned_positions')) ?>:</strong> <?= e($processValue($reqQuantity['planned_good_positions'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.cycle_overrun_parts')) ?>:</strong> <?= e($processValue($reqQuantity['cycle_overrun_parts'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_gross_quantity')) ?>:</strong> <?= e($processValue($reqQuantity['expected_gross_quantity'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_reject_quantity')) ?>:</strong> <?= e($processValue($reqQuantity['expected_reject_quantity'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_cycles_with_yield')) ?>:</strong> <?= e($processValue($reqQuantity['required_cycles_with_yield'] ?? null)) ?></div>
        </div>

        <h4><?= e(t('module.injection_molding.requirement_time_title')) ?></h4>
        <div class="row">
          <div><strong><?= e(t('module.injection_molding.cycle_time')) ?>:</strong> <?= e($processValue($reqTime['standard_cycle_time_sec'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_running_hours')) ?>:</strong> <?= e($processValue($reqTime['theoretical_running_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_setup_hours')) ?>:</strong> <?= e($processValue($reqTime['setup_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_changeover_hours')) ?>:</strong> <?= e($processValue($reqTime['changeover_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_total_hours')) ?>:</strong> <?= e($processValue($reqTime['total_production_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_total_hours_with_yield')) ?>:</strong> <?= e($processValue($reqTime['total_production_hours_with_yield'] ?? null)) ?></div>
        </div>

        <h4><?= e(t('module.injection_molding.requirement_capacity_title')) ?></h4>
        <div class="row">
          <div><strong><?= e(t('module.injection_molding.theoretical_output_hour')) ?>:</strong> <?= e($processValue($reqCapacity['theoretical_output_per_hour'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_shift_output')) ?>:</strong> <?= e($processValue($reqCapacity['theoretical_shift_output'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_good_output_hour')) ?>:</strong> <?= e($processValue($reqCapacity['expected_good_output_per_hour'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_effective_output_hour')) ?>:</strong> <?= e($processValue($reqCapacity['effective_output_per_hour'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_machine_hours')) ?>:</strong> <?= e($processValue($reqCapacity['required_machine_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_required_shifts')) ?>:</strong> <?= e($processValue($reqCapacity['required_shifts'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_capacity_margin')) ?>:</strong> <?= e($processValue($reqCapacity['capacity_margin_hours'] ?? null)) ?>
            <?php if (($reqCapacity['capacity_margin_state'] ?? null) !== null): ?>
              (<?= e(t('module.injection_molding.requirement_margin_' . (string)$reqCapacity['capacity_margin_state'])) ?>)
            <?php endif; ?>
          </div>
        </div>

        <h4><?= e(t('module.injection_molding.requirement_machine_title')) ?></h4>
        <div class="row">
          <div><strong><?= e(t('module.injection_molding.requirement_machine_hours')) ?>:</strong> <?= e($processValue($reqMachine['required_machine_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_machine_association')) ?>:</strong> <?= e(t('module.injection_molding.requirement_unresolved')) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_machine_compatibility')) ?>:</strong> <?= e(t('module.injection_molding.compatibility_status_' . (string)($reqMachine['compatibility']['status'] ?? 'unresolved'))) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_machine_availability')) ?>:</strong> <?= e(t('module.injection_molding.requirement_availability_' . (string)($reqMachine['availability_status'] ?? 'unresolved'))) ?></div>
        </div>
        <p class="muted"><?= e(t('module.injection_molding.requirement_machine_boundary')) ?></p>

        <h4><?= e(t('module.injection_molding.requirement_labor_title')) ?></h4>
        <div class="row">
          <div><strong><?= e(t('module.injection_molding.requirement_labor_status')) ?>:</strong> <?= e(t('module.injection_molding.requirement_labor_' . (string)($reqLabor['status'] ?? 'unresolved'))) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_operator_hours')) ?>:</strong> <?= e($processValue($reqLabor['required_operator_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_staff_per_shift')) ?>:</strong> <?= e($processValue($reqLabor['required_staff_per_machine_shift'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_setup_labor_hours')) ?>:</strong> <?= e($processValue($reqLabor['setup_labor_hours'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.requirement_available_staff_hours')) ?>:</strong> <?= e(t('module.injection_molding.requirement_unresolved')) ?></div>
        </div>
        <p class="muted"><?= e(t('module.injection_molding.requirement_labor_boundary')) ?></p>
      <?php endif; ?>

      <?php if ((array)($productionRequirement['unresolved'] ?? []) !== []): ?>
        <div class="notice-warn">
          <strong><?= e(t('module.injection_molding.requirement_unresolved_title')) ?></strong>
          <ul>
            <?php foreach ((array)$productionRequirement['unresolved'] as $reason): ?>
              <li><?= e($requirementReasonLabel($reason)) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="row">
        <div><strong><?= e(t('module.injection_molding.requirement_theoretical_calculation')) ?>:</strong>
          <?= e(t('module.injection_molding.requirement_theoretical_' . (string)($reqFeasibility['theoretical_calculation'] ?? 'incomplete'))) ?></div>
        <div><strong><?= e(t('module.injection_molding.requirement_operational_feasibility')) ?>:</strong>
          <?= e(t('module.injection_molding.requirement_feasibility_' . (string)($reqFeasibility['operational_feasibility'] ?? 'unresolved'))) ?></div>
      </div>
      <p class="notice-warn"><?= e(t('module.injection_molding.requirement_operational_boundary')) ?></p>
      <p class="muted"><?= e(t('module.injection_molding.requirement_rounding_note')) ?></p>
    </div>

    <div class="card">
      <div class="module-header">
        <div class="module-header-info">
          <h3><?= e(t('module.injection_molding.material_configuration_title')) ?></h3>
          <div class="muted"><?= e(t('module.injection_molding.material_workspace_subtitle')) ?></div>
        </div>
        <span class="muted"><?= e($materialStatusLabel($materialContext['mapping_status'] ?? 'unavailable')) ?></span>
      </div>
      <p class="muted"><?= e(t('module.injection_molding.material_reference_boundary')) ?></p>
      <?php if ($referenceRevision !== []): ?>
        <p class="muted">
          <?= e(t('module.injection_molding.compatibility_reference_revision')) ?>:
          <?= e((string)($referenceRevision['revision_no'] ?? '')) ?>
          (<?= e($statusLabel($referenceRevision['status'] ?? null)) ?>)
        </p>
      <?php endif; ?>
      <div class="row">
        <div><strong><?= e(t('module.injection_molding.material_mapping')) ?>:</strong> <?= e($materialValue($materialMapping['material_number'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.material_name')) ?>:</strong> <?= e($materialValue($materialMapping['material_name'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.material_quantity_per_part')) ?>:</strong> <?= e($materialValue($materialMapping['qty_per_part'] ?? null)) ?> <?= e($materialValue($materialMapping['uom'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.material_mapping_scrap')) ?>:</strong> <?= e($materialValue($materialMapping['scrap_pct'] ?? null)) ?>%</div>
        <div><strong><?= e(t('module.injection_molding.material_loss_mode')) ?>:</strong> <?= e((string)($referenceRevision['material_loss_mode'] ?? '') !== '' ? t('module.injection_molding.material_loss_mode_' . (string)$referenceRevision['material_loss_mode']) : t('module.injection_molding.not_available')) ?></div>
        <div><strong><?= e(t('module.injection_molding.material_rejection')) ?>:</strong> <?= e($materialValue($referenceRevision['material_rejection_pct'] ?? null)) ?></div>
        <div><strong><?= e(t('module.injection_molding.material_regrind_ratio')) ?>:</strong> <?= e($materialValue($referenceRevision['material_regrind_ratio_pct'] ?? null)) ?></div>
      </div>
      <p class="notice-warn"><?= e(t('module.injection_molding.material_master_scope_unverified')) ?></p>

      <?php if (($materialCalculation['status'] ?? '') === 'calculated'): ?>
        <div class="row">
          <div><strong><?= e(t('module.injection_molding.target_good_parts')) ?>:</strong> <?= e($materialValue($materialCalculation['target_good_parts'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.required_cycles')) ?>:</strong> <?= e($materialValue($materialCalculation['required_cycles'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.planned_good_part_positions')) ?>:</strong> <?= e($materialValue($materialCalculation['planned_good_part_positions'] ?? null)) ?></div>
          <div><strong><?= e(t('module.injection_molding.cycle_overrun_parts')) ?>:</strong> <?= e($materialValue($materialCalculation['cycle_overrun_parts'] ?? null)) ?></div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th><?= e(t('module.injection_molding.material_component')) ?></th>
              <th><?= e(t('module.injection_molding.material_quantity')) ?></th>
              <th><?= e(t('module.injection_molding.material_unit')) ?></th>
            </tr></thead>
            <tbody>
              <?php foreach ([
                  'net_material' => 'module.injection_molding.material_net',
                  'mapping_scrap_allowance' => 'module.injection_molding.material_scrap_allowance',
                  'rejection_allowance' => 'module.injection_molding.material_rejection_allowance',
                  'runner_sprue_material' => 'module.injection_molding.material_runner_allowance',
                  'process_loss_allowance' => 'module.injection_molding.material_process_loss_allowance',
                  'gross_material' => 'module.injection_molding.material_gross',
                  'regrind_material' => 'module.injection_molding.material_regrind',
                  'virgin_material' => 'module.injection_molding.material_virgin',
              ] as $key => $label): ?>
                <tr>
                  <td><?= e(t($label)) ?></td>
                  <td><?= e($materialValue($materialCalculation[$key] ?? null)) ?></td>
                  <td><?= e($materialValue($materialCalculation['unit'] ?? null)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="muted"><?= e(t('module.injection_molding.material_rounding')) ?></p>
      <?php else: ?>
        <div class="notice-warn">
          <strong><?= e(t('module.injection_molding.material_calculation_incomplete')) ?></strong>
          <?php if ((array)($materialCalculation['reasons'] ?? []) !== []): ?>
            <p><?= e(implode(', ', array_map($materialReasonLabel, (array)$materialCalculation['reasons']))) ?></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <h4><?= e(t('module.injection_molding.bom_reference_title')) ?></h4>
      <p class="muted"><?= e(t('module.injection_molding.bom_reference_boundary')) ?></p>
      <?php if (is_array($bomContext['bom'] ?? null)): ?>
        <p>
          <?= e(t('module.injection_molding.bom_reference')) ?>:
          #<?= (int)$bomContext['bom']['id'] ?> /
          <?= e(t('module.injection_molding.bom_version')) ?> <?= e((string)$bomContext['bom']['version']) ?> /
          <?= e(t('module.injection_molding.bom_revision')) ?> <?= (int)$bomContext['bom']['revision'] ?>
        </p>
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th><?= e(t('module.injection_molding.bom_component_item_ref')) ?></th>
              <th><?= e(t('module.injection_molding.bom_quantity')) ?></th>
              <th><?= e(t('module.injection_molding.bom_unit')) ?></th>
            </tr></thead>
            <tbody>
              <?php foreach ((array)($bomContext['lines'] ?? []) as $line): ?>
                <tr>
                  <td><?= (int)($line['component_item_ref'] ?? 0) ?></td>
                  <td><?= e((string)($line['quantity'] ?? '')) ?></td>
                  <td><?= e((string)($line['unit'] ?? '')) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if ((array)($bomContext['lines'] ?? []) === []): ?><tr><td colspan="3" class="muted"><?= e(t('module.injection_molding.bom_no_lines')) ?></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="muted"><?= e(t('module.injection_molding.bom_unavailable')) ?></p>
      <?php endif; ?>

      <?php if ((array)($materialContext['discrepancies'] ?? []) !== []): ?>
        <h4><?= e(t('module.injection_molding.material_discrepancies_title')) ?></h4>
        <div class="table-wrap">
          <table>
            <thead><tr>
              <th><?= e(t('module.injection_molding.material_discrepancy')) ?></th>
              <th><?= e(t('module.injection_molding.material_discrepancy_status')) ?></th>
              <th><?= e(t('module.injection_molding.revision_value')) ?></th>
              <th><?= e(t('module.injection_molding.master_value')) ?></th>
              <th><?= e(t('module.injection_molding.material_unit')) ?></th>
            </tr></thead>
            <tbody>
              <?php foreach ((array)$materialContext['discrepancies'] as $issue): ?>
                <tr>
                  <td><?= e(t('module.injection_molding.material_discrepancy_' . (string)($issue['code'] ?? ''))) ?></td>
                  <td><?= e(t('module.injection_molding.material_discrepancy_status_' . (string)($issue['status'] ?? 'not_comparable'))) ?></td>
                  <td><?= e($materialValue($issue['revision_value'] ?? null)) ?></td>
                  <td><?= e($materialValue($issue['master_value'] ?? null)) ?></td>
                  <td><?= e($materialValue($issue['unit'] ?? null)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
      <p class="notice-warn"><?= e(t('module.injection_molding.inventory_unavailable')) ?></p>
      <p class="muted"><?= e(t('module.injection_molding.material_operational_boundary')) ?></p>
    </div>

    <div class="card">
      <div class="module-header">
        <h3><?= e(t('module.injection_molding.revisions')) ?></h3>
        <span class="muted"><?= e(t('module.injection_molding.history_read_only')) ?></span>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr>
            <th><?= e(t('module.injection_molding.revision_no')) ?></th>
            <th><?= e(t('common.status_label')) ?></th>
            <th><?= e(t('module.injection_molding.release_evidence')) ?></th>
            <th><?= e(t('module.injection_molding.cavity_count')) ?></th>
            <th><?= e(t('module.injection_molding.machine')) ?></th>
            <th><?= e(t('module.injection_molding.updated_at')) ?></th>
            <th><?= e(t('common.open_action')) ?></th>
          </tr></thead>
          <tbody>
          <?php foreach ($rows as $row): ?>
            <?php $rowStatus = strtolower((string)($row['status'] ?? '')); ?>
            <tr>
              <td><?= (int)($row['revision_no'] ?? 0) ?></td>
              <td>
                <?= e($statusLabel($rowStatus)) ?>
                <?php if ($rowStatus === 'released'): ?><span class="muted">(<?= e(t('module.injection_molding.current_release')) ?>)</span><?php endif; ?>
              </td>
              <td>
                <?php if ($rowStatus === 'draft' || ($rowStatus === 'archived' && empty($row['released_at']))): ?>
                  <span class="muted"><?= e(t('module.injection_molding.no_release_evidence')) ?></span>
                <?php else: ?>
                  <?= e($display($row['released_at'] ?? null)) ?>
                  <span class="muted">#<?= (int)($row['released_by_user_id'] ?? 0) ?></span>
                <?php endif; ?>
              </td>
              <td><?= e($display($row['cavity_count'] ?? null)) ?></td>
              <td><?= e(trim((string)($row['preferred_machine_group'] ?? '') . ' ' . (string)($row['preferred_machine_type'] ?? '')) ?: t('module.injection_molding.not_available')) ?></td>
              <td><?= e($display($row['updated_at'] ?? null)) ?></td>
              <td>
                <?php if ($rowStatus === 'draft' && $mutationEnabled): ?>
                  <a class="btn" href="/apps/manufacturing/injection-molding/revisions/edit?organization_id=<?= $orgId ?>&mold_id=<?= (int)$row['mold_id'] ?>&revision_id=<?= (int)$row['revision_id'] ?>"><?= e(t('module.injection_molding.edit')) ?></a>
                  <form method="post" action="/apps/manufacturing/injection-molding/revisions/release" onsubmit="return confirm('<?= e(t('module.injection_molding.release_confirm')) ?>');">
                    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                    <input type="hidden" name="organization_id" value="<?= $orgId ?>">
                    <input type="hidden" name="mold_id" value="<?= (int)$row['mold_id'] ?>">
                    <input type="hidden" name="revision_id" value="<?= (int)$row['revision_id'] ?>">
                    <button class="btn ok" type="submit"><?= e(t('module.injection_molding.release')) ?></button>
                  </form>
                <?php elseif (($rowStatus === 'draft' || $rowStatus === 'superseded') && $mutationEnabled): ?>
                  <form method="post" action="/apps/manufacturing/injection-molding/revisions/archive" onsubmit="return confirm('<?= e(t('module.injection_molding.archive_confirm')) ?>');">
                    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                    <input type="hidden" name="organization_id" value="<?= $orgId ?>">
                    <input type="hidden" name="mold_id" value="<?= (int)$row['mold_id'] ?>">
                    <input type="hidden" name="revision_id" value="<?= (int)$row['revision_id'] ?>">
                    <button class="btn" type="submit"><?= e(t('module.injection_molding.archive')) ?></button>
                  </form>
                <?php elseif ($rowStatus === 'released'): ?>
                  <a class="btn ok" href="/apps/manufacturing/production-plans/add?organization_id=<?= $orgId ?>&amp;mold_id=<?= (int)$row['mold_id'] ?>&amp;mold_revision_id=<?= (int)$row['revision_id'] ?>&amp;product_id=<?= (int)($row['product_id'] ?? 0) ?>"><?= e(t('module.injection_molding.create_production_plan')) ?></a>
                <?php else: ?>
                  <span class="muted"><?= e($rowStatus === 'archived' ? t('module.injection_molding.terminal_state') : t('module.injection_molding.read_only_state')) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if ($rows === []): ?><tr><td colspan="7" class="muted"><?= e(t('module.injection_molding.none')) ?></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="row">
        <?php if ((int)($page['offset'] ?? 0) > 0): ?>
          <a class="btn" href="<?= e($revisionPageUrl(max(0, (int)$page['offset'] - (int)($page['limit'] ?? 50)))) ?>"><?= e(t('common.previous')) ?></a>
        <?php endif; ?>
        <?php if ((bool)($page['has_more'] ?? false)): ?>
          <a class="btn" href="<?= e($revisionPageUrl((int)$page['next_offset'])) ?>"><?= e(t('common.next')) ?></a>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif ($moldId > 0): ?>
    <div class="card notice-err"><?= e(t('module.injection_molding.mold_unavailable')) ?></div>
  <?php else: ?>
    <div class="card"><p class="muted"><?= e(t('module.injection_molding.select_mold_help')) ?></p></div>
  <?php endif; ?>
<?php endif; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
