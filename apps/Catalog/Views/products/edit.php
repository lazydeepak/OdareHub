<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<section class="catalog-products">
    <h2><?= e(t('catalog.products.edit_title')) ?></h2>
    <?php if (($error ?? '') !== ''): ?><div class="flash-error" role="alert"><?= e((string)$error) ?></div><?php endif; ?>
    <form method="post" action="/apps/catalog/products/edit">
        <input type="hidden" name="csrf" value="<?= e((string)($csrf ?? '')) ?>">
        <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
        <label><?= e(t('catalog.products.parts_name')) ?> <input type="text" name="parts_name" value="<?= e((string)($row['parts_name'] ?? '')) ?>" required></label>
        <label><?= e(t('catalog.products.parts_number')) ?> <input type="text" name="parts_number" value="<?= e((string)($row['parts_number'] ?? '')) ?>" required></label>
        <label><?= e(t('catalog.products.model')) ?> <input type="text" name="model" value="<?= e((string)($row['model'] ?? '')) ?>"></label>
        <label><?= e(t('catalog.products.producer')) ?> <input type="text" name="producer" value="<?= e((string)($row['producer'] ?? '')) ?>"></label>
        <label><?= e(t('catalog.products.lead')) ?> <input type="text" name="lead" value="<?= e((string)($row['lead'] ?? '')) ?>"></label>
        <label><?= e(t('catalog.products.cycle_time')) ?> <input type="text" name="cycle_time" value="<?= e((string)($row['cycle_time'] ?? '')) ?>"></label>
        <label><?= e(t('catalog.products.qc_time_per_item')) ?> <input type="text" name="qc_time_per_item" value="<?= e((string)($row['qc_time_per_item'] ?? '')) ?>"></label>
        <label><?= e(t('catalog.products.notes')) ?> <textarea name="notes"><?= e((string)($row['notes'] ?? '')) ?></textarea></label>
        <label><?= e(t('catalog.products.active')) ?> <input type="checkbox" name="is_active" value="1"<?= (int)($row['is_active'] ?? 1) === 1 ? ' checked' : '' ?>></label>
        <button type="submit" class="btn"><?= e(t('catalog.products.save')) ?></button>
    </form>
    <div class="ui-block">
        <form method="post" action="/apps/catalog/products/activate" style="display:inline">
            <input type="hidden" name="csrf" value="<?= e((string)($csrf ?? '')) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button type="submit" class="btn"><?= e(t('catalog.products.activate')) ?></button>
        </form>
        <form method="post" action="/apps/catalog/products/deactivate" style="display:inline">
            <input type="hidden" name="csrf" value="<?= e((string)($csrf ?? '')) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button type="submit" class="btn"><?= e(t('catalog.products.deactivate')) ?></button>
        </form>
        <form method="post" action="/apps/catalog/products/delete" style="display:inline" onsubmit="return confirm('<?= e(t('catalog.products.delete_confirm')) ?>')">
            <input type="hidden" name="csrf" value="<?= e((string)($csrf ?? '')) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button type="submit" class="btn"><?= e(t('catalog.products.delete')) ?></button>
        </form>
    </div>
</section>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
