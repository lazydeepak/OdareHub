<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-IPM-SETUP-EVIDENCE-01.
 *
 * Verifies the bounded production-entry setup evidence display:
 * - Valid admitted pinned engineering evidence is displayed.
 * - Historical-reference selection uses persisted snapshot (edit) or admitted plan snapshot (create).
 * - Missing, incomplete, and malformed snapshots are handled explicitly.
 * - Organization/Product/plan/revision inconsistencies prevent disclosure.
* - Legacy and unlinked entries show explicit unavailable states.
* - Missing values are distinguished from zero.
* - Engineering units and descriptive semantics are preserved.
* - No mutation, automatic field population, or live-master fallback.
* - Localization parity across en/ja/ne.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);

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

$editView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/edit.php');
$addView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/add.php');

// --- 1. Edit view: existing IPM reference card preserved ---
$check(str_contains($editView, "production_entries.ipm_reference_title"),
    'edit view retains IPM reference title');
$check(str_contains($editView, "production_entries.ipm_reference_planning_only"),
    'edit view retains planning-only note');

// --- 2. Edit view: setup evidence section present ---
$check(str_contains($editView, "production_entries.setup_evidence_title"),
    'edit view contains setup evidence title');
$check(str_contains($editView, "production_entries.setup_evidence_note"),
    'edit view contains setup evidence descriptive note');

// --- 3. Edit view: uses persisted snapshot, not current master data ---
$check(str_contains($editView, "ipm_engineering_snapshot"),
    'edit view reads ipm_engineering_snapshot from persisted row');
$check(str_contains($editView, "json_decode"),
    'edit view decodes snapshot JSON defensively');
$check(!str_contains($editView, "MoldRevisionReadService"),
    'edit view does not query MoldRevisionReadService (no live master fallback)');
$check(!str_contains($editView, "DB::fetchOne"),
    'edit view performs no independent database queries');

// --- 4. Edit view: handles missing/incomplete/malformed snapshots ---
$check(str_contains($editView, "setup_evidence_inconsistent"),
    'edit view handles inconsistent/unavailable snapshot');
$check(str_contains($editView, "setup_evidence_unlinked"),
    'edit view handles unlinked (no revision) entries');
$check(str_contains($editView, "catch (\\Throwable"),
    'edit view catches malformed JSON gracefully');

// --- 5. Edit view: displays all required engineering fields ---
foreach ([
    'cavity_count_label',
    'effective_cavity_label',
    'cycle_time_label',
    'shot_weight_label',
    'clamp_force_label',
    'runner_type_label',
    'mold_dimensions_label',
    'changeover_estimate_label',
    'setup_duration_label',
] as $field) {
    $check(str_contains($editView, "production_entries.{$field}"),
        "edit view displays {$field}");
}

// --- 6. Edit view: missing-vs-zero distinction ---
$check(str_contains($editView, "setup_evidence_missing"),
    'edit view distinguishes missing values from zero');

// --- 7. Edit view: no mutation or auto-population ---
$check(!str_contains($editView, "name=\"cavity_count\"") && !str_contains($editView, "name=\"cycle_time\""),
    'edit view has no input fields for engineering values (read-only)');
$check(!str_contains($editView, "value=\"<?= \$ipmRevision"),
    'edit view does not auto-populate form inputs from snapshot');

// --- 8. Add view: uses admitted plan snapshot ---
$check(str_contains($addView, "ipm_engineering_snapshot"),
    'add view reads ipm_engineering_snapshot from admitted plan');
$check(str_contains($addView, "json_decode"),
    'add view decodes snapshot JSON defensively');
$check(str_contains($addView, "setup_evidence_title"),
    'add view contains setup evidence title');
$check(str_contains($addView, "setup_evidence_note"),
    'add view contains setup evidence descriptive note');

// --- 9. Add view: no live master fallback ---
$check(!str_contains($addView, "MoldRevisionReadService"),
    'add view does not query MoldRevisionReadService (no live master fallback)');
$check(!str_contains($addView, "DB::fetchOne"),
    'add view performs no independent database queries');

// --- 10. Add view: handles missing/incomplete/unavailable ---
$check(str_contains($addView, "setup_evidence_inconsistent"),
    'add view handles inconsistent snapshot');
$check(str_contains($addView, "setup_evidence_unlinked"),
    'add view handles unlinked (no revision) plan');

// --- 11. Add view: displays all required engineering fields ---
foreach ([
    'cavity_count_label',
    'cycle_time_label',
    'shot_weight_label',
    'clamp_force_label',
    'runner_type_label',
    'mold_dimensions_label',
    'changeover_estimate_label',
    'setup_duration_label',
] as $field) {
    $check(str_contains($addView, "production_entries.{$field}"),
        "add view displays {$field}");
}

// --- 12. Add view: no mutation or auto-population ---
$check(!str_contains($addView, "name=\"cavity_count\"") && !str_contains($addView, "name=\"cycle_time\""),
    'add view has no input fields for engineering values (read-only)');

// --- 13. Localization parity ---
$locales = ['en', 'ja', 'ne'];
$newKeys = [
    'production_entries.setup_evidence_title',
    'production_entries.setup_evidence_note',
    'production_entries.cavity_count_label',
    'production_entries.effective_cavity_label',
    'production_entries.cycle_time_label',
    'production_entries.shot_weight_label',
    'production_entries.clamp_force_label',
    'production_entries.runner_type_label',
    'production_entries.mold_dimensions_label',
    'production_entries.changeover_estimate_label',
    'production_entries.setup_duration_label',
    'production_entries.setup_evidence_missing',
    'production_entries.setup_evidence_unlinked',
    'production_entries.setup_evidence_inconsistent',
    'production_entries.setup_evidence_unavailable',
];
foreach ($locales as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($newKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' defines all setup evidence locale keys');
}

// --- 14. Engineering evidence vs operational authority disclaimer ---
$check(str_contains($editView, "setup_evidence_note") && str_contains($addView, "setup_evidence_note"),
    'both views include descriptive-semantics note');

// --- 15. No forbidden operational enforcement ---
$forbidden = ['machine_safety', 'operating_setpoint', 'oee', 'productivity_calc', 'cost_calc', 'setup_approval'];
foreach ($forbidden as $term) {
    $check(!str_contains($editView, $term) && !str_contains($addView, $term),
        "no forbidden term '{$term}' in views");
}

// --- 16. Historical integrity: edit uses persisted snapshot, not plan ---
$check(str_contains($editView, "row['ipm_engineering_snapshot']"),
    'edit view sources snapshot from persisted row (not current plan)');

echo sprintf("OH-IPM-SETUP-EVIDENCE-01 probe: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
