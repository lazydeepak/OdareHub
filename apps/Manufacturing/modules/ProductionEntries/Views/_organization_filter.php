<?php
$eligibleOrganizationIds = array_map('intval', (array)($organization_eligible_ids ?? []));
$requestedOrganizationId = (int)($organization_requested_id ?? 0);
$filterRedirect = (string)($redirect ?? '');
?>
<div class="card">
  <form method="get" action="/apps/manufacturing/production-entries/add" class="row">
    <?php if ($filterRedirect !== ''): ?><input type="hidden" name="redirect" value="<?= e($filterRedirect) ?>"><?php endif; ?>
    <div class="u-style-6c0d09d5fa">
      <label class="muted u-style-98847c28df"><?= e(t('production_entries.organization_id_label')) ?></label>
      <select class="u-style-81a7ab4e7d" name="organization_id">
        <option value=""><?= e(t('production_entries.shift_organization_placeholder')) ?></option>
        <?php foreach ($eligibleOrganizationIds as $eligibleOrganizationId): ?>
          <option value="<?= (int)$eligibleOrganizationId ?>" <?= $requestedOrganizationId === (int)$eligibleOrganizationId ? 'selected' : '' ?>>#<?= (int)$eligibleOrganizationId ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="row"><button class="btn" type="submit"><?= e(t('common.filter')) ?></button></div>
  </form>
</div>
