<?php
declare(strict_types=1);

namespace Apps\Shell\Composers;

use App\Core\Auth;
use App\Core\DB;
use Apps\Manufacturing\Services\WorkEntryOwnershipContributionService;
use Apps\Manufacturing\Services\ProductionOperationService;
use Apps\Shell\Services\OperatorLayerSidebarService;
use Apps\Shell\Services\ThemePreferenceService;
use Plugins\ProductionEntries\Services\ProductionEntryAuthority;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';

/**
 * WorkEntryComposer
 *
 * Role-aware universal work entry form for the operator layer (/u/{username}/work-entry).
 * Covers Manufacturing actions: Add, Update, Approval, Receive, Report.
 * Each action shows only the sub-types permitted for the current dashboard_type (role).
 */
final class WorkEntryComposer
{
    private string $username;
    private array $context;
    private string $role;
    /** @var array<string,string> */
    private array $oldInput = [];
    private int $fieldIdCounter = 0;

    // role → [ action → [allowed sub-types] ]
    private const ROLE_ACTION_TYPES = [
        'operator' => [
            'add'    => ['production_entry', 'material_consumption', 'attendance_entry', 'timecard_entry'],
            'report' => ['defect', 'waste', 'machine_issue', 'delay', 'leave_request'],
        ],
        'production_leader' => [
            'add'      => ['production_entry', 'material_consumption', 'attendance_entry', 'timecard_entry'],
            'update'   => ['production_entry'],
            // Production plan approval/status governed only via workflow
            // approval routes; Work Entry has no direct approval authority.
            'report'   => ['defect', 'waste', 'machine_issue', 'delay', 'leave_request'],
        ],
        'assembly_leader' => [
            'add'      => ['production_entry', 'material_consumption', 'attendance_entry', 'timecard_entry'],
            'report'   => ['defect', 'waste', 'machine_issue', 'leave_request'],
        ],
        'qc_leader' => [
            'add'      => ['attendance_entry', 'timecard_entry'],
            'update'   => ['production_entry'],
            // QC approval is governed only via the confined production
            // workflow (/u/production/qc/approval-action); Work Entry has
            // no approval authority over qc_entries.
            'report'   => ['defect', 'waste', 'machine_issue', 'leave_request'],
        ],
        'dispatch_leader' => [
            'add'      => ['attendance_entry', 'timecard_entry'],
            'receive'  => ['material'],
            'report'   => ['delay', 'machine_issue', 'leave_request'],
        ],
        'ops' => [
            'add'      => ['production_entry', 'material_consumption', 'attendance_entry', 'timecard_entry'],
            'update'   => ['production_entry', 'order_status', 'dispatch_status'],
            'receive'  => ['material'],
            'report'   => ['defect', 'waste', 'machine_issue', 'delay', 'leave_request'],
        ],
        'platform_admin' => [
            'add'      => ['production_entry', 'material_consumption', 'attendance_entry', 'timecard_entry'],
            'update'   => ['production_entry', 'order_status', 'dispatch_status'],
            'receive'  => ['material'],
            'report'   => ['defect', 'waste', 'machine_issue', 'delay', 'leave_request'],
        ],
    ];

    // Non-manufacturing type ownership for runtime filtering.
    private const TYPE_OWNERSHIP = [
        'attendance_entry' => ['app' => 'sbaio', 'modules' => ['attendance']],
        'timecard_entry' => ['app' => 'sbaio', 'modules' => ['timecards']],
        'leave_request' => ['app' => 'sbaio', 'modules' => ['leave']],
    ];

    private const ACTION_LABELS = [
        'add'      => 'Add',
        'update'   => 'Update',
        'receive'  => 'Receive',
        'report'   => 'Report',
    ];

    private const TYPE_LABELS = [
        'production_entry'    => 'Production Entry',
        'material_consumption' => 'Material Consumption',
        'production_entry_u'  => 'Production Entry',
        'order_status'        => 'Order Status',
        'dispatch_status'     => 'Dispatch Status',
        'material'            => 'Material',
        'defect'              => 'Defect / Quality',
        'waste'               => 'Waste',
        'machine_issue'       => 'Machine Issue',
        'delay'               => 'Delay',
        'attendance_entry'    => 'Attendance Entry',
        'timecard_entry'      => 'Timecard Entry',
        'leave_request'       => 'Leave Request',
    ];

    private const ACTION_DESCRIPTIONS = [
        'add'      => 'Create a new operational entry from today\'s shop-floor work.',
        'update'   => 'Modify status or details for existing records that are still in progress.',
        'receive'  => 'Capture inbound material receipt to keep stock and planning accurate.',
        'report'   => 'Log operational incidents so follow-up and root cause actions can start fast.',
    ];

    private const TYPE_DESCRIPTIONS = [
        'production_entry'     => 'Record production output and rejection quantities for a machine shift.',
        'material_consumption' => 'Record consumed material quantity from shop-floor usage.',
        'order_status'         => 'Update daily order execution status.',
        'dispatch_status'      => 'Update dispatch workflow status for a dispatch entry.',
        'material'             => 'Receive incoming material and update inventory ledger.',
        'defect'               => 'Report defects with severity and checked quantity context.',
        'waste'                => 'Report scrap or waste quantity with reason coding.',
        'machine_issue'        => 'Report machine incidents with urgency for maintenance response.',
        'delay'                => 'Report delays with expected resolution tracking.',
        'attendance_entry'     => 'Capture attendance updates for office and support operations.',
        'timecard_entry'       => 'Capture worked hours for payroll and utilization traceability.',
        'leave_request'        => 'Log leave requests and context for HR follow-up.',
    ];

    private const TYPE_IMPACTS = [
        'production_entry'     => 'Impacts production performance, yield, and downstream planning visibility.',
        'material_consumption' => 'Impacts inventory availability and material coverage projections.',
        'order_status'         => 'Impacts daily order closure and operation monitoring.',
        'dispatch_status'      => 'Impacts shipping workflow and execution SLA tracking.',
        'material'             => 'Impacts on-hand stock and material readiness for execution.',
        'defect'               => 'Impacts quality visibility and corrective action prioritization.',
        'waste'                => 'Impacts waste analytics and process improvement actions.',
        'machine_issue'        => 'Impacts machine availability and production continuity.',
        'delay'                => 'Impacts SLA confidence and escalation planning.',
        'attendance_entry'     => 'Impacts attendance visibility and daily workforce readiness.',
        'timecard_entry'       => 'Impacts payroll preparation and time utilization tracking.',
        'leave_request'        => 'Impacts team capacity planning and schedule coverage.',
    ];

    private function tr(string $key, string $fallback, array $params = []): string
    {
        if (function_exists('t')) {
            $translated = (string)t($key, $params);
            if ($translated !== '' && $translated !== $key) {
                return $translated;
            }
        }
        if ($params === []) {
            return $fallback;
        }
        $replace = [];
        foreach ($params as $paramKey => $paramValue) {
            $replace['{' . $paramKey . '}'] = (string)$paramValue;
        }
        return strtr($fallback, $replace);
    }

    private function actionLabel(string $action): string
    {
        return $this->tr('work_entry.action.' . $action, self::ACTION_LABELS[$action] ?? ucfirst($action));
    }

    private function typeLabel(string $type): string
    {
        return $this->tr('work_entry.type.' . $type, self::TYPE_LABELS[$type] ?? ucwords(str_replace('_', ' ', $type)));
    }

    private function actionDescription(string $action): string
    {
        return $this->tr('work_entry.action_desc.' . $action, self::ACTION_DESCRIPTIONS[$action] ?? '');
    }

    private function typeDescription(string $type): string
    {
        return $this->tr('work_entry.type_desc.' . $type, self::TYPE_DESCRIPTIONS[$type] ?? '');
    }

    private function typeImpact(string $type): string
    {
        return $this->tr('work_entry.type_impact.' . $type, self::TYPE_IMPACTS[$type] ?? '');
    }

    public function __construct(string $username, array $context)
    {
        $this->username = $username;
        $this->context  = $context;
        $this->role     = strtolower(trim((string)($context['dashboard_type'] ?? 'operator')));
    }

    private function allowedActions(): array
    {
        $base = self::ROLE_ACTION_TYPES[$this->role] ?? self::ROLE_ACTION_TYPES['operator'];
        $filtered = [];
        foreach ($base as $action => $types) {
            $eligible = array_values(array_filter($types, fn (string $type): bool => $this->isTypeEligibleForContext($type)));
            if ($eligible !== []) {
                $filtered[$action] = $eligible;
            }
        }
        if ($filtered !== []) {
            return $filtered;
        }
        return [
            'report' => ['leave_request'],
        ];
    }

    private function isTypeEligibleForContext(string $type): bool
    {
        $typeOwnership = $this->typeOwnershipMap();
        $owner = $typeOwnership[$type] ?? null;
        if (!is_array($owner)) {
            return true;
        }
        $assignedApps = array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            (array)($this->context['active_assigned_apps'] ?? $this->context['assigned_apps'] ?? [])
        );
        $app = strtolower(trim((string)($owner['app'] ?? '')));
        if ($app !== '' && !in_array($app, $assignedApps, true)) {
            return false;
        }

        if ($app === 'sbaio') {
            return true;
        }

        $modules = array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            (array)($owner['modules'] ?? [])
        );
        if ($modules === []) {
            return true;
        }

        $moduleVisibility = array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            (array)($this->context['module_visibility'] ?? [])
        );
        if ($moduleVisibility === []) {
            return true;
        }
        foreach ($modules as $moduleKey) {
            if (in_array($moduleKey, $moduleVisibility, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private function typeOwnershipMap(): array
    {
        $ownership = self::TYPE_OWNERSHIP;
        if (class_exists(WorkEntryOwnershipContributionService::class) && method_exists(WorkEntryOwnershipContributionService::class, 'typeOwnershipMap')) {
            $ownership = array_merge(
                (array)WorkEntryOwnershipContributionService::typeOwnershipMap(),
                $ownership
            );
        }

        return $ownership;
    }

    // ─── Data loaders ────────────────────────────────────────────────────────

    /**
     * Owned-or-legacy admission predicate for the production-entry option
     * lists, mirroring the operator adapters: member organizations plus
     * the legacy NULL-organization lane, intersected with the actor's
     * assignment-scope lists when restricted. Returns null when the
     * assignment scope is explicitly denied (lists fail closed).
     * Record-level creation admission remains authoritative at save.
     *
     * @return array{sql:string,params:array<int,int>}|null
     */
    private function entryOptionScope(string $kind): ?array
    {
        $user = Auth::user();
        $scope = ProductionOperationService::operatorAssignmentScope(is_array($user) ? $user : null);
        if (is_array($scope) && ($scope['denied'] ?? false)) {
            return null;
        }
        $memberOrganizationIds = [];
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
            if (($memberships['state'] ?? '') === 'ok') {
                foreach ((array)($memberships['ids'] ?? []) as $membershipId) {
                    if ((int)$membershipId > 0) {
                        $memberOrganizationIds[] = (int)$membershipId;
                    }
                }
            }
        } catch (\Throwable) {
            $memberOrganizationIds = [];
        }
        $params = [];
        if ($memberOrganizationIds === []) {
            $orgSql = '(organization_id IS NULL)';
        } else {
            $orgSql = '(organization_id IN (' . implode(',', array_fill(0, count($memberOrganizationIds), '?')) . ') OR organization_id IS NULL)';
            $params = $memberOrganizationIds;
        }
        $scopeKey = $kind === 'machine' ? 'machine_ids' : 'part_ids';
        $scopeIds = [];
        if (is_array($scope)) {
            foreach ((array)($scope[$scopeKey] ?? []) as $scopeId) {
                if ((int)$scopeId > 0) {
                    $scopeIds[] = (int)$scopeId;
                }
            }
        }
        $sql = $orgSql;
        if ($scopeIds !== []) {
            $sql .= ' AND id IN (' . implode(',', array_fill(0, count($scopeIds), '?')) . ')';
            $params = array_merge($params, $scopeIds);
        }
        return ['sql' => $sql, 'params' => $params, 'organization_ids' => $memberOrganizationIds, 'scope_ids' => $scopeIds];
    }

    private function loadProducts(): array
    {
        try {
            $scope = $this->entryOptionScope('product');
            if ($scope === null) {
                return [];
            }
            require_once APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';
            return \Apps\Catalog\Services\ProductReadService::optionsForScope(
                (array)($scope['organization_ids'] ?? []),
                (array)($scope['scope_ids'] ?? [])
            );
        } catch (\Throwable) {
            return [];
        }
    }

    private function loadMachines(): array
    {
        try {
            $scope = $this->entryOptionScope('machine');
            if ($scope === null) {
                return [];
            }
            require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';
            return \Apps\Manufacturing\Services\ProductionKpiReadService::machineOptionsForScope(
                (array)($scope['organization_ids'] ?? []),
                (array)($scope['scope_ids'] ?? [])
            );
        } catch (\Throwable) {
            return [];
        }
    }

    private function loadMaterials(): array
    {
        try {
            $servicePath = APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
            if (!is_file($servicePath)) {
                return [];
            }
            require_once $servicePath;
            return \Plugins\MaterialManagement\Services\MaterialManagementService::listMaterialOptions();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Active SBAIO staff options for the explicit staff selection on
     * SBAIO submission forms. Identity is explicit by design: there is
     * no login-user-to-staff inference anywhere in this surface.
     */
    /**
     * @return array{0:int,1:bool} [actorUserId, actorIsPlatformAdmin] for HR submission authorization (Pass 241).
     */
    private function hrActorContext(): array
    {
        try {
            require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';
            $actorUser = \App\Core\Auth::user();
            return [
                is_array($actorUser) ? (int)($actorUser['id'] ?? 0) : 0,
                \Apps\Hr\Services\StaffingAvailabilityReadService::isPlatformAdminUser(is_array($actorUser) ? $actorUser : null),
            ];
        } catch (\Throwable) {
            return [0, false];
        }
    }

    /**
     * Catalog-owned product lookup for save-path admission (Pass 256).
     *
     * @return array<string,mixed>|null
     */
    /**
     * Manufacturing-owned machine lookup for save-path admission (Pass 256).
     *
     * @return array<string,mixed>|null
     */
    private static function manufacturingMachineById(int $machineId): ?array
    {
        require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';
        return \Apps\Manufacturing\Services\ProductionKpiReadService::findMachineById($machineId);
    }

    private static function catalogProductById(int $productId): ?array
    {
        require_once APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';
        return \Apps\Catalog\Services\ProductReadService::findAnyById($productId);
    }

    private function loadActiveStaff(): array
    {
        try {
            $servicePath = APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';
            if (!is_file($servicePath)) {
                return [];
            }
            require_once $servicePath;
            $actorUser = \App\Core\Auth::user();
            if (\Apps\Hr\Services\StaffingAvailabilityReadService::isPlatformAdminUser(is_array($actorUser) ? $actorUser : null)) {
                return \Apps\Hr\Services\StaffingAvailabilityReadService::activeStaffOptions();
            }
            if (!\Apps\Hr\Services\StaffingAvailabilityReadService::staffOrganizationColumnAvailable()) {
                return []; // Pass 241: ordinary users fail closed pre-migration.
            }
            $actorOrganizationIds = \Apps\Hr\Services\StaffingAvailabilityReadService::userOrganizationIds((int)($actorUser['id'] ?? 0));
            return $actorOrganizationIds === []
                ? []
                : \Apps\Hr\Services\StaffingAvailabilityReadService::activeStaffOptionsForOrganizations($actorOrganizationIds);
        } catch (\Throwable) {
            return [];
        }
    }

    private function staffSelectHtml(array $data): string
    {
        $opts = '';
        foreach ($data['staff_options'] ?? [] as $row) {
            $label = trim((string)($row['full_name'] ?? ''));
            $code = trim((string)($row['employee_code'] ?? ''));
            $opts .= '<option value="' . (int)($row['id'] ?? 0) . '">' . htmlspecialchars($label . ($code !== '' ? ' (' . $code . ')' : '')) . '</option>';
        }
        return '<select name="staff_id" required><option value="">-- Select Staff --</option>' . $opts . '</select>';
    }

    private function loadPendingDispatchEntries(): array
    {
        require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';
        return \Apps\Manufacturing\Services\ProductionKpiReadService::pendingDispatchEntries();
    }

    private function loadOpenProductionEntries(): array
    {
        require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';
        return \Apps\Manufacturing\Services\ProductionKpiReadService::openProductionEntries();
    }

    /**
     * Active production plans eligible as delay-report anchors: member
     * organizations (owned-or-legacy) intersected with assignment
     * machine/part scope, terminal plans excluded. Admission is
     * re-established per selected plan at save time.
     */
    private function loadDelayPlans(): array
    {
        try {
            $scopeSql = $this->entryOptionScope('machine');
            if ($scopeSql === null) {
                return [];
            }
            // Qualify the shared unqualified scope columns for this join.
            $scopeSql['sql'] = str_replace(
                ['(organization_id', ' OR organization_id', ' AND id IN'],
                ['(pp.organization_id', ' OR pp.organization_id', ' AND pp.id IN'],
                $scopeSql['sql']
            );
            $user = Auth::user();
            $assignmentScope = ProductionOperationService::operatorAssignmentScope(is_array($user) ? $user : null);
            $partSql = '';
            $partParams = [];
            if (is_array($assignmentScope) && ($assignmentScope['part_ids'] ?? []) !== []) {
                $partIds = array_map('intval', (array)$assignmentScope['part_ids']);
                $partSql = ' AND product_id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')';
                $partParams = $partIds;
            }
            require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';
            return \Apps\Manufacturing\Services\ProductionKpiReadService::delayPlanOptions(
                $scopeSql['sql'],
                $scopeSql['params'],
                $partSql,
                $partParams
            );
        } catch (\Throwable) {
            return [];
        }
    }

    private function loadOpenOrders(): array
    {
        require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';
        return \Apps\Manufacturing\Services\ProductionKpiReadService::openOrders();
    }

    // ─── Render ──────────────────────────────────────────────────────────────

    public static function render(string $username, array $context, array $query = []): void
    {
        $composer = new self($username, $context);
        header('Content-Type: text/html; charset=utf-8');
        echo $composer->buildPage($query);
    }

    public static function renderFragment(string $username, array $context, array $query = []): string
    {
        $composer = new self($username, $context);
        $query['fragment_only'] = '1';
        return $composer->buildPage($query);
    }

    private function buildPage(array $query): string
    {
        $actions = $this->allowedActions();
        $currentAction = trim((string)($query['action'] ?? array_key_first($actions)));
        if (!isset($actions[$currentAction])) {
            $currentAction = (string)array_key_first($actions);
        }
        $currentType = trim((string)($query['type'] ?? ($actions[$currentAction][0] ?? '')));
        if ($currentType === '' || !in_array($currentType, $actions[$currentAction] ?? [], true)) {
            $currentType = (string)($actions[$currentAction][0] ?? '');
        }

        // Load data lazily only for the selected type
        $data = $this->loadPageData($actions);

        $flash = $this->pullFlash();
        $this->pullOldInput($currentAction, $currentType);
        $csrf  = htmlspecialchars(Auth::csrfToken(), ENT_QUOTES);
        $uenc  = rawurlencode($this->username);
        $roleLabel = ucwords(str_replace('_', ' ', $this->role));
        $isFragmentOnly = ((string)($query['fragment_only'] ?? '') === '1');
        $isEmbedded = $isFragmentOnly || ((string)($query['embedded'] ?? '') === '1');
        $homeUrl = '/u/' . $uenc;
        $companyName = trim((string)($this->context['company_name'] ?? 'IPM Local'));
        $sidebarService = new OperatorLayerSidebarService($this->context);
        $rawSidebar = $sidebarService->getContextualSidebar('my-work');
        foreach ($rawSidebar as &$section) {
            if (isset($section['items']) && is_array($section['items'])) {
                $section['items'] = array_values(array_filter(
                    $section['items'],
                    static function (array $item): bool {
                        $route = (string)($item['route'] ?? '');
                        return !str_ends_with($route, '/critical') && !str_ends_with($route, '/recent');
                    }
                ));
            }
        }
        unset($section);
        $sidebar = $sidebarService->formatSidebarItems($rawSidebar, $this->username);
        $pageLanguage = function_exists('current_lang') ? (string)current_lang() : 'en';

        $i18n = [
            'operator_workspace' => $this->tr('operator.surface.operator_workspace', 'Operator Workspace'),
            'workspace' => $this->tr('operator.surface.workspace', 'Workspace'),
            'work_entry' => $this->tr('operator.sidebar.work_entry', 'Work Entry'),
            'dashboard' => $this->tr('operator.sidebar.dashboard', 'Dashboard'),
            'operator_sidebar' => $this->tr('operator.sidebar.aria_label', 'Operator Sidebar'),
            'action' => $this->tr('work_entry.action.label', 'Action'),
            'type' => $this->tr('work_entry.type.label', 'Type'),
            'workflow_guide' => $this->tr('work_entry.workflow.guide', 'Workflow Guide'),
            'step1' => $this->tr('work_entry.workflow.step1', '1. Choose Action'),
            'step2' => $this->tr('work_entry.workflow.step2', '2. Choose Type'),
            'step3' => $this->tr('work_entry.workflow.step3', '3. Fill Required Fields'),
            'step4' => $this->tr('work_entry.workflow.step4', '4. Submit Entry'),
            'selected_action' => $this->tr('work_entry.workflow.selected_action', 'Selected Action'),
            'selected_type' => $this->tr('work_entry.workflow.selected_type', 'Selected Type'),
            'why_it_matters' => $this->tr('work_entry.workflow.why_it_matters', 'Why this matters'),
            'required_hint' => $this->tr('work_entry.workflow.required_hint', 'Fields marked * are required before submit.'),
            'validation_title' => $this->tr('work_entry.validation.title', 'Please complete the required fields:'),
            'confirm_sensitive' => $this->tr('work_entry.validation.confirm_sensitive', 'This action updates operational records. Do you want to continue?'),
            'required_field' => $this->tr('work_entry.validation.required_field', 'Required field'),
            'submitting' => $this->tr('work_entry.submit.submitting', 'Submitting...'),
            'submit' => $this->tr('work_entry.submit', 'Submit'),
            'cancel' => $this->tr('common.cancel', 'Cancel'),
            'switch_to_admin' => $this->tr('operator.surface.switch_to_admin', 'Switch to Admin'),
        ];

        $actionMeta = [];
        foreach (array_keys($actions) as $action) {
            $actionMeta[$action] = [
                'label' => $this->actionLabel($action),
                'description' => $this->actionDescription($action),
            ];
        }

        $typeMeta = [];
        foreach ($actions as $action => $types) {
            foreach ($types as $type) {
                $typeMeta[$action . '/' . $type] = [
                    'label' => $this->typeLabel($type),
                    'description' => $this->typeDescription($type),
                    'impact' => $this->typeImpact($type),
                ];
            }
        }

        ob_start();
        $weThemePreference = ThemePreferenceService::normalizePreference(ThemePreferenceService::defaultPreference());
        $weThemeMode = ThemePreferenceService::modeFromPreference($weThemePreference);
        $weColorStyle = ThemePreferenceService::colorStyleFromPreference($weThemePreference);
        $weEffectiveTheme = $weThemeMode === 'light' ? 'light' : 'dark';
        $weThemeChoices = ThemePreferenceService::themeChoices();
        ?>
    <?php if (!$isFragmentOnly): ?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($pageLanguage); ?>" data-theme="<?php echo htmlspecialchars($weEffectiveTheme); ?>" data-theme-mode="<?php echo htmlspecialchars($weThemeMode); ?>" data-color-style="<?php echo htmlspecialchars($weColorStyle); ?>" data-theme-preference="<?php echo htmlspecialchars($weThemePreference); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($this->tr('work_entry.page_title', 'Work Entry')); ?> - <?php echo htmlspecialchars($this->username); ?></title>
<script>
(function () {
  var storageKey = 'erp-theme-preference';
  var fallbackPreference = <?php echo json_encode($weThemePreference, JSON_UNESCAPED_SLASHES); ?>;
  var allowedPreferences = <?php echo json_encode(array_values(array_keys($weThemeChoices)), JSON_UNESCAPED_SLASHES); ?>;

  function normalizeThemePreference(value) {
    var raw = (value || '').toString().trim().toLowerCase();
    var fallbackParts = (fallbackPreference || 'system-liquid-glass').split('-');
    var fallbackStyle = fallbackParts.slice(1).join('-') || 'liquid-glass';
    if (allowedPreferences.indexOf(raw) !== -1) return raw;
    if (raw === 'light') return 'light-' + fallbackStyle;
    if (raw === 'dark') return 'dark-' + fallbackStyle;
    if (raw === 'system') return 'system-' + fallbackStyle;
    return fallbackPreference || 'system-liquid-glass';
  }

  function resolveSystemTheme() {
    return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
      ? 'dark' : 'light';
  }

  function applyThemePreference(value) {
    var preference = normalizeThemePreference(value);
    var parts = preference.split('-');
    var mode = parts[0] === 'light' || parts[0] === 'dark' ? parts[0] : 'system';
    var colorStyle = parts.slice(1).join('-') || 'liquid-glass';
    var effectiveTheme = mode === 'system' ? resolveSystemTheme() : mode;
    document.documentElement.setAttribute('data-theme-mode', mode);
    document.documentElement.setAttribute('data-theme', effectiveTheme);
    document.documentElement.setAttribute('data-color-style', colorStyle);
    document.documentElement.setAttribute('data-theme-preference', preference);
    document.documentElement.style.colorScheme = effectiveTheme;
  }

  try {
    applyThemePreference(window.localStorage.getItem(storageKey) || fallbackPreference);
  } catch (_e) {
    applyThemePreference(fallbackPreference);
  }
})();
</script>
<link rel="stylesheet" href="/assets/branding/ipm-logo.css">
<!-- All CSS managed by StyleRegistryService -->
<?php
    if (class_exists('\Apps\Shell\Services\StyleRegistryService')) {
        $allStyles = array_merge(
            \Apps\Shell\Services\StyleRegistryService::globals(),
            \Apps\Shell\Services\StyleRegistryService::forSurface('work-entry', $this->data ?? [])
        );
        foreach ($allStyles as $style) {
            $styleUrl = $style['url'] ?? '';
            $styleVersion = $style['version'] ?? '1';
            if ($styleUrl !== '') {
                echo '<link rel="stylesheet" href="' . htmlspecialchars($styleUrl) . '?v=' . htmlspecialchars($styleVersion) . '">' . "\n";
            }
        }
    }
        ?>
</head>
<body class="<?php echo $isEmbedded ? '' : 'layout-shell operator-shell-page'; ?>">
<?php endif; ?>

<?php if (!$isEmbedded): ?>

<header class="u-header">
    <a href="<?php echo htmlspecialchars($homeUrl); ?>" class="u-company"><?php echo htmlspecialchars($companyName); ?></a>
    <div class="u-header-center"><?php echo htmlspecialchars($i18n['operator_workspace']); ?></div>
    <span class="u-user"><?php echo htmlspecialchars((string)$this->username); ?></span>
</header>

<div class="u-body">
    <aside class="u-sidebar" aria-label="<?php echo htmlspecialchars($i18n['operator_sidebar']); ?>">
        <div class="u-sidebar-title"><?php echo htmlspecialchars((string)($sidebar['app_label'] ?? $i18n['workspace'])); ?></div>
        <?php foreach ((array)($sidebar['sections'] ?? []) as $section): ?>
            <div class="u-sidebar-section">
                <div class="u-sidebar-section-title"><?php echo htmlspecialchars((string)($section['title'] ?? '')); ?></div>
                <?php foreach ((array)($section['items'] ?? []) as $item): ?>
                    <?php $route = (string)($item['route'] ?? '#'); ?>
                    <a href="<?php echo htmlspecialchars($route); ?>" class="u-nav-item<?php echo str_contains($route, '/work-entry') ? ' active' : ''; ?>">
                        <span class="u-nav-icon"><?php echo htmlspecialchars((string)($item['icon'] ?? '•')); ?></span>
                        <span class="u-nav-label"><?php echo htmlspecialchars((string)($item['label'] ?? '')); ?></span>
                        <?php if (isset($item['badge']) && (int)$item['badge'] > 0): ?>
                            <span class="u-nav-badge"><?php echo (int)$item['badge']; ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </aside>

    <main class="u-main">
<?php endif; ?>

<div class="we-shell<?php echo $isEmbedded ? ' we-shell-embedded' : ''; ?>">
    <?php if (!$isEmbedded): ?>
    <!-- Top bar -->
    <header class="we-header">
        <a href="/u/<?php echo $uenc; ?>" class="we-back">&#8592; <?php echo htmlspecialchars($i18n['dashboard']); ?></a>
        <div class="we-header-center">
            <span class="we-title"><?php echo htmlspecialchars($i18n['work_entry']); ?></span>
        </div>
        <span class="we-role-badge"><?php echo htmlspecialchars($roleLabel); ?></span>
    </header>
    <?php endif; ?>

  <!-- Flash -->
  <?php if ($flash !== null): ?>
  <div class="we-flash we-flash-<?php echo $flash['type'] === 'ok' ? 'ok' : 'err'; ?>">
    <?php echo htmlspecialchars($flash['msg']); ?>
  </div>
  <?php endif; ?>

  <!-- Content -->
  <main class="we-content">
    <form method="POST" action="/u/<?php echo $uenc; ?>/work-entry" id="we-form" novalidate>
      <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">

            <section class="we-section we-workflow" id="we-workflow">
                <div class="we-section-label"><?php echo htmlspecialchars($i18n['workflow_guide']); ?></div>
                <div class="we-workflow-steps">
                    <span class="we-workflow-step"><?php echo htmlspecialchars($i18n['step1']); ?></span>
                    <span class="we-workflow-step"><?php echo htmlspecialchars($i18n['step2']); ?></span>
                    <span class="we-workflow-step"><?php echo htmlspecialchars($i18n['step3']); ?></span>
                    <span class="we-workflow-step"><?php echo htmlspecialchars($i18n['step4']); ?></span>
                </div>
                <div class="we-workflow-context">
                    <div class="we-workflow-grid">
                        <p class="we-workflow-line"><span class="we-workflow-key"><?php echo htmlspecialchars($i18n['selected_action']); ?>:</span> <strong id="we-selected-action"></strong></p>
                        <p class="we-workflow-line"><span class="we-workflow-key"><?php echo htmlspecialchars($i18n['selected_type']); ?>:</span> <strong id="we-selected-type"></strong></p>
                    </div>
                    <p class="we-workflow-desc" id="we-selected-desc"></p>
                    <p class="we-workflow-impact" id="we-selected-impact"><strong><?php echo htmlspecialchars($i18n['why_it_matters']); ?>:</strong> <span id="we-selected-impact-text"></span></p>
                    <p class="we-required-hint"><?php echo htmlspecialchars($i18n['required_hint']); ?></p>
                </div>
                <div class="we-validation we-hidden" id="we-validation" role="alert" aria-live="polite"></div>
            </section>

      <!-- Step 1: Action pills -->
      <section class="we-section">
                <div class="we-section-label"><?php echo htmlspecialchars($i18n['action']); ?></div>
        <div class="we-pills" id="action-pills">
          <?php foreach ($actions as $act => $types): ?>
          <label class="we-pill<?php echo $act === $currentAction ? ' active' : ''; ?>" data-action="<?php echo htmlspecialchars($act); ?>">
            <input type="radio" name="action" value="<?php echo htmlspecialchars($act); ?>"<?php echo $act === $currentAction ? ' checked' : ''; ?>>
                        <?php echo htmlspecialchars($this->actionLabel($act)); ?>
          </label>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Step 2: Sub-type pills (per action) -->
      <?php foreach ($actions as $act => $types): ?>
            <section class="we-section we-subtypes<?php echo $act === $currentAction ? '' : ' we-hidden'; ?>" id="subtypes-<?php echo $act; ?>">
                <div class="we-section-label"><?php echo htmlspecialchars($i18n['type']); ?></div>
        <div class="we-pills" id="subtype-pills-<?php echo $act; ?>">
          <?php foreach ($types as $i => $type): ?>
          <?php $firstOfAction = ($i === 0 && $act === $currentAction) || ($act !== $currentAction && $i === 0); ?>
          <label class="we-pill<?php echo ($act === $currentAction && $type === $currentType) ? ' active' : ''; ?>" data-type="<?php echo htmlspecialchars($type); ?>" data-action="<?php echo htmlspecialchars($act); ?>">
            <input type="radio" name="type" value="<?php echo htmlspecialchars($type); ?>"<?php echo ($act === $currentAction && $type === $currentType) ? ' checked' : ''; ?>>
                        <?php echo htmlspecialchars($this->typeLabel($type)); ?>
          </label>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endforeach; ?>

      <!-- Step 3: Field groups -->
      <?php foreach ($actions as $act => $types): ?>
        <?php foreach ($types as $type): ?>
                <section class="we-fields<?php echo ($act === $currentAction && $type === $currentType) ? '' : ' we-hidden'; ?>" id="fields-<?php echo $act; ?>-<?php echo $type; ?>">
          <?php $this->renderFieldGroup($act, $type, $data); ?>
        </section>
        <?php endforeach; ?>
      <?php endforeach; ?>

      <!-- Submit bar -->
      <div class="we-submit-bar" id="submit-bar">
                <button type="submit" class="we-btn-primary" id="we-submit-btn"><?php echo htmlspecialchars($i18n['submit']); ?></button>
                <a href="/u/<?php echo $uenc; ?>" class="we-btn-secondary"><?php echo htmlspecialchars($i18n['cancel']); ?></a>
      </div>

    </form>
  </main>
</div>

<?php if (!$isEmbedded): ?>

    </main>
</div>

<footer class="u-footer">
    <span><?php echo htmlspecialchars($i18n['operator_workspace']); ?></span>
    <?php if ($this->role === 'platform_admin'): ?>
        <a href="/admin/<?php echo $uenc; ?>" class="u-footer-link"><?php echo htmlspecialchars($i18n['switch_to_admin']); ?> ⚙️</a>
    <?php endif; ?>
</footer>
<?php endif; ?>

<script>
(function() {
  var form = document.getElementById('we-form');
  var actionPills = document.querySelectorAll('#action-pills .we-pill');
    var actionMeta = <?php echo json_encode($actionMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var typeMeta = <?php echo json_encode($typeMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var i18n = <?php echo json_encode([
                    'validationTitle' => $i18n['validation_title'],
                    'confirmSensitive' => $i18n['confirm_sensitive'],
                    'requiredField' => $i18n['required_field'],
                    'submitting' => $i18n['submitting'],
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var selectedActionEl = document.getElementById('we-selected-action');
    var selectedTypeEl = document.getElementById('we-selected-type');
    var selectedDescEl = document.getElementById('we-selected-desc');
    var selectedImpactTextEl = document.getElementById('we-selected-impact-text');
    var validationEl = document.getElementById('we-validation');
    var submitBtn = document.getElementById('we-submit-btn');
    var flashType = <?php echo json_encode($flash['type'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var draftPrefix = 'we-draft:' + <?php echo json_encode($this->username, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> + ':';

    function hasStorage() {
        try {
            return typeof window.sessionStorage !== 'undefined';
        } catch (e) {
            return false;
        }
    }

    function draftKey(action, type) {
        return draftPrefix + action + '/' + type;
    }

    function clearCurrentDraft() {
        if (!hasStorage()) return;
        var action = getSelectedAction();
        var type = getSelectedType();
        if (!action || !type) return;
        window.sessionStorage.removeItem(draftKey(action, type));
    }
  
  function showSubtypes(action) {
    document.querySelectorAll('.we-subtypes').forEach(function(el) {
      el.style.display = el.id === 'subtypes-' + action ? 'block' : 'none';
    });
  }

  function showFields(action, type) {
    document.querySelectorAll('.we-fields').forEach(function(el) {
      el.style.display = el.id === 'fields-' + action + '-' + type ? 'block' : 'none';
    });
  }

  function getSelectedAction() {
    var r = form.querySelector('input[name="action"]:checked');
    return r ? r.value : null;
  }

  function getSelectedType() {
    var r = form.querySelector('input[name="type"]:checked');
    return r ? r.value : null;
  }

    function persistDraft() {
        if (!hasStorage()) return;
        var section = currentFieldsSection();
        var action = getSelectedAction();
        var type = getSelectedType();
        if (!section || !action || !type) return;
        var payload = {};
        section.querySelectorAll('input[name], select[name], textarea[name]').forEach(function(field) {
            if (field.type === 'radio' || field.type === 'checkbox') {
                if (field.checked) payload[field.name] = field.value;
                return;
            }
            payload[field.name] = field.value;
        });
        window.sessionStorage.setItem(draftKey(action, type), JSON.stringify(payload));
    }

    function restoreDraft(action, type) {
        if (!hasStorage() || !action || !type) return;
        var section = document.getElementById('fields-' + action + '-' + type);
        if (!section) return;
        var raw = window.sessionStorage.getItem(draftKey(action, type));
        if (!raw) return;
        var payload;
        try {
            payload = JSON.parse(raw);
        } catch (e) {
            return;
        }
        Object.keys(payload || {}).forEach(function(name) {
            var field = section.querySelector('[name="' + name.replace(/"/g, '\\"') + '"]');
            if (!field) return;
            if (field.type === 'radio' || field.type === 'checkbox') {
                field.checked = (field.value === payload[name]);
                return;
            }
            field.value = payload[name];
        });
    }

    function currentFieldsSection() {
        var action = getSelectedAction();
        var type = getSelectedType();
        if (!action || !type) return null;
        return document.getElementById('fields-' + action + '-' + type);
    }

    function clearValidation() {
        if (!validationEl) return;
        validationEl.innerHTML = '';
        validationEl.classList.add('we-hidden');
    }

    function collectValidationErrors(section) {
        var errors = [];
        if (!section) return errors;
        var requiredFields = section.querySelectorAll('input[required], select[required], textarea[required]');
        requiredFields.forEach(function(field) {
            if (!field.checkValidity()) {
                var fieldWrap = field.closest('.we-field');
                var labelEl = fieldWrap ? fieldWrap.querySelector('.we-label') : null;
                var label = i18n.requiredField;
                if (labelEl) {
                    var clonedLabel = labelEl.cloneNode(true);
                    clonedLabel.querySelectorAll('.we-sr-only').forEach(function(el) { el.remove(); });
                    label = clonedLabel.textContent.replace('*', '').trim();
                }
                errors.push(label);
            }
        });
        return errors;
    }

    function showValidationErrors(errors) {
        if (!validationEl) return;
        if (!errors.length) {
            clearValidation();
            return;
        }
        var list = errors.map(function(msg) {
            return '<li>' + msg + '</li>';
        }).join('');
        validationEl.innerHTML = '<strong>' + i18n.validationTitle + '</strong><ul>' + list + '</ul>';
        validationEl.classList.remove('we-hidden');
    }

    function shouldConfirmSensitiveAction(action) {
        return action === 'update' || action === 'receive';
    }

    function updateSelectionContext() {
        var action = getSelectedAction();
        var type = getSelectedType();
        var actionInfo = action ? actionMeta[action] : null;
        var typeInfo = (action && type) ? typeMeta[action + '/' + type] : null;

        if (selectedActionEl) {
            selectedActionEl.textContent = actionInfo && actionInfo.label ? actionInfo.label : '';
        }
        if (selectedTypeEl) {
            selectedTypeEl.textContent = typeInfo && typeInfo.label ? typeInfo.label : '';
        }
        if (selectedDescEl) {
            var desc = '';
            if (actionInfo && actionInfo.description) {
                desc += actionInfo.description;
            }
            if (typeInfo && typeInfo.description) {
                desc += (desc !== '' ? ' ' : '') + typeInfo.description;
            }
            selectedDescEl.textContent = desc;
        }
        if (selectedImpactTextEl) {
            selectedImpactTextEl.textContent = typeInfo && typeInfo.impact ? typeInfo.impact : '';
        }
    }

  function syncPillStyles(groupSelector, checkedValue) {
    document.querySelectorAll(groupSelector + ' .we-pill').forEach(function(pill) {
      var inp = pill.querySelector('input');
      if (inp && inp.value === checkedValue) pill.classList.add('active');
      else pill.classList.remove('active');
    });
  }

  // Action selection
  actionPills.forEach(function(pill) {
    pill.addEventListener('click', function() {
      var action = pill.getAttribute('data-action');
      showSubtypes(action);
      // Auto-select first sub-type for this action
      var firstSub = document.querySelector('#subtype-pills-' + action + ' input[type="radio"]');
      if (firstSub) {
        firstSub.checked = true;
        var type = firstSub.value;
        syncPillStyles('#subtype-pills-' + action, type);
        showFields(action, type);
                clearValidation();
                updateSelectionContext();
                                restoreDraft(action, type);
      } else {
        document.querySelectorAll('.we-fields').forEach(function(el) { el.style.display = 'none'; });
      }
    });
  });

  // Type selection (delegate)
  document.querySelectorAll('.we-subtypes').forEach(function(section) {
    section.querySelectorAll('.we-pill').forEach(function(pill) {
      pill.addEventListener('click', function() {
        var action = getSelectedAction();
        var type = pill.getAttribute('data-type');
        if (action) {
          syncPillStyles('#subtype-pills-' + action, type);
          showFields(action, type);
                    clearValidation();
                    updateSelectionContext();
                                        restoreDraft(action, type);
        }
      });
    });
  });

  // On radio change (keyboard/direct)
  form.addEventListener('change', function(e) {
    var inp = e.target;
    if (!inp || inp.tagName !== 'INPUT') return;
    if (inp.name === 'action') {
      syncPillStyles('#action-pills', inp.value);
      showSubtypes(inp.value);
      var firstSub = document.querySelector('#subtype-pills-' + inp.value + ' input[type="radio"]');
      if (firstSub) {
        firstSub.checked = true;
        syncPillStyles('#subtype-pills-' + inp.value, firstSub.value);
        showFields(inp.value, firstSub.value);
                clearValidation();
                                restoreDraft(inp.value, firstSub.value);
      }
            updateSelectionContext();
    }
    if (inp.name === 'type') {
      var action = getSelectedAction();
      if (action) {
        syncPillStyles('#subtype-pills-' + action, inp.value);
        showFields(action, inp.value);
                clearValidation();
                updateSelectionContext();
                                restoreDraft(action, inp.value);
      }
    }
  });

        form.addEventListener('input', persistDraft);
        form.addEventListener('change', persistDraft);

    form.addEventListener('submit', function(e) {
        var action = getSelectedAction();
        var section = currentFieldsSection();
        var errors = collectValidationErrors(section);
        if (errors.length > 0) {
            e.preventDefault();
            showValidationErrors(errors);
            return;
        }

        if (shouldConfirmSensitiveAction(action) && !window.confirm(i18n.confirmSensitive)) {
            e.preventDefault();
            return;
        }

        clearValidation();
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = i18n.submitting;
        }
    });

    updateSelectionContext();
    restoreDraft(getSelectedAction(), getSelectedType());
    if (flashType === 'ok') {
        clearCurrentDraft();
    }
})();
</script>

<?php if (!$isFragmentOnly): ?>
</body>
</html>
<?php endif; ?>
        <?php
                return (string)ob_get_clean();
    }

    /**
     * Load all data needed for form dropdowns
     */
    private function loadPageData(array $actions): array
    {
        $data = [];
        $allTypes = array_merge(...array_values($actions));

        if (in_array('production_entry', $allTypes, true) || in_array('waste', $allTypes, true)) {
            $data['products']  = $this->loadProducts();
            $data['machines']  = $this->loadMachines();
        }
        if (in_array('material_consumption', $allTypes, true) || in_array('material', $allTypes, true)) {
            $data['materials'] = $this->loadMaterials();
        }
        if (in_array('production_entry', $allTypes, true) && isset($actions['update'])) {
            $data['open_production_entries'] = $this->loadOpenProductionEntries();
        }
        if (in_array('order_status', $allTypes, true)) {
            $data['open_orders'] = $this->loadOpenOrders();
        }
        if (in_array('defect', $allTypes, true) || in_array('waste', $allTypes, true)) {
            if (!isset($data['products'])) {
                $data['products'] = $this->loadProducts();
            }
        }
        if (in_array('machine_issue', $allTypes, true)) {
            if (!isset($data['machines'])) {
                $data['machines'] = $this->loadMachines();
            }
        }
        if (in_array('delay', $allTypes, true)) {
            $data['delay_plans'] = $this->loadDelayPlans();
        }
        if (in_array('attendance_entry', $allTypes, true) || in_array('timecard_entry', $allTypes, true) || in_array('leave_request', $allTypes, true)) {
            $data['staff_options'] = $this->loadActiveStaff();
        }

        return $data;
    }

    /**
     * Render form fields for a given action+type combo
     */
    private function renderFieldGroup(string $action, string $type, array $data): void
    {
        $key = $action . '/' . $type;
        switch ($key) {
            case 'add/production_entry':
                $this->fieldsAddProductionEntry($data);
                break;
            case 'add/material_consumption':
                $this->fieldsAddMaterialConsumption($data);
                break;
            case 'add/attendance_entry':
                $this->fieldsAddAttendanceEntry($data);
                break;
            case 'add/timecard_entry':
                $this->fieldsAddTimecardEntry($data);
                break;
            case 'update/production_entry':
                $this->fieldsUpdateProductionEntry($data);
                break;
            case 'update/order_status':
                $this->fieldsUpdateOrderStatus($data);
                break;
            case 'update/dispatch_status':
                $this->fieldsUpdateDispatchStatus($data);
                break;
            case 'receive/material':
                $this->fieldsReceiveMaterial($data);
                break;
            case 'report/defect':
                $this->fieldsReportDefect($data);
                break;
            case 'report/waste':
                $this->fieldsReportWaste($data);
                break;
            case 'report/machine_issue':
                $this->fieldsReportMachineIssue($data);
                break;
            case 'report/delay':
                $this->fieldsReportDelay($data);
                break;
            case 'report/leave_request':
                $this->fieldsReportLeaveRequest($data);
                break;
            default:
                echo '<p class="we-hint">' . htmlspecialchars($this->tr('work_entry.form_unavailable', 'Form not available for this combination.')) . '</p>';
        }
    }

    // ─── Field group renderers ────────────────────────────────────────────────

    private function fieldsAddProductionEntry(array $data): void
    {
        $today = date('Y-m-d');
        // Purpose-scoped single-use token: a double submit must not
        // record production twice (consumption/receipt precedent).
        $productionSubmissionToken = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue(
            purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_PRODUCTION
        );
        ?>
        <input type="hidden" name="production_submission_token" value="<?php echo htmlspecialchars($productionSubmissionToken, ENT_QUOTES); ?>">
        <div class="we-field-group">
          <?php $this->field('Date', '<input class="input" type="date" name="production_date" value="'.htmlspecialchars($this->oldVal('production_date', $today)).'" required>'); ?>
          <?php $this->field('Machine', $this->selectHtml('machine_id', $data['machines'] ?? [], 'id', 'machine_name', '-- Select Machine --', true, (int)$this->oldVal('machine_id', '0'))); ?>
          <?php $this->field('Part / Product', $this->selectProductHtml('product_id', $data['products'] ?? [], (int)$this->oldVal('product_id', '0'))); ?>
          <?php $this->field('Shift', '<select name="shift"><option'.($this->oldVal('shift', 'Day') === 'Day' ? ' selected' : '').'>Day</option><option'.($this->oldVal('shift') === 'Night' ? ' selected' : '').'>Night</option><option'.($this->oldVal('shift') === 'Morning' ? ' selected' : '').'>Morning</option><option'.($this->oldVal('shift') === 'Evening' ? ' selected' : '').'>Evening</option></select>'); ?>
          <?php $this->field('Produced Qty', '<input class="input" type="number" name="produced_qty" min="0" step="0.01" placeholder="0" required value="'.htmlspecialchars($this->oldVal('produced_qty')).'">'); ?>
          <?php $this->field('Rejected Qty', '<input class="input" type="number" name="rejected_qty" min="0" step="0.01" value="'.htmlspecialchars($this->oldVal('rejected_qty', '0')).'">'); ?>
          <?php $this->field('Notes', '<textarea name="notes" rows="2" placeholder="Optional notes…">'.htmlspecialchars($this->oldVal('notes')).'</textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsAddMaterialConsumption(array $data): void
    {
        $today = date('Y-m-d');
        // Purpose-scoped single-use token: a double submit must not
        // consume material twice (defect-report precedent).
        $materialSubmissionToken = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue(
            purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_MATERIAL
        );
        ?>
        <input type="hidden" name="material_submission_token" value="<?php echo htmlspecialchars($materialSubmissionToken, ENT_QUOTES); ?>">
        <div class="we-field-group">
          <?php $this->field('Date', '<input class="input" type="date" name="entry_date" value="'.htmlspecialchars($this->oldVal('entry_date', $today)).'" required>'); ?>
          <?php $this->field('Material', $this->selectHtml('material_id', $data['materials'] ?? [], 'id', 'material_name', '-- Select Material --', true, (int)$this->oldVal('material_id', '0'))); ?>
          <?php $this->field('Quantity', '<input class="input" type="number" name="qty" min="0.01" step="0.01" placeholder="0.00" required value="'.htmlspecialchars($this->oldVal('qty')).'">'); ?>
          <?php $this->field('Notes', '<textarea name="notes" rows="2" placeholder="Optional notes…">'.htmlspecialchars($this->oldVal('notes')).'</textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsAddAttendanceEntry(array $data): void
    {
        $today = date('Y-m-d');
        ?>
                <div class="we-field-group">
                    <?php $this->field('Staff', $this->staffSelectHtml($data)); ?>
                    <?php $this->field('Date', '<input class="input" type="date" name="entry_date" value="'.htmlspecialchars($today).'" required>'); ?>
                    <?php $this->field('Status',
                        '<select name="attendance_status" required>
                            <option value="present">Present</option>
                            <option value="late">Late</option>
                            <option value="absent">Absent</option>
                            <option value="leave">Leave</option>
                        </select>'
                    ); ?>
                    <?php $this->field('Hours Worked', '<input class="input" type="number" name="hours_worked" min="0" max="24" step="0.25" placeholder="0.00">'); ?>
                    <?php $this->field('Notes', '<textarea name="notes" rows="2" placeholder="Optional notes…"></textarea>'); ?>
                </div>
                <?php
    }

    private function fieldsAddTimecardEntry(array $data): void
    {
        $today = date('Y-m-d');
        ?>
                <div class="we-field-group">
                    <?php $this->field('Staff', $this->staffSelectHtml($data)); ?>
                    <?php $this->field('Date', '<input class="input" type="date" name="entry_date" value="'.htmlspecialchars($today).'" required>'); ?>
                    <?php $this->field('Clock In', '<input class="input" type="time" name="clock_in" required>'); ?>
                    <?php $this->field('Clock Out', '<input class="input" type="time" name="clock_out" required>'); ?>
                    <?php $this->field('Break (minutes)', '<input class="input" type="number" name="break_minutes" min="0" max="300" step="5" value="0">'); ?>
                    <?php $this->field('Notes', '<textarea name="notes" rows="2" placeholder="Optional notes…"></textarea>'); ?>
                </div>
                <?php
    }

    private function fieldsUpdateProductionEntry(array $data): void
    {
        ?>
        <div class="we-field-group">
          <?php
          $opts = '';
        foreach ($data['open_production_entries'] ?? [] as $row) {
            $label = htmlspecialchars(sprintf(
                '#%d — %s  %s  (%s)',
                (int)$row['id'],
                (string)($row['production_date'] ?? ''),
                (string)($row['part_name'] ?? ''),
                (string)($row['status'] ?? '')
            ));
            $opts .= '<option value="'.((int)$row['id']).'">'.$label.'</option>';
        }
        $sel = '<select name="entry_id" required><option value="">-- Select Entry --</option>'.$opts.'</select>';
        $this->field('Production Entry', $sel);
        ?>
          <?php $this->field(
              'Field to Update',
              '<select name="update_field">
              <option value="notes">Notes</option>
            </select>'
          ); ?>
          <?php $this->field(
              'New Value',
              '<input class="input" type="text" name="update_value" maxlength="190" placeholder="New value…" required>'
          ); ?>
          <?php $this->field('Reason', '<textarea name="reason" rows="2" placeholder="Optional reason…"></textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsUpdateOrderStatus(array $data): void
    {
        $opts = '';
        foreach ($data['open_orders'] ?? [] as $row) {
            $label = htmlspecialchars(sprintf(
                '#%s — %s (%s)',
                (string)($row['id']),
                (string)($row['order_date'] ?? ''),
                (string)($row['status'] ?? '')
            ));
            $opts .= '<option value="'.((int)$row['id']).'">'.$label.'</option>';
        }
        ?>
        <div class="we-field-group">
          <?php $this->field('Order',
              '<select name="order_id" required><option value="">-- Select Order --</option>'.$opts.'</select>'
          ); ?>
          <?php $this->field(
              'New Status',
              '<select name="update_value">
              <option value="InProgress">In Progress</option>
              <option value="Fulfilled">Fulfilled</option>
              <option value="Cancelled">Cancelled</option>
            </select>'
          ); ?>
          <?php $this->field('Reason', '<textarea name="reason" rows="2"></textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsUpdateDispatchStatus(array $data): void
    {
        $entries = $this->loadPendingDispatchEntries();
        $opts    = '';
        foreach ($entries as $row) {
            $label = htmlspecialchars(sprintf(
                '#%d — %s  %s',
                (int)$row['id'],
                (string)($row['dispatch_date'] ?? ''),
                (string)($row['part_name'] ?? '')
            ));
            $opts .= '<option value="'.((int)$row['id']).'">'.$label.'</option>';
        }
        ?>
        <div class="we-field-group">
          <?php $this->field('Dispatch Entry',
              '<select name="dispatch_id" required><option value="">-- Select Entry --</option>'.$opts.'</select>'
          ); ?>
          <?php $this->field(
              'New Status',
              '<select name="update_value">
              <option value="Ready">Ready</option>
              <option value="Hold">Hold</option>
              <option value="Cancelled">Cancelled</option>
            </select>'
          ); ?>
          <?php $this->field('Reason', '<textarea name="reason" rows="2"></textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsReceiveMaterial(array $data): void
    {
        // Purpose-scoped single-use token: a double submit must not
        // credit material stock twice (consumption precedent).
        $receiptSubmissionToken = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue(
            purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_RECEIPT
        );
        ?>
        <input type="hidden" name="receipt_submission_token" value="<?php echo htmlspecialchars($receiptSubmissionToken, ENT_QUOTES); ?>">
        <div class="we-field-group">
          <?php $this->field('Material', $this->selectHtml('material_id', $data['materials'] ?? [], 'id', 'material_name', '-- Select Material --', true, (int)$this->oldVal('material_id', '0'))); ?>
          <?php $this->field('Quantity Received', '<input class="input" type="number" name="qty" min="0.01" step="0.01" placeholder="0.00" required value="'.htmlspecialchars($this->oldVal('qty')).'">'); ?>
          <?php $this->field('PO / Reference', '<input class="input" type="text" name="po_ref" maxlength="120" placeholder="Purchase order or delivery note #" value="'.htmlspecialchars($this->oldVal('po_ref')).'">'); ?>
          <?php $this->field('Condition Note', '<input class="input" type="text" name="condition_note" maxlength="190" placeholder="Good / Damaged / Partial…" value="'.htmlspecialchars($this->oldVal('condition_note')).'">'); ?>
          <?php $this->field('Notes', '<textarea name="notes" rows="2">'.htmlspecialchars($this->oldVal('notes')).'</textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsReportDefect(array $data): void
    {
        // Purpose-scoped single-use token (consumption/receipt pattern).
        // Previously issued in buildPage behind a `$currentAction ===
        // 'report/defect'` condition that can never hold ($currentAction
        // is validated against bare action keys), so no token was ever
        // issued and every defect submission failed replay consumption.
        $defectSubmissionToken = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue(
            purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_DEFECT
        );
        ?>
        <input type="hidden" name="submission_token" value="<?php echo htmlspecialchars($defectSubmissionToken, ENT_QUOTES); ?>">
        <div class="we-field-group">
          <?php $this->field('Part / Product', $this->selectProductHtml('product_id', $data['products'] ?? [], (int)$this->oldVal('product_id', '0'))); ?>
          <?php $this->field('Defect Type',
              '<select name="defect_type">
              <option value="Visual"'.($this->oldVal('defect_type', 'Visual') === 'Visual' ? ' selected' : '').'>Visual</option>
              <option value="Dimensional"'.($this->oldVal('defect_type') === 'Dimensional' ? ' selected' : '').'>Dimensional</option>
              <option value="Functional"'.($this->oldVal('defect_type') === 'Functional' ? ' selected' : '').'>Functional</option>
              <option value="Assembly"'.($this->oldVal('defect_type') === 'Assembly' ? ' selected' : '').'>Assembly</option>
              <option value="Other"'.($this->oldVal('defect_type') === 'Other' ? ' selected' : '').'>Other</option>
            </select>'
          ); ?>
          <?php $this->field('Qty Affected', '<input class="input" type="number" name="fail_qty" min="1" step="1" placeholder="0" required value="'.htmlspecialchars($this->oldVal('fail_qty')).'">'); ?>
          <?php $this->field('Total Checked', '<input class="input" type="number" name="checked_qty" min="1" step="1" placeholder="0" required value="'.htmlspecialchars($this->oldVal('checked_qty')).'">'); ?>
          <?php $this->field(
              'Severity',
              '<select name="severity">
              <option value="Low"'.($this->oldVal('severity', 'Low') === 'Low' ? ' selected' : '').'>Low</option>
              <option value="Medium"'.($this->oldVal('severity') === 'Medium' ? ' selected' : '').'>Medium</option>
              <option value="High"'.($this->oldVal('severity') === 'High' ? ' selected' : '').'>High</option>
              <option value="Critical"'.($this->oldVal('severity') === 'Critical' ? ' selected' : '').'>Critical</option>
            </select>'
          ); ?>
          <?php $this->field('Description', '<textarea name="description" rows="3" placeholder="Describe the defect…" required>'.htmlspecialchars($this->oldVal('description')).'</textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsReportWaste(array $data): void
    {
        // Purpose-scoped single-use token: a double submit must not
        // record waste twice (consumption/receipt precedent).
        $wasteSubmissionToken = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue(
            purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_WASTE
        );
        ?>
        <input type="hidden" name="waste_submission_token" value="<?php echo htmlspecialchars($wasteSubmissionToken, ENT_QUOTES); ?>">
        <div class="we-field-group">
          <?php $this->field('Machine', $this->selectHtml('machine_id', $data['machines'] ?? [], 'id', 'machine_name', '-- Select Machine --', true, (int)$this->oldVal('machine_id', '0'))); ?>
          <?php $this->field('Part / Product', $this->selectProductHtml('product_id', $data['products'] ?? [], (int)$this->oldVal('product_id', '0'))); ?>
          <?php $this->field('Waste Qty', '<input class="input" type="number" name="waste_qty" min="0.01" step="0.01" placeholder="0.00" required value="'.htmlspecialchars($this->oldVal('waste_qty')).'">'); ?>
          <?php $this->field('Reason Code',
              '<select name="reason_code">
              <option value="Process Defect"'.($this->oldVal('reason_code', 'Process Defect') === 'Process Defect' ? ' selected' : '').'>Process Defect</option>
              <option value="Material Defect"'.($this->oldVal('reason_code') === 'Material Defect' ? ' selected' : '').'>Material Defect</option>
              <option value="Machine Fault"'.($this->oldVal('reason_code') === 'Machine Fault' ? ' selected' : '').'>Machine Fault</option>
              <option value="Operator Error"'.($this->oldVal('reason_code') === 'Operator Error' ? ' selected' : '').'>Operator Error</option>
              <option value="Setup Loss"'.($this->oldVal('reason_code') === 'Setup Loss' ? ' selected' : '').'>Setup Loss</option>
              <option value="Other"'.($this->oldVal('reason_code') === 'Other' ? ' selected' : '').'>Other</option>
            </select>'
          ); ?>
          <?php $this->field('Notes', '<textarea name="notes" rows="2" placeholder="Additional context…">'.htmlspecialchars($this->oldVal('notes')).'</textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsReportMachineIssue(array $data): void
    {
        ?>
        <div class="we-field-group">
          <?php $this->field('Machine', $this->selectHtml('machine_id', $data['machines'] ?? [], 'id', 'machine_name', '-- Select Machine --', true)); ?>
          <?php $this->field('Issue Type',
              '<select name="issue_type">
              <option value="Breakdown">Breakdown</option>
              <option value="Slowdown">Slowdown</option>
              <option value="Vibration">Vibration</option>
              <option value="Noise">Noise</option>
              <option value="Electrical">Electrical</option>
              <option value="Tooling">Tooling</option>
              <option value="Other">Other</option>
            </select>'
          ); ?>
          <?php $this->field(
              'Urgency',
              '<select name="urgency">
              <option value="Low">Low</option>
              <option value="Normal">Normal</option>
              <option value="High">High</option>
              <option value="Critical">Critical — Stop machine</option>
            </select>'
          ); ?>
          <?php $this->field('Description', '<textarea name="description" rows="3" placeholder="Describe the issue…" required></textarea>'); ?>
        </div>
        <?php
    }

    private function fieldsReportDelay(array $data): void
    {
        $today = date('Y-m-d');
        $planOpts = '';
        foreach ($data['delay_plans'] ?? [] as $planRow) {
            $planOpts .= '<option value="' . (int)($planRow['id'] ?? 0) . '">#' . (int)($planRow['id'] ?? 0) . ' — ' . htmlspecialchars((string)($planRow['plan_date'] ?? '')) . ' — ' . htmlspecialchars((string)($planRow['part_name'] ?? '')) . ' / ' . htmlspecialchars((string)($planRow['machine_name'] ?? '')) . '</option>';
        }
        ?>
        <div class="we-field-group">
          <?php $this->field('Production Plan', '<select name="production_plan_id" required><option value="">-- Select Production Plan --</option>'.$planOpts.'</select>'); ?>
          <?php $this->field('Work Order / Reference', '<input class="input" type="text" name="work_ref" maxlength="120" placeholder="Order # or plan reference" required>'); ?>
          <?php $this->field('Reason',
              '<select name="delay_reason">
              <option value="Material Shortage">Material Shortage</option>
              <option value="Machine Downtime">Machine Downtime</option>
              <option value="Staff Absence">Staff Absence</option>
              <option value="Quality Issue">Quality Issue</option>
              <option value="Customer Change">Customer Change</option>
              <option value="Other">Other</option>
            </select>'
          ); ?>
          <?php $this->field('Details', '<textarea name="description" rows="2" placeholder="Additional details…"></textarea>'); ?>
          <?php $this->field('Expected Resolution', '<input class="input" type="date" name="expected_resolution" value="'.htmlspecialchars($today).'">'); ?>
        </div>
        <?php
    }

    private function fieldsReportLeaveRequest(array $data): void
    {
        $today = date('Y-m-d');
        ?>
                <div class="we-field-group">
                    <?php $this->field('Staff', $this->staffSelectHtml($data)); ?>
                    <?php $this->field('Start Date', '<input class="input" type="date" name="start_date" value="'.htmlspecialchars($today).'" required>'); ?>
                    <?php $this->field('End Date', '<input class="input" type="date" name="end_date" value="'.htmlspecialchars($today).'" required>'); ?>
                    <?php $this->field('Leave Type',
                        '<select name="leave_type" required>
                            <option value="annual">Annual</option>
                            <option value="sick">Sick</option>
                            <option value="casual">Casual</option>
                            <option value="unpaid">Unpaid</option>
                        </select>'
                    ); ?>
                    <?php $this->field('Reason', '<textarea name="description" rows="3" placeholder="Describe the leave request…" required></textarea>'); ?>
                </div>
                <?php
    }

    // ─── HTML helpers ─────────────────────────────────────────────────────────

    private function field(string $label, string $controlHtml): void
    {
        $isRequired = stripos($controlHtml, ' required') !== false;
        $requiredHtml = $isRequired
            ? ' <span class="we-required" aria-hidden="true">*</span><span class="we-sr-only">'.$this->tr('work_entry.validation.required_field', 'Required field').'</span>'
            : '';
        // Associate the visible label with its control: reuse an existing
        // control id when present, otherwise inject a unique per-render id
        // into the first input/select/textarea tag. Without this the
        // accessible name of every Work Entry field is empty.
        $this->fieldIdCounter++;
        $controlId = 'we-field-' . $this->fieldIdCounter;
        if (preg_match('/\sid="([^"]+)"/', $controlHtml, $idMatch) === 1) {
            $controlId = $idMatch[1];
        } else {
            $controlHtml = preg_replace('/^(\s*<(?:input|select|textarea)\b)/i', '$1 id="' . $controlId . '"', $controlHtml, 1) ?? $controlHtml;
        }
        echo '<div class="we-field"><label class="we-label" for="'.htmlspecialchars($controlId).'">'.htmlspecialchars($label).$requiredHtml.'</label><div class="we-control">'.$controlHtml.'</div></div>';
    }

    private function selectHtml(string $name, array $rows, string $valKey, string $labelKey, string $placeholder, bool $required = false, int $selectedId = 0): string
    {
        $req = $required ? ' required' : '';
        $html = '<select name="'.$name.'"'.$req.'><option value="">'.$placeholder.'</option>';
        foreach ($rows as $row) {
            $html .= '<option value="'.((int)$row[$valKey]).'"'.((int)$row[$valKey] === $selectedId ? ' selected' : '').'>'.htmlspecialchars((string)($row[$labelKey] ?? '')).'</option>';
        }
        $html .= '</select>';
        return $html;
    }

    private function selectProductHtml(string $name, array $products, int $selectedId = 0): string
    {
        $html = '<select name="'.$name.'" required><option value="">-- Select Part / Product --</option>';
        foreach ($products as $p) {
            $label = trim((string)($p['parts_name'] ?? ''));
            $num   = trim((string)($p['parts_number'] ?? ''));
            $display = $label !== '' ? ($num !== '' ? $label.' ('.$num.')' : $label) : 'Part #'.(int)$p['id'];
            $html .= '<option value="'.((int)$p['id']).'"'.((int)$p['id'] === $selectedId ? ' selected' : '').'>'.htmlspecialchars($display).'</option>';
        }
        $html .= '</select>';
        return $html;
    }

    private function oldVal(string $key, string $default = ''): string
    {
        return (string)($this->oldInput[$key] ?? $default);
    }

    private function pullOldInput(string $action, string $type): void
    {
        Auth::bootSession();
        $old = $_SESSION['we_old_input'] ?? null;
        if (!is_array($old)) {
            return;
        }
        unset($_SESSION['we_old_input']);
        if (($old['key'] ?? '') === $action . '/' . $type && is_array($old['data'] ?? null)) {
            $this->oldInput = $old['data'];
        }
    }

    /**
     * @param array<string,mixed> $post
     */
    private static function stashOldInput(array $post, string $action, string $type): void
    {
        if (!in_array($action . '/' . $type, ['add/production_entry', 'add/material_consumption', 'receive/material', 'report/defect', 'report/waste'], true)) {
            return;
        }
        $data = [];
        foreach ($post as $k => $v) {
            if (!is_scalar($v) || $k === 'csrf' || str_ends_with((string)$k, '_token')) {
                continue;
            }
            $data[(string)$k] = (string)$v;
        }
        Auth::bootSession();
        $_SESSION['we_old_input'] = ['key' => $action . '/' . $type, 'data' => $data];
    }

    private static function clearOldInput(): void
    {
        Auth::bootSession();
        unset($_SESSION['we_old_input']);
    }

    // ─── Flash helper ─────────────────────────────────────────────────────────

    private static function setFlash(string $type, string $msg): void
    {
        Auth::bootSession();
        $_SESSION['we_flash'] = ['type' => $type, 'msg' => $msg];
    }

    private function pullFlash(): ?array
    {
        Auth::bootSession();
        if (!empty($_SESSION['we_flash'])) {
            $f = $_SESSION['we_flash'];
            unset($_SESSION['we_flash']);
            return $f;
        }
        return null;
    }

    // ─── POST handler ─────────────────────────────────────────────────────────

    public static function handlePost(string $username, array $context, array $post = []): void
    {
        Auth::bootSession();
        if (!Auth::isLoggedIn()) {
            header('Location: /login', true, 302);
            exit;
        }
        Auth::requireCsrf((string)($post['csrf'] ?? ''));

        $composer = new self($username, $context);
        $allowed  = $composer->allowedActions();
        $action   = trim((string)($post['action'] ?? ''));
        $type     = trim((string)($post['type'] ?? ''));
        $uenc     = rawurlencode($username);

        // Server-side role gate
        if (!isset($allowed[$action]) || !in_array($type, $allowed[$action], true)) {
            self::setFlash('err', $composer->tr('work_entry.flash.not_permitted', 'Action not permitted for your role.'));
            header('Location: /u/'.$uenc.'/work-entry', true, 302);
            exit;
        }

        try {
            $userId = (int)($context['user_id'] ?? 0);
            $key    = $action . '/' . $type;

            switch ($key) {
                case 'add/production_entry':
                    if (!\Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
                        (string)($post['production_submission_token'] ?? ''),
                        purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_PRODUCTION
                    )) {
                        self::stashOldInput($post, $action, $type);
                        self::setFlash('err', $composer->tr('work_entry.flash.production_replay', 'This production entry form was already submitted or has expired. Reopen the form and try again.'));
                        header('Location: /u/'.$uenc.'/work-entry?action='.$action.'&type='.$type, true, 302);
                        exit;
                    }
                    $composer->saveProductionEntry($post, $userId);
                    break;
                case 'add/material_consumption':
                    if (!\Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
                        (string)($post['material_submission_token'] ?? ''),
                        purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_MATERIAL
                    )) {
                        self::stashOldInput($post, $action, $type);
                        self::setFlash('err', $composer->tr('work_entry.flash.material_replay', 'This material consumption form was already submitted or has expired. Reopen the form and try again.'));
                        header('Location: /u/'.$uenc.'/work-entry?action='.$action.'&type='.$type, true, 302);
                        exit;
                    }
                    $composer->saveMaterialConsumption($post, $userId);
                    break;
                case 'add/attendance_entry':
                    $composer->saveSbaioAuditEntry($post, $userId, 'attendance_entry');
                    break;
                case 'add/timecard_entry':
                    $composer->saveSbaioAuditEntry($post, $userId, 'timecard_entry');
                    break;
                case 'update/production_entry':
                    $composer->updateProductionEntry($post, $userId);
                    break;
                case 'update/order_status':
                    $composer->updateOrderStatus($post, $userId);
                    break;
                case 'update/dispatch_status':
                    $composer->updateDispatchStatus($post, $userId);
                    break;
                case 'receive/material':
                    if (!\Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
                        (string)($post['receipt_submission_token'] ?? ''),
                        purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_RECEIPT
                    )) {
                        self::stashOldInput($post, $action, $type);
                        self::setFlash('err', $composer->tr('work_entry.flash.receipt_replay', 'This material receipt form was already submitted or has expired. Reopen the form and try again.'));
                        header('Location: /u/'.$uenc.'/work-entry?action='.$action.'&type='.$type, true, 302);
                        exit;
                    }
                    $composer->saveReceiveMaterial($post, $userId);
                    break;
                case 'report/defect':
                    if (!\Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
                        (string)($post['submission_token'] ?? ''),
                        purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_DEFECT
                    )) {
                        self::stashOldInput($post, $action, $type);
                        self::setFlash('err', $composer->tr('work_entry.flash.defect_replay', 'This defect form was already submitted or has expired. Reopen the form and try again.'));
                        header('Location: /u/'.$uenc.'/work-entry?action='.$action.'&type='.$type, true, 302);
                        exit;
                    }
                    $composer->saveReportDefect($post, $userId);
                    break;
                case 'report/waste':
                    if (!\Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
                        (string)($post['waste_submission_token'] ?? ''),
                        purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_WASTE
                    )) {
                        self::stashOldInput($post, $action, $type);
                        self::setFlash('err', $composer->tr('work_entry.flash.waste_replay', 'This waste report form was already submitted or has expired. Reopen the form and try again.'));
                        header('Location: /u/'.$uenc.'/work-entry?action='.$action.'&type='.$type, true, 302);
                        exit;
                    }
                    $composer->saveReportWaste($post, $userId);
                    break;
                case 'report/machine_issue':
                    $composer->saveReportAudit($post, $userId, 'machine_issue');
                    break;
                case 'report/delay':
                    $composer->saveReportAudit($post, $userId, 'delay_report');
                    break;
                case 'report/leave_request':
                    $composer->saveSbaioAuditEntry($post, $userId, 'leave_request');
                    break;
                default:
                    throw new \InvalidArgumentException('Unsupported work entry type.');
            }

            self::clearOldInput();
            self::setFlash('ok', $composer->tr('work_entry.flash.submitted', 'Entry submitted successfully.'));
        } catch (\Throwable $e) {
            self::stashOldInput($post, $action, $type);
            self::setFlash('err', $composer->tr('work_entry.flash.save_failed', 'Could not save: {message}', ['message' => $e->getMessage()]));
            header('Location: /u/'.$uenc.'/work-entry?action='.$action.'&type='.$type, true, 302);
            exit;
        }

        header('Location: /u/'.$uenc.'/work-entry?action='.$action.'&type='.$type, true, 302);
        exit;
    }

    // ─── Save methods ─────────────────────────────────────────────────────────

    /**
     * Delegate machine/product creation admission to the owning
     * ProductionEntries authority (owned parity + membership, assignment
     * scope, legacy-pair handling) and return the organization to stamp
     * (0 for the legacy lane). Shared by production entry and waste
     * recording so both follow the same admission law.
     */
    private function authorizeProductionPair(int $machineId, int $productId): int
    {
        $user = Auth::user();
        $userArr = is_array($user) ? $user : null;
        $machineRow = self::manufacturingMachineById($machineId);
        $productRow = self::catalogProductById($productId);
        $decision = ProductionEntryAuthority::authorizeCreationScope(
            is_array($machineRow) ? $machineRow : null,
            is_array($productRow) ? $productRow : null,
            $userArr,
            ProductionOperationService::operatorAssignmentScope($userArr)
        );
        if (!($decision['allowed'] ?? false)) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.production_entry_denied', 'This machine and product are not available for production recording.'));
        }
        return (int)($decision['organization_id'] ?? 0);
    }

    /**
     * Persist an unlinked Draft production entry through the owning
     * ProductionEntries entity service (definition, hooks, workflow
     * defaults), then sync its good quantity to the stock ledger inside
     * a transaction — mirroring the administrative unlinked creation
     * branch. Ledger sync is idempotent by entry source identity, so
     * the posting lifecycle re-sync replaces rather than duplicates.
     * Unlinked entries carry no submission identity (that boundary is
     * the IPM-linked recording service); form replay protection is the
     * single-use token consumed by the POST handler.
     */
    private function createProductionEntry(array $data, int $organizationId): int
    {
        require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryService.php';
        require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php';
        $user = Auth::user();
        $entryId = \Plugins\ProductionEntries\ProductionEntryService::create([
            'production_date' => (string)$data['production_date'],
            'shift' => (string)$data['shift'],
            'machine_id' => (int)$data['machine_id'],
            'product_id' => (int)$data['product_id'],
            'produced_qty' => (float)$data['produced_qty'],
            'rejected_qty' => (float)$data['rejected_qty'],
            'good_qty' => (float)$data['good_qty'],
            'status' => 'Draft',
            'notes' => (string)$data['notes'],
            'organization_id' => $organizationId > 0 ? $organizationId : null,
            'submission_identity' => null,
            'submission_fingerprint' => null,
        ], \App\Core\EntityContext::fromUser(is_array($user) ? $user : null));

        $db = DB::conn();
        $transactionOpen = false;
        try {
            if (!$db->begin_transaction()) {
                throw new \RuntimeException('Could not begin the production ledger transaction.');
            }
            $transactionOpen = true;
            \Plugins\ProductionEntries\Services\ProductionEntryRecordingService::syncLedgerForEntry(
                $entryId,
                (int)$data['product_id'],
                (float)$data['good_qty'],
                (string)$data['notes']
            );
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the production ledger transaction.');
            }
            $transactionOpen = false;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                try {
                    $db->rollback();
                } catch (\Throwable) {
                    // Preserve the original failure. The Draft entry itself
                    // stays committed (admin unlinked precedent) and its
                    // ledger sync is idempotent at posting time.
                }
            }
            throw $e;
        }
        return $entryId;
    }

    private function saveProductionEntry(array $p, int $userId): void
    {
        $date     = $this->safeDate((string)($p['production_date'] ?? ''));
        $machineId = (int)($p['machine_id'] ?? 0);
        $productId = (int)($p['product_id'] ?? 0);
        $shift    = $this->safeEnum((string)($p['shift'] ?? 'Day'), ['Day','Night','Morning','Evening'], 'Day');
        $produced = max(0.0, (float)($p['produced_qty'] ?? 0));
        $rejected = max(0.0, (float)($p['rejected_qty'] ?? 0));
        $goodQty  = max(0.0, $produced - $rejected);
        $notes    = $this->safeText((string)($p['notes'] ?? ''), 2000);

        if ($date === '' || $machineId <= 0 || $productId <= 0) {
            throw new \InvalidArgumentException('Date, machine, and product are required.');
        }
        if ($produced <= 0) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.produced_qty_required', 'Produced quantity must be greater than zero.'));
        }
        if ($rejected > $produced) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.rejected_qty_invalid', 'Rejected quantity cannot exceed produced quantity.'));
        }

        $organizationId = $this->authorizeProductionPair($machineId, $productId);

        $this->createProductionEntry([
            'production_date' => $date,
            'shift' => $shift,
            'machine_id' => $machineId,
            'product_id' => $productId,
            'produced_qty' => $produced,
            'rejected_qty' => $rejected,
            'good_qty' => $goodQty,
            'notes' => $notes,
        ], $organizationId);
    }

    private function saveMaterialConsumption(array $p, int $userId): void
    {
        $materialId = (int)($p['material_id'] ?? 0);
        $qty        = (float)($p['qty'] ?? 0);
        $notes      = $this->safeText((string)($p['notes'] ?? ''), 1000);

        if ($materialId <= 0 || $qty <= 0) {
            throw new \InvalidArgumentException('Material and quantity are required.');
        }

        // Delegate to the owning MaterialManagement service: it verifies
        // the material exists and rejects any issue that would drive
        // stock below zero, inside its own transaction. The previous
        // direct INSERT bypassed both guards.
        $servicePath = APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
        if (!class_exists(\Plugins\MaterialManagement\Services\MaterialManagementService::class, false) && is_file($servicePath)) {
            require_once $servicePath;
        }
        \Plugins\MaterialManagement\Services\MaterialManagementService::postLedgerAdjustment([
            'material_id' => $materialId,
            'movement_type' => 'issue_to_production',
            'qty_delta' => -$qty,
            'notes' => $notes,
            'reference_type' => 'work_entry_consume',
        ], $userId);
    }

    private function updateProductionEntry(array $p, int $userId): void
    {
        $entryId = (int)($p['entry_id'] ?? 0);
        $field   = trim((string)($p['update_field'] ?? ''));
        $value   = $this->safeText((string)($p['update_value'] ?? ''), 190);

        if ($entryId <= 0) {
            throw new \InvalidArgumentException('Entry is required.');
        }

        // Lifecycle status is owned by the ProductionEntries review/posting
        // authority. Only notes are supported here, and an unsupported field
        // request must be rejected rather than silently become a notes update.
        if ($field !== 'notes') {
            throw new \InvalidArgumentException($this->tr('work_entry.error.unsupported_field', 'Unsupported field for this entry.'));
        }
        if ($value === '') {
            throw new \InvalidArgumentException($this->tr('work_entry.error.new_value_required', 'New value is required.'));
        }

        $scope = class_exists(ProductionOperationService::class)
            ? ProductionOperationService::operatorAssignmentScope(Auth::user())
            : null;

        $db = DB::conn();
        $transactionOpen = false;
        try {
            if (!$db->begin_transaction()) {
                throw new \RuntimeException('Could not begin the production entry notes transaction.');
            }
            $transactionOpen = true;

            // Locked row: terminal state, record ownership and assignment scope
            // are decided on the same row that is written (no check/write race).
            $entry = DB::fetchOne(
                'SELECT id, status, organization_id, machine_id, product_id FROM production_entries WHERE id=? LIMIT 1 FOR UPDATE',
                [$entryId]
            );
            if (!is_array($entry)) {
                throw new \InvalidArgumentException($this->tr('work_entry.error.production_entry_unavailable', 'Production entry is not available.'));
            }
            $decision = ProductionEntryAuthority::authorizeLegacyNotesMutation(
                $entry,
                Auth::user(),
                is_array($scope) ? $scope : ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []]
            );
            if (!$decision['allowed']) {
                throw new \InvalidArgumentException($this->tr('work_entry.error.production_entry_locked', 'Production entry is not open for update.'));
            }

            DB::query('UPDATE production_entries SET notes=?, updated_at=NOW() WHERE id=?', [$value, $entryId]);
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the production entry notes transaction.');
            }
            $transactionOpen = false;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                try {
                    $db->rollback();
                } catch (\Throwable) {
                    // Preserve the original failure.
                }
            }
            throw $e;
        }
    }

    private function updateOrderStatus(array $p, int $userId): void
    {
        $orderId = (int)($p['order_id'] ?? 0);
        $status  = $this->requireEnum(
            (string)($p['update_value'] ?? ''),
            ['InProgress', 'Fulfilled', 'Cancelled'],
            $this->tr('work_entry.error.invalid_status', 'Invalid status value.')
        );
        if ($orderId <= 0) {
            throw new \InvalidArgumentException('Order is required.');
        }
        $this->assertRecordExists('daily_orders', $orderId, $this->tr('work_entry.error.order_unavailable', 'Order is not available.'));

        // Delegate admission to the DailyOrders-owned status authority
        // (lifecycle matrix + owned-or-legacy product admission), then
        // persist through the owning DailyOrderService so the entity
        // workflow guard, policies, and hooks govern the write. The
        // previous direct UPDATE wrote lowercase non-lifecycle values
        // (closed/on_hold) with no transition or organization checks.
        require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderStatusAuthority.php';
        require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/DailyOrderService.php';
        $orderRow = DB::fetchOne('SELECT * FROM daily_orders WHERE id = ? LIMIT 1', [$orderId]);
        $productRow = is_array($orderRow) ? self::catalogProductById((int)($orderRow['product_id'] ?? 0)) : null;
        $user = Auth::user();
        $userArr = is_array($user) ? $user : null;
        $decision = \Plugins\DailyOrders\Services\DailyOrderStatusAuthority::authorizeStatusUpdate(
            is_array($orderRow) ? $orderRow : null,
            is_array($productRow) ? $productRow : null,
            $status,
            $userArr,
            ProductionOperationService::operatorAssignmentScope($userArr)
        );
        if (!($decision['allowed'] ?? false)) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.order_status_denied', 'This order cannot be moved to the selected status.'));
        }
        \Plugins\DailyOrders\DailyOrderService::update(
            $orderId,
            ['status' => (string)$decision['to_status']],
            \App\Core\EntityContext::fromUser($userArr),
            is_array($orderRow) ? $orderRow : null
        );
    }

    private function updateDispatchStatus(array $p, int $userId): void
    {
        $id     = (int)($p['dispatch_id'] ?? 0);
        // Dispatched is deliberately not offered: physical dispatch
        // execution remains NO-GO and is never reachable from here.
        $status = $this->requireEnum(
            (string)($p['update_value'] ?? ''),
            ['Ready', 'Hold', 'Cancelled'],
            $this->tr('work_entry.error.invalid_status', 'Invalid status value.')
        );
        if ($id <= 0) {
            throw new \InvalidArgumentException('Dispatch entry is required.');
        }
        $this->assertRecordExists('dispatch_entries', $id, $this->tr('work_entry.error.dispatch_entry_unavailable', 'Dispatch entry is not available.'));

        // Delegate to the governed dispatch release executor:
        // capability + explicit grant + organization/assignment
        // authority, optimistic expected-status under row lock, audit
        // and transition recording. Ready maps to release (from Draft)
        // or clear (from Hold/Blocked); Hold to suspend; Cancelled to
        // cancel. The previous direct UPDATE set any status value —
        // including Dispatched execution — with no authority at all.
        require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchReleaseExecutor.php';
        $entryRow = DB::fetchOne('SELECT dispatch_status FROM dispatch_entries WHERE id = ? LIMIT 1', [$id]);
        $currentStatus = is_array($entryRow) ? trim((string)($entryRow['dispatch_status'] ?? '')) : '';
        $action = match ($status) {
            'Ready' => strtolower($currentStatus) === 'draft' ? 'release' : 'clear',
            'Hold' => 'suspend',
            default => 'cancel',
        };
        $user = Auth::user();
        $userArr = is_array($user) ? $user : null;
        \Plugins\DispatchEntries\Services\DispatchReleaseExecutor::execute(
            [
                'action' => $action,
                'dispatch_entry_id' => $id,
                'expected_status' => $currentStatus,
                'reason' => $this->safeText((string)($p['reason'] ?? ''), 500),
                'note' => '',
            ],
            \App\Core\EntityContext::fromUser($userArr),
            ProductionOperationService::operatorAssignmentScope($userArr),
            $userArr
        );
    }

    private function saveReceiveMaterial(array $p, int $userId): void
    {
        $materialId = (int)($p['material_id'] ?? 0);
        $qty        = (float)($p['qty'] ?? 0);
        $poRef      = $this->safeText((string)($p['po_ref'] ?? ''), 120);
        $notes      = $this->safeText((string)($p['notes'] ?? ''), 1000);

        if ($materialId <= 0 || $qty <= 0) {
            throw new \InvalidArgumentException('Material and quantity are required.');
        }

        // Delegate to the owning MaterialManagement service: it locks
        // the material row, verifies existence, and enforces the
        // canonical positive sign for receipt movements inside its own
        // transaction. The previous direct INSERT bypassed all three.
        $servicePath = APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
        if (!class_exists(\Plugins\MaterialManagement\Services\MaterialManagementService::class, false) && is_file($servicePath)) {
            require_once $servicePath;
        }
        \Plugins\MaterialManagement\Services\MaterialManagementService::postLedgerAdjustment([
            'material_id' => $materialId,
            'movement_type' => 'receipt',
            'qty_delta' => abs($qty),
            'notes' => $notes,
            'reference_type' => 'receipt',
            'ledger_reference' => $poRef !== '' ? $poRef : null,
        ], $userId);
    }

    private function saveReportDefect(array $p, int $userId): void
    {
        $productId   = (int)($p['product_id'] ?? 0);
        $failQty     = max(0.0, (float)($p['fail_qty'] ?? 0));
        $checkedQty  = isset($p['checked_qty']) && (string)$p['checked_qty'] !== '' ? (float)$p['checked_qty'] : $failQty;
        $defectType  = $this->safeText((string)($p['defect_type'] ?? 'Other'), 40);
        $severity    = $this->safeText((string)($p['severity'] ?? 'Medium'), 40);
        $description = $this->safeText((string)($p['description'] ?? ''), 2000);

        if ($productId <= 0 || $failQty <= 0) {
            throw new \InvalidArgumentException('Product and qty affected are required.');
        }
        if ($checkedQty < $failQty) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.defect_quantities_invalid', 'Checked quantity cannot be less than the affected quantity.'));
        }

        // Delegate product admission to the QC-owned traceability seam:
        // owned products require membership, legacy products require
        // assignment part-scope. The previous direct INSERT recorded
        // defects against any product id, existing or not.
        $user = Auth::user();
        $userArr = is_array($user) ? $user : null;
        $productRow = self::catalogProductById($productId);
        $decision = \Plugins\QCEntries\Services\QcTraceabilityService::authorizeDefectReportProduct(
            is_array($productRow) ? $productRow : null,
            $userArr,
            ProductionOperationService::operatorAssignmentScope($userArr)
        );
        if (!($decision['allowed'] ?? false)) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.defect_product_denied', 'This product is not available for defect reporting.'));
        }

        $remarks = '[' . $defectType . ' / ' . $severity . '] ' . $description;
        require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php';
        \Plugins\QCEntries\Services\QcEntryRecordingService::recordDefectReport([
            'product_id' => $productId,
            'checked_qty' => $checkedQty,
            'pass_qty' => max(0.0, $checkedQty - $failQty),
            'fail_qty' => $failQty,
            'remarks' => $remarks,
        ]);
    }

    private function saveReportWaste(array $p, int $userId): void
    {
        $machineId  = (int)($p['machine_id'] ?? 0);
        $productId  = (int)($p['product_id'] ?? 0);
        $wasteQty   = max(0.0, (float)($p['waste_qty'] ?? 0));
        $reasonCode = $this->safeText((string)($p['reason_code'] ?? 'Other'), 60);
        $notes      = $this->safeText((string)($p['notes'] ?? ''), 1000);

        if ($machineId <= 0 || $productId <= 0 || $wasteQty <= 0) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.waste_required', 'Machine, product, and waste qty are required.'));
        }

        $organizationId = $this->authorizeProductionPair($machineId, $productId);

        // Record as a Draft production entry with zero production and
        // waste qty as rejected, governed by the normal review/posting
        // lifecycle. The previous machine_id=0 / status='Waste' rows
        // were off-lifecycle and escaped machine assignment scope.
        $this->createProductionEntry([
            'production_date' => date('Y-m-d'),
            'shift' => 'Day',
            'machine_id' => $machineId,
            'product_id' => $productId,
            'produced_qty' => 0.0,
            'rejected_qty' => $wasteQty,
            'good_qty' => 0.0,
            'notes' => '[WASTE] '.$reasonCode.($notes !== '' ? ': '.$notes : ''),
        ], $organizationId);
    }

    private function saveReportAudit(array $p, int $userId, string $entityType): void
    {
        $machineId   = (int)($p['machine_id'] ?? 0);
        $issueType   = $this->safeText((string)($p['issue_type'] ?? $p['delay_reason'] ?? ''), 60);
        $urgency     = $this->safeText((string)($p['urgency'] ?? ''), 40);
        $description = $this->safeText((string)($p['description'] ?? $p['work_ref'] ?? ''), 2000);
        $workRef     = $this->safeText((string)($p['work_ref'] ?? ''), 120);
        $resDate     = $this->safeDate((string)($p['expected_resolution'] ?? ''));

        if ($entityType === 'machine_issue') {
            // Anchored path: the form already requires a machine, so the
            // report is admitted against that machine and persisted
            // through the owning AuditLogService anchored to it. The
            // previous direct INSERT accepted any/no machine id with no
            // admission and bypassed the audit contract (actor identity,
            // schema, encoding).
            if ($machineId <= 0) {
                throw new \InvalidArgumentException($this->tr('work_entry.error.machine_required', 'Machine is required.'));
            }
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';
            require_once APP_ROOT . '/app/Core/AuditLogService.php';
            $user = Auth::user();
            $userArr = is_array($user) ? $user : null;
            $machineRow = self::manufacturingMachineById($machineId);
            $decision = \Plugins\Machines\Services\MachineOperationalStateService::authorizeMachineIssueReport(
                is_array($machineRow) ? $machineRow : null,
                $userArr,
                ProductionOperationService::operatorAssignmentScope($userArr)
            );
            if (!($decision['allowed'] ?? false)) {
                throw new \InvalidArgumentException($this->tr('work_entry.error.machine_issue_denied', 'This machine is not available for issue reporting.'));
            }
            $result = \App\Core\AuditLogService::logEvent('machine_issue', $machineId, 'lifecycle', 'reported', $userArr, [
                'app' => 'manufacturing',
                'module' => 'machines',
                'note' => $description,
                'metadata' => [
                    'issue_type' => $issueType,
                    'urgency' => $urgency,
                    'machine_id' => $machineId,
                    'work_ref' => $workRef,
                    'expected_resolution' => $resDate,
                ],
            ]);
            if (!($result['ok'] ?? false)) {
                throw new \RuntimeException($this->tr('work_entry.error.audit_save_failed', 'Could not save the report.'));
            }
            return;
        }

        if ($entityType === 'delay_report') {
            if ((int)($p['production_plan_id'] ?? 0) <= 0) {
                throw new \InvalidArgumentException($this->tr('work_entry.error.delay_plan_denied', 'This production plan is not available for delay reporting.'));
            }
            // Anchored path: the operator explicitly selected a scoped
            // production plan. Admission re-runs the owning pair
            // authority on the plan's machine/product plus plan-org
            // consistency; persistence goes through AuditLogService
            // anchored to the plan. Plan-less delays keep the direct
            // insert below (documented residual — no fabricated anchor).
            $planId = (int)$p['production_plan_id'];
            require_once APP_ROOT . '/app/Core/AuditLogService.php';
            $user = Auth::user();
            $userArr = is_array($user) ? $user : null;
            $planRow = DB::fetchOne('SELECT id, organization_id, machine_id, product_id, status FROM production_plans WHERE id = ? LIMIT 1', [$planId]);
            if (!is_array($planRow) || in_array(strtolower(trim((string)($planRow['status'] ?? ''))), ['completed', 'cancelled', 'canceled', 'closed'], true)) {
                throw new \InvalidArgumentException($this->tr('work_entry.error.delay_plan_denied', 'This production plan is not available for delay reporting.'));
            }
            $machineRow = self::manufacturingMachineById((int)$planRow['machine_id']);
            $productRow = self::catalogProductById((int)$planRow['product_id']);
            $decision = ProductionEntryAuthority::authorizeCreationScope(
                is_array($machineRow) ? $machineRow : null,
                is_array($productRow) ? $productRow : null,
                $userArr,
                ProductionOperationService::operatorAssignmentScope($userArr)
            );
            $planOrganizationId = (int)($planRow['organization_id'] ?? 0);
            if (!($decision['allowed'] ?? false) || ($planOrganizationId > 0 && (int)($decision['organization_id'] ?? 0) !== $planOrganizationId)) {
                throw new \InvalidArgumentException($this->tr('work_entry.error.delay_plan_denied', 'This production plan is not available for delay reporting.'));
            }
            $result = \App\Core\AuditLogService::logEvent('delay_report', $planId, 'lifecycle', 'reported', $userArr, [
                'app' => 'manufacturing',
                'module' => 'production',
                'note' => $description,
                'metadata' => [
                    'issue_type' => $issueType,
                    'urgency' => $urgency,
                    'machine_id' => (int)$planRow['machine_id'],
                    'work_ref' => $workRef,
                    'expected_resolution' => $resDate,
                    'production_plan_id' => $planId,
                ],
            ]);
            if (!($result['ok'] ?? false)) {
                throw new \RuntimeException($this->tr('work_entry.error.audit_save_failed', 'Could not save the report.'));
            }
            return;
        }


        throw new \InvalidArgumentException('Unsupported report type.');
    }

    private function saveSbaioAuditEntry(array $p, int $userId, string $entryType): void
    {
        $staffId = (int)($p['staff_id'] ?? 0);
        if ($staffId <= 0) {
            throw new \InvalidArgumentException($this->tr('work_entry.error.staff_required', 'Select a staff member.'));
        }
        $date = $this->safeDate((string)($p['entry_date'] ?? date('Y-m-d')));
        $description = $this->safeText((string)($p['description'] ?? $p['notes'] ?? ''), 2000);

        if ($entryType === 'leave_request') {
            $startDate = $this->safeDate((string)($p['start_date'] ?? ''));
            $endDate = $this->safeDate((string)($p['end_date'] ?? ''));
            $leaveType = $this->safeText((string)($p['leave_type'] ?? ''), 40);
            if ($startDate === '' || $endDate === '' || $leaveType === '' || $description === '') {
                throw new \InvalidArgumentException('Leave request details are required.');
            }
            $leaveServicePath = APP_ROOT . '/apps/Hr/Services/LeaveSubmissionService.php';
            if (!is_file($leaveServicePath)) {
                throw new \RuntimeException($this->tr('work_entry.error.hr_unavailable', 'SBAIO HR submissions are not available on this installation.'));
            }
            require_once $leaveServicePath;
            [$hrActorUserId, $hrActorIsAdmin] = $this->hrActorContext();
            \Apps\Hr\Services\LeaveSubmissionService::createRequest([
                'staff_id' => $staffId,
                'leave_type' => $leaveType,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'notes' => $description,
            ], null, $hrActorUserId, $hrActorIsAdmin);
            return;
        }

        if ($date === '') {
            throw new \InvalidArgumentException('A valid date is required.');
        }

        $attendanceServicePath = APP_ROOT . '/apps/Hr/Services/AttendanceSubmissionService.php';
        if (!is_file($attendanceServicePath)) {
            throw new \RuntimeException($this->tr('work_entry.error.hr_unavailable', 'SBAIO HR submissions are not available on this installation.'));
        }
        require_once $attendanceServicePath;
        if ($entryType === 'attendance_entry') {
            $attendanceStatus = $this->safeText((string)($p['attendance_status'] ?? ''), 40);
            if ($attendanceStatus === '') {
                throw new \InvalidArgumentException('Attendance status is required.');
            }
            $hoursWorked = (float)($p['hours_worked'] ?? 0);
            $note = $description;
            if ($hoursWorked > 0) {
                $note = trim($note . ' Hours: ' . $hoursWorked);
            }
            [$hrActorUserId, $hrActorIsAdmin] = $this->hrActorContext();
            \Apps\Hr\Services\AttendanceSubmissionService::recordManualEntry([
                'staff_id' => $staffId,
                'attendance_date' => $date,
                'day_marker' => $attendanceStatus,
                'correction_note' => $note,
            ], null, $hrActorUserId, $hrActorIsAdmin);
            return;
        }

        if ($entryType === 'timecard_entry') {
            $clockIn = $this->safeText((string)($p['clock_in'] ?? ''), 10);
            $clockOut = $this->safeText((string)($p['clock_out'] ?? ''), 10);
            $breakMinutes = (int)($p['break_minutes'] ?? 0);
            if ($clockIn === '' || $clockOut === '') {
                throw new \InvalidArgumentException('Clock in and clock out are required.');
            }
            $note = $description;
            if ($breakMinutes > 0) {
                $note = trim($note . ' Break: ' . $breakMinutes . ' min');
            }
            [$hrActorUserId, $hrActorIsAdmin] = $this->hrActorContext();
            \Apps\Hr\Services\AttendanceSubmissionService::recordManualEntry([
                'staff_id' => $staffId,
                'attendance_date' => $date,
                'work_start_time' => $clockIn,
                'work_end_time' => $clockOut,
                'day_marker' => 'workday',
                'correction_note' => $note,
            ], null, $hrActorUserId, $hrActorIsAdmin);
        }
    }

    // ─── Input sanitizers ────────────────────────────────────────────────────

    private function safeDate(string $v): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }

    private function safeText(string $v, int $max): string
    {
        return substr(trim(strip_tags($v)), 0, $max);
    }

    private function safeEnum(string $v, array $allowed, string $default): string
    {
        return in_array($v, $allowed, true) ? $v : $default;
    }

    private function requireEnum(string $v, array $allowed, string $errorMessage): string
    {
        if (in_array($v, $allowed, true)) {
            return $v;
        }
        throw new \InvalidArgumentException($errorMessage);
    }

    private function assertRecordExists(string $table, int $id, string $message): void
    {
        if ($id <= 0) {
            throw new \InvalidArgumentException($message);
        }

        $row = DB::fetchOne("SELECT id FROM `$table` WHERE id=? LIMIT 1", [$id]);
        if (!is_array($row)) {
            throw new \InvalidArgumentException($message);
        }
    }

    // ─── CSS extracted to /public/assets/work-entry.css ─────────────────────

}
