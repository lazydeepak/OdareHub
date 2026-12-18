<?php

declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

/**
 * Responsibility: Domain exception for mold revision mutation failures (draft create/update, release, supersede, archive).
 * Layer: Plugins\InjectionMolding\Services
 * Dependencies: None (extends RuntimeException).
 * Key Side Effects: None; carries failure state only.
 */
final class MoldRevisionMutationException extends \RuntimeException
{
}
