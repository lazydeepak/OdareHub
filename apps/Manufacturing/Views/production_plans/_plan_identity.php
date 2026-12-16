<?php
$sourceRevision = is_array($source_revision ?? null) ? $source_revision : null;
$revisionMismatch = !empty($source_revision_mismatch);
$oldValues = is_array($old ?? null) ? $old : [];
$productOptions = is_array($products ?? null) ? $products : [];
?>
<?php if ($revisionMismatch): ?>
<div class="card dsp-flash-err"><?= e(t('module.production_plans.source_revision_unavailable')) ?></div>
<?php elseif ($sourceRevision !== null): ?>
<?php
$revisionId = (int)($sourceRevision['revision_id'] ?? 0);
$revisionNo = (int)($sourceRevision['revision_no'] ?? 0);
$moldId = (int)($sourceRevision['mold_id'] ?? 0);
$organizationId = (int)($sourceRevision['organization_id'] ?? 0);
$productId = (int)($sourceRevision['product_id'] ?? 0);
$productLabel = '';
foreach ($productOptions as $productOption) {
    if ((int)($productOption['id'] ?? 0) === $productId) {
        $productLabel = trim((string)($productOption['parts_name'] ?? ''))
            . ' (' . trim((string)($productOption['parts_number'] ?? '')) . ')';
        break;
    }
}
?>
<div class="card">
  <h3><?= e(t('module.production_plans.source_revision_title')) ?></h3>
  <p class="muted"><?= e(t('module.production_plans.source_revision_note')) ?></p>
  <div class="row">
    <div class="ui-block"><strong><?= e(t('module.production_plans.source_revision_no')) ?></strong> #<?= $revisionNo ?> (ID <?= $revisionId ?>)</div>
    <div class="ui-block"><strong><?= e(t('module.production_plans.source_mold')) ?></strong> #<?= $moldId ?></div>
    <div class="ui-block"><strong><?= e(t('common.part')) ?></strong> <?= e($productLabel !== '' ? $productLabel : ('#' . $productId)) ?></div>
    <div class="ui-block"><strong><?= e(t('module.production_plans.source_revision_status')) ?></strong> <?= e((string)($sourceRevision['status'] ?? '')) ?></div>
    <div class="ui-block"><strong><?= e(t('module.production_plans.source_revision_released_at')) ?></strong> <?= e((string)($sourceRevision['released_at'] ?? '')) ?></div>
  </div>
</div>
<input type="hidden" name="organization_id" value="<?= $organizationId ?>">
<input type="hidden" name="mold_id" value="<?= $moldId ?>">
<input type="hidden" name="mold_revision_id" value="<?= $revisionId ?>">
<input type="hidden" name="product_id" value="<?= $productId ?>">
<?php else: ?>
<div class="u-style-6c0d09d5fa"><label class="muted u-style-98847c28df"><?= e(t('common.part')) ?> *</label><select class="u-style-81a7ab4e7d" name="product_id" required><option value=""><?= e(t('select_part')) ?></option><?php foreach ($productOptions as $p): ?><option value="<?= (int)$p['id'] ?>" <?= ((int)($oldValues['product_id'] ?? 0) === (int)$p['id']) ? 'selected' : '' ?>><?= e((string)$p['parts_name']) ?> (<?= e((string)$p['parts_number']) ?>)</option><?php endforeach; ?></select></div>
<?php endif; ?>
