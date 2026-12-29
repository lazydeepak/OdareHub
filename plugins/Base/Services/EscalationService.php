<?php

declare(strict_types=1);

namespace Plugins\Base\Services;

use Apps\Manufacturing\Services\EscalationContributionService;

/**
 * Responsibility: Base-plugin facade for Manufacturing escalation sweeps
 * (removable-bridge pattern).
 * Layer: Plugins\Base\Services (static delegate).
 * Dependencies: Apps\Manufacturing\Services\EscalationContributionService
 * (only when Manufacturing is present).
 * Authorization: none inside — callers (cron/admin actions) own when
 * sweeps may run; this facade adds no authority.
 * Key Side Effects: delegates to the Manufacturing contribution's
 * runSweep; a missing contribution class is a silent no-op so Base/Shell
 * remain functional when Manufacturing is absent.
 */
final class EscalationService
{
    private static function contributionClass(): ?string
    {
        return class_exists(EscalationContributionService::class)
            ? EscalationContributionService::class
            : null;
    }

    public static function runSweep(bool $force = false): void
    {
        $service = self::contributionClass();
        if ($service === null) {
            return;
        }

        $service::runSweep($force);
    }
}
