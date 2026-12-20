<?php
declare(strict_types=1);

namespace Tests;

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

use App\Core\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regression coverage for OH-PLATFORM-CSRF-FIX-01.
 *
 * The six analytics GET routes in the Platform runtime fragment previously
 * called the undefined Auth::generateCsrf(), which fatals before rendering.
 * These assertions are source-level and database-free: they detect recurrence
 * without booting the router, a session, a database or the HTTP runtime.
 */
final class PlatformAnalyticsCsrfRegressionTest extends TestCase
{
    private const ROUTE_FRAGMENT = 'apps/Platform/Routes/10_generated_modules_runtime.php';

    /**
     * @return array<string, array{0: string}>
     */
    public static function analyticsRoutes(): array
    {
        return [
            '/ops/analytics' => ['/ops/analytics'],
            '/ops/analytics/drilldown' => ['/ops/analytics/drilldown'],
            '/ops/analytics/drilldown/qc' => ['/ops/analytics/drilldown/qc'],
            '/ops/analytics/drilldown/dispatch' => ['/ops/analytics/drilldown/dispatch'],
            '/ops/analytics/drilldown/assembly' => ['/ops/analytics/drilldown/assembly'],
            '/ops/analytics/drilldown/production' => ['/ops/analytics/drilldown/production'],
        ];
    }

    #[DataProvider('analyticsRoutes')]
    public function testAnalyticsRouteUsesCanonicalCsrfToken(string $path): void
    {
        $closure = $this->routeClosureSource($path);

        $this->assertStringContainsString(
            '$csrf = \App\Core\Auth::csrfToken();',
            $closure,
            "{$path} must obtain its CSRF token from the canonical Auth::csrfToken()."
        );
        $this->assertStringNotContainsString(
            'generateCsrf',
            $closure,
            "{$path} must not call the undefined Auth::generateCsrf()."
        );
        $this->assertStringContainsString(
            "'csrf' => \$csrf,",
            $closure,
            "{$path} must keep passing the csrf key to its view."
        );
    }

    public function testCanonicalCsrfApiExistsAndUndefinedHelperDoesNot(): void
    {
        $this->assertTrue(method_exists(Auth::class, 'csrfToken'));
        $this->assertTrue(method_exists(Auth::class, 'requireCsrf'));
        $this->assertFalse(method_exists(Auth::class, 'generateCsrf'));
    }

    public function testRouteFragmentHasNoUndefinedGenerateCsrfCalls(): void
    {
        $source = $this->routeFragmentSource();

        $this->assertSame(0, preg_match_all('/generateCsrf\s*\(/', $source));
    }

    public function testBaselineDoesNotSuppressGenerateCsrf(): void
    {
        $baselinePath = APP_ROOT . '/phpstan-baseline.neon';
        $this->assertFileExists($baselinePath);

        $baseline = (string)file_get_contents($baselinePath);
        $this->assertStringNotContainsString('generateCsrf', $baseline);
    }

    private function routeClosureSource(string $path): string
    {
        $source = $this->routeFragmentSource();
        $needle = "\$router->get('{$path}',";
        $start = strpos($source, $needle);
        $this->assertNotFalse($start, "Route {$path} is not registered in " . self::ROUTE_FRAGMENT);

        $next = strpos($source, '$router->', $start + strlen($needle));

        return substr($source, $start, $next === false ? null : $next - $start);
    }

    private function routeFragmentSource(): string
    {
        $path = APP_ROOT . '/' . self::ROUTE_FRAGMENT;
        $this->assertFileExists($path);

        return (string)file_get_contents($path);
    }
}
