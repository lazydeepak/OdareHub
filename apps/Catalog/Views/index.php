<section class="catalog-home">
    <h2><?= e(t('catalog.title')) ?></h2>
    <p><?= e(t('catalog.active_product_count')) ?>: <?= ($activeProductCount ?? null) === null ? '-' : (int)$activeProductCount ?></p>
</section>
