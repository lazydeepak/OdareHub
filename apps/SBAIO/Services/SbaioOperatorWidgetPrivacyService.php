<?php
declare(strict_types=1);

namespace SBAIO\Services;

/**
 * Responsibility: Decides SBAIO operator-widget privacy availability.
 * Layer: SBAIO\Services
 * Dependencies: No file-level imports; collaborators are resolved inline.
 * Key Side Effects: None beyond returning its computed data.
 */

final class SbaioOperatorWidgetPrivacyService
{
    /**
     * SBAIO app/module visibility does not establish record-level personnel or
     * payroll authority for operator widget data.
     */
    public static function isAvailable(string $region): bool
    {
        return false;
    }
}
