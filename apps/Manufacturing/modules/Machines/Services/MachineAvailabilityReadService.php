<?php

declare(strict_types=1);

namespace Plugins\Machines\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

$availabilityRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $availabilityRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Organization-admitted, read-only machine availability evidence (IPM-045).
 *
 * Composes the existing operational state and append-only intervention
 * evidence. It never allocates, reserves, schedules, releases or certifies
 * safety; unknown or stale evidence is unresolved, never available.
 */
final class MachineAvailabilityReadService
{
    public const CONTRACT = 'ipm-045-v1';
    public const STALE_AFTER_SECONDS = 86400;

    /**
     * @return array<string,mixed>
     */
    public static function forOrganization(
        int $machineId,
        ?OrganizationMembershipContext $context,
        ?string $windowStart = null,
        ?string $windowEnd = null
    ): array {
        if ($machineId <= 0) {
            return self::result('unavailable', 'machine_identity_invalid', null, $windowStart, $windowEnd);
        }
        if (!$context instanceof OrganizationMembershipContext
            || $context->userId() <= 0
            || $context->organizationId() <= 0
            || trim($context->evidenceFingerprint()) === '') {
            return self::result('unresolved', 'organization_context_unavailable', null, $windowStart, $windowEnd);
        }

        try {
            $machine = DB::fetchOne(
                'SELECT id, organization_id, operational_state, operational_state_updated_at
                 FROM machines
                 WHERE id=? AND organization_id=?
                 LIMIT 1',
                [$machineId, $context->organizationId()]
            );
        } catch (\Throwable) {
            return self::result('unresolved', 'availability_evidence_unavailable', null, $windowStart, $windowEnd);
        }
        if (!is_array($machine)) {
            return self::result('unavailable', 'machine_not_available_in_organization', null, $windowStart, $windowEnd);
        }

        $operationalState = strtolower(trim((string)($machine['operational_state'] ?? 'unknown')));
        $observedAt = trim((string)($machine['operational_state_updated_at'] ?? ''));
        $observedTimestamp = $observedAt === '' ? null : strtotime($observedAt);
        if ($observedTimestamp === false) {
            $observedTimestamp = null;
        }
        $now = time();
        $futureObservation = $observedTimestamp !== null && $observedTimestamp > $now;
        $stale = $observedTimestamp === null
            || $futureObservation
            || ($now - $observedTimestamp) > self::STALE_AFTER_SECONDS;

        try {
            $intervention = DB::fetchOne(
                "SELECT id, reason_code, intervention_state, opened_at
                 FROM machine_interventions
                 WHERE machine_id=? AND organization_id=? AND intervention_state='open'
                 ORDER BY id DESC LIMIT 1",
                [$machineId, $context->organizationId()]
            );
        } catch (\Throwable) {
            // A failed intervention read is not evidence that no intervention
            // exists; fail closed instead of inferring availability.
            return self::result('unresolved', 'intervention_evidence_unavailable', $machine, $windowStart, $windowEnd);
        }

        $base = self::result('unresolved', '', $machine, $windowStart, $windowEnd);
        $base['operational_state'] = $operationalState;
        $base['operational_state_observed_at'] = $observedAt === '' ? null : $observedAt;
        $base['operational_state_stale'] = $stale;
        $base['open_intervention'] = is_array($intervention) ? [
            'id' => (int)($intervention['id'] ?? 0),
            'reason_code' => (string)($intervention['reason_code'] ?? ''),
            'opened_at' => (string)($intervention['opened_at'] ?? ''),
        ] : null;

        // An admitted open blocking intervention remains visible even when
        // the operational state itself is unknown.
        if (is_array($intervention)) {
            $base['state'] = 'unavailable';
            $base['reason'] = in_array($operationalState, ['down', 'maintenance', 'setup'], true)
                ? 'machine_unavailable_' . $operationalState
                : 'open_machine_intervention';
            return $base;
        }
        // 'setup' is an approved affirmative operational state (fresh
        // evidence only; never safety/production-readiness certification).
        // A machine in setup with an open intervention is already blocked
        // by the intervention branch above.
        if (in_array($operationalState, ['down', 'maintenance'], true)) {
            $base['state'] = 'unavailable';
            $base['reason'] = 'machine_unavailable_' . $operationalState;
            return $base;
        }
        if ($operationalState === 'unknown') {
            $base['reason'] = 'operational_state_unrecorded';
            return $base;
        }
        if (!in_array($operationalState, ['running', 'idle', 'setup'], true)) {
            $base['reason'] = 'operational_state_unrecognized';
            return $base;
        }
        if ($futureObservation) {
            $base['reason'] = 'operational_state_observation_in_future';
            return $base;
        }
        if ($observedTimestamp === null) {
            $base['reason'] = 'operational_state_observation_invalid';
            return $base;
        }
        if ($stale) {
            $base['reason'] = 'operational_state_stale';
            return $base;
        }

        $base['state'] = 'available';
        $base['reason'] = 'operational_state_observed';
        return $base;
    }

    /**
     * @return array<string,mixed>
     */
    private static function result(
        string $state,
        string $reason,
        ?array $machine,
        ?string $windowStart,
        ?string $windowEnd
    ): array {
        $start = trim((string)$windowStart);
        $end = trim((string)$windowEnd);
        $windowState = $start === ''
            ? 'unavailable'
            : ($end === '' ? 'unresolved' : 'recorded');

        return [
            'contract' => self::CONTRACT,
            'state' => $state,
            'reason' => $reason,
            'semantics' => 'operational_evidence_only',
            'safety_certified' => false,
            'machine_id' => is_array($machine) ? (int)($machine['id'] ?? 0) : null,
            'organization_id' => is_array($machine) ? (int)($machine['organization_id'] ?? 0) : null,
            'operational_state' => null,
            'operational_state_observed_at' => null,
            'operational_state_stale' => null,
            'open_intervention' => null,
            'window' => [
                'start' => $start === '' ? null : $start,
                'end' => $end === '' ? null : $end,
                'state' => $windowState,
                'reason' => $windowState === 'unresolved' ? 'runtime_not_recorded' : '',
            ],
        ];
    }
}
