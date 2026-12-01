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
        $quantitiesComplete = true;

        $runtime = $plan['runtime'] ?? null;
        $plannedRuntimeHours = is_numeric($runtime) && (float)$runtime >= 0 ? round((float)$runtime, 2) : null;

        foreach ($entries as $entry) {
            if ((int)($entry['production_plan_id'] ?? 0) !== $planId) {
                continue;
            }
            $count++;
            foreach (['produced_qty', 'good_qty', 'rejected_qty'] as $quantityField) {
                if (!array_key_exists($quantityField, $entry)
                    || $entry[$quantityField] === null
                    || $entry[$quantityField] === ''
                    || !is_numeric($entry[$quantityField])) {
                    $quantitiesComplete = false;
                }
            }
            $total += max(0.0, (float)($entry['produced_qty'] ?? 0));
            $good += max(0.0, (float)($entry['good_qty'] ?? 0));
            $rejected += max(0.0, (float)($entry['rejected_qty'] ?? 0));
            $entryDuration = $entry['duration_minutes'] ?? null;
            if ($entryDuration !== null && $entryDuration !== '') {
                $duration += max(0.0, (float)$entryDuration);
                $durationRecorded = true;
            }
        }

        $quantityState = $count === 0
            ? 'unrecorded'
            : ($quantitiesComplete ? 'recorded' : 'incomplete_recorded_quantities');
        $reportedTotal = $count > 0 && !$quantitiesComplete ? null : round($total, 2);
        $reportedGood = $count > 0 && !$quantitiesComplete ? null : round($good, 2);
        $reportedRejected = $count > 0 && !$quantitiesComplete ? null : round($rejected, 2);
        $remaining = $reportedGood === null ? null : round(max(0.0, $planned - $reportedGood), 2);
        $overrun = $reportedGood === null ? null : round(max(0.0, $reportedGood - $planned), 2);

        return [
            'production_plan_id' => $planId,
            'planned_qty' => round($planned, 2),
            'planned_runtime_hours' => $plannedRuntimeHours,
            'planned_duration_minutes' => $plannedRuntimeHours === null ? null : round($plannedRuntimeHours * 60, 2),
            'recorded_total_qty' => $reportedTotal,
            'recorded_good_qty' => $reportedGood,
            'recorded_rejected_qty' => $reportedRejected,
            'remaining_target_qty' => $remaining,
            'overrun_qty' => $overrun,
            'entry_count' => $count,
            'actual_yield_pct' => $reportedTotal !== null && $reportedTotal > 0
                ? round(($reportedGood / $reportedTotal) * 100, 2)
                : null,
            'quantity_state' => $quantityState,
            'recorded_duration_minutes' => $durationRecorded ? round($duration, 2) : null,
            'duration_state' => $durationRecorded ? 'recorded' : 'unrecorded',
            'machine_state' => $count > 0 ? 'recorded_actual_machine' : 'unrecorded',
            'staff_state' => 'unresolved_staff_binding',
            'material_state' => 'unresolved_inventory_authority',
            'release_state' => 'planning_reference_only',
        ];
    }
}
