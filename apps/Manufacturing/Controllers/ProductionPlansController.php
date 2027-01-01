<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Controllers;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReferenceService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanScheduleReportService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReadinessProjectionService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanFollowUpService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningComparisonService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanningRecommendationService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';

use App\Core\Auth;
use App\Core\AuditLogService;
use App\Core\DB;
use App\Core\EntityContext;
use App\Core\HandoffEngine;
use App\Core\ManufacturingPostPersistHelper;
use App\Core\PackageManager;
use App\Core\PdfService;
use App\Core\View;
use Plugins\Coverage\Services\CoverageService;
use Plugins\ProductionPlans\ProductionPlanService;
use Plugins\ProductionPlans\Services\RevisionAdmissionException;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReferenceService;
use Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService;
use Plugins\ProductionPlans\Services\ProductionPlanScheduleReportService;
use Plugins\Organization\Services\OrganizationService;
use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\ProductionPlans\Services\ProductionPlanReadinessProjectionService;
use Plugins\ProductionPlans\Services\ProductionPlanFollowUpService;
use Plugins\ProductionPlans\Services\ProductionPlanningComparisonService;
use Plugins\ProductionPlans\Services\ProductionPlanningRecommendationService;
use Apps\Catalog\Services\ProductOrganizationScope;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Workflow\Services\WorkflowGovernance;
use Plugins\Workflow\Services\WorkflowPolicy;
use Plugins\Workflow\Services\WorkflowTransitionEngine;

/**
 * Responsibility: App-level production-plans administration —
 * index/create-draft, readiness/comparison/recommendation
 * projections, and schedule reporting over the ProductionPlans
 * module services.
 * Layer: Apps\Manufacturing\Controllers
 * Dependencies: ProductionPlanService, readiness/comparison/
 * recommendation services, MoldRevisionReadService, Catalog
 * ProductOrganizationScope, OrganizationSelectionInput.
 * Authorization: organization selection resolves server-side;
 * readiness output is evidence only and grants no execution
 * authority (release decisions stay in the confined services).
 * Tables: production_plans via ProductionPlanService.
 */
final class ProductionPlansController
{
    private const REVISION_INTENT_PARAM = 'revision_admission';

    public static function index(View $view): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();
        self::ensureAddedByColumn();

        $status = trim((string)($_GET['status'] ?? ''));
        $machineId = (int)($_GET['machine_id'] ?? 0);
        $planDate = trim((string)($_GET['plan_date'] ?? ''));

        $sql = "SELECT pp.*, m.machine_no, m.machine_name, p.parts_name, p.parts_number
                FROM production_plans pp
                INNER JOIN machines m ON m.id = pp.machine_id
                INNER JOIN products p ON p.id = pp.product_id
                WHERE 1=1";
        $params = [];

        if ($status !== '') {
            $sql .= ' AND pp.status = ?';
            $params[] = $status;
        }
        if ($machineId > 0) {
            $sql .= ' AND pp.machine_id = ?';
            $params[] = $machineId;
        }
        if ($planDate !== '') {
            $sql .= ' AND pp.plan_date = ?';
            $params[] = $planDate;
        }

        // OH-MFG-RECORD-AUTH-01: legacy rows keep existing visibility; owned
        // rows appear only for the viewer's eligible organizations.
        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $organizationPredicate = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
            $memberships['state'],
            $memberships['ids']
        );
        $sql .= ' AND ' . $organizationPredicate['sql'];
        $params = array_merge($params, $organizationPredicate['params']);

        $sql .= ' ORDER BY pp.plan_date DESC, pp.machine_id ASC, pp.sequence_no ASC, pp.id DESC LIMIT 400';

        $rows = DB::fetchAll($sql, $params);
        $auditSummary = AuditLogService::latestByEntityIds(WorkflowPolicy::MODULE_PRODUCTION_PLAN, array_map(static fn (array $row): int => (int)($row['id'] ?? 0), $rows));

        $view->render('manufacturing::production_plans/index.php', [
            'pageTitle' => 'Production Plans',
            'rows' => $rows,
            'audit_summary' => $auditSummary,
            'machines' => self::machines(),
            'status' => $status,
            'machine_id' => $machineId,
            'plan_date' => $planDate,
            'follow_up' => ProductionPlanFollowUpService::forUser(Auth::user()),
            'planning_comparison' => ProductionPlanningComparisonService::forUser(Auth::user()),
            'recommendations' => ProductionPlanningRecommendationService::forUser(Auth::user()),
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function addForm(View $view): void
    {
        WorkflowGovernance::ensureSchema();
        self::ensureAddedByColumn();

        $old = $_SESSION['production_plans_old'] ?? [];

        $revisionContext = self::resolveRevisionContext($_GET);
        $old = self::reconcileRevisionOldValues($old, $revisionContext);

        if (($old['plan_date'] ?? '') === '' && trim((string)($_GET['plan_date'] ?? '')) !== '') {
            $old['plan_date'] = trim((string)$_GET['plan_date']);
        }
        if ((int)($old['machine_id'] ?? 0) <= 0 && (int)($_GET['machine_id'] ?? 0) > 0) {
            $old['machine_id'] = (int)$_GET['machine_id'];
        }
        $queryProductId = $_GET['product_id'] ?? null;
        if ((int)($old['product_id'] ?? 0) <= 0 && is_scalar($queryProductId) && (int)$queryProductId > 0) {
            $old['product_id'] = (int)$queryProductId;
        }
        if ((string)($old['planned_qty'] ?? '') === '' && trim((string)($_GET['planned_qty'] ?? '')) !== '') {
            $old['planned_qty'] = trim((string)$_GET['planned_qty']);
        }
        if ((string)($old['status'] ?? '') === '' && trim((string)($_GET['status'] ?? '')) !== '') {
            $old['status'] = trim((string)$_GET['status']);
        }
        if ((string)($old['plan_type'] ?? '') === '' && trim((string)($_GET['plan_type'] ?? '')) !== '') {
            $old['plan_type'] = trim((string)$_GET['plan_type']);
        }
        if ((string)($old['reference_doctype'] ?? '') === '' && trim((string)($_GET['reference_doctype'] ?? '')) !== '') {
            $old['reference_doctype'] = trim((string)$_GET['reference_doctype']);
        }
        if ((string)($old['reference_name'] ?? '') === '' && trim((string)($_GET['reference_name'] ?? '')) !== '') {
            $old['reference_name'] = trim((string)$_GET['reference_name']);
        }
        if ((string)($old['added_by'] ?? '') === '') {
            $old['added_by'] = self::defaultAddedBy(Auth::user());
        }

        $currentUser = Auth::user();
        $canEditAddedBy = self::canEditAddedBy($currentUser);

        $view->render('manufacturing::production_plans/add.php', [
            'pageTitle' => 'Add Production Plan',
            'machines' => self::machines(),
            'products' => self::products(),
            'old' => $old,
            'can_edit_added_by' => $canEditAddedBy,
            'error' => self::pullFlash('err'),
            'source_revision' => $revisionContext['revision'],
            'source_revision_mismatch' => $revisionContext['mismatch'],
        ]);
        unset($_SESSION['production_plans_old']);
    }

    public static function create(array $input): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();
        self::ensureAddedByColumn();

        $data = self::sanitize($input);
        $data['added_by'] = self::normalizeAddedBy((string)($data['added_by'] ?? ''), Auth::user());
        // Manual-create contract: system-owned fields are server-derived.
        $data['status'] = 'Draft';
        $data['coverage_pct'] = 0;
        $data['shortage_qty'] = 0;
        $data['auto_created'] = 0;
        $data['plan_type'] = in_array($data['plan_type'], ['Manual', 'Recovery'], true) ? $data['plan_type'] : 'Manual';
        $data['reference_doctype'] = in_array($data['reference_doctype'], ['', 'DailyOrder'], true) ? $data['reference_doctype'] : '';
        if (!self::canEditAddedBy(Auth::user())) {
            $data['added_by'] = self::defaultAddedBy(Auth::user());
        }
        $_SESSION['production_plans_old'] = $data;

        if (!self::requiredPlanFieldsValid($data)) {
            self::flash('err', self::hasRevisionIdentityInput($data)
                ? (string)t('module.production_plans.revision_validation_failed')
                : 'Plan date, machine, product, and planned qty are required.');
            header('Location: ' . self::validationFailureUrl($data));
            exit;
        }

        if (!self::hasRevisionIdentityInput($data)) {
            $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
            $predicate = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
                (string)($memberships['state'] ?? ''),
                (array)($memberships['ids'] ?? []),
                ''
            );
            $admittedProduct = DB::fetchOne(
                "SELECT id FROM products WHERE id = ? AND {$predicate['sql']}",
                array_merge([(int)$data['product_id']], $predicate['params'])
            );
            if (!$admittedProduct) {
                self::flash('err', (string)t('module.production_plans.organization_admission_failed'));
                header('Location: ' . self::validationFailureUrl($data));
                exit;
            }
        }

        if (!self::stageSourcingColumnsExist()) {
            unset($data['production_by'], $data['processing_by'], $data['dispatch_by']);
        }

        $context = EntityContext::fromUser(Auth::user());
        try {
            $recordId = ProductionPlanService::create($data, $context);
        } catch (RevisionAdmissionException $e) {
            self::flash('err', (string)t('module.production_plans.revision_admission_failed'));
            header('Location: ' . self::revisionAddUrl($data));
            exit;
        } catch (\RuntimeException $e) {
            self::flash('err', 'This machine already has a plan in that time slot on this date.');
            header('Location: ' . self::validationFailureUrl($data));
            exit;
        }

        $created = DB::fetchOne('SELECT * FROM production_plans WHERE id=? LIMIT 1', [$recordId]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_PRODUCTION_PLAN,
            $recordId,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_CREATED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'production',
                'new_state' => (string)($created['status'] ?? 'draft'),
                'note' => 'Production plan created.',
                'diff' => AuditLogService::diffImportantFields([], $created, self::auditDiffFields()),
            ]
        );

        self::recalculateCoverage([$data['product_id']]);
        HandoffEngine::syncProductionPlan($recordId);

        unset($_SESSION['production_plans_old']);
        self::flash('ok', 'Production plan created.' . self::materialAdvisoryMessage((int)($data['product_id'] ?? 0), (float)($data['planned_qty'] ?? 0), (string)($data['plan_date'] ?? '')) . ProductionPlanRecordAdmissionService::machineMappingAdvisory((int)($data['product_id'] ?? 0), (int)($data['machine_id'] ?? 0)) . self::planStageSummaryMessage($data));
    }

    public static function createDraft(array $input): void
    {
        $fallback = self::normalizeRedirect((string)($input['failure_fallback'] ?? '/apps/manufacturing/coverage'), '/apps/manufacturing/coverage');
        try {
            $draftId = self::createCoverageDraft($input, Auth::user());
        } catch (\RuntimeException $e) {
            self::flash('err', $e->getMessage());
            header('Location: ' . $fallback);
            exit;
        }
        self::flash('ok', 'Draft production plan created.' . self::materialAdvisoryMessage((int)($input['product_id'] ?? 0), (float)($input['shortage_qty'] ?? 0), trim((string)($input['required_date'] ?? ''))));
        header('Location: /production-plans/edit?id=' . $draftId);
        exit;
    }

    public static function createCoverageDraft(array $input, ?array $user = null): int
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();
        self::ensureAddedByColumn();

        $productId = (int)($input['product_id'] ?? 0);
        $dailyOrderId = (int)($input['daily_order_id'] ?? 0);
        $shortageQty = round(max(0.0, (float)($input['shortage_qty'] ?? 0)), 2);
        $planType = trim((string)($input['plan_type'] ?? 'Recovery'));
        if (!in_array($planType, ['Manual', 'Recovery'], true)) {
            $planType = 'Recovery';
        }
        $referenceDoctype = trim((string)($input['reference_doctype'] ?? 'DailyOrder'));
        if (!in_array($referenceDoctype, ['', 'DailyOrder'], true)) {
            $referenceDoctype = 'DailyOrder';
        }
        $referenceName = trim((string)($input['reference_name'] ?? ($dailyOrderId > 0 ? (string)$dailyOrderId : '')));

        if ($productId <= 0 || $shortageQty <= 0) {
            throw new \RuntimeException('Draft plan requires a product and shortage quantity.');
        }

        // Admission (established manual-create contract): the product must
        // exist and be in the acting user's eligible organizations, with
        // legacy NULL-owned rows preserved under the interim predicate.
        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $predicate = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
            (string)($memberships['state'] ?? ''),
            (array)($memberships['ids'] ?? []),
            ''
        );
        $admittedProduct = DB::fetchOne(
            "SELECT id, organization_id FROM products WHERE id = ? AND {$predicate['sql']} LIMIT 1",
            array_merge([$productId], $predicate['params'])
        );
        if (!is_array($admittedProduct)) {
            throw new \RuntimeException((string)t('module.production_plans.organization_admission_failed'));
        }
        $productOrganizationId = (int)($admittedProduct['organization_id'] ?? 0);

        if ($dailyOrderId > 0) {
            $dailyOrder = DB::fetchOne('SELECT * FROM daily_orders WHERE id = ? LIMIT 1', [$dailyOrderId]);
            if (!is_array($dailyOrder) || (int)($dailyOrder['product_id'] ?? 0) !== $productId) {
                throw new \RuntimeException((string)t('module.production_plans.draft_order_reference_invalid'));
            }
            $orderOrganizationId = (int)($dailyOrder['organization_id'] ?? 0);
            if ($orderOrganizationId > 0 && $productOrganizationId > 0 && $orderOrganizationId !== $productOrganizationId) {
                throw new \RuntimeException((string)t('module.production_plans.organization_admission_failed'));
            }
            if ($orderOrganizationId > 0 && $productOrganizationId <= 0
                && !in_array($orderOrganizationId, array_map('intval', (array)($memberships['ids'] ?? [])), true)) {
                throw new \RuntimeException((string)t('module.production_plans.organization_admission_failed'));
            }
        }

        $machineId = self::resolveDraftMachineId($productId);
        if ($machineId <= 0) {
            throw new \RuntimeException('No active machine mapping is available for this part. Add a part-machine map before starting a draft plan.');
        }

        $planDate = self::normalizeDraftDate((string)($input['required_date'] ?? ''));
        $notes = self::buildDraftNotes([
            'Coverage recovery draft created from dashboard.',
            $dailyOrderId > 0 ? 'Daily Order #' . $dailyOrderId : '',
            'Submitted coverage qty ' . number_format($shortageQty, 2, '.', ''),
        ]);

        $currentUser = $user ?? Auth::user();
        $addedBy = self::defaultAddedBy($currentUser);

        DB::query(
            'INSERT INTO production_plans (plan_date, machine_id, product_id, organization_id, planned_qty, sequence_no, runtime, status, plan_type, reference_doctype, reference_name, coverage_pct, shortage_qty, auto_created, notes, added_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $planDate,
                $machineId,
                $productId,
                $productOrganizationId > 0 ? $productOrganizationId : null,
                $shortageQty,
                1,
                null,
                'Draft',
                $planType,
                $referenceDoctype,
                $referenceName,
                0,
                $shortageQty,
                0,
                $notes,
                $addedBy,
            ]
        );

        $draftId = (int)DB::conn()->insert_id;
        $created = DB::fetchOne('SELECT * FROM production_plans WHERE id=? LIMIT 1', [$draftId]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_PRODUCTION_PLAN,
            $draftId,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_CREATED,
            $currentUser,
            [
                'app' => 'manufacturing',
                'module' => 'production',
                'new_state' => (string)($created['status'] ?? 'draft'),
                'note' => 'Draft production plan created from coverage flow.',
                'metadata' => ['source' => 'coverage_draft_flow'],
                'diff' => AuditLogService::diffImportantFields([], $created, self::auditDiffFields()),
            ]
        );
        return $draftId;
    }

    public static function editForm(View $view, int $id): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();
        self::ensureAddedByColumn();

        if ($id <= 0) {
            self::flash('err', 'Invalid production plan id.');
            header('Location: /production-plans');
            exit;
        }

        $row = DB::fetchOne('SELECT pp.*, m.machine_no, m.machine_name, p.parts_name, p.parts_number FROM production_plans pp LEFT JOIN machines m ON m.id = pp.machine_id LEFT JOIN products p ON p.id = pp.product_id WHERE pp.id=? LIMIT 1', [$id]);
        if (!$row) {
            self::flash('err', 'Production plan not found.');
            header('Location: /production-plans');
            exit;
        }

        // OH-MFG-RECORD-AUTH-01: admission precedes handoff/audit evidence
        // exposure and rendering for organization-owned plans.
        if (!ProductionPlanRecordAdmissionService::isAdmitted(
            self::admitPlanRecord($row, ProductionPlanRecordAdmissionService::PURPOSE_READ)
        )) {
            self::flash('err', t('manufacturing.production_plan_access_denied'));
            header('Location: /production-plans');
            exit;
        }
        HandoffEngine::syncProductionPlan($id);

        $row = WorkflowGovernance::withDefaults($row);
        $currentUser = Auth::user();
        $entityContext = EntityContext::fromUser($currentUser);
        $canEditPlan = self::canEditPlan($currentUser);
        $canEditAddedBy = self::canEditAddedBy($currentUser);
        $isLocked = WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $row);
        $editOld = self::consumeEditOldInput($id, (int)($currentUser['id'] ?? 0), $row, $canEditPlan, $isLocked);
        $workflowActions = WorkflowTransitionEngine::allowedActions(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $row, $currentUser);
        $workflowActionKeys = array_column($workflowActions, 'action');
        $readiness = ['state' => 'unavailable', 'reason' => 'organization_context_unavailable'];
        $organizationId = $row['organization_id'] ?? null;
        if ($organizationId !== null && $organizationId !== '') {
            $organization = ProductOrganizationScope::resolve(
                $organizationId,
                static fn (): ?array => Auth::user()
            );
            if (($organization['allowed'] ?? false) === true
                && (($organization['context'] ?? null) instanceof \Apps\Platform\Services\OrganizationMembershipContext)
                && ProductionPlanService::canView($row, $entityContext)) {
                $readiness = ProductionPlanReadinessProjectionService::build(
                    $id,
                    $organization['context'],
                    $entityContext
                );
            } else {
                $readiness = [
                    'state' => 'unavailable',
                    'reason' => ($organization['reason_code'] ?? 'record_authorization_unavailable'),
                ];
            }
        } else {
            $readiness = [
                'state' => 'unavailable',
                'reason' => 'legacy_plan_has_no_organization',
            ];
        }

        // OH-MFG-EXECUTION-NAV-01: execution navigation is presented only for
        // an admitted member of the plan organization; the recording link
        // additionally requires the established recordable-plan conditions.
        // Display grants no authority — destinations re-admit independently.
        $executionNavigation = null;
        if (self::admitPlanRecord($row, ProductionPlanRecordAdmissionService::PURPOSE_READ)
            === ProductionPlanRecordAdmissionService::VERDICT_MEMBER) {
            $executionNavigation = [
                'production_plan_id' => (int)$row['id'],
                'organization_id' => (int)($row['organization_id'] ?? 0),
                'recordable' => ProductionEntryPlanReferenceService::isRecordablePlan($row),
            ];
        }

        $view->render('manufacturing::production_plans/edit.php', [
            'pageTitle' => 'Edit Production Plan',
            'row' => $row,
            'machines' => self::machines(),
            'products' => self::products(),
            'error' => self::pullFlash('err'),
            'pdf_ready' => self::pdfService()->isReady(),
            'can_edit_plan' => $canEditPlan,
            'edit_old' => $editOld,
            'can_edit_added_by' => $canEditAddedBy,
            'governance' => [
                'locked' => $isLocked,
                'can_submit' => in_array('submit', $workflowActionKeys, true),
                'can_approve' => in_array('approve', $workflowActionKeys, true),
                'can_reject' => in_array('reject', $workflowActionKeys, true),
                'can_reopen' => in_array('reopen', $workflowActionKeys, true),
                'can_override' => WorkflowPolicy::canTransitionApproval(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $row, 'unlock_override', $currentUser),
                'role' => WorkflowPolicy::roleSlug($currentUser),
                'actions' => $workflowActions,
            ],
            'approval_events' => self::approvalEvents(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $id),
            'ownership_summary' => HandoffEngine::summaryForEntity('production_plan', $id),
            'activity_timeline' => AuditLogService::timeline(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $id, 80),
            'readiness_projection' => $readiness,
            'execution_navigation' => $executionNavigation,
        ]);
    }

    public static function update(array $input): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();
        self::ensureAddedByColumn();

        $currentUser = Auth::user();
        $canEditPlan = self::canEditPlan($currentUser);
        $canEditAddedBy = self::canEditAddedBy($currentUser);

        $id = (int)($input['id'] ?? 0);
        $data = self::sanitize($input);
        $requestedAddedBy = self::normalizeAddedBy((string)($input['added_by'] ?? ''), $currentUser);

        if (!$canEditPlan && !$canEditAddedBy) {
            self::flash('err', 'You are not allowed to edit this production plan.');
            header('Location: /production-plans/edit?id=' . $id);
            exit;
        }

        if ($id <= 0) {
            self::flash('err', 'Invalid payload.');
            header('Location: /production-plans');
            exit;
        }

        $existing = DB::fetchOne('SELECT * FROM production_plans WHERE id=? LIMIT 1', [$id]);
        if (!$existing) {
            self::flash('err', 'Production plan not found.');
            header('Location: /production-plans');
            exit;
        }
        $persistedOrganizationId = $existing['organization_id'] ?? null;
        $persistedProductId = $existing['product_id'] ?? null;
        $persistedPlannedQty = $existing['planned_qty'] ?? null;

        // OH-MFG-RECORD-AUTH-01: record admission precedes rejected-input
        // session state, pinned/product validation outcomes, and mutation.
        $hasRequestedOrganizationId = array_key_exists('organization_id', $input)
            && $input['organization_id'] !== null
            && $input['organization_id'] !== '';
        if (!ProductionPlanRecordAdmissionService::isAdmitted(self::admitPlanRecord(
            $existing,
            ProductionPlanRecordAdmissionService::PURPOSE_MUTATE,
            false,
            $input['organization_id'] ?? null,
            $hasRequestedOrganizationId
        ))) {
            self::flash('err', t('manufacturing.production_plan_access_denied'));
            header('Location: /production-plans');
            exit;
        }
        $existing = WorkflowGovernance::withDefaults($existing);

        if ($canEditPlan) {
            $pinnedViolation = ProductionPlanService::pinnedFieldViolation($existing, [
                'product_id' => $data['product_id'],
                'planned_qty' => $data['planned_qty'],
            ]);
            $productBelongs = $pinnedViolation === null;
            if ($productBelongs && (int)$data['product_id'] !== (int)($existing['product_id'] ?? 0)) {
                $productRow = DB::fetchOne('SELECT organization_id FROM products WHERE id=? LIMIT 1', [(int)$data['product_id']]);
                $productOrganizationId = is_array($productRow) ? ($productRow['organization_id'] ?? null) : null;
                $productBelongs = ProductionPlanRecordAdmissionService::submittedProductBelongsToPlanOrganization(
                    $persistedOrganizationId,
                    (int)($existing['product_id'] ?? 0),
                    (int)$data['product_id'],
                    $productOrganizationId
                );
            }
            if (!$productBelongs) {
                self::flash('err', $pinnedViolation !== null
                    ? 'Pinned InjectionMolding identity and snapshots are immutable.'
                    : t('manufacturing.production_plan_access_denied'));
                $_SESSION['production_plans_edit_old'] = [
                    'plan_id' => $id,
                    'user_id' => (int)($currentUser['id'] ?? 0),
                    'stored_at' => time(),
                    'values' => self::restorableSubmittedValues($data),
                ];
                header('Location: /apps/manufacturing/production-plans/edit?id=' . $id);
                exit;
            }
        }

        if ($canEditPlan && ($id <= 0 || $data['plan_date'] === '' || (!self::resolvedProductionIsThirdParty($data, $existing) && $data['machine_id'] <= 0) || $data['product_id'] <= 0 || $data['planned_qty'] <= 0)) {
            self::flash('err', 'Invalid payload.');
            if ($id > 0) {
                $_SESSION['production_plans_edit_old'] = [
                    'plan_id' => $id,
                    'user_id' => (int)($currentUser['id'] ?? 0),
                    'stored_at' => time(),
                    'values' => self::restorableSubmittedValues($data),
                ];
                header('Location: /apps/manufacturing/production-plans/edit?id=' . $id);
            } else {
                header('Location: /production-plans');
            }
            exit;
        }

        if ($canEditPlan && WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $existing)) {
            self::flash('err', 'This production plan is locked. Reopen the record before editing.');
            header('Location: /production-plans/edit?id=' . $id);
            exit;
        }

        if (!$canEditPlan) {
            if (!$canEditAddedBy) {
                self::flash('err', 'You are not allowed to edit this production plan.');
                header('Location: /production-plans/edit?id=' . $id);
                exit;
            }

            DB::query(
                'UPDATE production_plans SET added_by=?, updated_at=NOW() WHERE id=? AND organization_id <=> ?',
                [$requestedAddedBy, $id, $persistedOrganizationId]
            );
            $afterAddedBy = DB::fetchOne('SELECT * FROM production_plans WHERE id=? LIMIT 1', [$id]) ?: [];
            AuditLogService::logEvent(
                WorkflowPolicy::MODULE_PRODUCTION_PLAN,
                $id,
                AuditLogService::EVENT_ASSIGNMENT,
                AuditLogService::ACTION_ASSIGNED,
                $currentUser,
                [
                    'app' => 'manufacturing',
                    'module' => 'production',
                    'note' => 'Added by reassigned.',
                    'diff' => AuditLogService::diffImportantFields($existing, $afterAddedBy, ['added_by']),
                ]
            );
            self::flash('ok', 'Added by updated.');
            return;
        }

        $oldProductId = (int)($existing['product_id'] ?? 0);

        // Preserve persisted pinned values exactly on equivalent unchanged
        // edits instead of rewriting them through float conversion.
        $isPinnedPlan = (int)($existing['mold_revision_id'] ?? 0) > 0;
        $writeProductId = $isPinnedPlan ? $persistedProductId : $data['product_id'];
        $writePlannedQty = $isPinnedPlan ? $persistedPlannedQty : $data['planned_qty'];

        $slotConflict = ProductionPlanService::machineSlotConflict($data, $id);
        if ($slotConflict !== null) {
            self::flash('err', 'This machine already has a plan in that time slot on this date.');
            header('Location: /production-plans/edit?id=' . $id);
            exit;
        }

        $stageSetSql = self::stageSourcingColumnsExist() ? ', production_by=?, processing_by=?, dispatch_by=?' : '';
        $stageParams = self::stageSourcingColumnsExist()
            ? [$data['production_by'], $data['processing_by'], $data['dispatch_by']]
            : [];
        DB::query(
            'UPDATE production_plans SET plan_date=?, machine_id=?, product_id=?, planned_qty=?, sequence_no=?, runtime=?, status=?, plan_type=?, reference_doctype=?, reference_name=?, coverage_pct=?, shortage_qty=?, auto_created=?, notes=?, added_by=?' . $stageSetSql . ', updated_at=NOW() WHERE id=? AND organization_id <=> ?',
            array_merge(
                [
                    $data['plan_date'], $data['machine_id'], $writeProductId, $writePlannedQty, $data['sequence_no'],
                    $data['runtime'], $data['status'], $data['plan_type'], $data['reference_doctype'], $data['reference_name'],
                    $data['coverage_pct'], $data['shortage_qty'], $data['auto_created'], $data['notes'], $requestedAddedBy,
                ],
                $stageParams,
                [$id, $persistedOrganizationId]
            )
        );

        $after = DB::fetchOne('SELECT * FROM production_plans WHERE id=? LIMIT 1', [$id]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_PRODUCTION_PLAN,
            $id,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_UPDATED,
            $currentUser,
            [
                'app' => 'manufacturing',
                'module' => 'production',
                'old_state' => (string)($existing['status'] ?? ''),
                'new_state' => (string)($after['status'] ?? ''),
                'note' => 'Production plan updated.',
                'diff' => AuditLogService::diffImportantFields($existing, $after, self::auditDiffFields()),
            ]
        );

        self::recalculateCoverage([$oldProductId, $data['product_id']]);
        HandoffEngine::syncProductionPlan($id);

        self::flash('ok', 'Production plan updated.');
    }

    public static function delete(int $id): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        if ($id <= 0) {
            self::flash('err', 'Invalid production plan id.');
            return;
        }

        $existing = DB::fetchOne('SELECT * FROM production_plans WHERE id=? LIMIT 1', [$id]);
        if (!$existing) {
            self::flash('err', 'Production plan not found.');
            return;
        }
        $persistedOrganizationId = $existing['organization_id'] ?? null;

        // OH-MFG-RECORD-AUTH-01: membership admission for owned plans. The
        // pre-existing app-access deletion gate is unchanged.
        if (!ProductionPlanRecordAdmissionService::isAdmitted(
            self::admitPlanRecord($existing, ProductionPlanRecordAdmissionService::PURPOSE_DELETE)
        )) {
            self::flash('err', t('manufacturing.production_plan_access_denied'));
            return;
        }

        $existing = WorkflowGovernance::withDefaults($existing);
        if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $existing)) {
            self::flash('err', 'Locked production plans cannot be deleted. Reopen first with governance reason.');
            return;
        }

        DB::query('DELETE FROM production_plans WHERE id=? AND organization_id <=> ? LIMIT 1', [$id, $persistedOrganizationId]);
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_PRODUCTION_PLAN,
            $id,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_DELETED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'production',
                'old_state' => (string)($existing['status'] ?? ''),
                'note' => 'Production plan deleted.',
                'diff' => AuditLogService::diffImportantFields($existing, [], self::auditDiffFields()),
            ]
        );
        self::recalculateCoverage([(int)($existing['product_id'] ?? 0)]);
        self::flash('ok', 'Production plan deleted.');
    }

    public static function approvalAction(array $input): void
    {
        WorkflowTransitionEngine::ensureSchema();

        $id = (int)($input['id'] ?? 0);
        $rawAction = strtolower(trim((string)($input['action'] ?? '')));
        $action = $rawAction === 'unlock_override' ? 'reopen' : $rawAction;
        $note = trim((string)($input['note'] ?? ''));
        $reason = trim((string)($input['reason'] ?? ''));
        $redirect = self::normalizeRedirect((string)($input['redirect'] ?? ('/production-plans/edit?id=' . $id)), '/production-plans');

        if ($id <= 0 || !in_array($action, ['submit', 'approve', 'reject', 'reopen', 'hold', 'resume', 'finalize', 'cancel'], true)) {
            self::flash('err', 'Invalid governance request.');
            header('Location: /production-plans');
            exit;
        }

        $currentUser = Auth::user();
        $ctx = platform_user_context_contract()->resolveUserContext($currentUser);
        $authorityRole = (string)($ctx['authority_role'] ?? 'app_user');
        $supervisoryActions = ['approve', 'reject', 'hold', 'resume', 'finalize', 'cancel'];
        if ($authorityRole === 'app_user' && (in_array($action, $supervisoryActions, true) || $rawAction === 'unlock_override')) {
            self::flash('err', 'Supervisory workflow actions require app admin or platform admin access.');
            header('Location: ' . $redirect);
            exit;
        }

        $existing = WorkflowTransitionEngine::fetchRecord(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $id);
        if (!$existing) {
            self::flash('err', 'Production plan not found.');
            header('Location: /production-plans');
            exit;
        }

        // OH-MFG-RECORD-AUTH-01: owned-plan admission before any transition.
        // Supervisory purposes preserve the established authority contracts
        // above; submit and ordinary reopen require membership like any
        // other owned-plan operation.
        $isSupervisoryPurpose = in_array($action, $supervisoryActions, true) || $rawAction === 'unlock_override';
        $admissionPurpose = $isSupervisoryPurpose
            ? ProductionPlanRecordAdmissionService::PURPOSE_SUPERVISORY
            : ($action === 'submit'
                ? ProductionPlanRecordAdmissionService::PURPOSE_SUBMIT
                : ProductionPlanRecordAdmissionService::PURPOSE_REOPEN);
        $supervisoryEligible = $authorityRole !== 'app_user';
        if ($rawAction === 'unlock_override') {
            $supervisoryEligible = $supervisoryEligible
                && WorkflowPolicy::canOverrideLock(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $currentUser);
        }
        if (!ProductionPlanRecordAdmissionService::isAdmitted(
            self::admitPlanRecord($existing, $admissionPurpose, $supervisoryEligible)
        )) {
            self::flash('err', t('manufacturing.production_plan_access_denied'));
            header('Location: ' . $redirect);
            exit;
        }

        if ($rawAction === 'unlock_override') {
            $existingWithDefaults = WorkflowGovernance::withDefaults($existing);
            if (!WorkflowPolicy::canOverrideLock(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $currentUser)
                || !WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $existingWithDefaults)) {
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

        if (($action === 'approve' || $action === 'finalize') && ($validationError = WorkflowPolicy::validateForApproval(WorkflowPolicy::MODULE_PRODUCTION_PLAN, $existing)) !== null) {
            self::flash('err', $validationError);
            header('Location: ' . $redirect);
            exit;
        }

        $result = WorkflowTransitionEngine::transition(
            WorkflowPolicy::MODULE_PRODUCTION_PLAN,
            $id,
            $action,
            $currentUser,
            $reason,
            $note
        );

        if (!(bool)($result['ok'] ?? false)) {
            self::flash('err', (string)($result['message'] ?? 'Workflow transition failed.'));
            header('Location: ' . $redirect);
            exit;
        }
        self::flash('ok', 'Governance action applied: ' . ucfirst($action) . '.');
        header('Location: ' . $redirect);
        exit;
    }

    /**
     * Editable presentation fields that may be restored after a validation
     * rejection. Governance, identity, ownership, and engineering fields are
     * never restorable.
     *
     * @var array<int,string>
     */
    public const RESTORABLE_EDIT_FIELDS = [
        'plan_date',
        'machine_id',
        'product_id',
        'planned_qty',
        'sequence_no',
        'runtime',
        'plan_type',
        'reference_doctype',
        'reference_name',
        'notes',
    ];

    /**
     * Extract only safely renderable scalar values from rejected input.
     *
     * @return array<string,string|int|float>
     */
    public static function restorableSubmittedValues(array $submitted): array
    {
        $values = [];
        foreach (self::RESTORABLE_EDIT_FIELDS as $field) {
            $value = $submitted[$field] ?? null;
            if (is_string($value) || is_int($value) || is_float($value)) {
                $values[$field] = $value;
            }
        }

        return $values;
    }

    /**
     * Values that may be shown again for this persisted record and actor.
     *
     * @param array<string,mixed> $storedValues
     * @param array<string,mixed> $row
     * @return array<string,string|int|float>
     */
    public static function restorableEditValues(
        array $storedValues,
        array $row,
        bool $canEditPlan,
        bool $locked
    ): array {
        if (!$canEditPlan || $locked) {
            return [];
        }

        $values = self::restorableSubmittedValues($storedValues);
        if ((int)($row['mold_revision_id'] ?? 0) > 0) {
            unset($values['product_id'], $values['planned_qty']);
        }

        return $values;
    }

    /**
     * One-time, record- and actor-bound restoration of rejected edit input.
     *
     * @param array<string,mixed> $row
     * @return array<string,string|int|float>
     */
    public static function consumeEditOldInput(
        int $planId,
        int $userId,
        array $row,
        bool $canEditPlan,
        bool $locked,
        ?int $now = null
    ): array {
        $stored = $_SESSION['production_plans_edit_old'] ?? null;
        unset($_SESSION['production_plans_edit_old']);

        if (!is_array($stored) || $planId <= 0 || $userId <= 0) {
            return [];
        }
        if ((int)($stored['plan_id'] ?? 0) !== $planId
            || (int)($stored['user_id'] ?? 0) !== $userId
            || ($now ?? time()) - (int)($stored['stored_at'] ?? 0) > 600) {
            return [];
        }

        $values = is_array($stored['values'] ?? null) ? $stored['values'] : [];

        return self::restorableEditValues($values, $row, $canEditPlan, $locked);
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

    /**
     * Resolve an explicit mold-revision context from request input.
     *
     * Absent identity parameters mean an ordinary unpinned form. Any partial,
     * denied, unreleased, or contradictory context is reported as a mismatch
     * rather than silently degrading to an unpinned plan.
     *
     * @param array<string,mixed> $query
     * @param null|callable(int):array<string,mixed> $organizationScopeResolver
     * @param null|callable(int, int, OrganizationMembershipContext):?array<string,mixed> $revisionReader
     * @return array{revision:?array<string,mixed>,mismatch:bool}
     */
    private static function resolveRevisionContext(
        array $query,
        ?callable $organizationScopeResolver = null,
        ?callable $revisionReader = null
    ): array {
        $requested = [];
        foreach (['organization_id', 'mold_id', 'mold_revision_id'] as $field) {
            if (array_key_exists($field, $query)) {
                $requested[$field] = $query[$field];
            }
        }
        if ($requested === []) {
            return array_key_exists(self::REVISION_INTENT_PARAM, $query)
                ? ['revision' => null, 'mismatch' => true]
                : ['revision' => null, 'mismatch' => false];
        }

        $organizationId = self::positiveInt($requested['organization_id'] ?? null);
        $moldId = self::positiveInt($requested['mold_id'] ?? null);
        $revisionId = self::positiveInt($requested['mold_revision_id'] ?? null);
        if ($organizationId === null || $moldId === null || $revisionId === null) {
            return ['revision' => null, 'mismatch' => true];
        }

        $requestedProductId = self::positiveInt($query['product_id'] ?? null);
        if (array_key_exists('product_id', $query) && $requestedProductId === null) {
            return ['revision' => null, 'mismatch' => true];
        }

        $scopeResolver = $organizationScopeResolver
            ?? static fn (int $requestedOrganizationId): array => ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): ?array => Auth::user()
            );
        $scope = $scopeResolver($organizationId);
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof OrganizationMembershipContext
            || $context->organizationId() !== $organizationId) {
            return ['revision' => null, 'mismatch' => true];
        }

        $readRevision = $revisionReader
            ?? static fn (int $requestedRevisionId, int $requestedMoldId, OrganizationMembershipContext $membership): ?array => MoldRevisionReadService::findByRevisionId($requestedRevisionId, $requestedMoldId, $membership);
        $revision = $readRevision($revisionId, $moldId, $context);

        if (!is_array($revision)
            || strtolower(trim((string)($revision['status'] ?? ''))) !== 'released'
            || trim((string)($revision['released_at'] ?? '')) === ''
            || (int)($revision['released_by_user_id'] ?? 0) <= 0
            || (int)($revision['revision_id'] ?? 0) !== $revisionId
            || (int)($revision['mold_id'] ?? 0) !== $moldId
            || (int)($revision['organization_id'] ?? 0) !== $organizationId
            || (int)($revision['product_id'] ?? 0) <= 0) {
            return ['revision' => null, 'mismatch' => true];
        }

        if ($requestedProductId !== null && (int)$revision['product_id'] !== $requestedProductId) {
            return ['revision' => null, 'mismatch' => true];
        }

        return ['revision' => $revision, 'mismatch' => false];
    }

    /**
     * Keep stale revision identities out of the rendered form. A resolved
     * context is authoritative; otherwise identity keys from an earlier
     * submission are discarded.
     *
     * @param array<string,mixed> $old
     * @param array{revision:?array<string,mixed>,mismatch:bool} $revisionContext
     * @return array<string,mixed>
     */
    private static function reconcileRevisionOldValues(array $old, array $revisionContext): array
    {
        $revision = $revisionContext['revision'] ?? null;
        if ($old !== [] && !self::oldPrefillMatchesContext($old, $revision)) {
            $old = [];
        }
        if (is_array($revision)) {
            $old['organization_id'] = (int)($revision['organization_id'] ?? 0);
            $old['mold_id'] = (int)($revision['mold_id'] ?? 0);
            $old['mold_revision_id'] = (int)($revision['revision_id'] ?? 0);
            $old['product_id'] = (int)($revision['product_id'] ?? 0);
            return $old;
        }
        unset($old['organization_id'], $old['mold_id'], $old['mold_revision_id']);
        return $old;
    }

    /**
     * Session prefill is reused only for the same revision context. Ordinary
     * submissions use the all-zero context, so switching between pinned and
     * ordinary creation (or between revisions) clears incompatible values.
     *
     * @param array<string,mixed> $old
     * @param mixed $revision Resolved revision row, or null.
     */
    private static function oldPrefillMatchesContext(array $old, mixed $revision): bool
    {
        $hasIdentity = false;
        foreach (['organization_id', 'mold_id', 'mold_revision_id'] as $field) {
            if (array_key_exists($field, $old)) {
                $hasIdentity = true;
                break;
            }
        }
        if (!$hasIdentity) {
            if (self::hasRevisionIdentityInput($old)) {
                return false;
            }
            return !is_array($revision);
        }
        if (!is_array($revision)) {
            return false;
        }

        $previous = [
            self::positiveInt($old['organization_id'] ?? null),
            self::positiveInt($old['mold_id'] ?? null),
            self::positiveInt($old['mold_revision_id'] ?? null),
            self::positiveInt($old['product_id'] ?? null),
        ];
        $current = [
            (int)($revision['organization_id'] ?? 0),
            (int)($revision['mold_id'] ?? 0),
            (int)($revision['revision_id'] ?? 0),
            (int)($revision['product_id'] ?? 0),
        ];
        return $previous === $current;
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function hasRevisionIdentityInput(array $data): bool
    {
        foreach (['organization_id', 'mold_id', 'mold_revision_id', 'ipm_assumptions'] as $field) {
            if (array_key_exists($field, $data)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function revisionAddUrl(array $data): string
    {
        $query = [];
        $identityPresent = false;
        foreach (['organization_id', 'mold_id', 'mold_revision_id', 'product_id'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            if ($field !== 'product_id') {
                $identityPresent = true;
            }
            $raw = $data[$field];
            $query[$field] = is_scalar($raw) ? (string)$raw : '0';
        }
        if (!$identityPresent && self::hasRevisionIdentityInput($data)) {
            $query[self::REVISION_INTENT_PARAM] = '1';
        }
        $base = '/apps/manufacturing/production-plans/add';
        return $query === [] ? $base : $base . '?' . http_build_query($query);
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function validationFailureUrl(array $data): string
    {
        return self::hasRevisionIdentityInput($data)
            ? self::revisionAddUrl($data)
            : '/apps/manufacturing/production-plans/add';
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function requiredPlanFieldsValid(array $data): bool
    {
        return (string)($data['plan_date'] ?? '') !== ''
            && (self::resolvedProductionIsThirdParty($data) || (int)($data['machine_id'] ?? 0) > 0)
            && self::positiveInt($data['product_id'] ?? null) !== null
            && (float)($data['planned_qty'] ?? 0) > 0;
    }

    private static function positiveInt(mixed $value): ?int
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

    private static function sanitize(array $input): array
    {
        // A revision-admitted submission keeps its raw Product identity so the
        // admission service validates it before any coercion. Ordinary plans
        // retain the existing integer normalization.
        $hasRevisionInput = false;
        foreach (['organization_id', 'mold_revision_id', 'mold_id', 'ipm_assumptions'] as $revisionField) {
            if (array_key_exists($revisionField, $input)) {
                $hasRevisionInput = true;
                break;
            }
        }

        $data = [
            'plan_date' => trim((string)($input['plan_date'] ?? '')),
            'machine_id' => (int)($input['machine_id'] ?? 0),
            'product_id' => $hasRevisionInput ? ($input['product_id'] ?? 0) : (int)($input['product_id'] ?? 0),
            'planned_qty' => (float)($input['planned_qty'] ?? 0),
            'sequence_no' => (int)($input['sequence_no'] ?? 1),
            'runtime' => $input['runtime'] === '' ? null : (float)$input['runtime'],
            'status' => trim((string)($input['status'] ?? 'Planned')),
            'plan_type' => trim((string)($input['plan_type'] ?? 'Manual')),
            'reference_doctype' => trim((string)($input['reference_doctype'] ?? '')),
            'reference_name' => trim((string)($input['reference_name'] ?? '')),
            'coverage_pct' => (float)($input['coverage_pct'] ?? 0),
            'shortage_qty' => (float)($input['shortage_qty'] ?? 0),
            'auto_created' => (int)((string)($input['auto_created'] ?? '0') === '1' ? 1 : 0),
            'notes' => trim((string)($input['notes'] ?? '')),
            'added_by' => trim((string)($input['added_by'] ?? '')),
            'production_by' => in_array(strtolower(trim((string)($input['production_by'] ?? ''))), ['in_house', 'third_party'], true) ? strtolower(trim((string)$input['production_by'])) : '',
            'processing_by' => in_array(strtolower(trim((string)($input['processing_by'] ?? ''))), ['in_house', 'third_party'], true) ? strtolower(trim((string)$input['processing_by'])) : '',
            'dispatch_by' => in_array(strtolower(trim((string)($input['dispatch_by'] ?? ''))), ['in_house', 'third_party'], true) ? strtolower(trim((string)$input['dispatch_by'])) : '',
        ];

        // IPM-036 is explicitly opt-in. Do not synthesize these keys for
        // ordinary legacy plans; their presence is the admission signal.
        foreach (['organization_id', 'mold_revision_id', 'mold_id'] as $field) {
            if (array_key_exists($field, $input)) {
                $data[$field] = $input[$field];
            }
        }
        if (array_key_exists('ipm_assumptions', $input)) {
            $data['ipm_assumptions'] = $input['ipm_assumptions'];
        }

        return $data;
    }

    /**
     * Resolve record admission for one persisted plan row
     * (OH-MFG-RECORD-AUTH-01). Membership is resolved only for owned plans,
     * from the persisted organization identity through the existing
     * Products-owned scope; request input is never trusted as ownership
     * proof. Returns the admission service verdict.
     *
     * @param array<string,mixed> $plan
     */
    private static function admitPlanRecord(
        array $plan,
        string $purpose,
        bool $supervisoryEligible = false,
        mixed $requestedOrganizationId = null,
        bool $hasRequestedOrganizationId = false
    ): string {
        $persistedOrganizationId = $plan['organization_id'] ?? null;
        $isMember = false;
        if (ProductionPlanRecordAdmissionService::classifyPersistedOrganization($persistedOrganizationId)
            === ProductionPlanRecordAdmissionService::CLASS_OWNED) {
            $organizationId = ProductionPlanRecordAdmissionService::persistedOrganizationId($persistedOrganizationId);
            $organization = ProductOrganizationScope::resolve(
                $organizationId,
                static fn (): ?array => Auth::user()
            );
            $context = $organization['context'] ?? null;
            $isMember = ($organization['allowed'] ?? false) === true
                && $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
                && $context->organizationId() === $organizationId;
        }

        return ProductionPlanRecordAdmissionService::decide(
            $persistedOrganizationId,
            $isMember,
            $supervisoryEligible,
            $purpose,
            $requestedOrganizationId,
            $hasRequestedOrganizationId
        );
    }

    private static function canEditPlan(?array $user): bool
    {
        return WorkflowPolicy::roleSlug($user) === 'admin';
    }

    private static function canEditAddedBy(?array $user): bool
    {
        $role = WorkflowPolicy::roleSlug($user);
        return in_array($role, ['admin', 'planning_leader', 'machine_leader', 'production_leader', 'editor'], true);
    }

    private static function defaultAddedBy(?array $user): string
    {
        $email = trim((string)($user['email'] ?? ''));
        if ($email !== '') {
            return $email;
        }
        return 'System';
    }

    private static function normalizeAddedBy(string $value, ?array $user): string
    {
        $value = trim($value);
        if ($value === '') {
            $value = self::defaultAddedBy($user);
        }

        if (strlen($value) > 190) {
            $value = substr($value, 0, 190);
        }

        return $value;
    }

    private static function ensureAddedByColumn(): void
    {
        try {
            if (!self::tableExists('production_plans')) {
                return;
            }

            $cols = DB::fetchAll('SHOW COLUMNS FROM production_plans');
            foreach ($cols as $col) {
                if (strtolower((string)($col['Field'] ?? '')) === 'added_by') {
                    return;
                }
            }

            DB::query('ALTER TABLE production_plans ADD COLUMN added_by VARCHAR(190) NULL AFTER notes');
        } catch (\Throwable $e) {
            // Keep page functional even when schema migration is blocked.
        }
    }

    private static function resolveDraftMachineId(int $productId): int
    {
        if ($productId <= 0) {
            return 0;
        }

        if (self::tableExists('part_machine_map')) {
            $mapped = DB::fetchOne(
                'SELECT pm.machine_id
                 FROM part_machine_map pm
                 INNER JOIN machines m ON m.id = pm.machine_id
                 WHERE pm.product_id = ? AND pm.is_active = 1 AND COALESCE(m.is_active, 1) = 1
                 ORDER BY pm.updated_at DESC, pm.id DESC
                 LIMIT 1',
                [$productId]
            );
            if ($mapped) {
                return (int)($mapped['machine_id'] ?? 0);
            }
        }

        if (self::tableExists('production_plans')) {
            $recentPlan = DB::fetchOne(
                'SELECT machine_id FROM production_plans WHERE product_id = ? ORDER BY plan_date DESC, id DESC LIMIT 1',
                [$productId]
            );
            if ($recentPlan) {
                return (int)($recentPlan['machine_id'] ?? 0);
            }
        }

        if (self::tableExists('production_entries')) {
            $recentEntry = DB::fetchOne(
                'SELECT machine_id FROM production_entries WHERE product_id = ? ORDER BY production_date DESC, id DESC LIMIT 1',
                [$productId]
            );
            if ($recentEntry) {
                return (int)($recentEntry['machine_id'] ?? 0);
            }
        }

        $fallback = DB::fetchOne('SELECT id FROM machines WHERE COALESCE(is_active, 1) = 1 ORDER BY machine_no ASC, id ASC LIMIT 1');
        return (int)($fallback['id'] ?? 0);
    }

    private static function normalizeDraftDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return date('Y-m-d');
        }

        // An omitted date keeps the established today default; a supplied
        // malformed date is rejected instead of silently becoming today.
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            throw new \RuntimeException((string)t('module.production_plans.draft_date_invalid'));
        }

        return $value;
    }

    public static function resolveCoverageDraftMachineId(int $productId): int
    {
        return self::resolveDraftMachineId($productId);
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

    private static function tableExists(string $tableName): bool
    {
        return DB::fetchOne("SHOW TABLES LIKE '" . DB::conn()->real_escape_string($tableName) . "'") !== null;
    }


    /**
     * Non-blocking material advisory suffix for plan-creation flashes
     * (Pass 378). Empty when the preview is unavailable or clean; never
     * throws and never alters the plan outcome.
     */
    private static function materialAdvisoryMessage(int $productId, float $plannedQty, string $planDate): string
    {
        try {
            $preview = \Plugins\MaterialManagement\Services\MaterialManagementService::productionPlanMaterialPreview($productId, $plannedQty, $planDate);
        } catch (\Throwable) {
            return '';
        }
        if (($preview['available'] ?? false) !== true || ((int)($preview['shortage_count'] ?? 0) === 0 && (int)($preview['storage_risk_count'] ?? 0) === 0)) {
            return '';
        }
        $parts = ['Material advisory (non-blocking):'];
        $shown = 0;
        foreach ((array)($preview['rows'] ?? []) as $row) {
            if (!is_array($row) || empty($row['has_shortage']) || $shown >= 3) {
                continue;
            }
            $name = trim((string)($row['material_name'] ?? $row['material_number'] ?? ''));
            if ($name !== '') {
                $parts[] = $name . ' short by ' . number_format((float)($row['shortage_qty'] ?? 0), 2) . ';';
                $shown++;
            }
        }
        if ((int)($preview['storage_risk_count'] ?? 0) > 0) {
            $parts[] = (int)$preview['storage_risk_count'] . ' material(s) over storage capacity';
        }
        return ' ' . implode(' ', $parts);
    }


    /**
     * Whether the stage-sourcing columns exist on production_plans
     * (Pass 380 migration 006). Cached per request; absent columns mean
     * sourced values are validated/advised but not persisted.
     */
    private static function stageSourcingColumnsExist(): bool
    {
        static $exists = null;
        if ($exists === null) {
            try {
                $exists = DB::fetchOne("SHOW COLUMNS FROM production_plans LIKE 'production_by'") !== null;
            } catch (\Throwable) {
                $exists = false;
            }
        }
        return $exists;
    }

    /**
     * Resolved production owner is third-party: explicit plan value wins,
     * then the existing row (update path), then the product supply_mode.
     */
    private static function resolvedProductionIsThirdParty(array $data, ?array $existing = null): bool
    {
        $by = trim((string)($data['production_by'] ?? ''));
        if ($by === '' && is_array($existing)) {
            $by = trim((string)($existing['production_by'] ?? ''));
        }
        if ($by === 'third_party') {
            return true;
        }
        if ($by === 'in_house') {
            return false;
        }
        $productId = (int)($data['product_id'] ?? ($existing['product_id'] ?? 0));
        return $productId > 0
            && ProductionPlanRecordAdmissionService::productSupplyMode($productId) === 'third_party';
    }

    /**
     * Resolved stage summary suffix for creation flashes (Pass 380).
     * Empty when the caller supplied no explicit stage sourcing; never
     * throws and never blocks the plan outcome.
     */
    private static function planStageSummaryMessage(array $data): string
    {
        if (($data['production_by'] ?? '') === '' && ($data['processing_by'] ?? '') === '' && ($data['dispatch_by'] ?? '') === '') {
            return '';
        }
        $productId = (int)($data['product_id'] ?? 0);
        if ($productId <= 0) {
            return '';
        }
        try {
            $product = DB::fetchOne('SELECT * FROM products WHERE id = ? LIMIT 1', [$productId]);
            if (!is_array($product)) {
                return '';
            }
            $resolved = \Plugins\Products\Services\PartExecutionRouteResolver::resolvePlanRoute($product, $data);
            return ' ' . \Plugins\Products\Services\PartExecutionRouteResolver::planStageSummary($resolved);
        } catch (\Throwable) {
            return '';
        }
    }

    private static function flash(string $key, string $msg): void
    {
        $_SESSION['production_plans_flash_' . $key] = $msg;
    }

    private static function pullFlash(string $key): string
    {
        $k = 'production_plans_flash_' . $key;
        $v = (string)($_SESSION[$k] ?? '');
        unset($_SESSION[$k]);
        return $v;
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

    /**
     * Screen schedule report (OH-MFG-PLAN-REPORT-01), sharing the print
     * report definition. The module report route enforces the declared
     * report permission before calling this handler; organization admission
     * here precedes any operational retrieval. On context-free entry the
     * eligible organization choices are enumerated through the existing
     * membership seam so no selection needs to be fabricated.
     *
     * @param array<string,mixed>|null $report
     */
    public static function scheduleReport(View $view, ?array $report = null, bool $fragment = false): void
    {
        $admission = self::resolveScheduleAdmission();
        [$startDate, $endDate] = ProductionPlanScheduleReportService::windowBounds();
        $data = [
            'report' => $report,
            'fragment' => $fragment,
            'selection_state' => $admission['state'],
            'organization_id' => $admission['organization_id'],
            'eligible_organization_options' => $admission['options'],
            'evidence_unavailable' => false,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_rows' => null,
            'groups' => null,
        ];

        if ($admission['context'] !== null) {
            try {
                $schedule = self::nextTwoWeeksReportData($admission['context']->organizationId());
                $data['start_date'] = $schedule['start_date'];
                $data['end_date'] = $schedule['end_date'];
                $data['total_rows'] = $schedule['total_rows'];
                $data['groups'] = $schedule['groups'];
            } catch (\Throwable) {
                $data['evidence_unavailable'] = true;
            }
        }

        $view->render('ProductionPlans::report.php', $data);
    }

    /**
     * Real CSV download of the complete admitted schedule window. Headers
     * are sent only after rows are retrieved, so unavailable evidence can
     * never contaminate the CSV response.
     */
    public static function scheduleExport(): void
    {
        $admission = self::resolveScheduleAdmission();
        $context = $admission['context'];
        if ($context === null) {
            http_response_code(403);
            echo t(match ($admission['state']) {
                'invalid' => 'manufacturing.organization_selection_invalid',
                'denied' => 'manufacturing.production_plan_access_denied',
                default => 'production_plans.schedule_organization_required',
            });
            return;
        }

        $organizationId = $context->organizationId();
        try {
            $schedule = self::nextTwoWeeksReportData($organizationId);
        } catch (\Throwable) {
            http_response_code(503);
            echo t('production_plans.schedule_evidence_unavailable');
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="production-plan-schedule-org-' . $organizationId . '.csv"');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fputcsv($out, ProductionPlanScheduleReportService::csvHeaders(), ',', '"', '');
        foreach (ProductionPlanScheduleReportService::flattenGroups($schedule['groups']) as $row) {
            fputcsv($out, ProductionPlanScheduleReportService::csvRow($row, $organizationId), ',', '"', '');
        }
        fclose($out);
    }

    /**
     * Resolve schedule admission through the existing selection parser and
     * membership authority. Eligible options are enumerated only for users
     * already proven eligible for those organizations; admission itself is
     * always re-resolved from the submitted selection.
     *
     * @return array{state:string,organization_id:int,context:?object,options:array<int,string>}
     */
    private static function resolveScheduleAdmission(): array
    {
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null
        );
        $selectedOrganizationId = OrganizationSelectionInput::selectedId($organizationInput);
        if ($selectedOrganizationId === null) {
            $state = OrganizationSelectionInput::isInvalid($organizationInput) ? 'invalid' : 'required';
            $options = [];
            if ($state === 'required') {
                $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
                if ($memberships['state'] === 'ok') {
                    $options = self::scheduleOrganizationOptions($memberships['ids']);
                }
            }

            return [
                'state' => $state,
                'organization_id' => 0,
                'context' => null,
                'options' => $options,
            ];
        }

        $scope = ProductOrganizationScope::resolve($selectedOrganizationId);
        $eligible = array_values(array_map(
            'intval',
            (array)($scope['eligible_organization_ids'] ?? [])
        ));
        $context = $scope['context'] ?? null;
        $allowed = ($scope['allowed'] ?? false) === true
            && $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            && $context->organizationId() === $selectedOrganizationId;

        return [
            'state' => $allowed ? 'ready' : 'denied',
            'organization_id' => $selectedOrganizationId,
            'context' => $allowed ? $context : null,
            'options' => self::scheduleOrganizationOptions($eligible),
        ];
    }

    /**
     * Display names for already-eligible organizations via the established
     * Platform organization mechanism. Falls back to `#id` when a name is
     * unavailable; names are never resolved for non-eligible ids.
     *
     * @param array<int,int> $organizationIds
     * @return array<int,string>
     */
    private static function scheduleOrganizationOptions(array $organizationIds): array
    {
        $options = [];
        foreach ($organizationIds as $organizationId) {
            $organizationId = (int)$organizationId;
            if ($organizationId <= 0) {
                continue;
            }
            $name = '';
            try {
                $company = OrganizationService::companyById($organizationId);
                $name = trim((string)($company['company_name'] ?? ''));
            } catch (\Throwable) {
                $name = '';
            }
            $options[$organizationId] = $name !== '' ? $name : '#' . $organizationId;
        }

        return $options;
    }

    public static function printPdf(int $id, bool $download): void
    {
        if ($id <= 0) {
            self::flash('err', 'Invalid production plan id.');
            header('Location: /production-plans');
            exit;
        }

        $row = DB::fetchOne(
            'SELECT pp.*, m.machine_no, m.machine_name, p.parts_name, p.parts_number FROM production_plans pp LEFT JOIN machines m ON m.id = pp.machine_id LEFT JOIN products p ON p.id = pp.product_id WHERE pp.id=? LIMIT 1',
            [$id]
        );

        if (!$row) {
            self::flash('err', 'Production plan not found.');
            header('Location: /production-plans');
            exit;
        }

        // OH-MFG-RECORD-AUTH-01: admission precedes PDF generation.
        if (!ProductionPlanRecordAdmissionService::isAdmitted(
            self::admitPlanRecord($row, ProductionPlanRecordAdmissionService::PURPOSE_PRINT)
        )) {
            self::flash('err', t('manufacturing.production_plan_access_denied'));
            header('Location: /production-plans');
            exit;
        }

        if (!self::pdfService()->isReady()) {
            self::flash('err', 'PDF rendering is not available.');
            header('Location: /production-plans/edit?id=' . (int)$id);
            exit;
        }

        $html = self::renderPdfTemplate('manufacturing::production_plans/pdf_production_plan.php', ['row' => $row]);
        $pdfBinary = self::pdfService()->outputFromHtml($html, [
            'defaultFont' => 'DejaVu Sans',
            'isPhpEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'paper' => 'A4',
            'orientation' => 'portrait',
        ]);

        $filename = 'production-plan-' . (int)$row['id'] . '-' . date('Ymd-His') . '.pdf';
        self::pdfService()->stream($pdfBinary, $filename, $download);
    }

    public static function printNextTwoWeeks(View $view): void
    {
        WorkflowGovernance::ensureSchema();
        self::ensureAddedByColumn();

        $admission = self::resolveScheduleAdmission();
        [$startDate, $endDate] = ProductionPlanScheduleReportService::windowBounds();
        $data = [
            'pageTitle' => 'Production Plans Print',
            'selection_state' => $admission['state'],
            'organization_id' => $admission['organization_id'],
            'eligible_organization_options' => $admission['options'],
            'evidence_unavailable' => false,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_rows' => null,
            'groups' => null,
        ];

        if ($admission['context'] !== null) {
            try {
                $report = self::nextTwoWeeksReportData($admission['context']->organizationId());
                $data['start_date'] = $report['start_date'];
                $data['end_date'] = $report['end_date'];
                $data['total_rows'] = $report['total_rows'];
                $data['groups'] = $report['groups'];
            } catch (\Throwable) {
                $data['evidence_unavailable'] = true;
            }
        }

        $view->render('manufacturing::production_plans/print_next_two_weeks.php', $data);
    }

    public static function printNextTwoWeeksPdf(): void
    {
        WorkflowGovernance::ensureSchema();
        self::ensureAddedByColumn();

        // OH-MFG-PLAN-REPORT-01: admission precedes any PDF generation.
        $admission = self::resolveScheduleAdmission();
        $organizationId = $admission['organization_id'];
        $printTarget = '/production-plans/print-next-two-weeks'
            . ($organizationId > 0 ? '?organization_id=' . $organizationId : '');
        if ($admission['context'] === null) {
            self::flash('err', t(match ($admission['state']) {
                'invalid' => 'manufacturing.organization_selection_invalid',
                'denied' => 'manufacturing.production_plan_access_denied',
                default => 'production_plans.schedule_organization_required',
            }));
            header('Location: ' . $printTarget);
            exit;
        }

        if (!self::pdfService()->isReady()) {
            self::flash('err', 'PDF rendering is not available.');
            header('Location: ' . $printTarget);
            exit;
        }

        try {
            $report = self::nextTwoWeeksReportData($organizationId);
        } catch (\Throwable) {
            self::flash('err', t('production_plans.schedule_evidence_unavailable'));
            header('Location: ' . $printTarget);
            exit;
        }
        $html = self::renderPdfTemplate('manufacturing::production_plans/pdf_next_two_weeks.php', [
            'start_date' => $report['start_date'],
            'end_date' => $report['end_date'],
            'total_rows' => $report['total_rows'],
            'groups' => $report['groups'],
            'organization_id' => $organizationId,
            'organization_name' => $admission['options'][$organizationId] ?? ('#' . $organizationId),
        ]);

        $pdfBinary = self::pdfService()->outputFromHtml($html, [
            'defaultFont' => 'DejaVu Sans',
            'isPhpEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'paper' => 'A4',
            'orientation' => 'landscape',
        ]);

        $filename = 'production-plan-schedule-org-' . $organizationId . '-' . date('Ymd-His') . '.pdf';
        self::pdfService()->stream($pdfBinary, $filename, false);
    }

    /**
     * @return array{start_date:string,end_date:string,total_rows:int,groups:array<int,array<string,mixed>>}
     */
    private static function nextTwoWeeksReportData(int $organizationId): array
    {
        return ProductionPlanScheduleReportService::reportData($organizationId);
    }

    private static function pdfService(): PdfService
    {
        static $service = null;
        if ($service === null) {
            $service = new PdfService();
        }
        return $service;
    }

    private static function renderPdfTemplate(string $viewKey, array $data): string
    {
        ob_start();
        extract($data);
        [$namespace, $viewFile] = array_pad(explode('::', $viewKey, 2), 2, '');
        include(rtrim(PackageManager::pluginSourcePath($namespace), '/') . '/Views/' . $viewFile);
        return ob_get_clean();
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
            'plan_date',
            'machine_id',
            'product_id',
            'planned_qty',
            'sequence_no',
            'runtime',
            'status',
            'plan_type',
            'reference_doctype',
            'reference_name',
            'coverage_pct',
            'shortage_qty',
            'auto_created',
            'notes',
            'added_by',
            'approval_status',
            'workflow_state',
        ];
    }
}
