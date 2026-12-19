<?php
declare(strict_types=1);

namespace SBAIO\Services;

/**
 * Responsibility: Admission check for SBAIO bulk import/export availability.
 * Layer: SBAIO\Services
 * Dependencies: No file-level imports; collaborators are resolved inline.
 * Key Side Effects: None beyond returning its computed data.
 */

final class SbaioBulkIoAdmissionService
{
    /**
     * Suite-level import, export, restore, and backup-download authority is
     * not established independently of SBAIO app access.
     */
    public static function isAvailable(string $operation): bool
    {
        return false;
    }
}
