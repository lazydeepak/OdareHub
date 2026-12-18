<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Controllers;

/**
 * Responsibility: Compatibility alias for the AssemblyPlans module controller.
 * Layer: Apps\Manufacturing\Controllers (shim)
 * Dependencies: Modules\AssemblyPlans\Controllers\AssemblyPlansController (required and aliased).
 * Key Side Effects: None; registers a class alias only.
 */

require_once APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/Controllers/AssemblyPlansController.php';

class_alias(
    \Apps\Manufacturing\Modules\AssemblyPlans\Controllers\AssemblyPlansController::class,
    __NAMESPACE__ . '\\AssemblyPlansController'
);
