<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

/**
 * Read-only, pure compatibility assessment for an explicit mold/revision and
 * machine snapshot.
 *
 * This service deliberately does not read the global Machines or
 * PartMachineMap tables. Those records have no organization identity or
 * approved shared-catalog authorization for the organization-scoped revision
 * workspace. A Product–Machine map is therefore never treated as mold
 * engineering evidence.
 */
final class MoldMachineCompatibilityAssessmentService
{
    /**
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $machine
     * @return array{
     *     status:string,
     *     reasons:array<int,string>,
     *     checks:array<int,array{key:string,status:string}>,
     *     safety_certified:bool
     * }
     */
    public static function assess(array $revision, array $machine): array
    {
        $reasons = [];
        $checks = [];
        $incompatible = false;
        $unresolved = false;

        self::compareNumeric(
            $revision,
            $machine,
            'min_clamp_ton_required',
            'clamping_force_ton',
            'clamp',
            'machine_clamp_below_requirement',
            $checks,
            $reasons,
            $incompatible,
            $unresolved
        );
        self::compareNumeric(
            $revision,
            $machine,
            'min_shot_g_required',
            'shot_capacity_g',
            'shot',
            'machine_shot_below_requirement',
            $checks,
            $reasons,
            $incompatible,
            $unresolved
        );
        self::compareMoldHeight(
            $revision,
            $machine,
            $checks,
            $reasons,
            $incompatible,
            $unresolved
        );
        self::compareFootprint(
            $revision,
            $machine,
            $checks,
            $reasons,
            $incompatible,
            $unresolved
        );

        foreach ([
            'opening_stroke' => 'opening_stroke_not_represented',
            'ejection' => 'ejection_requirements_not_represented',
            'injection_unit' => 'injection_unit_compatibility_not_represented',
            'auxiliary_equipment' => 'auxiliary_equipment_not_represented',
        ] as $key => $reason) {
            $checks[] = [
                'key' => $key,
                'status' => 'unresolved',
            ];
            $unresolved = true;
            $reasons[] = $reason;
        }

        if ($incompatible) {
            $status = 'confirmed_incompatible';
        } elseif ($unresolved) {
            $status = 'unresolved';
        } else {
            $status = 'confirmed_compatible';
        }

        if ($reasons === []) {
            $reasons[] = 'represented_engineering_checks_passed';
        }

        return [
            'status' => $status,
            'reasons' => array_values(array_unique($reasons)),
            'checks' => $checks,
            'safety_certified' => false,
        ];
    }

    /**
     * Build the workspace-facing summary without reading machine or map data.
     *
     * @param array<string,mixed>|null $mold
     * @param array<int,array<string,mixed>> $revisions
     * @return array<string,mixed>
     */
    public static function workspaceSummary(?array $mold, array $revisions): array
    {
        $reference = self::referenceRevision($revisions);
        $source = is_array($reference) ? $reference : $mold;
        $requirements = [];
        foreach ([
            'min_clamp_ton_required',
            'min_shot_g_required',
            'mold_width_mm',
            'mold_height_mm',
            'mold_thickness_mm',
            'preferred_machine_group',
            'preferred_machine_type',
        ] as $key) {
            $value = is_array($source) ? ($source[$key] ?? null) : null;
            $requirements[] = [
                'key' => $key,
                'value' => $value,
                'status' => self::hasValue($value) ? 'known' : 'missing',
            ];
        }

        return [
            'status' => 'unassessed',
            'reference_revision' => $reference,
            'requirements' => $requirements,
            'machine_catalog_status' => 'unavailable_without_shared_catalog_authority',
            'product_machine_map_status' => 'not_engineering_compatibility_evidence',
            'safety_certified' => false,
        ];
    }

    /**
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $machine
     * @param array<int,array{key:string,status:string}> $checks
     * @param array<int,string> $reasons
     */
    private static function compareNumeric(
        array $revision,
        array $machine,
        string $requiredKey,
        string $capacityKey,
        string $checkKey,
        string $incompatibleReason,
        array &$checks,
        array &$reasons,
        bool &$incompatible,
        bool &$unresolved
    ): void {
        $required = self::positiveNumber($revision[$requiredKey] ?? null);
        $capacity = self::positiveNumber($machine[$capacityKey] ?? null);
        if ($required === null) {
            $checks[] = ['key' => $checkKey, 'status' => 'unresolved'];
            $unresolved = true;
            $reasons[] = $requiredKey . '_missing';
            return;
        }
        if ($capacity === null) {
            $checks[] = ['key' => $checkKey, 'status' => 'unresolved'];
            $unresolved = true;
            $reasons[] = $capacityKey . '_missing';
            return;
        }
        if ($capacity < $required) {
            $checks[] = ['key' => $checkKey, 'status' => 'incompatible'];
            $incompatible = true;
            $reasons[] = $incompatibleReason;
            return;
        }
        $checks[] = ['key' => $checkKey, 'status' => 'passed'];
    }

    /**
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $machine
     * @param array<int,array{key:string,status:string}> $checks
     * @param array<int,string> $reasons
     */
    private static function compareMoldHeight(
        array $revision,
        array $machine,
        array &$checks,
        array &$reasons,
        bool &$incompatible,
        bool &$unresolved
    ): void {
        $thickness = self::positiveNumber($revision['mold_thickness_mm'] ?? null);
        $min = self::positiveNumber($machine['min_mold_height_mm'] ?? null);
        $max = self::positiveNumber($machine['max_mold_height_mm'] ?? null);
        if ($thickness === null || ($min === null && $max === null)) {
            $checks[] = ['key' => 'mold_height_window', 'status' => 'unresolved'];
            $unresolved = true;
            $reasons[] = 'mold_height_window_incomplete';
            return;
        }
        if (($min !== null && $thickness < $min) || ($max !== null && $thickness > $max)) {
            $checks[] = ['key' => 'mold_height_window', 'status' => 'incompatible'];
            $incompatible = true;
            $reasons[] = 'mold_thickness_outside_machine_window';
            return;
        }
        $checks[] = ['key' => 'mold_height_window', 'status' => 'passed'];
    }

    /**
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $machine
     * @param array<int,array{key:string,status:string}> $checks
     * @param array<int,string> $reasons
     */
    private static function compareFootprint(
        array $revision,
        array $machine,
        array &$checks,
        array &$reasons,
        bool &$incompatible,
        bool &$unresolved
    ): void {
        $width = self::positiveNumber($revision['mold_width_mm'] ?? null);
        $height = self::positiveNumber($revision['mold_height_mm'] ?? null);
        $tieBar = self::dimensionPair($machine['tie_bar_spacing_mm'] ?? null);
        $platen = self::dimensionPair($machine['platen_size_mm'] ?? null);
        if ($width === null || $height === null || $tieBar === null || $platen === null) {
            $checks[] = ['key' => 'mold_footprint', 'status' => 'unresolved'];
            $unresolved = true;
            $reasons[] = 'mold_footprint_dimensions_incomplete';
            return;
        }
        if (!self::fits($width, $height, $tieBar[0], $tieBar[1])) {
            $checks[] = ['key' => 'mold_footprint', 'status' => 'incompatible'];
            $incompatible = true;
            $reasons[] = 'mold_footprint_exceeds_tie_bar_spacing';
            return;
        }
        if (!self::fits($width, $height, $platen[0], $platen[1])) {
            $checks[] = ['key' => 'mold_footprint', 'status' => 'incompatible'];
            $incompatible = true;
            $reasons[] = 'mold_footprint_exceeds_platen_size';
            return;
        }
        $checks[] = ['key' => 'mold_footprint', 'status' => 'passed'];
    }

    /**
     * @param array<int,array<string,mixed>> $revisions
     * @return array<string,mixed>|null
     */
    private static function referenceRevision(array $revisions): ?array
    {
        foreach ($revisions as $revision) {
            if (strtolower(trim((string)($revision['status'] ?? ''))) === 'released') {
                return $revision;
            }
        }
        return $revisions[0] ?? null;
    }

    private static function hasValue(mixed $value): bool
    {
        return $value !== null && trim((string)$value) !== '';
    }

    private static function positiveNumber(mixed $value): ?float
    {
        if (!is_int($value) && !is_float($value) && !is_string($value)) {
            return null;
        }
        $raw = trim((string)$value);
        if ($raw === '' || !is_numeric($raw) || (float)$raw <= 0) {
            return null;
        }
        return (float)$raw;
    }

    /** @return array{0:float,1:float}|null */
    private static function dimensionPair(mixed $value): ?array
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $value = str_replace(['×', '*'], 'x', strtolower(trim($value)));
        if (preg_match('/^\s*(\d+(?:\.\d+)?)\s*x\s*(\d+(?:\.\d+)?)\s*$/', $value, $match) !== 1) {
            return null;
        }
        return [(float)$match[1], (float)$match[2]];
    }

    private static function fits(float $moldWidth, float $moldHeight, float $availableWidth, float $availableHeight): bool
    {
        return ($availableWidth >= $moldWidth && $availableHeight >= $moldHeight)
            || ($availableWidth >= $moldHeight && $availableHeight >= $moldWidth);
    }
}
