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
 * The six analytics GET handlers previously called the undefined
 * Auth::generateCsrf(), which fatals before rendering. The handlers have
 * since moved to Studio-owned routes (75b8bf87, OH-ARCH-STUDIO-ANALYTICS-
 * MIGRATION-01): Platform keeps /ops/analytics* only as compatibility
 * redirects to Studio and must not reference a CSRF token or view there.
 * These assertions are source-level and database-free: they detect
 * recurrence without booting the router, a session, a database or the
 * HTTP runtime.
 */
final class PlatformAnalyticsCsrfRegressionTest extends TestCase
{
    private const PLATFORM_ROUTE_FRAGMENT = 'apps/Platform/Routes/10_generated_modules_runtime.php';
    private const STUDIO_ANALYTICS_ROUTES = 'apps/Studio/Routes/analytics_routes.php';

    /**
     * @return array<string, array{0: string}>
     */
    public static function studioAnalyticsRoutes(): array
    {
        return [
            '/apps/studio/analytics' => ['/apps/studio/analytics'],
            '/apps/studio/analytics/drilldown' => ['/apps/studio/analytics/drilldown'],
            '/apps/studio/analytics/drilldown/qc' => ['/apps/studio/analytics/drilldown/qc'],
            '/apps/studio/analytics/drilldown/dispatch' => ['/apps/studio/analytics/drilldown/dispatch'],
            '/apps/studio/analytics/drilldown/assembly' => ['/apps/studio/analytics/drilldown/assembly'],
            '/apps/studio/analytics/drilldown/production' => ['/apps/studio/analytics/drilldown/production'],
        ];
    }

    #[DataProvider('studioAnalyticsRoutes')]
    public function testStudioAnalyticsRouteUsesCanonicalCsrfToken(string $path): void
    {
        $closure = $this->routeClosureSource($this->studioAnalyticsRoutesSource(), $path);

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

    public function testPlatformAnalyticsCompatRoutesRedirectToStudio(): void
    {
        $source = $this->routeFragmentSource();

        // Literal compat closures delegate to the Studio surface.
        $this->assertStringContainsString(
            "\$router->get('/ops/analytics', function () use (\$platformStudioEntry) {",
            $source
        );
        $this->assertStringContainsString(
            "\$platformStudioEntry('/apps/studio/analytics');",
            $source
        );
        $this->assertStringContainsString(
            "\$router->get('/ops/analytics/drilldown', function () use (\$platformStudioEntry) {",
            $source
        );
        $this->assertStringContainsString(
            "\$platformStudioEntry('/apps/studio/analytics/drilldown');",
            $source
        );

        // Stage drilldowns are registered for every analytics stage via one
        // loop covering both historical path shapes.
        $this->assertStringContainsString(
            "foreach (['qc', 'dispatch', 'assembly', 'production'] as \$analyticsStage)",
            $source
        );
        $this->assertStringContainsString(
            "\$router->get('/ops/analytics/drilldown/' . \$analyticsStage,",
            $source
        );
        $this->assertStringContainsString(
            "\$router->get('/ops/analytics/' . \$analyticsStage . '/drilldown',",
            $source
        );
        $this->assertStringContainsString(
            "\$platformStudioEntry('/apps/studio/analytics/drilldown/' . \$analyticsStage);",
            $source
        );
    }

    public function testCanonicalCsrfApiExistsAndUndefinedHelperDoesNot(): void
    {
        $this->assertTrue(method_exists(Auth::class, 'csrfToken'));
        $this->assertTrue(method_exists(Auth::class, 'requireCsrf'));
        $this->assertFalse(method_exists(Auth::class, 'generateCsrf'));
    }

    public function testRouteFragmentsHaveNoUndefinedGenerateCsrfCalls(): void
    {
        $this->assertSame(0, preg_match_all('/generateCsrf\s*\(/', $this->routeFragmentSource()));
        $this->assertSame(0, preg_match_all('/generateCsrf\s*\(/', $this->studioAnalyticsRoutesSource()));
    }

    public function testBaselineDoesNotSuppressGenerateCsrf(): void
    {
        $baselinePath = APP_ROOT . '/phpstan-baseline.neon';
        $this->assertFileExists($baselinePath);

        $baseline = (string)file_get_contents($baselinePath);
        $this->assertStringNotContainsString('generateCsrf', $baseline);
    }

    private function routeClosureSource(string $source, string $path): string
    {
        $needle = "\$router->get('{$path}',";
        $start = strpos($source, $needle);
        $this->assertNotFalse($start, "Route {$path} is not registered in " . self::STUDIO_ANALYTICS_ROUTES);

        $next = strpos($source, '$router->', $start + strlen($needle));

        return substr($source, $start, $next === false ? null : $next - $start);
    }

    private function routeFragmentSource(): string
    {
        return $this->readAppFile(self::PLATFORM_ROUTE_FRAGMENT);
    }

    private function studioAnalyticsRoutesSource(): string
    {
        return $this->readAppFile(self::STUDIO_ANALYTICS_ROUTES);
    }

    private function readAppFile(string $relativePath): string
    {
        $path = APP_ROOT . '/' . $relativePath;
        $this->assertFileExists($path);

        return (string)file_get_contents($path);
    }
}
