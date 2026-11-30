<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

/**
 * Pure IPM-034 material-requirement calculations.
 *
 * The calculator consumes an already-authorized live material mapping. It does
 * not read databases, infer material identity, use BOM lines as material, or
 * create inventory/procurement movements.
 */
final class MoldMaterialRequirementsCalculator
{
    private const MAX_QUANTITY = 999999999999.9999;

    /**
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $mapping
     * @return array<string,mixed>
     */
    public static function summarize(array $revision, array $mapping): array
    {
        $referencedMappingId = (int)($revision['material_mapping_id'] ?? 0);
        if ($referencedMappingId <= 0) {
            return self::result('unconfigured', [], [], ['material_mapping_unconfigured']);
        }
        if ($mapping === []) {
            return self::result('unavailable', [], [], ['material_mapping_unavailable']);
        }
        if (array_key_exists('eligible', $mapping) && ($mapping['eligible'] ?? false) !== true) {
            return self::result('unavailable', [], [], ['material_mapping_unavailable']);
        }
        $resolvedMappingId = (int)($mapping['id'] ?? 0);
        if ($resolvedMappingId > 0 && $resolvedMappingId !== $referencedMappingId) {
            return self::result('invalid', [], ['material_mapping_identity_mismatch'], ['material_mapping_identity_mismatch']);
        }

        $mode = self::enum($revision['material_loss_mode'] ?? null, ['combined', 'decomposed']);
        $quantity = self::positive($mapping['qty_per_part'] ?? null);
        $unit = self::unit($mapping['uom'] ?? null);
        $cavity = self::positiveInteger($revision['effective_cavity_count'] ?? null);
        $scrap = self::percentage($mapping['scrap_pct'] ?? null);
        $processLoss = self::percentage($revision['expected_process_loss_pct'] ?? null);
        $rejectionRaw = $revision['material_rejection_pct'] ?? null;
        $rejection = self::percentage($rejectionRaw);
        $runner = self::nonNegative($revision['runner_sprue_weight_g'] ?? null);
        $regrind = self::percentage($revision['material_regrind_ratio_pct'] ?? null);
        $missing = [];
        $invalid = [];

        if ($mode === null) {
            $missing[] = 'material_loss_mode';
        }
        if ($quantity === null) {
            $missing[] = 'material_qty_per_part';
        }
        if ($unit === null) {
            $missing[] = 'material_uom';
        }
        if ($cavity === null) {
            $missing[] = 'effective_cavity_count';
        }
        if ($mode === 'decomposed' && $scrap === null) {
            $missing[] = 'material_scrap_pct';
        }
        if ($processLoss === null) {
            $missing[] = 'expected_process_loss_pct';
        }

        if ($mode === 'combined') {
            if ($rejectionRaw !== null && $rejectionRaw !== '') {
                $invalid[] = 'material_rejection_not_allowed_in_combined_mode';
            }
        } elseif ($mode === 'decomposed') {
            if ($rejection === null) {
                $missing[] = 'material_rejection_pct';
            }
            if ($runner === null) {
                $missing[] = 'runner_sprue_weight_g';
            }
            if ($unit !== null && !in_array($unit, ['g', 'kg'], true)) {
                $invalid[] = 'runner_material_unit_incompatible';
            }
        }
        if (($revision['material_regrind_ratio_pct'] ?? null) !== null
            && ($revision['material_regrind_ratio_pct'] ?? null) !== ''
            && $regrind === null) {
            $invalid[] = 'material_regrind_ratio_invalid';
        }

        $status = $invalid !== [] ? 'invalid' : ($missing === [] ? 'ready' : 'incomplete');
        return self::result($status, $missing, $invalid, [], [
            'mode' => $mode,
            'unit' => $unit,
            'mapping_scrap_pct' => $scrap,
            'process_loss_pct' => $processLoss,
            'rejection_pct' => $rejection,
            'regrind_ratio_pct' => $regrind,
        ]);
    }

    /**
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $mapping
     * @return array<string,mixed>
     */
    public static function calculate(array $revision, array $mapping, mixed $targetGoodParts): array
    {
        $summary = self::summarize($revision, $mapping);
        $base = self::result(
            (string)($summary['status'] ?? 'incomplete'),
            (array)($summary['missing'] ?? []),
            (array)($summary['invalid'] ?? []),
            (array)($summary['reasons'] ?? []),
            (array)($summary['inputs'] ?? [])
        );
        if ($base['status'] !== 'ready') {
            return $base;
        }
        if ($targetGoodParts === null || $targetGoodParts === '') {
            $base['status'] = 'awaiting_inputs';
            $base['reasons'][] = 'target_good_parts_unavailable';
            return $base;
        }

        $target = self::positive($targetGoodParts);
        if ($target === null || $target > 1000000000.0) {
            $base['status'] = 'invalid';
            $base['reasons'][] = 'target_good_parts_invalid';
            return $base;
        }

        $cavity = (int)self::positive($revision['effective_cavity_count'] ?? null);
        $cycles = (int)ceil($target / $cavity);
        $positions = $cycles * $cavity;
        $quantity = (float)self::positive($mapping['qty_per_part'] ?? null);
        $net = $positions * $quantity;
        if (!is_finite($net) || $net > self::MAX_QUANTITY) {
            $base['status'] = 'invalid';
            $base['reasons'][] = 'material_quantity_overflow';
            return $base;
        }

        $mode = (string)$base['inputs']['mode'];
        $unit = (string)$base['inputs']['unit'];
        $scrapPct = (float)$base['inputs']['mapping_scrap_pct'];
        $lossPct = (float)$base['inputs']['process_loss_pct'];
        $mappingScrap = 0.0;
        $rejection = 0.0;
        $runner = 0.0;
        $processLoss = 0.0;
        $excluded = [];

        if ($mode === 'combined') {
            $processLoss = $net * $lossPct / 100.0;
            $excluded = [
                'runner_sprue_not_separately_added',
                'mapping_scrap_not_applied',
                'material_rejection_not_applied',
            ];
        } else {
            $mappingScrap = $net * $scrapPct / 100.0;
            $rejection = $net * (float)$base['inputs']['rejection_pct'] / 100.0;
            $runnerGrams = (float)self::nonNegative($revision['runner_sprue_weight_g'] ?? null);
            $runner = $cycles * ($unit === 'kg' ? $runnerGrams / 1000.0 : $runnerGrams);
            $processLoss = ($net + $runner) * $lossPct / 100.0;
        }

        $gross = $net + $mappingScrap + $rejection + $runner + $processLoss;
        if (!is_finite($gross) || $gross > self::MAX_QUANTITY) {
            $base['status'] = 'invalid';
            $base['reasons'][] = 'material_quantity_overflow';
            return $base;
        }

        $regrindPct = $base['inputs']['regrind_ratio_pct'];
        $regrind = null;
        $virgin = null;
        if ($regrindPct !== null) {
            $regrind = $gross * (float)$regrindPct / 100.0;
            $virgin = $gross - $regrind;
        }

        return array_merge($base, [
            'status' => 'calculated',
            'target_good_parts' => self::decimal($target),
            'required_cycles' => $cycles,
            'planned_good_part_positions' => $positions,
            'cycle_overrun_parts' => self::decimal($positions - $target),
            'net_material' => self::decimal($net),
            'mapping_scrap_allowance' => self::decimal($mappingScrap),
            'rejection_allowance' => self::decimal($rejection),
            'runner_sprue_material' => self::decimal($runner),
            'process_loss_allowance' => self::decimal($processLoss),
            'gross_material' => self::decimal($gross),
            'regrind_material' => $regrind === null ? null : self::decimal($regrind),
            'virgin_material' => $virgin === null ? null : self::decimal($virgin),
            'regrind_status' => $regrind === null ? 'unavailable' : 'calculated',
            'excluded_components' => $excluded,
            'rounding' => 'half_up_4_decimal_places',
            'assumptions' => [
                'uses_effective_cavity_count',
                'uses_whole_cycles_and_explicit_cycle_overrun',
                'uses_live_material_mapping_quantity',
                'bom_lines_are_reference_only',
                'regrind_is_a_split_of_gross_not_an_addition',
                'excludes_inventory_procurement_reservation_and_execution',
            ],
        ]);
    }

    /**
     * Compare revision engineering and live master data without reconciling it.
     *
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $mapping
     * @param array<string,mixed> $bomContext
     * @return array<int,array<string,mixed>>
     */
    public static function discrepancies(
        array $revision,
        array $mapping,
        array $bomContext = []
    ): array {
        $issues = [];
        if ($mapping === []) {
            return [[
                'code' => 'material_mapping_unavailable',
                'severity' => 'warning',
                'status' => 'review_required',
            ]];
        }

        $unit = self::unit($mapping['uom'] ?? null);
        $mode = (string)($revision['material_loss_mode'] ?? '');
        $scrap = self::percentage($mapping['scrap_pct'] ?? null);
        if ($mode === 'combined' && $scrap !== null && $scrap > 0.0) {
            $issues[] = [
                'code' => 'mapping_scrap_excluded_in_combined_mode',
                'severity' => 'warning',
                'status' => 'review_required',
                'master_value' => self::decimal($scrap),
                'unit' => '%',
            ];
        }

        $partWeight = self::positive($revision['part_weight_g'] ?? null);
        $mappingQuantity = self::positive($mapping['qty_per_part'] ?? null);
        if ($partWeight === null) {
            $issues[] = [
                'code' => 'part_weight_missing',
                'severity' => 'info',
                'status' => 'not_comparable',
            ];
        } elseif ($unit === null || !in_array($unit, ['g', 'kg'], true) || $mappingQuantity === null) {
            $issues[] = [
                'code' => 'part_weight_mapping_unit_not_comparable',
                'severity' => 'info',
                'status' => 'not_comparable',
            ];
        } else {
            $convertedWeight = $unit === 'kg' ? $partWeight / 1000.0 : $partWeight;
            if (abs($convertedWeight - $mappingQuantity) > 0.0001) {
                $issues[] = [
                    'code' => 'part_weight_mapping_quantity_difference',
                    'severity' => 'warning',
                    'status' => 'review_required',
                    'revision_value' => self::decimal($convertedWeight),
                    'master_value' => self::decimal($mappingQuantity),
                    'unit' => $unit,
                ];
            }
        }

        $bom = is_array($bomContext['bom'] ?? null) ? $bomContext['bom'] : null;
        $lines = is_array($bomContext['lines'] ?? null) ? $bomContext['lines'] : [];
        if ($bom === null) {
            $issues[] = [
                'code' => 'released_bom_unavailable',
                'severity' => 'info',
                'status' => 'not_comparable',
            ];
            return $issues;
        }
        if ($lines === []) {
            $issues[] = [
                'code' => 'released_bom_without_lines',
                'severity' => 'warning',
                'status' => 'review_required',
            ];
            return $issues;
        }
        if (count($lines) > 1) {
            $issues[] = [
                'code' => 'single_material_mapping_multi_line_bom',
                'severity' => 'warning',
                'status' => 'review_required',
                'master_value' => (string)count($lines),
            ];
        }

        $issues[] = [
            'code' => 'bom_material_identity_unverified',
            'severity' => 'warning',
            'status' => 'not_comparable',
        ];
        if (count($lines) === 1) {
            $lineUnit = self::unit($lines[0]['unit'] ?? null);
            $lineQuantity = self::positive($lines[0]['quantity'] ?? null);
            if ($unit === null || $lineUnit === null || $unit !== $lineUnit || $mappingQuantity === null || $lineQuantity === null) {
                $issues[] = [
                    'code' => 'bom_mapping_unit_not_comparable',
                    'severity' => 'info',
                    'status' => 'not_comparable',
                ];
            } elseif (abs($lineQuantity - $mappingQuantity) > 0.0001) {
                $issues[] = [
                    'code' => 'bom_mapping_quantity_difference',
                    'severity' => 'warning',
                    'status' => 'review_required',
                    'revision_value' => self::decimal($mappingQuantity),
                    'master_value' => self::decimal($lineQuantity),
                    'unit' => $unit,
                ];
            }
        }

        return $issues;
    }

    /** @return array<string,mixed> */
    private static function result(
        string $status,
        array $missing,
        array $invalid,
        array $reasons,
        array $inputs = []
    ): array {
        return [
            'status' => $status,
            'mode' => $inputs['mode'] ?? null,
            'unit' => $inputs['unit'] ?? null,
            'missing' => array_values(array_unique($missing)),
            'invalid' => array_values(array_unique($invalid)),
            'reasons' => array_values(array_unique($reasons)),
            'inputs' => $inputs,
            'target_good_parts' => null,
            'required_cycles' => null,
            'planned_good_part_positions' => null,
            'cycle_overrun_parts' => null,
            'net_material' => null,
            'mapping_scrap_allowance' => null,
            'rejection_allowance' => null,
            'runner_sprue_material' => null,
            'process_loss_allowance' => null,
            'gross_material' => null,
            'regrind_material' => null,
            'virgin_material' => null,
            'regrind_status' => 'unavailable',
            'excluded_components' => [],
            'rounding' => 'half_up_4_decimal_places',
            'assumptions' => [
                'bom_lines_are_reference_only',
                'regrind_is_a_split_of_gross_not_an_addition',
                'excludes_inventory_procurement_reservation_and_execution',
            ],
        ];
    }

    private static function enum(mixed $value, array $allowed): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = strtolower(trim($value));
        return in_array($value, $allowed, true) ? $value : null;
    }

    private static function unit(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = strtolower(trim($value));
        return $value !== '' && strlen($value) <= 40 ? $value : null;
    }

    private static function positiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 && $value <= 1000000000 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            return null;
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000000]]);
        return $number === false ? null : (int)$number;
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

    private static function percentage(mixed $value): ?float
    {
        $number = self::nonNegative($value);
        return $number !== null && $number <= 100.0 ? $number : null;
    }

    private static function number(mixed $value): ?float
    {
        if ($value === null || $value === '' || is_bool($value)
            || (!is_string($value) && !is_int($value) && !is_float($value))
        ) {
            return null;
        }
        $raw = trim((string)$value);
        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $raw) !== 1
            || strlen((string)strtok($raw, '.')) > 10) {
            return null;
        }
        $number = (float)$raw;
        return is_finite($number) ? $number : null;
    }

    private static function decimal(float $value): string
    {
        return number_format(round($value, 4), 4, '.', '');
    }
}
