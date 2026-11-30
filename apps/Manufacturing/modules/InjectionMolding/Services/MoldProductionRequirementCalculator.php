<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

require_once __DIR__ . '/MoldMachineCompatibilityAssessmentService.php';

/**
 * Pure IPM-035 production capacity and resource requirement calculations.
 *
 * This calculator is deterministic and side-effect free. It reads no database,
 * consults no inventory, allocates no machine, assigns no staff, and creates no
 * planning record. It consumes an authoritative released mold revision plus
 * explicitly supplied planning assumptions.
 *
 * Capacity axes are kept separate and are never collapsed into one number:
 * theoretical engineering capacity, effective capacity under explicit
 * utilization, expected good output under explicit yield, required machine
 * hours, required labor hours, and operational feasibility (which always
 * remains unresolved here).
 *
 * Deliberate exclusions: no OEE, no downtime model, no availability model, no
 * efficiency stacking, no default shift length, no default setup/changeover, no
 * operator-per-machine assumption, and no yield or utilization assumption.
 */
final class MoldProductionRequirementCalculator
{
    private const HOURS_SCALE = 4;
    private const QUANTITY_SCALE = 4;

    private const ASSUMPTION_INPUTS = [
        'yield_pct',
        'utilization_pct',
        'shift_duration_hours',
        'operators_per_machine',
        'available_machine_hours',
    ];

    /**
     * Engineering capacity basis that does not depend on a production target.
     *
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $assumptions
     * @return array<string,mixed>
     */
    public static function summarize(array $revision, array $assumptions = []): array
    {
        $cycleSec = self::positiveNumber($revision['cycle_time_sec'] ?? null);
        $cavity = self::positiveInteger($revision['effective_cavity_count'] ?? null);
        $shiftHours = self::positiveNumber($assumptions['shift_duration_hours'] ?? null);
        $utilization = self::percentage($assumptions['utilization_pct'] ?? null);
        $yield = self::percentage($assumptions['yield_pct'] ?? null);

        $missing = [];
        if ($cycleSec === null) {
            $missing[] = 'cycle_time_sec';
        }
        if ($cavity === null) {
            $missing[] = 'effective_cavity_count';
        }

        $perHour = ($cycleSec !== null && $cavity !== null)
            ? round((3600.0 / $cycleSec) * $cavity, self::HOURS_SCALE)
            : null;

        return [
            'status' => $missing === [] ? 'calculable' : 'incomplete',
            'missing' => $missing,
            'standard_cycle_time_sec' => $cycleSec,
            'effective_parts_per_cycle' => $cavity,
            'theoretical_output_per_hour' => $perHour,
            'theoretical_shift_output' => ($perHour !== null && $shiftHours !== null)
                ? round($perHour * $shiftHours, self::QUANTITY_SCALE)
                : null,
            'expected_good_output_per_hour' => ($perHour !== null && $yield !== null)
                ? round($perHour * ($yield / 100.0), self::QUANTITY_SCALE)
                : null,
            'effective_output_per_hour' => ($perHour !== null && $utilization !== null)
                ? round($perHour * ($utilization / 100.0), self::QUANTITY_SCALE)
                : null,
            'assumptions' => self::assumptionsApplied([
                'yield_pct' => $yield,
                'utilization_pct' => $utilization,
                'shift_duration_hours' => $shiftHours,
            ]),
        ];
    }

    /**
     * Full production requirement model for an explicit good-part target.
     *
     * @param array<string,mixed> $revision Released revision row or snapshot.
     * @param mixed $targetGoodParts Explicit good-part production target.
     * @param array<string,mixed> $assumptions Explicit planning assumptions only.
     * @param array<string,mixed>|null $machineSnapshot Optional explicit machine
     *        engineering snapshot. Never read from the global machine catalog.
     * @return array<string,mixed>
     */
    public static function calculate(
        array $revision,
        mixed $targetGoodParts,
        array $assumptions = [],
        ?array $machineSnapshot = null
    ): array {
        $invalid = [];
        $missing = [];
        $unresolved = [];

        $cycleSec = self::positiveNumber($revision['cycle_time_sec'] ?? null);
        $cavity = self::positiveInteger($revision['effective_cavity_count'] ?? null);
        $setupSec = self::nonNegativeNumber($revision['setup_duration_sec'] ?? null);
        $changeoverSec = self::nonNegativeNumber($revision['mold_changeover_duration_sec'] ?? null);
        $target = self::positiveNumber($targetGoodParts);

        if ($cycleSec === null) {
            $missing[] = 'cycle_time_sec';
        }
        if ($cavity === null) {
            $missing[] = 'effective_cavity_count';
        }
        if ($target === null) {
            $missing[] = 'target_good_parts';
        }
        if (self::rejectsPositive($revision['cycle_time_sec'] ?? null)) {
            $invalid[] = 'cycle_time_sec_invalid';
        }
        if (self::rejectsPositiveInteger($revision['effective_cavity_count'] ?? null)) {
            $invalid[] = 'effective_cavity_count_invalid';
        }
        foreach (['setup_duration_sec', 'mold_changeover_duration_sec'] as $field) {
            if (self::rejectsNonNegative($revision[$field] ?? null)) {
                $invalid[] = $field . '_invalid';
            }
        }
        if (self::rejectsPositive($targetGoodParts)) {
            $invalid[] = 'target_good_parts_invalid';
        }

        $yieldPct = self::percentage($assumptions['yield_pct'] ?? null);
        $utilizationPct = self::percentage($assumptions['utilization_pct'] ?? null);
        $shiftHours = self::positiveNumber($assumptions['shift_duration_hours'] ?? null);
        $operatorsPerMachine = self::positiveInteger($assumptions['operators_per_machine'] ?? null);
        $availableMachineHours = self::nonNegativeNumber($assumptions['available_machine_hours'] ?? null);

        foreach (['yield_pct', 'utilization_pct'] as $field) {
            if (self::rejectsPercentage($assumptions[$field] ?? null)) {
                $invalid[] = $field . '_invalid';
            }
        }
        if (self::rejectsPositive($assumptions['shift_duration_hours'] ?? null)) {
            $invalid[] = 'shift_duration_hours_invalid';
        }
        if (self::rejectsPositiveInteger($assumptions['operators_per_machine'] ?? null)) {
            $invalid[] = 'operators_per_machine_invalid';
        }
        if (self::rejectsNonNegative($assumptions['available_machine_hours'] ?? null)) {
            $invalid[] = 'available_machine_hours_invalid';
        }
        if ($machineSnapshot !== null && !self::looksLikeMachineSnapshot($machineSnapshot)) {
            $invalid[] = 'machine_snapshot_invalid';
        }

        if ($invalid !== []) {
            return self::invalidResult($invalid);
        }

        // ---- Quantity requirement -------------------------------------------
        $requiredCycles = ($target !== null && $cavity !== null)
            ? (int)ceil($target / $cavity)
            : null;
        $plannedPositions = ($requiredCycles !== null && $cavity !== null)
            ? (int)($requiredCycles * $cavity)
            : null;
        $cycleOverrun = ($plannedPositions !== null && $target !== null)
            ? (int)round($plannedPositions - $target)
            : null;
        $cyclesWithYield = ($target !== null && $cavity !== null && $yieldPct !== null)
            ? (int)ceil($target / ($cavity * ($yieldPct / 100.0)))
            : null;
        $expectedGrossQuantity = ($target !== null && $yieldPct !== null)
            ? round($target / ($yieldPct / 100.0), self::QUANTITY_SCALE)
            : null;
        $expectedRejectQuantity = ($expectedGrossQuantity !== null && $target !== null)
            ? round($expectedGrossQuantity - $target, self::QUANTITY_SCALE)
            : null;

        // ---- Time requirement -----------------------------------------------
        $runningHours = ($requiredCycles !== null && $cycleSec !== null)
            ? round(($requiredCycles * $cycleSec) / 3600.0, self::HOURS_SCALE)
            : null;
        $setupHours = $setupSec !== null ? round($setupSec / 3600.0, self::HOURS_SCALE) : null;
        $changeoverHours = $changeoverSec !== null
            ? round($changeoverSec / 3600.0, self::HOURS_SCALE)
            : null;
        $totalHours = null;
        if ($runningHours !== null && $setupHours !== null && $changeoverHours !== null) {
            $totalHours = round($runningHours + $setupHours + $changeoverHours, self::HOURS_SCALE);
        } else {
            $unresolved[] = 'setup_or_changeover_duration_unavailable';
        }

        // Yield-adjusted run time is reported separately so the yield factor is
        // never applied twice to the same duration.
        $runningHoursWithYield = ($cyclesWithYield !== null && $cycleSec !== null)
            ? round(($cyclesWithYield * $cycleSec) / 3600.0, self::HOURS_SCALE)
            : null;
        $totalHoursWithYield = ($runningHoursWithYield !== null
            && $setupHours !== null
            && $changeoverHours !== null)
            ? round($runningHoursWithYield + $setupHours + $changeoverHours, self::HOURS_SCALE)
            : null;

        // ---- Capacity --------------------------------------------------------
        $perHour = ($cycleSec !== null && $cavity !== null)
            ? round((3600.0 / $cycleSec) * $cavity, self::HOURS_SCALE)
            : null;
        $shiftOutput = ($perHour !== null && $shiftHours !== null)
            ? round($perHour * $shiftHours, self::QUANTITY_SCALE)
            : null;
        $goodOutputPerHour = ($perHour !== null && $yieldPct !== null)
            ? round($perHour * ($yieldPct / 100.0), self::QUANTITY_SCALE)
            : null;
        $effectivePerHour = ($perHour !== null && $utilizationPct !== null)
            ? round($perHour * ($utilizationPct / 100.0), self::QUANTITY_SCALE)
            : null;
        $requiredShifts = ($totalHours !== null && $shiftHours !== null)
            ? (int)ceil($totalHours / $shiftHours)
            : null;
        $marginHours = ($availableMachineHours !== null && $totalHours !== null)
            ? round($availableMachineHours - $totalHours, self::HOURS_SCALE)
            : null;
        $marginState = null;
        if ($marginHours !== null) {
            $marginState = $marginHours > 0 ? 'surplus' : ($marginHours < 0 ? 'deficit' : 'balanced');
        }

        foreach ([
            'yield_pct' => 'yield_assumption_not_supplied',
            'utilization_pct' => 'utilization_assumption_not_supplied',
            'shift_duration_hours' => 'shift_duration_not_supplied',
        ] as $key => $reason) {
            if (($assumptions[$key] ?? null) === null || ($assumptions[$key] ?? null) === '') {
                $unresolved[] = $reason;
            }
        }

        // ---- Machine resource ------------------------------------------------
        $compatibility = $machineSnapshot !== null
            ? MoldMachineCompatibilityAssessmentService::assess($revision, $machineSnapshot)
            : [
                'status' => 'unresolved',
                'reasons' => ['machine_engineering_snapshot_not_supplied'],
                'checks' => [],
                'safety_certified' => false,
            ];
        $unresolved[] = 'machine_catalog_not_organization_scoped';
        if ($compatibility['status'] !== 'confirmed_compatible') {
            $unresolved[] = 'machine_engineering_eligibility_unresolved';
        }

        // ---- Labor resource --------------------------------------------------
        $laborUnresolved = [];
        if ($operatorsPerMachine === null) {
            $laborUnresolved[] = 'staffing_basis_not_supplied';
        }
        if ($shiftHours === null) {
            $laborUnresolved[] = 'shift_duration_not_supplied';
        }
        if ($totalHours === null) {
            $laborUnresolved[] = 'total_duration_unavailable';
        }
        $requiredOperatorHours = ($laborUnresolved === [] && $totalHours !== null
            && $operatorsPerMachine !== null)
            ? round($totalHours * $operatorsPerMachine, self::HOURS_SCALE)
            : null;
        $setupLaborHours = ($operatorsPerMachine !== null && $setupHours !== null)
            ? round($setupHours * $operatorsPerMachine, self::HOURS_SCALE)
            : null;

        // ---- Feasibility -----------------------------------------------------
        $theoretical = ($requiredCycles !== null && $runningHours !== null) ? 'calculated' : 'incomplete';
        $operationalReasons = array_values(array_unique(array_merge(
            ['material_stock_availability_unresolved'],
            ['operational_availability_not_modelled'],
            $laborUnresolved === [] ? [] : ['staff_availability_unresolved']
        )));

        return [
            'status' => $theoretical === 'calculated' ? 'calculated' : 'incomplete',
            'missing' => array_values(array_unique($missing)),
            'invalid' => [],
            'unresolved' => array_values(array_unique($unresolved)),
            'assumptions' => self::assumptionsApplied([
                'yield_pct' => $yieldPct,
                'utilization_pct' => $utilizationPct,
                'shift_duration_hours' => $shiftHours,
                'operators_per_machine' => $operatorsPerMachine,
                'available_machine_hours' => $availableMachineHours,
            ]),
            'quantity' => [
                'required_good_parts' => $target,
                'effective_parts_per_cycle' => $cavity,
                'required_cycles' => $requiredCycles,
                'planned_good_positions' => $plannedPositions,
                'cycle_overrun_parts' => $cycleOverrun,
                'required_cycles_with_yield' => $cyclesWithYield,
                'expected_gross_quantity' => $expectedGrossQuantity,
                'expected_reject_quantity' => $expectedRejectQuantity,
            ],
            'time' => [
                'standard_cycle_time_sec' => $cycleSec,
                'theoretical_running_hours' => $runningHours,
                'setup_hours' => $setupHours,
                'changeover_hours' => $changeoverHours,
                'total_production_hours' => $totalHours,
                'theoretical_running_hours_with_yield' => $runningHoursWithYield,
                'total_production_hours_with_yield' => $totalHoursWithYield,
            ],
            'capacity' => [
                'theoretical_output_per_hour' => $perHour,
                'theoretical_shift_output' => $shiftOutput,
                'expected_good_output_per_hour' => $goodOutputPerHour,
                'effective_output_per_hour' => $effectivePerHour,
                'required_machine_hours' => $totalHours,
                'required_shifts' => $requiredShifts,
                'capacity_margin_hours' => $marginHours,
                'capacity_margin_state' => $marginState,
            ],
            'machine' => [
                'required_machine_hours' => $totalHours,
                'association_status' => 'unresolved',
                'association_reason' => 'machine_catalog_not_organization_scoped',
                'compatibility' => $compatibility,
                'availability_status' => $availableMachineHours !== null
                    ? 'qualified_input'
                    : 'unresolved',
                'available_machine_hours' => $availableMachineHours,
            ],
            'labor' => [
                'status' => $laborUnresolved === [] ? 'calculated' : 'unresolved',
                'reasons' => $laborUnresolved,
                'required_operator_hours' => $requiredOperatorHours,
                'required_staff_per_machine_shift' => $operatorsPerMachine,
                'setup_labor_hours' => $setupLaborHours,
                'available_staff_hours' => null,
                'availability_reason' => 'staff_hours_not_authorized',
            ],
            'feasibility' => [
                'theoretical_calculation' => $theoretical,
                'operational_feasibility' => 'unresolved',
                'operational_reasons' => $operationalReasons,
            ],
        ];
    }

    /**
     * @param array<string,mixed> $applied
     * @return array<int,string>
     */
    private static function assumptionsApplied(array $applied): array
    {
        $keys = [];
        foreach (self::ASSUMPTION_INPUTS as $key) {
            if (array_key_exists($key, $applied) && $applied[$key] !== null) {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    /**
     * @param array<int,string> $invalid
     * @return array<string,mixed>
     */
    private static function invalidResult(array $invalid): array
    {
        return [
            'status' => 'invalid',
            'missing' => [],
            'invalid' => array_values(array_unique($invalid)),
            'unresolved' => [],
            'assumptions' => [],
            'quantity' => [
                'required_good_parts' => null,
                'effective_parts_per_cycle' => null,
                'required_cycles' => null,
                'planned_good_positions' => null,
                'cycle_overrun_parts' => null,
                'required_cycles_with_yield' => null,
                'expected_gross_quantity' => null,
                'expected_reject_quantity' => null,
            ],
            'time' => [
                'standard_cycle_time_sec' => null,
                'theoretical_running_hours' => null,
                'setup_hours' => null,
                'changeover_hours' => null,
                'total_production_hours' => null,
                'theoretical_running_hours_with_yield' => null,
                'total_production_hours_with_yield' => null,
            ],
            'capacity' => [
                'theoretical_output_per_hour' => null,
                'theoretical_shift_output' => null,
                'expected_good_output_per_hour' => null,
                'effective_output_per_hour' => null,
                'required_machine_hours' => null,
                'required_shifts' => null,
                'capacity_margin_hours' => null,
                'capacity_margin_state' => null,
            ],
            'machine' => [
                'required_machine_hours' => null,
                'association_status' => 'unresolved',
                'association_reason' => 'invalid_input',
                'compatibility' => [
                    'status' => 'unresolved',
                    'reasons' => ['invalid_input'],
                    'checks' => [],
                    'safety_certified' => false,
                ],
                'availability_status' => 'unresolved',
                'available_machine_hours' => null,
            ],
            'labor' => [
                'status' => 'unresolved',
                'reasons' => ['invalid_input'],
                'required_operator_hours' => null,
                'required_staff_per_machine_shift' => null,
                'setup_labor_hours' => null,
                'available_staff_hours' => null,
                'availability_reason' => 'staff_hours_not_authorized',
            ],
            'feasibility' => [
                'theoretical_calculation' => 'invalid',
                'operational_feasibility' => 'unresolved',
                'operational_reasons' => ['invalid_input'],
            ],
        ];
    }

    /**
     * @param array<string,mixed> $snapshot
     */
    private static function looksLikeMachineSnapshot(array $snapshot): bool
    {
        foreach (['clamping_force_ton', 'shot_capacity_g', 'min_mold_height_mm',
            'max_mold_height_mm', 'platen_size_mm'] as $key) {
            if (array_key_exists($key, $snapshot)) {
                return true;
            }
        }
        return false;
    }

    /**
     * A value is rejected only when it was actually supplied and is not a
     * strictly positive decimal. Absent values remain "missing", not invalid.
     */
    private static function rejectsPositive(mixed $value): bool
    {
        return $value !== null && $value !== '' && self::positiveNumber($value) === null;
    }

    private static function rejectsNonNegative(mixed $value): bool
    {
        return $value !== null && $value !== '' && self::nonNegativeNumber($value) === null;
    }

    private static function rejectsPositiveInteger(mixed $value): bool
    {
        return $value !== null && $value !== '' && self::positiveInteger($value) === null;
    }

    private static function rejectsPercentage(mixed $value): bool
    {
        return $value !== null && $value !== '' && self::percentage($value) === null;
    }

    private static function positiveNumber(mixed $value): ?float
    {
        $number = self::number($value);
        return $number !== null && $number > 0 ? $number : null;
    }

    private static function nonNegativeNumber(mixed $value): ?float
    {
        $number = self::number($value);
        return $number !== null && $number >= 0 ? $number : null;
    }

    private static function positiveInteger(mixed $value): ?int
    {
        $number = self::number($value);
        if ($number === null || $number <= 0 || abs($number - round($number)) > 1e-9) {
            return null;
        }
        return (int)round($number);
    }

    /**
     * Percentage strictly greater than zero and at most one hundred.
     */
    private static function percentage(mixed $value): ?float
    {
        $number = self::number($value);
        if ($number === null || $number <= 0 || $number > 100) {
            return null;
        }
        return $number;
    }

    private static function number(mixed $value): ?float
    {
        if ($value === null || $value === '' || is_bool($value)
            || (!is_string($value) && !is_int($value) && !is_float($value))
        ) {
            return null;
        }
        $raw = trim((string)$value);
        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $raw) !== 1) {
            return null;
        }
        $number = (float)$raw;
        return is_finite($number) ? $number : null;
    }
}
