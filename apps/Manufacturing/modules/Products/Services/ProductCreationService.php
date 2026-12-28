<?php

declare(strict_types=1);

namespace Plugins\Products\Services;

require_once APP_ROOT . '/apps/Catalog/Services/ProductWriteService.php';

/**
 * Compatibility shim (Pass 232): product-master persistence now lives
 * in the Catalog App (Apps\Catalog\Services\ProductWriteService).
 */
final class ProductCreationService extends \Apps\Catalog\Services\ProductWriteService
{
}
