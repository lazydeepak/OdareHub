<?php
declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use Apps\Manufacturing\Services\StageTransitionService;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchReleaseAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';

final class DispatchOpsService
{
    private const VALID_COMPLETION_STATUSES = ['draft', 'ready', 'prepared', 'completed'];
    private const VALID_SOURCE_TYPES = ['in_house', 'third_party'];
    private const VALID_DELIVERY_FLOWS = [
        'company_to_destination',
        'third_party_to_destination',
        'third_party_to_company_to_destination',
    ];
    private const VALID_DISPATCH_MODES = [
        'in_house_dispatch',
        'third_party_dispatch',
        'company_origin_dispatch',
        'third_party_direct_dispatch',
        'third_party_to_company_then_destination',
    ];

    public static function ensureSchema(): void
    {
        DemandEngineService::ensureSchema();

        DB::query(
            "CREATE TABLE IF NOT EXISTS dispatch_preparation_logs (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                dispatch_entry_id INT NULL,
                daily_order_id INT NOT NULL,
                product_id INT NOT NULL,
                dispatch_date DATE NOT NULL,
                prepared_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
                cases_count INT NOT NULL DEFAULT 0,
                pallets_count INT NOT NULL DEFAULT 0,
                note TEXT NULL,
                prepared_by VARCHAR(190) NULL,
                prepared_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_dispatch_prep_order_date (daily_order_id, dispatch_date),
                KEY idx_dispatch_prep_entry (dispatch_entry_id),
                KEY idx_dispatch_prep_product_date (product_id, dispatch_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        DB::query(
            "CREATE TABLE IF NOT EXISTS mfg_dispatch_bundle_headers (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                bundle_code VARCHAR(80) NULL,
                pallet_code VARCHAR(80) NOT NULL,
                destination VARCHAR(190) NOT NULL,
                eta_load_at DATETIME NULL,
                driver_name VARCHAR(190) NULL,
                truck_no VARCHAR(80) NULL,
                carrier_name VARCHAR(190) NULL,
                status VARCHAR(40) NOT NULL DEFAULT 'draft',
                notes TEXT NULL,
                created_by VARCHAR(190) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_dispatch_bundle_dest_eta (destination, eta_load_at),
                KEY idx_dispatch_bundle_pallet (pallet_code),
                KEY idx_dispatch_bundle_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        DB::query(
            "CREATE TABLE IF NOT EXISTS mfg_dispatch_bundle_lines (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                bundle_id BIGINT NOT NULL,
                dispatch_entry_id INT NULL,
                daily_order_id INT NULL,
                product_id INT NOT NULL,
                dispatch_date DATE NOT NULL,
                qty DECIMAL(14,2) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_dispatch_bundle_line_bundle (bundle_id),
                KEY idx_dispatch_bundle_line_product_date (product_id, dispatch_date),
                KEY idx_dispatch_bundle_line_entry (dispatch_entry_id),
                KEY idx_dispatch_bundle_line_order (daily_order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        self::addColumnIfMissing('mfg_dispatch_bundle_headers', 'carrier_name', "ALTER TABLE mfg_dispatch_bundle_headers ADD COLUMN carrier_name VARCHAR(190) NULL AFTER truck_no");
        self::addColumnIfMissing('mfg_dispatch_bundle_lines', 'dispatch_entry_id', "ALTER TABLE mfg_dispatch_bundle_lines ADD COLUMN dispatch_entry_id INT NULL AFTER bundle_id");
        self::addColumnIfMissing('mfg_dispatch_bundle_lines', 'daily_order_id', "ALTER TABLE mfg_dispatch_bundle_lines ADD COLUMN daily_order_id INT NULL AFTER dispatch_entry_id");
        self::addColumnIfMissing('mfg_dispatch_bundle_lines', 'updated_at', "ALTER TABLE mfg_dispatch_bundle_lines ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    }

    private static function addColumnIfMissing(string $table, string $column, string $alterSql): void
    {
        $db = DB::conn();
        $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table) ?: '';
        if ($safeTable === '') {
            throw new \InvalidArgumentException('Invalid table name for schema check.');
        }

        $safeColumn = $db->real_escape_string($column);
        $exists = DB::fetchOne("SHOW COLUMNS FROM {$safeTable} LIKE '{$safeColumn}'");
        if ($exists) {
            return;
        }

        DB::query($alterSql);
    }

    public static function listRows(string $fromDate = '', string $toDate = '', string $completionStatus = '', int $productId = 0): array
    {
        self::ensureSchema();

        $sql = "SELECT d.*, p.parts_name, p.parts_number,
                    p.supply_mode AS product_supply_mode,
                    p.fulfillment_mode AS product_fulfillment_mode
                FROM dispatch_entries d
                INNER JOIN products p ON p.id=d.product_id
                WHERE 1=1";
        $params = [];

        if ($fromDate !== '') {
            $sql .= ' AND d.dispatch_date >= ?';
            $params[] = $fromDate;
        }
        if ($toDate !== '') {
            $sql .= ' AND d.dispatch_date <= ?';
            $params[] = $toDate;
        }
        if ($productId > 0) {
            $sql .= ' AND d.product_id = ?';
            $params[] = $productId;
        }
        if (in_array($completionStatus, self::VALID_COMPLETION_STATUSES, true)) {
            $sql .= ' AND d.completion_status = ?';
            $params[] = $completionStatus;
        }

        $sql .= ' ORDER BY d.dispatch_date DESC, d.id DESC LIMIT 600';
        $rows = DB::fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row = self::withCompatibilityDefaults($row);
        }
        unset($row);

        return $rows;
    }

    /** An explicit Draft selection that did not resolve must never become a creation form. */
    public static function draftSelectionInvalid(int $requestedDispatchEntryId, ?array $selectedDraft): bool
    {
        return $requestedDispatchEntryId > 0 && $selectedDraft === null;
    }

    public static function preparationFormData(string $dispatchDate, int $productId = 0, int $dispatchEntryId = 0): array
    {
        self::ensureSchema();

        $assignmentContext = function_exists('platform_user_context_contract')
            ? platform_user_context_contract()->resolveUserContext(Auth::user())
            : null;
        // Reuse the owner boundary's fail-closed normalizer: missing, partial,
        // malformed or non-mutating scope must not become an unrestricted list.
        $assignment = \Plugins\DispatchEntries\Services\DispatchPreparationService::normalizeAssignmentScope(
            is_array($assignmentContext) ? $assignmentContext : null
        );
        $assignmentDenied = ($assignment['denied'] ?? true) || !($assignment['can_mutate'] ?? false);
        $assignmentMachineIds = $assignment['machine_ids'] ?? [];
        $assignmentPartIds = $assignment['part_ids'] ?? [];

        // Admitted production records: organization ownership + assignment scope.
        $entries = [];
        if (!$assignmentDenied) {
            $entryRows = DB::fetchAll(
                "SELECT pe.id, pe.production_date, pe.status, pe.product_id, pe.machine_id, pe.organization_id, pe.production_plan_id
                 FROM production_entries pe
                 WHERE LOWER(COALESCE(pe.status, '')) <> 'cancelled'
                   AND pe.organization_id > 0"
                . ($productId > 0 ? ' AND pe.product_id = ?' : '')
                . ' ORDER BY pe.production_date DESC, pe.id DESC LIMIT 200',
                $productId > 0 ? [$productId] : []
            );
            $organizationAdmitted = [];
            foreach ($entryRows as $entryRow) {
                $organizationId = (int)($entryRow['organization_id'] ?? 0);
                if ($organizationId <= 0) {
                    continue;
                }
                if (!array_key_exists($organizationId, $organizationAdmitted)) {
                    $scope = ProductOrganizationScope::resolve($organizationId, static fn (): ?array => Auth::user());
                    $organizationAdmitted[$organizationId] = ($scope['allowed'] ?? false) === true
                        && ($scope['context'] ?? null) instanceof \Apps\Platform\Services\OrganizationMembershipContext;
                }
                if (!$organizationAdmitted[$organizationId]) {
                    continue;
                }
                if ($assignmentMachineIds !== [] && !in_array((int)($entryRow['machine_id'] ?? 0), $assignmentMachineIds, true)) {
                    continue;
                }
                if ($assignmentPartIds !== [] && !in_array((int)($entryRow['product_id'] ?? 0), $assignmentPartIds, true)) {
                    continue;
                }
                $entries[] = $entryRow;
            }
        }

        // Products come only from admitted records; an empty set yields none.
        $authorizedProductIds = array_values(array_unique(array_filter(
            array_map(static fn(array $row): int => (int)($row['product_id'] ?? 0), $entries),
            static fn(int $id): bool => $id > 0
        )));
        $products = $authorizedProductIds === []
            ? []
            : DB::fetchAll(
                'SELECT id, parts_name, parts_number FROM products WHERE id IN (' . implode(',', array_fill(0, count($authorizedProductIds), '?')) . ') ORDER BY parts_name ASC',
                $authorizedProductIds
            );

        // Explicit Draft selection for editing; no implicit latest selection.
        $authorizedEntryIds = array_map(static fn(array $row): int => (int)($row['id'] ?? 0), $entries);
        $draftEntries = $authorizedEntryIds === []
            ? []
            : DB::fetchAll(
                "SELECT d.id, d.dispatch_date, d.product_id, d.production_entry_id, d.dispatchable_qty, d.destination, d.remarks, d.cases_count, d.pallets_count, d.dispatch_status
                 FROM dispatch_entries d
                 WHERE d.dispatch_status = 'Draft'
                   AND d.production_entry_id IN (" . implode(',', array_fill(0, count($authorizedEntryIds), '?')) . ')
                 ORDER BY d.id DESC LIMIT 100',
                $authorizedEntryIds
            );

        $selectedDraft = null;
        foreach ($draftEntries as $draftRow) {
            if ((int)($draftRow['id'] ?? 0) === $dispatchEntryId) {
                $selectedDraft = $draftRow;
                break;
            }
        }

        $form = [
            'dispatch_entry_id' => (int)($selectedDraft['id'] ?? 0),
            'dispatch_date' => (string)($selectedDraft['dispatch_date'] ?? $dispatchDate),
            'product_id' => (int)($selectedDraft['product_id'] ?? 0),
            'production_entry_id' => (int)($selectedDraft['production_entry_id'] ?? 0),
            'qc_entry_id' => (int)($selectedDraft['qc_entry_id'] ?? 0),
            'dispatchable_qty' => $selectedDraft !== null ? round((float)($selectedDraft['dispatchable_qty'] ?? 0), 2) : 0.0,
            'cases_count' => (int)($selectedDraft['cases_count'] ?? 0),
            'pallets_count' => (int)($selectedDraft['pallets_count'] ?? 0),
            'destination' => (string)($selectedDraft['destination'] ?? ''),
            'note' => (string)($selectedDraft['remarks'] ?? ''),
        ];

        $history = $selectedDraft !== null
            ? DB::fetchAll(
                'SELECT * FROM dispatch_preparation_logs WHERE dispatch_entry_id=? ORDER BY prepared_at DESC, id DESC LIMIT 50',
                [(int)$selectedDraft['id']]
            )
            : [];

        return [
            'products' => $products,
            'entries' => $entries,
            'draft_entries' => $draftEntries,
            'selected_draft' => $selectedDraft,
            'draft_selection_invalid' => self::draftSelectionInvalid($dispatchEntryId, $selectedDraft),
            'form' => $form,
            'history' => $history,
        ];
    }
    public static function markReady(int $id): void
    {
        // Release is governed by DispatchReleaseExecutor (conditional clearance).
        // This legacy parallel write is closed rather than duplicated.
        throw new \RuntimeException('Dispatch release is governed by the dispatch release workflow; use the governed release action.');
    }

    public static function prepare(int $id, array $input): void
    {
        self::ensureSchema();
        $row = self::requireRow($id);
        // Execution authority is not established: a conditional release
        // (Ready) must never enable legacy physical dispatch or completion.
        if (!\App\Core\AclPolicy::can('manufacturing.dispatch.execute', \App\Core\Auth::user())
            || !\Plugins\DispatchEntries\Services\DispatchReleaseAuthority::executionBoundarySatisfied($row)) {
            throw new \RuntimeException('Dispatch execution authority is not established; legacy execution is closed.');
        }

        $current = self::withCompatibilityDefaults($row);
        if ((string)$current['completion_status'] === 'completed') {
            throw new \RuntimeException('Completed dispatch cannot be prepared again.');
        }

        self::assertDispatchWorkflowGate(
            (int)($current['product_id'] ?? 0),
            (string)($current['dispatch_date'] ?? ''),
            (float)($current['dispatchable_qty'] ?? 0.0),
            (int)($current['id'] ?? 0)
        );

        $cases = max(0, (int)($input['cases_count'] ?? 0));
        $pallets = max(0, (int)($input['pallets_count'] ?? 0));
        $dispatchMode = (string)($input['dispatch_mode'] ?? $current['dispatch_mode']);
        $deliveryFlow = (string)($input['delivery_flow'] ?? $current['delivery_flow']);
        $sourceType = (string)($input['source_type'] ?? $current['source_type']);
        $thirdPartyRef = trim((string)($input['third_party_reference'] ?? ''));

        if (!in_array($dispatchMode, self::VALID_DISPATCH_MODES, true)) {
            throw new \RuntimeException('Invalid dispatch mode.');
        }
        if (!in_array($deliveryFlow, self::VALID_DELIVERY_FLOWS, true)) {
            throw new \RuntimeException('Invalid delivery flow.');
        }
        if (!in_array($sourceType, self::VALID_SOURCE_TYPES, true)) {
            throw new \RuntimeException('Invalid source type.');
        }

        DB::query(
            'UPDATE dispatch_entries
             SET cases_count=?, pallets_count=?, dispatch_mode=?, delivery_flow=?, source_type=?, third_party_reference=?, prepared_by=?, prepared_at=NOW(), completion_status=?, updated_at=NOW()
             WHERE id=?',
            [
                $cases,
                $pallets,
                $dispatchMode,
                $deliveryFlow,
                $sourceType,
                $thirdPartyRef !== '' ? $thirdPartyRef : null,
                self::currentUserLabel(),
                'prepared',
                $id,
            ]
        );
    }

    public static function complete(int $id): void
    {
        self::ensureSchema();
        $row = self::requireRow($id);
        // Execution authority is not established: a conditional release
        // (Ready) must never enable legacy physical dispatch or completion.
        if (!\App\Core\AclPolicy::can('manufacturing.dispatch.execute', \App\Core\Auth::user())
            || !\Plugins\DispatchEntries\Services\DispatchReleaseAuthority::executionBoundarySatisfied($row)) {
            throw new \RuntimeException('Dispatch execution authority is not established; legacy execution is closed.');
        }

        $current = self::withCompatibilityDefaults($row);
        if ((string)$current['completion_status'] === 'completed') {
            return;
        }

        self::assertDispatchWorkflowGate(
            (int)($current['product_id'] ?? 0),
            (string)($current['dispatch_date'] ?? ''),
            (float)($current['dispatchable_qty'] ?? 0.0),
            (int)($current['id'] ?? 0)
        );

        DB::query(
            'UPDATE dispatch_entries
             SET completion_status=?, dispatch_completed_by=?, dispatch_completed_at=NOW(), dispatch_status=?, updated_at=NOW()
             WHERE id=?',
            ['completed', self::currentUserLabel(), 'Dispatched', $id]
        );
    }

    public static function savePreparation(array $input): array
    {
        self::ensureSchema();

        $result = \Plugins\DispatchEntries\Services\DispatchPreparationService::prepareDraft(
            $input,
            EntityContext::fromUser(Auth::user())
        );

        $logWarning = '';
        try {
            DB::query(
                'INSERT INTO dispatch_preparation_logs (dispatch_entry_id, daily_order_id, product_id, dispatch_date, prepared_qty, cases_count, pallets_count, note, prepared_by, prepared_at)
                 VALUES (?,?,?,?,?,?,?,?,?,NOW())',
                [
                    (int)$result['dispatch_entry_id'],
                    0,
                    (int)$result['product_id'],
                    (string)$result['dispatch_date'],
                    (float)$result['dispatchable_qty'],
                    (int)$result['cases_count'],
                    (int)$result['pallets_count'],
                    (string)($result['note'] ?? '') !== '' ? (string)$result['note'] : null,
                    self::currentUserLabel(),
                ]
            );
        } catch (\Throwable) {
            // The Draft mutation is already committed; never report it as a
            // failed save because the historical log could not be appended.
            $logWarning = 'preparation log could not be recorded';
        }

        return [
            'dispatch_entry_id' => (int)$result['dispatch_entry_id'],
            'action' => (string)$result['action'],
            'log_warning' => $logWarning,
        ];
    }

    public static function dispatchWorkflowHints(int $productId, string $dispatchDate, int $dispatchEntryId = 0): array
    {
        $snapshot = self::dispatchSnapshot($productId, $dispatchDate);
        if ($snapshot === null) {
            return [
                'allowed' => false,
                'message' => 'No workflow snapshot available for this product/date.',
                'releasable_qty' => 0.0,
                'dispatch_status' => 'pending',
                'upstream_stage' => null,
            ];
        }

        $dispatch = (array)($snapshot['stages']['dispatch'] ?? []);
        $dispatchStatus = (string)($dispatch['status'] ?? 'pending');
        $upstreamStage = self::dispatchUpstreamStage((array)($snapshot['stage_path'] ?? []));
        $upstreamStatus = $upstreamStage !== null
            ? (string)($snapshot['stages'][$upstreamStage]['status'] ?? 'pending')
            : 'pending';
        $baseReleasable = self::dispatchBaseReleasableQty($snapshot, $upstreamStage);
        $existingAllocated = self::existingAllocatedQty($productId, $dispatchDate, $dispatchEntryId);
        $available = round(max(0.0, $baseReleasable - $existingAllocated), 2);

        $blockedReason = trim((string)($dispatch['blocked_reason'] ?? ''));
        if ($blockedReason === '') {
            $blockedReason = trim((string)implode('; ', (array)($snapshot['block_reasons'] ?? [])));
        }

        $allowedStatuses = ['eligible', 'released', 'in_progress', 'complete'];
        if (!in_array($dispatchStatus, $allowedStatuses, true)) {
            $msg = $blockedReason !== ''
                ? $blockedReason
                : 'Dispatch not allowed while dispatch stage is ' . $dispatchStatus . '.';

            return [
                'allowed' => false,
                'message' => $msg,
                'releasable_qty' => $available,
                'dispatch_status' => $dispatchStatus,
                'upstream_stage' => $upstreamStage,
                'upstream_status' => $upstreamStatus,
            ];
        }

        return [
            'allowed' => true,
            'message' => '',
            'releasable_qty' => $available,
            'dispatch_status' => $dispatchStatus,
            'upstream_stage' => $upstreamStage,
            'upstream_status' => $upstreamStatus,
        ];
    }

    public static function withCompatibilityDefaults(array $row): array
    {
        $mapped = $row;
        $legacyDispatchType = strtolower(trim((string)($row['dispatch_type'] ?? '')));

        $mapped['source_type'] = (string)($row['source_type'] ?? '');
        if ($mapped['source_type'] === '') {
            $mapped['source_type'] = str_contains($legacyDispatchType, 'third')
                ? 'third_party'
                : (string)($row['product_supply_mode'] ?? 'in_house');
        }

        $mapped['delivery_flow'] = (string)($row['delivery_flow'] ?? '');
        if ($mapped['delivery_flow'] === '') {
            $mapped['delivery_flow'] = (string)($row['product_fulfillment_mode'] ?? 'company_to_destination');
        }

        $mapped['dispatch_mode'] = (string)($row['dispatch_mode'] ?? '');
        if ($mapped['dispatch_mode'] === '') {
            $mapped['dispatch_mode'] = self::inferDispatchMode($mapped['source_type'], $mapped['delivery_flow']);
        }

        $mapped['completion_status'] = (string)($row['completion_status'] ?? '');
        if ($mapped['completion_status'] === '') {
            $dispatchStatus = strtolower(trim((string)($row['dispatch_status'] ?? '')));
            $mapped['completion_status'] = $dispatchStatus === 'dispatched' ? 'completed' : 'draft';
        }

        $mapped['cases_count'] = (int)($row['cases_count'] ?? 0);
        $mapped['pallets_count'] = (int)($row['pallets_count'] ?? 0);

        return $mapped;
    }

    private static function requireRow(int $id): array
    {
        if ($id <= 0) {
            throw new \RuntimeException('Invalid dispatch record id.');
        }
        $row = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1', [$id]);
        if (!$row) {
            throw new \RuntimeException('Dispatch entry not found.');
        }
        return $row;
    }

    private static function inferDispatchMode(string $sourceType, string $deliveryFlow): string
    {
        if ($sourceType === 'third_party' && $deliveryFlow === 'third_party_to_destination') {
            return 'third_party_direct_dispatch';
        }
        if ($sourceType === 'third_party' && $deliveryFlow === 'third_party_to_company_to_destination') {
            return 'third_party_to_company_then_destination';
        }
        if ($sourceType === 'third_party') {
            return 'third_party_dispatch';
        }
        return 'company_origin_dispatch';
    }

    private static function assertDispatchWorkflowGate(int $productId, string $dispatchDate, float $requestedQty, int $dispatchEntryId = 0): void
    {
        $hints = self::dispatchWorkflowHints($productId, $dispatchDate, $dispatchEntryId);
        if (!(bool)($hints['allowed'] ?? false)) {
            throw new \RuntimeException((string)($hints['message'] ?? 'Dispatch stage is not releasable.'));
        }

        $available = (float)($hints['releasable_qty'] ?? 0.0);
        if ($requestedQty - $available > 0.0001) {
            throw new \RuntimeException('Requested qty exceeds dispatch releasable qty (' . $available . ').');
        }
    }

    private static function dispatchSnapshot(int $productId, string $dispatchDate): ?array
    {
        if ($productId <= 0 || $dispatchDate === '') {
            return null;
        }

        $byDate = StageTransitionService::computeForDate($dispatchDate);
        $snapshot = $byDate[$productId] ?? null;
        return is_array($snapshot) ? $snapshot : null;
    }

    private static function dispatchUpstreamStage(array $stagePath): ?string
    {
        $idx = array_search('dispatch', $stagePath, true);
        if (!is_int($idx) || $idx <= 0) {
            return null;
        }
        return (string)$stagePath[$idx - 1];
    }

    private static function dispatchBaseReleasableQty(array $snapshot, ?string $upstreamStage): float
    {
        $demand = 0.0;
        $dispatch = (array)($snapshot['stages']['dispatch'] ?? []);
        $demand = max($demand, (float)($dispatch['demand'] ?? 0.0));

        $upstream = $upstreamStage !== null ? (array)($snapshot['stages'][$upstreamStage] ?? []) : [];
        $base = $demand;
        if ($upstreamStage === 'production') {
            $base = (float)($upstream['qty'] ?? 0.0);
        } elseif ($upstreamStage === 'qc') {
            $base = (float)($upstream['pass_qty'] ?? 0.0);
        } elseif ($upstreamStage === 'assembly') {
            $base = (float)($upstream['assembled_qty'] ?? 0.0);
        }
        if ($demand > 0.0) {
            $base = min($base, $demand);
        }

        $explicitRelease = (float)($dispatch['released_qty'] ?? 0.0);
        if ($explicitRelease > 0.0) {
            $base = min($base, $explicitRelease);
        }

        return round(max(0.0, $base), 2);
    }

    private static function existingAllocatedQty(int $productId, string $dispatchDate, int $excludeDispatchEntryId = 0): float
    {
        $sql = "SELECT ROUND(COALESCE(SUM(dispatchable_qty),0),2) AS qty
                FROM dispatch_entries
                WHERE product_id=?
                  AND dispatch_date=?
                  AND LOWER(COALESCE(dispatch_status,'')) NOT IN ('cancelled','canceled')";
        $params = [$productId, $dispatchDate];
        if ($excludeDispatchEntryId > 0) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeDispatchEntryId;
        }

        $row = DB::fetchOne($sql, $params);
        return round((float)($row['qty'] ?? 0.0), 2);
    }

    private static function currentUserLabel(): string
    {
        $u = Auth::user();
        $email = trim((string)($u['email'] ?? ''));
        if ($email !== '') {
            return $email;
        }
        return 'system';
    }
}
