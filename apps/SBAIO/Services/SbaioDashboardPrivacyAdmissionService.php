<?php
declare(strict_types=1);

namespace SBAIO\Services;

/**
 * Responsibility: Decides whether personnel data may be shown on SBAIO dashboards.
 * Layer: SBAIO\Services
 * Dependencies: No file-level imports; collaborators are resolved inline.
 * Key Side Effects: None beyond returning its computed data.
 */

final class SbaioDashboardPrivacyAdmissionService
{
    /**
     * SBAIO app access and module visibility do not establish record-level
     * Staff, attendance, leave, timecard, or payroll visibility.
     */
    public static function isPersonnelDataAvailable(): bool
    {
        return false;
    }
}
