<?php

declare(strict_types=1);

namespace Plugins\Products\Services;

require_once APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';

/**
 * Compatibility shim (Pass 231): the Product Catalog read contract now
 * lives in the independent Catalog App
 * (Apps\Catalog\Services\ProductReadService). Manufacturing-internal
 * and legacy external references keep working through inheritance;
 * new consumers must use the Catalog-owned class directly.
 * Manufacturing-specific subordinate extensions remain owned here.
 */
final class ProductReadService extends \Apps\Catalog\Services\ProductReadService
{
}
