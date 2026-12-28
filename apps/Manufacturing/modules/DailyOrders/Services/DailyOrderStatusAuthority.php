<?php
declare(strict_types=1);

namespace Plugins\DailyOrders\Services;

use Apps\Platform\Services\OrganizationMembershipContext;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';

/**
 * Pure admission/lifecycle authority for DailyOrder status updates made
 * from the confined Work Entry surface. The owning write remains
 * DailyOrderService::update (entity workflow guard + policies + hooks);
 * this seam decides, before delegation, whether the targeted order may
 * move to the requested canonical status by this actor: lifecycle
 * transitions mirror the DailyOrder entity definition
 * (Open -> InProgress/Cancelled, InProgress -> Fulfilled/Cancelled,
 * terminal states closed), and product admission follows the established
 * owned-or-legacy rule (owned product requires identity-matching
 * membership; legacy product requires assignment part-scope). The caller
 * loads the order and product rows; this authority performs no reads.
 */
final class DailyOrderStatusAuthority
{
    /** @var array<string,array<int,string>> */
    private const TRANSITIONS = [
        'Open' => ['InProgress', 'Cancelled'],
        'InProgress' => ['Fulfilled', 'Cancelled'],
        'Fulfilled' => [],
        'Cancelled' => [],
    ];

    /**
     * @param array<string,mixed>|null $order
     * @param array<string,mixed>|null $product
     * @param array<string,mixed>|null $operatorScope
     * @return array{allowed:bool,reason:string,organization_id:int,from_status:string,to_status:string}
     */
    public static function authorizeStatusUpdate(
        ?array $order,
        ?array $product,
        string $targetStatus,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $organizationScopeResolver = null
    ): array {
        $deny = static fn(string $reason, string $from = '', string $to = ''): array => [
            'allowed' => false,
            'reason' => $reason,
            'organization_id' => 0,
            'from_status' => $from,
            'to_status' => $to,
        ];

        if ($order === null || (int)($order['id'] ?? 0) <= 0) {
            return $deny('record_missing');
        }
        $toStatus = trim($targetStatus);
        if (!in_array($toStatus, ['InProgress', 'Fulfilled', 'Cancelled'], true)) {
            return $deny('transition_denied', '', $toStatus);
        }
        $fromStatus = self::normalizeStatus((string)($order['status'] ?? ''));
        if ($fromStatus === '') {
            return $deny('record_status_unproven', '', $toStatus);
        }
        if (in_array($fromStatus, ['Fulfilled', 'Cancelled'], true)) {
            return $deny('record_terminal', $fromStatus, $toStatus);
        }
        if (!in_array($toStatus, self::TRANSITIONS[$fromStatus] ?? [], true)) {
            return $deny('transition_denied', $fromStatus, $toStatus);
        }

        if ($product === null || (int)($product['id'] ?? 0) <= 0 || (int)($product['is_active'] ?? 0) !== 1) {
            return $deny('record_missing', $fromStatus, $toStatus);
        }
        $productId = (int)$product['id'];
        if ($operatorScope !== null) {
            if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
                return $deny('assignment_scope_denied', $fromStatus, $toStatus);
            }
            $partIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
            if ($partIds !== [] && !in_array($productId, $partIds, true)) {
                return $deny('assignment_scope_denied', $fromStatus, $toStatus);
            }
        }

        $organizationId = (int)($product['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return ['allowed' => true, 'reason' => '', 'organization_id' => 0, 'from_status' => $fromStatus, 'to_status' => $toStatus];
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn(int $requestedOrganizationId, array $actor): array => \Plugins\Products\Services\ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($organizationId, is_array($user) ? $user : []);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return $deny('organization_scope_denied', $fromStatus, $toStatus);
        }
        return ['allowed' => true, 'reason' => '', 'organization_id' => $organizationId, 'from_status' => $fromStatus, 'to_status' => $toStatus];
    }

    /**
     * Map persisted status spellings (including legacy lowercase Work
     * Entry values) onto the canonical lifecycle states. Returns '' for
     * values with no proven lifecycle meaning (e.g. legacy on_hold).
     */
    public static function normalizeStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'open' => 'Open',
            'inprogress', 'in_progress', 'in progress' => 'InProgress',
            'fulfilled', 'closed', 'completed' => 'Fulfilled',
            'cancelled', 'canceled' => 'Cancelled',
            default => '',
        };
    }
}
