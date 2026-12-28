<?php
declare(strict_types=1);

/**
 * Database-free structural probe for the QRCode active-product options
 * read delegation (Pass 205, ownership map F7). Asserts the QRCode
 * product list delegates to the Manufacturing-owned
 * ProductReadService::activeProductOptions contract instead of querying
 * the products table directly. The read service itself is
 * org-scoped-by-design for membership reads; the options list is the
 * documented admin-utility exception behind admin-gated QR routes.
 */

$root = dirname(__DIR__, 5);
$controller = (string)file_get_contents($root . '/apps/Platform/modules/QRCode/Controllers/QRCodeController.php');
$readService = (string)file_get_contents($root . '/apps/Catalog/Services/ProductReadService.php');

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$productsPos = strpos($controller, 'function products()');
$productsEnd = $productsPos === false ? false : strpos($controller, 'function findProduct', $productsPos);
$productsSegment = ($productsPos === false || $productsEnd === false) ? '' : substr($controller, $productsPos, $productsEnd - $productsPos);
$check(str_contains($productsSegment, 'ProductReadService::activeProductOptions'), 'QRCode product list delegates to the Manufacturing-owned read contract');
$check(!str_contains($productsSegment, 'FROM products'), 'QRCode product list no longer queries the products table directly');
$check(str_contains($readService, 'function activeProductOptions'), 'Products-owned active options read exists for admin utilities');
$check(str_contains($readService, 'WHERE is_active = 1 ORDER BY parts_name ASC LIMIT 1000'), 'options read preserves the established bounded active-only ordering');

$check(str_contains($readService, 'Product Catalog') && str_contains($readService, 'Catalog App owns'), 'catalog ownership terms documented on the read seam (Pass 231)');
$check(str_contains($readService, 'function labelsByIds'), 'org-scoped batch label read exists on the catalog seam (Pass 227)');
$reportService = (string)file_get_contents($root . '/apps/Procurement/Services/ProcurementReportService.php');
$check(!str_contains($reportService, 'JOIN products'), 'Procurement reports no longer JOIN the products master directly (Pass 227)');
$check(str_contains($reportService, 'fillProductLabels'), 'Procurement reports fill labels through the catalog seam (Pass 227)');

$shim = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Services/ProductReadService.php');
$check(str_contains($shim, 'Apps\\Catalog\\Services\\ProductReadService'), 'Manufacturing ProductReadService is a Catalog compatibility shim (Pass 231)');
$check(str_contains($readService, 'findAnyById') && str_contains($readService, 'adminLabelsByIds') && str_contains($readService, 'countActiveProducts'), 'admin-utility catalog reads exist for QRCode (Pass 231)');
$qrcode = (string)file_get_contents($root . '/apps/Platform/modules/QRCode/Controllers/QRCodeController.php');
$check(!str_contains($qrcode, 'FROM products') && !str_contains($qrcode, 'JOIN products'), 'QRCode no longer queries the products master directly (Pass 231)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
