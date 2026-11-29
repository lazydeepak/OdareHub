<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

/**
 * Pure IPM-033 engineering calculations.
 *
 * These calculations describe theoretical engineering output only. They do
 * not model utilization, downtime, availability, safety, machine approval,
 * operational yield, scheduling, allocation, or execution authorization.
 */
final class MoldProcessConfigurationCalculator
{
    /**
     * @param array<string,mixed> $revision
     * @return array{
     *   status:string,
     *   missing:array<int,string>,
     *   theoretical_output_per_hour:float|null,
     *   material_inputs_available:bool,
     *   assumptions:array<int,string>
     * }
     */
    public static function summarize(array $revision): array
    {
        $missing = [];
        $cavity = self::positive($revision['effective_cavity_count'] ?? null);
        $cycle = self::positive($revision['cycle_time_sec'] ?? null);

        if ($cavity === null) {
            $missing[] = 'effective_cavity_count';
        }
        if ($cycle === null) {
            $missing[] = 'cycle_time_sec';
        }

        $partWeight = self::positive($revision['part_weight_g'] ?? null);
        $runnerWeight = self::nonNegative($revision['runner_sprue_weight_g'] ?? null);
        $loss = self::nonNegative($revision['expected_process_loss_pct'] ?? null);
        $materialAvailable = $partWeight !== null && $runnerWeight !== null && $loss !== null;

        $output = ($cavity !== null && $cycle !== null)
            ? round((3600.0 / $cycle) * $cavity, 4)
            : null;

        return [
            'status' => $missing === [] ? 'calculable' : 'incomplete',
            'missing' => $missing,
            'theoretical_output_per_hour' => $output,
            'material_inputs_available' => $materialAvailable,
            'assumptions' => [
                'uses_effective_cavity_count',
                'uses_standard_cycle_time',
                'excludes_utilization_downtime_and_machine_availability',
                'expected_process_loss_is_an_explicit_allowance',
            ],
        ];
    }

    /**
     * @param array<string,mixed> $revision
     * @return array{
     *   status:string,
     *   duration_hours:float|null,
     *   target_good_parts:float|null,
     *   theoretical_output:float|null,
     *   required_cycles:int|null,
     *   gross_material_kg:float|null,
     *   reasons:array<int,string>
     * }
     */
    public static function calculate(
        array $revision,
        mixed $durationHours = null,
        mixed $targetGoodParts = null
    ): array {
        $summary = self::summarize($revision);
        $cavity = self::positive($revision['effective_cavity_count'] ?? null);
        $cycle = self::positive($revision['cycle_time_sec'] ?? null);
        $hours = self::positive($durationHours);
        $target = self::positive($targetGoodParts);
        $reasons = [];

        $theoreticalOutput = null;
        if ($hours !== null && $summary['theoretical_output_per_hour'] !== null) {
            $theoreticalOutput = round($summary['theoretical_output_per_hour'] * $hours, 4);
        } elseif ($durationHours !== null && $durationHours !== '') {
            $reasons[] = 'duration_hours_unavailable';
        }

        $requiredCycles = null;
        if ($target !== null && $cavity !== null) {
            $requiredCycles = (int)ceil($target / $cavity);
        } elseif ($targetGoodParts !== null && $targetGoodParts !== '') {
            $reasons[] = 'target_good_parts_unavailable';
        }

        $grossMaterial = null;
        $partWeight = self::positive($revision['part_weight_g'] ?? null);
        $runnerWeight = self::nonNegative($revision['runner_sprue_weight_g'] ?? null);
        $loss = self::nonNegative($revision['expected_process_loss_pct'] ?? null);
        if ($requiredCycles !== null && $cavity !== null
            && $partWeight !== null && $runnerWeight !== null && $loss !== null
        ) {
            $shotWeight = ($partWeight * $cavity) + $runnerWeight;
            $grossMaterial = round(
                ($requiredCycles * $shotWeight * (1.0 + ($loss / 100.0))) / 1000.0,
                4
            );
        } elseif ($target !== null) {
            $reasons[] = 'material_inputs_unavailable';
        }

        $status = $reasons === [] && ($theoreticalOutput !== null || $requiredCycles !== null)
            ? 'calculated'
            : ($summary['status'] === 'calculable' ? 'awaiting_inputs' : 'incomplete');

        return [
            'status' => $status,
            'duration_hours' => $hours,
            'target_good_parts' => $target,
            'theoretical_output' => $theoreticalOutput,
            'required_cycles' => $requiredCycles,
            'gross_material_kg' => $grossMaterial,
            'reasons' => array_values(array_unique(array_merge($summary['missing'], $reasons))),
        ];
    }

    private static function positive(mixed $value): ?float
    {
        $number = self::number($value);
        return $number !== null && $number > 0 ? $number : null;
    }

    private static function nonNegative(mixed $value): ?float
    {
        $number = self::number($value);
        return $number !== null && $number >= 0 ? $number : null;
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
