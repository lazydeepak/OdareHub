<?php

declare(strict_types=1);

namespace Plugins\DispatchEntries\Controllers;

use App\Core\Auth;
use App\Core\AuditLogService;
use App\Core\DB;
use App\Core\EntityContext;
use App\Core\HandoffEngine;
use App\Core\PackageManager;
use App\Core\PdfService;
use App\Core\View;
use App\Services\ExportHistoryService;
use Plugins\Base\Services\HandoffTrackingService;
use Plugins\DispatchEntries\DispatchEntryService;
use Plugins\DispatchEntries\Services\DispatchPreparationService;
use Plugins\DispatchEntries\Services\DispatchReleaseAuthority;
use Plugins\DispatchEntries\Services\DispatchReleaseExecutor;
use Plugins\DispatchEntries\Services\DispatchLeaderDashboardService;
use Plugins\DispatchEntries\Services\DispatchWorkflow;
use Plugins\Coverage\Services\CoverageService;
use Plugins\Workflow\Services\WorkflowGovernance;
use Plugins\Workflow\Services\WorkflowPolicy;
use Plugins\Workflow\Services\WorkflowTransitionEngine;

require_once APP_ROOT . '/plugins/Base/Services/HandoffTrackingService.php';
require_once __DIR__ . '/../Services/DispatchLeaderDashboardService.php';
require_once __DIR__ . '/../Services/DispatchWorkflow.php';
require_once __DIR__ . '/../Services/DispatchPreparationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';
require_once __DIR__ . '/../Services/DispatchReleaseAuthority.php';
require_once __DIR__ . '/../Services/DispatchReleaseExecutor.php';
require_once __DIR__ . '/../DispatchEntryService.php';

/**
 * Responsibility: Administrative dispatch surface — leader
 * dashboard, CRUD, draft creation via DispatchPreparationService,
 * and release actions via DispatchReleaseExecutor.
 * Layer: Plugins\DispatchEntries\Controllers
 * Dependencies: DispatchEntryService, DispatchPreparationService,
 * DispatchReleaseAuthority/Executor, DispatchLeaderDashboardService,
 * CoverageService, WorkflowGovernance/Policy/TransitionEngine.
 * Authorization: admin ACL plus workflow policy gates evaluated
 * server-side per action; release authority/executor revalidate
 * admission under lock — this controller grants nothing itself.
 * Tables: dispatch_entries via owning services only.
 */
final class DispatchEntriesController
{
    public static function leaderDashboard(View $view, ?array $currentUser = null): void
    {
        $payload = DispatchLeaderDashboardService::build($_GET, $currentUser);
        $view->render('DispatchEntries::leader.php', [
            'pageTitle' => 'Dispatch Workspace',
            'dashboard' => $payload,
        ]);
    }

    public static function index(View $view): void
    {
        DispatchWorkflow::ensureSchema();
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        $dispatchDate = trim((string)($_GET['dispatch_date'] ?? ''));
        $status = trim((string)($_GET['dispatch_status'] ?? ''));

        $sql = "SELECT d.*, p.parts_name, p.parts_number
                FROM dispatch_entries d
                INNER JOIN products p ON p.id = d.product_id
                WHERE 1=1";
        $params = [];

        if ($dispatchDate !== '') {
            $sql .= ' AND d.dispatch_date = ?';
            $params[] = $dispatchDate;
        }
        if ($status !== '') {
            $sql .= ' AND d.dispatch_status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY d.dispatch_date DESC, d.id DESC LIMIT 350';

        $rows = DB::fetchAll($sql, $params);
        $auditSummary = AuditLogService::latestByEntityIds(WorkflowPolicy::MODULE_DISPATCH_ENTRY, array_map(static fn (array $row): int => (int)($row['id'] ?? 0), $rows));

        $view->render('DispatchEntries::index.php', [
            'pageTitle' => 'Dispatch Entries',
            'rows' => $rows,
            'audit_summary' => $auditSummary,
            'dispatch_date' => $dispatchDate,
            'dispatch_status' => $status,
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function addForm(View $view): void
    {
        DispatchWorkflow::ensureSchema();
        WorkflowGovernance::ensureSchema();

        $old = $_SESSION['dispatch_entries_old'] ?? [];
        if (($old['dispatch_date'] ?? '') === '' && trim((string)($_GET['dispatch_date'] ?? '')) !== '') {
            $old['dispatch_date'] = trim((string)$_GET['dispatch_date']);
        }
        if ((int)($old['product_id'] ?? 0) <= 0 && (int)($_GET['product_id'] ?? 0) > 0) {
            $old['product_id'] = (int)$_GET['product_id'];
        }
        if ((int)($old['daily_order_id'] ?? 0) <= 0 && (int)($_GET['daily_order_id'] ?? 0) > 0) {
            $old['daily_order_id'] = (int)$_GET['daily_order_id'];
        }
        if ((int)($old['qc_entry_id'] ?? 0) <= 0 && (int)($_GET['qc_entry_id'] ?? 0) > 0) {
            $old['qc_entry_id'] = (int)$_GET['qc_entry_id'];
        }
        if ((string)($old['dispatch_status'] ?? '') === '' && trim((string)($_GET['dispatch_status'] ?? '')) !== '') {
            $old['dispatch_status'] = trim((string)$_GET['dispatch_status']);
        }
        if ((string)($old['status_reason'] ?? '') === '' && trim((string)($_GET['status_reason'] ?? '')) !== '') {
            $old['status_reason'] = trim((string)$_GET['status_reason']);
        }
        if ((string)($old['status_note'] ?? '') === '' && trim((string)($_GET['status_note'] ?? '')) !== '') {
            $old['status_note'] = trim((string)$_GET['status_note']);
        }
        if ((string)($old['dispatchable_qty'] ?? '') === '' && trim((string)($_GET['dispatchable_qty'] ?? '')) !== '') {
            $old['dispatchable_qty'] = trim((string)$_GET['dispatchable_qty']);
        }
        if ((string)($old['destination'] ?? '') === '' && trim((string)($_GET['destination'] ?? '')) !== '') {
            $old['destination'] = trim((string)$_GET['destination']);
        }
        $selectedProductId = (int)($old['product_id'] ?? 0);
        $view->render('DispatchEntries::add.php', [
            'pageTitle' => 'Add Dispatch Entry',
            'products' => self::products(),
            'daily_orders' => self::dailyOrders(),
            'production_plans' => self::productionPlans(),
            'production_entries' => self::productionEntries(),
            'qc_entries' => self::qcEntries(),
            'old' => $old,
            'status_options' => DispatchWorkflow::statusOptions(),
            'available_stock' => $selectedProductId > 0 ? self::currentStockBalance($selectedProductId) : null,
            'error' => self::pullFlash('err'),
        ]);
        unset($_SESSION['dispatch_entries_old']);
    }

    public static function create(array $input): void
    {
        DispatchWorkflow::ensureSchema();
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        try {
            $data = self::sanitize($input);
        } catch (\Throwable) {
            self::flash('err', 'Invalid dispatch payload.');
            header('Location: /dispatch-entries/add');
            exit;
        }
        $_SESSION['dispatch_entries_old'] = $data;

        if ($data['dispatch_date'] === '' || $data['product_id'] <= 0 || $data['dispatchable_qty'] <= 0) {
            self::flash('err', 'Dispatch date, product, and dispatchable qty are required.');
            header('Location: /dispatch-entries/add');
            exit;
        }

        try {
            self::assertDispatchLinksConsistent($data);
            $workflow = DispatchWorkflow::prepareForSave($data, null, Auth::user());
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
            header('Location: /dispatch-entries/add');
            exit;
        }

        if ((string)($workflow['dispatch_status'] ?? '') === DispatchWorkflow::STATUS_DRAFT) {
            try {
                $draft = DispatchPreparationService::prepareDraft([
                    'production_entry_id' => $input['production_entry_id'] ?? null,
                    'qc_entry_id' => $input['qc_entry_id'] ?? null,
                    'product_id' => $input['product_id'] ?? null,
                    'dispatch_date' => (string)($data['dispatch_date'] ?? ''),
                    'dispatchable_qty' => (float)($data['dispatchable_qty'] ?? 0),
                    'destination' => (string)($data['destination'] ?? ''),
                    'remarks' => (string)($data['remarks'] ?? ''),
                ], EntityContext::fromUser(Auth::user()));
            } catch (\Throwable $e) {
                self::flash('err', 'Draft preparation failed: ' . $e->getMessage());
                header('Location: /dispatch-entries/add');
                exit;
            }
            unset($_SESSION['dispatch_entries_old']);
            self::flash('ok', 'Draft dispatch entry ' . (string)$draft['action'] . '.');
            header('Location: /dispatch-entries/edit?id=' . (int)$draft['dispatch_entry_id']);
            exit;
        }
        self::flash('err', 'New dispatch records must be created as Draft through the governed preparation workflow.');
        header('Location: /dispatch-entries/add');
        exit;
    }

    public static function createDraft(array $input): void
    {
        DispatchWorkflow::ensureSchema();
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        $fallback = self::normalizeRedirect((string)($input['failure_fallback'] ?? '/apps/manufacturing/coverage'), '/apps/manufacturing/coverage');
        try {
            $productId = self::strictOptionalId($input['product_id'] ?? 0);
            $dailyOrderId = self::strictOptionalId($input['daily_order_id'] ?? 0);
            $qcEntryId = self::strictOptionalId($input['qc_entry_id'] ?? 0);
        } catch (\Throwable) {
            self::flash('err', 'Invalid dispatch payload.');
            header('Location: ' . $fallback);
            exit;
        }
        $dispatchableQty = round(max(0.0, (float)($input['covered_qty'] ?? 0)), 2);
        $dispatchDate = self::normalizeDraftDate((string)($input['required_date'] ?? ''));
        $customerName = trim((string)($input['customer_name'] ?? ''));

        if ($productId <= 0 || $dispatchableQty <= 0) {
            self::flash('err', 'Draft dispatch requires a product and covered quantity.');
            header('Location: ' . $fallback);
            exit;
        }

        $destination = $customerName !== '' ? $customerName : 'Pending Dispatch';
        $remarks = self::buildDraftNotes([
            'Coverage dispatch draft created from dashboard.',
            $dailyOrderId > 0 ? 'Daily Order #' . $dailyOrderId : '',
            $qcEntryId > 0 ? 'QC Entry #' . $qcEntryId : '',
            'Covered qty ' . number_format($dispatchableQty, 2, '.', ''),
        ]);

        // Exact upstream identity only: a coverage draft is anchored to the
        // production entry behind its QC reference. No entry, no Draft.
        $productionEntryId = 0;
        if ($qcEntryId > 0) {
            $qcRow = DB::fetchOne('SELECT production_entry_id FROM qc_entries WHERE id=? LIMIT 1', [$qcEntryId]);
            $productionEntryId = (int)($qcRow['production_entry_id'] ?? 0);
        }

        try {
            $result = DispatchPreparationService::prepareDraft([
                'production_entry_id' => $productionEntryId,
                'qc_entry_id' => $qcEntryId > 0 ? $qcEntryId : 0,
                'product_id' => $productId,
                'dispatch_date' => $dispatchDate,
                'dispatchable_qty' => $dispatchableQty,
                'destination' => $destination,
                'remarks' => $remarks,
            ], EntityContext::fromUser(Auth::user()));
        } catch (\Throwable $e) {
            self::flash('err', 'Draft dispatch preparation failed: ' . $e->getMessage());
            header('Location: ' . $fallback);
            exit;
        }

        self::flash('ok', 'Draft dispatch entry ' . (string)$result['action'] . '.');
        header('Location: /dispatch-entries/edit?id=' . (int)$result['dispatch_entry_id']);
        exit;
    }

    public static function release(array $input, ?array $currentUser = null): void
    {
        $redirect = self::normalizeRedirect((string)($input['redirect'] ?? '/apps/manufacturing/dispatch-entries'), '/apps/manufacturing/dispatch-entries');
        $entryId = (int)($input['id'] ?? 0);
        try {
            DispatchReleaseExecutor::execute(
                [
                    'dispatch_entry_id' => $input['id'] ?? null,
                    'action' => (string)($input['action'] ?? DispatchReleaseAuthority::ACTION_RELEASE),
                    'expected_status' => (string)($input['expected_status'] ?? ''),
                    'reason' => (string)($input['reason'] ?? ''),
                    'note' => (string)($input['note'] ?? ''),
                ],
                EntityContext::fromUser($currentUser ?? Auth::user()),
                null,
                is_array($currentUser) ? $currentUser : null
            );
            self::flash('ok', (string)t('dispatch_entries.release_completed'));
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
        header('Location: ' . ($entryId > 0 ? '/apps/manufacturing/dispatch-entries/edit?id=' . $entryId : $redirect));
        exit;
    }

    public static function editForm(View $view, int $id): void
    {
        DispatchWorkflow::ensureSchema();
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();
        HandoffTrackingService::syncDispatchEntry($id);

        if ($id <= 0) {
            self::flash('err', 'Invalid dispatch entry id.');
            header('Location: /dispatch-entries');
            exit;
        }

        $row = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1', [$id]);
        if (!$row) {
            self::flash('err', 'Dispatch entry not found.');
            header('Location: /dispatch-entries');
            exit;
        }

        $row = WorkflowGovernance::withDefaults($row);
        $currentUser = Auth::user();
        $workflowActions = WorkflowTransitionEngine::allowedActions(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $row, $currentUser);
        $workflowActionKeys = array_column($workflowActions, 'action');

        $releaseActions = [];
        foreach ([DispatchReleaseAuthority::ACTION_RELEASE, DispatchReleaseAuthority::ACTION_CLEAR, DispatchReleaseAuthority::ACTION_SUSPEND, DispatchReleaseAuthority::ACTION_CANCEL] as $releaseAction) {
            try {
                $releaseDecision = DispatchReleaseAuthority::authorize($row, $releaseAction, is_array($currentUser) ? $currentUser : null);
                if (($releaseDecision['allowed'] ?? false) === true) {
                    $releaseActions[] = $releaseAction;
                }
            } catch (\Throwable) {
                // Unproven context offers no release action.
            }
        }

        $view->render('DispatchEntries::edit.php', [
            'pageTitle' => 'Edit Dispatch Entry',
            'row' => $row,
            'release_actions' => $releaseActions,
            'products' => self::products(),
            'daily_orders' => self::dailyOrders(),
            'production_plans' => self::productionPlans(),
            'production_entries' => self::productionEntries(),
            'qc_entries' => self::qcEntries(),
            'status_options' => DispatchWorkflow::statusOptions(),
            'available_stock' => self::hasLedgerTable() ? self::currentStockBalance((int)$row['product_id']) + (float)($row['dispatchable_qty'] ?? 0) : null,
            'pdf_ready' => self::pdfService()->isReady(),
            'recent_transitions' => DispatchWorkflow::recentTransitions($id),
            'error' => self::pullFlash('err'),
            'governance' => [
                'locked' => WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $row),
                'can_submit' => in_array('submit', $workflowActionKeys, true),
                'can_approve' => in_array('approve', $workflowActionKeys, true),
                'can_reject' => in_array('reject', $workflowActionKeys, true),
                'can_reopen' => in_array('reopen', $workflowActionKeys, true),
                'can_override' => WorkflowPolicy::canTransitionApproval(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $row, 'unlock_override', $currentUser),
                'can_finalize' => in_array('finalize', $workflowActionKeys, true),
                'role' => WorkflowPolicy::roleSlug($currentUser),
                'actions' => $workflowActions,
            ],
            'approval_events' => self::approvalEvents(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $id),
            'ownership_summary' => HandoffEngine::summaryForEntity('dispatch_entry', $id),
            'activity_timeline' => AuditLogService::timeline(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $id, 80),
        ]);
    }

    public static function printPdf(int $id, bool $download): void
    {
        if ($id <= 0) {
            self::flash('err', 'Invalid dispatch entry id.');
            header('Location: /dispatch-entries');
            exit;
        }

        $entry = DB::fetchOne(
            'SELECT d.*, p.parts_name, p.parts_number, q.checked_qty AS qc_checked_qty, q.pass_qty AS qc_pass_qty, q.fail_qty AS qc_fail_qty
             FROM dispatch_entries d
             INNER JOIN products p ON p.id = d.product_id
             LEFT JOIN qc_entries q ON q.id = d.qc_entry_id
             WHERE d.id = ? LIMIT 1',
            [$id]
        );

        if (!$entry) {
            self::flash('err', 'Dispatch entry not found.');
            header('Location: /dispatch-entries');
            exit;
        }

        $pdfService = self::pdfService();
        if (!$pdfService->isReady()) {
            self::recordPdfExportFailure('dispatch-entry:' . (int)$id, 'PDF library is not available.');
            self::flash('err', 'PDF library is not available. Install dependencies with composer install.');
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }

        try {
            $html = self::renderPdfTemplate('DispatchEntries::pdf_dispatch_entry.php', [
                'entry' => $entry,
                'generatedAt' => date('Y-m-d H:i:s'),
            ]);
            $pdf = $pdfService->outputFromHtml($html, [
                'paper' => 'A4',
                'orientation' => 'portrait',
            ]);
            $filename = 'dispatch-entry-' . (int)$entry['id'] . '.pdf';
            self::recordPdfExportSuccess('dispatch-entry:' . (int)$entry['id'], $filename, $download, [
                'record_id' => (int)$entry['id'],
                'route' => '/dispatch-entries/print-pdf',
                'mode' => $download ? 'download' : 'inline',
            ]);
            $pdfService->stream($pdf, $filename, $download);
            exit;
        } catch (\Throwable $e) {
            self::recordPdfExportFailure('dispatch-entry:' . (int)$id, $e->getMessage());
            self::flash('err', 'PDF render failed: ' . $e->getMessage());
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }
    }

    public static function update(array $input): void
    {
        DispatchWorkflow::ensureSchema();
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        try {
            $id = self::strictRequiredId($input['id'] ?? 0);
            $data = self::sanitize($input);
        } catch (\Throwable) {
            self::flash('err', 'Invalid dispatch payload.');
            header('Location: /dispatch-entries');
            exit;
        }

        if ($data['dispatch_date'] === '' || $data['product_id'] <= 0 || $data['dispatchable_qty'] <= 0) {
            self::flash('err', 'Invalid payload.');
            header('Location: /dispatch-entries');
            exit;
        }

        $existing = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1', [$id]);
        if (!$existing) {
            self::flash('err', 'Dispatch entry not found.');
            header('Location: /dispatch-entries');
            exit;
        }

        $existing = WorkflowGovernance::withDefaults($existing);
        if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $existing)) {
            self::flash('err', 'This dispatch entry is locked. Reopen the record before editing.');
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }

        try {
            self::assertDispatchLinksConsistent($data);
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }

        $requestedStatus = DispatchWorkflow::normalizeStatus((string)($data['dispatch_status'] ?? ''), (string)($existing['dispatch_status'] ?? DispatchWorkflow::STATUS_READY));
        $ordinaryReleaseBlock = DispatchReleaseAuthority::ordinaryMutationBlocked($existing, $requestedStatus);
        if ($ordinaryReleaseBlock !== null) {
            self::flash('err', 'Dispatch release state must be changed through the governed release action.');
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }
        $preparationOwnedFields = [
            'dispatch_date',
            'daily_order_id',
            'production_plan_id',
            'production_entry_id',
            'qc_entry_id',
            'product_id',
            'dispatchable_qty',
            'destination',
            'dispatch_type',
            'cases_count',
            'pallets_count',
            'remarks',
        ];
        $preservePreparationFields = (string)($existing['dispatch_status'] ?? '') === DispatchWorkflow::STATUS_DRAFT
            && $requestedStatus !== DispatchWorkflow::STATUS_DRAFT;
        if ($preservePreparationFields) {
            // A lifecycle transition must not rewrite preparation-owned
            // identity or descriptive fields. Pure lifecycle actions use the
            // separately governed transition route.
            foreach ($preparationOwnedFields as $preparationField) {
                if (array_key_exists($preparationField, $existing)) {
                    $data[$preparationField] = $existing[$preparationField];
                }
            }
        }
        $workflowAction = self::workflowActionForDispatchStatus((string)($existing['dispatch_status'] ?? ''), $requestedStatus);
        if ($workflowAction !== null) {
            $validation = WorkflowTransitionEngine::validateTransition(
                WorkflowPolicy::MODULE_DISPATCH_ENTRY,
                $existing,
                $workflowAction,
                Auth::user(),
                (string)($data['status_reason'] ?? ''),
                (string)($data['status_note'] ?? '')
            );
            if (!(bool)($validation['ok'] ?? false)) {
                self::flash('err', (string)($validation['message'] ?? 'Dispatch workflow transition is not allowed.'));
                header('Location: /dispatch-entries/edit?id=' . $id);
                exit;
            }
        }

        try {
            $workflow = DispatchWorkflow::prepareForSave($data, $existing, Auth::user());
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }

        if ((string)($workflow['dispatch_status'] ?? '') === DispatchWorkflow::STATUS_DRAFT
            && (string)($existing['dispatch_status'] ?? '') === DispatchWorkflow::STATUS_DRAFT) {
            try {
                DispatchPreparationService::prepareDraft([
                    'dispatch_entry_id' => $id,
                    'production_entry_id' => $input['production_entry_id'] ?? null,
                    'qc_entry_id' => $input['qc_entry_id'] ?? null,
                    'product_id' => $input['product_id'] ?? null,
                    'dispatch_date' => (string)($data['dispatch_date'] ?? ''),
                    'dispatchable_qty' => (float)($data['dispatchable_qty'] ?? 0),
                    'destination' => (string)($data['destination'] ?? ''),
                    'remarks' => (string)($data['remarks'] ?? ''),
                ], EntityContext::fromUser(Auth::user()));
            } catch (\Throwable $e) {
                self::flash('err', 'Draft preparation update failed: ' . $e->getMessage());
                header('Location: /dispatch-entries/edit?id=' . $id);
                exit;
            }
            self::flash('ok', 'Draft dispatch preparation updated.');
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }
        $lockAt = $existing['locked_at'] ?? null;
        $lockBy = $existing['locked_by'] ?? null;
        if (strtolower(trim((string)($workflow['dispatch_status'] ?? ''))) === 'dispatched') {
            $lockAt = $lockAt ?: date('Y-m-d H:i:s');
            $lockBy = $lockBy ?: WorkflowGovernance::actorId(Auth::user());
        }

        $oldProductId = (int)($existing['product_id'] ?? 0);

        $updateData = [
            'dispatch_date' => $data['dispatch_date'],
            'daily_order_id' => $data['daily_order_id'] > 0 ? $data['daily_order_id'] : null,
            'production_plan_id' => $data['production_plan_id'] > 0 ? $data['production_plan_id'] : null,
            'production_entry_id' => $data['production_entry_id'] > 0 ? $data['production_entry_id'] : null,
            'qc_entry_id' => $data['qc_entry_id'] > 0 ? $data['qc_entry_id'] : null,
            'product_id' => $data['product_id'],
            'dispatchable_qty' => $data['dispatchable_qty'],
            'destination' => $data['destination'],
            'dispatch_type' => $data['dispatch_type'],
            'dispatch_status' => $workflow['dispatch_status'],
            'workflow_state' => self::workflowStateForDispatchStatus((string)$workflow['dispatch_status'], $existing),
            'remarks' => $data['remarks'],
            'status_reason' => $workflow['status_reason'],
            'status_note' => $workflow['status_note'],
            'released_at' => $workflow['released_at'],
            'blocked_at' => $workflow['blocked_at'],
            'dispatched_at' => $workflow['dispatched_at'],
            'last_transition_at' => $workflow['last_transition_at'],
            'status_updated_by' => $workflow['status_updated_by'],
            'locked_by' => $lockBy,
            'locked_at' => $lockAt,
        ];

        if ($preservePreparationFields) {
            // Never write preparation-owned fields from the unlocked snapshot:
            // a newer value written by another actor must not be overwritten.
            foreach ($preparationOwnedFields as $preparationField) {
                unset($updateData[$preparationField]);
            }
        }

        $context = EntityContext::fromUser(Auth::user());

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the dispatch update transaction.');
        }
        try {
            // Persistence is authorized against the row it writes: the earlier
            // unlocked decision is not trusted if the record changed.
            $lockedExisting = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
            $staleReason = DispatchReleaseAuthority::staleMutationReason(
                is_array($lockedExisting) ? $lockedExisting : null,
                $existing,
                (string)$workflow['dispatch_status']
            );
            if ($staleReason !== null) {
                throw new \RuntimeException(
                    $staleReason === 'record_stale'
                        ? 'Dispatch entry state changed; reload before continuing.'
                        : ($staleReason === 'record_unavailable'
                            ? 'Dispatch entry not found.'
                            : 'Dispatch release state must be changed through the governed release action.')
                );
            }
            if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $lockedExisting)) {
                throw new \RuntimeException('This dispatch entry is locked. Reopen the record before editing.');
            }
            if (!DispatchEntryService::update($id, $updateData, $context, $lockedExisting)) {
                throw new \RuntimeException('Dispatch entry update failed.');
            }
            self::syncLedgerState($id, $data, $workflow['product'], $lockedExisting, $workflow['dispatch_status']);
            DispatchWorkflow::recordTransition($id, is_array($workflow['transition'] ?? null) ? $workflow['transition'] : null);
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the dispatch update transaction.');
            }
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', 'Update failed: ' . $e->getMessage());
            header('Location: /dispatch-entries/edit?id=' . $id);
            exit;
        }

        self::recalculateCoverage([$oldProductId, $data['product_id']]);
        HandoffTrackingService::syncDispatchEntry($id, (int)($existing['qc_entry_id'] ?? 0));

        $after = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1', [$id]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_DISPATCH_ENTRY,
            $id,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_UPDATED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'dispatch',
                'old_state' => (string)($existing['dispatch_status'] ?? ''),
                'new_state' => (string)($after['dispatch_status'] ?? ''),
                'reason' => (string)($workflow['status_reason'] ?? ''),
                'note' => 'Dispatch entry updated.',
                'diff' => AuditLogService::diffImportantFields($existing, $after, self::auditDiffFields()),
            ]
        );

        if ($workflowAction !== null && strtolower(trim((string)($existing['dispatch_status'] ?? ''))) !== strtolower(trim((string)($after['dispatch_status'] ?? '')))) {
            self::auditWorkflowLifecycle($id, $existing, $after, $workflowAction, Auth::user(), (string)($workflow['status_reason'] ?? ''), (string)($workflow['status_note'] ?? ''));
        }

        self::flash('ok', self::createSuccessMessage((string)$workflow['dispatch_status'], (string)($existing['dispatch_status'] ?? '')));
    }

    public static function delete(int $id): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        if ($id <= 0) {
            self::flash('err', 'Invalid dispatch entry id.');
            return;
        }
        $existing = DB::fetchOne('SELECT id, product_id, qc_entry_id, dispatch_status FROM dispatch_entries WHERE id=? LIMIT 1', [$id]);
        if (!$existing) {
            self::flash('err', 'Dispatch entry not found.');
            return;
        }

        // Released/executed records are governed-terminal: deletion would
        // raw-delete ledger rows instead of reversing through compensating
        // entries, so it is refused here (Draft/Hold/Blocked/Cancelled
        // remain deletable, subject to the governance lock below).
        if (DispatchReleaseAuthority::ordinaryMutationBlocked($existing, (string)($existing['dispatch_status'] ?? '')) !== null) {
            self::flash('err', 'Released or executed dispatch entries cannot be deleted. Correct them through the governed release/execution workflow.');
            return;
        }

        $fullExisting = WorkflowGovernance::fetchRecord(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $id);
        if (is_array($fullExisting) && WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, WorkflowGovernance::withDefaults($fullExisting))) {
            self::flash('err', 'Locked dispatch entries cannot be deleted. Reopen first with governance reason.');
            return;
        }

        $productId = (int)($existing['product_id'] ?? 0);

        $db = DB::conn();
        $db->begin_transaction();
        try {
            $context = EntityContext::fromUser(Auth::user());
            self::deleteLedgerForEntry($id);
            if ($productId > 0 && self::hasLedgerTable()) {
                self::recalculateBalancesForProduct($productId);
            }
            DispatchEntryService::delete($id, $context);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', 'Delete failed: ' . $e->getMessage());
            return;
        }

        self::recalculateCoverage([$productId]);
        HandoffTrackingService::syncDispatchEntry($id, (int)($existing['qc_entry_id'] ?? 0));

        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_DISPATCH_ENTRY,
            $id,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_DELETED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'dispatch',
                'old_state' => (string)($fullExisting['dispatch_status'] ?? ''),
                'note' => 'Dispatch entry deleted.',
                'diff' => AuditLogService::diffImportantFields((array)$fullExisting, [], self::auditDiffFields()),
            ]
        );

        self::flash('ok', self::hasLedgerTable() ? 'Dispatch entry deleted and ledger adjusted.' : 'Dispatch entry deleted.');
    }

    public static function quickStatusUpdate(int $id, string $status, string $redirect, string $reason = '', string $note = '', ?array $currentUser = null): void
    {
        self::transition([
            'id' => $id,
            'target_status' => $status,
            'redirect' => $redirect,
            'reason' => $reason,
            'note' => $note,
        ], $currentUser);
    }

    public static function transition(array $input, ?array $currentUser = null): void
    {
        require_once __DIR__ . '/../DispatchEntryService.php';

        DispatchWorkflow::ensureSchema();
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        $redirect = self::normalizeRedirect((string)($input['redirect'] ?? '/apps/manufacturing/dispatch-ops'), '/apps/manufacturing/dispatch-ops');

        try {
            $id = self::strictRequiredId($input['id'] ?? 0);
        } catch (\Throwable) {
            self::flash('err', 'Invalid dispatch entry id.');
            header('Location: ' . $redirect);
            exit;
        }

        $entry = WorkflowGovernance::fetchRecord(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $id);
        if (!$entry) {
            self::flash('err', 'Dispatch entry not found.');
            header('Location: ' . $redirect);
            exit;
        }
        $entry = WorkflowGovernance::withDefaults($entry);
        $targetStatus = DispatchWorkflow::normalizeStatus((string)($input['target_status'] ?? $input['status'] ?? ''), (string)($entry['dispatch_status'] ?? DispatchWorkflow::STATUS_READY));

        // Ready and executed states are reached only through their governed
        // authorities; the generic transition route cannot enter or leave them.
        if (DispatchReleaseAuthority::ordinaryMutationBlocked($entry, $targetStatus) !== null) {
            self::flash('err', 'Dispatch release state must be changed through the governed release action.');
            header('Location: ' . $redirect);
            exit;
        }

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the dispatch transition transaction.');
        }
        try {
            // The lock protecting persistence is acquired before final
            // lifecycle authorization; the earlier read is not trusted.
            $lockedEntry = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
            if (!is_array($lockedEntry)) {
                throw new \RuntimeException('Dispatch entry not found.');
            }
            $lockedEntry = WorkflowGovernance::withDefaults($lockedEntry);
            $staleReason = DispatchReleaseAuthority::staleMutationReason($lockedEntry, $entry, $targetStatus);
            if ($staleReason !== null) {
                throw new \RuntimeException($staleReason === 'record_stale'
                    ? 'Dispatch entry state changed; reload before continuing.'
                    : ($staleReason === 'record_unavailable'
                        ? 'Dispatch entry not found.'
                        : 'Dispatch release state must be changed through the governed release action.'));
            }
            if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $lockedEntry) && $targetStatus !== DispatchWorkflow::STATUS_READY) {
                throw new \RuntimeException('This dispatch entry is locked. Reopen it before lifecycle changes.');
            }

            $workflowAction = self::workflowActionForDispatchStatus((string)($lockedEntry['dispatch_status'] ?? ''), $targetStatus);
            if ($workflowAction !== null) {
                $validation = WorkflowTransitionEngine::validateTransition(
                    WorkflowPolicy::MODULE_DISPATCH_ENTRY,
                    $lockedEntry,
                    $workflowAction,
                    $currentUser,
                    trim((string)($input['reason'] ?? '')),
                    trim((string)($input['note'] ?? ''))
                );
                if (!(bool)($validation['ok'] ?? false)) {
                    throw new \RuntimeException((string)($validation['message'] ?? 'Dispatch workflow transition is not allowed.'));
                }
            }

            $workflow = DispatchWorkflow::transition(
                $id,
                (string)($input['target_status'] ?? $input['status'] ?? ''),
                trim((string)($input['reason'] ?? '')),
                trim((string)($input['note'] ?? '')),
                $currentUser
            );

            $existing = is_array($workflow['entry'] ?? null) ? $workflow['entry'] : $lockedEntry;
            $updatedData = $existing;
            $updatedData['status_reason'] = $workflow['status_reason'];
            $updatedData['status_note'] = $workflow['status_note'];
            $updatedData['dispatch_status'] = $workflow['dispatch_status'];

            $lockAt = $existing['locked_at'] ?? null;
            $lockBy = $existing['locked_by'] ?? null;
            if (strtolower(trim((string)($workflow['dispatch_status'] ?? ''))) === 'dispatched') {
                $lockAt = $lockAt ?: date('Y-m-d H:i:s');
                $lockBy = $lockBy ?: WorkflowGovernance::actorId($currentUser);
            }

            $context = \App\Core\EntityContext::fromUser($currentUser);
            if (!\Plugins\DispatchEntries\DispatchEntryService::transitionStatus(
                $id,
                (string)$workflow['dispatch_status'],
                $context,
                trim((string)($input['reason'] ?? '')),
                trim((string)($input['note'] ?? ''))
            )) {
                throw new \RuntimeException('Dispatch lifecycle persistence failed.');
            }
            self::syncLedgerState($id, $updatedData, $workflow['product'], $existing, (string)$workflow['dispatch_status']);
            DispatchWorkflow::recordTransition($id, is_array($workflow['transition'] ?? null) ? $workflow['transition'] : null);
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the dispatch transition transaction.');
            }
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', 'Dispatch transition failed: ' . $e->getMessage());
            header('Location: ' . $redirect);
            exit;
        }
        self::recalculateCoverage([(int)($existing['product_id'] ?? 0)]);
        HandoffTrackingService::syncDispatchEntry($id, (int)($existing['qc_entry_id'] ?? 0));

        $after = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1', [$id]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_DISPATCH_ENTRY,
            $id,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_UPDATED,
            $currentUser,
            [
                'app' => 'manufacturing',
                'module' => 'dispatch',
                'old_state' => (string)($existing['dispatch_status'] ?? ''),
                'new_state' => (string)($after['dispatch_status'] ?? ''),
                'reason' => (string)($workflow['status_reason'] ?? ''),
                'note' => (string)($workflow['status_note'] ?? 'Dispatch status transition.'),
                'diff' => AuditLogService::diffImportantFields($existing, $after, self::auditDiffFields()),
            ]
        );
        if ($workflowAction !== null) {
            self::auditWorkflowLifecycle($id, $existing, $after, $workflowAction, $currentUser, (string)($workflow['status_reason'] ?? ''), (string)($workflow['status_note'] ?? ''));
        }

        self::flash('ok', self::createTransitionMessage((string)($input['target_status'] ?? $input['status'] ?? ''), (string)$workflow['dispatch_status']));
        header('Location: ' . $redirect);
        exit;
    }

    public static function approvalAction(array $input, ?array $currentUser = null): void
    {
        require_once __DIR__ . '/../DispatchEntryService.php';
        require_once __DIR__ . '/../Services/DispatchWorkflow.php';

        WorkflowTransitionEngine::ensureSchema();
        DispatchWorkflow::ensureSchema();

        try {
            $id = self::strictRequiredId($input['id'] ?? 0);
        } catch (\Throwable) {
            $id = 0;
        }
        $rawAction = strtolower(trim((string)($input['action'] ?? '')));
        $action = $rawAction === 'unlock_override' ? 'reopen' : $rawAction;
        $note = trim((string)($input['note'] ?? ''));
        $reason = trim((string)($input['reason'] ?? ''));
        $redirect = self::normalizeRedirect((string)($input['redirect'] ?? ('/dispatch-entries/edit?id=' . $id)), '/dispatch-entries');

        if ($id <= 0 || !in_array($action, ['submit', 'approve', 'reject', 'reopen', 'hold', 'resume', 'finalize', 'cancel', 'handoff'], true)) {
            self::flash('err', 'Invalid governance request.');
            header('Location: /dispatch-entries');
            exit;
        }

        $existing = WorkflowTransitionEngine::fetchRecord(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $id);
        if (!$existing) {
            self::flash('err', 'Dispatch entry not found.');
            header('Location: /dispatch-entries');
            exit;
        }
        $governanceTarget = DispatchEntryService::actionToStatus($action);
        if (DispatchReleaseAuthority::ordinaryMutationBlocked($existing, (string)($governanceTarget ?? '')) !== null) {
            self::flash('err', 'Dispatch release state must be changed through the governed release action.');
            header('Location: ' . $redirect);
            exit;
        }
        if ($rawAction === 'unlock_override') {
            $existingWithDefaults = WorkflowGovernance::withDefaults($existing);
            $reopenDefinition = \Plugins\Workflow\Services\WorkflowRegistry::entity(
                \Plugins\Workflow\Services\WorkflowRegistry::ENTITY_DISPATCH_ENTRY
            );
            $reopenPermission = trim((string)(($reopenDefinition['transitions'] ?? [])['reopen']['permission'] ?? ''));
            if ($reopenPermission === '' || !\App\Core\AclPolicy::can($reopenPermission, $currentUser)
                || !WorkflowPolicy::canOverrideLock(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $currentUser)
                || !WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $existingWithDefaults)) {
                self::flash('err', 'You are not allowed to override lock for this record.');
                header('Location: ' . $redirect);
                exit;
            }
            if ($reason === '') {
                self::flash('err', 'A reason is required for override actions.');
                header('Location: ' . $redirect);
                exit;
            }
            if ($note === '') {
                $note = 'Unlock override requested.';
            }
        }

        if (($action === 'approve' || $action === 'finalize') && ($validationError = WorkflowPolicy::validateForApproval(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $existing)) !== null) {
            self::flash('err', $validationError);
            header('Location: ' . $redirect);
            exit;
        }

        if (\Plugins\DispatchEntries\DispatchEntryService::isGovernanceOnlyAction($action)) {
            $db = DB::conn();
            $transactionOpen = false;
            try {
                if (!$db->begin_transaction()) {
                    throw new \RuntimeException('Could not begin the dispatch governance transaction.');
                }
                $transactionOpen = true;

                // Lock precedes final authorization and persistence.
                $lockedRejectEntry = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
                if (!is_array($lockedRejectEntry)) {
                    throw new \RuntimeException('Dispatch entry not found.');
                }
                $rejectStale = DispatchReleaseAuthority::staleMutationReason($lockedRejectEntry, $existing, (string)($governanceTarget ?? ''));
                if ($rejectStale !== null) {
                    throw new \RuntimeException($rejectStale === 'record_stale'
                        ? 'Dispatch entry state changed; reload before continuing.'
                        : ($rejectStale === 'record_unavailable'
                            ? 'Dispatch entry not found.'
                            : 'Dispatch release state must be changed through the governed release action.'));
                }

                // Repeat the governance validation against the locked record.
                $rejectValidation = WorkflowTransitionEngine::validateTransition(
                    WorkflowPolicy::MODULE_DISPATCH_ENTRY,
                    $lockedRejectEntry,
                    $action,
                    $currentUser,
                    $reason,
                    $note
                );
                if (!(bool)($rejectValidation['ok'] ?? false)) {
                    throw new \RuntimeException((string)($rejectValidation['message'] ?? 'Invalid governance request.'));
                }

                $context = \App\Core\EntityContext::fromUser($currentUser);
                if (!\Plugins\DispatchEntries\DispatchEntryService::rejectDispatch($id, $context, $reason, $note)) {
                    throw new \RuntimeException('Dispatch rejection persistence failed.');
                }
                if (!$db->commit()) {
                    throw new \RuntimeException('Could not commit the dispatch governance transaction.');
                }
                $transactionOpen = false;
            } catch (\Throwable $e) {
                if ($transactionOpen) {
                    $db->rollback();
                }
                self::flash('err', $e->getMessage());
                header('Location: ' . $redirect);
                exit;
            }
            self::flash('ok', 'Governance action applied: ' . ucfirst($action) . '.');
            header('Location: ' . $redirect);
            exit;
        }

        if (\Plugins\DispatchEntries\DispatchEntryService::isOperationalAction($action)) {
            $db = DB::conn();
            $transactionOpen = false;
            try {
                if (!$db->begin_transaction()) {
                    throw new \RuntimeException('Could not begin the dispatch governance transaction.');
                }
                $transactionOpen = true;

                // Lock precedes final authorization and persistence.
                $lockedOperationalEntry = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
                if (!is_array($lockedOperationalEntry)) {
                    throw new \RuntimeException('Dispatch entry not found.');
                }
                $operationalTarget = (string)(\Plugins\DispatchEntries\DispatchEntryService::actionToStatus($action) ?? '');
                $operationalStale = DispatchReleaseAuthority::staleMutationReason($lockedOperationalEntry, $existing, $operationalTarget);
                if ($operationalStale !== null) {
                    throw new \RuntimeException($operationalStale === 'record_stale'
                        ? 'Dispatch entry state changed; reload before continuing.'
                        : ($operationalStale === 'record_unavailable'
                            ? 'Dispatch entry not found.'
                            : 'Dispatch release state must be changed through the governed release action.'));
                }

                $result = WorkflowTransitionEngine::transition(
                    WorkflowPolicy::MODULE_DISPATCH_ENTRY,
                    $id,
                    $action,
                    $currentUser,
                    $reason,
                    $note
                );
                if (!(bool)($result['ok'] ?? false)) {
                    throw new \RuntimeException((string)($result['message'] ?? 'Operational action failed.'));
                }
                if (!$db->commit()) {
                    throw new \RuntimeException('Could not commit the dispatch governance transaction.');
                }
                $transactionOpen = false;
            } catch (\Throwable $e) {
                if ($transactionOpen) {
                    $db->rollback();
                }
                self::flash('err', $e->getMessage());
                header('Location: ' . $redirect);
                exit;
            }

            self::flash('ok', 'Governance action applied: ' . ucfirst($action) . '.');
            header('Location: ' . $redirect);
            exit;
        }

        $targetStatus = \Plugins\DispatchEntries\DispatchEntryService::actionToStatus($action);

        if ($targetStatus !== null) {
            // The direct status write enforces nothing by itself: the
            // registry permission, current-state eligibility, and
            // mandatory reason/note are established by the same engine
            // validation the update/transition paths use, before any
            // persistence. (Engine governance events are not claimed
            // here; lifecycle audit below records what actually ran.)
            $actionValidation = WorkflowTransitionEngine::validateTransition(
                WorkflowPolicy::MODULE_DISPATCH_ENTRY,
                $existing,
                $action,
                $currentUser,
                $reason,
                $note
            );
            if (!(bool)($actionValidation['ok'] ?? false)) {
                self::flash('err', (string)($actionValidation['message'] ?? 'Invalid governance request.'));
                header('Location: ' . $redirect);
                exit;
            }

            $db = DB::conn();
            $transactionOpen = false;
            $preparedRelease = null;
            $finalTargetStatus = $targetStatus;
            try {
                $context = \App\Core\EntityContext::fromUser($currentUser);
                if (!$db->begin_transaction()) {
                    throw new \RuntimeException('Could not begin the dispatch governance transaction.');
                }
                $transactionOpen = true;

                // Lock precedes final authorization and persistence.
                $lockedGovernanceEntry = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
                if (!is_array($lockedGovernanceEntry)) {
                    throw new \RuntimeException('Dispatch entry not found.');
                }
                $staleReason = DispatchReleaseAuthority::staleMutationReason($lockedGovernanceEntry, $existing, (string)$targetStatus);
                if ($staleReason !== null) {
                    throw new \RuntimeException($staleReason === 'record_stale'
                        ? 'Dispatch entry state changed; reload before continuing.'
                        : ($staleReason === 'record_unavailable'
                            ? 'Dispatch entry not found.'
                            : 'Dispatch release state must be changed through the governed release action.'));
                }

                // Repeat governance validation against the locked record.
                $lockedValidation = WorkflowTransitionEngine::validateTransition(
                    WorkflowPolicy::MODULE_DISPATCH_ENTRY,
                    $lockedGovernanceEntry,
                    $action,
                    $currentUser,
                    $reason,
                    $note
                );
                if (!(bool)($lockedValidation['ok'] ?? false)) {
                    throw new \RuntimeException((string)($lockedValidation['message'] ?? 'Invalid governance request.'));
                }

                // Protected targets are rejected before persistence.
                if (DispatchReleaseAuthority::ordinaryMutationBlocked($lockedGovernanceEntry, (string)$targetStatus) !== null) {
                    throw new \RuntimeException('Dispatch release state must be changed through the governed release action.');
                }

                if (DispatchWorkflow::countsAsReleased($targetStatus)) {
                    // Released outcomes must pass the same DispatchWorkflow
                    // release validation as the transition path.
                    $preparedRelease = DispatchWorkflow::transition($id, $targetStatus, $reason, $note, $currentUser);
                    $finalTargetStatus = (string)($preparedRelease['dispatch_status'] ?? $targetStatus);
                }
                if (!\Plugins\DispatchEntries\DispatchEntryService::transitionStatus($id, $finalTargetStatus, $context, $reason, $note)) {
                    throw new \RuntimeException('Dispatch lifecycle persistence failed.');
                }
                if (is_array($preparedRelease)) {
                    DispatchWorkflow::recordTransition($id, is_array($preparedRelease['transition'] ?? null) ? $preparedRelease['transition'] : null);
                    $releaseEntry = is_array($preparedRelease['entry'] ?? null) ? $preparedRelease['entry'] : [];
                    self::syncLedgerState(
                        $id,
                        $releaseEntry,
                        is_array($preparedRelease['product'] ?? null) ? $preparedRelease['product'] : [],
                        $releaseEntry,
                        $finalTargetStatus
                    );
                }
                if (!$db->commit()) {
                    throw new \RuntimeException('Could not commit the dispatch governance transaction.');
                }
                $transactionOpen = false;
            } catch (\Throwable $e) {
                if ($transactionOpen) {
                    $db->rollback();
                }
                self::flash('err', $e->getMessage());
                header('Location: ' . $redirect);
                exit;
            }

            // Post-commit secondary effects must never recharacterize a
            // committed transition as a failed, nonexistent operation.
            if (is_array($preparedRelease)) {
                $releaseEntry = is_array($preparedRelease['entry'] ?? null) ? $preparedRelease['entry'] : [];
                try {
                    HandoffTrackingService::syncDispatchEntry($id, (int)($releaseEntry['qc_entry_id'] ?? 0));
                } catch (\Throwable $e) {
                    error_log('DispatchEntriesController::approvalAction handoff sync after commit: ' . $e->getMessage());
                }
            }
            $afterAction = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1', [$id]) ?: [];
            if (strtolower(trim((string)($existing['dispatch_status'] ?? ''))) !== strtolower(trim((string)($afterAction['dispatch_status'] ?? '')))) {
                self::auditWorkflowLifecycle($id, $existing, $afterAction, $action, $currentUser, $reason, $note);
            }
            self::flash('ok', 'Governance action applied: ' . ucfirst($action) . '.');
            header('Location: ' . $redirect);
            exit;
        }

        // No unguarded fallback: every lifecycle mutation above is governed by
        // an explicitly authorized branch.
        self::flash('err', 'Unsupported dispatch governance action.');
        header('Location: ' . $redirect);
        exit;
    }

    private static function syncLedgerForEntry(int $entryId, int $productId, float $dispatchQty, string $notes): void
    {
        if (!self::hasLedgerTable() || $productId <= 0 || $dispatchQty <= 0) {
            return;
        }

        // Serialized owner mutation: Product row lock, in-lock availability
        // validation, idempotent source identity, and in-lock maintenance.
        \Plugins\Ledger\Services\LedgerMutationService::post(
            $productId,
            'DISPATCH_OUT',
            -abs($dispatchQty),
            'DE-' . $entryId,
            'DispatchEntries',
            $entryId,
            $notes,
            static function (float $balance) use ($dispatchQty): void {
                if ($balance + 0.0001 < abs($dispatchQty)) {
                    throw new \RuntimeException('Insufficient stock available for dispatch.');
                }
            },
            true,
            null,
            null,
            null,
            null,
            static function () use ($productId): void {
                self::recalculateBalancesForProduct($productId);
            },
            null,
            true
        );
    }

    private static function deleteLedgerForEntry(int $entryId): void
    {
        if (!self::hasLedgerTable()) {
            return;
        }

        DB::query('DELETE FROM stock_ledger_entries WHERE source_module=? AND source_id=?', ['DispatchEntries', $entryId]);
    }

    private static function fetchLedgerRowsForRecalc(int $productId): array
    {
        // Current-read fetch without product-index gap locks. Plain reads
        // can use a snapshot established before the caller's product lock
        // was acquired (measured stale/missing rows after a concurrent
        // rebuild), while range locking reads on
        // idx_stock_ledger_product deadlocked cross-product writers
        // (measured: gap locks vs insert intentions). Instead take this
        // product's snapshot ids, then fetch by primary key with NOWAIT
        // + bounded retry: snapshot ids still existing, plus a
        // primary-key range scan from the smallest snapshot id (rows
        // committed after the snapshot have monotonic auto-increment
        // ids above every snapshot id, so the range catches exactly
        // those; a max-id watermark would be contaminated by this
        // transaction's own inserts and hide interleaved rows).
        // Fetches repeat until the id set is stable (union across
        // rounds): a concurrent rebuild committing or recalculating
        // during the first round can transiently hide its row from a
        // locking range read (measured empty reads). Recalculation
        // runs under the product lock, so same-product rows cannot be
        // deleted mid-fetch and the union is safe.
        $snapshotIds = array_map(static fn (array $r): int => (int)$r['id'], DB::fetchAll('SELECT id FROM stock_ledger_entries WHERE product_id=?', [$productId]) ?: []);
        $rangeFloor = $snapshotIds !== [] ? min($snapshotIds) : 0;
        $lastError = new \RuntimeException('Lock wait timeout during balance recalculation.');
        for ($attempt = 0; $attempt < 100; $attempt++) {
            try {
                $byId = [];
                $previousCount = -1;
                for ($round = 0; $round < 3; $round++) {
                    if ($snapshotIds !== []) {
                        $placeholders = implode(',', array_fill(0, count($snapshotIds), '?'));
                        foreach (DB::fetchAll("SELECT id, product_id, qty_delta, balance_after, created_at FROM stock_ledger_entries WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE NOWAIT", $snapshotIds) ?: [] as $row) {
                            if ((int)($row['product_id'] ?? 0) === $productId) {
                                $byId[(int)$row['id']] = $row;
                            }
                        }
                    }
                    foreach (DB::fetchAll('SELECT id, product_id, qty_delta, balance_after, created_at FROM stock_ledger_entries FORCE INDEX (PRIMARY) WHERE id >= ? AND product_id=? ORDER BY id ASC FOR UPDATE NOWAIT', [$rangeFloor, $productId]) ?: [] as $row) {
                        $byId[(int)$row['id']] = $row;
                    }
                    if (count($byId) === $previousCount) {
                        break;
                    }
                    $previousCount = count($byId);
                    usleep(25000);
                }
                $rows = array_values($byId);
                usort($rows, static fn (array $a, array $b): int => [(string)($a['created_at'] ?? ''), (int)$a['id']] <=> [(string)($b['created_at'] ?? ''), (int)$b['id']]);
                return $rows;
            } catch (\Throwable $e) {
                $message = $e->getMessage();
                if (!str_contains($message, 'NOWAIT')
                    && !str_contains($message, 'could not be acquired immediately')
                    && !str_contains($message, 'Lock wait timeout')
                    && !str_contains($message, 'Deadlock found')) {
                    throw $e;
                }
                $lastError = $e;
                usleep(50000);
            }
        }
        throw $lastError;
    }

    private static function recalculateBalancesForProduct(int $productId): void
    {
        if (!self::hasLedgerTable() || $productId <= 0) {
            return;
        }

        $rows = self::fetchLedgerRowsForRecalc($productId);

        $balance = 0.0;
        foreach ($rows as $ledgerRow) {
            $balance += (float)($ledgerRow['qty_delta'] ?? 0);
            if ((int)round($balance * 100) !== (int)round(((float)($ledgerRow['balance_after'] ?? 0)) * 100)) {
                DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?', [$balance, (int)$ledgerRow['id']]);
            }
        }
    }

    private static function hasLedgerTable(): bool
    {
        return DB::fetchOne("SHOW TABLES LIKE 'stock_ledger_entries'") !== null;
    }

    private static function currentStockBalance(int $productId): float
    {
        if (!self::hasLedgerTable() || $productId <= 0) {
            return 0.0;
        }

        $row = DB::fetchOne('SELECT COALESCE(SUM(qty_delta), 0) AS balance FROM stock_ledger_entries WHERE product_id = ?', [$productId]);
        return (float)($row['balance'] ?? 0);
    }

    private static function products(): array
    {
        return DB::fetchAll('SELECT id, parts_name, parts_number FROM products WHERE is_active=1 ORDER BY parts_name ASC LIMIT 1000');
    }

    private static function dailyOrders(): array
    {
        return DB::fetchAll('SELECT id, customer_name, order_date FROM daily_orders ORDER BY id DESC LIMIT 300');
    }

    private static function productionPlans(): array
    {
        return DB::fetchAll('SELECT id, plan_date, planned_qty FROM production_plans ORDER BY id DESC LIMIT 300');
    }

    private static function productionEntries(): array
    {
        return DB::fetchAll('SELECT id, production_date, good_qty FROM production_entries ORDER BY id DESC LIMIT 300');
    }

    private static function qcEntries(): array
    {
        return DB::fetchAll('SELECT id, checked_qty, pass_qty, fail_qty FROM qc_entries ORDER BY id DESC LIMIT 300');
    }

    /**
     * Strict optional identifier (OH-MFG-DISPATCH-CONTINUITY-01): absent
     * and the zero sentinel map to 0; any other malformed value fails
     * closed instead of coercing into a different record identity.
     */
    private static function strictOptionalId(mixed $value): int
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return 0;
        }
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            throw new \InvalidArgumentException('Invalid record identifier.');
        }
        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($parsed === false) {
            throw new \InvalidArgumentException('Invalid record identifier.');
        }

        return (int)$parsed;
    }

    private static function strictRequiredId(mixed $value): int
    {
        $id = self::strictOptionalId($value);
        if ($id <= 0) {
            throw new \InvalidArgumentException('Invalid record identifier.');
        }

        return $id;
    }

    /**
     * Populated execution references on a dispatch save must agree with
     * each other and with the dispatch Product; legitimately absent
     * optional references stay absent and are never inferred. Applies to
     * exact-linked and contextual records alike without changing any
     * fulfillment-mode or release-quantity rule.
     *
     * @param array<string,mixed> $data Sanitized payload (0 = absent link).
     */
    private static function assertDispatchLinksConsistent(array $data): void
    {
        $productId = (int)($data['product_id'] ?? 0);
        $entryPlanId = 0;
        $qcPlanId = 0;

        if ((int)($data['production_entry_id'] ?? 0) > 0) {
            $entry = DB::fetchOne(
                'SELECT id, product_id, production_plan_id FROM production_entries WHERE id = ? LIMIT 1',
                [(int)$data['production_entry_id']]
            );
            if (!is_array($entry)) {
                throw new \RuntimeException('Linked production entry was not found.');
            }
            if ((int)($entry['product_id'] ?? 0) !== $productId) {
                throw new \RuntimeException('Linked production entry belongs to a different product.');
            }
            $entryPlanId = (int)($entry['production_plan_id'] ?? 0);
        }

        if ((int)($data['qc_entry_id'] ?? 0) > 0) {
            $qc = DB::fetchOne(
                'SELECT id, product_id, production_plan_id, production_entry_id FROM qc_entries WHERE id = ? LIMIT 1',
                [(int)$data['qc_entry_id']]
            );
            if (!is_array($qc)) {
                throw new \RuntimeException('Linked QC entry was not found.');
            }
            if ((int)($qc['product_id'] ?? 0) !== $productId) {
                throw new \RuntimeException('Linked QC entry belongs to a different product.');
            }
            $qcPlanId = (int)($qc['production_plan_id'] ?? 0);
            $qcLinkedEntryId = (int)($qc['production_entry_id'] ?? 0);
            if ($qcLinkedEntryId > 0
                && (int)($data['production_entry_id'] ?? 0) > 0
                && $qcLinkedEntryId !== (int)$data['production_entry_id']) {
                throw new \RuntimeException('Linked QC entry does not belong to the linked production entry.');
            }
            if ($qcLinkedEntryId > 0 && $entryPlanId > 0 && $qcPlanId > 0 && $qcPlanId !== $entryPlanId) {
                throw new \RuntimeException('Linked QC entry does not belong to the linked production entry plan.');
            }
        }

        if ((int)($data['production_plan_id'] ?? 0) > 0) {
            $planId = (int)$data['production_plan_id'];
            $plan = DB::fetchOne(
                'SELECT id, product_id FROM production_plans WHERE id = ? LIMIT 1',
                [$planId]
            );
            if (!is_array($plan)) {
                throw new \RuntimeException('Linked production plan was not found.');
            }
            if ((int)($plan['product_id'] ?? 0) !== $productId) {
                throw new \RuntimeException('Linked production plan belongs to a different product.');
            }
            if ($entryPlanId > 0 && $planId !== $entryPlanId) {
                throw new \RuntimeException('Linked production plan does not match the linked production entry.');
            }
            if ($qcPlanId > 0 && $planId !== $qcPlanId) {
                throw new \RuntimeException('Linked production plan does not match the linked QC entry.');
            }
        }
    }

    private static function sanitize(array $input): array
    {
        return [
            'dispatch_date' => trim((string)($input['dispatch_date'] ?? '')),
            'daily_order_id' => self::strictOptionalId($input['daily_order_id'] ?? 0),
            'production_plan_id' => self::strictOptionalId($input['production_plan_id'] ?? 0),
            'production_entry_id' => self::strictOptionalId($input['production_entry_id'] ?? 0),
            'qc_entry_id' => self::strictOptionalId($input['qc_entry_id'] ?? 0),
            'product_id' => self::strictOptionalId($input['product_id'] ?? 0),
            'dispatchable_qty' => (float)($input['dispatchable_qty'] ?? 0),
            'destination' => trim((string)($input['destination'] ?? '')),
            'dispatch_type' => trim((string)($input['dispatch_type'] ?? 'Regular')),
            'dispatch_status' => trim((string)($input['dispatch_status'] ?? DispatchWorkflow::STATUS_READY)),
            'remarks' => trim((string)($input['remarks'] ?? '')),
            'status_reason' => trim((string)($input['status_reason'] ?? '')),
            'status_note' => trim((string)($input['status_note'] ?? '')),
        ];
    }

    private static function normalizeDraftDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return date('Y-m-d');
        }

        $ts = strtotime($value);
        return $ts === false ? date('Y-m-d') : date('Y-m-d', $ts);
    }

    /**
     * @param array<int,string> $parts
     */
    private static function buildDraftNotes(array $parts): string
    {
        $parts = array_values(array_filter(array_map(static fn (string $part): string => trim($part), $parts), static fn (string $part): bool => $part !== ''));
        return implode(' | ', $parts);
    }

    private static function normalizeRedirect(string $candidate, string $fallback): string
    {
        $candidate = trim($candidate);
        if ($candidate === '' || !str_starts_with($candidate, '/')) {
            return $fallback;
        }
        return $candidate;
    }

    private static function flash(string $key, string $msg): void
    {
        $_SESSION['dispatch_entries_flash_' . $key] = $msg;
    }

    private static function pdfService(): PdfService
    {
        static $service = null;
        if ($service instanceof PdfService) {
            return $service;
        }

        $service = new PdfService([
            'defaultFont' => 'DejaVu Sans',
        ]);
        return $service;
    }

    private static function renderPdfTemplate(string $viewKey, array $data): string
    {
        $view = new View(APP_ROOT . '/public/views');
        $view->addNamespace('DispatchEntries', rtrim(PackageManager::pluginSourcePath('DispatchEntries'), '/') . '/Views');

        ob_start();
        $view->render($viewKey, $data);
        return (string)ob_get_clean();
    }

    private static function exportHistory(): ExportHistoryService
    {
        static $history = null;
        if (!$history instanceof ExportHistoryService) {
            $history = new ExportHistoryService();
        }
        return $history;
    }

    /**
     * @param array<string,mixed> $summary
     */
    private static function recordPdfExportSuccess(string $targetKey, string $filename, bool $download, array $summary = []): void
    {
        self::exportHistory()->recordSuccess(
            'module',
            $targetKey,
            'manufacturing',
            'pdf',
            $filename,
            'stream://' . $filename,
            $summary,
            $download ? 'download' : ''
        );
    }

    private static function recordPdfExportFailure(string $targetKey, string $errorText): void
    {
        self::exportHistory()->recordFailure('module', $targetKey, 'manufacturing', 'pdf', $errorText);
    }

    private static function pullFlash(string $key): string
    {
        $k = 'dispatch_entries_flash_' . $key;
        $v = (string)($_SESSION[$k] ?? '');
        unset($_SESSION[$k]);
        return $v;
    }

    private static function recalculateCoverage(array $productIds): void
    {
        try {
            CoverageService::recalculateForProducts($productIds);
        } catch (\Throwable $e) {
            self::flash('err', 'Coverage refresh failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $product
     * @param array<string,mixed>|null $existingRow
     */
    private static function syncLedgerState(int $entryId, array $data, array $product, ?array $existingRow, string $status): void
    {
        if (!self::hasLedgerTable()) {
            return;
        }

        $productId = (int)($data['product_id'] ?? 0);
        $dispatchQty = (float)($data['dispatchable_qty'] ?? 0);
        $oldProductId = (int)($existingRow['product_id'] ?? 0);

        self::deleteLedgerForEntry($entryId);

        if ($oldProductId > 0 && $oldProductId !== $productId) {
            self::recalculateBalancesForProduct($oldProductId);
        }

        if (!DispatchWorkflow::countsAsReleased($status) || !DispatchWorkflow::canUseLedger($product)) {
            if ($productId > 0) {
                self::recalculateBalancesForProduct($productId);
            }
            return;
        }

        self::syncLedgerForEntry($entryId, $productId, $dispatchQty, self::buildLedgerNotes($data));
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function buildLedgerNotes(array $data): string
    {
        $parts = [];
        $remarks = trim((string)($data['remarks'] ?? ''));
        $reason = trim((string)($data['status_reason'] ?? ''));
        $note = trim((string)($data['status_note'] ?? ''));
        if ($remarks !== '') {
            $parts[] = $remarks;
        }
        if ($reason !== '') {
            $parts[] = 'Workflow: ' . $reason;
        }
        if ($note !== '') {
            $parts[] = $note;
        }
        return implode(' | ', $parts);
    }

    private static function createSuccessMessage(string $newStatus, ?string $oldStatus): string
    {
        $newStatus = DispatchWorkflow::normalizeStatus($newStatus, DispatchWorkflow::STATUS_READY);
        if ($oldStatus === null || $oldStatus === '') {
            return match ($newStatus) {
                DispatchWorkflow::STATUS_PARTIAL => 'Dispatch entry created and released as Partial.',
                DispatchWorkflow::STATUS_DISPATCHED => 'Dispatch entry created and released as Dispatched.',
                default => 'Dispatch entry created in ' . $newStatus . ' status.',
            };
        }

        return 'Dispatch entry updated to ' . $newStatus . '.';
    }

    private static function createTransitionMessage(string $requestedStatus, string $actualStatus): string
    {
        $requested = DispatchWorkflow::normalizeStatus($requestedStatus, DispatchWorkflow::STATUS_READY);
        $actual = DispatchWorkflow::normalizeStatus($actualStatus, $requested);
        if ($requested === DispatchWorkflow::STATUS_DISPATCHED && $actual === DispatchWorkflow::STATUS_PARTIAL) {
            return 'Dispatch released as Partial because linked order balance remains open.';
        }
        return 'Dispatch status updated to ' . $actual . '.';
    }

    private static function workflowActionForDispatchStatus(string $currentStatus, string $nextStatus): ?string
    {
        $current = strtolower(trim($currentStatus));
        $next = strtolower(trim($nextStatus));

        if ($next === '' || $next === $current) {
            return null;
        }

        if ($next === 'hold' || $next === 'blocked') {
            return 'hold';
        }

        if (($current === 'hold' || $current === 'blocked') && in_array($next, ['ready', 'partial'], true)) {
            return 'resume';
        }

        if (in_array($next, ['dispatched', 'completed', 'closed'], true)) {
            return 'finalize';
        }

        if (in_array($next, ['cancelled', 'canceled'], true)) {
            return 'cancel';
        }

        if ($next === 'ready' && $current === 'draft') {
            return 'submit';
        }

        return null;
    }

    private static function workflowStateForDispatchStatus(string $status, array $record): string
    {
        $normalized = strtolower(trim($status));
        if ($normalized === 'draft') {
            return 'draft';
        }
        if (in_array($normalized, ['hold', 'blocked'], true)) {
            return 'hold';
        }
        if (in_array($normalized, ['dispatched', 'completed', 'closed', 'delivered'], true)) {
            return 'finalized';
        }
        if (in_array($normalized, ['cancelled', 'canceled'], true)) {
            return 'cancelled';
        }

        $approval = WorkflowPolicy::normalizeApprovalStatus((string)($record['approval_status'] ?? ''), WorkflowPolicy::APPROVAL_DRAFT);
        if ($approval === WorkflowPolicy::APPROVAL_APPROVED) {
            return 'approved';
        }
        if ($approval === WorkflowPolicy::APPROVAL_REJECTED) {
            return 'rejected';
        }
        if ($approval === WorkflowPolicy::APPROVAL_REOPENED) {
            return 'reopened';
        }
        if ($approval === WorkflowPolicy::APPROVAL_PENDING) {
            return 'submitted';
        }

        return 'draft';
    }

    /**
     * @param array<string,mixed> $before
     * @param array<string,mixed> $after
     */
    private static function auditWorkflowLifecycle(int $id, array $before, array $after, string $workflowAction, ?array $actor, string $reason, string $note): void
    {
        $taxonomyAction = match (strtolower(trim($workflowAction))) {
            'submit' => AuditLogService::ACTION_SUBMITTED,
            'approve' => AuditLogService::ACTION_APPROVED,
            'reject' => AuditLogService::ACTION_REJECTED,
            'reopen' => AuditLogService::ACTION_REOPENED,
            'hold' => AuditLogService::ACTION_HELD,
            'resume' => AuditLogService::ACTION_RESUMED,
            'finalize' => AuditLogService::ACTION_FINALIZED,
            'cancel' => AuditLogService::ACTION_CANCELLED,
            default => strtolower(trim($workflowAction)),
        };

        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_DISPATCH_ENTRY,
            $id,
            AuditLogService::EVENT_WORKFLOW,
            $taxonomyAction,
            $actor,
            [
                'app' => 'manufacturing',
                'module' => 'dispatch',
                'old_state' => (string)($before['dispatch_status'] ?? ''),
                'new_state' => (string)($after['dispatch_status'] ?? ''),
                'reason' => $reason,
                'note' => $note,
                'metadata' => ['workflow_action' => $workflowAction, 'source' => 'dispatch_status_transition'],
                'diff' => AuditLogService::diffImportantFields($before, $after, ['dispatch_status', 'workflow_state', 'status_reason', 'status_note', 'approval_status', 'locked_at']),
            ]
        );
    }

    /**
     * @return array<int,string>
     */
    private static function auditDiffFields(): array
    {
        return [
            'dispatch_date',
            'daily_order_id',
            'production_plan_id',
            'production_entry_id',
            'qc_entry_id',
            'product_id',
            'dispatchable_qty',
            'destination',
            'dispatch_type',
            'dispatch_status',
            'status_reason',
            'status_note',
            'remarks',
            'approval_status',
            'workflow_state',
            'locked_at',
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function approvalEvents(string $module, int $recordId, int $limit = 20): array
    {
        if ($recordId <= 0) {
            return [];
        }

        $limit = max(1, min(100, $limit));
        return DB::fetchAll(
            'SELECT e.*, u.email AS actor_email
             FROM workflow_approval_events e
             LEFT JOIN users u ON u.id = e.acted_by
             WHERE e.module_name = ? AND e.record_id = ?
             ORDER BY e.acted_at DESC, e.id DESC
             LIMIT ' . $limit,
            [$module, $recordId]
        );
    }
}
