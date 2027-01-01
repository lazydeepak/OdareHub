<?php

declare(strict_types=1);

namespace Plugins\ProductionEntries\Controllers;

use App\Core\AclPolicy;
use App\Core\AuditLogService;
use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use App\Core\HandoffEngine;
use App\Core\View;
use Plugins\Base\Services\HandoffTrackingService;
use Plugins\Coverage\Services\CoverageService;
use Plugins\ProductionEntries\ProductionEntryService;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReferenceService;
use Plugins\ProductionEntries\Services\ProductionEntryMonitoringService;
use Plugins\ProductionEntries\Services\ProductionEntryRecordingService;
use Plugins\ProductionEntries\Services\ProductionEntryShiftReportService;
use Plugins\ProductionEntries\Services\ProductionEntrySubmissionIdentityService;
use Plugins\ProductionEntries\Services\ProductionDispositionService;
use Plugins\ProductionEntries\Services\ProductionEntryAuthority;
use Apps\Catalog\Services\ProductOrganizationScope;
use Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService;
use Plugins\QCEntries\Services\QcTraceabilityService;
use Apps\Manufacturing\Services\OrganizationSelectionInput;

require_once APP_ROOT . '/plugins/Base/Services/HandoffTrackingService.php';
require_once __DIR__ . '/../Services/ProductionEntryPlanReferenceService.php';
require_once __DIR__ . '/../Services/ProductionEntryRecordingService.php';
require_once __DIR__ . '/../Services/ProductionEntryMonitoringService.php';
require_once __DIR__ . '/../Services/ProductionEntryShiftReportService.php';
require_once __DIR__ . '/../Services/ProductionEntrySubmissionIdentityService.php';
require_once __DIR__ . '/../Services/ProductionDispositionService.php';
require_once __DIR__ . '/../Services/ProductionEntryAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';

/**
 * Responsibility: Administrative production-entry surface — CRUD,
 * monitoring/shift reports, disposition, and lifecycle actions
 * (post/cancel) delegated to the owning Manufacturing services.
 * Layer: Plugins\ProductionEntries\Controllers
 * Dependencies: ProductionEntryService/RecordingService/Authority,
 * HandoffTrackingService, CoverageService, Catalog
 * ProductOrganizationScope, AuditLogService.
 * Authorization: admin ACL gates on each action; organization
 * admission is recomputed server-side and never trusted from input.
 * Posted entries are terminal (corrections via compensating entries).
 * Tables: production_entries via owning services only.
 */
final class ProductionEntriesController
{
    public static function index(View $view): void
    {
        $productionDate = trim((string)($_GET['production_date'] ?? ''));
        $machineId = (int)($_GET['machine_id'] ?? 0);
        $productId = (int)($_GET['product_id'] ?? 0);
        $status = trim((string)($_GET['status'] ?? ''));
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null
        );
        $requestedOrganizationId = OrganizationSelectionInput::selectedId($organizationInput) ?? 0;
        $monitoringContext = $requestedOrganizationId > 0
            ? self::resolveMonitoringContext($requestedOrganizationId)
            : null;
        // Selector options only (OH-MFG-ORG-SELECTION-01): the index
        // legacy branch stays the absent-selection default and is
        // never auto-replaced by a single eligible organization.
        $eligibleOrganizations = ProductionEntryShiftReportService::eligibleOrganizationIds(Auth::user());

        // OH-MFG-EXECUTION-NAV-01: exact-plan filter. Admission is proven
        // against the persisted plan organization before any retrieval; an
        // unadmitted or malformed plan filter fails closed (no legacy or
        // global fallback) instead of silently listing unrelated entries.
        $planFilterRequested = array_key_exists('production_plan_id', $_GET);
        $planFilterId = 0;
        $planFilterState = null;
        if ($planFilterRequested) {
            try {
                $planFilterId = ProductionEntryPlanReferenceService::optionalPositiveId($_GET['production_plan_id']);
            } catch (\Throwable) {
                $planFilterId = -1;
            }
            if ($planFilterId <= 0) {
                $planFilterState = 'invalid';
            } elseif ($monitoringContext === null) {
                $planFilterState = OrganizationSelectionInput::isInvalid($organizationInput) ? 'invalid' : 'denied';
            } else {
                $planRow = DB::fetchOne(
                    'SELECT organization_id FROM production_plans WHERE id=? LIMIT 1',
                    [$planFilterId]
                );
                $planFilterState = (is_array($planRow)
                    && ProductionEntryPlanReferenceService::optionalPositiveId($planRow['organization_id'] ?? null) === $monitoringContext->organizationId())
                    ? 'ready'
                    : 'denied';
            }
        }

        $sql = "SELECT pe.*, m.machine_no, m.machine_name, p.parts_name, p.parts_number
                FROM production_entries pe
                INNER JOIN machines m ON m.id = pe.machine_id
                INNER JOIN products p ON p.id = pe.product_id
                WHERE 1=1";
        $params = [];
        if ($monitoringContext !== null) {
            $sql .= ' AND pe.organization_id = ?';
            $params[] = $monitoringContext->organizationId();
        } elseif (OrganizationSelectionInput::allowsLegacyBranch($organizationInput)) {
            // Preserve legacy list compatibility, but never expose an IPM-linked
            // entry without the selected authenticated organization context.
            $sql .= ' AND pe.production_plan_id IS NULL';
        } else {
            // Invalid explicit selection, or a selected organization that was
            // not admitted: fail closed without becoming a legacy selection.
            $sql .= ' AND 1=0';
        }

        if ($productionDate !== '') {
            $sql .= ' AND pe.production_date = ?';
            $params[] = $productionDate;
        }
        if ($machineId > 0) {
            $sql .= ' AND pe.machine_id = ?';
            $params[] = $machineId;
        }
        if ($productId > 0) {
            $sql .= ' AND pe.product_id = ?';
            $params[] = $productId;
        }
        if ($status !== '') {
            $sql .= ' AND pe.status = ?';
            $params[] = $status;
        }
        if ($planFilterRequested) {
            if ($planFilterState === 'ready') {
                $sql .= ' AND pe.production_plan_id = ?';
                $params[] = $planFilterId;
            } else {
                $sql .= ' AND 1=0';
            }
        }

        $sql .= ' ORDER BY pe.production_date DESC, pe.id DESC LIMIT 400';
        AuditLogService::ensureSchema();
        $rows = DB::fetchAll($sql, $params);
        $auditSummary = AuditLogService::latestByEntityIds('production_entry', array_map(static fn (array $row): int => (int)($row['id'] ?? 0), $rows));
        $monitoring = $monitoringContext === null
            ? null
            : ProductionEntryMonitoringService::summary($monitoringContext);

        $view->render('ProductionEntries::index.php', [
            'pageTitle' => 'Production Entries',
            'rows' => $rows,
            'audit_summary' => $auditSummary,
            'machines' => self::machines(),
            'products' => self::products(),
            'production_date' => $productionDate,
            'machine_id' => $machineId,
            'product_id' => $productId,
            'status' => $status,
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
            'monitoring' => $monitoring,
            'monitoring_organization_id' => $monitoringContext?->organizationId() ?? 0,
            'monitoring_denied' => $requestedOrganizationId > 0 && $monitoringContext === null,
            'organization_requested_id' => $requestedOrganizationId,
            'organization_eligible_ids' => ($eligibleOrganizations['state'] ?? '') === 'ok' ? $eligibleOrganizations['ids'] : [],
            'organization_invalid' => OrganizationSelectionInput::isInvalid($organizationInput),
            'production_plan_filter_requested' => $planFilterRequested,
            'production_plan_filter_id' => $planFilterState === 'ready' ? $planFilterId : 0,
            'production_plan_filter_state' => $planFilterState,
        ]);
    }

    public static function addForm(View $view): void
    {
        // OH-MFG-EXECUTION-NAV-01: explicit plan/organization navigation
        // establishes the intended context; stale rejected-input state for a
        // different plan (and its submission identity) can never override it.
        $formContext = ProductionEntryPlanReferenceService::resolveFormContext(
            is_array($_SESSION['production_entries_old'] ?? null) ? $_SESSION['production_entries_old'] : [],
            $_GET
        );
        $old = $formContext['old'];
        $explicitPlanInvalid = $formContext['explicit_plan_invalid'];
        if ((int)($old['product_id'] ?? 0) <= 0 && (int)($_GET['product_id'] ?? 0) > 0) {
            $old['product_id'] = (int)$_GET['product_id'];
        }
        if ((int)($old['machine_id'] ?? 0) <= 0 && (int)($_GET['machine_id'] ?? 0) > 0) {
            $old['machine_id'] = (int)$_GET['machine_id'];
        }
        foreach (['production_plan_id', 'organization_id'] as $referenceField) {
            if ((int)($old[$referenceField] ?? 0) <= 0 && (int)($_GET[$referenceField] ?? 0) > 0) {
                $old[$referenceField] = (int)$_GET[$referenceField];
            }
        }
        if (($old['production_date'] ?? '') === '') {
            $old['production_date'] = trim((string)($_GET['production_date'] ?? '')) ?: date('Y-m-d');
        }

        $quickUpdate = ((string)($_GET['quick_update'] ?? '') === '1');
        $redirect = self::safeRedirect((string)($_GET['redirect'] ?? (string)($old['redirect'] ?? '')));
        if ($redirect !== '') {
            $old['redirect'] = $redirect;
        }

        $organizationRaw = array_key_exists('organization_id', $old)
            ? $old['organization_id']
            : (array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null);
        $organizationInput = OrganizationSelectionInput::parse($organizationRaw);
        $planReference = OrganizationSelectionInput::isInvalid($organizationInput)
            ? ['plan' => null, 'reference' => [], 'error' => (string)t('manufacturing.organization_selection_invalid')]
            : self::resolvePlanReference(
                (int)($old['production_plan_id'] ?? $_GET['production_plan_id'] ?? 0),
                OrganizationSelectionInput::selectedId($organizationInput) ?? 0,
                (int)($old['product_id'] ?? $_GET['product_id'] ?? 0)
            );
        if ($explicitPlanInvalid) {
            $planReference = [
                'plan' => null,
                'reference' => [],
                'error' => (string)t('production_entries.plan_reference_invalid'),
            ];
        }
        if ((int)($old['production_plan_id'] ?? 0) > 0 && !is_string($old['submission_identity'] ?? null)) {
            $old['submission_identity'] = 'ipm-' . bin2hex(random_bytes(16));
        }
        // OH-MFG-EXECUTION-NAV-01 correction: an intended linked context that
        // is invalid, contradictory or denied must not render a usable form
        // (in either variant). Generic unlinked intent is unaffected.
        $linkedContextFailed = $explicitPlanInvalid
            || ((int)($old['production_plan_id'] ?? 0) > 0 && (string)$planReference['error'] !== '');
        if ((int)($old['product_id'] ?? 0) <= 0 && is_array($planReference['plan'])) {
            $old['product_id'] = (int)($planReference['plan']['product_id'] ?? 0);
        }
        $scopeOptions = self::operatorScope($old);
        if ((int)($old['machine_id'] ?? 0) <= 0 && count($scopeOptions['machines']) === 1) {
            $old['machine_id'] = (int)($scopeOptions['machines'][0]['id'] ?? 0);
        }
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $old) ? $old['organization_id'] : ($_GET['organization_id'] ?? null)
        );
        $organizationRequestedId = OrganizationSelectionInput::selectedId($organizationInput) ?? 0;
        $eligibleOrganizations = ProductionEntryShiftReportService::eligibleOrganizationIds(Auth::user());
        $eligibleOrganizationIds = array_map('intval', (array)($eligibleOrganizations['ids'] ?? []));
        if ((int)($old['production_plan_id'] ?? 0) <= 0) {
            // Unlinked creation exposes only Products of the selected
            // organization, and only after organization admission. The
            // assignment's part restrictions still apply.
            $organizationAdmitted = $organizationRequestedId > 0
                && self::resolveMonitoringContext($organizationRequestedId) !== null;
            $scopeOptions['products'] = $organizationAdmitted
                ? self::productsByOrganization(
                    $organizationRequestedId,
                    array_map('intval', (array)($scopeOptions['part_ids'] ?? []))
                )
                : [];
        }
        $view->render('ProductionEntries::add.php', [
            'pageTitle' => 'Add Production Entry',
            'machines' => $scopeOptions['machines'],
            'products' => $scopeOptions['products'],
            'organization_eligible_ids' => $eligibleOrganizationIds,
            'organization_requested_id' => $organizationRequestedId,
            'old' => $old,
            'error' => self::pullFlash('err'),
            'quick_update' => $quickUpdate,
            'redirect' => $redirect,
            'production_plan' => $planReference['plan'],
            'plan_reference' => $planReference['reference'],
            'plan_reference_error' => $planReference['error'],
            'linked_context_failed' => $linkedContextFailed,
        ]);
        unset($_SESSION['production_entries_old']);
    }

    public static function create(array $input): void
    {
        AuditLogService::ensureSchema();
        try {
            $data = self::sanitize($input);
        } catch (\Throwable $e) {
            self::flash('err', 'Create failed: ' . $e->getMessage());
            header('Location: /production-entries/add');
            exit;
        }
        $_SESSION['production_entries_old'] = $data;
        $redirect = self::safeRedirect((string)($data['redirect'] ?? ''));

        if (!array_key_exists('rejected_qty', $input) || !is_numeric($input['rejected_qty']) || trim((string)$input['rejected_qty']) === '') {
            self::flash('err', 'Rejected quantity is required.');
            header('Location: /production-entries/add' . ($redirect !== '' ? '?redirect=' . urlencode($redirect) : ''));
            exit;
        }

        if ($data['production_date'] === '' || $data['machine_id'] <= 0 || $data['product_id'] <= 0 || $data['produced_qty'] < 0 || $data['rejected_qty'] < 0) {
            self::flash('err', 'Date, machine, product, and non-negative quantities are required.');
            header('Location: /production-entries/add' . ($redirect !== '' ? '?redirect=' . urlencode($redirect) : ''));
            exit;
        }

        // Every recording entry point is Draft-only; review and posting are
        // the lifecycle authority.
        $data['status'] = ProductionEntryAuthority::creationStatus();

        if ($data['production_plan_id'] > 0) {
            // OH-MFG-OPERATOR-RECORDING-01: the linked recording operation is
            // owned by ProductionEntryRecordingService; this handler keeps
            // session feedback and administrative destinations only.
            try {
                $outcome = ProductionEntryRecordingService::recordLinkedEntry($input, $data);
            } catch (\Throwable $e) {
                self::flash('err', 'Create failed: ' . $e->getMessage());
                header('Location: /production-entries/add' . ($redirect !== '' ? '?redirect=' . urlencode($redirect) : ''));
                exit;
            }
            if ($outcome['state'] === 'replayed') {
                self::flash('ok', t('production_entries.submission_replayed'));
                header('Location: /production-entries');
                exit;
            }
            if (($outcome['coverage_error'] ?? null) !== null) {
                self::flash('err', 'Coverage refresh failed: ' . $outcome['coverage_error']);
            }
            if (($outcome['post_commit_error'] ?? null) !== null) {
                // The entry is committed; never present this as a failed
                // creation (a resubmission would replay safely, but the
                // feedback must say the entry exists).
                self::flash('err', 'Production entry was recorded, but a follow-up step failed: ' . $outcome['post_commit_error']);
            }
            unset($_SESSION['production_entries_old']);
            self::flash('ok', ($outcome['ledger_posted'] ?? false) ? 'Production entry created and posted to ledger.' : 'Production entry created.');
            header('Location: ' . ($redirect !== '' ? $redirect : '/production-entries'));
            exit;
        }

        $planReference = [];
        $submissionIdentity = null;
        $submissionFingerprint = null;
        $data['good_qty'] = max(0, $data['produced_qty'] - $data['rejected_qty']);
        $goodQty = $data['good_qty'];

        try {
            $context = EntityContext::fromUser(Auth::user());
            $organizationRaw = $input['organization_id'] ?? null;
            $ownership = ProductionEntryAuthority::unlinkedCreationOwnership(
                $organizationRaw,
                (int)$data['product_id']
            );
            if (!$ownership['allowed']) {
                self::flash('err', self::unlinkedOwnershipMessage((string)$ownership['reason']));
                $addQuery = [];
                if ($redirect !== '') {
                    $addQuery['redirect'] = $redirect;
                }
                if (is_scalar($organizationRaw) && trim((string)$organizationRaw) !== '') {
                    $addQuery['organization_id'] = trim((string)$organizationRaw);
                }
                header('Location: /production-entries/add' . ($addQuery !== [] ? '?' . http_build_query($addQuery) : ''));
                exit;
            }
            $insertData = [
                'production_date' => $data['production_date'],
                'shift' => $data['shift'],
                'machine_id' => $data['machine_id'],
                'product_id' => $data['product_id'],
                'produced_qty' => $data['produced_qty'],
                'rejected_qty' => $data['rejected_qty'],
                'good_qty' => $goodQty,
                'status' => $data['status'],
                'notes' => $data['notes'],
                'start_at' => $data['start_at'],
                'finish_at' => $data['finish_at'],
                'duration_minutes' => $data['duration_minutes'],
                'setup_minutes' => $data['setup_minutes'],
                'changeover_minutes' => $data['changeover_minutes'],
                'downtime_minutes' => $data['downtime_minutes'],
                'recorded_cycles' => $data['recorded_cycles'],
                'rejection_reason' => $data['rejection_reason'],
                'exception_notes' => $data['exception_notes'],
                'organization_id' => $ownership['organization_id'],
            ];
            $insertData['submission_identity'] = $submissionIdentity;
            $insertData['submission_fingerprint'] = $submissionFingerprint;
            $insertData = array_merge($insertData, $planReference);
            $entryId = ProductionEntryService::create($insertData, $context);

            $db = DB::conn();
            $db->begin_transaction();
            try {
                ProductionEntryRecordingService::syncLedgerForEntry($entryId, $data['product_id'], $goodQty, $data['notes']);
                $db->commit();
            } catch (\Throwable $e) {
                $db->rollback();
                throw $e;
            }
        } catch (\Throwable $e) {
            self::flash('err', 'Create failed: ' . $e->getMessage());
            header('Location: /production-entries/add' . ($redirect !== '' ? '?redirect=' . urlencode($redirect) : ''));
            exit;
        }

        self::recalculateCoverage([$data['product_id']]);
        HandoffTrackingService::syncProductionEntry((int)$entryId);

        $created = DB::fetchOne('SELECT * FROM production_entries WHERE id=? LIMIT 1', [(int)$entryId]) ?: [];
        AuditLogService::logEvent(
            'production_entry',
            (int)$entryId,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_CREATED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'production',
                'new_state' => (string)($created['status'] ?? ''),
                'note' => 'Production entry created.',
                'diff' => AuditLogService::diffImportantFields([], $created, self::auditDiffFields()),
            ]
        );
        AuditLogService::logEvent(
            'production_entry',
            (int)$entryId,
            AuditLogService::EVENT_SYSTEM,
            AuditLogService::ACTION_PRODUCTION_OUTPUT_SUBMITTED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'production',
                'new_state' => (string)($created['status'] ?? ''),
                'note' => 'Production output submitted.',
                'metadata' => [
                    'produced_qty' => (float)($created['produced_qty'] ?? 0),
                    'rejected_qty' => (float)($created['rejected_qty'] ?? 0),
                    'good_qty' => (float)($created['good_qty'] ?? 0),
                ],
            ]
        );

        unset($_SESSION['production_entries_old']);
        self::flash('ok', self::hasLedgerTable() ? 'Production entry created and posted to ledger.' : 'Production entry created.');
        header('Location: ' . ($redirect !== '' ? $redirect : '/production-entries'));
        exit;
    }

    public static function editForm(View $view, int $id): void
    {
        AuditLogService::ensureSchema();
        HandoffTrackingService::syncProductionEntry($id);
        if ($id <= 0) {
            self::flash('err', 'Invalid production entry id.');
            header('Location: /production-entries');
            exit;
        }

        $row = DB::fetchOne('SELECT * FROM production_entries WHERE id=? LIMIT 1', [$id]);
        if (!$row) {
            self::flash('err', 'Production entry not found.');
            header('Location: /production-entries');
            exit;
        }
        try {
            self::authorizeLinkedEntry($row);
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
            header('Location: /production-entries');
            exit;
        }

        $organizationContext = self::resolveMonitoringContext((int)($row['organization_id'] ?? 0));
        $dispositionResult = $organizationContext === null
            ? ['state' => 'unavailable', 'reason' => 'organization_context_unavailable', 'rows' => []]
            : ProductionDispositionService::listForEntry($id, $organizationContext);
        $dispositionRows = is_array($dispositionResult['rows'] ?? null) ? $dispositionResult['rows'] : [];

        $canEditEntry = \Plugins\ProductionEntries\ProductionEntryPolicies::canEdit(
            $row,
            EntityContext::fromUser(Auth::user())
        );
        $statusOptions = (new \App\Core\EntityWorkflowGuard())->getAllowedTransitions(
            'ProductionEntry',
            (string)($row['status'] ?? 'Draft')
        );

        $view->render('ProductionEntries::edit.php', [
            'pageTitle' => 'Edit Production Entry',
            'row' => $row,
            'machines' => self::machines(),
            'products' => self::products(),
            'ownership_summary' => HandoffEngine::summaryForEntity('production_entry', $id),
            'activity_timeline' => AuditLogService::timeline('production_entry', $id, 80),
            'quality_evidence' => self::qualityEvidence($row),
            'can_open_qc' => function_exists('acl_can_any') && acl_can_any(['qc_entries.leader.view']),
            'dispositions' => $dispositionRows,
            'disposition_summary' => $organizationContext !== null
                ? ProductionDispositionService::summarizeComplete($organizationContext, $id, $row['rejected_qty'] ?? null)
                : ProductionDispositionService::summarize($row, $dispositionRows),
            'disposition_state' => (string)($dispositionResult['state'] ?? 'unavailable'),
            'can_record_disposition' => self::canRecordDisposition(),
            'can_edit_entry' => $canEditEntry,
            'status_options' => $statusOptions,
            'csrf' => Auth::csrfToken(),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function recordDisposition(array $input): void
    {
        $entryId = (int)($input['id'] ?? 0);
        $row = $entryId > 0
            ? DB::fetchOne('SELECT organization_id FROM production_entries WHERE id=? LIMIT 1', [$entryId])
            : null;
        $context = is_array($row) ? self::resolveMonitoringContext((int)($row['organization_id'] ?? 0)) : null;
        $actorUserId = (int)(Auth::user()['id'] ?? 0);

        if ($context === null || $actorUserId <= 0) {
            self::flash('err', (string)t('production_entries.disposition.unavailable'));
            header('Location: /production-entries/edit?id=' . $entryId);
            exit;
        }

        $qcEntryId = (int)($input['qc_entry_id'] ?? 0);
        $result = ProductionDispositionService::record(
            $entryId,
            $qcEntryId > 0 ? $qcEntryId : null,
            (string)($input['quantity'] ?? ''),
            (string)($input['disposition'] ?? ''),
            (string)($input['reason_code'] ?? ''),
            (string)($input['note'] ?? ''),
            $actorUserId,
            $context
        );
        $recorded = ($result['state'] ?? '') === 'recorded';
        self::flash($recorded ? 'ok' : 'err', (string)t($recorded
            ? 'production_entries.disposition.recorded'
            : 'production_entries.disposition.failed'));
        header('Location: /production-entries/edit?id=' . $entryId);
        exit;
    }

    private static function canRecordDisposition(): bool
    {
        $user = Auth::user();

        return is_array($user)
            && (int)($user['id'] ?? 0) > 0
            && AclPolicy::can('manufacturing.disposition.record', $user);
    }

    public static function update(array $input, ?array $operatorScope = null, ?string $confinedRedirect = null): void
    {
        self::executeEntryUpdate($input, false, $operatorScope, $confinedRedirect);
    }

    /**
     * Explicit administrative lifecycle action (OH-MFG-LIFECYCLE-USABILITY-01).
     * Accepts only the entry identifier and expected/target lifecycle
     * states; all other values are taken from the locked row inside
     * the existing update transaction, never replayed from a snapshot.
     */
    public static function lifecycleAction(array $input, ?array $operatorScope = null, ?string $confinedRedirect = null): void
    {
        $rawId = $input['id'] ?? null;
        $id = null;
        if (is_int($rawId) && $rawId > 0) {
            $id = $rawId;
        } elseif (is_string($rawId) && preg_match('/^[1-9][0-9]*$/D', trim($rawId)) === 1) {
            $parsed = filter_var(trim($rawId), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $id = $parsed === false ? null : (int)$parsed;
        }
        $expectedStatus = is_string($input['expected_status'] ?? null) ? trim($input['expected_status']) : '';
        $targetStatus = is_string($input['target_status'] ?? null) ? trim($input['target_status']) : '';
        $recognizedStates = ['Draft', 'Open', 'Posted', 'Cancelled'];
        if ($id === null
            || !in_array($expectedStatus, $recognizedStates, true)
            || !in_array($targetStatus, $recognizedStates, true)) {
            if ($confinedRedirect !== null) {
                $_SESSION['operator_production_flash_err'] = 'Invalid lifecycle action.';
            } else {
                self::flash('err', 'Invalid lifecycle action.');
            }
            header('Location: ' . ($confinedRedirect ?? ($id !== null ? '/production-entries/edit?id=' . $id : '/production-entries')));
            exit;
        }

        self::executeEntryUpdate(
            [
                'id' => $id,
                'lifecycle_expected_status' => $expectedStatus,
                'lifecycle_target_status' => $targetStatus,
            ],
            true,
            $operatorScope,
            $confinedRedirect
        );
    }

    private static function executeEntryUpdate(array $input, bool $lifecycleOnly, ?array $operatorScope = null, ?string $confinedRedirect = null): void
    {
        AuditLogService::ensureSchema();
        $id = (int)($input['id'] ?? 0);
        $data = null;
        if (!$lifecycleOnly) {
            try {
                $data = self::sanitize($input);
            } catch (\Throwable $e) {
                self::entryFailureRedirect('Update failed: ' . $e->getMessage(), $confinedRedirect);
            }

            if ($id <= 0 || $data['production_date'] === '' || $data['machine_id'] <= 0 || $data['product_id'] <= 0 || $data['produced_qty'] < 0 || $data['rejected_qty'] < 0) {
                self::entryFailureRedirect('Invalid payload.', $confinedRedirect);
            }
            $data['good_qty'] = max(0, (float)($data['produced_qty'] ?? 0) - (float)($data['rejected_qty'] ?? 0));
        } elseif ($id <= 0) {
            self::entryFailureRedirect('Invalid lifecycle action.', $confinedRedirect);
        }

        // Preliminary unlocked read identifies only the lock target; no
        // authorization or validation evidence is taken from it.
        $preliminary = DB::fetchOne('SELECT production_plan_id FROM production_entries WHERE id=? LIMIT 1', [$id]);
        if (!$preliminary) {
            self::entryFailureRedirect('Production entry not found.', $confinedRedirect, $id);
        }
        $preliminaryPlanId = (int)($preliminary['production_plan_id'] ?? 0);
        $hasLedgerTable = self::hasLedgerTable();

        $db = DB::conn();
        $transactionOpen = false;
        try {
            if (!$db->begin_transaction()) {
                throw new \RuntimeException('Could not begin the production entry update transaction.');
            }
            $transactionOpen = true;

            // Lock order matches creation/recording: plan row first
            // (when linked), then the entry row.
            if ($preliminaryPlanId > 0) {
                $lockedPlan = DB::fetchOne(
                    'SELECT id, organization_id FROM production_plans WHERE id=? LIMIT 1 FOR UPDATE',
                    [$preliminaryPlanId]
                );
                if (!is_array($lockedPlan)) {
                    throw new \RuntimeException('Linked production plan not found.');
                }
            }

            $existing = DB::fetchOne('SELECT * FROM production_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
            if (!is_array($existing)) {
                throw new \RuntimeException('Production entry not found.');
            }
            if ((int)($existing['production_plan_id'] ?? 0) !== $preliminaryPlanId) {
                throw new \RuntimeException('Production entry plan relationship changed during update.');
            }
            if (isset($lockedPlan)
                && !ProductionEntryAuthority::linkedOrganizationValid(
                    (int)($existing['organization_id'] ?? 0),
                    (int)($lockedPlan['organization_id'] ?? 0)
                )) {
                throw new \RuntimeException('Linked production plan organization is missing or does not match the production entry.');
            }

            self::authorizeLinkedEntry($existing);
            $oldProductId = (int)($existing['product_id'] ?? 0);

            if ($lifecycleOnly) {
                // Status-only transition: the expected state must match
                // the locked state, the target must be a guard-permitted
                // transition from it, and every unrelated field is taken
                // verbatim from the locked row (no snapshot replay).
                $expectedStatus = trim((string)($input['lifecycle_expected_status'] ?? ''));
                $targetStatus = trim((string)($input['lifecycle_target_status'] ?? ''));
                $lockedStatus = trim((string)($existing['status'] ?? ''));
                if ($lockedStatus !== $expectedStatus) {
                    throw new \RuntimeException('Production entry state changed; reload before continuing.');
                }
                $allowedTransitions = (new \App\Core\EntityWorkflowGuard())->getAllowedTransitions('ProductionEntry', $lockedStatus);
                if (!in_array($targetStatus, $allowedTransitions, true)) {
                    throw new \RuntimeException('Lifecycle transition is not permitted from the current state.');
                }
                if (!\Plugins\ProductionEntries\ProductionEntryPolicies::canEdit($existing, EntityContext::fromUser(Auth::user()))) {
                    throw new \RuntimeException('Production entry lifecycle is locked.');
                }
                $authority = ProductionEntryAuthority::authorizeTransition($existing, $targetStatus, Auth::user(), $operatorScope);
                if (!$authority['allowed']) {
                    throw new \RuntimeException('Lifecycle authority denied: ' . $authority['reason']);
                }
                $nullableFloat = static fn (mixed $value): ?float => $value === null || $value === '' ? null : (float)$value;
                $data = [
                    'production_date' => (string)($existing['production_date'] ?? ''),
                    'shift' => (string)($existing['shift'] ?? 'Day'),
                    'machine_id' => (int)($existing['machine_id'] ?? 0),
                    'product_id' => (int)($existing['product_id'] ?? 0),
                    'produced_qty' => (float)($existing['produced_qty'] ?? 0),
                    'rejected_qty' => (float)($existing['rejected_qty'] ?? 0),
                    'good_qty' => (float)($existing['good_qty'] ?? 0),
                    'status' => $targetStatus,
                    'notes' => $existing['notes'] ?? null,
                    'start_at' => $existing['start_at'] ?? null,
                    'finish_at' => $existing['finish_at'] ?? null,
                    'duration_minutes' => $nullableFloat($existing['duration_minutes'] ?? null),
                    'setup_minutes' => $nullableFloat($existing['setup_minutes'] ?? null),
                    'changeover_minutes' => $nullableFloat($existing['changeover_minutes'] ?? null),
                    'downtime_minutes' => $nullableFloat($existing['downtime_minutes'] ?? null),
                    'recorded_cycles' => $nullableFloat($existing['recorded_cycles'] ?? null),
                    'rejection_reason' => $existing['rejection_reason'] ?? null,
                    'exception_notes' => $existing['exception_notes'] ?? null,
                ];
                $submittedReference = [];
                foreach ([
                    'production_plan_id',
                    'organization_id',
                    'submission_identity',
                    'submission_fingerprint',
                    'planned_machine_id',
                    'planned_qty_snapshot',
                    'execution_reference_state',
                    'ipm_mold_id',
                    'ipm_mold_revision_id',
                    'ipm_mold_revision_no',
                    'ipm_contract_version',
                    'ipm_engineering_snapshot',
                    'ipm_assumptions_snapshot',
                    'ipm_calculation_snapshot',
                ] as $referenceField) {
                    if (array_key_exists($referenceField, $input)) {
                        $submittedReference[$referenceField] = $input[$referenceField];
                    }
                }
                ProductionEntryPlanReferenceService::assertReferenceImmutable($submittedReference, $existing);
                if ((int)($existing['production_plan_id'] ?? 0) > 0) {
                    if ((int)$data['product_id'] !== (int)($existing['product_id'] ?? 0)) {
                        throw new \RuntimeException('The Product on an IPM-linked production entry is immutable.');
                    }
                    $quantities = ProductionEntryPlanReferenceService::validateQuantities(
                        $input['produced_qty'] ?? null,
                        $input['rejected_qty'] ?? '0'
                    );
                    $data = array_merge($data, $quantities);
                } else {
                    $data['good_qty'] = max(0, $data['produced_qty'] - $data['rejected_qty']);
                }
                if ((int)($existing['production_plan_id'] ?? 0) > 0) {
                    ProductionEntryPlanReferenceService::validateExecutionDetails($input);
                }
            }
            if (!$lifecycleOnly) {
                $editAuthority = ProductionEntryAuthority::authorizeEditScope($existing, $data, Auth::user(), $operatorScope);
                if (!$editAuthority['allowed']) {
                    throw new \RuntimeException('Edit authority denied: ' . $editAuthority['reason']);
                }
            }
            if (!$lifecycleOnly && trim((string)($data['status'] ?? '')) !== trim((string)($existing['status'] ?? ''))) {
                $authority = ProductionEntryAuthority::authorizeTransition($existing, (string)$data['status'], Auth::user(), $operatorScope);
                if (!$authority['allowed']) {
                    throw new \RuntimeException('Lifecycle authority denied: ' . $authority['reason']);
                }
            }
            $goodQty = $data['good_qty'];
            $context = EntityContext::fromUser(Auth::user());
            $updateData = [
                'production_date' => $data['production_date'],
                'shift' => $data['shift'],
                'machine_id' => $data['machine_id'],
                'product_id' => $data['product_id'],
                'produced_qty' => $data['produced_qty'],
                'rejected_qty' => $data['rejected_qty'],
                'good_qty' => $goodQty,
                'status' => $data['status'],
                'notes' => $data['notes'],
                'start_at' => $data['start_at'],
                'finish_at' => $data['finish_at'],
                'duration_minutes' => $data['duration_minutes'],
                'setup_minutes' => $data['setup_minutes'],
                'changeover_minutes' => $data['changeover_minutes'],
                'downtime_minutes' => $data['downtime_minutes'],
                'recorded_cycles' => $data['recorded_cycles'],
                'rejection_reason' => $data['rejection_reason'],
                'exception_notes' => $data['exception_notes'],
            ];

            $hadLedgerContribution = false;
            if ($hasLedgerTable) {
                $contributionRow = DB::fetchOne(
                    "SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=?",
                    [$id]
                ) ?: [];
                $hadLedgerContribution = (int)($contributionRow['c'] ?? 0) > 0;
            }

            // EntityStore participates in this same connection/transaction.
            // Its boolean result is not a reliable write signal (always
            // true), so the persisted after-state is verified explicitly
            // below before commit.
            ProductionEntryService::update($id, $updateData, $context, $existing);

            if ($hasLedgerTable) {
                self::deleteLedgerForEntry($id);
                $posted = ProductionEntryRecordingService::syncLedgerForEntry($id, $data['product_id'], $goodQty, (string)($data['notes'] ?? ''));
                if ($oldProductId > 0 && $oldProductId !== $data['product_id']) {
                    self::recalculateBalancesForProduct($oldProductId);
                }
                if ($hadLedgerContribution && !$posted) {
                    // Removing a positive contribution (e.g. update to
                    // zero good quantity) leaves remaining balance_after
                    // values stale unless the affected product is rebuilt.
                    self::recalculateBalancesForProduct($data['product_id']);
                }
            }

            $after = DB::fetchOne('SELECT * FROM production_entries WHERE id=? LIMIT 1', [$id]);
            self::verifyUpdatedEntryState(is_array($after) ? $after : null, $updateData, $existing);

            $auditResult = AuditLogService::logEvent(
                'production_entry',
                $id,
                AuditLogService::EVENT_LIFECYCLE,
                AuditLogService::ACTION_UPDATED,
                Auth::user(),
                [
                    'app' => 'manufacturing',
                    'module' => 'production',
                    'old_state' => (string)($existing['status'] ?? ''),
                    'new_state' => (string)($after['status'] ?? ''),
                    'note' => $lifecycleOnly ? 'Production entry lifecycle updated.' : 'Production entry updated.',
                    'diff' => AuditLogService::diffImportantFields($existing, $after, self::auditDiffFields()),
                ]
            );
            if (!($auditResult['ok'] ?? false)) {
                throw new \RuntimeException('Production entry audit evidence could not be recorded.');
            }

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the production entry update transaction.');
            }
            $transactionOpen = false;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                try {
                    $db->rollback();
                } catch (\Throwable) {
                    // Preserve the original failure; rollback outcome is
                    // not claimed when it cannot be established.
                }
            }
            self::entryFailureRedirect(($lifecycleOnly ? 'Lifecycle action failed: ' : 'Update failed: ') . $e->getMessage(), $confinedRedirect, $id);
        }

        // Post-commit effects are independent: each failure is reported
        // as pending synchronization without denying the committed update.
        $postCommitWarnings = [];
        try {
            // Direct service call (not the flash-swallowing helper) so a
            // coverage failure is reported as pending sync below instead
            // of an ambiguous error flash beside the success message.
            CoverageService::recalculateForProducts([$oldProductId, $data['product_id']]);
        } catch (\Throwable) {
            $postCommitWarnings[] = 'coverage';
        }
        try {
            HandoffTrackingService::syncProductionEntry($id);
        } catch (\Throwable) {
            $postCommitWarnings[] = 'handoff';
        }

        $successMessage = $hasLedgerTable
            ? ($lifecycleOnly ? 'Production entry status updated and ledger resynced.' : 'Production entry updated and ledger resynced.')
            : ($lifecycleOnly ? 'Production entry status updated.' : 'Production entry updated.');
        if ($postCommitWarnings !== []) {
            $successMessage .= ' Post-commit sync pending: ' . implode(', ', $postCommitWarnings) . '.';
        }
        if ($confinedRedirect !== null) {
            $_SESSION['operator_production_flash_ok'] = $successMessage;
            header('Location: ' . $confinedRedirect);
            exit;
        }
        self::flash('ok', $successMessage);
    }

    /**
     * Keep administrative and confined failures on their own surfaces.
     */
    private static function entryFailureRedirect(string $message, ?string $confinedRedirect, int $id = 0): never
    {
        if ($confinedRedirect !== null) {
            $_SESSION['operator_production_flash_err'] = $message;
            header('Location: ' . $confinedRedirect);
        } else {
            self::flash('err', $message);
            header('Location: ' . ($id > 0 ? '/production-entries/edit?id=' . $id : '/production-entries'));
        }
        exit;
    }

    /**
     * Verify the in-transaction after-state before commit: the entry
     * exists, the requested lifecycle state and material fields were
     * persisted (with normal decimal/string normalization tolerated),
     * and immutable linked references are unchanged.
     *
     * @param array<string,mixed>|null $after
     * @param array<string,mixed> $expected
     * @param array<string,mixed> $lockedOriginal
     */
    private static function verifyUpdatedEntryState(?array $after, array $expected, array $lockedOriginal): void
    {
        if (!is_array($after) || (int)($after['id'] ?? 0) <= 0) {
            throw new \RuntimeException('Production entry update could not be verified.');
        }

        $normalize = static function (mixed $value): string {
            if ($value === null) {
                return '';
            }

            return trim((string)$value);
        };
        $sameText = static fn (mixed $a, mixed $b): bool => $normalize($a) === $normalize($b);
        $sameNumber = static function (mixed $a, mixed $b): bool {
            if (!is_numeric($a) || !is_numeric($b)) {
                return false;
            }

            return abs((float)$a - (float)$b) <= 0.000001;
        };

        if (!$sameText($after['status'] ?? null, $expected['status'] ?? null)
            || !$sameText($after['production_date'] ?? null, $expected['production_date'] ?? null)
            || !$sameText($after['shift'] ?? null, $expected['shift'] ?? null)
            || !$sameText($after['notes'] ?? null, $expected['notes'] ?? null)
            || (int)($after['machine_id'] ?? 0) !== (int)($expected['machine_id'] ?? 0)
            || (int)($after['product_id'] ?? 0) !== (int)($expected['product_id'] ?? 0)
            || !$sameNumber($after['produced_qty'] ?? null, $expected['produced_qty'] ?? null)
            || !$sameNumber($after['rejected_qty'] ?? null, $expected['rejected_qty'] ?? null)
            || !$sameNumber($after['good_qty'] ?? null, $expected['good_qty'] ?? null)) {
            throw new \RuntimeException('Production entry update could not be verified.');
        }

        foreach ([
            'production_plan_id',
            'organization_id',
            'submission_identity',
            'submission_fingerprint',
            'planned_machine_id',
            'planned_qty_snapshot',
            'execution_reference_state',
            'ipm_mold_id',
            'ipm_mold_revision_id',
            'ipm_mold_revision_no',
            'ipm_contract_version',
            'ipm_engineering_snapshot',
            'ipm_assumptions_snapshot',
            'ipm_calculation_snapshot',
        ] as $referenceField) {
            $before = $lockedOriginal[$referenceField] ?? null;
            $now = $after[$referenceField] ?? null;
            $unchanged = (is_numeric($before) && is_numeric($now))
                ? $sameNumber($before, $now)
                : $sameText($before, $now);
            if (!$unchanged) {
                throw new \RuntimeException('Production entry update could not be verified.');
            }
        }
    }


    public static function delete(int $id): void
    {
        AuditLogService::ensureSchema();
        if ($id <= 0) {
            self::flash('err', 'Invalid production entry id.');
            return;
        }

        // Preliminary unlocked read identifies only the lock target; no
        // authorization or restriction evidence is taken from it.
        $preliminary = DB::fetchOne('SELECT production_plan_id FROM production_entries WHERE id=? LIMIT 1', [$id]);
        if (!$preliminary) {
            self::flash('err', 'Production entry not found.');
            return;
        }
        $preliminaryPlanId = (int)($preliminary['production_plan_id'] ?? 0);
        $hasLedgerTable = self::hasLedgerTable();
        $hasDispositionsTable = DB::fetchOne("SHOW TABLES LIKE 'production_dispositions'") !== null;
        $productId = 0;

        $db = DB::conn();
        $transactionOpen = false;
        try {
            if (!$db->begin_transaction()) {
                throw new \RuntimeException('Could not begin the production entry deletion transaction.');
            }
            $transactionOpen = true;

            // Lock order matches creation/recording/update: plan row
            // first (when linked), then the entry row. Recording QC
            // against this entry serializes on the same entry lock;
            // the legacy confined dispatch INSERT does not (known
            // residual, unchanged by this operation).
            if ($preliminaryPlanId > 0) {
                $lockedPlan = DB::fetchOne(
                    'SELECT id FROM production_plans WHERE id=? LIMIT 1 FOR UPDATE',
                    [$preliminaryPlanId]
                );
                if (!is_array($lockedPlan)) {
                    throw new \RuntimeException('Linked production plan not found.');
                }
            }

            $existing = DB::fetchOne('SELECT * FROM production_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
            if (!is_array($existing)) {
                throw new \RuntimeException('Production entry not found.');
            }
            if ((int)($existing['production_plan_id'] ?? 0) !== $preliminaryPlanId) {
                throw new \RuntimeException('Production entry plan relationship changed during deletion.');
            }

            self::authorizeLinkedEntry($existing);
            $productId = (int)($existing['product_id'] ?? 0);

            // Established restriction: recorded dispositions reference
            // this entry under FK ON DELETE RESTRICT. Refuse explicitly
            // instead of surfacing the database failure.
            if ($hasDispositionsTable) {
                $dispositionRow = DB::fetchOne(
                    'SELECT COUNT(*) AS c FROM production_dispositions WHERE production_entry_id=?',
                    [$id]
                ) ?: [];
                if ((int)($dispositionRow['c'] ?? 0) > 0) {
                    throw new \RuntimeException('Production entry has recorded dispositions and cannot be deleted.');
                }
            }

            // Exact QC/dispatch dependents: no retention policy is
            // decided here and this controller does not query those
            // owner modules' tables. Nothing is blocked, cascaded,
            // cleared, or rewritten for them by this operation.

            $context = EntityContext::fromUser(Auth::user());

            if ($hasLedgerTable) {
                self::deleteLedgerForEntry($id);
                if ($productId > 0) {
                    self::recalculateBalancesForProduct($productId);
                }
            }

            $deleted = ProductionEntryService::delete($id, $context);
            $after = DB::fetchOne('SELECT id FROM production_entries WHERE id=? LIMIT 1', [$id]);
            self::verifyDeletedEntryState(is_array($after) ? $after : null, $deleted === true);

            $auditResult = AuditLogService::logEvent(
                'production_entry',
                $id,
                AuditLogService::EVENT_LIFECYCLE,
                AuditLogService::ACTION_DELETED,
                Auth::user(),
                [
                    'app' => 'manufacturing',
                    'module' => 'production',
                    'old_state' => (string)($existing['status'] ?? ''),
                    'note' => 'Production entry deleted.',
                    'diff' => AuditLogService::diffImportantFields($existing, [], self::auditDiffFields()),
                ]
            );
            if (!($auditResult['ok'] ?? false)) {
                throw new \RuntimeException('Production entry deletion audit evidence could not be recorded.');
            }

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the production entry deletion transaction.');
            }
            $transactionOpen = false;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                try {
                    $db->rollback();
                } catch (\Throwable) {
                    // Preserve the original failure; rollback outcome is
                    // not claimed when it cannot be established.
                }
            }
            self::flash('err', 'Delete failed: ' . $e->getMessage());
            return;
        }

        // Post-commit effects are independent: each failure is reported
        // as pending synchronization without denying the deletion.
        $postCommitWarnings = [];
        try {
            CoverageService::recalculateForProducts([$productId]);
        } catch (\Throwable) {
            $postCommitWarnings[] = 'coverage';
        }
        try {
            HandoffTrackingService::syncProductionEntry($id);
        } catch (\Throwable) {
            $postCommitWarnings[] = 'handoff';
        }

        $successMessage = $hasLedgerTable ? 'Production entry deleted and ledger adjusted.' : 'Production entry deleted.';
        if ($postCommitWarnings !== []) {
            $successMessage .= ' Post-commit sync pending: ' . implode(', ', $postCommitWarnings) . '.';
        }
        self::flash('ok', $successMessage);
    }

    /**
     * Verify the intended persisted deletion before commit: the
     * service reported success and the entry no longer exists.
     *
     * @param array<string,mixed>|null $after
     */
    private static function verifyDeletedEntryState(?array $after, bool $serviceResult): void
    {
        if ($serviceResult !== true || is_array($after)) {
            throw new \RuntimeException('Production entry deletion could not be verified.');
        }
    }

    private static function deleteLedgerForEntry(int $entryId): void
    {
        if (!self::hasLedgerTable()) {
            return;
        }

        DB::query('DELETE FROM stock_ledger_entries WHERE source_module=? AND source_id=?', ['ProductionEntries', $entryId]);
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

    private static function products(): array
    {
        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $predicate = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
            (string)($memberships['state'] ?? ''),
            (array)($memberships['ids'] ?? []),
            ''
        );
        return DB::fetchAll(
            "SELECT id, parts_name, parts_number FROM products WHERE is_active=1 AND {$predicate['sql']} ORDER BY parts_name ASC LIMIT 1000",
            $predicate['params']
        );
    }

    private static function machines(): array
    {
        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $predicate = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
            (string)($memberships['state'] ?? ''),
            (array)($memberships['ids'] ?? []),
            ''
        );
        return DB::fetchAll(
            "SELECT id, machine_no, machine_name FROM machines WHERE is_active=1 AND {$predicate['sql']} ORDER BY machine_no ASC LIMIT 1000",
            $predicate['params']
        );
    }

    private static function sanitize(array $input): array
    {
        $productionPlanId = ProductionEntryPlanReferenceService::optionalPositiveId($input['production_plan_id'] ?? null);
        $organizationId = ProductionEntryPlanReferenceService::optionalPositiveId($input['organization_id'] ?? null);
        return [
            'production_date' => trim((string)($input['production_date'] ?? '')),
            'shift' => trim((string)($input['shift'] ?? 'Day')),
            'machine_id' => (int)($input['machine_id'] ?? 0),
            'product_id' => (int)($input['product_id'] ?? 0),
            'produced_qty' => (float)($input['produced_qty'] ?? 0),
            'rejected_qty' => (float)($input['rejected_qty'] ?? 0),
            'production_plan_id' => $productionPlanId,
            'organization_id' => $organizationId,
            'submission_identity' => $input['submission_identity'] ?? null,
            'start_at' => self::nullableString($input['start_at'] ?? null),
            'finish_at' => self::nullableString($input['finish_at'] ?? null),
            'duration_minutes' => self::nullableString($input['duration_minutes'] ?? null),
            'setup_minutes' => self::nullableString($input['setup_minutes'] ?? null),
            'changeover_minutes' => self::nullableString($input['changeover_minutes'] ?? null),
            'downtime_minutes' => self::nullableString($input['downtime_minutes'] ?? null),
            'recorded_cycles' => self::nullableString($input['recorded_cycles'] ?? null),
            'rejection_reason' => self::nullableString($input['rejection_reason'] ?? null),
            'exception_notes' => self::nullableString($input['exception_notes'] ?? null),
            'status' => trim((string)($input['status'] ?? 'Draft')),
            'notes' => trim((string)($input['notes'] ?? '')),
            'redirect' => self::safeRedirect((string)($input['redirect'] ?? '')),
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    private static function isDuplicateSubmissionError(\Throwable $e): bool
    {
        $message = strtolower($e->getMessage());
        return str_contains($message, 'duplicate')
            || str_contains($message, 'uq_pe_organization_submission')
            || str_contains($message, 'submission_identity');
    }

    /**
     * @return array{plan:?array<string,mixed>,reference:array<string,mixed>,error:string}
     */
    private static function resolvePlanReference(
        int $planId,
        int $organizationId,
        int $productId,
        bool $lockPlan = false
    ): array {
        return ProductionEntryRecordingService::resolvePlanReference($planId, $organizationId, $productId, $lockPlan);
    }

    private static function unlinkedOwnershipMessage(string $reason): string
    {
        return match ($reason) {
            'organization_selection_required' => (string)t('production_entries.creation_organization_required'),
            'organization_scope_denied' => (string)t('production_entries.creation_organization_denied'),
            default => (string)t('production_entries.creation_product_mismatch'),
        };
    }

    private static function productsByOrganization(int $organizationId, array $allowedProductIds = []): array
    {
        if ($organizationId <= 0) {
            return [];
        }
        $rows = DB::fetchAll(
            'SELECT id, parts_name, parts_number FROM products WHERE organization_id=? ORDER BY parts_name ASC LIMIT 500',
            [$organizationId]
        );
        if ($allowedProductIds === []) {
            return $rows;
        }
        $allowed = array_fill_keys(array_map('intval', $allowedProductIds), true);
        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => isset($allowed[(int)($row['id'] ?? 0)])
        ));
    }

    private static function resolveMonitoringContext(int $organizationId): ?\Apps\Platform\Services\OrganizationMembershipContext
    {
        if ($organizationId <= 0) {
            return null;
        }
        $scope = ProductOrganizationScope::resolve($organizationId);
        $context = $scope['context'] ?? null;
        return ($scope['allowed'] ?? false) === true
            && $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            && $context->organizationId() === $organizationId
            ? $context
            : null;
    }

    public static function report(View $view, bool $fragment = false): void
    {
        $report = \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
        $admission = self::resolveMonitoringAdmission(true);
        $context = $admission['context'];
        $summary = $context === null ? null : ProductionEntryMonitoringService::summary($context);
        $from = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : date('Y-m-d', strtotime('-14 days'));
        $to = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : date('Y-m-d');
        if ($from === '') {
            $from = date('Y-m-d', strtotime('-14 days'));
        }
        if ($to === '') {
            $to = date('Y-m-d');
        }
        $targets = $context === null ? [] : ProductionEntryMonitoringService::targets($context, $from, $to);
        $view->render('ProductionEntries::report.php', [
            'report' => $report,
            'fragment' => $fragment,
            'monitoring' => $summary,
            'targets' => $targets,
            'monitoring_organization_id' => $context?->organizationId() ?? 0,
            'monitoring_requested_organization_id' => (int)$admission['selected_organization_id'],
            'monitoring_organization_state' => (string)$admission['state'],
            'monitoring_eligible_organization_ids' => $admission['eligible_ids'],
            'monitoring_organization_invalid' => $admission['state'] === 'invalid',
            'monitoring_from' => $from,
            'monitoring_to' => $to,
        ]);
    }

    public static function export(): void
    {
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null
        );
        $selectedOrganizationId = OrganizationSelectionInput::selectedId($organizationInput);
        $context = $selectedOrganizationId !== null
            ? self::resolveMonitoringContext($selectedOrganizationId)
            : null;
        if ($context === null) {
            http_response_code(403);
            echo t(OrganizationSelectionInput::isInvalid($organizationInput)
                ? 'manufacturing.organization_selection_invalid'
                : 'production_entries.monitoring_organization_required');
            return;
        }
        $from = trim((string)($_GET['from'] ?? date('Y-m-d', strtotime('-14 days'))));
        $to = trim((string)($_GET['to'] ?? date('Y-m-d')));
        $rows = ProductionEntryMonitoringService::targets($context, $from, $to);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ipm-production-targets-' . $context->organizationId() . '.csv"');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fputcsv($out, ['organization_id', 'production_plan_id', 'plan_date', 'planned_qty', 'posted_good_qty', 'posted_rejected_qty', 'posted_entry_count', 'incomplete_entry_count']);
        foreach ($rows as $row) {
            fputcsv($out, [
                $context->organizationId(),
                $row['production_plan_id'] ?? '',
                $row['plan_date'] ?? '',
                $row['planned_qty'] ?? '',
                $row['posted_good_qty'] ?? '',
                $row['posted_rejected_qty'] ?? '',
                $row['posted_entry_count'] ?? '',
                $row['incomplete_entry_count'] ?? '',
            ]);
        }
        fclose($out);
    }

    /**
     * Date-and-shift production report (OH-MFG-SHIFT-REPORT-01). Uses
     * the same active overview report contribution and monitoring
     * admission contract as report()/export() above; membership and
     * strict filter validation are established before any retrieval.
     */
    public static function shiftReport(View $view): void
    {
        $report = \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
        $admission = self::resolveShiftReportAdmission(true);
        $context = $admission['context'];
        $filters = $admission['filters'];
        $dataset = null;
        if ($context !== null && $filters['state'] === 'ok') {
            $dataset = ProductionEntryShiftReportService::dataset($context, $filters);
        }

        $view->render('ProductionEntries::shift_report.php', [
            'report' => $report,
            'shift_organization_state' => $admission['state'],
            'shift_eligible_organization_ids' => $admission['eligible_ids'],
            'shift_organization_id' => $context?->organizationId() ?? (int)($admission['selected_organization_id'] ?? 0),
            'shift_filters' => $filters,
            'shift_dataset' => $dataset,
            'shift_machines' => $context !== null ? self::machines() : [],
            'shift_products' => $context !== null
                ? (DB::fetchAll(
                    'SELECT id, parts_name, parts_number FROM products WHERE is_active=1 AND organization_id=? ORDER BY parts_name ASC LIMIT 1000',
                    [$context->organizationId()]
                ) ?: [])
                : [],
        ]);
    }

    public static function shiftPrint(View $view): void
    {
        $report = \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.production_entries.overview');
        $admission = self::resolveShiftReportAdmission(true);
        $context = $admission['context'];
        $filters = $admission['filters'];
        $dataset = null;
        if ($context !== null && $filters['state'] === 'ok') {
            $dataset = ProductionEntryShiftReportService::dataset($context, $filters);
        }

        $view->render('ProductionEntries::shift_print.php', [
            'report' => $report,
            'shift_organization_state' => $admission['state'],
            'shift_organization_id' => $context?->organizationId() ?? (int)($admission['selected_organization_id'] ?? 0),
            'shift_filters' => $filters,
            'shift_dataset' => $dataset,
        ]);
    }

    public static function shiftExport(): void
    {
        // Explicit organization selection is required here, mirroring
        // export() above; report/print links carry the admitted
        // organization explicitly. All denial paths run before headers.
        $admission = self::resolveShiftReportAdmission(false);
        $context = $admission['context'];
        $filters = $admission['filters'];
        if ($admission['state'] === 'invalid' || $filters['state'] !== 'ok') {
            http_response_code($admission['state'] === 'invalid' ? 403 : 400);
            echo t($admission['state'] === 'invalid'
                ? 'manufacturing.organization_selection_invalid'
                : 'production_entries.shift_invalid_filters');
            return;
        }
        if ($context === null) {
            http_response_code(403);
            echo t('production_entries.monitoring_organization_required');
            return;
        }

        $dataset = ProductionEntryShiftReportService::dataset($context, $filters);
        if (($dataset['state'] ?? '') !== 'ok') {
            http_response_code(409);
            echo t('production_entries.shift_incomplete_coverage');
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="production-entries-shift-' . $context->organizationId() . '-' . $filters['production_date'] . '.csv"');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fputcsv($out, ProductionEntryShiftReportService::csvHeaders());
        foreach ((array)($dataset['rows'] ?? []) as $row) {
            fputcsv($out, ProductionEntryShiftReportService::csvRow($row, $context->organizationId()));
        }
        fclose($out);
    }

    /**
     * Shared admission for the shift report surfaces: strict
     * organization selection plus proven membership context, and
     * strict filter normalization. No report data is retrieved here.
     *
     * @return array{state:string,context:?OrganizationMembershipContext,selected_organization_id:int,eligible_state:string,eligible_ids:array<int,int>,filters:array<string,mixed>}
     */
    private static function resolveShiftReportAdmission(bool $allowAutoSelect): array
    {
        $admission = self::resolveMonitoringAdmission($allowAutoSelect);

        return array_merge($admission, [
            'filters' => ProductionEntryShiftReportService::normalizeFilters($_GET),
        ]);
    }

    /**
     * Shared monitoring organization admission (OH-MFG-ORG-SELECTION-01):
     * strict input parsing, optional single-organization auto-selection
     * from proven eligibility (explicit invalid/denied selections never
     * fall back), and membership context resolution. Enumeration also
     * populates selector options; explicit-selection admission never
     * depends on enumeration succeeding.
     *
     * @return array{state:string,context:?OrganizationMembershipContext,selected_organization_id:int,eligible_state:string,eligible_ids:array<int,int>}
     */
    private static function resolveMonitoringAdmission(bool $allowAutoSelect): array
    {
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null
        );
        $eligible = $allowAutoSelect
            ? ProductionEntryShiftReportService::eligibleOrganizationIds(Auth::user())
            : ['state' => 'ok', 'ids' => []];
        $selectedOrganizationId = OrganizationSelectionInput::selectedId($organizationInput);
        $state = 'ok';

        if (OrganizationSelectionInput::isInvalid($organizationInput)) {
            $state = 'invalid';
        } elseif ($selectedOrganizationId === null && $allowAutoSelect) {
            $decision = ProductionEntryShiftReportService::absentSelectionDecision($eligible['state'], $eligible['ids']);
            if ($decision['action'] === 'selected') {
                $selectedOrganizationId = $decision['organization_id'];
            } else {
                $state = $decision['action'];
            }
        } elseif ($selectedOrganizationId === null) {
            $state = 'required';
        }

        $context = null;
        if ($selectedOrganizationId !== null) {
            $context = self::resolveMonitoringContext($selectedOrganizationId);
            if ($context === null && $state === 'ok') {
                $state = 'denied';
            }
        }

        return [
            'state' => $state,
            'context' => $context,
            'selected_organization_id' => (int)($selectedOrganizationId ?? 0),
            'eligible_state' => (string)$eligible['state'],
            'eligible_ids' => $eligible['ids'],
        ];
    }

    /** @return array<string,mixed> */
    private static function requirePlanReference(array $data, bool $lockPlan = false): array
    {
        $resolved = self::resolvePlanReference(
            (int)$data['production_plan_id'],
            (int)$data['organization_id'],
            (int)$data['product_id'],
            $lockPlan
        );
        if ($resolved['reference'] === []) {
            throw new \RuntimeException((string)$resolved['error']);
        }
        return $resolved['reference'];
    }

    /**
     * Legacy entries have no organization authority and retain their existing
     * route behavior. IPM-linked entries must re-prove membership from the
     * persisted organization on every direct edit/delete path.
     *
     * @param array<string,mixed> $entry
     */
    private static function authorizeLinkedEntry(array $entry): void
    {
        if ((int)($entry['production_plan_id'] ?? 0) <= 0) {
            return;
        }
        $organizationId = (int)($entry['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            throw new \RuntimeException('The IPM-linked production entry has no valid organization authority.');
        }
        $scope = ProductOrganizationScope::resolve($organizationId);
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $context->organizationId() !== $organizationId) {
            throw new \RuntimeException('You are not authorized for the IPM-linked production entry organization.');
        }
    }

    /**
     * Compose the existing QC read model for the detail surface only.
     *
     * QC authorization is deliberately independent from ProductionEntries
     * access. All failures are represented as non-disclosing presentation
     * states; no QC identity or quantity is read before organization and
     * QC-view permission admission succeeds.
     *
     * @param array<string,mixed> $entry
     * @return array{state:string,rows:array<int,array<string,mixed>>,limit:int}
     */
    private static function qualityEvidence(array $entry): array
    {
        $limit = 200;
        $unavailable = static function (string $state) use ($limit): array {
            return ['state' => $state, 'rows' => [], 'limit' => $limit];
        };

        $entryId = (int)($entry['id'] ?? 0);
        if ($entryId <= 0 || (int)($entry['production_plan_id'] ?? 0) <= 0) {
            return $unavailable('no_exact_linked_evidence');
        }
        if (!function_exists('acl_can_any')
            || !acl_can_any(['qc_entries.leader.view'])) {
            return $unavailable('unavailable_under_authorization');
        }

        $organizationId = (int)($entry['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return $unavailable('unavailable_organization_context');
        }
        $scope = ProductOrganizationScope::resolve($organizationId);
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $context->organizationId() !== $organizationId) {
            return $unavailable('unavailable_organization_context');
        }

        try {
            $rows = QcTraceabilityService::entries($context, [
                'production_entry_id' => $entryId,
                'limit' => $limit,
            ]);
        } catch (\Throwable) {
            return $unavailable('read_model_unavailable');
        }

        return [
            'state' => $rows === [] ? 'no_exact_linked_evidence' : 'available',
            'rows' => $rows,
            'limit' => $limit,
        ];
    }

    /**
     * @param array<string,mixed> $old
     * @return array{machines: array<int,array<string,mixed>>, products: array<int,array<string,mixed>>}
     */
    private static function operatorScope(array $old): array
    {
        $user = Auth::user();
        $ctx = platform_user_context_contract()->resolveUserContext($user);
        $scope = (array)($ctx['scope'] ?? []);
        $machineIds = array_values(array_filter(array_map('intval', (array)($scope['machine_ids'] ?? [])), static fn (int $id): bool => $id > 0));
        $partIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? [])), static fn (int $id): bool => $id > 0));
        $productionDate = trim((string)($old['production_date'] ?? date('Y-m-d')));
        $selectedMachineId = (int)($old['machine_id'] ?? 0);
        $selectedProductId = (int)($old['product_id'] ?? 0);

        $machines = self::machines();
        if ($machineIds !== []) {
            $allowed = array_fill_keys($machineIds, true);
            $machines = array_values(array_filter($machines, static fn (array $row): bool => isset($allowed[(int)($row['id'] ?? 0)])));
        }

        $products = [];
        if ($partIds !== []) {
            $products = self::productsByIds($partIds);
        } elseif ($machineIds !== []) {
            $products = self::productsForProductionScope($machineIds, $productionDate, $selectedMachineId);
        }

        if ($products === []) {
            $products = self::products();
        }

        if ($selectedProductId > 0 && !self::hasOptionId($products, $selectedProductId)) {
            $extra = self::productsByIds([$selectedProductId]);
            if ($extra !== []) {
                $products = array_merge($extra, $products);
            }
        }

        if ($selectedMachineId > 0 && !self::hasOptionId($machines, $selectedMachineId)) {
            $extraMachine = DB::fetchOne('SELECT id, machine_no, machine_name FROM machines WHERE id=? LIMIT 1', [$selectedMachineId]);
            if (is_array($extraMachine)) {
                array_unshift($machines, $extraMachine);
            }
        }

        return [
            'machines' => $machines,
            'products' => $products,
            'part_ids' => $partIds,
        ];
    }

    /**
     * @param array<int,int> $machineIds
     * @return array<int,array<string,mixed>>
     */
    private static function productsForProductionScope(array $machineIds, string $productionDate, int $selectedMachineId = 0): array
    {
        if ($machineIds === []) {
            return [];
        }

        $candidateMachineIds = $selectedMachineId > 0 ? [$selectedMachineId] : $machineIds;
        $ph = implode(',', array_fill(0, count($candidateMachineIds), '?'));
        $params = array_merge([$productionDate], $candidateMachineIds);

        $rows = DB::fetchAll(
            "SELECT DISTINCT p.id, p.parts_name, p.parts_number
             FROM production_plans pp
             INNER JOIN products p ON p.id = pp.product_id
             WHERE pp.plan_date = ?
               AND pp.machine_id IN ({$ph})
               AND p.is_active = 1
             ORDER BY p.parts_name ASC",
            $params
        );

        if ($rows !== []) {
            return $rows;
        }

        return DB::fetchAll(
            "SELECT DISTINCT p.id, p.parts_name, p.parts_number
             FROM part_machine_map pm
             INNER JOIN products p ON p.id = pm.product_id
             WHERE pm.is_active = 1
               AND pm.machine_id IN ({$ph})
               AND p.is_active = 1
             ORDER BY p.parts_name ASC",
            $candidateMachineIds
        );
    }

    /**
     * @param array<int,int> $ids
     * @return array<int,array<string,mixed>>
     */
    private static function productsByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        return DB::fetchAll(
            "SELECT id, parts_name, parts_number
             FROM products
             WHERE is_active = 1 AND id IN ({$ph})
             ORDER BY parts_name ASC",
            $ids
        );
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     */
    private static function hasOptionId(array $rows, int $id): bool
    {
        foreach ($rows as $row) {
            if ((int)($row['id'] ?? 0) === $id) {
                return true;
            }
        }
        return false;
    }

    private static function safeRedirect(string $redirect): string
    {
        $redirect = trim($redirect);
        if ($redirect === '' || $redirect[0] !== '/') {
            return '';
        }
        return str_starts_with($redirect, '//') ? '' : $redirect;
    }

    private static function flash(string $key, string $msg): void
    {
        $_SESSION['production_entries_flash_' . $key] = $msg;
    }

    private static function pullFlash(string $key): string
    {
        $k = 'production_entries_flash_' . $key;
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
     * @return array<int,string>
     */
    private static function auditDiffFields(): array
    {
        return [
            'production_date',
            'shift',
            'machine_id',
            'product_id',
            'produced_qty',
            'rejected_qty',
            'good_qty',
            'production_plan_id',
            'organization_id',
            'planned_machine_id',
            'planned_qty_snapshot',
            'execution_reference_state',
            'ipm_mold_id',
            'ipm_mold_revision_id',
            'ipm_mold_revision_no',
            'ipm_contract_version',
            'status',
            'notes',
            'start_at',
            'finish_at',
            'duration_minutes',
            'setup_minutes',
            'changeover_minutes',
            'downtime_minutes',
            'recorded_cycles',
            'rejection_reason',
            'exception_notes',
        ];
    }
}
