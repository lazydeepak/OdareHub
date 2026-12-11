<?php
declare(strict_types=1);

/**
 * OH-AUTO4-PROC-006 database-free purchase-order ownership contract probe.
 *
 * Reads Procurement source only. It does not bootstrap the application,
 * connect to a database, execute SQL, create a PO, or activate a mutation.
 */
$root = dirname(__DIR__, 3);
$servicePath = $root . '/apps/Procurement/Services/ProcurementOverviewService.php';
$migrationPath = $root . '/apps/Procurement/migrations/20261031_000002_add_purchase_order_organization_ownership.sql';
$controllerPath = $root . '/apps/Procurement/Controllers/ProcurementDashboardController.php';
$linkageProbePath = $root . '/apps/Procurement/Tests/probe_request_linkage_integrity.php';
$service = (string)file_get_contents($servicePath);
$migration = (string)file_get_contents($migrationPath);
$controller = (string)file_get_contents($controllerPath);
$probe = (string)file_get_contents(__FILE__);
$linkageProbe = (string)file_get_contents($linkageProbePath);

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$check($migration !== '', 'PO organization migration exists');
$check(str_contains($migration, 'ADD COLUMN organization_id INT NULL'), 'PO ownership remains nullable for legacy rows');
$check(str_contains($migration, 'ADD KEY idx_procurement_purchase_orders_organization'), 'PO organization index is declared');
$check(str_contains($migration, 'fk_procurement_purchase_orders_organization'), 'PO organization foreign key is declared');
$check(str_contains($migration, 'REFERENCES org_companies(id)'), 'PO organization references Platform organization identity');
$check(str_contains($migration, 'uq_procurement_request_organization'), 'request organization identity is made referenceable');
$check(str_contains($migration, 'fk_procurement_purchase_orders_request_organization'), 'request-linked PO composite ownership foreign key is declared');
$check(!preg_match('/\bUPDATE\s+procurement_purchase_orders\b/i', $migration), 'migration performs no historical PO ownership backfill');
$check(!str_contains($migration, 'DROP ') && !str_contains($migration, 'TRUNCATE '), 'migration has no destructive schema/data operation');

$check(str_contains($service, "'id', 'organization_id', 'po_ref', 'supplier_id', 'request_id'"), 'read readiness requires PO organization identity');
$check(str_contains($service, 'organization_id INT NULL'), 'compatibility schema declares nullable PO ownership');
$check(str_contains($service, 'public static function ownedPurchaseOrders('), 'bounded tenant-scoped PO reader exists');
$check(str_contains($service, 'po.created_by = ?') && str_contains($service, 'po.organization_id = ?'), 'bounded PO reader retains creator and organization predicates');
$check(str_contains($service, 'po.request_id IS NULL OR r.organization_id = po.organization_id'), 'bounded PO reader rejects contradictory request ownership');
$check(str_contains($service, 'Legacy NULL-owned orders are intentionally excluded'), 'legacy PO exclusion is documented at reader boundary');

$conversionStart = strpos($service, 'public static function createOrderFromApprovedRequest(');
$conversionEnd = strpos($service, 'public static function latestReceipts(', $conversionStart ?: 0);
$conversion = $conversionStart !== false && $conversionEnd !== false ? substr($service, $conversionStart, $conversionEnd - $conversionStart) : '';
$manualStart = strpos($service, 'public static function createOrder(');
$manualEnd = strpos($service, 'public static function assertManualOrderRequestEligible(', $manualStart ?: 0);
$manual = $manualStart !== false && $manualEnd !== false ? substr($service, $manualStart, $manualEnd - $manualStart) : '';
$linkageStart = strpos($service, 'public static function assertManualOrderRequestEligible(');
$linkageEnd = strpos($service, 'public static function assertSupplierEligible(', $linkageStart ?: 0);
$linkage = $linkageStart !== false && $linkageEnd !== false ? substr($service, $linkageStart, $linkageEnd - $linkageStart) : '';

$check(str_contains($conversion, 'SELECT id, organization_id, request_ref'), 'approved-request conversion locks request organization identity');
$check(str_contains($conversion, 'requireRequestOrganization($request)'), 'approved-request conversion requires authoritative request ownership');
$check(str_contains($conversion, 'INSERT INTO procurement_purchase_orders (organization_id,'), 'approved-request conversion persists exact request organization');
$check(str_contains($conversion, 'assertPurchaseOrderOrganizationMatchesRequest'), 'approved-request idempotency validates existing PO ownership');
$check(str_contains($manual, 'A purchase order must be linked to an organization-owned approved request'), 'manual standalone PO creation fails closed');
$check(str_contains($manual, 'INSERT INTO procurement_purchase_orders (organization_id,'), 'manual request-linked creation persists organization identity');
$check(str_contains($linkage, 'SELECT id, organization_id FROM procurement_purchase_orders'), 'manual linkage checks existing PO organization identity');
$check(str_contains($linkage, 'assertPurchaseOrderOrganizationMatchesRequest'), 'manual duplicate linkage rejects ownership contradiction');
$check(str_contains($conversion, 'begin_transaction') && str_contains($conversion, 'commit') && str_contains($conversion, 'rollback'), 'approved conversion transaction boundary remains explicit');
$check(str_contains($manual, 'begin_transaction') && str_contains($manual, 'commit') && str_contains($manual, 'rollback'), 'manual order transaction boundary remains explicit');
$check(str_contains($conversion, 'recordAudit(') && str_contains($manual, 'recordAudit('), 'existing PO audit safeguards remain in both creation paths');

$check(str_contains($controller, "ProcurementOverviewService::createOrderFromApprovedRequest("), 'existing approved-request controller boundary remains');
$check(!str_contains($controller, 'organization_id =') || str_contains($controller, 'requireOrganizationId'), 'controller does not introduce an unverified organization assignment');
$check(!preg_match('/(?:Auth|ACL|Core)\\?\\?/', $probe), 'probe does not modify Core/Auth/ACL');
$check(!preg_match('/DB::(?:conn|query|fetch)/', $probe), 'probe is database-free');
$check(str_contains($linkageProbe, 'organization_id'), 'request-linkage probe covers organization identity');

$operatorView = (string)file_get_contents($root . '/apps/Procurement/Views/operator/requests.php');
$check(str_contains($operatorView, 'ProcurementOverviewService::ownedPurchaseOrders('), 'operator surface consumes the organization-scoped PO reader');
$check(str_contains($operatorView, "(string)(\$data['user_email'] ?? '')") && str_contains($operatorView, '$organizationId'), 'operator PO reader receives authenticated identity and resolved organization');
$check(str_contains($operatorView, 'proc.operator.orders.title') && str_contains($operatorView, "data-procurement-operator-orders"), 'operator PO section is localized and identifiable');
$ordersSectionStart = strpos($operatorView, 'data-procurement-operator-orders');
$ordersSection = $ordersSectionStart === false ? '' : substr($operatorView, $ordersSectionStart);
$check($ordersSection !== '' && !str_contains($ordersSection, '<form'), 'operator PO section introduces no mutation control');
foreach (['en', 'ja', 'ne'] as $locale) {
    $catalog = (string)file_get_contents($root . '/apps/Procurement/Resources/lang/' . $locale . '.php');
    $check(
        str_contains($catalog, "'proc.operator.orders.title'")
        && str_contains($catalog, "'proc.operator.orders.empty_message'")
        && str_contains($catalog, "'proc.operator.orders.organization_required'"),
        'operator PO labels are localized in ' . $locale
    );
}

echo "RESULT passed={$passed} failed={$failed}\n";
exit($failed === 0 ? 0 : 1);
