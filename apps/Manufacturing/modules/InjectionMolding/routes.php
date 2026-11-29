<?php
declare(strict_types=1);

use App\Core\Auth;
use Plugins\InjectionMolding\Controllers\MoldRevisionController;

require_once __DIR__ . '/Controllers/MoldRevisionController.php';

$router->get('/apps/manufacturing/injection-molding/revisions', function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    MoldRevisionController::index($view);
    return null;
});

$router->get('/apps/manufacturing/injection-molding/revisions/new', function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    MoldRevisionController::createForm($view);
    return null;
});

$router->get('/apps/manufacturing/injection-molding/revisions/edit', function () use ($view) {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    MoldRevisionController::editForm(
        $view,
        $_GET['revision_id'] ?? null,
        $_GET['mold_id'] ?? null
    );
    return null;
});

$router->post('/apps/manufacturing/injection-molding/revisions/new', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    acl_require('manufacturing.manage', '/apps/manufacturing/injection-molding/revisions/new');
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    MoldRevisionController::create($_POST);
    return null;
});

$router->post('/apps/manufacturing/injection-molding/revisions/edit', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    acl_require('manufacturing.manage', '/apps/manufacturing/injection-molding/revisions/edit');
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    MoldRevisionController::update($_POST);
    return null;
});

$router->post('/apps/manufacturing/injection-molding/revisions/release', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    acl_require('manufacturing.manage', '/apps/manufacturing/injection-molding/revisions/release');
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    MoldRevisionController::release($_POST);
    return null;
});

$router->post('/apps/manufacturing/injection-molding/revisions/archive', function () {
    Auth::requireAppAccess('manufacturing');
    Auth::bootSession();
    acl_require('manufacturing.manage', '/apps/manufacturing/injection-molding/revisions/archive');
    Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    MoldRevisionController::archive($_POST);
    return null;
});
