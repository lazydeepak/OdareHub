<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

/**
 * Responsibility: Compatibility alias for the AssemblyPlans module service.
 * Layer: Apps\Manufacturing\Services (shim)
 * Dependencies: Modules\AssemblyPlans\AssemblyPlanService (required and aliased).
 * Key Side Effects: None; registers a class alias only.
 */

require_once APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/AssemblyPlanService.php';

class_alias(
    \Apps\Manufacturing\Modules\AssemblyPlans\AssemblyPlanService::class,
    __NAMESPACE__ . '\\AssemblyPlanService'
);
