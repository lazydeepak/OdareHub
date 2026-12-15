<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-HOSP-OPERATIONAL-CONTINUITY-01.
 *
 * Asserts the exact-reservation continuity contracts in source: strict
 * lookup identity preserved, allowlisted reservation projection
 * (no note/rate/contact fields), exact room/housekeeping reads without
 * board scans, read-only bounded folio evidence (no folio creation on
 * GET, query-boundary preview, posted-only total contract preserved),
 * shared action-form rendering gated by hospitality.manage, confined
 * post-action continuation derived server-side for charge voids, and
 * search-to-lookup navigation. No database is contacted; authenticated
 * rendering remains deferred qualification.
 */

$root = dirname(__DIR__, 3);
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

$adapter = (string)file_get_contents($root . '/apps/Hospitality/Services/OperatorLayerAdapters/HospitalityBoardAdapter.php');
$continuityStart = strpos($adapter, 'function continuityForReservation');
$continuityEnd = strpos($adapter, 'function summary', $continuityStart === false ? 0 : $continuityStart);
$continuity = ($continuityStart !== false && $continuityEnd !== false && $continuityEnd > $continuityStart)
    ? substr($adapter, $continuityStart, $continuityEnd - $continuityStart)
    : '';
$check($continuity !== '', 'adapter exposes reservation continuity projection');
$check(!str_contains($continuity, "'note'") && !str_contains($continuity, "'rate'") && !str_contains($continuity, 'email')
    && !str_contains($continuity, 'phone'),
    'continuity projection excludes note, rate, and contact fields');
$check(str_contains($continuity, 'RoomsService::findById') && str_contains($continuity, 'HousekeepingService::forRoom'),
    'room and housekeeping evidence resolve through exact owner reads');
$check(!str_contains($continuity, '::board()'),
    'continuity never scans the broad housekeeping board for one room');
$check(str_contains($continuity, "'state' => 'absent'") && str_contains($continuity, 'cleaning_predates_checkout'),
    'missing housekeeping record stays absent and stale cleaning is flagged descriptively');
$check(str_contains($continuity, 'FrontDeskService::folioForReservation') && !str_contains($continuity, 'ensureFolio'),
    'folio display is read-only and never creates a folio on GET');
$check(str_contains($continuity, 'listCharges((int)$folioRow[\'id\'], 51)'),
    'charge preview is bounded at the query boundary with truncation detection');
$check(str_contains($continuity, 'FrontDeskService::openTotal'),
    'posted folio total reuses the existing posted-only contract');

$frontDesk = (string)file_get_contents($root . '/apps/Hospitality/Services/FrontDeskService.php');
$check(str_contains($frontDesk, 'function folioForReservation') && str_contains($frontDesk, 'function reservationIdForCharge'),
    'front desk exposes read-only folio and charge-identity lookups');
$listStart = strpos($frontDesk, 'function listCharges');
$listSegment = $listStart === false ? '' : substr($frontDesk, $listStart, 900);
$check(str_contains($listSegment, 'int $limit = 0') && str_contains($listSegment, "' LIMIT '"),
    'bounded charge read preserves the existing unbounded default contract');
$check(str_contains($frontDesk, 'hk.hk_status AS room_hk_status'),
    'arrivals board carries assigned-room housekeeping evidence');

$actions = (string)file_get_contents($root . '/apps/Hospitality/Controllers/OperatorActions.php');
$check(str_contains($actions, 'function continuationPath') && str_contains($actions, '?reservation_ref='),
    'post-action redirects preserve the exact reservation in the confined workspace');
$check(str_contains($actions, 'reservationIdForCharge($chargeId)'),
    'charge-void continuation derives reservation identity server-side from the persisted charge');
$check(substr_count($actions, 'continuationPath($username') >= 5,
    'check-in, checkout, cancel, no-show, and charge-add all preserve exact context');

$view = (string)file_get_contents($root . '/apps/Hospitality/Views/operator/hospitality.php');
$check(str_contains($view, '$renderReservationActions'),
    'lookup actions reuse the shared reservation action rendering');
$check(str_contains($view, "continuity['folio']") && str_contains($view, 'folio_posted_total'),
    'lookup card renders bounded local folio evidence with posted-only total labeling');
$check(str_contains($view, '\'reservation_ref\' => (int)($searchRow[\'id\'] ?? 0)'),
    'search results link into the exact lookup preserving search context');
$check(str_contains($view, 'room_hk_status'),
    'arrivals rows display assigned-room housekeeping evidence');
$check(!str_contains($view, 'ensureFolio'),
    'operator view never creates folios');

$keys = [
    'hospitality.operator.continuity.room_title', 'hospitality.operator.continuity.room_inconsistent',
    'hospitality.operator.continuity.room_unavailable', 'hospitality.operator.continuity.hk_status',
    'hospitality.operator.continuity.hk_none', 'hospitality.operator.continuity.hk_unavailable',
    'hospitality.operator.continuity.cleaning_predates_checkout', 'hospitality.operator.continuity.folio_title',
    'hospitality.operator.continuity.folio_none', 'hospitality.operator.continuity.folio_unavailable',
    'hospitality.operator.continuity.folio_posted_total', 'hospitality.operator.continuity.folio_truncated',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Hospitality/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($keys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' continuity locale defines every label');
}

// --- Closeout corrections (OH-HOSP-HOUSEKEEPING-CONTINUITY-01) ---
$reservationsController = (string)file_get_contents($root . '/apps/Hospitality/Controllers/ReservationsController.php');
$check(str_contains($reservationsController, "FrontDeskService::checkout("),
    'administrative checked_out transitions route through the authoritative folio-closing checkout');
$projectionStart = strpos($adapter, 'function operatorReservationProjection');
$projectionSegment = $projectionStart === false ? '' : substr($adapter, $projectionStart, 1100);
$check($projectionSegment !== '' && !str_contains($projectionSegment, "'note'") && !str_contains($projectionSegment, "'rate'")
    && !str_contains($projectionSegment, "'guest_id'") && !str_contains($projectionSegment, "'email'"),
    'lookup payload is minimized to the operator-facing allowlist');
$summaryStart = strpos($adapter, 'function summary');
$summarySegment = $summaryStart === false ? '' : substr($adapter, $summaryStart, 2600);
$check(str_contains($summarySegment, 'folioSummariesForReservations(') && !str_contains($summarySegment, 'FrontDeskService::folioSummaries()'),
    'operator summary retrieves folio detail only for displayed stays');
$check(str_contains($summarySegment, 'openFolioTotalForCheckedIn()') && str_contains($summarySegment, "'folio_evidence_available'"),
    'folio KPI total is complete-aggregate and failure-distinguishable');
$check(str_contains($view, "continuity['room']['room_status']"),
    'lookup presentation displays assigned-room status');

echo sprintf("Reservation continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
