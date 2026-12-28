<?php

declare(strict_types=1);

namespace Apps\Catalog\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;
use Apps\Catalog\Services\ProductOrganizationScope;
use Apps\Catalog\Services\ProductWriteService;
use Apps\Platform\Services\OrganizationMembershipContext;

require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductWriteService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

/**
 * Catalog-owned product management screens (Pass 232).
 *
 * Master-data CRUD only. Manufacturing-specific sections (Part 360,
 * molds, material maps, machine compatibility, responsible users,
 * item refs) remain in the Manufacturing Products module.
 * Organization scope is resolved through the Catalog-owned scope
 * adapter; foreign-organization products are never listed or edits
 * refused. Legacy NULL-owned products stay manageable by
 * manage-gated catalog users without a context (prior behavior).
 */
final class ProductsController
{
    public static function index(View $view): void
    {
        $user = Auth::user();
        $organizations = self::userOrganizations((int)($user['id'] ?? 0));
        $requestedOrgId = (int)($_GET['organization_id'] ?? 0);
        $context = null;
        $rows = [];
        $denied = false;
        if ($requestedOrgId > 0) {
            $scope = ProductOrganizationScope::resolve($requestedOrgId);
            if (($scope['allowed'] ?? false) === true && ($scope['context'] ?? null) instanceof OrganizationMembershipContext) {
                $context = $scope['context'];
                $rows = DB::fetchAll(
                    'SELECT * FROM products WHERE organization_id = ? ORDER BY parts_name ASC, id ASC LIMIT 500',
                    [$context->organizationId()]
                ) ?: [];
            } else {
                $denied = true;
            }
        }

        $view->render('catalog::products/index.php', [
            'pageTitle' => (string)t('catalog.products.title'),
            'rows' => $rows,
            'organizations' => $organizations,
            'organization_id' => $context?->organizationId() ?? $requestedOrgId,
            'denied' => $denied,
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
        ]);
    }

    public static function addForm(View $view): void
    {
        $view->render('catalog::products/add.php', [
            'pageTitle' => (string)t('catalog.products.add_title'),
            'organizations' => self::userOrganizations((int)(Auth::user()['id'] ?? 0)),
            'organization_id' => (int)($_GET['organization_id'] ?? 0),
            'error' => (string)($_GET['err'] ?? ''),
            'csrf' => self::csrfToken(),
        ]);
    }

    public static function create(array $input): void
    {
        $context = self::resolveContext($input['organization_id'] ?? null);
        if (!$context instanceof OrganizationMembershipContext) {
            self::redirect('/apps/catalog/products/add', 'err', (string)t('catalog.products.org_required'));
        }
        $data = self::sanitize($input);
        if ($data['parts_name'] === '' || $data['parts_number'] === '') {
            self::redirect('/apps/catalog/products/add?organization_id=' . $context->organizationId(), 'err', (string)t('catalog.products.identity_required'));
        }
        try {
            ProductWriteService::create($data, $context);
        } catch (\Throwable $e) {
            self::redirect('/apps/catalog/products/add?organization_id=' . $context->organizationId(), 'err', (string)t('catalog.products.create_failed') . ' ' . $e->getMessage());
        }
        self::redirect('/apps/catalog/products?organization_id=' . $context->organizationId(), 'ok', (string)t('catalog.products.created'));
    }

    public static function editForm(View $view, int $id): void
    {
        [$row, $context] = self::loadEditableProduct($id);
        if (!is_array($row)) {
            self::redirect('/apps/catalog/products', 'err', (string)t('catalog.products.not_found_or_denied'));
        }
        $view->render('catalog::products/edit.php', [
            'pageTitle' => (string)t('catalog.products.edit_title'),
            'row' => $row,
            'organization_id' => $context?->organizationId() ?? 0,
            'error' => (string)($_GET['err'] ?? ''),
            'csrf' => self::csrfToken(),
        ]);
    }

    public static function update(array $input): void
    {
        $id = (int)($input['id'] ?? 0);
        [$row, $context] = self::loadEditableProduct($id);
        if (!is_array($row)) {
            self::redirect('/apps/catalog/products', 'err', (string)t('catalog.products.not_found_or_denied'));
        }
        $data = self::sanitize($input);
        if ($data['parts_name'] === '' || $data['parts_number'] === '') {
            self::redirect('/apps/catalog/products/edit?id=' . $id, 'err', (string)t('catalog.products.identity_required'));
        }
        try {
            ProductWriteService::updateById($id, $data, $context);
        } catch (\Throwable $e) {
            self::redirect('/apps/catalog/products/edit?id=' . $id, 'err', (string)t('catalog.products.update_failed') . ' ' . $e->getMessage());
        }
        $orgQuery = $context !== null ? '?organization_id=' . $context->organizationId() : '';
        self::redirect('/apps/catalog/products' . $orgQuery, 'ok', (string)t('catalog.products.updated'));
    }

    public static function delete(int $id): void
    {
        [$row, $context] = self::loadEditableProduct($id);
        if (!is_array($row)) {
            self::redirect('/apps/catalog/products', 'err', (string)t('catalog.products.not_found_or_denied'));
        }
        try {
            ProductWriteService::deleteById($id, $context);
        } catch (\Throwable $e) {
            self::redirect('/apps/catalog/products', 'err', (string)t('catalog.products.delete_failed') . ' ' . $e->getMessage());
        }
        $orgQuery = $context !== null ? '?organization_id=' . $context->organizationId() : '';
        self::redirect('/apps/catalog/products' . $orgQuery, 'ok', (string)t('catalog.products.deleted'));
    }

    public static function setActiveState(int $id, bool $isActive): void
    {
        [$row, $context] = self::loadEditableProduct($id);
        if (!is_array($row)) {
            self::redirect('/apps/catalog/products', 'err', (string)t('catalog.products.not_found_or_denied'));
        }
        try {
            ProductWriteService::setActiveStateById($id, $isActive, $context);
        } catch (\Throwable $e) {
            self::redirect('/apps/catalog/products', 'err', (string)t('catalog.products.update_failed') . ' ' . $e->getMessage());
        }
        $orgQuery = $context !== null ? '?organization_id=' . $context->organizationId() : '';
        self::redirect('/apps/catalog/products' . $orgQuery, 'ok', (string)t($isActive ? 'catalog.products.activated' : 'catalog.products.deactivated'));
    }

    public static function importForm(View $view): void
    {
        $view->render('catalog::products/import.php', [
            'pageTitle' => (string)t('catalog.products.import_title'),
            'organizations' => self::userOrganizations((int)(Auth::user()['id'] ?? 0)),
            'organization_id' => (int)($_GET['organization_id'] ?? 0),
            'error' => (string)($_GET['err'] ?? ''),
            'csrf' => self::csrfToken(),
        ]);
    }

    public static function importCsv($file, mixed $requestedOrganizationId = null): void
    {
        $context = self::resolveContext($requestedOrganizationId);
        if (!$context instanceof OrganizationMembershipContext) {
            self::redirect('/apps/catalog/products/import', 'err', (string)t('catalog.products.org_required'));
        }
        if (!is_array($file) || (int)($file['error'] ?? 1) !== 0) {
            self::redirect('/apps/catalog/products/import?organization_id=' . $context->organizationId(), 'err', (string)t('catalog.products.import_upload_failed'));
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            self::redirect('/apps/catalog/products/import?organization_id=' . $context->organizationId(), 'err', (string)t('catalog.products.import_invalid_file'));
        }
        $fh = fopen($tmp, 'rb');
        if (!$fh) {
            self::redirect('/apps/catalog/products/import?organization_id=' . $context->organizationId(), 'err', (string)t('catalog.products.import_invalid_file'));
        }

        $rowNo = 0;
        $inserted = 0;
        $skipped = 0;
        $conn = DB::conn();
        $conn->begin_transaction();
        while (($row = fgetcsv($fh)) !== false) {
            $rowNo++;
            if ($rowNo === 1 && self::looksLikeHeader($row)) {
                continue;
            }
            $partsName = trim((string)($row[0] ?? ''));
            $partsNumber = trim((string)($row[1] ?? ''));
            if ($partsName === '' || $partsNumber === '') {
                $skipped++;
                continue;
            }
            $extended = count($row) >= 8;
            $columns = [
                'parts_name' => $partsName,
                'parts_number' => $partsNumber,
                'model' => trim((string)($row[2] ?? '')),
                'producer' => trim((string)($row[3] ?? '')),
                'lead' => trim((string)($row[4] ?? '')),
                'cycle_time' => self::nullableFloat($extended ? ($row[5] ?? null) : null),
                'notes' => trim((string)($row[$extended ? 6 : 5] ?? '')),
                'is_active' => (int)(((string)($row[$extended ? 7 : 6] ?? '1')) !== '0'),
                'supply_mode' => self::normalizeSupplyMode((string)($row[8] ?? '')),
                'fulfillment_mode' => self::normalizeFulfillmentMode((string)($row[9] ?? '')),
                'requires_ipm_qc' => self::normalizeFlag($row[10] ?? null) ? 1 : 0,
                'default_supplier' => trim((string)($row[11] ?? '')),
                'stocked_at_ipm' => self::normalizeFlag($row[12] ?? null) ? 1 : 0,
                'default_procurement_lead_days' => self::nullableFloat($row[13] ?? null),
                'default_supply_note' => trim((string)($row[14] ?? '')),
            ];
            try {
                ProductWriteService::upsertOwned($columns, $context);
                $inserted++;
            } catch (\Throwable $e) {
                if (str_starts_with($e->getMessage(), 'Product ownership conflict')) {
                    $conn->rollback();
                    fclose($fh);
                    self::redirect('/apps/catalog/products/import?organization_id=' . $context->organizationId(), 'err', $e->getMessage());
                }
                $skipped++;
            }
        }
        fclose($fh);
        $conn->commit();
        self::redirect(
            '/apps/catalog/products?organization_id=' . $context->organizationId(),
            'ok',
            (string)t('catalog.products.import_complete') . " {$inserted} / {$skipped}"
        );
    }

    public static function exportCsv(int $organizationId): void
    {
        $context = self::resolveContext($organizationId);
        if (!$context instanceof OrganizationMembershipContext) {
            http_response_code(403);
            echo 'Access denied.';
            return;
        }
        $columns = ['id', 'parts_name', 'parts_number', 'model', 'producer', 'lead', 'cycle_time', 'qc_time_per_item', 'notes', 'is_active', 'supply_mode', 'fulfillment_mode', 'requires_ipm_qc', 'organization_id'];
        $rows = DB::fetchAll(
            'SELECT ' . implode(', ', $columns) . ' FROM products WHERE organization_id = ? ORDER BY parts_name ASC, id ASC LIMIT 5000',
            [$context->organizationId()]
        ) ?: [];
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="catalog-products.csv"');
        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }
        fputcsv($out, $columns);
        foreach ($rows as $row) {
            $cells = [];
            foreach ($columns as $column) {
                $value = is_array($row) ? ($row[$column] ?? null) : null;
                $cells[] = self::csvCell($value);
            }
            fputcsv($out, $cells);
        }
        fclose($out);
    }

    /**
     * @return array{0:array<string,mixed>|null,1:OrganizationMembershipContext|null}
     */
    private static function loadEditableProduct(int $id): array
    {
        if ($id <= 0) {
            return [null, null];
        }
        $row = DB::fetchOne('SELECT * FROM products WHERE id=? LIMIT 1', [$id]);
        if (!is_array($row)) {
            return [null, null];
        }
        $ownerId = (int)($row['organization_id'] ?? 0);
        if ($ownerId <= 0) {
            // Legacy NULL-owned product: manage-gated catalog users may
            // still administer it (prior Manufacturing behavior).
            return [$row, null];
        }
        $context = self::resolveContext($ownerId);
        if (!$context instanceof OrganizationMembershipContext) {
            return [null, null];
        }
        return [$row, $context];
    }

    private static function resolveContext(mixed $requestedOrganizationId): ?OrganizationMembershipContext
    {
        $scope = ProductOrganizationScope::resolve($requestedOrganizationId);
        if (($scope['allowed'] ?? false) !== true || !($scope['context'] ?? null) instanceof OrganizationMembershipContext) {
            return null;
        }
        return $scope['context'];
    }

    /**
     * @return array<int,array{organization_id:int,company_name:string}>
     */
    private static function userOrganizations(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        try {
            $repository = new \Plugins\Organization\Services\OrganizationMembershipRepository();
            $evidence = $repository->listEvidenceForUser($userId, new \DateTimeImmutable());
        } catch (\Throwable) {
            return [];
        }
        $organizations = [];
        foreach ($evidence as $entry) {
            if (!is_array($entry) || ($entry['is_active'] ?? false) !== true) {
                continue;
            }
            $organizationId = (int)($entry['organization_id'] ?? 0);
            if ($organizationId > 0 && !isset($organizations[$organizationId])) {
                $organizations[$organizationId] = ['organization_id' => $organizationId, 'company_name' => 'Organization #' . $organizationId];
            }
        }
        if ($organizations !== []) {
            try {
                $ids = array_keys($organizations);
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $rows = DB::fetchAll("SELECT id, company_name FROM org_companies WHERE id IN ({$placeholders})", $ids) ?: [];
                foreach ($rows as $row) {
                    if (is_array($row) && isset($row['id'])) {
                        $organizations[(int)$row['id']]['company_name'] = (string)($row['company_name'] ?? $organizations[(int)$row['id']]['company_name']);
                    }
                }
            } catch (\Throwable) {
                // Display names are optional; ids remain usable.
            }
        }
        return array_values($organizations);
    }

    /**
     * @param array<int,mixed> $values
     * @return array<string,mixed>
     */
    private static function sanitize(array $input): array
    {
        return [
            'parts_name' => trim((string)($input['parts_name'] ?? '')),
            'parts_number' => trim((string)($input['parts_number'] ?? '')),
            'model' => trim((string)($input['model'] ?? '')),
            'producer' => trim((string)($input['producer'] ?? '')),
            'lead' => trim((string)($input['lead'] ?? '')),
            'cycle_time' => self::nullableFloat($input['cycle_time'] ?? null),
            'qc_time_per_item' => self::nullableFloat($input['qc_time_per_item'] ?? null),
            'notes' => trim((string)($input['notes'] ?? '')),
            'is_active' => (int)(((string)($input['is_active'] ?? '1')) !== '0'),
            'supply_mode' => self::normalizeSupplyMode((string)($input['supply_mode'] ?? '')),
            'fulfillment_mode' => self::normalizeFulfillmentMode((string)($input['fulfillment_mode'] ?? '')),
            'requires_ipm_qc' => self::normalizeFlag($input['requires_ipm_qc'] ?? null) ? 1 : 0,
            'default_supplier' => trim((string)($input['default_supplier'] ?? '')),
            'stocked_at_ipm' => self::normalizeFlag($input['stocked_at_ipm'] ?? null) ? 1 : 0,
            'default_procurement_lead_days' => self::nullableFloat($input['default_procurement_lead_days'] ?? null),
            'default_supply_note' => trim((string)($input['default_supply_note'] ?? '')),
            'requires_assembly' => (int)(((string)($input['requires_assembly'] ?? '0')) !== '0'),
            'requires_processing' => self::normalizeFlag($input['requires_processing'] ?? '1') ? 1 : 0,
        ];
    }

    private static function normalizeSupplyMode(string $mode): string
    {
        return match (strtolower(trim($mode))) {
            'third_party', 'hybrid' => strtolower(trim($mode)),
            default => 'in_house',
        };
    }

    private static function normalizeFulfillmentMode(string $mode): string
    {
        return match (strtolower(trim($mode))) {
            'third_party_to_destination' => 'third_party_to_destination',
            'third_party_to_company_to_destination' => 'third_party_to_company_to_destination',
            'direct_supplier' => 'third_party_to_destination',
            'mixed' => 'third_party_to_company_to_destination',
            default => 'company_to_destination',
        };
    }

    private static function normalizeFlag(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }
        if (is_bool($value)) {
            return $value;
        }
        return !in_array(strtolower(trim((string)$value)), ['0', 'false', 'no', 'off'], true);
    }

    private static function nullableFloat(mixed $value): ?float
    {
        if ($value === null || (string)$value === '' || !is_numeric($value)) {
            return null;
        }
        return max(0, (float)$value);
    }

    private static function csvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_int($value) || is_float($value) || is_bool($value)) {
            return (string)$value;
        }
        $cell = (string)$value;
        if (is_numeric($cell)) {
            return $cell;
        }
        return preg_match('/^[=+@\-\t\r]/', $cell) === 1 ? "'" . $cell : $cell;
    }

    /**
     * @param array<int,mixed> $row
     */
    private static function looksLikeHeader(array $row): bool
    {
        $first = strtolower(trim((string)($row[0] ?? '')));
        $second = strtolower(trim((string)($row[1] ?? '')));
        return str_contains($first, 'part') && str_contains($second, 'number');
    }

    private static function csrfToken(): string
    {
        return method_exists(Auth::class, 'csrfToken') ? (string)Auth::csrfToken() : '';
    }

    private static function redirect(string $path, string $key, string $message): void
    {
        $separator = str_contains($path, '?') ? '&' : '?';
        header('Location: ' . $path . $separator . $key . '=' . rawurlencode($message));
        exit;
    }
}
