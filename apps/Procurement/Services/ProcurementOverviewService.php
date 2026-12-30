<?php

declare(strict_types=1);

namespace Apps\Procurement\Services;

use App\Core\AuditLogService;
use App\Core\DB;

/**
 * Responsibility: Procurement read model — storage readiness,
 * summaries, latest requests/orders/receipts/transitions, options,
 * and operator-request filter normalization over procurement tables.
 * Layer: Apps\Procurement\Services
 * Dependencies: App\Core\DB, AuditLogService (audit reads).
 * Authorization: organization-scoped reads via
 * ProcurementOrganizationScope at call sites; readiness failures
 * surface as explicit unavailable states, never zeroed data.
 * Key Side Effects: ensureSchema is the only writer (idempotent
 * table preparation on setup/mutation paths); all overview reads
 * are non-mutating.
 * Tables: procurement_suppliers/requests/purchase_orders/receipts
 * (owned by Procurement app).
 */
final class ProcurementOverviewService
{
    /**
     * Read-only storage contract for Procurement GET surfaces.
     *
     * @param null|callable(string,array<int,string>):bool|string $schemaReader
     * @return array{available:bool,audit_available:bool,missing_tables:array<int,string>,incompatible_tables:array<int,string>,optional_sources:array{manufacturing_demands:bool}}
     */
    public static function readReadiness(?callable $schemaReader = null): array
    {
        $schemaReader ??= static fn (string $table, array $columns): string => self::tableShape($table, $columns);
        $required = [
            'procurement_suppliers' => ['id', 'supplier_name', 'supplier_status'],
            'procurement_requests' => [
                'id', 'organization_id', 'request_ref', 'product_id', 'requested_qty', 'needed_date',
                'source_app', 'source_ref_type', 'source_ref_id', 'request_status', 'created_at',
            ],
            'procurement_purchase_orders' => [
                'id', 'organization_id', 'po_ref', 'supplier_id', 'request_id', 'po_status',
                'order_date', 'expected_date', 'created_at',
            ],
            'procurement_purchase_order_lines' => ['id', 'po_id', 'ordered_qty'],
            'procurement_receipts' => [
                'id', 'receipt_ref', 'po_id', 'po_line_id', 'received_qty',
                'receipt_date', 'receipt_status', 'created_at',
            ],
        ];
        $missing = [];
        $incompatible = [];
        foreach ($required as $table => $columns) {
            try {
                $shape = $schemaReader($table, $columns);
                if ($shape === 'missing') {
                    $missing[] = $table;
                } elseif ($shape !== true && $shape !== 'ready') {
                    $incompatible[] = $table;
                }
            } catch (\Throwable) {
                $incompatible[] = $table;
            }
        }

        $auditAvailable = false;
        try {
            $auditShape = $schemaReader('audit_activity_log', [
                'id', 'entity_type', 'entity_id', 'action_name', 'old_state', 'new_state',
                'note_text', 'actor_email', 'actor_display_name', 'app_key', 'created_at',
            ]);
            $auditAvailable = $auditShape === true || $auditShape === 'ready';
        } catch (\Throwable) {
            $auditAvailable = false;
        }

        $manufacturingDemandsAvailable = false;
        try {
            $manufacturingDemandsAvailable = \Apps\Manufacturing\Services\UpstreamSupplyGenerationService::procurementDemandsAvailable();
        } catch (\Throwable) {
            $manufacturingDemandsAvailable = false;
        }

        return [
            'available' => $missing === [] && $incompatible === [],
            'audit_available' => $auditAvailable,
            'missing_tables' => $missing,
            'incompatible_tables' => array_values(array_unique($incompatible)),
            'optional_sources' => [
                'manufacturing_demands' => $manufacturingDemandsAvailable,
            ],
        ];
    }

    /**
     * Compatibility schema for installations that predate the Procurement
     * migration ledger. The Procurement tables intentionally mirror the final
     * state of the migration-owned schema (including organization ownership,
     * indexes, unique keys, and foreign keys) so a schema created here and a
     * schema created by migrations converge. Migration replay tolerates the
     * already-present objects through AppSchemaSyncService's additive policy.
     */
    public static function ensureSchema(): void
    {
        DB::query("CREATE TABLE IF NOT EXISTS procurement_suppliers (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            supplier_code VARCHAR(40) NULL,
            supplier_name VARCHAR(190) NOT NULL,
            contact_name VARCHAR(190) NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(80) NULL,
            supplier_status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_proc_supplier_status (supplier_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        DB::query("CREATE TABLE IF NOT EXISTS procurement_requests (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            organization_id INT NULL,
            request_ref VARCHAR(60) NOT NULL,
            product_id INT NULL,
            requested_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
            needed_date DATE NULL,
            source_app VARCHAR(80) NULL,
            source_ref_type VARCHAR(80) NULL,
            source_ref_id VARCHAR(80) NULL,
            request_status VARCHAR(30) NOT NULL DEFAULT 'draft',
            note TEXT NULL,
            created_by VARCHAR(190) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_proc_request_ref (request_ref),
            KEY idx_proc_request_status (request_status),
            UNIQUE KEY uq_procurement_request_organization (id, organization_id),
            KEY idx_procurement_requests_organization (organization_id),
            CONSTRAINT fk_procurement_requests_organization FOREIGN KEY (organization_id)
                REFERENCES org_companies(id) ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        DB::query("CREATE TABLE IF NOT EXISTS procurement_purchase_orders (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            organization_id INT NULL,
            po_ref VARCHAR(60) NOT NULL,
            supplier_id BIGINT NULL,
            request_id BIGINT NULL,
            po_status VARCHAR(30) NOT NULL DEFAULT 'draft',
            order_date DATE NULL,
            expected_date DATE NULL,
            created_by VARCHAR(190) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_proc_po_ref (po_ref),
            KEY idx_proc_po_status (po_status),
            KEY idx_proc_po_supplier (supplier_id),
            KEY idx_procurement_purchase_orders_organization (organization_id),
            CONSTRAINT fk_procurement_purchase_orders_organization FOREIGN KEY (organization_id)
                REFERENCES org_companies(id) ON DELETE RESTRICT ON UPDATE CASCADE,
            CONSTRAINT fk_procurement_purchase_orders_request_organization FOREIGN KEY (request_id, organization_id)
                REFERENCES procurement_requests(id, organization_id) ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        DB::query("CREATE TABLE IF NOT EXISTS procurement_purchase_order_lines (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            po_id BIGINT NOT NULL,
            product_id INT NULL,
            line_description VARCHAR(255) NULL,
            ordered_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
            unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
            line_status VARCHAR(30) NOT NULL DEFAULT 'open',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_proc_po_line_po (po_id),
            KEY idx_proc_po_line_status (line_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        DB::query("CREATE TABLE IF NOT EXISTS procurement_receipts (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            receipt_ref VARCHAR(60) NOT NULL,
            po_id BIGINT NULL,
            po_line_id BIGINT NULL,
            location_id INT NULL,
            received_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
            receipt_date DATE NULL,
            receipt_status VARCHAR(30) NOT NULL DEFAULT 'received',
            note TEXT NULL,
            created_by VARCHAR(190) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_proc_receipt_ref (receipt_ref),
            KEY idx_proc_receipt_status (receipt_status),
            KEY idx_proc_receipt_po (po_id),
            KEY idx_procurement_receipts_location (location_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Additive location column for pre-existing installs (Pass 460);
        // historical receipts keep NULL (Unlocated) and remain compatible.
        if (DB::fetchOne("SHOW COLUMNS FROM procurement_receipts LIKE 'location_id'") === null) {
            DB::query('ALTER TABLE procurement_receipts ADD COLUMN location_id INT NULL AFTER po_line_id');
        }
    }

    /**
     * Active stock-location options for receipt capture (Pass 460):
     * org-filtered when the PO organization is known; empty when the
     * Ledger location schema is unavailable. Posting re-validates.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function receiptLocationOptions(?int $organizationId = null): array
    {
        if (DB::fetchOne("SHOW TABLES LIKE 'stock_locations'") === null) {
            return [];
        }
        $sql = 'SELECT id, organization_id, code, name FROM stock_locations WHERE is_active = 1';
        $params = [];
        if ($organizationId !== null && $organizationId > 0) {
            $sql .= ' AND organization_id = ?';
            $params[] = $organizationId;
        }
        $sql .= ' ORDER BY organization_id ASC, code ASC LIMIT 1000';
        return DB::fetchAll($sql, $params) ?: [];
    }

    /**
     * Resolve a users-table actor row by email for located stock posting
     * validation (null when no such user exists).
     *
     * @return array<string,mixed>|null
     */
    private static function actorRowByEmail(?string $email): ?array
    {
        $email = trim((string)$email);
        if ($email === '' || DB::fetchOne("SHOW TABLES LIKE 'users'") === null) {
            return null;
        }
        $row = DB::fetchOne('SELECT id, email, username, role, authority_role FROM users WHERE email=? LIMIT 1', [$email]);
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string,int>
     */
    public static function summary(): array
    {
        return [
            'suppliers' => self::safeCount('procurement_suppliers'),
            'requests' => self::safeCount('procurement_requests'),
            'orders' => self::safeCount('procurement_purchase_orders'),
            'receipts' => self::safeCount('procurement_receipts'),
            'pending_requests' => self::safeCountWhere('procurement_requests', "LOWER(COALESCE(request_status,'draft')) IN ('draft','approved')"),
            'open_orders' => self::safeCountWhere('procurement_purchase_orders', "LOWER(COALESCE(po_status,'draft')) IN ('draft','approved','issued','partial')"),
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function latestRequests(int $limit = 20): array
    {
        if (!self::tableExists('procurement_requests')) {
            return [];
        }

        $rows = DB::fetchAll(
            'SELECT id, request_ref, product_id, requested_qty, needed_date, source_app, source_ref_type, source_ref_id, request_status, created_at
             FROM procurement_requests
                         ORDER BY id DESC
             LIMIT ' . max(1, (int)$limit)
        );

        return self::attachTransitions($rows, 'procurement_request');
    }

    /** @var array<int,string> Persisted request status vocabulary. */
    public const OPERATOR_REQUEST_STATUSES = ['draft', 'approved', 'closed', 'cancelled'];

    /** @var array<int,string> Receipt projection filter vocabulary. */
    public const OPERATOR_RECEIPT_FILTERS = ['none', 'received', 'posted', 'cancelled'];

    /**
     * Normalize the read-only operator queue filters without applying any
     * lifecycle meaning. The returned invalid list is intentionally consumed
     * as a fail-closed empty result by the query method.
     *
     * @param array<string,mixed> $input
     * @return array{request_ref:string,status:string,receipt_status:string,needed_date:string,needed_from:string,needed_to:string,invalid:array<int,string>}
     */
    public static function normalizeOperatorRequestFilters(array $input): array
    {
        $invalid = [];
        $requestRef = self::normalizeOperatorFilterText($input['request_ref'] ?? null, 60, 'request_ref', $invalid);
        $status = self::normalizeOperatorFilterText($input['status'] ?? null, 30, 'status', $invalid);
        $receiptStatus = self::normalizeOperatorFilterText($input['receipt_status'] ?? null, 30, 'receipt_status', $invalid);
        $neededDate = self::normalizeOperatorFilterDate($input['needed_date'] ?? null, 'needed_date', $invalid);
        $neededFrom = self::normalizeOperatorFilterDate($input['needed_from'] ?? null, 'needed_from', $invalid);
        $neededTo = self::normalizeOperatorFilterDate($input['needed_to'] ?? null, 'needed_to', $invalid);

        if ($status !== '' && !in_array(strtolower($status), self::OPERATOR_REQUEST_STATUSES, true)) {
            $invalid[] = 'status';
        } else {
            $status = strtolower($status);
        }
        if ($receiptStatus !== '' && !in_array(strtolower($receiptStatus), self::OPERATOR_RECEIPT_FILTERS, true)) {
            $invalid[] = 'receipt_status';
        } else {
            $receiptStatus = strtolower($receiptStatus);
        }
        if ($neededDate !== '' && ($neededFrom !== '' || $neededTo !== '')) {
            $invalid[] = 'needed_date';
        }
        if ($neededFrom !== '' && $neededTo !== '' && $neededFrom > $neededTo) {
            $invalid[] = 'needed_range';
        }

        return [
            'request_ref' => $requestRef,
            'status' => $status,
            'receipt_status' => $receiptStatus,
            'needed_date' => $neededDate,
            'needed_from' => $neededFrom,
            'needed_to' => $neededTo,
            'invalid' => array_values(array_unique($invalid)),
        ];
    }

    /**
     * Read-only operator projection. Ownership is deliberately exact: the
     * value written by the sanctioned authenticated creation paths must equal
     * the canonical authenticated user's email. Blank/legacy ownership never
     * becomes visible through this projection.
     *
     * @param array<string,mixed> $filters
     * @return array{available:bool,rows:array<int,array<string,mixed>>,filters:array<string,mixed>,invalid_filters:array<int,string>}
     */
    /**
     * Readable organization labels for already-admitted eligible ids.
     * Unavailable label storage degrades to opaque ids in presentation,
     * never to invented names.
     *
     * @param array<int,int> $organizationIds
     * @return array<int,string>
     */
    public static function organizationLabels(array $organizationIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $organizationIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rows = DB::fetchAll(
                'SELECT id, company_name FROM org_companies WHERE id IN (' . $placeholders . ')',
                $ids
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
        $labels = [];
        foreach ($rows as $row) {
            $name = trim((string)($row['company_name'] ?? ''));
            if ($name !== '') {
                $labels[(int)($row['id'] ?? 0)] = $name;
            }
        }

        return $labels;
    }

    /**
     * Creator-owned open-request count for one admitted organization
     * (OH-OPS-WORKSPACE-INTEGRATION-01 home tile): the established
     * open definition (draft + approved, matching summary()'s
     * pending_requests predicate) over exact creator and organization
     * predicates. Returns null when read storage is unavailable so
     * callers never fabricate a zero.
     */
    public static function ownedOperatorRequestCount(string $actorEmail, int $organizationId): ?int
    {
        $actorEmail = trim($actorEmail);
        if ($actorEmail === '' || $organizationId <= 0) {
            return null;
        }
        if (($readiness = self::readReadiness())['available'] !== true) {
            return null;
        }
        try {
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS c FROM procurement_requests
                 WHERE created_by = ? AND organization_id = ?
                   AND LOWER(COALESCE(request_status, 'draft')) IN ('draft', 'approved')",
                [$actorEmail, $organizationId]
            );
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($row) || !isset($row['c']) || !is_numeric($row['c'])) {
            return null;
        }

        return (int)$row['c'];
    }

    /**
     * Pure demand→request relationship classification over already
     * fetched candidate rows (OH-OPS-BUSINESS-CONTINUITY-01). Only
     * membership-authorized candidates are disclosed; exactness
     * additionally requires Product parity and parity with the demand
     * Product's current organization. Absence within the authorized
     * population is uniformly no_admitted_match — global existence
     * outside that population is never observable from this result.
     * Mixed exact+inconsistent authorized populations stay visibly
     * mixed, and disclosure is bounded (first 5 authorized rows) with
     * the authorized count reported.
     *
     * @param array<int,array<string,mixed>> $candidates
     * @param array<int,int> $authorizedOrganizationIds
     * @return array{state:string,requests:array<int,array<string,mixed>>,authorized_count:int,requests_truncated:bool}
     */
    public static function classifyDemandLink(array $candidates, int $demandProductId, ?int $demandProductOrganizationId, array $authorizedOrganizationIds): array
    {
        $authorizedOrgSet = [];
        foreach ($authorizedOrganizationIds as $organizationId) {
            $organizationId = (int)$organizationId;
            if ($organizationId > 0) {
                $authorizedOrgSet[$organizationId] = true;
            }
        }
        $authorized = [];
        $exactCount = 0;
        foreach ($candidates as $candidate) {
            if (!is_array($candidate)) {
                continue;
            }
            // Canonical identity evidence only: malformed or coerced
            // identifiers never become authorized relationship rows.
            $candidateId = self::canonicalPositiveId($candidate['id'] ?? null);
            $candidateOrgId = self::canonicalPositiveId($candidate['organization_id'] ?? null);
            $candidateProductId = self::canonicalPositiveId($candidate['product_id'] ?? null);
            if ($candidateId === null || $candidateOrgId === null || $candidateProductId === null
                || !isset($authorizedOrgSet[$candidateOrgId])) {
                continue;
            }
            if (array_key_exists('source_app', $candidate) && $candidate['source_app'] !== 'manufacturing') {
                continue;
            }
            if (array_key_exists('source_ref_type', $candidate) && $candidate['source_ref_type'] !== 'mfg_procurement_demands') {
                continue;
            }
            $isExact = $demandProductOrganizationId !== null
                && $candidateOrgId === $demandProductOrganizationId
                && $candidateProductId === $demandProductId
                && trim((string)($candidate['request_ref'] ?? '')) !== '';
            if ($isExact) {
                $exactCount++;
            }
            $candidate['exact'] = $isExact;
            $authorized[] = $candidate;
        }

        if ($authorized === []) {
            return ['state' => 'no_admitted_match', 'requests' => [], 'authorized_count' => 0, 'requests_truncated' => false];
        }
        $incompleteCount = count($authorized) - $exactCount;
        $state = $exactCount > 0
            ? ($incompleteCount > 0 ? 'mixed' : (count($authorized) > 1 ? 'multiple' : 'exact'))
            : 'incomplete';

        return [
            'state' => $state,
            'requests' => array_slice($authorized, 0, 5),
            'authorized_count' => count($authorized),
            'requests_truncated' => count($authorized) > 5,
        ];
    }

    /**
     * Pure state derivation from complete authorized-population counts
     * (aggregate query), so classification never depends on how many
     * detail rows the bounded preview happened to fetch.
     */
    public static function classifyDemandLinkFromCounts(int $authorizedCount, int $exactCount): string
    {
        if ($authorizedCount <= 0) {
            return 'no_admitted_match';
        }
        if ($exactCount <= 0) {
            return 'incomplete';
        }
        if ($exactCount < $authorizedCount) {
            return 'mixed';
        }

        return $authorizedCount > 1 ? 'multiple' : 'exact';
    }

    /** Strict positive-id parse (canonical decimal strings only); malformed/zero/negative/out-of-range are null for caller classification. */
    private static function canonicalPositiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            return null;
        }
        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $parsed === false ? null : (int)$parsed;
    }

    /**
     * Purchasing-relationship preparation for Manufacturing procurement
     * demands (OH-OPS-BUSINESS-CONTINUITY-01): Procurement-owned read
     * seam used by the Manufacturing Demand Workspace. Disclosure
     * requires procurement.view + Requests module access; eligible
     * organizations are enumerated first and purchasing queries are
     * restricted to that admitted population, so unauthorized
     * relationship existence is never observable. Batched by demand-id
     * set; demand grain is preserved (one entry per demand id).
     *
     * @param array<int,array{id:int,product_id:int,organization_id:?int}> $demands
     * @return array{disclosure_authorized:bool,available:bool,by_demand:array<int,array<string,mixed>>}
     */
    public static function purchasingLinksForManufacturingDemands(array $demands, ?array $user): array
    {
        $denied = ['disclosure_authorized' => false, 'available' => true, 'by_demand' => []];
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return $denied;
        }
        $viewAuthorized = false;
        try {
            $viewAuthorized = \App\Core\AclPolicy::can('procurement.view', $user);
        } catch (\Throwable) {
            $viewAuthorized = false;
        }
        if (!$viewAuthorized || !ProcurementReportService::moduleAccessible($user, 'requests')) {
            return $denied;
        }

        // Identity parity: enumeration below uses Auth::user(); refusal
        // to bind it to the caller-supplied actor fails closed.
        $authUser = \App\Core\Auth::user();
        if (!is_array($authUser) || (int)($authUser['id'] ?? 0) !== (int)$user['id']) {
            return $denied;
        }

        $readiness = self::readReadiness();
        if (($readiness['available'] ?? false) !== true) {
            return ['disclosure_authorized' => true, 'available' => false, 'by_demand' => []];
        }

        $enumeration = ProcurementReportService::eligibleMembershipsForCurrentUser();
        if (($enumeration['state'] ?? '') !== 'ok') {
            return ['disclosure_authorized' => true, 'available' => false, 'by_demand' => []];
        }
        $authorizedOrgIds = array_values(array_filter(array_map('intval', (array)($enumeration['ids'] ?? [])), static fn (int $id): bool => $id > 0));

        $demandIds = [];
        $demandById = [];
        foreach ($demands as $demand) {
            if (!is_array($demand)) {
                continue;
            }
            $demandId = (int)($demand['id'] ?? 0);
            if ($demandId > 0) {
                $demandIds[] = $demandId;
                $demandById[$demandId] = $demand;
            }
        }
        if ($demandIds === []) {
            return ['disclosure_authorized' => true, 'available' => true, 'by_demand' => []];
        }

        if ($authorizedOrgIds === []) {
            $byDemand = [];
            foreach (array_keys($demandById) as $demandId) {
                $byDemand[$demandId] = self::classifyDemandLink([], 0, null, []);
            }

            return ['disclosure_authorized' => true, 'available' => true, 'by_demand' => $byDemand];
        }

        try {
            $organizationPlaceholders = implode(',', array_fill(0, count($authorizedOrgIds), '?'));
            $sourcePlaceholders = implode(',', array_fill(0, count($demandIds), '?'));
            $sourceRefs = array_map(static fn (int $id): string => (string)$id, $demandIds);
            $queryParams = array_merge($authorizedOrgIds, $sourceRefs);

            if (!\Apps\Manufacturing\Services\UpstreamSupplyGenerationService::procurementDemandsAvailable()) {
                return ['disclosure_authorized' => true, 'available' => false, 'by_demand' => []];
            }
            $demandContractRows = \Apps\Manufacturing\Services\UpstreamSupplyGenerationService::procurementDemandsByIds($demandIds);

            // Complete classification counts over the admitted
            // population (canonical source references only), computed
            // at aggregate grain before any bounded detail preview.
            // Demand product/organization evidence comes from the
            // Manufacturing read contract (inner-join semantics: demands
            // without a Product row are omitted from the map and thus
            // from both counts, exactly as the former cross-schema join
            // behaved); exactness is summed in PHP per demand.
            $groupedRows = DB::fetchAll(
                "SELECT r.source_ref_id, r.product_id, r.organization_id,
                        CASE WHEN TRIM(r.request_ref) <> '' THEN 1 ELSE 0 END AS has_ref,
                        COUNT(*) AS authorized_count
                 FROM procurement_requests r
                 WHERE r.source_app = 'manufacturing'
                   AND r.source_ref_type = 'mfg_procurement_demands'
                   AND r.organization_id IN ({$organizationPlaceholders})
                   AND r.source_ref_id IN ({$sourcePlaceholders})
                   AND r.source_ref_id REGEXP '^[1-9][0-9]*$'
                 GROUP BY r.source_ref_id, r.product_id, r.organization_id, has_ref",
                $queryParams
            );
            if (!is_array($groupedRows)) {
                return ['disclosure_authorized' => true, 'available' => false, 'by_demand' => []];
            }
            $aggregateByDemand = [];
            foreach ($groupedRows as $groupedRow) {
                if (!is_array($groupedRow)) {
                    continue;
                }
                $groupedDemandId = self::canonicalPositiveId($groupedRow['source_ref_id'] ?? null);
                if ($groupedDemandId === null || !isset($demandContractRows[$groupedDemandId])) {
                    continue;
                }
                $contractRow = $demandContractRows[$groupedDemandId];
                $groupCount = max(0, (int)($groupedRow['authorized_count'] ?? 0));
                $aggregateByDemand[$groupedDemandId] ??= ['authorized_count' => 0, 'exact_count' => 0];
                $aggregateByDemand[$groupedDemandId]['authorized_count'] += $groupCount;
                if ((int)($groupedRow['has_ref'] ?? 0) === 1
                    && (int)($groupedRow['product_id'] ?? 0) === (int)($contractRow['product_id'] ?? 0)
                    && (int)($groupedRow['organization_id'] ?? 0) === (int)($contractRow['product_organization_id'] ?? 0)) {
                    $aggregateByDemand[$groupedDemandId]['exact_count'] += $groupCount;
                }
            }
            $countsByDemand = [];
            foreach ($aggregateByDemand as $aggregateDemandId => $aggregateCounts) {
                $countsByDemand[(int)$aggregateDemandId] = [
                    'authorized_count' => max(0, (int)$aggregateCounts['authorized_count']),
                    'exact_count' => max(0, (int)$aggregateCounts['exact_count']),
                ];
            }

            // Bounded deterministic detail preview: at most five rows
            // per demand enforced at the query boundary (window
            // partition), so one duplicated demand cannot starve the
            // preview of later demands. Classification above already
            // accounts for the complete admitted population.
            $candidates = DB::fetchAll(
                "SELECT id, request_ref, organization_id, product_id, requested_qty,
                        needed_date, request_status, source_app, source_ref_type, source_ref_id
                 FROM (
                     SELECT r.id, r.request_ref, r.organization_id, r.product_id, r.requested_qty,
                            r.needed_date, r.request_status, r.source_app, r.source_ref_type, r.source_ref_id,
                            ROW_NUMBER() OVER (PARTITION BY r.source_ref_id ORDER BY r.id ASC) AS demand_rn
                     FROM procurement_requests r
                     WHERE r.source_app = 'manufacturing'
                       AND r.source_ref_type = 'mfg_procurement_demands'
                       AND r.organization_id IN ({$organizationPlaceholders})
                       AND r.source_ref_id IN ({$sourcePlaceholders})
                 ) ranked_requests
                 WHERE demand_rn <= 5
                 ORDER BY source_ref_id ASC, id ASC",
                $queryParams
            );
            if (!is_array($candidates)) {
                return ['disclosure_authorized' => true, 'available' => false, 'by_demand' => []];
            }
        } catch (\Throwable) {
            return ['disclosure_authorized' => true, 'available' => false, 'by_demand' => []];
        }

        $candidatesByDemand = [];
        foreach ($candidates as $candidate) {
            // Canonical source identity only: the persisted reference
            // must be exactly the demand's decimal identifier string —
            // padded or otherwise noncanonical values never match
            // through lossy integer conversion.
            $sourceRefId = $candidate['source_ref_id'] ?? null;
            if (!is_string($sourceRefId) || preg_match('/^[1-9][0-9]*$/D', $sourceRefId) !== 1) {
                continue;
            }
            $sourceDemandId = (int)$sourceRefId;
            if ((string)$sourceDemandId !== $sourceRefId || !isset($demandById[$sourceDemandId])) {
                continue;
            }
            $candidatesByDemand[$sourceDemandId][] = $candidate;
        }

        $byDemand = [];
        foreach ($demandById as $demandId => $demand) {
            $productOrganizationId = isset($demand['organization_id']) && $demand['organization_id'] !== null
                ? (int)$demand['organization_id']
                : null;
            $demandProductId = (int)($demand['product_id'] ?? 0);
            $counts = $countsByDemand[$demandId] ?? ['authorized_count' => 0, 'exact_count' => 0];
            $classified = self::classifyDemandLink(
                $candidatesByDemand[$demandId] ?? [],
                $demandProductId,
                $productOrganizationId,
                $authorizedOrgIds
            );
            $byDemand[$demandId] = [
                'state' => self::classifyDemandLinkFromCounts($counts['authorized_count'], $counts['exact_count']),
                'requests' => $classified['requests'],
                'authorized_count' => $counts['authorized_count'],
                'requests_truncated' => $counts['authorized_count'] > count($classified['requests']),
            ];
        }

        return ['disclosure_authorized' => true, 'available' => true, 'by_demand' => $byDemand];
    }

    /**
     * Creator-owned operator request list for one authenticated actor + organization.
     *
     * Ownership (created_by actor email) and organization are resolved
     * before any PO/receipt join, so related lifecycle data can never
     * become a lookup path around ownership. Missing actor/org or
     * unavailable storage returns available=false; invalid filters return
     * rows=[] with invalid_filters so bad input is disclosed instead of
     * silently widening the query. Limit is clamped to 1..50.
     *
     * @param array<string,mixed> $filters
     * @return array<string,mixed>
     */
    public static function ownedOperatorRequests(string $actorEmail, int $limit = 40, array $filters = [], ?int $organizationId = null): array
    {
        $actorEmail = trim($actorEmail);
        $limit = max(1, min(50, $limit));
        $normalizedFilters = self::normalizeOperatorRequestFilters($filters);
        if ($actorEmail === '' || $organizationId === null || $organizationId <= 0) {
            return ['available' => false, 'rows' => [], 'filters' => $normalizedFilters, 'invalid_filters' => []];
        }

        $readiness = self::readReadiness();
        if (($readiness['available'] ?? false) !== true) {
            return ['available' => false, 'rows' => [], 'filters' => $normalizedFilters, 'invalid_filters' => []];
        }
        if ($normalizedFilters['invalid'] !== []) {
            return ['available' => true, 'rows' => [], 'filters' => $normalizedFilters, 'invalid_filters' => $normalizedFilters['invalid']];
        }

        try {
            // Resolve the exact creator-owned request set before joining any
            // purchase-order or receipt data. Related lifecycle state must
            // never become a lookup path around the authenticated ownership
            // predicate.
            $where = ['r.created_by = ?'];
            $params = [$actorEmail];
            $where[] = 'r.organization_id = ?';
            $params[] = $organizationId;
            if ($normalizedFilters['request_ref'] !== '') {
                $where[] = 'LOWER(r.request_ref) LIKE ?';
                $params[] = '%' . strtolower($normalizedFilters['request_ref']) . '%';
            }
            if ($normalizedFilters['status'] !== '') {
                $where[] = 'LOWER(COALESCE(r.request_status, \'draft\')) = ?';
                $params[] = $normalizedFilters['status'];
            }
            if ($normalizedFilters['needed_date'] !== '') {
                $where[] = 'r.needed_date = ?';
                $params[] = $normalizedFilters['needed_date'];
            } else {
                if ($normalizedFilters['needed_from'] !== '') {
                    $where[] = 'r.needed_date >= ?';
                    $params[] = $normalizedFilters['needed_from'];
                }
                if ($normalizedFilters['needed_to'] !== '') {
                    $where[] = 'r.needed_date <= ?';
                    $params[] = $normalizedFilters['needed_to'];
                }
            }
            $ownedRequests =
                'SELECT r.id, r.organization_id, r.request_ref, r.request_status, r.requested_qty,
                        r.needed_date, r.created_at
                 FROM procurement_requests r
                 WHERE ' . implode(' AND ', $where);

            $relatedWhere = [];
            $relatedParams = [];
            if ($normalizedFilters['receipt_status'] !== '') {
                if ($normalizedFilters['receipt_status'] === 'none') {
                    $relatedWhere[] = 'receipt_summary.receipt_count IS NULL';
                } else {
                    $relatedWhere[] = 'LOWER(COALESCE(receipt_summary.latest_receipt_status, \'\')) = ?';
                    $relatedParams[] = $normalizedFilters['receipt_status'];
                }
            }
            $relatedClause = $relatedWhere === [] ? '' : ' WHERE ' . implode(' AND ', $relatedWhere);

            $rows = DB::fetchAll(
                'SELECT r.id, r.request_ref, r.request_status, r.requested_qty,
                        r.needed_date, r.created_at,
                        po.po_ref, po.po_status,
                        receipt_summary.receipt_ref,
                        receipt_summary.receipt_status AS latest_receipt_status,
                        receipt_summary.receipt_count,
                        receipt_summary.posted_received_qty
                 FROM (' . $ownedRequests . ') r
                 LEFT JOIN (
                     SELECT request_id, MAX(id) AS id
                     FROM procurement_purchase_orders
                     WHERE request_id IS NOT NULL
                       AND organization_id = ?
                     GROUP BY request_id
                 ) latest_po ON latest_po.request_id = r.id
                 LEFT JOIN procurement_purchase_orders po
                        ON po.id = latest_po.id AND po.organization_id = r.organization_id
                 LEFT JOIN (
                     SELECT latest.po_id,
                            latest_receipt.receipt_ref,
                            latest_receipt.receipt_status,
                            totals.receipt_count,
                            totals.posted_received_qty
                     FROM (
                         SELECT rc.po_id, MAX(rc.id) AS id
                         FROM procurement_receipts rc
                         WHERE rc.po_id IS NOT NULL
                           AND (rc.po_line_id IS NULL OR EXISTS (
                               SELECT 1 FROM procurement_purchase_order_lines lx
                               WHERE lx.id = rc.po_line_id AND lx.po_id = rc.po_id
                           ))
                         GROUP BY rc.po_id
                     ) latest
                     INNER JOIN procurement_receipts latest_receipt
                         ON latest_receipt.id = latest.id
                     INNER JOIN (
                         SELECT rc.po_id,
                                COUNT(*) AS receipt_count,
                                COALESCE(SUM(
                                    CASE WHEN LOWER(COALESCE(rc.receipt_status, \'\')) = \'posted\'
                                         THEN rc.received_qty ELSE 0 END
                                ), 0) AS posted_received_qty
                         FROM procurement_receipts rc
                         WHERE rc.po_id IS NOT NULL
                           AND (rc.po_line_id IS NULL OR EXISTS (
                               SELECT 1 FROM procurement_purchase_order_lines lx
                               WHERE lx.id = rc.po_line_id AND lx.po_id = rc.po_id
                           ))
                         GROUP BY rc.po_id
                     ) totals ON totals.po_id = latest.po_id
                 ) receipt_summary ON receipt_summary.po_id = po.id' .
                $relatedClause . '
                 ORDER BY r.created_at DESC, r.id DESC
                 LIMIT ' . $limit,
                array_merge($params, [$organizationId], $relatedParams)
            );
        } catch (\Throwable) {
            return ['available' => false, 'rows' => [], 'filters' => $normalizedFilters, 'invalid_filters' => []];
        }

        return ['available' => true, 'rows' => array_values(array_filter(
            (array)$rows,
            static fn ($row): bool => is_array($row) && trim((string)($row['request_ref'] ?? '')) !== ''
        )), 'filters' => $normalizedFilters, 'invalid_filters' => []];
    }

    /**
     * Read one creator-owned request trace through its latest linked PO and
     * bounded receipt history. The request owner is resolved in a derived
     * table before any linked record is joined; the single query avoids N+1
     * receipt access and returns one extra row only to prove truncation.
     *
     * @return array{available:bool,trace:?array<string,mixed>,invalid_reference:bool}
     */
    public static function ownedOperatorRequestTrace(string $actorEmail, string $requestRef, int $receiptLimit = 50, ?int $organizationId = null): array
    {
        $actorEmail = trim($actorEmail);
        $requestRef = trim($requestRef);
        $receiptLimit = max(1, min(50, $receiptLimit));
        if ($actorEmail === '' || $requestRef === '' || $organizationId === null || $organizationId <= 0
            || strlen($requestRef) > 60
            || preg_match('/[\x00-\x1F\x7F]/', $requestRef) === 1
            || preg_match('//u', $requestRef) !== 1
        ) {
            return ['available' => true, 'trace' => null, 'invalid_reference' => true];
        }

        $readiness = self::readReadiness();
        if (($readiness['available'] ?? false) !== true) {
            return ['available' => false, 'trace' => null, 'invalid_reference' => false];
        }

        try {
            $rows = DB::fetchAll(
                'SELECT r.id, r.request_ref, r.request_status, r.requested_qty,
                        r.needed_date, r.created_at,
                        po.id AS po_id, po.po_ref, po.po_status, po.order_date, po.expected_date,
                        rc.id AS receipt_id, rc.receipt_ref, rc.received_qty,
                        rc.receipt_date, rc.receipt_status,
                        COUNT(rc.id) OVER () AS trace_receipt_count,
                        COALESCE(SUM(
                            CASE WHEN LOWER(COALESCE(rc.receipt_status, \'\')) = \'posted\'
                                 THEN rc.received_qty ELSE 0 END
                        ) OVER (), 0) AS trace_posted_received_qty
                 FROM (
                     SELECT r.id, r.request_ref, r.request_status, r.requested_qty,
                            r.needed_date, r.created_at
                     FROM procurement_requests r
                     WHERE r.created_by = ? AND r.request_ref = ? AND r.organization_id = ?
                     LIMIT 1
                 ) r
                  LEFT JOIN procurement_purchase_orders po
                      ON po.request_id = r.id
                     AND po.organization_id = ?
                     AND po.id = (
                         SELECT MAX(po2.id)
                         FROM procurement_purchase_orders po2
                         WHERE po2.request_id = r.id
                           AND po2.organization_id = ?
                     )
                 LEFT JOIN procurement_receipts rc ON rc.po_id = po.id
                     AND (rc.po_line_id IS NULL OR EXISTS (
                         SELECT 1 FROM procurement_purchase_order_lines lx
                         WHERE lx.id = rc.po_line_id AND lx.po_id = rc.po_id
                     ))
                 ORDER BY rc.id ASC
                 LIMIT ' . ($receiptLimit + 1),
                [$actorEmail, $requestRef, $organizationId, $organizationId, $organizationId]
            );
        } catch (\Throwable) {
            return ['available' => false, 'trace' => null, 'invalid_reference' => false];
        }

        if ($rows === []) {
            return ['available' => true, 'trace' => null, 'invalid_reference' => false];
        }

        $first = (array)$rows[0];
        $receiptCount = max(0, (int)($first['trace_receipt_count'] ?? 0));
        $truncated = $receiptCount > $receiptLimit;
        $rows = array_slice($rows, 0, $receiptLimit);
        $receipts = [];
        foreach ($rows as $row) {
            if (!is_array($row) || (int)($row['receipt_id'] ?? 0) <= 0) {
                continue;
            }
            $receipts[] = [
                'id' => (int)$row['receipt_id'],
                'receipt_ref' => (string)($row['receipt_ref'] ?? ''),
                'received_qty' => (string)($row['received_qty'] ?? '0'),
                'receipt_date' => (string)($row['receipt_date'] ?? ''),
                'receipt_status' => strtolower(trim((string)($row['receipt_status'] ?? ''))),
            ];
        }

        return [
            'available' => true,
            'invalid_reference' => false,
            'trace' => [
                'request' => [
                    'id' => (int)($first['id'] ?? 0),
                    'request_ref' => (string)($first['request_ref'] ?? ''),
                    'request_status' => strtolower(trim((string)($first['request_status'] ?? ''))),
                    'requested_qty' => (string)($first['requested_qty'] ?? '0'),
                    'needed_date' => (string)($first['needed_date'] ?? ''),
                    'created_at' => (string)($first['created_at'] ?? ''),
                ],
                'purchase_order' => (int)($first['po_id'] ?? 0) > 0 ? [
                    'id' => (int)$first['po_id'],
                    'po_ref' => (string)($first['po_ref'] ?? ''),
                    'po_status' => strtolower(trim((string)($first['po_status'] ?? ''))),
                    'order_date' => (string)($first['order_date'] ?? ''),
                    'expected_date' => (string)($first['expected_date'] ?? ''),
                ] : null,
                'receipts' => $receipts,
                'receipt_count' => $receiptCount,
                'posted_received_qty' => (string)($first['trace_posted_received_qty'] ?? '0'),
                'receipts_truncated' => $truncated,
                'receipt_limit' => $receiptLimit,
            ],
        ];
    }

    /** @param array<int,string> $invalid */
    private static function normalizeOperatorFilterText($value, int $maxLength, string $key, array &$invalid): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!is_string($value)) {
            $invalid[] = $key;
            return '';
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            $invalid[] = $key;
            return '';
        }
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (strlen($value) > $maxLength || preg_match('//u', $value) !== 1) {
            $invalid[] = $key;
            return '';
        }
        return $value;
    }

    /** @param array<int,string> $invalid */
    private static function normalizeOperatorFilterDate($value, string $key, array &$invalid): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!is_string($value)) {
            $invalid[] = $key;
            return '';
        }
        $value = trim($value);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || $date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
            $invalid[] = $key;
            return '';
        }
        return $value;
    }

    /**
     * Requests eligible for a new manual purchase-order linkage.
     *
     * Historical/request-workflow listings continue to use latestRequests().
     * This source excludes non-approved requests and requests already linked
     * to a purchase order before ordering and applying the result limit.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function eligibleRequestOptions(int $limit = 120): array
    {
        if (!self::tableExists('procurement_requests') || !self::tableExists('procurement_purchase_orders')) {
            return [];
        }

        return DB::fetchAll(
            "SELECT r.id, r.request_ref, r.product_id, r.requested_qty, r.needed_date, r.request_status, r.created_at
             FROM procurement_requests r
             LEFT JOIN procurement_purchase_orders po ON po.request_id = r.id
             WHERE LOWER(COALESCE(r.request_status, 'draft')) = 'approved'
               AND r.organization_id IS NOT NULL
               AND po.id IS NULL
             ORDER BY r.id DESC
             LIMIT " . max(1, (int)$limit)
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function latestOrders(int $limit = 20): array
    {
        if (!self::tableExists('procurement_purchase_orders')) {
            return [];
        }

        $rows = DB::fetchAll(
            'SELECT po.id,
                    po.organization_id,
                    po.po_ref,
                    po.supplier_id,
                    po.request_id,
                    po.po_status,
                    po.order_date,
                    po.expected_date,
                    po.created_at,
                    COALESCE(s.supplier_name, \'\') AS supplier_name,
                    COALESCE(r.request_ref, \'\') AS request_ref
             FROM procurement_purchase_orders po
             LEFT JOIN procurement_suppliers s ON s.id = po.supplier_id
             LEFT JOIN procurement_requests r ON r.id = po.request_id
                         ORDER BY po.id DESC
             LIMIT ' . max(1, (int)$limit)
        );

        return self::attachTransitions($rows, 'procurement_order');
    }

    /**
     * Bounded creator- and organization-owned purchase-order projection.
     *
     * Legacy NULL-owned orders are intentionally excluded. This is additive
     * to the existing administrator list, which retains its established
     * application-authorized visibility.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function ownedPurchaseOrders(string $actorEmail, int $organizationId, int $limit = 40): array
    {
        $actorEmail = trim($actorEmail);
        if ($actorEmail === '' || $organizationId <= 0 || !self::tableExists('procurement_purchase_orders')) {
            return [];
        }

        $rows = DB::fetchAll(
            'SELECT po.id,
                    po.organization_id,
                    po.po_ref,
                    po.supplier_id,
                    po.request_id,
                    po.po_status,
                    po.order_date,
                    po.expected_date,
                    po.created_by,
                    po.created_at,
                    COALESCE(s.supplier_name, \'\') AS supplier_name,
                    COALESCE(r.request_ref, \'\') AS request_ref
             FROM procurement_purchase_orders po
             LEFT JOIN procurement_suppliers s ON s.id = po.supplier_id
             LEFT JOIN procurement_requests r ON r.id = po.request_id
             WHERE po.created_by = ?
               AND po.organization_id = ?
               AND (po.request_id IS NULL OR r.organization_id = po.organization_id)
             ORDER BY po.id DESC
             LIMIT ' . max(1, (int)$limit),
            [$actorEmail, $organizationId]
        );

        return self::attachTransitions($rows, 'procurement_order');
    }

    /**
     * @return array{po_id:int,already_exists:bool}
     */
    public static function createOrderFromApprovedRequest(int $requestId, ?int $supplierId, string $actor): array
    {
        $requestId = (int)$requestId;
        if ($requestId <= 0) {
            throw new \InvalidArgumentException('Invalid request id.');
        }

        $supplierId = $supplierId !== null && $supplierId > 0 ? (int)$supplierId : null;
        self::assertSupplierEligible($supplierId);

        AuditLogService::ensureSchema();
        $db = DB::conn();
        $db->begin_transaction();
        try {
            // Serialize conversion attempts for the same request before the
            // existing-PO check. The request table has no request_id unique
            // constraint on purchase orders, so the row lock is the
            // application-owned idempotency boundary.
            $request = DB::fetchOne(
                'SELECT id, organization_id, request_ref, product_id, requested_qty, needed_date, request_status
                 FROM procurement_requests
                 WHERE id=?
                 LIMIT 1
                 FOR UPDATE',
                [$requestId]
            );
            if (!is_array($request)) {
                throw new \RuntimeException('Request not found.');
            }

            $existingPo = DB::fetchOne(
                'SELECT id, organization_id FROM procurement_purchase_orders WHERE request_id=? LIMIT 1',
                [$requestId]
            );
            if (is_array($existingPo) && (int)($existingPo['id'] ?? 0) > 0) {
                self::assertPurchaseOrderOrganizationMatchesRequest($existingPo, $request);
                $db->commit();
                return ['po_id' => (int)$existingPo['id'], 'already_exists' => true];
            }

            $organizationId = self::requireRequestOrganization($request);

            $requestRef = trim((string)($request['request_ref'] ?? ''));
            if ($requestRef === '') {
                $requestRef = '#' . (string)$requestId;
            }

            $status = strtolower(trim((string)($request['request_status'] ?? 'draft')));
            if ($status !== 'approved') {
                throw new \RuntimeException('Request ' . $requestRef . ' is currently "' . $status . '". Only approved requests can be converted to PO.');
            }

            $poRef = self::nextRef('PO');
            $requestedQty = round(max(0.0, (float)($request['requested_qty'] ?? 0.0)), 2);
            if ($requestedQty <= 0.0) {
                throw new \RuntimeException('Request ' . $requestRef . ' has zero quantity. Update quantity before creating a PO.');
            }

            DB::query(
                'INSERT INTO procurement_purchase_orders (organization_id, po_ref, supplier_id, request_id, po_status, order_date, expected_date, created_by)
                 VALUES (?,?,?,?,?,?,?,?)',
                [
                    $organizationId,
                    $poRef,
                    $supplierId,
                    $requestId,
                    'draft',
                    date('Y-m-d'),
                    self::nullIfBlank((string)($request['needed_date'] ?? '')),
                    self::nullIfBlank($actor),
                ]
            );

            $poId = (int)($db->insert_id ?: 0);
            if ($poId <= 0) {
                throw new \RuntimeException('Failed to create PO from request.');
            }

            DB::query(
                'INSERT INTO procurement_purchase_order_lines (po_id, product_id, line_description, ordered_qty, unit_price, line_status)
                 VALUES (?,?,?,?,?,?)',
                [
                    $poId,
                    self::toPositiveInt($request['product_id'] ?? null),
                    self::nullIfBlank('Auto from request ' . (string)($request['request_ref'] ?? ('#' . $requestId))),
                    $requestedQty,
                    0,
                    'open',
                ]
            );

            self::setRequestStatus($requestId, 'closed', $actor, 'Auto closed after PO creation from approved request.');

            self::recordAudit(
                'procurement_order',
                $poId,
                AuditLogService::EVENT_WORKFLOW,
                AuditLogService::ACTION_CREATED,
                $actor,
                [
                    'app' => 'procurement',
                    'module' => 'orders',
                    'old_state' => 'new',
                    'new_state' => 'draft',
                    'note' => 'PO created from approved request.',
                    'metadata' => [
                        'request_id' => $requestId,
                        'supplier_id' => $supplierId,
                    ],
                ]
            );

            $db->commit();
            return ['po_id' => $poId, 'already_exists' => false];
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function latestReceipts(int $limit = 20): array
    {
        if (!self::tableExists('procurement_receipts')) {
            return [];
        }

        $rows = DB::fetchAll(
            'SELECT rc.id,
                    rc.receipt_ref,
                    rc.po_id,
                    rc.po_line_id,
                    rc.received_qty,
                    rc.receipt_date,
                    rc.receipt_status,
                    rc.created_at,
                    COALESCE(po.po_ref, \'\') AS po_ref,
                    COALESCE(s.supplier_name, \'\') AS supplier_name
             FROM procurement_receipts rc
             LEFT JOIN procurement_purchase_orders po ON po.id = rc.po_id
             LEFT JOIN procurement_suppliers s ON s.id = po.supplier_id
               ORDER BY rc.id DESC
             LIMIT ' . max(1, (int)$limit)
        );

        return self::attachTransitions($rows, 'procurement_receipt');
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function recentTransitions(int $limit = 40): array
    {
        if (!self::tableHasColumns('audit_activity_log', [
            'id', 'entity_type', 'entity_id', 'action_name', 'old_state', 'new_state',
            'note_text', 'actor_email', 'actor_display_name', 'app_key', 'created_at',
        ])) {
            return [];
        }

        $rows = DB::fetchAll(
            'SELECT id, entity_type, entity_id, action_name, old_state, new_state, note_text, actor_email, actor_display_name, created_at
             FROM audit_activity_log
             WHERE LOWER(COALESCE(app_key,\'\')) = ?
             ORDER BY id DESC
             LIMIT ' . max(1, min(200, (int)$limit)),
            ['procurement']
        );

        foreach ($rows as &$row) {
            $actor = trim((string)($row['actor_display_name'] ?? ''));
            if ($actor === '') {
                $actor = trim((string)($row['actor_email'] ?? ''));
            }
            $row['actor_label'] = $actor !== '' ? $actor : 'System';
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function latestManufacturingDemands(int $limit = 20): array
    {
        if (!self::tableHasColumns('procurement_requests', [
            'id', 'request_ref', 'source_app', 'source_ref_type', 'source_ref_id',
        ])) {
            return [];
        }
        if (!class_exists(\Apps\Manufacturing\Services\UpstreamSupplyGenerationService::class)) {
            return [];
        }
        $demands = \Apps\Manufacturing\Services\UpstreamSupplyGenerationService::latestProcurementDemands($limit);
        if ($demands === []) {
            return [];
        }

        $demandIds = array_map(static fn (array $row): string => (string)(int)($row['id'] ?? 0), $demands);
        try {
            $linkedRows = DB::fetchAll(
                "SELECT id, request_ref, source_ref_id
                 FROM procurement_requests
                 WHERE source_app = 'manufacturing'
                   AND source_ref_type = 'mfg_procurement_demands'
                   AND source_ref_id IN (" . implode(',', array_fill(0, count($demandIds), '?')) . ")
                 ORDER BY id ASC",
                $demandIds
            ) ?: [];
        } catch (\Throwable) {
            $linkedRows = [];
        }
        $rows = [];
        foreach ($demands as $demand) {
            $linkedKey = (string)(int)($demand['id'] ?? 0);
            $linked = array_values(array_filter(
                $linkedRows,
                static fn ($linkedRow): bool => is_array($linkedRow) && (string)($linkedRow['source_ref_id'] ?? '') === $linkedKey
            ));
            if ($linked === []) {
                $demand['linked_request_id'] = null;
                $demand['linked_request_ref'] = null;
                $rows[] = $demand;
                continue;
            }
            foreach ($linked as $linkedRow) {
                $demand['linked_request_id'] = $linkedRow['id'] ?? null;
                $demand['linked_request_ref'] = $linkedRow['request_ref'] ?? null;
                $rows[] = $demand;
            }
        }
        return $rows;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function supplierOptions(int $limit = 120): array
    {
        if (!self::tableExists('procurement_suppliers')) {
            return [];
        }

        return DB::fetchAll(
            'SELECT id, supplier_name
             FROM procurement_suppliers
             ORDER BY supplier_name ASC
             LIMIT ' . max(1, (int)$limit)
        );
    }

    /**
     * Supplier options for new purchase-order creation only.
     *
     * Supplier administration continues to use supplierOptions(), which must
     * retain inactive suppliers so they can be reviewed or reactivated.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function eligibleSupplierOptions(int $limit = 120): array
    {
        if (!self::tableExists('procurement_suppliers')) {
            return [];
        }

        return DB::fetchAll(
            "SELECT id, supplier_name
             FROM procurement_suppliers
             WHERE LOWER(TRIM(COALESCE(supplier_status, 'active'))) NOT IN ('inactive', 'disabled', 'blocked')
             ORDER BY supplier_name ASC
             LIMIT " . max(1, (int)$limit)
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public static function createSupplier(array $input, string $actor): void
    {
        $name = trim((string)($input['supplier_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Supplier name is required.');
        }

        // AuditLogService::logEvent() can initialize DDL on its first call;
        // complete that before opening the supplier transaction.
        AuditLogService::ensureSchema();
        $db = DB::conn();
        $db->begin_transaction();
        try {
            DB::query(
                'INSERT INTO procurement_suppliers (supplier_code, supplier_name, contact_name, email, phone, supplier_status)
                 VALUES (?,?,?,?,?,?)',
                [
                    self::nullIfBlank((string)($input['supplier_code'] ?? '')),
                    $name,
                    self::nullIfBlank((string)($input['contact_name'] ?? '')),
                    self::nullIfBlank((string)($input['email'] ?? '')),
                    self::nullIfBlank((string)($input['phone'] ?? '')),
                    self::nullIfBlank((string)($input['supplier_status'] ?? 'active')) ?? 'active',
                ]
            );

            $supplierId = (int)($db->insert_id ?: 0);
            if ($supplierId <= 0) {
                throw new \RuntimeException('Failed to create supplier.');
            }
            $audit = self::recordAudit(
                'procurement_supplier',
                $supplierId,
                AuditLogService::EVENT_WORKFLOW,
                AuditLogService::ACTION_CREATED,
                $actor,
                [
                    'app' => 'procurement',
                    'module' => 'suppliers',
                    'new_state' => (string)($input['supplier_status'] ?? 'active'),
                    'note' => 'Supplier created.',
                    'metadata' => [
                        'supplier_name' => $name,
                    ],
                ]
            );
            if (($audit['ok'] ?? false) !== true) {
                throw new \RuntimeException((string)($audit['message'] ?? 'Supplier creation audit failed.'));
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Update one supplier master row and audit the change.
     *
     * Validates id/name and existence before writing; blank optional
     * fields become NULL (status defaults back to active). Authorization
     * and CSRF remain the controller's responsibility; this service owns
     * persistence + audit.
     *
     * @param array<string,mixed> $input
     */
    public static function updateSupplier(int $id, array $input, string $actor): void
    {
        $id = (int)$id;
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid supplier id.');
        }

        $before = DB::fetchOne('SELECT id, supplier_name FROM procurement_suppliers WHERE id = ? LIMIT 1', [$id]);
        if (!is_array($before) || (int)($before['id'] ?? 0) <= 0) {
            throw new \RuntimeException('Supplier not found.');
        }

        $name = trim((string)($input['supplier_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Supplier name is required.');
        }

        DB::query(
            'UPDATE procurement_suppliers SET supplier_code = ?, supplier_name = ?, contact_name = ?, email = ?, phone = ?, supplier_status = ?, updated_at = NOW() WHERE id = ? LIMIT 1',
            [
                self::nullIfBlank((string)($input['supplier_code'] ?? '')),
                $name,
                self::nullIfBlank((string)($input['contact_name'] ?? '')),
                self::nullIfBlank((string)($input['email'] ?? '')),
                self::nullIfBlank((string)($input['phone'] ?? '')),
                self::nullIfBlank((string)($input['supplier_status'] ?? 'active')) ?? 'active',
                $id,
            ]
        );

        self::recordAudit(
            'procurement_supplier',
            $id,
            AuditLogService::EVENT_WORKFLOW,
            AuditLogService::ACTION_UPDATED,
            $actor,
            [
                'app' => 'procurement',
                'module' => 'suppliers',
                'old_state' => (string)($before['supplier_name'] ?? ''),
                'new_state' => $name,
                'note' => 'Supplier updated.',
                'metadata' => [
                    'supplier_name' => $name,
                    'supplier_code' => (string)($input['supplier_code'] ?? ''),
                ],
            ]
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    public static function createRequest(array $input, string $actor): void
    {
        $organizationId = is_int($input['organization_id'] ?? null) ? $input['organization_id'] : null;
        if ($organizationId === null || $organizationId <= 0) {
            throw new \InvalidArgumentException('Authenticated organization context is required.');
        }
        // Validate and canonicalize before request-reference generation,
        // audit access, or any request mutation. Manual creation keeps the
        // established blank/missing default of draft while accepting the
        // existing request status vocabulary for internal callers.
        $requestStatus = self::normalizeRequestCreationStatus($input['request_status'] ?? null);

        $qty = round(max(0.0, (float)($input['requested_qty'] ?? 0)), 2);
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Requested quantity must be greater than zero.');
        }

        $requestRef = trim((string)($input['request_ref'] ?? ''));
        if ($requestRef === '') {
            $requestRef = self::nextRef('PR');
        }

        // AuditLogService::logEvent() can initialize DDL on its first call;
        // complete that before opening the request transaction.
        AuditLogService::ensureSchema();
        $db = DB::conn();
        $db->begin_transaction();
        try {
            DB::query(
                'INSERT INTO procurement_requests (organization_id, request_ref, product_id, requested_qty, needed_date, source_app, source_ref_type, source_ref_id, request_status, note, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $organizationId,
                    $requestRef,
                    self::toPositiveInt($input['product_id'] ?? null),
                    $qty,
                    self::nullIfBlank((string)($input['needed_date'] ?? '')),
                    self::nullIfBlank((string)($input['source_app'] ?? '')),
                    self::nullIfBlank((string)($input['source_ref_type'] ?? '')),
                    self::nullIfBlank((string)($input['source_ref_id'] ?? '')),
                    $requestStatus,
                    self::nullIfBlank((string)($input['note'] ?? '')),
                    self::nullIfBlank($actor),
                ]
            );

            $requestId = (int)($db->insert_id ?: 0);
            if ($requestId > 0) {
                $audit = self::recordAudit(
                    'procurement_request',
                    $requestId,
                    AuditLogService::EVENT_WORKFLOW,
                    AuditLogService::ACTION_CREATED,
                    $actor,
                    [
                        'app' => 'procurement',
                        'module' => 'requests',
                        'new_state' => $requestStatus,
                        'note' => 'Procurement request created.',
                        'metadata' => [
                            'request_ref' => $requestRef,
                            'organization_id' => $organizationId,
                            'source_app' => (string)($input['source_app'] ?? ''),
                        ],
                    ]
                );
                if (($audit['ok'] ?? false) !== true) {
                    throw new \RuntimeException((string)($audit['message'] ?? 'Request creation audit failed.'));
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * @return array{request_id:int,already_exists:bool}
     */
    public static function intakeFromManufacturingDemand(int $demandId, string $actor, ?int $organizationId = null): array
    {
        if ($organizationId === null || $organizationId <= 0) {
            throw new \InvalidArgumentException('Authenticated organization context is required.');
        }
        if ($demandId <= 0) {
            throw new \InvalidArgumentException('Invalid manufacturing demand id.');
        }
        if (!class_exists(\Apps\Manufacturing\Services\UpstreamSupplyGenerationService::class)
            || !\Apps\Manufacturing\Services\UpstreamSupplyGenerationService::procurementDemandsAvailable()) {
            throw new \RuntimeException('Manufacturing procurement demand table is not available.');
        }

        $existing = DB::fetchOne(
            "SELECT id
             FROM procurement_requests
             WHERE source_app='manufacturing'
               AND source_ref_type='mfg_procurement_demands'
               AND source_ref_id=?
             LIMIT 1",
            [(string)$demandId]
        );
        if (is_array($existing) && (int)($existing['id'] ?? 0) > 0) {
            return ['request_id' => (int)$existing['id'], 'already_exists' => true];
        }

        $row = \Apps\Manufacturing\Services\UpstreamSupplyGenerationService::procurementDemandById($demandId);
        if (!is_array($row)) {
            throw new \RuntimeException('Manufacturing demand not found.');
        }

        $status = strtolower(trim((string)($row['status'] ?? 'draft')));
        if (in_array($status, ['cancelled'], true)) {
            throw new \RuntimeException('Manufacturing demand is cancelled and cannot be imported.');
        }

        DB::query(
            'INSERT INTO procurement_requests (organization_id, request_ref, product_id, requested_qty, needed_date, source_app, source_ref_type, source_ref_id, request_status, note, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [
                $organizationId,
                self::nextRef('PR'),
                self::toPositiveInt($row['product_id'] ?? null),
                round(max(0.0, (float)($row['required_qty'] ?? 0.0)), 2),
                self::nullIfBlank((string)($row['required_date'] ?? '')),
                'manufacturing',
                'mfg_procurement_demands',
                (string)$demandId,
                'draft',
                self::nullIfBlank('Imported from manufacturing demand #' . $demandId . ' [' . (string)($row['route_family'] ?? '') . '] ' . (string)($row['execution_path_label'] ?? '')),
                self::nullIfBlank($actor),
            ]
        );

        $requestId = (int)(DB::conn()->insert_id ?: 0);
        if ($requestId > 0) {
            self::recordAudit(
                'procurement_request',
                $requestId,
                AuditLogService::EVENT_WORKFLOW,
                AuditLogService::ACTION_CREATED,
                $actor,
                [
                    'app' => 'procurement',
                    'module' => 'requests',
                    'new_state' => 'draft',
                    'note' => 'Request imported from manufacturing demand.',
                    'metadata' => [
                        'source_app' => 'manufacturing',
                        'source_ref_type' => 'mfg_procurement_demands',
                        'source_ref_id' => (string)$demandId,
                        'organization_id' => $organizationId,
                    ],
                ]
            );
        }

        return ['request_id' => $requestId, 'already_exists' => false];
    }

    /**
     * @param array<string,mixed> $input
     */
    public static function createOrder(array $input, string $actor): void
    {
        // Validate and canonicalize before supplier/audit setup, transaction
        // opening, or any order/request mutation. Manual creation keeps the
        // established blank/missing default of draft while accepting the
        // existing PO status vocabulary for internal callers.
        $poStatus = self::normalizeOrderCreationStatus($input['po_status'] ?? null);

        $poRef = trim((string)($input['po_ref'] ?? ''));
        if ($poRef === '') {
            $poRef = self::nextRef('PO');
        }

        $requestId = self::toPositiveInt($input['request_id'] ?? null);

        // Validate the selected supplier before schema access, transaction
        // opening, or any order/request/audit mutation. A null supplier keeps
        // the established automatic/omitted supplier behavior.
        self::assertSupplierEligible(self::toPositiveInt($input['supplier_id'] ?? null));
        AuditLogService::ensureSchema();
        $db = DB::conn();
        $db->begin_transaction();
        try {
            $request = self::assertManualOrderRequestEligible($requestId);
            if (!is_array($request)) {
                throw new \RuntimeException('A purchase order must be linked to an organization-owned approved request.');
            }
            $organizationId = self::requireRequestOrganization($request);
            DB::query(
                'INSERT INTO procurement_purchase_orders (organization_id, po_ref, supplier_id, request_id, po_status, order_date, expected_date, created_by)
                 VALUES (?,?,?,?,?,?,?,?)',
                [
                    $organizationId,
                    $poRef,
                    self::toPositiveInt($input['supplier_id'] ?? null),
                    $requestId,
                    $poStatus,
                    self::nullIfBlank((string)($input['order_date'] ?? '')),
                    self::nullIfBlank((string)($input['expected_date'] ?? '')),
                    self::nullIfBlank($actor),
                ]
            );

            $poId = (int)($db->insert_id ?: 0);
            $orderedQty = round(max(0.0, (float)($input['ordered_qty'] ?? 0)), 2);
            if ($poId > 0 && $orderedQty > 0) {
                DB::query(
                    'INSERT INTO procurement_purchase_order_lines (po_id, product_id, line_description, ordered_qty, unit_price, line_status)
                     VALUES (?,?,?,?,?,?)',
                    [
                        $poId,
                        self::toPositiveInt($input['line_product_id'] ?? ($input['product_id'] ?? null)),
                        self::nullIfBlank((string)($input['line_description'] ?? '')),
                        $orderedQty,
                        round(max(0.0, (float)($input['unit_price'] ?? 0)), 2),
                        self::nullIfBlank((string)($input['line_status'] ?? 'open')) ?? 'open',
                    ]
                );
            }

            if ($poId > 0) {
                if ($requestId !== null) {
                    self::setRequestStatus($requestId, 'closed', $actor, 'Auto closed after PO creation.');
                }

                self::recordAudit(
                    'procurement_order',
                    $poId,
                    AuditLogService::EVENT_WORKFLOW,
                    AuditLogService::ACTION_CREATED,
                    $actor,
                    [
                        'app' => 'procurement',
                        'module' => 'orders',
                        'new_state' => $poStatus,
                        'note' => 'Purchase order created.',
                        'metadata' => [
                            'request_id' => $requestId,
                            'supplier_id' => self::toPositiveInt($input['supplier_id'] ?? null),
                        ],
                    ]
                );
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Validate and lock a manually linked request inside the active order
     * transaction. The optional readers exist only for isolated verification.
     *
     * @param null|callable(int):array<string,mixed>|false|null $requestReader
     * @param null|callable(int):array<string,mixed>|false|null $existingPoReader
     * @return null|array<string,mixed>
     */
    public static function assertManualOrderRequestEligible(
        ?int $requestId,
        ?callable $requestReader = null,
        ?callable $existingPoReader = null
    ): ?array {
        if ($requestId === null || $requestId <= 0) {
            return null;
        }

        $readRequest = $requestReader ?? static fn (int $id) => DB::fetchOne(
            'SELECT id, organization_id, request_ref, request_status
             FROM procurement_requests
             WHERE id=?
             LIMIT 1
             FOR UPDATE',
            [$id]
        );
        $request = $readRequest($requestId);
        if (!is_array($request)) {
            throw new \RuntimeException('Request not found.');
        }

        $requestRef = trim((string)($request['request_ref'] ?? ''));
        if ($requestRef === '') {
            $requestRef = '#' . (string)$requestId;
        }
        $status = strtolower(trim((string)($request['request_status'] ?? 'draft')));
        if ($status !== 'approved') {
            throw new \RuntimeException('Request ' . $requestRef . ' is currently "' . $status . '". Only approved requests can be linked to a PO.');
        }

        $readExistingPo = $existingPoReader ?? static fn (int $id) => DB::fetchOne(
            'SELECT id, organization_id FROM procurement_purchase_orders WHERE request_id=? LIMIT 1',
            [$id]
        );
        $existingPo = $readExistingPo($requestId);
        if (is_array($existingPo) && (int)($existingPo['id'] ?? 0) > 0) {
            self::assertPurchaseOrderOrganizationMatchesRequest($existingPo, $request);
            throw new \RuntimeException('Request ' . $requestRef . ' already has a purchase order.');
        }

        return $request;
    }

    /** @param array<string,mixed> $request */
    private static function requireRequestOrganization(array $request): int
    {
        $organizationId = self::toPositiveInt($request['organization_id'] ?? null);
        if ($organizationId === null) {
            throw new \RuntimeException('Request has no verified organization ownership; purchase-order creation is blocked.');
        }

        return $organizationId;
    }

    /**
     * @param array<string,mixed> $purchaseOrder
     * @param array<string,mixed> $request
     */
    private static function assertPurchaseOrderOrganizationMatchesRequest(array $purchaseOrder, array $request): void
    {
        $requestOrganizationId = self::requireRequestOrganization($request);
        $purchaseOrderOrganizationId = self::toPositiveInt($purchaseOrder['organization_id'] ?? null);
        if ($purchaseOrderOrganizationId !== $requestOrganizationId) {
            throw new \RuntimeException('Existing purchase order has no verified organization match for this request.');
        }
    }

    /**
     * Enforce the existing supplier lifecycle rule for new order creation.
     *
     * The optional reader exists only for isolated non-database verification;
     * production uses the existing DB authority. Null preserves the established
     * automatic-supplier path.
     *
     * @param null|callable(int):array<string,mixed>|false|null $supplierReader
     */
    public static function assertSupplierEligible(?int $supplierId, ?callable $supplierReader = null): void
    {
        if ($supplierId === null || $supplierId <= 0) {
            return;
        }

        $reader = $supplierReader ?? static fn (int $id) => DB::fetchOne(
            'SELECT id, supplier_name, supplier_status
             FROM procurement_suppliers
             WHERE id=?
             LIMIT 1',
            [$id]
        );
        $supplier = $reader($supplierId);
        if (!is_array($supplier)) {
            throw new \RuntimeException('Selected supplier was not found. Pick a valid supplier or use Auto supplier.');
        }

        $supplierStatus = strtolower(trim((string)($supplier['supplier_status'] ?? 'active')));
        if (in_array($supplierStatus, ['inactive', 'disabled', 'blocked'], true)) {
            throw new \RuntimeException('Selected supplier is inactive. Choose an active supplier.');
        }
    }

    /**
     * Validate and lock the purchase order used by a new receipt.
     *
     * The injectable reader is limited to isolated contract verification. The
     * production reader retains the row lock required by receipt/status writes.
     *
     * @param null|callable(int):array<string,mixed>|false|null $purchaseOrderReader
     * @return array<string,mixed>
     */
    public static function assertPurchaseOrderExists(int $poId, ?callable $purchaseOrderReader = null): array
    {
        if ($poId <= 0) {
            throw new \InvalidArgumentException('Purchase order reference is required.');
        }

        $reader = $purchaseOrderReader ?? static fn (int $id) => DB::fetchOne(
            'SELECT id FROM procurement_purchase_orders WHERE id=? LIMIT 1 FOR UPDATE',
            [$id]
        );
        $purchaseOrder = $reader($poId);
        if (!is_array($purchaseOrder) || (int)($purchaseOrder['id'] ?? 0) !== $poId) {
            throw new \InvalidArgumentException('Purchase order reference does not exist.');
        }

        return $purchaseOrder;
    }

    /**
     * @param array<string,mixed> $input
     */
    public static function createReceipt(array $input, string $actor): void
    {
        self::ensureSchema();
        // Validate and canonicalize before audit initialization, transaction
        // opening, or any business mutation. Creation intentionally permits
        // the same receipt vocabulary as setReceiptStatus(), including
        // internally supplied posted/cancelled receipts.
        $status = self::normalizeReceiptStatus(
            $input['receipt_status'] ?? null,
            true,
            'Unsupported receipt status.'
        );

        $qty = round(max(0.0, (float)($input['received_qty'] ?? 0)), 2);
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Received quantity must be greater than zero.');
        }

        $poId = self::normalizeReceiptPurchaseOrderId($input['po_id'] ?? null);

        $receiptRef = trim((string)($input['receipt_ref'] ?? ''));
        if ($receiptRef === '') {
            $receiptRef = self::nextRef('RCV');
        }

        $poLineId = self::toPositiveInt($input['po_line_id'] ?? null);

        // Optional stock location (Pass 460): empty means Unlocated legacy
        // behavior; a supplied value must be a positive location identity
        // (existence/activity/organization validated inside the tx below).
        $locationRaw = trim((string)($input['location_id'] ?? ''));
        $locationId = null;
        if ($locationRaw !== '') {
            $locationId = self::toPositiveInt($locationRaw);
            if ($locationId === null) {
                throw new \InvalidArgumentException('Invalid stock location.');
            }
        }

        AuditLogService::ensureSchema();
        $db = DB::conn();
        $db->begin_transaction();
        try {
            // Serialize receipt insertion and aggregate order-status
            // recomputation for one purchase order. Without this lock two
            // posted receipts can each calculate status from a stale snapshot.
            self::assertPurchaseOrderExists($poId);

            if ($poLineId !== null) {
                $line = DB::fetchOne(
                    'SELECT id, po_id FROM procurement_purchase_order_lines WHERE id = ? LIMIT 1',
                    [$poLineId]
                );
                if (!is_array($line) || (int)($line['id'] ?? 0) <= 0) {
                    throw new \InvalidArgumentException('Receipt line reference does not exist.');
                }
                $linePoId = self::toPositiveInt($line['po_id'] ?? null);
                if ($linePoId !== $poId) {
                    throw new \InvalidArgumentException('Receipt line reference does not belong to the selected purchase order.');
                }
            }

            // Required-location rule (Pass 483): a receipt whose PO line
            // resolves to an organization-owned product must name a stock
            // location at creation. Product identity is resolved from the
            // validated line server-side, never from client input. Legacy
            // NULL-org products and no-line/no-product receipts keep the
            // existing NULL (Unlocated) behavior; enforcement is at
            // creation only, so pre-existing NULL drafts remain postable.
            $resolvedProductId = $poLineId !== null ? self::receiptLineProductId($poLineId) : 0;
            $resolvedProductOrganizationId = null;
            $hasResolvedProductRow = false;
            if ($resolvedProductId > 0) {
                $resolvedProductRow = DB::fetchOne('SELECT organization_id FROM products WHERE id=? LIMIT 1', [$resolvedProductId]);
                if (is_array($resolvedProductRow)) {
                    $hasResolvedProductRow = true;
                    $resolvedProductOrganizationId = self::toPositiveInt($resolvedProductRow['organization_id'] ?? null);
                }
            }
            if ($locationId === null && $hasResolvedProductRow && $resolvedProductOrganizationId !== null) {
                throw new \InvalidArgumentException('Stock location is required for organization-owned products.');
            }

            if ($locationId !== null) {
                if (DB::fetchOne("SHOW TABLES LIKE 'stock_locations'") === null) {
                    throw new \RuntimeException('Stock locations are unavailable.');
                }
                $location = DB::fetchOne('SELECT id, organization_id, is_active FROM stock_locations WHERE id=? LIMIT 1', [$locationId]);
                if (!is_array($location) || (int)($location['is_active'] ?? 0) !== 1) {
                    throw new \InvalidArgumentException('Stock location was not found or inactive.');
                }
                $poOrganizationId = self::purchaseOrderOrganizationId($poId);
                if ($poOrganizationId === null || (int)($location['organization_id'] ?? 0) !== $poOrganizationId) {
                    throw new \RuntimeException('Stock location organization does not match the purchase order organization.');
                }
                if ($hasResolvedProductRow && $resolvedProductOrganizationId !== null && (int)($location['organization_id'] ?? 0) !== $resolvedProductOrganizationId) {
                    throw new \RuntimeException('Stock location organization does not match the product organization.');
                }
            }

            DB::query(
                'INSERT INTO procurement_receipts (receipt_ref, po_id, po_line_id, location_id, received_qty, receipt_date, receipt_status, note, created_by)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [
                    $receiptRef,
                    $poId,
                    $poLineId,
                    $locationId,
                    $qty,
                    self::nullIfBlank((string)($input['receipt_date'] ?? '')),
                    $status,
                    self::nullIfBlank((string)($input['note'] ?? '')),
                    self::nullIfBlank($actor),
                ]
            );

            $receiptId = (int)($db->insert_id ?: 0);
            if ($receiptId > 0) {
                self::recordAudit(
                    'procurement_receipt',
                    $receiptId,
                    AuditLogService::EVENT_WORKFLOW,
                    AuditLogService::ACTION_CREATED,
                    $actor,
                    [
                        'app' => 'procurement',
                        'module' => 'receipts',
                        'new_state' => $status,
                        'note' => 'Receipt created.',
                        'metadata' => [
                            'po_id' => self::toPositiveInt($input['po_id'] ?? null),
                            'received_qty' => $qty,
                        ],
                    ]
                );

                if ($status === 'posted') {
                    self::postReceiptToStock($receiptId, $poLineId ?? 0, $qty, $receiptRef, $actor);
                    self::recomputeOrderStatusFromReceipts($poId, $actor);
                }
            }
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Post one posted receipt's quantity into Manufacturing product
     * stock through the owning LedgerMutationService (T4/D5): product-row
     * lock, in-lock balance, idempotent source identity
     * (ProcurementReceipts/receipt id). Receipts without a PO line (or a
     * line without a product) post nothing and stay procurement-side
     * evidence; when Manufacturing is absent the posting is skipped.
     * Must be called inside the caller's transaction.
     */
    private static function postReceiptToStock(int $receiptId, int $poLineId, float $qty, string $receiptRef, ?string $actorEmail = null): void
    {
        if ($receiptId <= 0 || $poLineId <= 0 || $qty <= 0) {
            return;
        }
        $ledgerServicePath = APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';
        if (!is_file($ledgerServicePath)) {
            return;
        }
        $productId = self::receiptLineProductId($poLineId);
        if ($productId <= 0) {
            return;
        }
        // Optional receipt location (Pass 460): threaded into the governed
        // ledger validation inside this posting transaction; NULL keeps
        // legacy Unlocated behavior exactly as before.
        $locationId = null;
        if (DB::fetchOne("SHOW COLUMNS FROM procurement_receipts LIKE 'location_id'") !== null) {
            $receiptRow = DB::fetchOne('SELECT location_id FROM procurement_receipts WHERE id=? LIMIT 1', [$receiptId]);
            $locationId = is_array($receiptRow) && $receiptRow['location_id'] !== null ? (int)$receiptRow['location_id'] : null;
        }
        require_once $ledgerServicePath;
        \Plugins\Ledger\Services\LedgerMutationService::post(
            $productId,
            'IN',
            $qty,
            $receiptRef,
            'ProcurementReceipts',
            $receiptId,
            'Goods receipt posted from procurement.',
            null,
            false,
            null,
            null,
            null,
            null,
            null,
            null,
            true,
            $locationId,
            $locationId !== null ? self::actorRowByEmail($actorEmail) : null
        );
    }

    /**
     * Product id for a PO line (0 when the line/id is invalid or missing).
     *
     * Receipt stock posting resolves the Catalog product through the PO
     * line here; callers treat 0 as "post/reverse nothing".
     */
    private static function receiptLineProductId(int $poLineId): int
    {
        if ($poLineId <= 0) {
            return 0;
        }
        $line = DB::fetchOne('SELECT product_id FROM procurement_purchase_order_lines WHERE id = ? LIMIT 1', [$poLineId]);
        return is_array($line) ? (int)($line['product_id'] ?? 0) : 0;
    }

    /**
     * Compensating stock reversal for a posted receipt leaving `posted`
     * (Pass 216): posts a negative OUT entry through the owning
     * LedgerMutationService under the distinct (ProcurementReceipts,
     * receipt id, OUT) source identity, inside the caller's transaction.
     * Returns whether a reversal was posted. Line-less/product-less
     * receipts posted nothing and reverse nothing.
     */
    private static function reverseReceiptStock(int $receiptId, int $poLineId, float $qty, string $receiptRef, ?string $actorEmail = null): bool
    {
        if ($receiptId <= 0 || $poLineId <= 0 || $qty <= 0) {
            return false;
        }
        $ledgerServicePath = APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';
        if (!is_file($ledgerServicePath)) {
            return false;
        }
        $productId = self::receiptLineProductId($poLineId);
        if ($productId <= 0) {
            return false;
        }
        // Reversal returns stock to the ORIGINAL posted location resolved
        // from the original IN ledger movement (Pass 460) — never from the
        // receipt row's current field, so later edits cannot redirect it.
        $locationId = null;
        if (DB::fetchOne("SHOW COLUMNS FROM stock_ledger_entries LIKE 'location_id'") !== null) {
            $original = DB::fetchOne(
                "SELECT location_id FROM stock_ledger_entries WHERE source_module='ProcurementReceipts' AND source_id=? AND movement_type='IN' ORDER BY id ASC LIMIT 1",
                [$receiptId]
            );
            $locationId = is_array($original) && $original['location_id'] !== null ? (int)$original['location_id'] : null;
        }
        require_once $ledgerServicePath;
        \Plugins\Ledger\Services\LedgerMutationService::post(
            $productId,
            'OUT',
            -$qty,
            $receiptRef,
            'ProcurementReceipts',
            $receiptId,
            'Goods receipt reversal (posting cancelled).',
            null,
            false,
            null,
            null,
            null,
            null,
            null,
            null,
            true,
            $locationId,
            $locationId !== null ? self::actorRowByEmail($actorEmail) : null,
            // Compensating reversal may return stock to a since-deactivated
            // original location (Pass 461); placements remain denied there.
            true
        );
        return true;
    }

    /**
     * Record organization lookups for controller-side mutation admission
     * (Pass 425): the owning organization of a request/PO/receipt, or
     * null when the record is missing or carries no organization
     * (legacy null-organization rows have no owner to enforce).
     */
    public static function requestOrganizationId(int $id): ?int
    {
        if ($id <= 0) {
            return null;
        }
        $row = DB::fetchOne('SELECT organization_id FROM procurement_requests WHERE id=? LIMIT 1', [$id]);
        return is_array($row) ? self::toPositiveInt($row['organization_id'] ?? null) : null;
    }

    public static function purchaseOrderOrganizationId(int $id): ?int
    {
        if ($id <= 0) {
            return null;
        }
        $row = DB::fetchOne('SELECT organization_id FROM procurement_purchase_orders WHERE id=? LIMIT 1', [$id]);
        return is_array($row) ? self::toPositiveInt($row['organization_id'] ?? null) : null;
    }

    public static function receiptOrganizationId(int $id): ?int
    {
        if ($id <= 0) {
            return null;
        }
        $row = DB::fetchOne(
            'SELECT po.organization_id FROM procurement_receipts r INNER JOIN procurement_purchase_orders po ON po.id = r.po_id WHERE r.id=? LIMIT 1',
            [$id]
        );
        return is_array($row) ? self::toPositiveInt($row['organization_id'] ?? null) : null;
    }

    /**
     * Direct, controller-owned request status transition boundary.
     *
     * PO creation already owns a transaction and calls setRequestStatus(), so
     * direct request actions use this separate transaction-owning entry point.
     */
    public static function setRequestStatusDirect(int $id, string $status, string $actor, string $note = ''): void
    {
        $id = (int)$id;
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid request id.');
        }

        $status = self::normalizeRequestStatus($status);
        // AuditLogService::logEvent() can initialize DDL on its first call;
        // complete that before the request transaction begins.
        AuditLogService::ensureSchema();

        $db = DB::conn();
        $db->begin_transaction();
        try {
            // The internal update's first business read locks the request row
            // before cancellation/linkage checks or any mutation.
            self::setRequestStatus($id, $status, $actor, $note);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Transaction-compatible request update used by PO creation.
     * The caller owns the surrounding transaction and request-row lock.
     */
    public static function setRequestStatus(int $id, string $status, string $actor, string $note = ''): void
    {
        $id = (int)$id;
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid request id.');
        }

        self::setRequestStatusWithinTransaction($id, self::normalizeRequestStatus($status), $actor, $note);
    }

    /**
     * Locked request-status write inside the caller's transaction.
     *
     * Locks the request row first, refuses cancelling a request that
     * already has a PO, updates status, and audits only on an actual
     * state change (approved uses ACTION_APPROVED).
     */
    private static function setRequestStatusWithinTransaction(int $id, string $status, string $actor, string $note): void
    {
        $before = DB::fetchOne('SELECT request_status FROM procurement_requests WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
        if (!is_array($before)) {
            throw new \RuntimeException('Request not found.');
        }

        if ($status === 'cancelled') {
            $linkedPo = DB::fetchOne('SELECT id FROM procurement_purchase_orders WHERE request_id = ? LIMIT 1', [$id]);
            if (is_array($linkedPo) && (int)($linkedPo['id'] ?? 0) > 0) {
                throw new \RuntimeException('Cannot cancel procurement request with an existing purchase order.');
            }
        }

        $oldState = strtolower(trim((string)($before['request_status'] ?? '')));
        if ($oldState !== $status) {
            if ($oldState === 'cancelled' || $oldState === 'closed') {
                throw new \RuntimeException('Request is ' . $oldState . '; no further status transitions are allowed.');
            }
            if ($status === 'approved' && $oldState !== 'draft') {
                throw new \RuntimeException('Only a draft request can be approved.');
            }
            if ($status === 'draft') {
                throw new \RuntimeException('Request status cannot be reopened to draft.');
            }
        }

        DB::query(
            'UPDATE procurement_requests SET request_status=?, updated_at=NOW(), created_by=COALESCE(created_by, ?) WHERE id=? LIMIT 1',
            [$status, self::nullIfBlank($actor), $id]
        );
        if ($oldState !== $status) {
            $action = $status === 'approved' ? AuditLogService::ACTION_APPROVED : AuditLogService::ACTION_UPDATED;
            self::recordAudit(
                'procurement_request',
                $id,
                AuditLogService::EVENT_WORKFLOW,
                $action,
                $actor,
                [
                    'app' => 'procurement',
                    'module' => 'requests',
                    'old_state' => $oldState,
                    'new_state' => $status,
                    'note' => $note !== '' ? $note : 'Request status updated.',
                ]
            );
        }
    }

    /**
     * Direct, controller-owned PO status transition boundary.
     *
     * Receipt-driven recomputation must not call this method because it already
     * owns the surrounding transaction. That path uses setOrderStatus(), which
     * remains a transaction-compatible internal update.
     */
    public static function setOrderStatusDirect(int $id, string $status, string $actor, string $note = ''): void
    {
        $id = (int)$id;
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid order id.');
        }

        $status = self::normalizeOrderStatus($status);
        if ($status === 'issued') {
            $currentRow = DB::fetchOne('SELECT po_status FROM procurement_purchase_orders WHERE id=? LIMIT 1', [$id]);
            $currentStatus = is_array($currentRow) ? strtolower(trim((string)($currentRow['po_status'] ?? ''))) : '';
            if (is_array($currentRow) && !in_array($currentStatus, ['draft', 'approved', 'partial', 'issued'], true)) {
                throw new \RuntimeException('Only a draft, approved or partially issued order can be issued.');
            }
        }
        // AuditLogService::logEvent() can initialize DDL on its first call;
        // complete that before the business transaction begins.
        AuditLogService::ensureSchema();

        $db = DB::conn();
        $db->begin_transaction();
        try {
            // The PO lock is the first business read and serializes this
            // direct transition with receipt creation/posting.
            self::assertPurchaseOrderExists($id);
            self::setOrderStatus($id, $status, $actor, $note);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Transaction-compatible PO status update used by receipt recomputation.
     * The caller owns the surrounding transaction and PO-first lock.
     */
    public static function setOrderStatus(int $id, string $status, string $actor, string $note = ''): void
    {
        $id = (int)$id;
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid order id.');
        }

        self::setOrderStatusWithinTransaction($id, self::normalizeOrderStatus($status), $actor, $note);
    }

    /**
     * Locked PO-status write inside the caller's transaction.
     *
     * Locks the PO row first; cancelling is refused with posted receipts
     * and issuing requires positive total ordered quantity. Audits only
     * on actual change. Caller owns transaction and lock ordering.
     */
    private static function setOrderStatusWithinTransaction(int $id, string $status, string $actor, string $note): void
    {
        $before = DB::fetchOne('SELECT po_status FROM procurement_purchase_orders WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
        if (!is_array($before)) {
            throw new \RuntimeException('Order not found.');
        }

        $currentOrderState = strtolower(trim((string)($before['po_status'] ?? '')));
        if ($currentOrderState === 'cancelled' && $status !== 'cancelled') {
            throw new \RuntimeException('Order is cancelled; no further status transitions are allowed.');
        }

        if ($status === 'cancelled') {
            $postedReceipts = DB::fetchOne("SELECT COUNT(*) AS c FROM procurement_receipts WHERE po_id = ? AND LOWER(COALESCE(receipt_status, '')) = 'posted'", [$id]);
            if (is_array($postedReceipts) && (int)($postedReceipts['c'] ?? 0) > 0) {
                throw new \RuntimeException('Cannot cancel purchase order with posted receipts.');
            }
        }

        if ($status === 'issued') {
            $ordered = (float)(DB::fetchOne('SELECT COALESCE(SUM(ordered_qty),0) AS q FROM procurement_purchase_order_lines WHERE po_id=?', [$id])['q'] ?? 0.0);
            if ($ordered <= 0.0) {
                throw new \RuntimeException('Cannot issue PO with zero ordered quantity. Add at least one line with quantity first.');
            }
        }

        DB::query(
            'UPDATE procurement_purchase_orders SET po_status=?, updated_at=NOW(), created_by=COALESCE(created_by, ?) WHERE id=? LIMIT 1',
            [$status, self::nullIfBlank($actor), $id]
        );

        $oldState = strtolower(trim((string)($before['po_status'] ?? '')));
        if ($oldState !== $status) {
            self::recordAudit(
                'procurement_order',
                $id,
                AuditLogService::EVENT_WORKFLOW,
                AuditLogService::ACTION_UPDATED,
                $actor,
                [
                    'app' => 'procurement',
                    'module' => 'orders',
                    'old_state' => $oldState,
                    'new_state' => $status,
                    'note' => $note !== '' ? $note : 'PO status updated.',
                ]
            );
        }
    }

    /**
     * Receipt status transition with stock posting/reversal and PO recomputation.
     *
     * Audit schema is ensured before the transaction (its DDL would
     * implicitly commit), the PO is discovered pre-transaction then locked
     * first (matching createReceipt lock order), and receipt identity/PO
     * ownership are revalidated under lock. Entering posted posts stock;
     * posted -> cancelled reverses via a compensating OUT entry; PO
     * status recomputes from posted receipts before commit.
     */
    public static function setReceiptStatus(int $id, string $status, string $actor, string $note = ''): void
    {
        $id = (int)$id;
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid receipt id.');
        }

        $status = self::normalizeReceiptStatus($status);

        // AuditLogService::logEvent() re-enters ensureSchema(). Complete that
        // DDL-capable initialization before opening the business transaction
        // so audit initialization cannot implicitly commit receipt changes.
        AuditLogService::ensureSchema();

        // Discover the PO outside the transaction. Once the transaction
        // begins, its first database operation is the PO locking read rather
        // than a non-locking consistent read that could establish a stale
        // snapshot under MySQL REPEATABLE READ.
        $identity = DB::fetchOne(
            'SELECT po_id FROM procurement_receipts WHERE id=? LIMIT 1',
            [$id]
        );
        if (!is_array($identity)) {
            throw new \RuntimeException('Receipt not found.');
        }
        $discoveredPoId = self::normalizeReceiptPurchaseOrderId($identity['po_id'] ?? null);

        $db = DB::conn();
        $db->begin_transaction();
        try {
            // Lock the discovered PO before locking the receipt row. This
            // matches createReceipt()'s PO-first ordering and avoids a
            // receipt-row/PO-row lock inversion.
            self::assertPurchaseOrderExists($discoveredPoId);

            // Revalidate both receipt identity and PO ownership while the PO
            // lock is held, immediately before any mutation.
            $before = DB::fetchOne(
                'SELECT receipt_status, po_id, po_line_id, received_qty, receipt_ref FROM procurement_receipts WHERE id=? LIMIT 1 FOR UPDATE',
                [$id]
            );
            if (!is_array($before)) {
                throw new \RuntimeException('Receipt not found.');
            }
            $lockedPoId = self::normalizeReceiptPurchaseOrderId($before['po_id'] ?? null);
            if ($lockedPoId !== $discoveredPoId) {
                throw new \RuntimeException('Receipt purchase order changed during posting.');
            }
            $poId = $lockedPoId;

            DB::query(
                'UPDATE procurement_receipts SET receipt_status=?, updated_at=NOW(), created_by=COALESCE(created_by, ?) WHERE id=? LIMIT 1',
                [$status, self::nullIfBlank($actor), $id]
            );

            $oldState = strtolower(trim((string)($before['receipt_status'] ?? '')));
            $stockReversed = false;
            if ($oldState === 'posted' && $status === 'cancelled') {
                $stockReversed = self::reverseReceiptStock(
                    $id,
                    (int)($before['po_line_id'] ?? 0),
                    (float)($before['received_qty'] ?? 0),
                    (string)($before['receipt_ref'] ?? ''),
                    $actor
                );
            }
            if ($oldState !== $status) {
                self::recordAudit(
                    'procurement_receipt',
                    $id,
                    AuditLogService::EVENT_WORKFLOW,
                    ($status === 'posted' || $stockReversed) ? AuditLogService::ACTION_STOCK_ADJUSTMENT_POSTED : AuditLogService::ACTION_UPDATED,
                    $actor,
                    [
                        'app' => 'procurement',
                        'module' => 'receipts',
                        'old_state' => $oldState,
                        'new_state' => $status,
                        'note' => $note !== '' ? $note : 'Receipt status updated.',
                        'metadata' => ['po_id' => $poId, 'stock_reversed' => $stockReversed],
                    ]
                );
            }

            if ($status === 'posted' && $oldState !== 'posted') {
                self::postReceiptToStock(
                    $id,
                    (int)($before['po_line_id'] ?? 0),
                    (float)($before['received_qty'] ?? 0),
                    (string)($before['receipt_ref'] ?? ''),
                    $actor
                );
            }

            self::recomputeOrderStatusFromReceipts($poId, $actor);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Derive PO status from posted receipt quantity vs ordered quantity.
     *
     * Missing/cancelled POs are untouched and zero ordered quantity leaves
     * status unchanged; otherwise 0 posted -> issued, partially posted ->
     * partial, fully posted -> closed (epsilon-tolerant), applied via
     * setOrderStatus() inside the caller's transaction.
     */
    private static function recomputeOrderStatusFromReceipts(int $poId, string $actor): void
    {
        $po = DB::fetchOne('SELECT id, po_status FROM procurement_purchase_orders WHERE id=? LIMIT 1', [$poId]);
        if (!is_array($po)) {
            return;
        }

        $current = strtolower(trim((string)($po['po_status'] ?? 'draft')));
        if ($current === 'cancelled') {
            return;
        }

        $ordered = (float)(DB::fetchOne('SELECT COALESCE(SUM(ordered_qty),0) AS q FROM procurement_purchase_order_lines WHERE po_id=?', [$poId])['q'] ?? 0.0);
        $posted = (float)(DB::fetchOne("SELECT COALESCE(SUM(received_qty),0) AS q FROM procurement_receipts WHERE po_id=? AND LOWER(COALESCE(receipt_status,''))='posted'", [$poId])['q'] ?? 0.0);

        $target = $current;
        if ($ordered > 0) {
            if ($posted <= 0.0) {
                $target = 'issued';
            } elseif ($posted + 0.0001 < $ordered) {
                $target = 'partial';
            } else {
                $target = 'closed';
            }
        }

        if ($target !== $current) {
            self::setOrderStatus($poId, $target, $actor, 'Auto updated from posted receipt quantity.');
        }
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    private static function attachTransitions(array $rows, string $entityType): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        if ($ids === []) {
            return $rows;
        }

        $map = self::latestTransitionMap($entityType, $ids);
        foreach ($rows as &$row) {
            $id = (int)($row['id'] ?? 0);
            $row['transition'] = $map[$id] ?? null;
        }
        unset($row);

        return $rows;
    }

    /**
     * @param array<int,int> $entityIds
     * @return array<int,array<string,mixed>>
     */
    private static function latestTransitionMap(string $entityType, array $entityIds): array
    {
        if (!self::tableHasColumns('audit_activity_log', [
            'id', 'entity_type', 'entity_id', 'action_name', 'new_state',
            'note_text', 'actor_email', 'actor_display_name', 'created_at',
        ])) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $entityIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([strtolower(trim($entityType))], $ids);
        $rows = DB::fetchAll(
            'SELECT a.entity_id, a.action_name, a.new_state, a.note_text, a.created_at, a.actor_email, a.actor_display_name
             FROM audit_activity_log a
             INNER JOIN (
                SELECT entity_id, MAX(id) AS max_id
                FROM audit_activity_log
                WHERE entity_type = ? AND entity_id IN (' . $placeholders . ')
                GROUP BY entity_id
             ) x ON x.max_id = a.id',
            $params
        );

        $out = [];
        foreach ($rows as $row) {
            $id = (int)($row['entity_id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $actor = trim((string)($row['actor_display_name'] ?? ''));
            if ($actor === '') {
                $actor = trim((string)($row['actor_email'] ?? ''));
            }

            $out[$id] = [
                'action' => (string)($row['action_name'] ?? ''),
                'state' => (string)($row['new_state'] ?? ''),
                'note' => (string)($row['note_text'] ?? ''),
                'at' => (string)($row['created_at'] ?? ''),
                'actor' => $actor !== '' ? $actor : 'System',
            ];
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $options
     */
    private static function recordAudit(string $entityType, int $entityId, string $eventType, string $action, string $actorEmail, array $options = []): array
    {
        if ($entityId <= 0) {
            return ['ok' => false, 'message' => 'Invalid audit entity.'];
        }

        return AuditLogService::logEvent(
            $entityType,
            $entityId,
            $eventType,
            $action,
            ['email' => $actorEmail],
            $options
        );
    }

    /** COUNT(*) for a service-owned table name, or 0 when the table is absent (absent storage degrades to zero). */
    private static function safeCount(string $table): int
    {
        if (!self::tableExists($table)) {
            return 0;
        }

        return (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM {$table}")['c'] ?? 0);
    }

    /** COUNT(*) with a service-owned WHERE fragment, or 0 when the table is absent; $where is never user input. */
    private static function safeCountWhere(string $table, string $where): int
    {
        if (!self::tableExists($table)) {
            return 0;
        }

        return (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM {$table} WHERE {$where}")['c'] ?? 0);
    }

    /** information_schema table probe with identifier sanitization; empty sanitized names are false. */
    private static function tableExists(string $table): bool
    {
        $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?? '';
        if ($safe === '') {
            return false;
        }

        $row = DB::fetchOne(
            'SELECT COUNT(*) AS c
             FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?
             LIMIT 1',
            [$safe]
        );
        return (int)($row['c'] ?? 0) > 0;
    }

    /**
     * Read-only table shape inspection. This deliberately uses metadata only;
     * schema creation remains owned by authorized lifecycle/mutation paths.
     *
     * @param array<int,string> $columns
     */
    private static function tableHasColumns(string $table, array $columns): bool
    {
        return self::tableShape($table, $columns) === 'ready';
    }

    /**
     * @param array<int,string> $columns
     * @return 'missing'|'incompatible'|'ready'
     */
    private static function tableShape(string $table, array $columns): string
    {
        if (!self::tableExists($table)) {
            return 'missing';
        }

        $safeColumns = array_values(array_filter(array_map(
            static fn (string $column): string => preg_replace('/[^a-zA-Z0-9_]/', '', $column) ?? '',
            $columns
        )));
        if ($safeColumns === []) {
            return 'ready';
        }

        $placeholders = implode(',', array_fill(0, count($safeColumns), '?'));
        $row = DB::fetchOne(
            'SELECT COUNT(*) AS c
             FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ?
               AND column_name IN (' . $placeholders . ')
             LIMIT 1',
            array_merge([$table], $safeColumns)
        );

        return (int)($row['c'] ?? 0) === count($safeColumns) ? 'ready' : 'incompatible';
    }

    /** Trimmed value, or null when blank (distinguishes clear/unset from a stored empty string). */
    private static function nullIfBlank(string $value): ?string
    {
        $trimmed = trim($value);
        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * Normalize the existing receipt-status vocabulary for both creation and
     * transitions. Creation defaults missing/blank form values to received;
     * transitions preserve their historical rejection of blank values.
     *
     * @param mixed $value
     */
    private static function normalizeReceiptStatus(
        $value,
        bool $defaultReceived = false,
        string $errorMessage = 'Unsupported receipt status transition.'
    ): string {
        if ($value === null) {
            if ($defaultReceived) {
                return 'received';
            }
            throw new \InvalidArgumentException($errorMessage);
        }

        if (!is_string($value)) {
            throw new \InvalidArgumentException($errorMessage);
        }

        $status = strtolower(trim($value));
        if ($status === '' && $defaultReceived) {
            return 'received';
        }

        if (!in_array($status, ['received', 'posted', 'cancelled'], true)) {
            throw new \InvalidArgumentException($errorMessage);
        }

        return $status;
    }

    /** Strict PO status vocabulary for transitions (draft/approved/issued/partial/closed/cancelled); unknown throws. Creation defaults live in normalizeOrderCreationStatus(). */
    private static function normalizeOrderStatus(string $status): string
    {
        $status = strtolower(trim($status));
        if (!in_array($status, ['draft', 'approved', 'issued', 'partial', 'closed', 'cancelled'], true)) {
            throw new \InvalidArgumentException('Unsupported order status transition.');
        }

        return $status;
    }

    /**
     * Creation-specific wrapper around the established PO status vocabulary.
     * Missing/blank form values retain the historical draft default without
     * weakening the strict normalizer used by status transitions.
     *
     * @param mixed $value
     */
    private static function normalizeOrderCreationStatus($value): string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return 'draft';
        }

        if (!is_string($value)) {
            throw new \InvalidArgumentException('Unsupported order status transition.');
        }

        return self::normalizeOrderStatus($value);
    }

    /** Strict request status vocabulary for transitions (draft/approved/closed/cancelled); unknown throws. Creation defaults live in normalizeRequestCreationStatus(). */
    private static function normalizeRequestStatus(string $status): string
    {
        $status = strtolower(trim($status));
        if (!in_array($status, ['draft', 'approved', 'closed', 'cancelled'], true)) {
            throw new \InvalidArgumentException('Unsupported request status transition.');
        }

        return $status;
    }

    /**
     * Creation-specific wrapper around the established request status
     * vocabulary. Missing/blank form values retain the historical draft
     * default without weakening the strict transition normalizer.
     *
     * @param mixed $value
     */
    private static function normalizeRequestCreationStatus($value): string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return 'draft';
        }

        if (!is_string($value)) {
            throw new \InvalidArgumentException('Unsupported request status transition.');
        }

        return self::normalizeRequestStatus($value);
    }

    /**
     * @param mixed $value
     */
    private static function toPositiveInt($value): ?int
    {
        $n = (int)$value;
        return $n > 0 ? $n : null;
    }

    /**
     * Receipt purchase orders are required and must use an exact positive
     * integer identity. This is intentionally stricter than the legacy
     * optional-ID normalization used by unrelated Procurement inputs.
     *
     * @param mixed $value
     */
    public static function normalizeReceiptPurchaseOrderId($value): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && preg_match('/\A[0-9]+\z/', $value) === 1) {
            $normalized = ltrim($value, '0');
            $maximum = (string)PHP_INT_MAX;
            if ($normalized !== ''
                && (strlen($normalized) < strlen($maximum)
                    || (strlen($normalized) === strlen($maximum) && strcmp($normalized, $maximum) <= 0))) {
                return (int)$normalized;
            }
        }

        throw new \InvalidArgumentException('Purchase order reference is required.');
    }

    /** Human reference generator: PREFIX-YYYYMMDD-HHMMSS-XXXX (2 random bytes, hex) — time+entropy uniqueness, not a sequence guarantee. */
    private static function nextRef(string $prefix): string
    {
        return strtoupper($prefix) . '-' . date('Ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }
}
