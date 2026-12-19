<?php
declare(strict_types=1);

namespace Apps\Platform\Services;

use Apps\Platform\Contracts\UserAccessPolicyContract;
use Apps\Platform\Contracts\UserContextContract;
use Apps\Platform\Contracts\UserScopeContract;

require_once __DIR__ . '/../Contracts/UserAccessPolicyContract.php';
require_once __DIR__ . '/../Contracts/UserContextContract.php';
require_once __DIR__ . '/../Contracts/UserScopeContract.php';
require_once __DIR__ . '/PlatformUserAssignmentAdapter.php';

/**
 * Responsibility: Static access point for Platform user-context, access-policy and scope contracts.
 * Layer: Apps\Platform\Services
 * Dependencies: Apps\Platform\Contracts\UserAccessPolicyContract, Apps\Platform\Contracts\UserContextContract, Apps\Platform\Contracts\UserScopeContract
 * Key Side Effects: None beyond returning its computed data.
 */

final class UserAssignmentContext
{
    private static ?PlatformUserAssignmentAdapter $instance = null;

    private static function instance(): PlatformUserAssignmentAdapter
    {
        if (self::$instance === null) {
            self::$instance = new PlatformUserAssignmentAdapter();
        }

        return self::$instance;
    }

    public static function context(): UserContextContract
    {
        return self::instance();
    }

    public static function accessPolicy(): UserAccessPolicyContract
    {
        return self::instance();
    }

    public static function scope(): UserScopeContract
    {
        return self::instance();
    }
}
