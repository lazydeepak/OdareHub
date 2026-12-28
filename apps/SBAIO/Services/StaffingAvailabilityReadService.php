<?php

declare(strict_types=1);

namespace SBAIO\Services;

require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';

/**
 * Compatibility shim (Pass 226): the shared HR read contract now lives
 * in the independent HR App (Apps\Hr\Services\StaffingAvailabilityReadService).
 * SBAIO-internal and legacy external references keep working through
 * inheritance; new consumers must use the HR-owned class directly.
 */
final class StaffingAvailabilityReadService extends \Apps\Hr\Services\StaffingAvailabilityReadService
{
}
