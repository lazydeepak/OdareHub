<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<section class="catalog-products">
    <h2><?= e(t('catalog.products.add_title')) ?></h2>
    <?php if (($error ?? '') !== ''): ?><div class="flash-error" role="alert"><?= e((string)$error) ?></div><?php endif; ?>
    <form method="post" action="/apps/catalog/products/add">
        <input type="hidden" name="csrf" value="<?= e((string)($csrf ?? '')) ?>">
        <label><?= e(t('catalog.products.organization')) ?>
            <select name="organization_id" required>
                <?php foreach ((array)($organizations ?? []) as $organization): ?>
                    <option value="<?= (int)$organization['organization_id'] ?>"<?= (int)($organization_id ?? 0) === (int)$organization['organization_id'] ? ' selected' : '' ?>><?= e((string)$organization['company_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('catalog.products.parts_name')) ?> <input type="text" name="parts_name" required></label>
        <label><?= e(t('catalog.products.parts_number')) ?> <input type="text" name="parts_number" required></label>
        <label><?= e(t('catalog.products.model')) ?> <input type="text" name="model"></label>
        <label><?= e(t('catalog.products.producer')) ?> <input type="text" name="producer"></label>
        <label><?= e(t('catalog.products.lead')) ?> <input type="text" name="lead"></label>
        <label><?= e(t('catalog.products.cycle_time')) ?> <input type="text" name="cycle_time"></label>
        <label><?= e(t('catalog.products.qc_time_per_item')) ?> <input type="text" name="qc_time_per_item"></label>
        <label><?= e(t('catalog.products.notes')) ?> <textarea name="notes"></textarea></label>
        <label><?= e(t('catalog.products.active')) ?> <input type="checkbox" name="is_active" value="1" checked></label>
        <button type="submit" class="btn"><?= e(t('catalog.products.create')) ?></button>
    </form>
</section>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
