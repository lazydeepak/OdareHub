<?php
declare(strict_types=1);

namespace SBAIO\Services;

/**
 * Responsibility: Admission check for SBAIO data-exchange availability.
 * Layer: SBAIO\Services
 * Dependencies: No file-level imports; collaborators are resolved inline.
 * Key Side Effects: None beyond returning its computed data.
 */

final class SbaioDataExchangeAdmissionService
{
    /**
     * SBAIO personnel imports have no approved record-level mutation contract.
     * Keep both operator adapters unavailable until that contract exists.
     */
    public static function isAvailable(string $adapterKey): bool
    {
        return false;
    }
}
