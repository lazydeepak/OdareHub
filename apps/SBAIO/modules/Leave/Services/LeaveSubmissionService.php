<?php

declare(strict_types=1);

namespace Plugins\Leave\Services;

require_once APP_ROOT . '/apps/Hr/Services/LeaveSubmissionService.php';

/**
 * Compatibility shim (Pass 226): the shared HR leave submission
 * contract now lives in the HR App
 * (Apps\Hr\Services\LeaveSubmissionService). Legacy SBAIO-module
 * references keep working through inheritance; leave approval
 * lifecycle remains SBAIO-owned.
 */
final class LeaveSubmissionService extends \Apps\Hr\Services\LeaveSubmissionService
{
}
