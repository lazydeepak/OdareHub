<?php

declare(strict_types=1);

namespace Plugins\Attendance\Services;

require_once APP_ROOT . '/apps/Hr/Services/AttendanceSubmissionService.php';

/**
 * Compatibility shim (Pass 226): the shared HR attendance submission
 * contract now lives in the HR App
 * (Apps\Hr\Services\AttendanceSubmissionService). Legacy SBAIO-module
 * references keep working through inheritance.
 */
final class AttendanceSubmissionService extends \Apps\Hr\Services\AttendanceSubmissionService
{
}
