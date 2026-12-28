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

require_once __DIR__ . '/Controllers/ProductsController.php';
use Apps\Catalog\Controllers\ProductsController;

$router->get('/apps/catalog/products', function () use ($view) {
    catalog_require_access('view', 'products');
    ProductsController::index($view);
    return null;
});

$router->get('/apps/catalog/products/add', function () use ($view) {
    catalog_require_access('view', 'products');
    ProductsController::addForm($view);
    return null;
});

$router->post('/apps/catalog/products/add', function () {
    catalog_require_access('manage', 'products');
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductsController::create($_POST);
    return null;
});

$router->get('/apps/catalog/products/edit', function () use ($view) {
    catalog_require_access('view', 'products');
    ProductsController::editForm($view, (int)($_GET['id'] ?? 0));
    return null;
});

$router->post('/apps/catalog/products/edit', function () {
    catalog_require_access('manage', 'products');
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductsController::update($_POST);
    return null;
});

$router->post('/apps/catalog/products/delete', function () {
    catalog_require_access('manage', 'products');
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductsController::delete((int)($_POST['id'] ?? 0));
    return null;
});

$router->post('/apps/catalog/products/activate', function () {
    catalog_require_access('manage', 'products');
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductsController::setActiveState((int)($_POST['id'] ?? 0), true);
    return null;
});

$router->post('/apps/catalog/products/deactivate', function () {
    catalog_require_access('manage', 'products');
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductsController::setActiveState((int)($_POST['id'] ?? 0), false);
    return null;
});

$router->get('/apps/catalog/products/import', function () use ($view) {
    catalog_require_access('view', 'products');
    ProductsController::importForm($view);
    return null;
});

$router->post('/apps/catalog/products/import', function () {
    catalog_require_access('manage', 'products');
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    ProductsController::importCsv($_FILES['csv'] ?? null, $_POST['organization_id'] ?? null);
    return null;
});

$router->get('/apps/catalog/products/export', function () {
    catalog_require_access('export', 'products');
    ProductsController::exportCsv((int)($_GET['organization_id'] ?? 0));
    return null;
});
