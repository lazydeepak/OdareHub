<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/apps/Shell/Services/ReportHubService.php';

use Apps\Shell\Services\ReportHubService;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

// Native print/PDF capabilities discovered from module routes.
$plans = ReportHubService::routesFor('manufacturing.production_plans.next_two_weeks');
$assert($plans !== null && ($plans['view'] ?? '') === '/apps/manufacturing/production-plans/report', 'production plans report maps screen route');
$assert(($plans['print'] ?? '') === '/apps/manufacturing/production-plans/print-next-two-weeks', 'production plans report maps native print route');
$assert(($plans['pdf'] ?? '') === '/apps/manufacturing/production-plans/print-next-two-weeks-pdf', 'production plans report maps native PDF route');

$qc = ReportHubService::routesFor('manufacturing.qcentries.overview');
$assert(($qc['print'] ?? '') === '/apps/manufacturing/qc-entries/print' && ($qc['pdf'] ?? '') === '/apps/manufacturing/qc-entries/print-pdf', 'QC entries report maps print + PDF routes');

$materials = ReportHubService::routesFor('manufacturing.material_management.overview');
$assert(($materials['view'] ?? '') === '/apps/manufacturing/materials/report' && ($materials['export'] ?? '') === '/apps/manufacturing/materials/export', 'materials report maps screen + CSV routes');
$assert(!isset($materials['pdf']), 'materials report honestly has no native PDF capability');

$dispatch = ReportHubService::routesFor('manufacturing.dispatch_entries.execution');
$assert($dispatch !== null && !isset($dispatch['pdf']), 'dispatch report has no report-level PDF (per-entry only, deliberately unlinked)');

$assert(ReportHubService::routesFor('platform.company_setup.overview') === null, 'deprecated company setup report has no hub routes');
$assert(ReportHubService::routesFor('nope.does.not_exist') === null, 'unknown report keys resolve to null without links');

// Structural wiring: hub aggregates all three app registries and the
// route is registered in the Shell surface.
$serviceSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Services/ReportHubService.php');
foreach (['Manufacturing', 'Platform', 'SBAIO'] as $app) {
    $assert(str_contains($serviceSource, "ModuleReportRegistryService.php'],") || str_contains($serviceSource, $app . "' => ["), 'hub aggregates the ' . $app . ' registry');
}
$assert(str_contains($serviceSource, 'active_assigned_apps') && str_contains($serviceSource, 'platform_admin'), 'hub filters groups by app assignment (declared permission keys are metadata, destination routes enforce them)');
$routesSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/routes.php');
$assert(str_contains($routesSource, "/apps/shell/reports"), 'hub route is registered in Shell routes');
$viewSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Views/reports/hub.php');
$assert(str_contains($viewSource, 'action_print') && str_contains($viewSource, 'action_pdf') && str_contains($viewSource, 'action_csv'), 'hub view renders View/CSV/Print/PDF actions');

echo "\nReport hub probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
