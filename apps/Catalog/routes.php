<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/Services/ProductReadService.php';

$router->get('/apps/catalog', function () use ($view) {
    catalog_require_access();
    $view->render('catalog::index.php', [
        'pageTitle' => (string)t('catalog.title'),
        'activeProductCount' => \Apps\Catalog\Services\ProductReadService::countActiveProducts(),
    ]);
    return null;
});
