<?php

declare(strict_types=1);

namespace Apps\Procurement\Services;

use App\Core\Auth;
use App\Core\DB;
use Plugins\Organization\Services\OrganizationMembershipRepository;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

/**
 * Procurement operational report data (OH-PROC-REPORT-01).
 *
 * Owns filter normalization, organization-admitted dataset selection at
 * each record's natural grain (requests, purchase-order lines,
 * receipts), exact-decimal quantity summarization, bounded preview, and
 * CSV datasets. Views render prepared evidence only. This service is
 * strictly read-only: it never initializes schema and never mutates;
 * callers gate on ProcurementOverviewService::readReadiness() first.
 *
 * Admission boundaries: organizations are proven by the caller through
 * ProcurementOrganizationScope; this service then admits only rows
 * whose persisted organization matches. Legacy NULL-owned requests and
 * purchase orders never enter an organization dataset through inferred
 * ownership. Receipts carry no organization of their own: theirs is
 * derived exclusively through an admitted purchase order, and a
 * receipt whose populated line reference does not belong to that same
 * purchase order is contradictory evidence, excluded and counted.
 * Quantities are recorded evidence at their own grain and are never
 * summed across unrelated Products into a purchasing total.
 */
final class ProcurementReportService
{
    public const PREVIEW_LIMIT = 25;
    public const MAX_EXPORT_ROWS = 5000;
    private const MAX_PERIOD_DAYS = 366;

    public const REQUEST_STATUSES = ['draft', 'approved', 'closed', 'cancelled'];
    public const PO_STATUSES = ['draft', 'approved', 'issued', 'partial', 'closed', 'cancelled'];
    public const RECEIPT_STATUSES = ['received', 'posted', 'cancelled'];

    /**
     * Normalize report filters. The principal period is inclusive on
     * both ends and applies per dataset to its own event date (request
     * creation, purchase-order date, receipt date), defaulting to the
     * most recent fourteen days including today.
     *
     * @param array<string,mixed> $input
     * @return array{from_date:string,to_date:string,product_id:int,request_status:string,po_status:string,receipt_status:string}
     * @throws \InvalidArgumentException with message 'invalid_filters'
     */
    public static function normalizeFilters(array $input, ?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $toDate = self::filterDate($input['to_date'] ?? null, $today);
        $fromDate = self::filterDate($input['from_date'] ?? null, null);
        if ($fromDate === null) {
            $fromDate = date('Y-m-d', strtotime($toDate . ' -13 days'));
        }
        if ($fromDate > $toDate) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        $spanDays = (int)((strtotime($toDate) - strtotime($fromDate)) / 86400) + 1;
        if ($spanDays > self::MAX_PERIOD_DAYS) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        try {
            $productId = self::strictPositiveId($input['product_id'] ?? null) ?? 0;
        } catch (\Throwable) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        if (array_key_exists('product_id', $input) && $input['product_id'] !== null && $input['product_id'] !== '' && $productId === 0) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'product_id' => $productId,
            'request_status' => self::filterStatus($input['request_status'] ?? null, self::REQUEST_STATUSES),
            'po_status' => self::filterStatus($input['po_status'] ?? null, self::PO_STATUSES),
            'receipt_status' => self::filterStatus($input['receipt_status'] ?? null, self::RECEIPT_STATUSES),
        ];
    }

    /**
     * Validate a report date filter as a strict calendar date.
     *
     * Null/empty use the caller's default; malformed or non-calendar
     * values throw `invalid_filters` instead of being coerced.
     */
    private static function filterDate(mixed $value, ?string $default): ?string
    {
        if ($value === null || $value === '') {
            return $default;
        }
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        if (!checkdate($month, $day, $year)) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        return $value;
    }

    /**
     * Validate a report status filter against a fixed vocabulary.
     *
     * Null/empty/blank mean unfiltered (''); non-strings and
     * out-of-vocabulary values throw `invalid_filters` instead of
     * silently widening the report.
     *
     * @param array<int,string> $vocabulary
     */
    private static function filterStatus(mixed $value, array $vocabulary): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!is_string($value)) {
            throw new \InvalidArgumentException('invalid_filters');
        }
        $status = strtolower(trim($value));
        if ($status !== '' && !in_array($status, $vocabulary, true)) {
            throw new \InvalidArgumentException('invalid_filters');
        }

        return $status;
    }

    /**
     * Enumerate the authenticated user's eligible organizations through
     * the existing membership repository/resolver contract. Malformed
     * and unavailable evidence are distinguished from a legitimate empty
     * membership set; all are fail-closed at the admission boundary.
     *
     * @return array{state:string,ids:array<int,int>}
     */
    public static function eligibleMembershipsForCurrentUser(): array
    {
        $user = Auth::user();
        $userId = self::strictPositiveId(is_array($user) ? ($user['id'] ?? null) : null);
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
     * Pure absent-selection decision: one eligible organization is
     * auto-admitted (membership still proven by the caller), multiple
     * require an explicit choice, none means required, and
     * malformed/unavailable evidence fails closed.
     *
     * @param array<int,mixed> $ids
     * @return array{action:string,organization_id:int}
     */
    public static function absentSelectionDecision(string $enumerationState, array $ids): array
    {
        if ($enumerationState !== 'ok') {
            return ['action' => 'denied', 'organization_id' => 0];
        }
        $clean = [];
        foreach ($ids as $candidate) {
            $id = self::strictPositiveId($candidate);
            if ($id !== null) {
                $clean[$id] = $id;
            }
        }
        $clean = array_values($clean);
        if ($clean === []) {
            return ['action' => 'required', 'organization_id' => 0];
        }
        if (count($clean) === 1) {
            return ['action' => 'auto', 'organization_id' => $clean[0]];
        }

        return ['action' => 'required', 'organization_id' => 0];
    }

    /**
     * Independent module access through the established platform
     * module-eligibility contract (no new permission key).
     */
    public static function moduleAccessible(?array $user, string $moduleKey): bool
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0
            || !function_exists('platform_user_context_contract')
            || !function_exists('platform_user_access_policy_contract')) {
            return false;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
            $apps = array_map(
                static fn ($value): string => strtolower(trim((string)$value)),
                (array)($context['active_assigned_apps'] ?? $context['assigned_apps'] ?? [])
            );
            $policy = platform_user_access_policy_contract();

            return in_array('procurement', $apps, true)
                && $policy->isAppEnabled('procurement')
                && $policy->canAccessModule($user, $moduleKey);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Purchase-request dataset for one admitted organization. The linked
     * purchase order is the latest order whose persisted organization
     * agrees with the request; any other linkage is not presented.
     *
     * @param array<string,mixed> $filters Normalized filters.
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function requestsDataset(int $organizationId, array $filters, int $limit, bool $discloseLinkedPo = true): array
    {
        $conditions = [
            'r.organization_id = ?',
            'r.created_at >= ?',
            'r.created_at < DATE_ADD(?, INTERVAL 1 DAY)',
        ];
        $params = [$organizationId, $filters['from_date'] . ' 00:00:00', $filters['to_date']];
        if (($filters['request_status'] ?? '') !== '') {
            $conditions[] = 'LOWER(COALESCE(r.request_status, \'\')) = ?';
            $params[] = $filters['request_status'];
        }
        if ((int)($filters['product_id'] ?? 0) > 0) {
            $conditions[] = 'r.product_id = ?';
            $params[] = (int)$filters['product_id'];
        }

        $rows = DB::fetchAll(
            'SELECT r.id, r.request_ref, r.product_id, NULL AS parts_number, NULL AS parts_name,
                    r.requested_qty, r.request_status, r.needed_date, r.created_at,
                    r.source_app, r.source_ref_type, r.source_ref_id,
                    ' . ($discloseLinkedPo
                        ? 'po.id AS linked_po_id, po.po_ref AS linked_po_ref, po.po_status AS linked_po_status'
                        : 'NULL AS linked_po_id, NULL AS linked_po_ref, NULL AS linked_po_status') . '
             FROM procurement_requests r
             LEFT JOIN (
                 SELECT request_id, MAX(id) AS id
                 FROM procurement_purchase_orders
                 WHERE request_id IS NOT NULL
                 GROUP BY request_id
             ) latest_po ON latest_po.request_id = r.id
             LEFT JOIN procurement_purchase_orders po
                    ON po.id = latest_po.id AND po.organization_id = r.organization_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY r.created_at DESC, r.id DESC
             LIMIT ' . ($limit + 1),
            $params
        ) ?: [];

        $rows = self::fillProductLabels($rows, $organizationId);

        return self::bounded($rows, $limit);
    }

    /**
     * Purchase-order-line dataset for one admitted organization. Each
     * row is one persisted line; posted received quantity is summed
     * only from receipts whose line reference belongs to this purchase
     * order (the existing posted-receipt contract).
     *
     * @param array<string,mixed> $filters Normalized filters.
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function ordersDataset(int $organizationId, array $filters, int $limit, bool $discloseRequest = true, bool $discloseSupplier = true): array
    {
        $conditions = [
            'po.organization_id = ?',
            'po.order_date >= ?',
            'po.order_date <= ?',
            // A populated request reference must identify an existing
            // request in the same organization; dangling or cross-
            // organization references are contradictory evidence and
            // never enter the valid dataset. Genuinely absent references
            // remain legitimate standalone purchase orders.
            '(po.request_id IS NULL OR EXISTS (SELECT 1 FROM procurement_requests rx WHERE rx.id = po.request_id AND rx.organization_id = po.organization_id))',
        ];
        $params = [$organizationId, $filters['from_date'], $filters['to_date']];
        if (($filters['po_status'] ?? '') !== '') {
            $conditions[] = 'LOWER(COALESCE(po.po_status, \'\')) = ?';
            $params[] = $filters['po_status'];
        }
        if ((int)($filters['product_id'] ?? 0) > 0) {
            $conditions[] = 'l.product_id = ?';
            $params[] = (int)$filters['product_id'];
        }

        $rows = DB::fetchAll(
            'SELECT po.id AS po_id, po.po_ref, po.po_status, po.order_date, po.expected_date,
                    po.request_id, ' . ($discloseRequest ? 'r.request_ref' : 'NULL AS request_ref') . ',
                    ' . ($discloseSupplier ? "COALESCE(s.supplier_name, '') AS supplier_name" : "'' AS supplier_name") . ',
                    l.id AS line_id, l.product_id, NULL AS parts_number, NULL AS parts_name,
                    l.ordered_qty, l.line_status,
                    COALESCE(posted.posted_qty, 0) AS line_posted_received_qty
             FROM procurement_purchase_orders po
             INNER JOIN procurement_purchase_order_lines l ON l.po_id = po.id
             LEFT JOIN procurement_suppliers s ON s.id = po.supplier_id
             LEFT JOIN procurement_requests r
                    ON r.id = po.request_id AND r.organization_id = po.organization_id
             LEFT JOIN (
                 SELECT rc.po_line_id, SUM(rc.received_qty) AS posted_qty
                 FROM procurement_receipts rc
                 INNER JOIN procurement_purchase_order_lines lx
                        ON lx.id = rc.po_line_id AND lx.po_id = rc.po_id
                 WHERE rc.po_line_id IS NOT NULL
                   AND LOWER(COALESCE(rc.receipt_status, \'\')) = \'posted\'
                 GROUP BY rc.po_line_id
             ) posted ON posted.po_line_id = l.id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY po.order_date DESC, po.id DESC, l.id ASC
             LIMIT ' . ($limit + 1),
            $params
        ) ?: [];

        $bounded = self::bounded($rows, $limit);
        foreach ($bounded['rows'] as &$row) {
            $row['outstanding_qty'] = self::lineOutstandingText($row);
        }
        unset($row);
        $bounded['rows'] = self::fillProductLabels($bounded['rows'], $organizationId);

        return $bounded;
    }

    /**
     * Receipt dataset for one admitted organization, derived through
     * the admitted purchase order. Receipts whose populated line
     * reference does not belong to that purchase order are excluded
     * from valid evidence and counted separately.
     *
     * @param array<string,mixed> $filters Normalized filters.
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool,contradictory_rows:int}
     */
    public static function receiptsDataset(int $organizationId, array $filters, int $limit, bool $disclosePurchaseOrder = true): array
    {
        $conditions = [
            'po.organization_id = ?',
            'rc.receipt_date >= ?',
            'rc.receipt_date <= ?',
            '(po.request_id IS NULL OR EXISTS (SELECT 1 FROM procurement_requests rx WHERE rx.id = po.request_id AND rx.organization_id = po.organization_id))',
        ];
        $params = [$organizationId, $filters['from_date'], $filters['to_date']];
        if (($filters['receipt_status'] ?? '') !== '') {
            $conditions[] = 'LOWER(COALESCE(rc.receipt_status, \'\')) = ?';
            $params[] = $filters['receipt_status'];
        }
        if ((int)($filters['product_id'] ?? 0) > 0) {
            $conditions[] = 'l.product_id = ?';
            $params[] = (int)$filters['product_id'];
        }
        $lineParity = '(rc.po_line_id IS NULL OR EXISTS (SELECT 1 FROM procurement_purchase_order_lines lx WHERE lx.id = rc.po_line_id AND lx.po_id = rc.po_id))';

        $rows = DB::fetchAll(
            'SELECT rc.id, rc.receipt_ref, rc.po_id, ' . ($disclosePurchaseOrder ? 'po.po_ref, po.po_status' : 'NULL AS po_ref, NULL AS po_status') . ',
                    rc.po_line_id, l.product_id, ' . 'NULL AS parts_number, NULL AS parts_name' . ',
                    rc.received_qty, rc.receipt_date, rc.receipt_status
             FROM procurement_receipts rc
             INNER JOIN procurement_purchase_orders po ON po.id = rc.po_id
             LEFT JOIN procurement_purchase_order_lines l ON l.id = rc.po_line_id AND l.po_id = rc.po_id
             WHERE ' . implode(' AND ', $conditions) . ' AND ' . $lineParity . '
             ORDER BY rc.receipt_date DESC, rc.id DESC
             LIMIT ' . ($limit + 1),
            $params
        ) ?: [];

        $where = implode(' AND ', $conditions);
        $contradictoryRow = DB::fetchOne(
            'SELECT COUNT(*) AS n
             FROM procurement_receipts rc
             INNER JOIN procurement_purchase_orders po ON po.id = rc.po_id
             LEFT JOIN procurement_purchase_order_lines l ON l.id = rc.po_line_id
             WHERE ' . $where . ' AND rc.po_line_id IS NOT NULL
               AND NOT (l.id IS NOT NULL AND l.po_id = rc.po_id)',
            $params
        ) ?: [];
        $contradictoryRows = (int)($contradictoryRow['n'] ?? 0);

        $bounded = self::bounded($rows, $limit);
        $bounded['contradictory_rows'] = $contradictoryRows;
        if ($disclosePurchaseOrder) {
            $bounded['rows'] = self::fillProductLabels($bounded['rows'], $organizationId);
        }

        return $bounded;
    }

    /**
     * Strict exact-reference normalization for trace navigation: absent
     * stays absent; malformed references throw 'invalid_trace' instead
     * of coercing into a different record.
     */
    public static function normalizeTraceReference(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            throw new \InvalidArgumentException('invalid_trace');
        }
        $reference = trim($value);
        if ($reference === '' || strlen($reference) > 60
            || preg_match('/[\x00-\x1F\x7F]/', $reference) === 1
            || preg_match('//u', $reference) !== 1) {
            throw new \InvalidArgumentException('invalid_trace');
        }

        return $reference;
    }

    /**
     * Exact purchasing trace within one admitted organization
     * (OH-PROC-ADMIN-SCOPE-01): request-rooted or PO-rooted current
     * evidence, independent of the report period. The root record must
     * exist in the admitted organization; linked evidence is admitted
     * only through persisted parity (request↔PO organization, receipt
     * line↔PO). Category disclosure is withheld per module access
     * without weakening internal validation. Read-only.
     *
     * @return array{state:string,request:array<string,mixed>|null,purchase_orders:array<int,array<string,mixed>>,orders_truncated:bool}
     */
    public static function exactTrace(
        int $organizationId,
        ?string $requestRef,
        ?string $poRef,
        bool $canRequests,
        bool $canPurchaseOrders,
        bool $canReceipts,
        bool $canSuppliers
    ): array {
        $empty = static fn (string $state): array => [
            'state' => $state,
            'request' => null,
            'purchase_orders' => [],
            'orders_truncated' => false,
        ];
        if ($organizationId <= 0 || (($requestRef === null || $requestRef === '') && ($poRef === null || $poRef === ''))) {
            return $empty('invalid');
        }

        $requestRow = null;
        $poRows = [];
        if (($requestRef !== null && $requestRef !== '') && ($poRef !== null && $poRef !== '')) {
            // Simultaneous roots are ambiguous unless explicitly
            // validated as one consistent request/PO pair; anything
            // else fails closed instead of silently preferring a root.
            if (!$canRequests || !$canPurchaseOrders) {
                return $empty('denied');
            }
            $bothRequest = DB::fetchOne(
                'SELECT id FROM procurement_requests WHERE request_ref = ? AND organization_id = ? LIMIT 1',
                [$requestRef, $organizationId]
            );
            $bothPo = DB::fetchOne(
                'SELECT id, request_id FROM procurement_purchase_orders WHERE po_ref = ? AND organization_id = ? LIMIT 1',
                [$poRef, $organizationId]
            );
            if (!is_array($bothRequest) || !is_array($bothPo)
                || (int)($bothPo['request_id'] ?? 0) !== (int)$bothRequest['id']) {
                return $empty('invalid');
            }
            $poRef = null;
        }
        if ($requestRef !== null && $requestRef !== '') {
            if (!$canRequests) {
                return $empty('denied');
            }
            $requestRow = DB::fetchOne(
                'SELECT r.id, r.request_ref, r.product_id, NULL AS parts_number, NULL AS parts_name,
                        r.requested_qty, r.request_status, r.needed_date, r.created_at
                 FROM procurement_requests r
                 WHERE r.request_ref = ? AND r.organization_id = ?
                 LIMIT 1',
                [$requestRef, $organizationId]
            );
            if (!is_array($requestRow)) {
                return $empty('none');
            }
            $requestRow = self::fillProductLabels([$requestRow], $organizationId)[0];
            if ($canPurchaseOrders) {
                $poRows = DB::fetchAll(
                    'SELECT po.id, po.po_ref, po.po_status, po.order_date, po.expected_date, po.request_id,
                            ' . ($canSuppliers ? "COALESCE(s.supplier_name, '') AS supplier_name" : "'' AS supplier_name") . '
                     FROM procurement_purchase_orders po
                     LEFT JOIN procurement_suppliers s ON s.id = po.supplier_id
                     WHERE po.request_id = ? AND po.organization_id = ?
                     ORDER BY po.id ASC
                     LIMIT 21',
                    [(int)$requestRow['id'], $organizationId]
                ) ?: [];
            }
        } else {
            if (!$canPurchaseOrders) {
                return $empty('denied');
            }
            $poRow = DB::fetchOne(
                'SELECT po.id, po.po_ref, po.po_status, po.order_date, po.expected_date, po.request_id,
                        ' . ($canSuppliers ? "COALESCE(s.supplier_name, '') AS supplier_name" : "'' AS supplier_name") . '
                 FROM procurement_purchase_orders po
                 LEFT JOIN procurement_suppliers s ON s.id = po.supplier_id
                 WHERE po.po_ref = ? AND po.organization_id = ?
                 LIMIT 1',
                [$poRef, $organizationId]
            );
            if (!is_array($poRow)) {
                return $empty('none');
            }
            $poRows = [$poRow];
            // Internal relationship validation is independent of
            // disclosure permission: a populated request reference must
            // exist in this organization even when the actor may not
            // view requests; the details are then withheld.
            if ((int)($poRow['request_id'] ?? 0) > 0) {
                $linkedIdentity = DB::fetchOne(
                    'SELECT id, organization_id FROM procurement_requests WHERE id = ? LIMIT 1',
                    [(int)$poRow['request_id']]
                );
                if (!is_array($linkedIdentity) || (int)($linkedIdentity['organization_id'] ?? 0) !== $organizationId) {
                    return $empty('denied');
                }
                if ($canRequests) {
                    $linkedRequest = DB::fetchOne(
                        'SELECT r.id, r.request_ref, r.product_id, NULL AS parts_number, NULL AS parts_name,
                                r.requested_qty, r.request_status, r.needed_date, r.created_at
                         FROM procurement_requests r
                         WHERE r.id = ? AND r.organization_id = ?
                         LIMIT 1',
                        [(int)$poRow['request_id'], $organizationId]
                    );
                    $requestRow = is_array($linkedRequest) ? self::fillProductLabels([$linkedRequest], $organizationId)[0] : null;
                }
            }
        }

        $ordersTruncated = count($poRows) > 20;
        if ($ordersTruncated) {
            $poRows = array_slice($poRows, 0, 20);
        }

        $purchaseOrders = [];
        foreach ($poRows as $poRow) {
            $poId = (int)($poRow['id'] ?? 0);
            $lines = DB::fetchAll(
                'SELECT l.id AS line_id, l.product_id, NULL AS parts_number, NULL AS parts_name,
                        l.ordered_qty, l.line_status,
                        COALESCE(posted.posted_qty, 0) AS line_posted_received_qty
                 FROM procurement_purchase_order_lines l
                 LEFT JOIN (
                     SELECT rc.po_line_id, SUM(rc.received_qty) AS posted_qty
                     FROM procurement_receipts rc
                     INNER JOIN procurement_purchase_order_lines lx
                            ON lx.id = rc.po_line_id AND lx.po_id = rc.po_id
                     WHERE rc.po_line_id IS NOT NULL
                       AND LOWER(COALESCE(rc.receipt_status, \'\')) = \'posted\'
                     GROUP BY rc.po_line_id
                 ) posted ON posted.po_line_id = l.id
                 WHERE l.po_id = ?
                 ORDER BY l.id ASC
                 LIMIT 51',
                [$poId]
            ) ?: [];
            $linesTruncated = count($lines) > 50;
            if ($linesTruncated) {
                $lines = array_slice($lines, 0, 50);
            }
            $lines = self::fillProductLabels($lines, $organizationId);
            foreach ($lines as &$line) {
                $line['outstanding_qty'] = self::lineOutstandingText($line);
            }
            unset($line);

            $receipts = [];
            if ($canReceipts) {
                $receiptRows = DB::fetchAll(
                    'SELECT rc.id, rc.receipt_ref, rc.po_line_id, l.product_id,
                            NULL AS parts_number, NULL AS parts_name, rc.received_qty, rc.receipt_date, rc.receipt_status
                     FROM procurement_receipts rc
                     LEFT JOIN procurement_purchase_order_lines l
                            ON l.id = rc.po_line_id AND l.po_id = rc.po_id
                     WHERE rc.po_id = ?
                       AND (rc.po_line_id IS NULL OR EXISTS (
                           SELECT 1 FROM procurement_purchase_order_lines lx
                           WHERE lx.id = rc.po_line_id AND lx.po_id = rc.po_id
                       ))
                     ORDER BY rc.id ASC
                     LIMIT 51',
                    [$poId]
                ) ?: [];
                $receiptRows = self::fillProductLabels($receiptRows, $organizationId);
                $receiptsTruncated = count($receiptRows) > 50;
                foreach (array_slice($receiptRows, 0, 50) as $receiptRow) {
                    $receipts[] = [
                        'id' => (int)($receiptRow['id'] ?? 0),
                        'receipt_ref' => (string)($receiptRow['receipt_ref'] ?? ''),
                        'po_line_id' => (int)($receiptRow['po_line_id'] ?? 0),
                        'product_id' => (int)($receiptRow['product_id'] ?? 0),
                        'parts_number' => $canPurchaseOrders ? (string)($receiptRow['parts_number'] ?? '') : '',
                        'parts_name' => $canPurchaseOrders ? (string)($receiptRow['parts_name'] ?? '') : '',
                        'received_qty' => (string)($receiptRow['received_qty'] ?? ''),
                        'receipt_date' => (string)($receiptRow['receipt_date'] ?? ''),
                        'receipt_status' => strtolower(trim((string)($receiptRow['receipt_status'] ?? ''))),
                    ];
                }
            } else {
                $receiptsTruncated = false;
            }

            $purchaseOrders[] = [
                'po' => $poRow,
                'lines' => $lines,
                'lines_truncated' => $linesTruncated,
                'receipts' => $receipts,
                'receipts_truncated' => $receiptsTruncated,
            ];
        }

        return [
            'state' => 'ready',
            'request' => $requestRow,
            'purchase_orders' => $purchaseOrders,
            'orders_truncated' => $ordersTruncated,
        ];
    }

    /**
     * Fill display-only product labels through the Manufacturing-owned
     * Product Catalog read seam (Pass 227). Reports are read-only
     * consumers of owner data: this App never queries the products
     * master directly. Missing/absent-catalog labels stay null,
     * matching the previous LEFT JOIN miss semantics.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    private static function fillProductLabels(array $rows, int $organizationId): array
    {
        if ($rows === [] || $organizationId <= 0) {
            return $rows;
        }
        $productIds = [];
        foreach ($rows as $row) {
            $productId = (int)($row['product_id'] ?? 0);
            if ($productId > 0) {
                $productIds[] = $productId;
            }
        }
        $labels = self::productLabelsByIds($productIds, $organizationId);
        foreach ($rows as &$row) {
            $label = $labels[(int)($row['product_id'] ?? 0)] ?? null;
            $row['parts_number'] = $label['parts_number'] ?? null;
            $row['parts_name'] = $label['parts_name'] ?? null;
        }
        unset($row);
        return $rows;
    }

    /**
     * @param array<int,int> $productIds
     * @return array<int,array{parts_number:mixed,parts_name:mixed}>
     */
    private static function productLabelsByIds(array $productIds, int $organizationId): array
    {
        try {
            $servicePath = APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';
            if (!is_file($servicePath)) {
                return [];
            }
            require_once $servicePath;
            if (!class_exists('\Apps\Catalog\Services\ProductReadService')) {
                return [];
            }
            return \Apps\Catalog\Services\ProductReadService::labelsByIds($productIds, $organizationId);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}
     */
    private static function bounded(array $rows, int $limit): array
    {
        $truncated = count($rows) > $limit;
        if ($truncated) {
            $rows = array_slice($rows, 0, $limit);
        }

        return ['rows' => $rows, 'truncated' => $truncated];
    }

    /**
     * Ordered minus line-posted-received, exact decimal text; null when
     * either quantity is uninterpretable, and a negative result is
     * over-receipt evidence (reported as-is, never clamped).
     *
     * @param array<string,mixed> $row
     */
    public static function lineOutstandingText(array $row): ?string
    {
        $ordered = self::decimalCents($row['ordered_qty'] ?? null);
        $posted = self::decimalCents($row['line_posted_received_qty'] ?? null);
        if ($ordered === null || $posted === null) {
            return null;
        }

        return self::centsToText($ordered - $posted);
    }

    /**
     * Purchase-request summary over prepared rows.
     *
     * @param array<int,array<string,mixed>> $rows
     */
    public static function summarizeRequests(array $rows): array
    {
        $byStatus = array_fill_keys(self::REQUEST_STATUSES, 0);
        $unknownStatus = 0;
        $linkedPo = 0;
        foreach ($rows as $row) {
            $status = strtolower(trim((string)($row['request_status'] ?? '')));
            if (array_key_exists($status, $byStatus)) {
                $byStatus[$status]++;
            } else {
                $unknownStatus++;
            }
            if ((int)($row['linked_po_id'] ?? 0) > 0) {
                $linkedPo++;
            }
        }
        $quantities = self::quantitiesByProduct($rows, 'requested_qty');

        return [
            'total_records' => count($rows),
            'by_status' => $byStatus,
            'unknown_status_records' => $unknownStatus,
            'linked_purchase_orders' => $linkedPo,
            'quantity_by_product' => $quantities['by_product'],
            'incomplete_quantity_rows' => $quantities['incomplete_rows'],
            'totals_overflow' => $quantities['overflow'],
        ];
    }

    /**
     * Purchase-order summary over prepared line rows. Purchase-order
     * counts are distinct orders; quantities remain at line grain and
     * are grouped by Product, never summed across unrelated Products.
     *
     * @param array<int,array<string,mixed>> $rows
     */
    public static function summarizeOrders(array $rows): array
    {
        $poStatusById = [];
        $unknownStatusOrders = 0;
        foreach ($rows as $row) {
            $poId = (int)($row['po_id'] ?? 0);
            if ($poId > 0 && !isset($poStatusById[$poId])) {
                $poStatusById[$poId] = strtolower(trim((string)($row['po_status'] ?? '')));
            }
        }
        $byStatus = array_fill_keys(self::PO_STATUSES, 0);
        foreach ($poStatusById as $status) {
            if (array_key_exists($status, $byStatus)) {
                $byStatus[$status]++;
            } else {
                $unknownStatusOrders++;
            }
        }
        $ordered = self::quantitiesByProduct($rows, 'ordered_qty');
        $posted = self::quantitiesByProduct($rows, 'line_posted_received_qty');
        // Outstanding is computed from validated integer cents over the
        // mutually valid line population only, never by reparsing
        // formatted aggregates (a valid aggregate may exceed the
        // single-column DECIMAL(14,2) range) and never by subtracting
        // independently accumulated partial totals. A Product group
        // with any incomplete line has no complete outstanding balance.
        $completeSums = [];
        $completeLinesByProduct = [];
        $incompleteByProduct = [];
        foreach ($rows as $completeRow) {
            $completeRow = is_array($completeRow) ? $completeRow : [];
            $completeProductId = (int)($completeRow['product_id'] ?? 0);
            $completeKey = $completeProductId > 0 ? (string)$completeProductId : '(none)';
            $completeOrdered = self::decimalCents($completeRow['ordered_qty'] ?? null);
            $completePosted = self::decimalCents($completeRow['line_posted_received_qty'] ?? null);
            if ($completeOrdered === null || $completePosted === null) {
                $incompleteByProduct[$completeKey] = true;
                continue;
            }
            $completeLinesByProduct[$completeKey] = ($completeLinesByProduct[$completeKey] ?? 0) + 1;
            foreach ([['ordered', $completeOrdered], ['posted', $completePosted]] as [$operand, $operandCents]) {
                $sumKey = $operand . ':' . $completeKey;
                $completeSums[$sumKey] ??= 0;
                if ($completeSums[$sumKey] > PHP_INT_MAX - $operandCents) {
                    $incompleteByProduct[$completeKey] = true;
                    continue 2;
                }
                $completeSums[$sumKey] += $operandCents;
            }
        }
        $outstandingByProduct = [];
        $outstandingCompleteByProduct = [];
        foreach ($ordered['by_product_cents'] as $productKey => $orderedCents) {
            $complete = !isset($incompleteByProduct[$productKey])
                && ($completeLinesByProduct[$productKey] ?? 0) > 0
                && isset($completeSums['ordered:' . $productKey], $completeSums['posted:' . $productKey]);
            $outstandingCompleteByProduct[$productKey] = $complete;
            $outstandingByProduct[$productKey] = $complete
                ? self::centsToText($completeSums['ordered:' . $productKey] - $completeSums['posted:' . $productKey])
                : null;
        }
        ksort($outstandingByProduct);
        ksort($outstandingCompleteByProduct);

        return [
            'total_lines' => count($rows),
            'total_purchase_orders' => count($poStatusById),
            'by_status' => $byStatus,
            'unknown_status_purchase_orders' => $unknownStatusOrders,
            'ordered_qty_by_product' => $ordered['by_product'],
            'posted_received_qty_by_product' => $posted['by_product'],
            'outstanding_qty_by_product' => $outstandingByProduct,
            'outstanding_complete_by_product' => $outstandingCompleteByProduct,
            'incomplete_quantity_rows' => max($ordered['incomplete_rows'], $posted['incomplete_rows']),
            'totals_overflow' => $ordered['overflow'] || $posted['overflow'],
        ];
    }

    /**
     * Receipt summary over prepared rows. Recorded quantity counts
     * received+posted receipts; posted quantity counts only posted
     * receipts (the existing PO-status contract); cancelled receipts
     * contribute counts only.
     *
     * @param array<int,array<string,mixed>> $rows
     */
    public static function summarizeReceipts(array $rows, int $contradictoryRows = 0): array
    {
        $byStatus = array_fill_keys(self::RECEIPT_STATUSES, 0);
        $unknownStatus = 0;
        $recordedRows = [];
        $postedRows = [];
        foreach ($rows as $row) {
            $status = strtolower(trim((string)($row['receipt_status'] ?? '')));
            if (array_key_exists($status, $byStatus)) {
                $byStatus[$status]++;
            } else {
                $unknownStatus++;
            }
            if ($status === 'received' || $status === 'posted') {
                $recordedRows[] = $row;
            }
            if ($status === 'posted') {
                $postedRows[] = $row;
            }
        }
        $recorded = self::quantitiesByProduct($recordedRows, 'received_qty');
        $posted = self::quantitiesByProduct($postedRows, 'received_qty');

        return [
            'total_records' => count($rows),
            'by_status' => $byStatus,
            'unknown_status_records' => $unknownStatus,
            'contradictory_line_rows' => $contradictoryRows,
            'recorded_qty_by_product' => $recorded['by_product'],
            'posted_qty_by_product' => $posted['by_product'],
            'incomplete_quantity_rows' => max($recorded['incomplete_rows'], $posted['incomplete_rows']),
            'totals_overflow' => $recorded['overflow'] || $posted['overflow'],
        ];
    }

    /**
     * Exact-decimal quantity sums grouped by Product (never across
     * Products). Unparseable quantities are excluded per value and
     * counted; a product with no parseable value yields a null total.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array{by_product:array<string,?string>,by_product_cents:array<string,?int>,incomplete_rows:int,overflow:bool}
     */
    public static function quantitiesByProduct(array $rows, string $valueKey): array
    {
        $sums = [];
        $parseable = [];
        $incompleteRows = 0;
        $overflow = false;
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $productId = (int)($row['product_id'] ?? 0);
            $key = $productId > 0 ? (string)$productId : '(none)';
            $cents = self::decimalCents($row[$valueKey] ?? null);
            if ($cents === null) {
                $incompleteRows++;
                $sums[$key] ??= 0;
                continue;
            }
            $parseable[$key] = ($parseable[$key] ?? 0) + 1;
            $sums[$key] ??= 0;
            if ($sums[$key] > PHP_INT_MAX - $cents) {
                $overflow = true;
                continue;
            }
            $sums[$key] += $cents;
        }
        $byProduct = [];
        $byProductCents = [];
        foreach ($sums as $key => $cents) {
            $representable = !$overflow && ($parseable[$key] ?? 0) > 0;
            $byProduct[$key] = $representable ? self::centsToText($cents) : null;
            $byProductCents[$key] = $representable ? $cents : null;
        }
        ksort($byProduct);
        ksort($byProductCents);

        return ['by_product' => $byProduct, 'by_product_cents' => $byProductCents, 'incomplete_rows' => $incompleteRows, 'overflow' => $overflow];
    }

    /**
     * @return list<string>
     */
    public static function csvHeaders(string $category): array
    {
        return match ($category) {
            'requests' => [
                'organization_id', 'request_id', 'request_ref', 'product_id', 'parts_number', 'parts_name',
                'requested_qty', 'request_status', 'needed_date', 'created_at',
                'source_app', 'source_ref_type', 'source_ref_id',
                'linked_po_id', 'linked_po_ref', 'linked_po_status',
            ],
            'purchase_orders' => [
                'organization_id', 'po_id', 'po_ref', 'po_status', 'order_date', 'expected_date',
                'supplier_name', 'request_id', 'request_ref',
                'line_id', 'product_id', 'parts_number', 'parts_name', 'line_status',
                'ordered_qty', 'line_posted_received_qty', 'outstanding_qty',
            ],
            default => [
                'organization_id', 'receipt_id', 'receipt_ref', 'po_id', 'po_ref', 'po_status',
                'po_line_id', 'product_id', 'parts_number', 'parts_name',
                'received_qty', 'receipt_date', 'receipt_status',
            ],
        };
    }

    /**
     * @return list<int|string>
     */
    public static function csvRow(string $category, array $row, int $organizationId): array
    {
        return match ($category) {
            'requests' => [
                $organizationId,
                (int)($row['id'] ?? 0),
                self::csvSafeText($row['request_ref'] ?? ''),
                (int)($row['product_id'] ?? 0),
                self::csvSafeText($row['parts_number'] ?? ''),
                self::csvSafeText($row['parts_name'] ?? ''),
                self::csvNumericText($row['requested_qty'] ?? null),
                self::csvSafeText($row['request_status'] ?? ''),
                self::csvSafeText($row['needed_date'] ?? ''),
                self::csvSafeText($row['created_at'] ?? ''),
                self::csvSafeText($row['source_app'] ?? ''),
                self::csvSafeText($row['source_ref_type'] ?? ''),
                self::csvSafeText($row['source_ref_id'] ?? ''),
                (int)($row['linked_po_id'] ?? 0),
                self::csvSafeText($row['linked_po_ref'] ?? ''),
                self::csvSafeText($row['linked_po_status'] ?? ''),
            ],
            'purchase_orders' => [
                $organizationId,
                (int)($row['po_id'] ?? 0),
                self::csvSafeText($row['po_ref'] ?? ''),
                self::csvSafeText($row['po_status'] ?? ''),
                self::csvSafeText($row['order_date'] ?? ''),
                self::csvSafeText($row['expected_date'] ?? ''),
                self::csvSafeText($row['supplier_name'] ?? ''),
                (int)($row['request_id'] ?? 0),
                self::csvSafeText($row['request_ref'] ?? ''),
                (int)($row['line_id'] ?? 0),
                (int)($row['product_id'] ?? 0),
                self::csvSafeText($row['parts_number'] ?? ''),
                self::csvSafeText($row['parts_name'] ?? ''),
                self::csvSafeText($row['line_status'] ?? ''),
                self::csvNumericText($row['ordered_qty'] ?? null),
                self::csvNumericText($row['line_posted_received_qty'] ?? null),
                self::csvNumericText($row['outstanding_qty'] ?? null),
            ],
            default => [
                $organizationId,
                (int)($row['id'] ?? 0),
                self::csvSafeText($row['receipt_ref'] ?? ''),
                (int)($row['po_id'] ?? 0),
                self::csvSafeText($row['po_ref'] ?? ''),
                self::csvSafeText($row['po_status'] ?? ''),
                (int)($row['po_line_id'] ?? 0),
                (int)($row['product_id'] ?? 0),
                self::csvSafeText($row['parts_number'] ?? ''),
                self::csvSafeText($row['parts_name'] ?? ''),
                self::csvNumericText($row['received_qty'] ?? null),
                self::csvSafeText($row['receipt_date'] ?? ''),
                self::csvSafeText($row['receipt_status'] ?? ''),
            ],
        };
    }

    /**
     * Strict DECIMAL(14,2)-style text to integer hundredths without
     * float round-tripping. Negative, malformed, and nonrepresentable
     * values are never valid quantities (null), and integer conversion
     * is bounds-checked before multiplication.
     */
    public static function decimalCents(mixed $value): ?int
    {
        $maxCents = 99999999999999;
        if (is_int($value)) {
            if ($value < 0 || $value > intdiv($maxCents, 100)) {
                return null;
            }

            return $value * 100;
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                return null;
            }
            $value = number_format($value, 2, '.', '');
        }
        if (!is_string($value)) {
            return null;
        }
        $text = trim($value);
        if ($text === '' || preg_match('/^\d+(\.\d{1,2})?$/D', $text) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        if (strlen(ltrim($whole, '0')) > 12) {
            return null;
        }
        $cents = (int)$whole * 100 + (int)str_pad($fraction, 2, '0');

        return $cents <= $maxCents ? $cents : null;
    }

    /** Format integer cents as a signed two-decimal string without float rounding. */
    public static function centsToText(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign . intdiv($absolute, 100) . '.' . str_pad((string)($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Neutralize spreadsheet formula interpretation in untrusted text
     * (same contract as the established operational reports).
     */
    public static function csvSafeText(mixed $value): string
    {
        $text = (string)$value;
        if ($text === '' || is_numeric($text)) {
            return $text;
        }
        $stripped = ltrim($text, " \t\r\n\x0B\x00\x01\x02\x03\x04\x05\x06\x07\x08\x0E\x0F\x10\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1A\x1B\x1C\x1D\x1E\x1F\x7F");
        if ($stripped !== '' && str_contains('=+-@', $stripped[0])) {
            return "'" . $text;
        }

        return $text;
    }

    /**
     * Render a quantity for CSV as canonical cents text when parseable.
     *
     * Unparseable scalars fall back to spreadsheet-safe text; non-scalars
     * and empty values render empty rather than leaking raw structures.
     */
    private static function csvNumericText(mixed $value): string
    {
        $cents = self::decimalCents($value);
        if ($cents !== null) {
            return self::centsToText($cents);
        }

        return is_scalar($value) && (string)$value !== '' ? self::csvSafeText($value) : '';
    }

    /** Required-positive-id parse returning null for malformed values, so callers classify membership/evidence state instead of throwing. */
    private static function strictPositiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : (int)$id;
    }
}
