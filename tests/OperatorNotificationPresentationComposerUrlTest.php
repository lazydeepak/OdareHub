<?php
declare(strict_types=1);

namespace Tests;

require_once __DIR__ . '/../vendor/autoload.php';

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../apps/Shell/Services/OperatorLayerWidgetService.php';
require_once __DIR__ . '/../apps/Shell/Composers/OperatorNotificationPresentationComposer.php';

use Apps\Shell\Composers\OperatorNotificationPresentationComposer;
use PHPUnit\Framework\TestCase;

final class OperatorNotificationPresentationComposerUrlTest extends TestCase
{
    public function testNormalizesKnownAppRoutesIntoOperatorSurface(): void
    {
        $this->assertSame(
            '/u/lazydeepak/qc',
            $this->normalizeUrl('/apps/manufacturing/qc-entries/edit?id=42', '/u/lazydeepak/notifications', ['authority_role' => 'app_user'], 'lazydeepak')
        );
    }

    public function testFallsBackForAdminSideRoutes(): void
    {
        $this->assertSame(
            '/u/lazydeepak/notifications',
            $this->normalizeUrl('/production-entries/edit?id=42', '/u/lazydeepak/notifications', ['authority_role' => 'app_user'], 'lazydeepak')
        );
    }

    public function testAllowsApprovedMeBridgeOnlyForPlatformAdmin(): void
    {
        $this->assertSame(
            '/me',
            $this->normalizeUrl('/me', '/u/lazydeepak/notifications', ['authority_role' => 'platform_admin'], 'lazydeepak')
        );
        $this->assertSame(
            '/u/lazydeepak/notifications',
            $this->normalizeUrl('/me', '/u/lazydeepak/notifications', ['authority_role' => 'app_user'], 'lazydeepak')
        );
    }

    private function normalizeUrl(string $actionUrl, string $fallback, array $context, string $username): string
    {
        return OperatorNotificationPresentationComposer::normalizeUrl($actionUrl, $fallback, $context, $username);
    }
}
