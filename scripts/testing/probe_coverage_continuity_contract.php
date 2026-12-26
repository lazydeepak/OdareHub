<?php
declare(strict_types=1);

/**
 * Database-free source-contract probe for Coverage-to-created-plan
 * continuity: after an authorized recovery Draft creation via
 * POST /u/coverage/draft-plan, the actual persisted plan identity is
 * handed to the next coverage render via server-side session and linked
 * to the exact-plan production context (existing admission-scoped
 * production_plan_id filter). No database is contacted; runtime route
 * qualification remains pending the consolidated Owner authorization
 * (probe_coverage_draft_route_database.php S1b prepared, unexecuted).
 */

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};
$read = static function (string $path) use ($root): string {
    $file = $root . '/' . $path;
    return is_file($file) ? (string)file_get_contents($file) : '';
};

$routes = $read('apps/Shell/routes.php');
$check(str_contains($routes, '$coverageDraftId = \\Apps\\Manufacturing\\Controllers\\ProductionPlansController::createCoverageDraft(['), 'route captures builder-returned persisted draft id');
$check(str_contains($routes, "\$_SESSION['operator_coverage_created_plan_id'] = \$coverageDraftId;"), 'route stores persisted identity server-side in session');
$check(str_contains($routes, 'if ($coverageDraftId > 0)'), 'session handoff only on successful creation (no link on failure)');

$view = $read('apps/Manufacturing/Views/operator/coverage.php');
$check(str_contains($view, "\$_SESSION['operator_coverage_created_plan_id'] ?? 0"), 'view reads server-side created plan id');
$check(str_contains($view, "unset(\$_SESSION['operator_coverage_created_plan_id']"), 'view consumes handoff exactly once');
$check(str_contains($view, '/production?production_plan_id=<?php echo $cvgCreatedPlanId; ?>'), 'continuity link targets exact-plan production context');
$check(str_contains($view, "operator.coverage.view_created_plan"), 'continuity link is localized');
$check(!str_contains($view, "\$_GET['production_plan_id']"), 'view does not trust client-supplied plan identity for the continuity link');

foreach (['en', 'ja', 'ne'] as $lang) {
    $locale = $read("apps/Manufacturing/Resources/lang/{$lang}.php");
    $check(str_contains($locale, "'operator.coverage.view_created_plan'"), 'lang ' . $lang . ' defines view_created_plan');
}

$controller = $read('apps/Manufacturing/Controllers/ProductionPlansController.php');
$check(str_contains($controller, "header('Location: /production-plans/edit?id=' . \$draftId);"), 'administrative createDraft redirect preserved');

echo sprintf("Coverage continuity contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
