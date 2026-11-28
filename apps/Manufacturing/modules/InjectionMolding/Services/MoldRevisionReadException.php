<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

/**
 * Internal failure boundary for organization-scoped revision reads.
 *
 * Ordinary inaccessible records return null or an empty bounded result. This
 * exception distinguishes infrastructure/query failure without exposing
 * database details through a read projection.
 */
final class MoldRevisionReadException extends \RuntimeException
{
}
