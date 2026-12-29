<?php

declare(strict_types=1);

namespace Plugins\Base\Services;

use Apps\Manufacturing\Services\HandoffTrackingContributionService;

/**
 * Responsibility: Base-plugin facade for Manufacturing handoff-tracking
 * syncs (production/QC/dispatch entries and daily-order risk by product).
 * Layer: Plugins\Base\Services (static delegate; stage constants mirror
 * the Manufacturing contribution stages).
 * Dependencies: Apps\Manufacturing\Services\HandoffTrackingContributionService
 * (only when present).
 * Authorization: none inside — sync entry points are internal consistency
 * writes invoked by owning workflows; this facade adds no authority and
 * exposes no HTTP surface.
 * Key Side Effects: delegates to the Manufacturing contribution when its
 * class exists; a missing contribution is a silent no-op (Base must
 * remain removable without Manufacturing).
 */
final class HandoffTrackingService
{
    public const STAGE_PROD_TO_QC = 'production_to_qc';
    public const STAGE_QC_TO_DISPATCH = 'qc_to_dispatch';
    public const STAGE_DISPATCH_TO_COMPLETION = 'dispatch_to_completion';
    public const STAGE_ORDER_RISK = 'order_risk';

    private static function contributionClass(): ?string
    {
        return class_exists(HandoffTrackingContributionService::class)
            ? HandoffTrackingContributionService::class
            : null;
    }

    public static function syncProductionEntry(int $productionEntryId): void
    {
        $service = self::contributionClass();
        if ($service === null) {
            return;
        }

        $service::syncProductionEntry($productionEntryId);
    }

    public static function syncQcEntry(int $qcEntryId): void
    {
        $service = self::contributionClass();
        if ($service === null) {
            return;
        }

        $service::syncQcEntry($qcEntryId);
    }

    public static function syncDispatchEntry(int $dispatchEntryId, ?int $linkedQcEntryId = null): void
    {
        $service = self::contributionClass();
        if ($service === null) {
            return;
        }

        $service::syncDispatchEntry($dispatchEntryId, $linkedQcEntryId);
    }

    /**
     * @param array<int,int> $productIds
     */
    public static function syncDailyOrderRiskForProducts(array $productIds): void
    {
        $service = self::contributionClass();
        if ($service === null) {
            return;
        }

        $service::syncDailyOrderRiskForProducts($productIds);
    }
}
