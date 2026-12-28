<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<section class="catalog-products">
    <h2><?= e(t('catalog.products.title')) ?></h2>
    <?php if (($message ?? '') !== ''): ?><div class="flash-ok" role="status"><?= e((string)$message) ?></div><?php endif; ?>
    <?php if (($error ?? '') !== '' || ($denied ?? false)): ?><div class="flash-error" role="alert"><?= e((string)($error !== '' ? $error : t('catalog.products.org_denied'))) ?></div><?php endif; ?>
    <form method="get" action="/apps/catalog/products">
        <label><?= e(t('catalog.products.organization')) ?>
            <select name="organization_id">
                <option value=""><?= e(t('catalog.products.select_org')) ?></option>
                <?php foreach ((array)($organizations ?? []) as $organization): ?>
                    <option value="<?= (int)$organization['organization_id'] ?>"<?= (int)($organization_id ?? 0) === (int)$organization['organization_id'] ? ' selected' : '' ?>><?= e((string)$organization['company_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn"><?= e(t('catalog.products.view')) ?></button>
    </form>
    <div class="ui-block">
        <a class="btn" href="/apps/catalog/products/add?organization_id=<?= (int)($organization_id ?? 0) ?>"><?= e(t('catalog.products.add_title')) ?></a>
        <a class="btn" href="/apps/catalog/products/import?organization_id=<?= (int)($organization_id ?? 0) ?>"><?= e(t('catalog.products.import_title')) ?></a>
        <?php if ((int)($organization_id ?? 0) > 0): ?><a class="btn" href="/apps/catalog/products/export?organization_id=<?= (int)$organization_id ?>"><?= e(t('catalog.products.export')) ?></a><?php endif; ?>
    </div>
    <table>
        <thead><tr><th><?= e(t('catalog.products.parts_number')) ?></th><th><?= e(t('catalog.products.parts_name')) ?></th><th><?= e(t('catalog.products.model')) ?></th><th><?= e(t('catalog.products.producer')) ?></th><th><?= e(t('catalog.products.active')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ((array)($rows ?? []) as $row): ?>
            <tr>
                <td><?= e((string)($row['parts_number'] ?? '')) ?></td>
                <td><?= e((string)($row['parts_name'] ?? '')) ?></td>
                <td><?= e((string)($row['model'] ?? '')) ?></td>
                <td><?= e((string)($row['producer'] ?? '')) ?></td>
                <td><?= (int)($row['is_active'] ?? 1) === 1 ? e(t('catalog.products.yes')) : e(t('catalog.products.no')) ?></td>
                <td><a href="/apps/catalog/products/edit?id=<?= (int)$row['id'] ?>"><?= e(t('catalog.products.edit')) ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
