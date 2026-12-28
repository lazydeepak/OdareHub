<?php

declare(strict_types=1);

namespace Plugins\Products\Services;

require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';

/**
 * Compatibility shim (Pass 232): organization-scope resolution for
 * products now lives in the Catalog App
 * (Apps\Catalog\Services\ProductOrganizationScope).
 */
final class ProductOrganizationScope extends \Apps\Catalog\Services\ProductOrganizationScope
{
}
