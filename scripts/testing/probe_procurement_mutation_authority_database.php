<?php

declare(strict_types=1);

/**
 * Governed disposable-database qualification for Procurement mutation
 * authority (Pass 425, OH-PROC-MUTATION-AUTHORITY-01):
 *  - record organization readers used by controller mutation gates;
 *  - organization resolver outcomes for member vs foreign actors
 *    (the exact mechanism controllers enforce via requireOrganizationId);
 *  - request/PO lifecycle terminal-state guards in locked transitions;
 *  - structural wiring: every record-mutation handler gates on the
 *    record organization before calling its service;
 *  - Pass 442 per-action permissions: AclPolicy resolution for
 *    assignment-only / explicit-grant / unauthorized / platform_admin
 *    actors and controller manage-vs-approve handler wiring.
 * No served/persistent database is touched.
 */

$repositoryRoot = trim((string)(getenv('OH_PROC_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_PROC', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: procurement mutation authority authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Procurement\Services\ProcurementOrganizationScope;
use Apps\Procurement\Services\ProcurementOverviewService;

require_once APP_ROOT . '/apps/Procurement/Services/ProcurementOverviewService.php';
require_once APP_ROOT . '/apps/Procurement/Services/ProcurementOrganizationScope.php';
require_once APP_ROOT . '/plugins/Base/Services/UserPathClassificationService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserAccessDefaultsService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserScopeResolutionService.php';
require_once APP_ROOT . '/plugins/Base/Services/SuitePermissionTemplateService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
require_once APP_ROOT . '/plugins/Base/Services/UserLifecycleWriteService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$throws = static function (callable $fn, string $needle): bool {
    try {
        $fn();
    } catch (\Throwable $e) {
        return str_contains($e->getMessage(), $needle);
    }
    return false;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL DEFAULT '',
    display_name VARCHAR(190) NULL,
    username VARCHAR(190) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'User',
    authority_role VARCHAR(50) NULL,
    role_tier VARCHAR(50) NULL,
    account_status VARCHAR(30) NOT NULL DEFAULT 'active',
    twofa_enabled TINYINT(1) NOT NULL DEFAULT 0,
    twofa_secret VARCHAR(255) NULL,
    auth_session_version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['MA-' . $suffix, 'Mutation Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?, ?, 1)', ['MB-' . $suffix, 'Mutation Org B']);
$orgB = (int)DB::conn()->insert_id;

$makeUser = static function (string $name, int $orgId) use ($suffix): array {
    DB::query(
        "INSERT INTO users (email, password_hash, display_name, username, role, authority_role, role_tier, account_status) VALUES (?, 'x', ?, ?, 'Operator', 'app_user', 'editor', 'active')",
        ["{$name}-{$suffix}@example.test", $name, $name]
    );
    $userId = (int)DB::conn()->insert_id;
    DB::query(
        "INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?, ?, 'active', NOW())",
        [$userId, $orgId]
    );
    return ['id' => $userId, 'email' => "{$name}-{$suffix}@example.test", 'org' => $orgId];
};
$userA = $makeUser('mut-a', $orgA);
$userB = $makeUser('mut-b', $orgB);

ProcurementOverviewService::ensureSchema();

DB::query("INSERT INTO procurement_suppliers (supplier_name, supplier_status) VALUES (?, 'active')", ['Mutation Supplier ' . $suffix]);
$supplierId = (int)DB::conn()->insert_id;

$insertRequest = static function (int $orgId, string $status, string $ref) use ($suffix): int {
    DB::query(
        'INSERT INTO procurement_requests (organization_id, request_ref, requested_qty, request_status, created_by) VALUES (?, ?, 5, ?, ?)',
        [$orgId, $ref . '-' . $suffix, $status, 'fixture']
    );
    return (int)DB::conn()->insert_id;
};
$reqDraftA = $insertRequest($orgA, 'draft', 'REQ-DRAFT-A');
$reqCancelledA = $insertRequest($orgA, 'cancelled', 'REQ-CANC-A');
$reqClosedA = $insertRequest($orgA, 'closed', 'REQ-CLOSED-A');
$reqApprovedPoA = $insertRequest($orgA, 'approved', 'REQ-APPR-A');

DB::query(
    'INSERT INTO procurement_purchase_orders (organization_id, po_ref, supplier_id, request_id, po_status, created_by) VALUES (?, ?, ?, ?, ?, ?)',
    [$orgA, 'PO-APPR-' . $suffix, $supplierId, $reqApprovedPoA, 'draft', 'fixture']
);
$poLinkedId = (int)DB::conn()->insert_id;

$insertPo = static function (int $orgId, string $status, string $ref, int $lineQty = 5) use ($supplierId, $suffix): int {
    DB::query(
        'INSERT INTO procurement_purchase_orders (organization_id, po_ref, supplier_id, po_status, created_by) VALUES (?, ?, ?, ?, ?)',
        [$orgId, $ref . '-' . $suffix, $supplierId, $status, 'fixture']
    );
    $poId = (int)DB::conn()->insert_id;
    if ($lineQty > 0) {
        DB::query(
            'INSERT INTO procurement_purchase_order_lines (po_id, ordered_qty, unit_price, line_status) VALUES (?, ?, 1, ?)',
            [$poId, $lineQty, 'open']
        );
    }
    return $poId;
};
$poDraftA = $insertPo($orgA, 'draft', 'PO-DRAFT-A');
$poCancelledA = $insertPo($orgA, 'cancelled', 'PO-CANC-A');
$poIssuedA = $insertPo($orgA, 'issued', 'PO-ISS-A');

DB::query(
    "INSERT INTO procurement_receipts (receipt_ref, po_id, received_qty, receipt_status, created_by) VALUES (?, ?, 5, 'posted', 'fixture')",
    ['RCV-POST-' . $suffix, $poIssuedA]
);
$receiptPostedA = (int)DB::conn()->insert_id;

// --- Record organization readers ---
$check(ProcurementOverviewService::requestOrganizationId($reqDraftA) === $orgA, 'request reader returns owning organization');
$check(ProcurementOverviewService::purchaseOrderOrganizationId($poDraftA) === $orgA, 'PO reader returns owning organization');
$check(ProcurementOverviewService::receiptOrganizationId($receiptPostedA) === $orgA, 'receipt reader returns PO organization');
$check(ProcurementOverviewService::requestOrganizationId(999999999) === null, 'unknown request reader returns null (fail-closed lookup)');

// --- Organization resolver (exact mechanism controllers enforce) ---
$resolveFor = static function (array $user, int $orgId): bool {
    $result = ProcurementOrganizationScope::resolve($orgId, static fn (): ?array => $user);
    return ($result['allowed'] ?? false) === true;
};
$check($resolveFor($userA, $orgA) === true, 'member actor resolves own organization');
$check($resolveFor($userB, $orgA) === false, 'foreign actor is denied the record organization');
$check($resolveFor($userB, $orgB) === true, 'foreign actor still resolves its own organization');

// --- Request lifecycle guards (locked transitions) ---
ProcurementOverviewService::setRequestStatusDirect($reqDraftA, 'approved', $userA['email']);
$row = DB::fetchOne('SELECT request_status FROM procurement_requests WHERE id=?', [$reqDraftA]);
$check(($row['request_status'] ?? '') === 'approved', 'draft request approves for member actor');
ProcurementOverviewService::setRequestStatusDirect($reqDraftA, 'approved', $userA['email']);
$row = DB::fetchOne('SELECT request_status FROM procurement_requests WHERE id=?', [$reqDraftA]);
$check(($row['request_status'] ?? '') === 'approved', 're-approve is an idempotent no-op (same state)');
$check($throws(static fn () => ProcurementOverviewService::setRequestStatusDirect($reqApprovedPoA, 'cancelled', $userA['email']), 'existing purchase order'), 'cancel of request with PO is refused');
$row = DB::fetchOne('SELECT request_status FROM procurement_requests WHERE id=?', [$reqApprovedPoA]);
$check(($row['request_status'] ?? '') === 'approved', 'refused cancel leaves request status unchanged');
$check($throws(static fn () => ProcurementOverviewService::setRequestStatusDirect($reqCancelledA, 'approved', $userA['email']), 'no further status transitions'), 'approve of cancelled request is refused (terminal)');
$row = DB::fetchOne('SELECT request_status FROM procurement_requests WHERE id=?', [$reqCancelledA]);
$check(($row['request_status'] ?? '') === 'cancelled', 'refused approve leaves cancelled status unchanged');
$check($throws(static fn () => ProcurementOverviewService::setRequestStatusDirect($reqClosedA, 'approved', $userA['email']), 'no further status transitions'), 'approve of closed request is refused (terminal)');

// --- Order lifecycle guards ---
ProcurementOverviewService::setOrderStatusDirect($poDraftA, 'issued', $userA['email']);
$row = DB::fetchOne('SELECT po_status FROM procurement_purchase_orders WHERE id=?', [$poDraftA]);
$check(($row['po_status'] ?? '') === 'issued', 'draft PO issues for member actor');
$check($throws(static fn () => ProcurementOverviewService::setOrderStatusDirect($poIssuedA, 'cancelled', $userA['email']), 'posted receipts'), 'cancel of PO with posted receipts is refused');
$check($throws(static fn () => ProcurementOverviewService::setOrderStatusDirect($poCancelledA, 'issued', $userA['email']), 'can be issued'), 'issue of cancelled PO is refused');
$row = DB::fetchOne('SELECT po_status FROM procurement_purchase_orders WHERE id=?', [$poCancelledA]);
$check(($row['po_status'] ?? '') === 'cancelled', 'refused issue leaves cancelled PO unchanged');

// --- Legacy NULL-organization explicit policy ---
DB::query(
    'INSERT INTO procurement_requests (organization_id, request_ref, requested_qty, request_status, created_by) VALUES (NULL, ?, 5, ?, ?)',
    ['REQ-LEGACY-' . $suffix, 'draft', 'fixture']
);
$reqLegacyNullOrg = (int)DB::conn()->insert_id;
$check(ProcurementOverviewService::requestOrganizationId($reqLegacyNullOrg) === null, 'legacy null-org request reader returns null (controller gate skips, app-access governs)');
ProcurementOverviewService::setRequestStatusDirect($reqLegacyNullOrg, 'approved', $userA['email']);
$row = DB::fetchOne('SELECT request_status FROM procurement_requests WHERE id=?', [$reqLegacyNullOrg]);
$check(($row['request_status'] ?? '') === 'approved', 'legacy null-org request remains mutable by app-access holders (documented interim)');

// --- Structural: controller gates every record mutation on record org ---
$controllerSrc = (string)file_get_contents(APP_ROOT . '/apps/Procurement/Controllers/ProcurementDashboardController.php');
$check(substr_count($controllerSrc, 'requireRecordOrganizationId(') >= 8, 'all eight record-mutation handlers call the organization predicate', (string)substr_count($controllerSrc, 'requireRecordOrganizationId('));

// --- Pass 442: per-action permission resolution (Owner-approved package) ---
\Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
// Served-equivalent role seeding: platform_admin approval authority lives in
// the role_permissions table (seeded from app manifests in the served DB);
// the minimal disposable DB starts empty, so seed the equivalent row before
// any AclPolicy resolution (results are cached per process).
DB::query("CREATE TABLE IF NOT EXISTS role_permissions (id INT AUTO_INCREMENT PRIMARY KEY, role VARCHAR(50) NOT NULL, perm_key VARCHAR(150) NOT NULL, UNIQUE KEY uniq_role_perm (role, perm_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("INSERT IGNORE INTO role_permissions (role, perm_key) VALUES ('platform_admin', 'procurement.approve')");
$makeScopedUser = static function (string $name, int $orgId, string $assignedApps, string $permissions, string $authorityRole = 'app_user') use ($suffix): array {
    DB::query(
        "INSERT INTO users (email, password_hash, display_name, username, role, authority_role, role_tier, account_status) VALUES (?, 'x', ?, ?, 'Operator', ?, 'editor', 'active')",
        ["{$name}-{$suffix}@example.test", $name, $name, $authorityRole]
    );
    $userId = (int)DB::conn()->insert_id;
    DB::query(
        "INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?, ?, 'active', NOW())",
        [$userId, $orgId]
    );
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, default_landing_page, assigned_apps, access_profiles, permissions, account_class) VALUES (?, 'my_work', ?, 'procurement', '/', ?, '', ?, 'app_user')",
        [$userId, $authorityRole, $assignedApps, $permissions]
    );
    return DB::fetchOne('SELECT * FROM users WHERE id=?', [$userId]);
};

$assignmentOnly = $makeScopedUser('mut-assign', $orgA, 'procurement', '');
$check(\App\Core\AclPolicy::can('procurement.view', $assignmentOnly) === true, 'assignment-only procurement user resolves view (seeded grant)');
$check(\App\Core\AclPolicy::can('procurement.manage', $assignmentOnly) === true, 'assignment-only procurement user resolves manage (seeded grant)');
$check(\App\Core\AclPolicy::can('procurement.approve', $assignmentOnly) === false, 'assignment-only procurement user does NOT resolve approve (explicit-only)');

$explicitApprover = $makeScopedUser('mut-approver', $orgA, 'procurement', 'procurement.approve');
$check(\App\Core\AclPolicy::can('procurement.approve', $explicitApprover) === true, 'explicit-grant user resolves approve');
$check(\App\Core\AclPolicy::can('procurement.manage', $explicitApprover) === true, 'explicit-grant user also resolves manage via assignment seeding');

// Unauthorized interactive actor: tv_display kiosk accounts hold no
// interactive permissions by explicit AclPolicy rule, even with an app assignment.
$unauthorized = $makeScopedUser('mut-unauth', $orgA, 'procurement', '', 'tv_display');
$check(\App\Core\AclPolicy::can('procurement.view', $unauthorized) === false, 'tv_display unauthorized actor cannot resolve view');
$check(\App\Core\AclPolicy::can('procurement.manage', $unauthorized) === false, 'tv_display unauthorized actor cannot resolve manage');
$check(\App\Core\AclPolicy::can('procurement.approve', $unauthorized) === false, 'tv_display unauthorized actor cannot resolve approve');

$platformAdmin = $makeScopedUser('mut-admin', $orgA, 'procurement', '', 'platform_admin');
$check(\App\Core\AclPolicy::can('procurement.approve', $platformAdmin) === true, 'platform_admin resolves approve via role authority');

// Structural: controller enforces manage on mutation handlers, approve only on approve handler
$check(substr_count($controllerSrc, "requirePermission('procurement.manage')") >= 10, 'all non-approve mutation handlers require procurement.manage', (string)substr_count($controllerSrc, "requirePermission('procurement.manage')"));
$check(substr_count($controllerSrc, "requirePermission('procurement.approve')") === 1, 'exactly the approve handler requires procurement.approve', (string)substr_count($controllerSrc, "requirePermission('procurement.approve')"));

echo "\nProcurement mutation authority: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
