<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use App\Core\Auth;
use Plugins\Organization\Services\OrganizationMembershipRepository;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

/**
 * ProductionPlans record admission (OH-MFG-RECORD-AUTH-01).
 *
 * One small Manufacturing-owned seam: given the persisted plan organization
 * and an already-resolved membership verdict, decide whether a canonical
 * operation may proceed. It is an additional requirement on top of the
 * existing application-access, ACL, role, workflow and lifecycle controls —
 * never a substitute for them. It introduces no new permission, role, or
 * administrative authority:
 *
 * - Legacy plans (actual SQL NULL organization in the nullable INT column)
 *   preserve existing behavior for every purpose. The empty string is not a
 *   legacy value for this column and is malformed below.
 * - Organization-owned plans require a valid membership in the persisted
 *   organization. Membership evidence that is unavailable or malformed
 *   fails closed; there is no global fallback.
 * - Malformed/nonpositive persisted organization identities are denied and
 *   are never reinterpreted as legacy.
 * - An explicit requested organization contradicting persisted ownership is
 *   denied.
 * - Supervisory purposes additionally admit an explicitly established
 *   supervisory workflow authority (see controller disposition); ordinary
 *   reopen and submit are not supervisory purposes here.
 */
final class ProductionPlanRecordAdmissionService
{
    public const PURPOSE_READ = 'read';
    public const PURPOSE_MUTATE = 'mutate';
    public const PURPOSE_DELETE = 'delete';
    public const PURPOSE_PRINT = 'print';
    public const PURPOSE_SUBMIT = 'submit';
    public const PURPOSE_REOPEN = 'reopen';
    public const PURPOSE_SUPERVISORY = 'supervisory';

    public const VERDICT_LEGACY = 'legacy';
    public const VERDICT_MEMBER = 'member';
    public const VERDICT_SUPERVISORY = 'supervisory';
    public const VERDICT_DENIED = 'denied';

    public const CLASS_LEGACY = 'legacy';
    public const CLASS_OWNED = 'owned';
    public const CLASS_MALFORMED = 'malformed';

    /**
     * Classify a persisted organization value. Only an actual SQL NULL is
     * legacy (the column is INT NULL); strictly positive identities are
     * owned; everything else — including zero, the empty string, and
     * non-numeric values — is malformed. No empty-string SQL comparison is
     * used anywhere, avoiding numeric-coercion ambiguity for identity 0.
     */
    public static function classifyPersistedOrganization(mixed $value): string
    {
        if ($value === null) {
            return self::CLASS_LEGACY;
        }

        return self::strictPositiveId($value) !== null ? self::CLASS_OWNED : self::CLASS_MALFORMED;
    }

    public static function persistedOrganizationId(mixed $value): ?int
    {
        return self::classifyPersistedOrganization($value) === self::CLASS_OWNED
            ? self::strictPositiveId($value)
            : null;
    }

    /**
     * Pure admission decision. $isMember and $supervisoryEligible are verdicts
     * the caller resolves through the existing membership/authority seams;
     * this method performs no I/O.
     */
    public static function decide(
        mixed $persistedOrganizationId,
        bool $isMember,
        bool $supervisoryEligible,
        string $purpose,
        mixed $requestedOrganizationId = null,
        bool $hasRequestedOrganizationId = false
    ): string {
        $classification = self::classifyPersistedOrganization($persistedOrganizationId);
        if ($classification === self::CLASS_MALFORMED) {
            return self::VERDICT_DENIED;
        }
        if ($classification === self::CLASS_LEGACY) {
            return self::VERDICT_LEGACY;
        }

        $ownedId = self::strictPositiveId($persistedOrganizationId);
        if ($hasRequestedOrganizationId && self::strictPositiveId($requestedOrganizationId) !== $ownedId) {
            return self::VERDICT_DENIED;
        }
        if ($isMember) {
            return self::VERDICT_MEMBER;
        }
        if ($purpose === self::PURPOSE_SUPERVISORY && $supervisoryEligible) {
            return self::VERDICT_SUPERVISORY;
        }

        return self::VERDICT_DENIED;
    }

    public static function isAdmitted(string $verdict): bool
    {
        return in_array($verdict, [self::VERDICT_LEGACY, self::VERDICT_MEMBER, self::VERDICT_SUPERVISORY], true);
    }

    /**
     * For an organization-owned plan, a changed Product must belong to the
     * plan's established organization. Legacy plans gain no new restriction;
     * an unchanged Product always passes; a missing/malformed Product
     * organization never passes for an owned plan.
     */
    public static function submittedProductBelongsToPlanOrganization(
        mixed $persistedOrganizationId,
        int $existingProductId,
        int $submittedProductId,
        mixed $submittedProductOrganizationId
    ): bool {
        $classification = self::classifyPersistedOrganization($persistedOrganizationId);
        if ($classification === self::CLASS_LEGACY) {
            return true;
        }
        if ($classification === self::CLASS_MALFORMED) {
            return false;
        }
        if ($existingProductId === $submittedProductId) {
            return true;
        }

        return self::strictPositiveId($submittedProductOrganizationId)
            === self::strictPositiveId($persistedOrganizationId);
    }

    /**
     * Enumerate the authenticated user's eligible organizations for index
     * filtering, reusing the authoritative membership repository and the pure
     * resolver composition (the same evidence pipeline the authenticated
     * resolver uses) with no fabricated selection. Multiple valid
     * memberships are a legitimate result set, not malformed evidence;
     * unavailable repository evidence and malformed evidence are reported
     * distinctly from a legitimate empty membership set.
     *
     * @return array{state:string,ids:array<int,int>}
     */
    public static function eligibleMembershipsForCurrentUser(): array
    {
        $user = Auth::user();
        return self::eligibleMembershipsForUserId(is_array($user) ? ($user['id'] ?? null) : null);
    }

    /**
     * Same evidence resolution for an explicitly supplied actor (adapter
     * read-isolation callers pass the authenticated actor instead of
     * relying on ambient session state).
     *
     * @return array{state:string,ids:array<int,int>}
     */
    public static function eligibleMembershipsForUserId(int|string|null $userId): array
    {
        $userId = self::strictPositiveId($userId);
        if ($userId === null) {
            return ['state' => 'malformed', 'ids' => []];
        }

        try {
            $evidence = (new OrganizationMembershipRepository())
                ->listEvidenceForUser($userId, new \DateTimeImmutable('now'));
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'ids' => []];
        }

        $resolved = \Apps\Platform\Services\OrganizationMembershipResolver::resolve(
            $userId,
            is_array($evidence) ? $evidence : [],
            null
        );
        $reasonCode = (string)($resolved['reason_code'] ?? '');
        $malformedReasons = [
            'malformed_evidence',
            'organization_evidence_malformed',
            'organization_evidence_contradictory',
            'duplicate_active_membership',
            'invalid_identity',
        ];
        if (in_array($reasonCode, $malformedReasons, true)) {
            return ['state' => 'malformed', 'ids' => []];
        }

        $ids = [];
        foreach ((array)($resolved['eligible_organization_ids'] ?? []) as $candidate) {
            $id = self::strictPositiveId($candidate);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        sort($ids, SORT_NUMERIC);

        return ['state' => 'ok', 'ids' => $ids];
    }

    /**
     * Index visibility predicate: legacy rows keep existing visibility;
     * owned rows appear only for eligible organizations. Any non-ok evidence
     * state fails closed to legacy-only (never a global owned fallback).
     *
     * @param array<int,mixed> $eligibleIds
     * @return array{sql:string,params:array<int,int>}
     */
    public static function indexOrganizationPredicate(string $state, array $eligibleIds, string $alias = 'pp'): array
    {
        $column = ($alias !== '' ? $alias . '.' : '') . 'organization_id';
        $legacyPart = '(' . $column . ' IS NULL)';
        $ids = [];
        if ($state === 'ok') {
            foreach ($eligibleIds as $candidate) {
                $id = self::strictPositiveId($candidate);
                if ($id !== null) {
                    $ids[$id] = $id;
                }
            }
            $ids = array_values($ids);
            sort($ids, SORT_NUMERIC);
        }

        if ($ids === []) {
            return ['sql' => $legacyPart, 'params' => []];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        return [
            'sql' => '(' . $legacyPart . ' OR ' . $column . ' IN (' . $placeholders . '))',
            'params' => $ids,
        ];
    }

    /**
     * Non-blocking machine-compatibility advisory for plan creation (Pass 379).
     *
     * Empty string means no advisory: invalid ids, unreadable mapping
     * evidence (fail-open), no active part-machine mappings for the
     * product (unmapped = unrestricted), or the selected machine is among
     * the active mapped machines. Otherwise returns a warning suffix for
     * the creation flash — plans are never blocked by machine mapping.
     */
    public static function machineMappingAdvisory(int $productId, int $machineId): string
    {
        if ($productId <= 0 || $machineId <= 0) {
            return '';
        }
        try {
            $rows = \App\Core\DB::fetchAll(
                'SELECT machine_id FROM part_machine_map WHERE product_id = ? AND COALESCE(is_active, 1) = 1',
                [$productId]
            ) ?: [];
        } catch (\Throwable) {
            return '';
        }
        if ($rows === []) {
            return '';
        }
        foreach ($rows as $row) {
            if ((int)($row['machine_id'] ?? 0) === $machineId) {
                return '';
            }
        }
        return ' Machine advisory (non-blocking): selected machine is not in the active part-machine map for this part.';
    }

    /**
     * Product supply_mode for stage-sourcing resolution (Pass 380).
     * Fail-open: unreadable/missing evidence returns '' (callers treat
     * only an exact 'third_party' as third-party production).
     */
    public static function productSupplyMode(int $productId): string
    {
        if ($productId <= 0) {
            return '';
        }
        try {
            $row = \App\Core\DB::fetchOne('SELECT supply_mode FROM products WHERE id = ? LIMIT 1', [$productId]);
        } catch (\Throwable) {
            return '';
        }
        return is_array($row) ? strtolower(trim((string)($row['supply_mode'] ?? ''))) : '';
    }

    private static function strictPositiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : (int)$id;
    }
}
