<?php

declare(strict_types=1);

namespace Plugins\Ledger\Controllers;

use App\Core\DB;
use App\Core\View;
use Plugins\Ledger\LedgerMaintenance;
use Plugins\Coverage\Services\CoverageService;

require_once dirname(__DIR__) . '/LedgerMaintenance.php';

/**
 * Responsibility: Stock ledger admin controller: ledger browsing, manual entries, reconciliation, and balance rebuilds.
 * Layer: Plugins\Ledger\Controllers
 * Dependencies: LedgerMaintenance (writes), Plugins\Coverage\Services\CoverageService (balances/coverage).
 * Key Side Effects: Inserts ledger entries inside transactions; rebuilds product balances and coverage on repair/reconcile.
 */
final class LedgerController
{
    public static function index(View $view): void
    {
        LedgerMaintenance::ensureSchema();

        $productId = (int)($_GET['product_id'] ?? 0);
        $sourceModule = trim((string)($_GET['source_module'] ?? ''));
        $sourceId = (int)($_GET['source_id'] ?? 0);
        if (!in_array($sourceModule, ['ProductionEntries', 'DispatchEntries', 'QCEntries', 'QRCode', 'Ledger'], true)) {
            $sourceModule = '';
        }

        $summarySql = 'SELECT p.id, p.parts_name, p.parts_number, COALESCE(SUM(s.qty_delta), 0) AS balance, MAX(s.created_at) AS last_movement
            FROM products p
            LEFT JOIN stock_ledger_entries s ON s.product_id = p.id
            WHERE p.is_active = 1';
        $summaryParams = [];
        if ($productId > 0) {
            $summarySql .= ' AND p.id = ?';
            $summaryParams[] = $productId;
        }
        $summarySql .= ' GROUP BY p.id, p.parts_name, p.parts_number ORDER BY p.parts_name ASC LIMIT 500';

        $entrySql = 'SELECT s.*, p.parts_name, p.parts_number
            FROM stock_ledger_entries s
            INNER JOIN products p ON p.id = s.product_id
            WHERE 1=1';
        $entryParams = [];
        if ($productId > 0) {
            $entrySql .= ' AND s.product_id = ?';
            $entryParams[] = $productId;
        }
        if ($sourceModule !== '') {
            $entrySql .= ' AND s.source_module = ?';
            $entryParams[] = $sourceModule;
        }
        if ($sourceId > 0) {
            $entrySql .= ' AND s.source_id = ?';
            $entryParams[] = $sourceId;
        }
        $entrySql .= ' ORDER BY s.created_at DESC, s.id DESC LIMIT 200';

        $view->render('Ledger::index.php', [
            'pageTitle' => 'Stock Ledger',
            'summaryRows' => DB::fetchAll($summarySql, $summaryParams),
            'rows' => DB::fetchAll($entrySql, $entryParams),
            'products' => self::products(),
            'product_id' => $productId,
            'source_module' => $sourceModule,
            'source_id' => $sourceId,
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function addForm(View $view): void
    {
        LedgerMaintenance::ensureSchema();

        $old = $_SESSION['ledger_old'] ?? [];
        if ((int)($old['product_id'] ?? 0) <= 0 && (int)($_GET['product_id'] ?? 0) > 0) {
            $old['product_id'] = (int)$_GET['product_id'];
        }
        $old['movement_type'] = (string)($old['movement_type'] ?? 'ADJUST');
        unset($_SESSION['ledger_old']);

        $view->render('Ledger::add.php', [
            'pageTitle' => 'Add Stock Ledger Entry',
            'products' => self::products(),
            'locations' => self::locations(),
            'old' => $old,
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function reconcile(View $view): void
    {
        LedgerMaintenance::ensureSchema();
        $mismatchesOnly = (int)($_GET['mismatches_only'] ?? 0) === 1;

        // Expected balance mirrors governed posting semantics (Pass 453):
        // dispatch counts only executed entries (never Draft/Ready/Hold,
        // which post no stock), and retained sources the rebuild never
        // deletes (manual Ledger + ProcurementReceipts inflows) are part
        // of the expected balance instead of reading as false variance.
        $hasCompletionStatus = DB::fetchOne("SHOW TABLES LIKE 'dispatch_entries'") !== null
            && DB::fetchOne("SHOW COLUMNS FROM dispatch_entries LIKE 'completion_status'") !== null;
        $dispatchExecutedSql = $hasCompletionStatus
            ? "LOWER(dispatch_status) IN ('dispatched','completed','delivered','closed') OR LOWER(completion_status) = 'completed'"
            : "LOWER(dispatch_status) IN ('dispatched','completed','delivered','closed')";
        $expectedSql = "(
                    COALESCE(prod.production_in, 0)
                    - COALESCE(dispatch.dispatch_out, 0)
                    - COALESCE(qc.qc_out, 0)
                    + COALESCE(qr.qr_delta, 0)
                    + COALESCE(retained.retained_delta, 0)
                )";

        $rows = DB::fetchAll(
            "SELECT
                p.id,
                p.parts_name,
                p.parts_number,
                COALESCE(ledger.balance, 0) AS ledger_balance,
                COALESCE(prod.production_in, 0) AS production_in,
                COALESCE(dispatch.dispatch_out, 0) AS dispatch_out,
                COALESCE(qc.qc_out, 0) AS qc_out,
                COALESCE(qr.qr_delta, 0) AS qr_delta,
                COALESCE(retained.retained_delta, 0) AS retained_delta,
                {$expectedSql} AS expected_balance,
                (
                    COALESCE(ledger.balance, 0) - {$expectedSql}
                ) AS variance
            FROM products p
            LEFT JOIN (
                SELECT product_id, SUM(qty_delta) AS balance
                FROM stock_ledger_entries
                GROUP BY product_id
            ) ledger ON ledger.product_id = p.id
            LEFT JOIN (
                SELECT product_id, SUM(good_qty) AS production_in
                FROM production_entries
                GROUP BY product_id
            ) prod ON prod.product_id = p.id
            LEFT JOIN (
                SELECT product_id, SUM(CASE WHEN {$dispatchExecutedSql} THEN dispatchable_qty ELSE 0 END) AS dispatch_out
                FROM dispatch_entries
                GROUP BY product_id
            ) dispatch ON dispatch.product_id = p.id
            LEFT JOIN (
                SELECT product_id, SUM(fail_qty) AS qc_out
                FROM qc_entries
                GROUP BY product_id
            ) qc ON qc.product_id = p.id
            LEFT JOIN (
                SELECT product_id,
                    SUM(CASE
                        WHEN movement_type = 'OUT' THEN -ABS(qty)
                        WHEN movement_type = 'IN' THEN ABS(qty)
                        ELSE qty
                    END) AS qr_delta
                FROM qr_stock_updates
                GROUP BY product_id
            ) qr ON qr.product_id = p.id
            LEFT JOIN (
                SELECT product_id, SUM(qty_delta) AS retained_delta
                FROM stock_ledger_entries
                WHERE source_module NOT IN ('ProductionEntries', 'DispatchEntries', 'QCEntries', 'QRCode')
                GROUP BY product_id
            ) retained ON retained.product_id = p.id
            WHERE p.is_active = 1
            ORDER BY ABS(
                COALESCE(ledger.balance, 0) - {$expectedSql}
            ) DESC, p.parts_name ASC"
        );

        $view->render('Ledger::reconcile.php', [
            'pageTitle' => 'Stock Reconciliation',
            'rows' => $mismatchesOnly
                ? array_values(array_filter($rows, static fn (array $row): bool => abs((float)($row['variance'] ?? 0)) > 0.0001))
                : $rows,
            'location_rows' => DB::fetchAll(
                "SELECT p.id AS product_id, p.parts_name, p.parts_number, s.location_id, l.code AS location_code, l.name AS location_name, SUM(s.qty_delta) AS balance
                 FROM stock_ledger_entries s
                 INNER JOIN products p ON p.id = s.product_id
                 LEFT JOIN stock_locations l ON l.id = s.location_id
                 WHERE p.is_active = 1
                 GROUP BY p.id, p.parts_name, p.parts_number, s.location_id, l.code, l.name
                 ORDER BY p.parts_name ASC, (s.location_id IS NULL) ASC, l.code ASC"
            ) ?: [],
            'mismatches_only' => $mismatchesOnly,
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function repairProduct(int $productId): void
    {
        if ($productId <= 0) {
            self::flash('err', 'Invalid product id.');
            return;
        }

        LedgerMaintenance::rebuildForProduct($productId);
        self::recalculateCoverage([$productId]);
        self::flash('ok', 'Product ledger repaired from source documents.');
    }

    public static function create(array $input): void
    {
        LedgerMaintenance::ensureSchema();

        $locationIdRaw = trim((string)($input['location_id'] ?? ''));
        $data = [
            'product_id' => (int)($input['product_id'] ?? 0),
            'location_id' => $locationIdRaw === '' ? null : (int)$locationIdRaw,
            'movement_type' => trim((string)($input['movement_type'] ?? 'ADJUST')),
            'qty' => (float)($input['qty'] ?? 0),
            'reference_no' => trim((string)($input['reference_no'] ?? '')),
            'notes' => trim((string)($input['notes'] ?? '')),
        ];
        $_SESSION['ledger_old'] = $data;

        if ($data['product_id'] <= 0 || !in_array($data['movement_type'], ['IN', 'OUT', 'ADJUST', 'PRODUCTION_IN', 'PRODUCTION_OUT', 'DISPATCH_OUT'], true)) {
            self::flash('err', 'Product and valid movement type are required.');
            header('Location: /ledger/add');
            exit;
        }

        $delta = self::movementDelta($data['movement_type'], $data['qty']);
        if ($delta == 0.0) {
            self::flash('err', 'Quantity must be non-zero. For ADJUST, positive or negative values are allowed.');
            header('Location: /ledger/add?product_id=' . $data['product_id']);
            exit;
        }

        try {
            self::postEntry(
                $data['product_id'],
                $data['movement_type'],
                $delta,
                $data['reference_no'],
                'Ledger',
                null,
                $data['notes'],
                $data['location_id'],
                \App\Core\Auth::user()
            );
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
            header('Location: /ledger/add?product_id=' . $data['product_id']);
            exit;
        }

        self::recalculateCoverage([$data['product_id']]);

        unset($_SESSION['ledger_old']);
        self::flash('ok', 'Ledger entry posted.');
    }

    public static function rebuild(): void
    {
        $counts = LedgerMaintenance::rebuildFromSources(true);
        CoverageService::recalculateAllOpenOrders();
        self::flash(
            'ok',
            sprintf(
                'Ledger rebuilt. Re-synced %d production, %d dispatch, %d QC, and %d QR entries. Removed %d older synced rows first.',
                $counts['production'],
                $counts['dispatch'],
                $counts['qc'],
                $counts['qr'],
                $counts['deleted']
            )
        );
    }

    public static function postEntry(int $productId, string $movementType, float $qtyDelta, string $referenceNo = '', ?string $sourceModule = null, ?int $sourceId = null, string $notes = '', ?int $locationId = null, ?array $actor = null): void
    {
        // Delegates to the serialized mutation boundary (M1 remaining
        // scope, Owner grant OWNER-DEC-20261228T064309Z-03): product-row
        // lock, in-lock balance, identity replay. Manual entries carry no
        // source identity, so a synthetic identity is allocated under the
        // product lock (MAX(source_id)+1 for the module) inside this
        // transaction; cross-product allocation races retry on duplicate.
        LedgerMaintenance::ensureSchema();
        $module = trim((string)$sourceModule);
        if ($module === '') {
            $module = 'Ledger';
        }
        $synthetic = !($sourceId !== null && $sourceId > 0);

        $db = DB::conn();
        $attempts = 0;
        while (true) {
            $attempts++;
            $db->begin_transaction();
            try {
                // Serialize against per-product ledger rebuilds (same lock).
                $lockedProduct = DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
                if (!is_array($lockedProduct)) {
                    throw new \RuntimeException('Ledger Product was not found.');
                }

                $key = $sourceId;
                if ($synthetic) {
                    $maxRow = DB::fetchOne('SELECT COALESCE(MAX(source_id), 0) AS next_id FROM stock_ledger_entries WHERE source_module = ?', [$module]);
                    $key = (int)($maxRow['next_id'] ?? 0) + 1;
                }
                \Plugins\Ledger\Services\LedgerMutationService::post(
                    $productId,
                    $movementType,
                    $qtyDelta,
                    $referenceNo,
                    $module,
                    (int)$key,
                    $notes,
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
                    $actor
                );

                $db->commit();
                break;
            } catch (\Throwable $e) {
                $db->rollback();
                // Retry synthetic allocation only from a fresh transaction:
                // a duplicate means a cross-product allocator committed the
                // same MAX+1 key after this transaction's snapshot, so the
                // next attempt must re-read MAX in a new snapshot.
                if (!$synthetic || $attempts >= 5 || !str_contains($e->getMessage(), 'Duplicate')) {
                    throw $e;
                }
            }
        }
    }

    private static function movementDelta(string $movementType, float $qty): float
    {
        if (in_array($movementType, ['OUT', 'PRODUCTION_OUT', 'DISPATCH_OUT'], true)) {
            return -abs($qty);
        }
        if (in_array($movementType, ['IN', 'PRODUCTION_IN'], true)) {
            return abs($qty);
        }
        return $qty;
    }

    private static function products(): array
    {
        return DB::fetchAll('SELECT id, parts_name, parts_number FROM products WHERE is_active = 1 ORDER BY parts_name ASC LIMIT 1000');
    }

    /**
     * Active stock locations for the manual-entry form (admin surface;
     * organization admission is enforced again at posting time by
     * LedgerMutationService::validateLocation).
     *
     * @return array<int,array<string,mixed>>
     */
    /**
     * Cycle counts (Pass 464 slice 1): existing Ledger administrator access
     * only (routes requireAdmin + CSRF); maker/approver/poster separation
     * and stale-snapshot rejection are enforced by StockCountService.
     */
    public static function countsPage(View $view): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockCountService.php';

        $selectedCountId = (int)($_GET['count_id'] ?? 0);
        $lines = [];
        $expectedRedacted = false;
        $detailDenied = false;

        // Organization admission for GET surfaces (Pass 493): only active,
        // in-window memberships of active organizations admit count
        // visibility. Admin route admission alone never establishes
        // organization scope — foreign count IDs are denied without
        // disclosing expected/counted/variance/snapshot data, and the
        // list is scoped to admitted organizations.
        $actorRow = \App\Core\Auth::user();
        $actorArr = is_array($actorRow) ? $actorRow : [];
        $actorId = (int)($actorArr['id'] ?? 0);
        $admittedOrgIds = [];
        if ($actorId > 0 && DB::fetchOne("SHOW TABLES LIKE 'org_user_memberships'") !== null) {
            foreach ((DB::fetchAll(
                "SELECT m.organization_id FROM org_user_memberships m INNER JOIN org_companies o ON o.id = m.organization_id WHERE m.user_id=? AND m.status='active' AND o.is_active=1 AND (m.valid_from IS NULL OR m.valid_from <= NOW()) AND (m.valid_until IS NULL OR m.valid_until >= NOW())",
                [$actorId]
            ) ?: []) as $orgRow) {
                $orgIdValue = (int)($orgRow['organization_id'] ?? 0);
                if ($orgIdValue > 0) {
                    $admittedOrgIds[] = $orgIdValue;
                }
            }
            $admittedOrgIds = array_values(array_unique($admittedOrgIds));
        }

        if ($selectedCountId > 0) {
            $countRow = DB::fetchOne('SELECT organization_id, is_blind, status, created_by FROM stock_counts WHERE id=? LIMIT 1', [$selectedCountId]);
            if (!is_array($countRow) || !in_array((int)($countRow['organization_id'] ?? 0), $admittedOrgIds, true)) {
                $detailDenied = true;
            } else {
                $lines = DB::fetchAll(
                    'SELECT l.*, p.parts_name, p.parts_number FROM stock_count_lines l INNER JOIN products p ON p.id = l.product_id WHERE l.count_id=? ORDER BY l.product_id ASC',
                    [$selectedCountId]
                ) ?: [];
                // Blind visibility (Pass 492): server-side redaction before
                // the view. Expected quantities (and the watermark) never
                // reach a redacted payload — creator is redacted in every
                // state, everyone is redacted in draft/counting.
                if ((int)($countRow['is_blind'] ?? 0) === 1) {
                    $actorLabel = trim((string)($actorArr['email'] ?? $actorArr['username'] ?? ''));
                    if ($actorLabel === '') {
                        $actorLabel = 'user:' . $actorId;
                    }
                    $countStatus = strtolower(trim((string)($countRow['status'] ?? '')));
                    $expectedRedacted = in_array($countStatus, ['draft', 'counting'], true)
                        || $actorLabel === (string)($countRow['created_by'] ?? '');
                    if ($expectedRedacted) {
                        foreach ($lines as $lineIndex => $lineRow) {
                            $lines[$lineIndex]['expected_qty'] = null;
                            unset($lines[$lineIndex]['snapshot_ledger_max_id']);
                        }
                    }
                }
            }
        }

        $countsList = [];
        if ($admittedOrgIds !== []) {
            $orgPlaceholders = implode(',', array_fill(0, count($admittedOrgIds), '?'));
            $countsList = DB::fetchAll(
                "SELECT c.*, l.code AS location_code FROM stock_counts c LEFT JOIN stock_locations l ON l.id = c.location_id WHERE c.organization_id IN ($orgPlaceholders) ORDER BY c.id DESC LIMIT 200",
                $admittedOrgIds
            ) ?: [];
        }

        $view->render('Ledger::counts.php', [
            'pageTitle' => 'Stock Counts',
            'counts' => $countsList,
            'lines' => $lines,
            'expected_redacted' => $expectedRedacted,
            'selected_count_id' => $selectedCountId,
            'organizations' => DB::fetchAll('SELECT id, company_code, company_name FROM org_companies WHERE is_active = 1 ORDER BY company_name ASC LIMIT 1000') ?: [],
            'locations' => self::locations(),
            'products' => self::products(),
            'flash' => self::pullFlash('ok'),
            'error' => $detailDenied ? 'Stock count not available.' : self::pullFlash('err'),
        ]);
    }

    public static function createCount(array $input): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockCountService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock counts require an authenticated actor.');
            }
            \Plugins\Ledger\Services\StockCountService::createCount($input, $actor);
            self::flash('ok', 'Stock count draft created.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    public static function countTransition(string $action, int $countId): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockCountService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock counts require an authenticated actor.');
            }
            match ($action) {
                'start' => \Plugins\Ledger\Services\StockCountService::startCount($countId, $actor),
                'submit' => \Plugins\Ledger\Services\StockCountService::submitForReview($countId, $actor),
                'approve' => \Plugins\Ledger\Services\StockCountService::approve($countId, $actor),
                'reject' => \Plugins\Ledger\Services\StockCountService::reject($countId, $actor, trim((string)($_POST['review_note'] ?? ''))),
                'post' => \Plugins\Ledger\Services\StockCountService::postCount($countId, $actor),
                'cancel' => \Plugins\Ledger\Services\StockCountService::cancel($countId, $actor),
                default => throw new \RuntimeException('Unknown stock count action.'),
            };
            self::flash('ok', 'Stock count updated.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    public static function captureCountLine(int $countId, int $productId, float $countedQty): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockCountService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock counts require an authenticated actor.');
            }
            \Plugins\Ledger\Services\StockCountService::captureLine($countId, $productId, $countedQty, $actor);
            self::flash('ok', 'Counted quantity recorded.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    private static function locations(): array
    {
        return DB::fetchAll('SELECT id, organization_id, code, name FROM stock_locations WHERE is_active = 1 ORDER BY organization_id ASC, code ASC LIMIT 1000') ?: [];
    }

    /**
     * Transfer documents (Pass 462 slice 1): existing Ledger administrator
     * access only (routes requireAdmin + CSRF); posting itself is atomic
     * in StockTransferService under the product lock.
     */
    public static function transfersPage(View $view): void
    {
        LedgerMaintenance::ensureSchema();

        $view->render('Ledger::transfers.php', [
            'pageTitle' => 'Stock Transfers',
            'transfers' => DB::fetchAll(
                "SELECT t.*, p.parts_name, p.parts_number,
                        fl.code AS from_code, tl.code AS to_code,
                        (SELECT COUNT(*) FROM stock_transfer_reversals r WHERE r.transfer_id = t.id) AS reversal_count
                 FROM stock_transfers t
                 INNER JOIN products p ON p.id = t.product_id
                 LEFT JOIN stock_locations fl ON fl.id = t.from_location_id
                 LEFT JOIN stock_locations tl ON tl.id = t.to_location_id
                 ORDER BY t.id DESC LIMIT 200"
            ) ?: [],
            'products' => self::products(),
            'locations' => self::locations(),
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function createTransfer(array $input): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock transfers require an authenticated actor.');
            }
            \Plugins\Ledger\Services\StockTransferService::createDraft($input, $actor);
            self::flash('ok', 'Stock transfer draft created.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    public static function postTransfer(int $transferId): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock transfers require an authenticated actor.');
            }
            $result = \Plugins\Ledger\Services\StockTransferService::post($transferId, $actor);
            self::flash('ok', ($result['replayed'] ?? false) ? 'Stock transfer already posted.' : 'Stock transfer posted.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    /**
     * Multi-line transfer documents (Pass 488): existing Ledger
     * administrator access only (routes requireAdmin + CSRF); atomic
     * posting/full reversal are enforced by StockTransferService.
     */
    public static function transferDocumentsPage(View $view): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';

        $selectedDocumentId = (int)($_GET['document_id'] ?? 0);
        $lines = [];
        if ($selectedDocumentId > 0) {
            $lines = DB::fetchAll(
                'SELECT l.*, p.parts_name, p.parts_number FROM stock_transfer_document_lines l INNER JOIN products p ON p.id = l.product_id WHERE l.document_id=? ORDER BY l.id ASC',
                [$selectedDocumentId]
            ) ?: [];
        }

        $view->render('Ledger::transfer-documents.php', [
            'pageTitle' => 'Stock Transfer Documents',
            'documents' => DB::fetchAll(
                "SELECT d.*, fl.code AS from_code, tl.code AS to_code,
                        (SELECT COUNT(*) FROM stock_transfer_document_lines l WHERE l.document_id = d.id) AS line_count,
                        (SELECT COUNT(*) FROM stock_transfer_documents r WHERE r.reversal_of_id = d.id) AS reversal_count
                 FROM stock_transfer_documents d
                 LEFT JOIN stock_locations fl ON fl.id = d.from_location_id
                 LEFT JOIN stock_locations tl ON tl.id = d.to_location_id
                 ORDER BY d.id DESC LIMIT 200"
            ) ?: [],
            'lines' => $lines,
            'selected_document_id' => $selectedDocumentId,
            'products' => self::products(),
            'locations' => self::locations(),
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function createTransferDocument(array $input): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock transfers require an authenticated actor.');
            }
            $lines = [];
            $productIds = $input['product_id'] ?? [];
            $qtys = $input['qty'] ?? [];
            if (is_array($productIds) && is_array($qtys)) {
                foreach ($productIds as $index => $rawProductId) {
                    $rawQty = $qtys[$index] ?? '';
                    if (trim((string)$rawProductId) === '' && trim((string)$rawQty) === '') {
                        continue;
                    }
                    $lines[] = ['product_id' => (int)$rawProductId, 'qty' => (float)$rawQty];
                }
            }
            \Plugins\Ledger\Services\StockTransferService::createDocumentDraft([
                'from_location_id' => $input['from_location_id'] ?? '',
                'to_location_id' => $input['to_location_id'] ?? 0,
                'reference_no' => $input['reference_no'] ?? '',
                'lines' => $lines,
            ], $actor);
            self::flash('ok', 'Stock transfer document draft created.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    public static function postTransferDocument(int $documentId): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock transfers require an authenticated actor.');
            }
            $result = \Plugins\Ledger\Services\StockTransferService::postDocument($documentId, $actor);
            self::flash('ok', ($result['replayed'] ?? false) ? 'Stock transfer document already posted.' : 'Stock transfer document posted.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    public static function reverseTransferDocument(int $documentId): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock transfers require an authenticated actor.');
            }
            $result = \Plugins\Ledger\Services\StockTransferService::reverseDocument($documentId, $actor);
            self::flash('ok', ($result['replayed'] ?? false) ? 'Stock transfer document already reversed.' : 'Stock transfer document reversed.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    public static function reverseTransfer(int $transferId): void
    {
        LedgerMaintenance::ensureSchema();
        require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/StockTransferService.php';
        try {
            $actor = \App\Core\Auth::user();
            if (!is_array($actor)) {
                throw new \RuntimeException('Stock transfers require an authenticated actor.');
            }
            $result = \Plugins\Ledger\Services\StockTransferService::reversePosted($transferId, $actor);
            self::flash('ok', ($result['replayed'] ?? false) ? 'Stock transfer already reversed.' : 'Stock transfer reversed.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
    }

    /**
     * Location master management (Pass 459): existing Ledger administrator
     * surfaces only (routes requireAdmin + CSRF). Locations are
     * organization-scoped master data; creation validates a real
     * organization and a per-organization unique code.
     */
    public static function locationsPage(View $view): void
    {
        LedgerMaintenance::ensureSchema();

        $view->render('Ledger::locations.php', [
            'pageTitle' => 'Stock Locations',
            'locations' => DB::fetchAll('SELECT id, organization_id, code, name, location_type, is_active FROM stock_locations ORDER BY organization_id ASC, code ASC LIMIT 1000') ?: [],
            'organizations' => DB::fetchAll('SELECT id, company_code, company_name FROM org_companies WHERE is_active = 1 ORDER BY company_name ASC LIMIT 1000') ?: [],
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function createLocation(array $input): void
    {
        LedgerMaintenance::ensureSchema();

        $organizationId = (int)($input['organization_id'] ?? 0);
        $code = trim((string)($input['code'] ?? ''));
        $name = trim((string)($input['name'] ?? ''));
        $type = trim((string)($input['location_type'] ?? 'bin'));
        if ($organizationId <= 0 || DB::fetchOne('SELECT id FROM org_companies WHERE id=? LIMIT 1', [$organizationId]) === null) {
            self::flash('err', 'A valid organization is required.');
            return;
        }
        if ($code === '') {
            self::flash('err', 'Location code is required.');
            return;
        }
        if (!in_array($type, ['warehouse', 'zone', 'bin'], true)) {
            $type = 'bin';
        }
        try {
            DB::query(
                'INSERT INTO stock_locations (organization_id, code, name, location_type, is_active) VALUES (?, ?, ?, ?, 1)',
                [$organizationId, $code, $name !== '' ? $name : $code, $type]
            );
        } catch (\Throwable $e) {
            self::flash('err', 'Location could not be created (duplicate code for this organization?).');
            return;
        }
        self::flash('ok', 'Stock location created.');
    }

    public static function setLocationActive(int $locationId, bool $active): void
    {
        LedgerMaintenance::ensureSchema();
        if ($locationId <= 0) {
            self::flash('err', 'Invalid location id.');
            return;
        }
        DB::query('UPDATE stock_locations SET is_active=? WHERE id=?', [$active ? 1 : 0, $locationId]);
        self::flash('ok', 'Stock location updated.');
    }

    private static function flash(string $key, string $msg): void
    {
        $_SESSION['ledger_flash_' . $key] = $msg;
    }

    private static function pullFlash(string $key): string
    {
        $sessionKey = 'ledger_flash_' . $key;
        $value = (string)($_SESSION[$sessionKey] ?? '');
        unset($_SESSION[$sessionKey]);
        return $value;
    }

    private static function recalculateCoverage(array $productIds): void
    {
        try {
            CoverageService::recalculateForProducts($productIds);
        } catch (\Throwable $e) {
            self::flash('err', 'Coverage refresh failed: ' . $e->getMessage());
        }
    }
}
