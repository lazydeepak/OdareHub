<?php

declare(strict_types=1);

namespace Plugins\Machines\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

$machineStateRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $machineStateRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $machineStateRoot . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once __DIR__ . '/MachineOperationalStateException.php';

/**
 * Organization-admitted machine operational-state evidence (leader authority A1-A4).
 *
 * The controlled state is recorded evidence, never a derived availability claim.
 * It is never computed from `status`, `is_active`, plan rows, or queue counts.
 * Interventions are append-only records owned by Machines; closing one closes
 * the record and restores the previously recorded state.
 *
 * This service does not schedule, reserve, allocate, or release production.
 */
final class MachineOperationalStateService
{
    public const STATES = ['unknown', 'running', 'idle', 'down', 'maintenance', 'setup'];

    public const REASONS = [
        'breakdown',
        'mold_change',
        'material_wait',
        'quality_hold',
        'planned_maintenance',
        'other',
    ];

    private const MACHINE_PROJECTION = <<<'SQL'
m.id, m.organization_id, m.machine_no, m.machine_name, m.section,
m.status, m.is_active, m.operational_state, m.operational_state_updated_at,
m.operational_state_updated_by
SQL;

    /**
     * Read one admitted machine and its open intervention.
     *
     * @return array<string,mixed>
     */
    public static function readForOrganization(int $machineId, ?OrganizationMembershipContext $context): array
    {
        if ($machineId <= 0 || !self::usableContext($context)) {
            return self::unavailable('organization_context_unavailable');
        }

        try {
            $machine = DB::fetchOne(
                'SELECT ' . self::MACHINE_PROJECTION . '
                 FROM machines m
                 WHERE m.id=? AND m.organization_id=?
                 LIMIT 1',
                [$machineId, $context->organizationId()]
            );
            if (!is_array($machine)) {
                return self::unavailable('machine_not_available_in_organization');
            }
            $intervention = DB::fetchOne(
                "SELECT mi.id, mi.machine_id, mi.organization_id, mi.reason_code,
                        mi.intervention_state, mi.prior_operational_state, mi.note,
                        mi.opened_at, mi.opened_by_user_id
                 FROM machine_interventions mi
                 WHERE mi.machine_id=? AND mi.organization_id=?
                   AND mi.intervention_state='open'
                 ORDER BY mi.id DESC
                 LIMIT 1",
                [$machineId, $context->organizationId()]
            );
        } catch (\Throwable) {
            return self::unavailable('machine_state_evidence_unavailable');
        }

        return [
            'state' => 'available',
            'reason' => 'organization_admitted_machine_state',
            'machine' => self::summarize($machine, is_array($intervention) ? $intervention : null),
            'open_intervention' => is_array($intervention) ? $intervention : null,
        ];
    }

    /**
     * Open one intervention and record the machine state it implies.
     *
     * Caller authorization is a route/service concern; this method validates
     * identity, organization ownership, reason vocabulary, and single-open rule.
     *
     * @return array<string,mixed>
     */
    public static function openIntervention(
        int $machineId,
        string $reasonCode,
        string $note,
        int $actorUserId,
        ?OrganizationMembershipContext $context
    ): array {
        $reasonCode = self::normalizeReason($reasonCode);
        $note = trim($note);
        if ($machineId <= 0 || $reasonCode === null || $actorUserId <= 0 || !self::usableContext($context)) {
            return self::rejected('invalid_intervention_request');
        }
        if (strlen($note) > 255) {
            return self::rejected('intervention_note_too_long');
        }

        $conn = null;
        $open = false;
        try {
            $conn = DB::conn();
            self::begin($conn, $open);

            $machine = DB::fetchOne(
                'SELECT id, organization_id, operational_state
                 FROM machines
                 WHERE id=? AND organization_id=?
                 LIMIT 1 FOR UPDATE',
                [$machineId, $context->organizationId()]
            );
            if (!is_array($machine)) {
                self::rollback($conn, $open);
                return self::rejected('machine_not_available_in_organization');
            }

            $existing = DB::fetchOne(
                "SELECT id FROM machine_interventions
                 WHERE machine_id=? AND intervention_state='open'
                 LIMIT 1",
                [$machineId]
            );
            if (is_array($existing)) {
                self::rollback($conn, $open);
                return self::rejected('intervention_already_open');
            }

            $prior = self::normalizeState($machine['operational_state'] ?? null) ?? 'unknown';
            $next = $reasonCode === 'planned_maintenance' ? 'maintenance' : ($reasonCode === 'mold_change' ? 'setup' : 'down');
            $now = date('Y-m-d H:i:s');

            DB::query(
                'INSERT INTO machine_interventions
                    (organization_id, machine_id, reason_code, intervention_state,
                     prior_operational_state, note, opened_at, opened_by_user_id)
                 VALUES (?,?,?,?,?,?,?,?)',
                [$context->organizationId(), $machineId, $reasonCode, 'open', $prior, $note, $now, $actorUserId]
            );
            $interventionId = (int)$conn->insert_id;
            if ($interventionId <= 0) {
                throw new MachineOperationalStateException('Intervention identity unavailable.');
            }

            DB::query(
                'UPDATE machines
                 SET operational_state=?, operational_state_updated_at=?, operational_state_updated_by=?
                 WHERE id=? AND organization_id=?',
                [$next, $now, $actorUserId, $machineId, $context->organizationId()]
            );

            self::commit($conn, $open);

            return [
                'state' => 'recorded',
                'reason' => 'intervention_opened',
                'intervention_id' => $interventionId,
                'operational_state' => $next,
                'prior_operational_state' => $prior,
            ];
        } catch (\Throwable) {
            self::rollback($conn, $open);
            return self::rejected('intervention_write_unavailable');
        }
    }

    /**
     * Close one open intervention and restore its recorded prior state.
     *
     * @return array<string,mixed>
     */
    public static function closeIntervention(
        int $interventionId,
        int $actorUserId,
        ?OrganizationMembershipContext $context
    ): array {
        if ($interventionId <= 0 || $actorUserId <= 0 || !self::usableContext($context)) {
            return self::rejected('invalid_intervention_request');
        }

        $conn = null;
        $open = false;
        try {
            $conn = DB::conn();
            self::begin($conn, $open);

            $intervention = DB::fetchOne(
                "SELECT mi.id, mi.machine_id, mi.organization_id, mi.prior_operational_state
                 FROM machine_interventions mi
                 INNER JOIN machines m
                    ON m.id=mi.machine_id
                   AND m.organization_id=mi.organization_id
                 WHERE mi.id=? AND mi.organization_id=?
                   AND mi.intervention_state='open'
                 LIMIT 1 FOR UPDATE",
                [$interventionId, $context->organizationId()]
            );
            if (!is_array($intervention)) {
                self::rollback($conn, $open);
                return self::rejected('intervention_not_available');
            }

            $now = date('Y-m-d H:i:s');
            $restored = self::normalizeState($intervention['prior_operational_state'] ?? null) ?? 'unknown';

            DB::query(
                "UPDATE machine_interventions
                 SET intervention_state='closed', closed_at=?, closed_by_user_id=?
                 WHERE id=? AND organization_id=? AND intervention_state='open'",
                [$now, $actorUserId, $interventionId, $context->organizationId()]
            );
            DB::query(
                'UPDATE machines
                 SET operational_state=?, operational_state_updated_at=?, operational_state_updated_by=?
                 WHERE id=? AND organization_id=?',
                [$restored, $now, $actorUserId, (int)$intervention['machine_id'], $context->organizationId()]
            );

            self::commit($conn, $open);

            return [
                'state' => 'recorded',
                'reason' => 'intervention_closed',
                'intervention_id' => $interventionId,
                'operational_state' => $restored,
            ];
        } catch (\Throwable) {
            self::rollback($conn, $open);
            return self::rejected('intervention_write_unavailable');
        }
    }

    /**
     * Admission for an anchored machine-issue report (confined Work
     * Entry surface). Pure: the caller loads the machine row
     * (id, organization_id, is_active). Owned machines require an
     * identity-matching membership; legacy (NULL-organization) machines
     * require assignment machine-scope admission. The persisted report
     * itself is an audit event anchored to the machine, recorded
     * through AuditLogService by the caller — this method performs no
     * reads or writes.
     *
     * @param array<string,mixed>|null $machine
     * @param array<string,mixed>|null $operatorScope
     * @return array{allowed:bool,reason:string,organization_id:int}
     */
    public static function authorizeMachineIssueReport(
        ?array $machine,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $organizationScopeResolver = null
    ): array {
        if ($machine === null || (int)($machine['id'] ?? 0) <= 0) {
            return ['allowed' => false, 'reason' => 'record_missing', 'organization_id' => 0];
        }
        if ((int)($machine['is_active'] ?? 0) !== 1) {
            return ['allowed' => false, 'reason' => 'record_missing', 'organization_id' => 0];
        }
        $machineId = (int)$machine['id'];
        if ($operatorScope !== null) {
            if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
                return ['allowed' => false, 'reason' => 'assignment_scope_denied', 'organization_id' => 0];
            }
            $machineIds = array_map('intval', (array)($operatorScope['machine_ids'] ?? []));
            if ($machineIds !== [] && !in_array($machineId, $machineIds, true)) {
                return ['allowed' => false, 'reason' => 'assignment_scope_denied', 'organization_id' => 0];
            }
        }

        $organizationId = (int)($machine['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return ['allowed' => true, 'reason' => '', 'organization_id' => 0];
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn (int $requestedOrganizationId, array $actor): array => \Plugins\Products\Services\ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($organizationId, is_array($user) ? $user : []);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return ['allowed' => false, 'reason' => 'organization_scope_denied', 'organization_id' => 0];
        }
        return ['allowed' => true, 'reason' => '', 'organization_id' => $organizationId];
    }

    /**
     * Bounded intervention history for one admitted machine.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function listInterventions(int $machineId, ?OrganizationMembershipContext $context, int $limit = 20): array
    {
        if ($machineId <= 0 || !self::usableContext($context)) {
            return [];
        }
        $limit = max(1, min(50, $limit));

        try {
            return DB::fetchAll(
                'SELECT id, machine_id, organization_id, reason_code, intervention_state,
                        prior_operational_state, note, opened_at, opened_by_user_id,
                        closed_at, closed_by_user_id
                 FROM machine_interventions
                 WHERE machine_id=? AND organization_id=?
                 ORDER BY id DESC
                 LIMIT ' . $limit,
                [$machineId, $context->organizationId()]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Pure description of one machine state. It never claims availability.
     *
     * @param array<string,mixed> $machine
     * @param array<string,mixed>|null $intervention
     * @return array<string,mixed>
     */
    public static function summarize(array $machine, ?array $intervention): array
    {
        $state = self::normalizeState($machine['operational_state'] ?? null) ?? 'unknown';

        return [
            'machine_id' => (int)($machine['id'] ?? 0),
            'machine_no' => trim((string)($machine['machine_no'] ?? '')),
            'machine_name' => trim((string)($machine['machine_name'] ?? '')),
            'section' => trim((string)($machine['section'] ?? '')),
            'operational_state' => $state,
            'operational_state_updated_at' => $machine['operational_state_updated_at'] ?? null,
            'open_intervention' => $intervention === null ? null : [
                'id' => (int)($intervention['id'] ?? 0),
                'reason_code' => self::normalizeReason($intervention['reason_code'] ?? null),
                'opened_at' => $intervention['opened_at'] ?? null,
                'opened_by_user_id' => (int)($intervention['opened_by_user_id'] ?? 0),
            ],
            'availability_state' => 'unavailable',
            'availability_reason' => 'no_capacity_scheduling_or_reservation_authority',
            'semantics' => 'descriptive_operational_evidence_only',
        ];
    }

    public static function normalizeState(mixed $value): ?string
    {
        $state = strtolower(trim(is_string($value) ? $value : ''));
        return in_array($state, self::STATES, true) ? $state : null;
    }

    public static function normalizeReason(mixed $value): ?string
    {
        $reason = strtolower(trim(is_string($value) ? $value : ''));
        return in_array($reason, self::REASONS, true) ? $reason : null;
    }

    private static function usableContext(?OrganizationMembershipContext $context): bool
    {
        return $context instanceof OrganizationMembershipContext
            && $context->userId() > 0
            && $context->organizationId() > 0
            && trim($context->evidenceFingerprint()) !== '';
    }

    /** @return array<string,mixed> */
    private static function unavailable(string $reason): array
    {
        return [
            'state' => 'unavailable',
            'reason' => $reason,
            'machine' => null,
            'open_intervention' => null,
        ];
    }

    /** @return array<string,mixed> */
    private static function rejected(string $reason): array
    {
        return [
            'state' => 'rejected',
            'reason' => $reason,
            'intervention_id' => null,
        ];
    }

    private static function begin(\mysqli $conn, bool &$open): void
    {
        if (!$conn->begin_transaction()) {
            throw new MachineOperationalStateException('Machine state transaction could not start.');
        }
        $open = true;
    }

    private static function commit(\mysqli $conn, bool &$open): void
    {
        if (!$conn->commit()) {
            throw new MachineOperationalStateException('Machine state transaction could not commit.');
        }
        $open = false;
    }

    private static function rollback(?\mysqli $conn, bool &$open): void
    {
        if (!$open || !$conn instanceof \mysqli) {
            return;
        }
        try {
            $conn->rollback();
        } catch (\Throwable) {
        }
        $open = false;
    }
}
