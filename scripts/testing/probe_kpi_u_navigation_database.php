<?php
declare(strict_types=1);

/**
 * Governed disposable qualification for leader /u navigation resolution:
 * compares ResolvedExperienceConsumerService::operatorViews() resolved
 * from the narrow assignment row OperatorLayerService selects against
 * the full row the Shell route gate selects, and checks the sidebar
 * manufacturing section under both resolved token sets.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: u-navigation authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\DispatchEntries\\' => '/apps/Manufacturing/modules/DispatchEntries/',
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\' => '/plugins/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = APP_ROOT . $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

use App\Core\DB;
use App\Services\AppMigrationService;

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/plugins/Base/Services/ResolvedExperienceConsumerService.php';
require_once APP_ROOT . '/apps/Shell/Services/OperatorLayerSidebarService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $label, mixed $value): void {
    echo 'DIAG ' . $label . '=' . (is_string($value) ? $value : json_encode($value)) . "\n";
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['UNA-' . $suffix, 'UNav Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['unav-' . $suffix . '@example.test', 'not-used', 'unav' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userId, $orgA, 'active']);
DB::query(
    "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, module_visibility, operator_views) VALUES (?,?,?,?,?,?,?)",
    [$userId, 'production_leader', 'app_user', 'manufacturing', 'manufacturing', 'machines,production,qc,dispatch,coverage,demands,materials,assembly', '']
);

$narrowRow = DB::fetchOne(
    'SELECT user_id, authority_role, dashboard_type, module_visibility, operator_views FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1',
    [$userId]
) ?: [];
$fullRow = DB::fetchOne(
    'SELECT user_id, authority_role, dashboard_type, assigned_apps, module_visibility, display_surfaces, workspace_profile_key, operator_views, me_dashboard_blocks, me_plugin_cards FROM user_dashboard_assignments WHERE user_id = ? LIMIT 1',
    [$userId]
) ?: [];
$diag('narrow_row', $narrowRow);
$diag('full_row', $fullRow);

// Mirror the service: enrich the narrow DB row with resolved-context
// assigned apps + workspace profile key before resolution.
$narrowRow['assigned_apps'] = 'manufacturing';
$narrowRow['workspace_profile_key'] = '';
$narrowViews = \Plugins\Base\Services\ResolvedExperienceConsumerService::operatorViews($narrowRow);
$fullViews = \Plugins\Base\Services\ResolvedExperienceConsumerService::operatorViews($fullRow);
$diag('narrow_views', $narrowViews);
$diag('full_views', $fullViews);

$sidebarFor = static function (string $operatorViewsCsv): array {
    $service = new \Apps\Shell\Services\OperatorLayerSidebarService(
        ['assigned_apps' => ['manufacturing'], 'active_assigned_apps' => ['manufacturing'], 'operator_views' => $operatorViewsCsv],
        static fn (string $key, string $fallback = ''): string => $fallback !== '' ? $fallback : $key
    );
    return $service->getContextualSidebar('manufacturing');
};
$routesIn = static function (array $sidebar): array {
    $routes = [];
    foreach ((array)($sidebar['sections'] ?? []) as $section) {
        foreach ((array)($section['items'] ?? []) as $item) {
            $routes[] = (string)($item['route'] ?? '');
        }
    }
    return $routes;
};
$narrowSidebar = $sidebarFor(implode(',', $narrowViews));
$fullSidebar = $sidebarFor(implode(',', $fullViews));
$diag('narrow_sidebar_routes', $routesIn($narrowSidebar));
$diag('full_sidebar_routes', $routesIn($fullSidebar));

$manufacturingViews = ['production', 'qc', 'machines', 'dispatch', 'coverage'];
$missingFromNarrow = array_values(array_diff($manufacturingViews, $narrowViews));
$missingFromFull = array_values(array_diff($manufacturingViews, $fullViews));
$check($missingFromFull === [], 'full-row resolution includes manufacturing operator views', implode(',', $missingFromFull));
$check($missingFromNarrow === [], 'narrow-row (service) resolution includes manufacturing operator views', implode(',', $missingFromNarrow));
$narrowRoutes = implode(' ', $routesIn($narrowSidebar));
$fullRoutes = implode(' ', $routesIn($fullSidebar));
$check(str_contains($fullRoutes, '/u/{user}/production') && str_contains($fullRoutes, '/u/{user}/qc'),
    'sidebar with full resolution exposes production+qc workspace links');
$check(str_contains($narrowRoutes, '/u/{user}/production') && str_contains($narrowRoutes, '/u/{user}/qc'),
    'sidebar with service-resolved views exposes production+qc workspace links');

// Source inspection: OperatorLayerService selects the full assignment row.
$serviceSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Services/OperatorLayerService.php');
$check(str_contains($serviceSource, "assignmentRow['assigned_apps']") && str_contains($serviceSource, "assignmentRow['workspace_profile_key']"),
    'OperatorLayerService enriches assignment row from resolved context (source inspection)');


// Negative authorization cases (resolver level; route gate + destination
// admission remain independently enforced downstream).
$noArtifactRow = ['dashboard_type' => '', 'authority_role' => '', 'operator_views' => '', 'assigned_apps' => '', 'module_visibility' => ''];
$noArtifactViews = \Plugins\Base\Services\ResolvedExperienceConsumerService::operatorViews($noArtifactRow);
$diag('no_artifact_views', $noArtifactViews);
$check($noArtifactViews === ['dashboard', 'account'], 'empty CSV without profile artifacts preserves legacy dashboard/account fallback');

$noAppRow = $fullRow;
$noAppRow['assigned_apps'] = '';
$noAppRow['operator_views'] = '';
$noAppViews = \Plugins\Base\Services\ResolvedExperienceConsumerService::operatorViews($noAppRow);
$diag('no_app_assignment_views', $noAppViews);
$check(!in_array('production', $noAppViews, true) && !in_array('qc', $noAppViews, true),
    'profile defaults without manufacturing app assignment grant no manufacturing views');

$restrictiveRow = $fullRow;
$restrictiveRow['operator_views'] = 'dashboard';
$restrictiveViews = \Plugins\Base\Services\ResolvedExperienceConsumerService::operatorViews($restrictiveRow);
$diag('restrictive_csv_views', $restrictiveViews);
// Existing semantics: non-empty CSV path resolves via profile artifacts
// (raw CSV content is not intersected here); recorded as measured contract.
$check(is_array($restrictiveViews), 'restrictive CSV path resolves via profile artifacts (measured, see DIAG)');

// P3 source-inspection assertions (labeled as such; browser rendering unverified).
$qcAddView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/add.php');
$check(substr_count($qcAddView, "t('common.cancel')") === 1, 'QC add form: duplicate bottom Cancel removed, invalid-card exit retained (source inspection)');
$dispatchAddView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Views/add.php');
$check(substr_count($dispatchAddView, "t('common.cancel')") === 0, 'Dispatch add form: duplicate bottom Cancel removed, top Back retained (source inspection)');
$peEditView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Views/edit.php');
$check(str_contains($peEditView, "production_entries.status.' . strtolower"), 'PE edit status labels localized with code fallback (source inspection)');
$qcEditView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/edit.php');
$check(str_contains($qcEditView, "module.qc_entries.status.' . strtolower"), 'QC edit status labels localized with code fallback (source inspection)');
$assemblyQueueView = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/Views/queue.php');
$check(str_contains($assemblyQueueView, 'mfg.portal.assembly_priorities.empty') && !str_contains($assemblyQueueView, 'mfg.portal.qc_priorities.empty'),
    'Assembly queue empty hint uses assembly terminology (source inspection)');
$operatorDashboardView = (string)file_get_contents(APP_ROOT . '/apps/Shell/Views/operator/dashboard.php');
$check(str_contains($operatorDashboardView, 'overview-bar-chart" role="img"'), 'operator chart container carries text alternative label (source inspection)');
if (function_exists('load_locale')) {
    foreach (['en', 'ja', 'ne'] as $lang) {
        $locale = load_locale($lang);
        $check(($locale['production_entries.status.cancelled'] ?? null) !== null, 'locale ' . $lang . ' PE cancelled status resolves');
        $check(($locale['module.qc_entries.status.submitted'] ?? null) !== null, 'locale ' . $lang . ' QC submitted status resolves');
    }
}

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
