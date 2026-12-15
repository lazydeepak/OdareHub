<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-ORG-SELECTION-01.
 *
 * Behaviorally exercises strict organization-input parsing and the
 * shared absent-selection decision, and asserts the source contracts
 * for the overview-report selector, the legacy-preserving index
 * selector, and organization-context continuity in navigation links.
 * No database is contacted; browser acceptance remains deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryShiftReportService.php';

use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\ProductionEntries\Services\ProductionEntryShiftReportService as ShiftReport;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

// --- Strict organization input (actual parser) ---
foreach ([null, '', '0', 0] as $absentRaw) {
    $parsed = OrganizationSelectionInput::parse($absentRaw);
    $check(OrganizationSelectionInput::allowsLegacyBranch($parsed) && OrganizationSelectionInput::selectedId($parsed) === null,
        'absent selection (' . var_export($absentRaw, true) . ') reaches only the legacy branch');
}
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse('5')) === 5,
    'canonical positive selection is accepted');
foreach (['007', 'abc', '-1', '5.0', [], 1.5] as $invalidRaw) {
    $parsed = OrganizationSelectionInput::parse($invalidRaw);
    $check(OrganizationSelectionInput::isInvalid($parsed) && !OrganizationSelectionInput::allowsLegacyBranch($parsed),
        'malformed selection (' . var_export($invalidRaw, true) . ') never reaches the legacy branch');
}

// --- Absent-selection decision (actual service logic) ---
$check(ShiftReport::absentSelectionDecision('ok', [5]) === ['action' => 'selected', 'organization_id' => 5],
    'exactly one eligible organization auto-selects');
$check(ShiftReport::absentSelectionDecision('ok', [1, 2])['action'] === 'required',
    'multiple eligible organizations require explicit selection');
$check(ShiftReport::absentSelectionDecision('ok', [])['action'] === 'required',
    'no eligible organization requires selection (unavailable state)');
$check(ShiftReport::absentSelectionDecision('malformed', [1])['action'] === 'malformed',
    'malformed membership evidence fails closed');
$check(ShiftReport::absentSelectionDecision('unavailable', [])['action'] === 'unavailable',
    'unavailable membership evidence fails closed');
$check(ShiftReport::eligibleOrganizationIds(['id' => 0]) === ['state' => 'malformed', 'ids' => []],
    'missing authenticated identity fails closed as malformed evidence');

// --- Controller admission wiring ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$indexStart = strpos($controller, 'public static function index(View $view): void');
$indexEnd = $indexStart === false ? false : strpos($controller, 'public static function addForm(View $view): void', $indexStart);
$indexSegment = ($indexStart === false || $indexEnd === false) ? '' : substr($controller, $indexStart, $indexEnd - $indexStart);
$reportStart = strpos($controller, 'public static function report(View $view): void');
$reportEnd = $reportStart === false ? false : strpos($controller, 'public static function export(): void', $reportStart);
$reportSegment = ($reportStart === false || $reportEnd === false) ? '' : substr($controller, $reportStart, $reportEnd - $reportStart);

$check(str_contains($controller, 'private static function resolveMonitoringAdmission(bool $allowAutoSelect)'),
    'shared monitoring admission helper exists');
$check(str_contains($reportSegment, 'self::resolveMonitoringAdmission(true)'),
    'overview report uses auto-selecting monitoring admission');
$check(str_contains($controller, 'self::resolveMonitoringAdmission($allowAutoSelect)'),
    'shift report admission delegates to the shared helper');
$check(!str_contains($indexSegment, 'absentSelectionDecision'),
    'entries index never auto-selects an organization');
$check(str_contains($indexSegment, "'organization_eligible_ids'") && str_contains($indexSegment, "'organization_requested_id'"),
    'entries index passes selector options and the requested selection');
$check(str_contains($indexSegment, "pe.production_plan_id IS NULL"),
    'index legacy branch (all unlinked entries) is preserved');
$check(str_contains($indexSegment, 'AND 1=0'),
    'index fails closed for invalid or denied explicit selections');
$check(str_contains($reportSegment, "'monitoring_eligible_organization_ids'") && str_contains($reportSegment, "'monitoring_organization_state'"),
    'overview report passes selector options and admission state');

// --- View contracts ---
$reportView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/report.php');
$indexView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/index.php');
$shiftView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/shift_report.php');

$check(str_contains($reportView, '<form method="get" action="/production-entries/report">')
    && str_contains($reportView, 'name="organization_id"')
    && str_contains($reportView, 'name="from"') && str_contains($reportView, 'name="to"'),
    'overview report provides organization and period filter form');
$check(str_contains($reportView, "shift_membership_unavailable"),
    'overview report fails closed on malformed/unavailable membership evidence');
$check(str_contains($indexView, '<select name="organization_id">')
    && str_contains($indexView, 'organization_legacy_label')
    && !str_contains($indexView, 'name="organization_id" value='),
    'entries index replaces manual numeric entry with a legacy-preserving selector');
$check(str_contains($indexView, '(int)($monitoring_organization_id ?? 0) > 0')
    && str_contains($indexView, '/production-entries/export?organization_id='),
    'index export is exposed only with an admitted organization context');
$check(str_contains($reportView, "> 0 ? ('?organization_id='") && str_contains($indexView, "> 0 ? ('?organization_id='"),
    'report and index navigation carry organization context only when admitted');
$check(str_contains($shiftView, "> 0 ? ('?organization_id='"),
    'shift report back-navigation preserves admitted organization context');
foreach (['report' => $reportView, 'index' => $indexView, 'shift' => $shiftView] as $label => $viewSource) {
    $check(!str_contains($viewSource, 'organization_id=0'),
        $label . ' view never generates organization_id=0 links');
}
$check(str_contains($reportView, '/production-entries/export?organization_id='),
    'overview export link carries the admitted organization');
$check(str_contains($indexView, 'production_plan_filter_active') || str_contains($indexView, 'production_plan_filter_state'),
    'exact-plan filter presentation remains on the index');

// --- Localization parity for selection labels ---
$newKeys = [
    'production_entries.organization_legacy_label',
    'production_entries.report_from_label',
    'production_entries.report_to_label',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($newKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-entries locale defines every organization-selection label');
}

echo sprintf("Organization selection: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
