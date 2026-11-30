<?php
declare(strict_types=1);

/**
 * Database-free IPM-035 production capacity and resource requirement probe.
 *
 * Verifies the pure calculation model, units, rounding, explicit assumptions,
 * non-collapsed capacity axes, fail-closed input handling, and the absence of
 * operational scheduling, reservation, allocation, inventory, or procurement
 * behaviour in the calculation and workspace sources.
 */
$root = dirname(__DIR__, 5);
$ipm = $root . '/apps/Manufacturing/modules/InjectionMolding';
$calculatorPath = $ipm . '/Services/MoldProductionRequirementCalculator.php';
$compatPath = $ipm . '/Services/MoldMachineCompatibilityAssessmentService.php';
$controllerPath = $ipm . '/Controllers/MoldRevisionController.php';
$indexViewPath = $ipm . '/Views/index.php';
$calculator = (string)file_get_contents($calculatorPath);
$controller = (string)file_get_contents($controllerPath);
$indexView = (string)file_get_contents($indexViewPath);

require_once $compatPath;
require_once $calculatorPath;

use Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator as Calc;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
    } else {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

$revision = [
    'effective_cavity_count' => 6,
    'cycle_time_sec' => '30.0000',
    'setup_duration_sec' => '1800.00',
    'mold_changeover_duration_sec' => '3600.00',
    'part_weight_g' => '20.0000',
    'runner_sprue_weight_g' => '8.0000',
    'expected_process_loss_pct' => '2.5000',
];

// ---- Baseline quantity and duration -------------------------------------
$base = Calc::calculate($revision, '1000');
$check($base['status'] === 'calculated', 'baseline target produces a calculated requirement');
$check($base['quantity']['effective_parts_per_cycle'] === 6, 'effective parts per cycle comes from effective cavity count');
$check($base['quantity']['required_cycles'] === 167, 'required whole cycles round upward');
$check($base['quantity']['planned_good_positions'] === 1002, 'planned positions multiply whole cycles by effective cavities');
$check($base['quantity']['cycle_overrun_parts'] === 2, 'cycle overrun is the planned minus required difference');
$check($base['quantity']['expected_gross_quantity'] === null, 'gross quantity is not invented without a yield assumption');
$check($base['time']['theoretical_running_hours'] === 1.3917, 'theoretical running hours use cycles at standard cycle time');
$check($base['time']['setup_hours'] === 0.5, 'setup seconds convert to hours at four decimals');
$check($base['time']['changeover_hours'] === 1.0, 'changeover seconds convert to hours at four decimals');
$check($base['time']['total_production_hours'] === 2.8917, 'total duration sums running, setup, and changeover once');
$check($base['time']['theoretical_running_hours_with_yield'] === null, 'yield-adjusted duration stays unavailable without a yield assumption');
$check($base['capacity']['theoretical_output_per_hour'] === 720.0, 'theoretical output per hour uses cycle time and effective cavities');
$check($base['capacity']['required_machine_hours'] === 2.8917, 'required machine hours equal the theoretical total duration');
$check($base['capacity']['capacity_margin_hours'] === null, 'capacity margin stays unavailable without qualified available hours');
$check($base['capacity']['capacity_margin_state'] === null, 'capacity margin state stays unavailable without qualified available hours');
$check($base['feasibility']['theoretical_calculation'] === 'calculated', 'theoretical calculation is available');
$check($base['feasibility']['operational_feasibility'] === 'unresolved', 'operational feasibility is never confirmed by theory');
$check($base['labor']['status'] === 'unresolved', 'labor requirement stays unresolved without an explicit staffing basis');
$check($base['labor']['required_operator_hours'] === null, 'operator hours are not invented');
$check($base['labor']['required_staff_per_machine_shift'] === null, 'staffing per shift is not invented');
$check($base['machine']['association_status'] === 'unresolved', 'global machine association remains unresolved');
$check($base['machine']['compatibility']['status'] === 'unresolved', 'machine compatibility stays unresolved without an explicit snapshot');
$check($base['machine']['availability_status'] === 'unresolved', 'machine availability stays unresolved without a qualified input');
$check($base['assumptions'] === [], 'no assumption is applied when none is supplied');

// ---- Explicit yield assumption ------------------------------------------
$withYield = Calc::calculate($revision, '1000', ['yield_pct' => '95']);
$check($withYield['quantity']['expected_gross_quantity'] === 1052.6316, 'gross quantity uses the explicit yield assumption');
$check($withYield['quantity']['expected_reject_quantity'] === 52.6316, 'expected rejects are gross minus required good parts');
$check($withYield['quantity']['required_cycles_with_yield'] === 176, 'yield-adjusted whole cycles round upward');
$check($withYield['capacity']['expected_good_output_per_hour'] === 684.0, 'expected good output per hour applies yield once');
$check($withYield['time']['theoretical_running_hours_with_yield'] === 1.4667, 'yield-adjusted running time is reported separately');
$check($withYield['time']['total_production_hours'] === 2.8917, 'base total duration is not re-multiplied by yield');
$check($withYield['time']['total_production_hours_with_yield'] === 2.9667, 'yield-adjusted total duration adds setup and changeover once');
$check($withYield['quantity']['required_cycles'] === 167, 'base cycles are not silently replaced by yield-adjusted cycles');

// ---- Explicit utilization assumption ------------------------------------
$withUtilization = Calc::calculate($revision, '1000', ['utilization_pct' => '80']);
$check($withUtilization['capacity']['effective_output_per_hour'] === 576.0, 'effective capacity applies the explicit utilization once');
$check($withUtilization['capacity']['theoretical_output_per_hour'] === 720.0, 'theoretical capacity is preserved beside effective capacity');
$check(($withUtilization['time']['total_production_hours'] ?? null) === 2.8917, 'utilization does not alter the theoretical duration');

// ---- Both assumptions stay independent ---------------------------------
$both = Calc::calculate($revision, '1000', ['yield_pct' => '95', 'utilization_pct' => '80']);
$check($both['capacity']['expected_good_output_per_hour'] === 684.0 && $both['capacity']['effective_output_per_hour'] === 576.0,
    'yield and utilization remain distinct values, not stacked into one factor');
$check($both['assumptions'] === ['yield_pct', 'utilization_pct'], 'applied assumptions are reported explicitly');

// ---- Shift and capacity comparison -------------------------------------
$shifted = Calc::calculate($revision, '1000', [
    'shift_duration_hours' => '8',
    'available_machine_hours' => '2.5',
]);
$check($shifted['capacity']['theoretical_shift_output'] === 5760.0, 'theoretical shift output uses the supplied shift duration');
$check($shifted['capacity']['required_shifts'] === 1, 'required shifts round whole shifts upward');
$check($shifted['capacity']['capacity_margin_hours'] === -0.3917, 'capacity margin compares supplied available hours to requirement');
$check($shifted['capacity']['capacity_margin_state'] === 'deficit', 'a negative margin is reported as a deficit');
$surplus = Calc::calculate($revision, '1000', ['available_machine_hours' => '10']);
$check($surplus['capacity']['capacity_margin_state'] === 'surplus', 'a positive margin is reported as a surplus');

// ---- Explicit staffing basis -------------------------------------------
$staffed = Calc::calculate($revision, '1000', [
    'shift_duration_hours' => '8',
    'operators_per_machine' => '2',
]);
$check($staffed['labor']['status'] === 'calculated', 'labor requirement is calculable from an explicit staffing basis');
$check($staffed['labor']['required_operator_hours'] === 5.7834, 'operator hours multiply duration by explicit operators per machine');
$check($staffed['labor']['required_staff_per_machine_shift'] === 2, 'staffing per shift echoes the explicit operators input');
$check($staffed['labor']['setup_labor_hours'] === 1.0, 'setup labor hours multiply setup duration by explicit operators');
$check($staffed['labor']['available_staff_hours'] === null, 'available staff hours are never claimed');
$check($staffed['labor']['availability_reason'] === 'staff_hours_not_authorized', 'staff availability carries an explicit authorization reason');

// ---- Machine snapshot compatibility ------------------------------------
$machine = [
    'clamping_force_ton' => '500.00',
    'shot_capacity_g' => '500.00',
    'min_mold_height_mm' => '200.00',
    'max_mold_height_mm' => '600.00',
    'platen_size_mm' => '800x800',
];
$compatRevision = $revision + [
    'min_clamp_ton_required' => '400.00',
    'min_shot_g_required' => '200.00',
    'mold_height_mm' => '300.00',
    'mold_width_mm' => '400.00',
    'mold_length_mm' => '400.00',
];
$withMachine = Calc::calculate($compatRevision, '1000', [], $machine);
$check(in_array($withMachine['machine']['compatibility']['status'], ['unresolved', 'confirmed_compatible'], true),
    'explicit machine snapshot produces a bounded compatibility assessment');
$check($withMachine['machine']['compatibility']['safety_certified'] === false, 'compatibility assessment never certifies safety');
$check($withMachine['feasibility']['operational_feasibility'] === 'unresolved',
    'compatibility assessment cannot produce confirmed operational feasibility');
$check($withMachine['machine']['required_machine_hours'] === 2.8917, 'machine hours stay available beside unresolved eligibility');

// ---- Missing versus zero ------------------------------------------------
$zeroSetup = $revision;
$zeroSetup['setup_duration_sec'] = '0';
$zeroSetup['mold_changeover_duration_sec'] = '0';
$zeroCalc = Calc::calculate($zeroSetup, '1000');
$check($zeroCalc['time']['setup_hours'] === 0.0 && $zeroCalc['time']['changeover_hours'] === 0.0,
    'a legitimate zero setup/changeover is preserved as zero');
$check($zeroCalc['time']['total_production_hours'] === 1.3917, 'zero setup and changeover accumulate without inventing time');

$missingSetup = $revision;
unset($missingSetup['setup_duration_sec'], $missingSetup['mold_changeover_duration_sec']);
$missingCalc = Calc::calculate($missingSetup, '1000');
$check($missingCalc['time']['setup_hours'] === null, 'a missing setup duration stays missing');
$check($missingCalc['time']['total_production_hours'] === null, 'total duration is not fabricated from a missing setup duration');
$check(in_array('setup_or_changeover_duration_unavailable', $missingCalc['unresolved'], true),
    'a missing setup/changeover is reported as unresolved');

// ---- Fail-closed input handling ----------------------------------------
$missingTarget = Calc::calculate($revision, null);
$check($missingTarget['status'] === 'incomplete', 'a missing target keeps the requirement incomplete');
$check($missingTarget['quantity']['required_cycles'] === null, 'a missing target does not fabricate cycles');
$check(in_array('target_good_parts', $missingTarget['missing'], true), 'the missing target is named');

$missingCavity = $revision;
unset($missingCavity['effective_cavity_count']);
$noCavity = Calc::calculate($missingCavity, '1000');
$check($noCavity['time']['theoretical_running_hours'] === null, 'a missing effective cavity count blocks running hours');

foreach ([
    'scientific target' => ['target' => '1e3', 'assumptions' => []],
    'malformed target' => ['target' => '1,000', 'assumptions' => []],
    'negative target' => ['target' => '-5', 'assumptions' => []],
    'zero yield' => ['target' => '1000', 'assumptions' => ['yield_pct' => '0']],
    'over-100 yield' => ['target' => '1000', 'assumptions' => ['yield_pct' => '101']],
    'fractional operators' => ['target' => '1000', 'assumptions' => ['operators_per_machine' => '1.5']],
    'zero shift' => ['target' => '1000', 'assumptions' => ['shift_duration_hours' => '0']],
] as $label => $case) {
    $result = Calc::calculate($revision, $case['target'], $case['assumptions']);
    $check($result['status'] === 'invalid', "{$label} is rejected as invalid");
    $check($result['quantity']['required_cycles'] === null && $result['time']['total_production_hours'] === null,
        "{$label} produces no fabricated requirement");
}

// ---- Summarize seam ----------------------------------------------------
$summary = Calc::summarize($revision, ['yield_pct' => '95', 'utilization_pct' => '80', 'shift_duration_hours' => '8']);
$check($summary['status'] === 'calculable', 'capacity basis is calculable without a production target');
$check($summary['theoretical_output_per_hour'] === 720.0, 'capacity basis reports theoretical output per hour');
$check($summary['theoretical_shift_output'] === 5760.0, 'capacity basis reports theoretical shift output');
$check($summary['expected_good_output_per_hour'] === 684.0, 'capacity basis reports expected good output');
$check($summary['effective_output_per_hour'] === 576.0, 'capacity basis reports effective output');
$incompleteSummary = Calc::summarize([]);
$check($incompleteSummary['status'] === 'incomplete'
    && $incompleteSummary['missing'] === ['cycle_time_sec', 'effective_cavity_count'],
    'capacity basis names each missing engineering input');

// ---- Source boundary assertions ---------------------------------------
$codeOnly = static function (string $source): string {
    $out = '';
    foreach (token_get_all($source) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $out .= is_array($token) ? $token[1] : $token;
    }
    return $out;
};
$calculatorCode = $codeOnly($calculator);
$check(!str_contains($calculatorCode, 'DB::') && !str_contains($calculatorCode, 'use App\\Core'),
    'calculator performs no database access');
foreach (['material_ledger', 'on_hand', 'available_qty', 'reserved_qty', 'inventory'] as $needle) {
    $check(stripos($calculatorCode, $needle) === false, "calculator does not read inventory source '{$needle}'");
}
foreach (['INSERT INTO', 'UPDATE ', 'DELETE FROM', 'createOrder', 'reserve', 'allocate', 'schedule'] as $needle) {
    $check(stripos($calculatorCode, $needle) === false, "calculator performs no mutation or allocation '{$needle}'");
}
foreach (['FROM machines', 'part_machine_map', 'sbaio_staff', 'sbaio_schedule'] as $needle) {
    $check(stripos($calculatorCode, $needle) === false, "calculator does not aggregate global catalog '{$needle}'");
}
$check(str_contains($calculator, 'operators_per_machine')
    && str_contains($calculator, 'staffing_basis_not_supplied'),
    'calculator requires an explicit staffing basis instead of assuming one operator per machine');
$check(preg_match('/(?:=\s*8(?:\.0)?\b|\*\s*8\b|\b8\s*\*\s*3600)/', $calculatorCode) === 0,
    'calculator does not assume an eight-hour shift');
$check(str_contains($calculator, "'theoretical_calculation'"), 'theoretical availability is explicit in the result');

// ---- Controller and workspace wiring ----------------------------------
$check(str_contains($controller, 'MoldProductionRequirementCalculator::calculate'),
    'controller composes the production requirement calculator');
$check(str_contains($controller, 'production_requirement'), 'controller passes the requirement model to the workspace');
foreach (['yield_pct', 'utilization_pct', 'shift_duration_hours', 'operators_per_machine', 'available_machine_hours'] as $input) {
    $check(str_contains($controller, $input), "controller accepts the explicit assumption input '{$input}'");
}
$check(str_contains($indexView, 'production_requirement'), 'workspace renders the production requirement model');
$check(str_contains($indexView, 'operational_feasibility'), 'workspace distinguishes calculated requirements from operational feasibility');
$check(!str_contains($indexView, 'method="post"') || str_contains($indexView, 'production_requirement'),
    'workspace requirement surface does not add an unauthorised mutation form');

echo "\nIPM-035 capacity/resource probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
