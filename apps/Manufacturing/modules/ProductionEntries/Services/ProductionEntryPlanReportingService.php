<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

/**
 * Pure planned-versus-actual projection for IPM-linked entries.
 *
 * This reports recorded values only. It does not infer telemetry, attendance,
 * material consumption, operational readiness, or production release.
 */
final class ProductionEntryPlanReportingService
{
    /**
     * @param array<string,mixed> $plan
     * @param array<int,array<string,mixed>> $entries
     * @return array<string,mixed>
     */
    public static function summarize(array $plan, array $entries): array
    {
        $planId = (int)($plan['id'] ?? 0);
        $planned = max(0.0, (float)($plan['planned_qty'] ?? 0));
        $total = 0.0;
        $good = 0.0;
        $rejected = 0.0;
        $duration = 0.0;
        $durationRecorded = false;
        $count = 0;

        foreach ($entries as $entry) {
            if ((int)($entry['production_plan_id'] ?? 0) !== $planId) {
                continue;
            }
            $count++;
            $total += max(0.0, (float)($entry['produced_qty'] ?? 0));
            $good += max(0.0, (float)($entry['good_qty'] ?? 0));
            $rejected += max(0.0, (float)($entry['rejected_qty'] ?? 0));
            $entryDuration = $entry['duration_minutes'] ?? null;
            if ($entryDuration !== null && $entryDuration !== '') {
                $duration += max(0.0, (float)$entryDuration);
                $durationRecorded = true;
            }
        }

        return [
            'production_plan_id' => $planId,
            'planned_qty' => round($planned, 2),
            'recorded_total_qty' => round($total, 2),
            'recorded_good_qty' => round($good, 2),
            'recorded_rejected_qty' => round($rejected, 2),
            'remaining_target_qty' => round(max(0.0, $planned - $good), 2),
            'overrun_qty' => round(max(0.0, $good - $planned), 2),
            'entry_count' => $count,
            'actual_yield_pct' => $total > 0 ? round(($good / $total) * 100, 2) : null,
            'recorded_duration_minutes' => $durationRecorded ? round($duration, 2) : null,
            'duration_state' => $durationRecorded ? 'recorded' : 'unrecorded',
            'machine_state' => $count > 0 ? 'recorded_actual_machine' : 'unrecorded',
            'staff_state' => 'unresolved_staff_binding',
            'material_state' => 'unresolved_inventory_authority',
            'release_state' => 'planning_reference_only',
        ];
    }
}
