<?php

declare(strict_types=1);

namespace Apps\Catalog\Services;

use Apps\Platform\Services\AuthenticatedOrganizationContextResolver;
use Plugins\Organization\Contracts\OrganizationMembershipRepositoryContract;
use Plugins\Organization\Services\OrganizationMembershipRepository;

require_once APP_ROOT . '/apps/Platform/Services/AuthenticatedOrganizationContextResolver.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

/**
 * Catalog-owned adapter over the authoritative Platform context (transferred Pass 232).
 *
 * This validates a selected organization; it never treats request input,
 * creator identity, assignment, item_ref, or Product data as ownership proof.
 */
class ProductOrganizationScope
{
    /**
     * @param mixed $requestedOrganizationId
     * @param callable():(?array<string,mixed>)|null $authenticatedUserProvider
     * @return array<string,mixed>
     */
    public static function resolve(
        mixed $requestedOrganizationId,
        ?callable $authenticatedUserProvider = null,
        ?OrganizationMembershipRepositoryContract $repository = null
    ): array {
        $organizationId = self::positiveId($requestedOrganizationId);
        if ($organizationId === null) {
            return self::denied('invalid_organization_selection');
        }

        try {
            $resolver = new AuthenticatedOrganizationContextResolver(
                $repository ?? new OrganizationMembershipRepository(),
                $authenticatedUserProvider
            );
            return $resolver->resolve($organizationId);
        } catch (\Throwable) {
            return self::denied('organization_context_unavailable');
        }
    }

    /**
     * Classify a resolve() outcome without throwing:
     * - 'resolved': allowed with an identity-matching context.
     * - 'unavailable': malformed/contradictory evidence or unavailable
     *   membership/authentication infrastructure (fail closed).
     * - 'not_member': evidence resolved cleanly but does not admit
     *   this organization.
     *
     * @param array<string,mixed> $scope Result of resolve().
     */
    public static function membershipFailureKind(array $scope): string
    {
        if (($scope['allowed'] ?? false) === true && ($scope['context'] ?? null) !== null) {
            return 'resolved';
        }
        $reason = strtolower(trim((string)($scope['reason_code'] ?? '')));
        $status = strtolower(trim((string)($scope['status'] ?? '')));
        $unavailableReasons = [
            'malformed_evidence',
            'organization_evidence_malformed',
            'organization_evidence_contradictory',
            'invalid_identity',
            'duplicate_active_membership',
            'invalid_authenticated_identity',
            'authentication_unavailable',
            'unauthenticated',
            'membership_evidence_unavailable',
            'organization_context_unavailable',
            'context_integrity_failure',
        ];
        if (in_array($reason, $unavailableReasons, true)
            || in_array($status, ['malformed_evidence', 'ambiguous_membership', 'authentication_unavailable', 'membership_evidence_unavailable', 'context_integrity_failure'], true)
            || str_contains($reason, 'unavailable')
            || str_contains($reason, 'malformed')
            || str_contains($reason, 'contradictory')) {
            return 'unavailable';
        }

        return 'not_member';
    }

    /** Strict positive-id parse for membership evidence; malformed/zero/negative/out-of-range values are null (classified by the caller, never coerced). */
    private static function positiveId(mixed $value): ?int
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

    /** @return array{allowed:false,status:string,reason_code:string,context:null,eligible_organization_ids:array<int,int>} */
    private static function denied(string $reason): array
    {
        return [
            'allowed' => false,
            'status' => $reason,
            'reason_code' => $reason,
            'context' => null,
            'eligible_organization_ids' => [],
        ];
    }
}
