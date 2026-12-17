<?php
declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

/**
 * Expected business rejection during mold-revision admission.
 *
 * Operational failures (database reads, membership infrastructure, revision
 * read errors) are deliberately not converted to this type, so callers can
 * distinguish an admission rejection from an unexpected failure.
 */
final class RevisionAdmissionException extends \RuntimeException
{
}
