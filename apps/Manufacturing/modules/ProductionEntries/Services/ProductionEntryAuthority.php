<?php

declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use App\Core\AclPolicy;
use App\Core\Auth;
use App\Core\EntityContext;
use App\Core\EntityWorkflowGuard;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Base\Services\UserDashboardAssignmentService;
use Plugins\ProductionEntries\ProductionEntryPolicies;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryPolicies.php';

/**
 * OH-MFG-POSTING-AUTHORITY-01 authority for ProductionEntry lifecycle actions.
 *
 * A transition requires: a registered workflow transition, an editable row,
 * the matching capability from the existing ACL, an explicit per-user (or
 * explicitly assigned profile) grant, and applicable organization /
 * assignment scope. Automatic role-matrix inheritance is not sufficient.
 */
final class ProductionEntryAuthority
{
    public const CAP_REVIEW = 'manufacturing.production_entry.review';
    public const CAP_POST = 'manufacturing.production_entry.post';

    /**
     * @return array{allowed:bool,reason:string,capability:?string}
     */
    public static function authorizeTransition(
        array $entry,
        string $targetStatus,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $aclChecker = null,
        ?callable $assignmentContextResolver = null,
        ?callable $organizationScopeResolver = null
    ): array {
        $user = $user ?? Auth::user();
        $userArr = is_array($user) ? $user : [];
        $from = trim((string)($entry['status'] ?? ''));
        $target = trim($targetStatus);
        $capability = self::capabilityForTransition($from, $target);
        if ($capability === null) {
            return self::deny('transition_not_authorized');
        }

        $allowed = (new EntityWorkflowGuard())->getAllowedTransitions('ProductionEntry', $from);
        if (!in_array($target, $allowed, true)) {
            return self::deny('transition_not_permitted', $capability);
        }
        if (!ProductionEntryPolicies::canEdit($entry, EntityContext::fromUser($userArr))) {
            return self::deny('entry_locked', $capability);
        }

        $checkAcl = $aclChecker ?? static fn (string $cap, array $actor): bool => AclPolicy::can($cap, $actor);
        if (!$checkAcl($capability, $userArr)) {
            return self::deny('capability_denied', $capability);
        }

        $resolveContext = $assignmentContextResolver
            ?? static fn (array $actor): array => class_exists(UserDashboardAssignmentService::class)
                ? UserDashboardAssignmentService::resolveUserContext($actor)
                : [];
        $assignmentContext = $resolveContext($userArr);
        if (!self::explicitlyGranted(is_array($assignmentContext) ? $assignmentContext : null, $capability)) {
            return self::deny('explicit_grant_required', $capability);
        }

        $organizationId = (int)($entry['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            // No approved legacy ownership resolution exists: production_entries
            // organization_id is nullable, Product/creator/assignment are not
            // ownership, and no backfill policy is authorized.
            return self::deny('record_ownership_unproven', $capability);
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn (int $organizationId, array $actor): array => ProductOrganizationScope::resolve(
                $organizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($organizationId, $userArr);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return self::deny('organization_scope_denied', $capability);
        }

        if ($operatorScope !== null) {
            if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
                return self::deny('assignment_scope_denied', $capability);
            }
            $machineIds = array_map('intval', (array)($operatorScope['machine_ids'] ?? []));
            $partIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
            if ($machineIds !== [] && !in_array((int)($entry['machine_id'] ?? 0), $machineIds, true)) {
                return self::deny('assignment_scope_denied', $capability);
            }
            if ($partIds !== [] && !in_array((int)($entry['product_id'] ?? 0), $partIds, true)) {
                return self::deny('assignment_scope_denied', $capability);
            }
        }

        return ['allowed' => true, 'reason' => '', 'capability' => $capability];
    }

    /**
     * Establish ownership for a NEW unlinked administrative entry using the
     * existing organization-selection and Product-admission contracts.
     *
     * @return array{allowed:bool,reason:string,organization_id:int}
     */
    public static function unlinkedCreationOwnership(
        mixed $organizationSelection,
        int $productId,
        ?callable $organizationScopeResolver = null,
        ?callable $productAdmissionResolver = null
    ): array {
        $organizationId = self::positiveId($organizationSelection);
        if ($organizationId === null) {
            return ['allowed' => false, 'reason' => 'organization_selection_required', 'organization_id' => 0];
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn (int $requestedOrganizationId): array => ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): ?array => Auth::user()
            );
        $scope = $resolveOrganization($organizationId);
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof OrganizationMembershipContext
            || $context->organizationId() !== $organizationId) {
            return ['allowed' => false, 'reason' => 'organization_scope_denied', 'organization_id' => 0];
        }
        $admitProduct = $productAdmissionResolver
            ?? static fn (int $requestedProductId, OrganizationMembershipContext $membership): ?array => \Plugins\Products\Services\ProductReadService::findById($requestedProductId, $membership);
        $product = $admitProduct($productId, $context);
        if (!is_array($product)
            || (int)($product['id'] ?? 0) !== $productId
            || (int)($product['organization_id'] ?? 0) !== $organizationId) {
            return ['allowed' => false, 'reason' => 'product_organization_mismatch', 'organization_id' => 0];
        }
        return ['allowed' => true, 'reason' => '', 'organization_id' => $organizationId];
    }

    /**
     * Scope an ordinary edit of an existing entry.
     *
     * Organization-owned entries require membership admission even when the
     * status does not change. Product/machine substitution is additionally
     * checked against the entry organization and the confined assignment
     * scope. Unowned legacy entries cannot have their identity substituted.
     *
     * @return array{allowed:bool,reason:string}
     */
    public static function authorizeEditScope(
        array $existing,
        array $submitted,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $organizationScopeResolver = null,
        ?callable $productAdmissionResolver = null
    ): array {
        $user = $user ?? Auth::user();
        $userArr = is_array($user) ? $user : [];
        $organizationId = (int)($existing['organization_id'] ?? 0);
        $existingProductId = (int)($existing['product_id'] ?? 0);
        $submittedProductId = (int)($submitted['product_id'] ?? 0);
        $submittedMachineId = (int)($submitted['machine_id'] ?? 0);
        $productChanged = $submittedProductId !== $existingProductId;
        $machineChanged = $submittedMachineId !== (int)($existing['machine_id'] ?? 0);

        if ($organizationId <= 0) {
            if ($productChanged || $machineChanged) {
                return ['allowed' => false, 'reason' => 'record_ownership_unproven'];
            }
            return self::authorizeAssignment($operatorScope);
        }

        $resolveOrganization = $organizationScopeResolver
            ?? static fn (int $requestedOrganizationId, array $actor): array => ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($organizationId, $userArr);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return ['allowed' => false, 'reason' => 'organization_scope_denied'];
        }

        if ($productChanged) {
            $admitProduct = $productAdmissionResolver
                ?? static fn (int $requestedProductId, OrganizationMembershipContext $context): ?array => \Plugins\Products\Services\ProductReadService::findById($requestedProductId, $context);
            $product = $admitProduct($submittedProductId, $membership);
            if (!is_array($product)
                || (int)($product['id'] ?? 0) !== $submittedProductId
                || (int)($product['organization_id'] ?? 0) !== $organizationId) {
                return ['allowed' => false, 'reason' => 'product_organization_mismatch'];
            }
        }

        $assignment = self::authorizeAssignment($operatorScope, $submittedMachineId, $submittedProductId);
        if (!$assignment['allowed']) {
            return $assignment;
        }
        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Scope the legacy notes mutation on the confined work-entry surface.
     *
     * @return array{allowed:bool,reason:string}
     */
    public static function authorizeLegacyNotesMutation(
        array $entry,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $organizationScopeResolver = null
    ): array {
        $status = strtolower(trim((string)($entry['status'] ?? '')));
        if (in_array($status, ['posted', 'cancelled'], true)) {
            return ['allowed' => false, 'reason' => 'entry_terminal'];
        }
        $user = $user ?? Auth::user();
        $userArr = is_array($user) ? $user : [];
        $organizationId = (int)($entry['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return ['allowed' => false, 'reason' => 'record_ownership_unproven'];
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn (int $requestedOrganizationId, array $actor): array => ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($organizationId, $userArr);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return ['allowed' => false, 'reason' => 'organization_scope_denied'];
        }
        return self::authorizeAssignment($operatorScope, (int)($entry['machine_id'] ?? 0), (int)($entry['product_id'] ?? 0));
    }

    /**
     * @return array{allowed:bool,reason:string}
     */
    private static function authorizeAssignment(?array $operatorScope, int $machineId = 0, int $productId = 0): array
    {
        if ($operatorScope === null) {
            return ['allowed' => true, 'reason' => ''];
        }
        if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
            return ['allowed' => false, 'reason' => 'assignment_scope_denied'];
        }
        $machineIds = array_map('intval', (array)($operatorScope['machine_ids'] ?? []));
        $partIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
        if ($machineId > 0 && $machineIds !== [] && !in_array($machineId, $machineIds, true)) {
            return ['allowed' => false, 'reason' => 'assignment_scope_denied'];
        }
        if ($productId > 0 && $partIds !== [] && !in_array($productId, $partIds, true)) {
            return ['allowed' => false, 'reason' => 'assignment_scope_denied'];
        }
        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Admission for creating a NEW production entry against an explicit
     * machine/product pair (the confined Work Entry surface). The caller
     * loads the two rows (id, organization_id, is_active); this authority
     * performs no reads of its own.
     *
     * Owned pairs (both records carry the same positive organization)
     * require an identity-matching membership in that organization.
     * Legacy pairs (both records unowned) require only assignment-scope
     * admission, mirroring authorizeEditScope. Mixed owned/legacy pairs,
     * cross-organization pairs, and missing/inactive records are denied.
     * The returned organization_id is stamped on the new entry (0 for the
     * legacy lane).
     *
     * @param array<string,mixed>|null $machine
     * @param array<string,mixed>|null $product
     * @return array{allowed:bool,reason:string,organization_id:int}
     */
    public static function authorizeCreationScope(
        ?array $machine,
        ?array $product,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $organizationScopeResolver = null
    ): array {
        if ($machine === null || $product === null) {
            return ['allowed' => false, 'reason' => 'record_missing', 'organization_id' => 0];
        }
        $machineId = (int)($machine['id'] ?? 0);
        $productId = (int)($product['id'] ?? 0);
        if ($machineId <= 0 || $productId <= 0) {
            return ['allowed' => false, 'reason' => 'record_identity_missing', 'organization_id' => 0];
        }
        if ((int)($machine['is_active'] ?? 0) !== 1 || (int)($product['is_active'] ?? 0) !== 1) {
            return ['allowed' => false, 'reason' => 'record_missing', 'organization_id' => 0];
        }

        $assignment = self::authorizeAssignment($operatorScope, $machineId, $productId);
        if (!$assignment['allowed']) {
            return ['allowed' => false, 'reason' => (string)($assignment['reason'] ?? 'assignment_scope_denied'), 'organization_id' => 0];
        }

        $machineOrganizationId = (int)($machine['organization_id'] ?? 0);
        $productOrganizationId = (int)($product['organization_id'] ?? 0);
        if ($machineOrganizationId <= 0 && $productOrganizationId <= 0) {
            return ['allowed' => true, 'reason' => '', 'organization_id' => 0];
        }
        if ($machineOrganizationId !== $productOrganizationId) {
            return ['allowed' => false, 'reason' => 'organization_mismatch', 'organization_id' => 0];
        }

        $user = $user ?? Auth::user();
        $userArr = is_array($user) ? $user : [];
        $resolveOrganization = $organizationScopeResolver
            ?? static fn (int $requestedOrganizationId, array $actor): array => ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($productOrganizationId, $userArr);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $productOrganizationId) {
            return ['allowed' => false, 'reason' => 'organization_scope_denied', 'organization_id' => 0];
        }
        return ['allowed' => true, 'reason' => '', 'organization_id' => $productOrganizationId];
    }

    /**
     * Linked records must both carry a positive, identical organization.
     */
    public static function linkedOrganizationValid(int $entryOrganizationId, int $planOrganizationId): bool
    {
        return $entryOrganizationId > 0
            && $planOrganizationId > 0
            && $entryOrganizationId === $planOrganizationId;
    }

    public static function capabilityForTransition(string $fromStatus, string $targetStatus): ?string
    {
        $from = trim($fromStatus);
        $target = trim($targetStatus);
        if ($from === 'Draft' && in_array($target, ['Open', 'Cancelled'], true)) {
            return self::CAP_REVIEW;
        }
        if ($from === 'Open' && in_array($target, ['Posted', 'Cancelled'], true)) {
            return self::CAP_POST;
        }
        return null;
    }

    /**
     * Explicit grant only: a per-user permission or an explicitly assigned
     * access profile. Role-matrix inheritance is deliberately excluded.
     *
     * @param array<string,mixed>|null $context
     */
    public static function explicitlyGranted(?array $context, string $capability): bool
    {
        $capability = trim($capability);
        if ($capability === '' || !is_array($context)) {
            return false;
        }
        $permissions = $context['permissions'] ?? [];
        if (is_string($permissions)) {
            $permissions = preg_split('/\s*,\s*/', $permissions) ?: [];
        }
        foreach ((array)$permissions as $permission) {
            if (trim((string)$permission) === $capability) {
                return true;
            }
        }
        $profiles = array_map('strval', (array)($context['access_profiles'] ?? []));
        if ($profiles !== [] && class_exists(UserDashboardAssignmentService::class)) {
            $matrix = UserDashboardAssignmentService::accessProfilePermissionMatrix();
            foreach ($profiles as $profile) {
                if (in_array($capability, (array)($matrix[$profile] ?? []), true)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Creation keeps recording authority: new entries are always Draft.
     * Review/posting happens only through the lifecycle transition authority.
     */
    public static function creationStatus(): string
    {
        return 'Draft';
    }

    /**
     * @return array{allowed:bool,reason:string,capability:?string}
     */
    private static function deny(string $reason, ?string $capability = null): array
    {
        return ['allowed' => false, 'reason' => $reason, 'capability' => $capability];
    }

    private static function positiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        if (preg_match('/^[1-9][0-9]*$/', $trimmed) !== 1) {
            return null;
        }
        $id = filter_var($trimmed, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : (int)$id;
    }
}
