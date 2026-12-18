<?php

declare(strict_types=1);

namespace Plugins\Machines\Services;

/**
 * Responsibility: Domain exception for machine operational-state intervention failures (open/close, vocabulary, authorization).
 * Layer: Plugins\Machines\Services
 * Dependencies: None (extends RuntimeException).
 * Key Side Effects: None; carries failure state only.
 */
final class MachineOperationalStateException extends \RuntimeException
{
}
