<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-HANDOFF-CONTINUITY-01.
 *
 * Exercises the actual pure tracking-state derivation, then asserts the
 * read-only exact-record seam (no schema initialization, no sync, no
 * actor-identifying fields), the confined projection admission gates
 * (ops.handoff.view / dispatch_entries.leader.view / QC evidence),
 * exact-linked dispatch qualification with QC-link stripping, and the
 * descriptive confined disclosure. No database is contacted;
 * authenticated rendering remains deferred qualification. The confined
 * shift-handoff notes experience is unchanged by this assignment.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/app/Core/PackageManager.php';
require_once $root . '/apps/Manufacturing/Services/HandoffBoardService.php';

use Apps\Manufacturing\Services\HandoffBoardService;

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

// --- Pure tracking-state derivation (actual function) ---
$check(HandoffBoardService::trackingStateForRow(['ready_since' => '2026-12-15 09:00:00']) === 'ready',
    'ready_since only derives ready tracking state');
$check(HandoffBoardService::trackingStateForRow(['ready_since' => '2026-12-15 09:00:00', 'blocked_since' => '2026-12-15 10:00:00']) === 'blocked',
    'blocked takes precedence over ready in stored evidence');
$check(HandoffBoardService::trackingStateForRow(['ready_since' => '2026-12-15 09:00:00', 'blocked_since' => '2026-12-15 10:00:00', 'released_since' => '2026-12-15 11:00:00']) === 'released',
    'released takes precedence over blocked and ready in stored evidence');
$check(HandoffBoardService::trackingStateForRow([]) === 'entered',
    'row without timestamps derives entered tracking state');
$check(HandoffBoardService::trackingStateForRow(['released_since' => '', 'blocked_since' => null, 'ready_since' => '  ']) === 'entered',
    'blank timestamps never fabricate a stronger tracking state');

// --- Read-only exact seam contracts ---
$boardSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/HandoffBoardService.php');
$seamStart = strpos($boardSource, 'function exactTracking');
$seamEnd = strpos($boardSource, 'public static function assignOwner', $seamStart === false ? 0 : $seamStart);
$seam = ($seamStart !== false && $seamEnd !== false && $seamEnd > $seamStart)
    ? substr($boardSource, $seamStart, $seamEnd - $seamStart)
    : '';
$check(str_contains($seam, 'FROM handoff_tracking') && str_contains($seam, 'entity_type = ? AND entity_id = ? AND stage = ?'),
    'exact seam reads one persisted tracking row by exact entity and stage');
$check(!str_contains($seam, 'ensureTrackingTable') && !str_contains($seam, 'ensureSchema'),
    'exact seam never initializes tracking schema on the confined read path');
$check(!str_contains($seam, 'owner_display') && !str_contains($seam, 'notes'),
    'exact seam never selects actor-identifying or free-text fields');
$check(str_contains($seam, 'evaluateSla'),
    'exact seam reuses the established board SLA policy');

// --- Confined projection admission contracts ---
$productionSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php');
$check(str_contains($productionSource, "AclPolicy::can('ops.handoff.view'"),
    'tracking disclosure requires the established handoff visibility authority');
$check(str_contains($productionSource, "canAny(['dispatch_entries.leader.view']"),
    'dispatch evidence requires the established dispatch visibility authority');
$check(str_contains($productionSource, "'production_entry', \$handoffEntryId, 'production_to_qc'"),
    'production handoff uses the exact admitted entry and established stage');
$check(str_contains($productionSource, "'qc_entry',") && str_contains($productionSource, "'qc_to_dispatch'"),
    'QC handoff uses admitted exact-linked inspections and the established stage');
$check(str_contains($productionSource, 'unavailable_under_authorization'),
    'denied handoff evidence is distinguished from unavailable evidence');
$check(str_contains($productionSource, "'state' => 'unavailable'"),
    'failed handoff retrieval is an explicit unavailable state, never an empty success');

$dispatchStart = strpos($productionSource, 'function exactDispatchEvidence');
$dispatchSegment = $dispatchStart === false ? '' : substr($productionSource, $dispatchStart, 3600);
$check(str_contains($dispatchSegment, 'd.product_id = ?') && str_contains($dispatchSegment, 'd.production_entry_id = ?'),
    'dispatch qualification requires Product parity and exact production linkage');
$check(str_contains($dispatchSegment, 'd.qc_entry_id IN ('),
    'dispatch qualification by QC requires an admitted exact QC identity');
$check(str_contains($dispatchSegment, "\$row['qc_entry_id'] = null"),
    'non-admitted QC linkage is stripped instead of presented as exact');
$check(!str_contains($dispatchSegment, 'ensureTrackingTable') && !str_contains($dispatchSegment, 'INSERT') && !str_contains($dispatchSegment, 'UPDATE'),
    'dispatch evidence read performs no writes');

// --- View contracts ---
$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$handoffStart = strpos($view, 'entryHandoff');
$handoffSegment = $handoffStart === false ? '' : substr($view, $handoffStart, 5200);
$check(str_contains($handoffSegment, 'operator.production.handoff.title'),
    'handoff evidence renders in a compact disclosure in the evidence cell');
$check(str_contains($handoffSegment, 'operator.production.handoff.note'),
    'disclosure states tracking evidence does not prove posting, approval, release, or dispatch');
$check(!str_contains($handoffSegment, '<form'),
    'handoff disclosure introduces no mutation form');
$check(!str_contains($handoffSegment, 'href="/apps/') && !str_contains($handoffSegment, "href='/apps/") && !str_contains($handoffSegment, '/ops/'),
    'handoff disclosure contains no administrative escape links');
$check(str_contains($handoffSegment, 'owner_explicit'),
    'responsibility presentation distinguishes assigned from stage-default owners without identities');

// --- Locale resources ---
$handoffKeys = [
    'operator.production.handoff.title',
    'operator.production.handoff.note',
    'operator.production.handoff.unavailable',
    'operator.production.handoff.unavailable_authorization',
    'operator.production.handoff.stage_production_qc',
    'operator.production.handoff.stage_qc_dispatch',
    'operator.production.handoff.stage_dispatch_completion',
    'operator.production.handoff.state.ready',
    'operator.production.handoff.state.blocked',
    'operator.production.handoff.state.released',
    'operator.production.handoff.state.entered',
    'operator.production.handoff.assigned',
    'operator.production.handoff.implied',
    'operator.production.handoff.sla_warning',
    'operator.production.handoff.sla_breach',
    'operator.production.handoff.dispatch',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Shell/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($handoffKeys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' handoff locale defines every disclosure label');
}

echo sprintf("Handoff continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
