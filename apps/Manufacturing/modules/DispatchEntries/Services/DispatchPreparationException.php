<?php
declare(strict_types=1);

namespace Plugins\DispatchEntries\Services;

/**
 * Expected business rejection during Draft dispatch preparation.
 * Operational failures keep their own exception types.
 */
final class DispatchPreparationException extends \RuntimeException
{
}
