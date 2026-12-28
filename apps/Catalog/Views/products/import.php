<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<section class="catalog-products">
    <h2><?= e(t('catalog.products.import_title')) ?></h2>
    <?php if (($error ?? '') !== ''): ?><div class="flash-error" role="alert"><?= e((string)$error) ?></div><?php endif; ?>
    <form method="post" action="/apps/catalog/products/import" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e((string)($csrf ?? '')) ?>">
        <label><?= e(t('catalog.products.organization')) ?>
            <select name="organization_id" required>
                <?php foreach ((array)($organizations ?? []) as $organization): ?>
                    <option value="<?= (int)$organization['organization_id'] ?>"<?= (int)($organization_id ?? 0) === (int)$organization['organization_id'] ? ' selected' : '' ?>><?= e((string)$organization['company_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('catalog.products.csv_file')) ?> <input type="file" name="csv" accept=".csv" required></label>
        <button type="submit" class="btn"><?= e(t('catalog.products.import')) ?></button>
    </form>
</section>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
