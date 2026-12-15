<?php
declare(strict_types=1);

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionEntries\Services\ProductionEntryMonitoringService;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReportingService;
use Plugins\ProductionEntries\Services\ProductionEntrySubmissionIdentityService;

$root = dirname(__DIR__, 5);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once dirname(__DIR__) . '/Services/ProductionEntrySubmissionIdentityService.php';
require_once dirname(__DIR__) . '/Services/ProductionEntryMonitoringService.php';
require_once dirname(__DIR__) . '/Services/ProductionEntryPlanReportingService.php';

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$label}\n");
    }
};
$throws = static function (callable $callable): bool {
    try {
        $callable();
        return false;
    } catch (Throwable) {
        return true;
    }
};

$identity = ProductionEntrySubmissionIdentityService::normalize('ipm-client-001:retry');
$assert($identity === 'ipm-client-001:retry', 'submission identity preserves bounded token');
$assert($throws(static fn() => ProductionEntrySubmissionIdentityService::normalize('')), 'blank identity rejected');
$assert($throws(static fn() => ProductionEntrySubmissionIdentityService::normalize('bad identity')), 'whitespace identity rejected');
$assert($throws(static fn() => ProductionEntrySubmissionIdentityService::normalize(['array'])), 'non-scalar identity rejected');

$data = [
    'production_plan_id' => 9001,
    'organization_id' => 42,
    'product_id' => 501,
    'machine_id' => 11,
    'production_date' => '2026-12-02',
    'shift' => 'Day',
    'produced_qty' => '10.00',
    'rejected_qty' => '1.00',
    'status' => 'Draft',
    'notes' => 'first',
];
$reference = [
    'production_plan_id' => 9001,
    'organization_id' => 42,
    'planned_machine_id' => 11,
    'planned_qty_snapshot' => '120.50',
    'ipm_mold_id' => 301,
    'ipm_mold_revision_id' => 701,
    'ipm_mold_revision_no' => 4,
    'ipm_contract_version' => 'ipm-036-v1',
];
$fingerprint = ProductionEntrySubmissionIdentityService::fingerprint($data, $reference);
$assert(strlen($fingerprint) === 64, 'fingerprint is SHA-256 sized');
$assert($fingerprint === ProductionEntrySubmissionIdentityService::fingerprint($data, $reference), 'fingerprint is deterministic');
$assert($fingerprint !== ProductionEntrySubmissionIdentityService::fingerprint(array_merge($data, ['notes' => 'changed']), $reference), 'different payload conflicts by fingerprint');

$context = new OrganizationMembershipContext(7, 42, 'probe-ipm038');
$assert($context->organizationId() === 42, 'monitoring accepts opaque organization context contract');
$posted = ProductionEntryPlanReportingService::summarizePosted(['id' => 9001], [
    ['production_plan_id' => 9001, 'status' => 'Draft', 'produced_qty' => '10.00', 'good_qty' => '10.00', 'rejected_qty' => '0.00'],
    ['production_plan_id' => 9001, 'status' => 'Open', 'produced_qty' => '20.00', 'good_qty' => '20.00', 'rejected_qty' => '0.00'],
    ['production_plan_id' => 9001, 'status' => 'Posted', 'produced_qty' => '10.25', 'good_qty' => '9.05', 'rejected_qty' => '1.20'],
]);
$assert($posted['entry_count'] === 1, 'official achievement excludes Draft and Open rows');
$assert($posted['good_qty'] === '9.05' && $posted['rejected_qty'] === '1.20', 'official achievement preserves decimal quantities');
$assert($posted['state'] === 'posted', 'complete Posted achievement is explicit');
$incompletePosted = ProductionEntryPlanReportingService::summarizePosted(['id' => 9001], [
    ['production_plan_id' => 9001, 'status' => 'Posted', 'produced_qty' => '10.00', 'good_qty' => null, 'rejected_qty' => '0.00'],
]);
$assert($incompletePosted['state'] === 'incomplete_posted_quantities' && $incompletePosted['good_qty'] === null, 'incomplete Posted achievement is not converted to zero');
$combinedPosted = ProductionEntryPlanReportingService::summarizePosted(['id' => 9001], [
    ['production_plan_id' => 9001, 'status' => 'Posted', 'produced_qty' => '1.10', 'good_qty' => '1.00', 'rejected_qty' => '0.10'],
    ['production_plan_id' => 9001, 'status' => 'Posted', 'produced_qty' => '2.30', 'good_qty' => '2.20', 'rejected_qty' => '0.10'],
]);
$assert($combinedPosted['good_qty'] === '3.20' && $combinedPosted['rejected_qty'] === '0.20', 'posted aggregation uses exact decimal cents');

$identitySource = (string)file_get_contents(dirname(__DIR__) . '/Services/ProductionEntrySubmissionIdentityService.php');
$monitoringSource = (string)file_get_contents(dirname(__DIR__) . '/Services/ProductionEntryMonitoringService.php');
$controllerSource = (string)file_get_contents(dirname(__DIR__) . '/Controllers/ProductionEntriesController.php');
$recordingSource = (string)file_get_contents(dirname(__DIR__) . '/Services/ProductionEntryRecordingService.php');
$migrationSource = (string)file_get_contents(dirname(__DIR__) . '/migrations/003_ipm038_submission_identity.sql');
$reportSource = (string)file_get_contents(dirname(__DIR__) . '/Views/report.php');

$assert(str_contains($identitySource, 'submission_fingerprint'), 'identity service stores server-derived fingerprint');
$assert(str_contains($identitySource, 'FOR UPDATE'), 'replay lookup locks an existing identity row');
$assert(str_contains($identitySource, 'organization_id=? AND submission_identity=?'), 'identity lookup is organization scoped');
$assert(str_contains($monitoringSource, 'pe.organization_id = ?'), 'monitoring query applies organization predicate');
$assert(str_contains($monitoringSource, "pe.production_plan_id IS NOT NULL"), 'monitoring excludes unlinked legacy entries');
$assert(str_contains($monitoringSource, "status='Posted'"), 'official achievement filters Posted records');
$assert(substr_count($monitoringSource, 'THEN NULL') >= 4, 'monitoring preserves incomplete Posted quantities as unavailable');
$assert(str_contains($monitoringSource, 'nullableDecimalText'), 'monitoring keeps database decimals as bounded text');
$assert(str_contains($monitoringSource, 'legacy_scope_unavailable'), 'monitoring discloses unavailable legacy scope');
$assert(str_contains($recordingSource, 'ProductionEntrySubmissionIdentityService::resolveReplay'), 'create path handles replay (recording service)');
$assert(str_contains($recordingSource, 'isDuplicateSubmissionError'), 'create path handles unique-key concurrency race (recording service)');
$assert(str_contains($controllerSource, 'submission_identity'), 'linked insert carries submission identity');
$assert(substr_count($controllerSource, 'submission_fingerprint') >= 2, 'submission fingerprint is preserved outside mutable entry fields');
$assert(str_contains($controllerSource, 'pe.production_plan_id IS NULL'), 'entry list excludes linked rows without organization context');
$assert(str_contains($migrationSource, 'ADD COLUMN submission_identity VARCHAR(128) NULL'), 'identity is nullable for legacy rows');
$assert(str_contains($migrationSource, 'ADD COLUMN submission_fingerprint CHAR(64) NULL'), 'fingerprint is nullable for legacy rows');
$assert(str_contains($migrationSource, 'UNIQUE KEY uq_pe_organization_submission'), 'identity is unique within organization');
$assert(!preg_match('/\b(UPDATE|DELETE)\b/i', $migrationSource), 'identity migration does not backfill or delete history');
$assert(str_contains($reportSource, 'monitoring_organization_required'), 'report denies missing organization context');
$assert(str_contains($reportSource, 'targets_title'), 'report renders organization-scoped targets');
$queueSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/QueueBoardService.php');
$assert(str_contains($queueSource, "production_plan_id IS NULL OR status = 'Posted'"), 'IPM queue achievement excludes non-Posted linked entries');
$assert(str_contains($queueSource, 'incomplete_entry_count'), 'IPM queue carries incomplete Posted disclosure');
$assert(str_contains($queueSource, 'THEN NULL ELSE COALESCE(pe_agg.good_qty'), 'IPM queue does not coerce incomplete good quantity to zero');
$assert(str_contains($reportSource, 'monitoring_incomplete_value'), 'report renders an explicit incomplete quantity state');
$assert(str_contains($queueSource, 'pp.mold_revision_id IS NULL'), 'queue excludes IPM plans without organization context');

echo "IPM-038 ProductionEntries contract: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
