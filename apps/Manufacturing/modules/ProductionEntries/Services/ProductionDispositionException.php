<?php

declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

/**
 * Responsibility: Domain exception for production disposition recording failures (quantity bounds, quantity/KC parity, authorization).
 * Layer: Plugins\ProductionEntries\Services
 * Dependencies: None (extends RuntimeException).
 * Key Side Effects: None; carries failure state only.
 */
final class ProductionDispositionException extends \RuntimeException
{
}
