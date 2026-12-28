<?php

declare(strict_types=1);

/**
 * Database-free IPM-016 context-delivery integration probe.
 *
 * This verifies that both mold forms and both route aliases deliver an
 * explicit organization selection to the existing IPM-015 admission seam.
 * The activation gate remains disabled, so no schema setup or mutation runs.
 */
$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);

require_once $root . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Platform/modules/Organization/Contracts/OrganizationMembershipRepositoryContract.php';
require_once $root . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once $root . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php';

$repo = new class () implements \Plugins\Organization\Contracts\OrganizationMembershipRepositoryContract {
    /** @var array<int,array<string,mixed>> */
    public array $evidence;

    /** @param array<int,array<string,mixed>> $evidence */
    public function __construct(array $evidence = [])
    {
        $this->evidence = $evidence;
    }

    public function listEvidenceForUser(int $userId, \DateTimeInterface $observedAt): array
    {
        return array_values(array_filter(
            $this->evidence,
            static fn (array $row): bool => ($row['user_id'] ?? null) === $userId
        ));
    }

    public function findById(int $membershipId): ?array
    {
        return null;
    }
    public function create(array $command): array
    {
        return ['ok' => false];
    }
    public function activate(int $membershipId, int $actorUserId, \DateTimeInterface $observedAt): array
    {
        return ['ok' => false];
    }
    public function revoke(int $membershipId, int $actorUserId, \DateTimeInterface $observedAt, string $reason): array
    {
        return ['ok' => false];
    }
    public function replaceActive(int $userId, int $organizationId, array $command, int $actorUserId, \DateTimeInterface $observedAt): array
    {
        return ['ok' => false];
    }
};

$activeEvidence = static function (int $userId, int $organizationId): array {
    return [
        'user_id' => $userId,
        'organization_id' => $organizationId,
        'status' => 'active',
        'is_active' => true,
        'is_revoked' => false,
        'organization_is_active' => true,
        'valid_from' => null,
        'valid_until' => null,
    ];
};

$repo->evidence = [$activeEvidence(9001, 41), $activeEvidence(9001, 42)];
$user = static fn (): array => ['id' => 9001];
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

$view = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Views/part_360.php');
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Controllers/ProductsController.php');
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/routes.php');

$check(
    \Plugins\Products\Services\ProductMoldMutationAdmission::isRuntimeActivationEnabled() === false,
    'IPM-015 runtime activation remains disabled'
);
$check(
    substr_count($view, 'name="organization_id"') >= 2,
    'creation and deletion forms deliver explicit organization selection'
);
$check(
    substr_count($view, 'type="hidden" name="organization_id"') >= 2
        && str_contains($view, '$moldOrganizationId'),
    'both mold mutation forms carry only the server-resolved organization selection'
);
$check(
    !str_contains($view, 'name="mold_organization_id"')
        && !str_contains($view, 'name="owner_organization_id"'),
    'forms expose no client-owned mold organization field'
);
$check(
    substr_count($routes, "post('/apps/manufacturing/products/molds/add'") === 1
        && substr_count($routes, "post('/products/molds/add'") === 1,
    'canonical and compatibility creation aliases remain registered'
);
$check(
    substr_count($routes, "post('/apps/manufacturing/products/molds/delete'") === 1
        && substr_count($routes, "post('/products/molds/delete'") === 1,
    'canonical and compatibility deletion aliases remain registered'
);
$check(
    substr_count($routes, '$_POST[\'organization_id\'] ?? null') >= 1,
    'deletion route aliases forward the shared organization selection'
);
$check(
    str_contains($controller, 'ProductMoldMutationAdmission::admitCreation($input)')
        && str_contains($controller, 'ProductMoldMutationAdmission::admitDeletion('),
    'both handlers forward delivered context to the existing admission boundary'
);
$check(
    str_contains($controller, 'self::assertCanEditLeadSections'),
    'lead/admin assignment restriction remains before mold admission'
);
$check(
    substr_count($routes, "Auth::requireCsrf((string)(\$_POST['csrf'] ?? ''))") >= 2,
    'both mutation route families retain CSRF admission'
);

$creation = \Plugins\Products\Services\ProductMoldMutationAdmission::admitCreation(
    ['organization_id' => '41', 'product_id' => 3],
    $user,
    $repo
);
$check(($creation['allowed'] ?? false) === true, 'authorized creation selection resolves');
$check(($creation['context']?->organizationId() ?? 0) === 41, 'creation receives selected opaque context');

$switch = \Plugins\Products\Services\ProductMoldMutationAdmission::admitCreation(
    ['organization_id' => '42', 'product_id' => 3],
    $user,
    $repo
);
$check(($switch['allowed'] ?? false) === true && ($switch['context']?->organizationId() ?? 0) === 42, 'organization switching re-resolves per request');
$check(($creation['context']?->organizationId() ?? 0) !== ($switch['context']?->organizationId() ?? 0), 'switched request does not reuse prior context');

foreach ([null, '', '0', 0, true, [], '41.0', ' 41'] as $selection) {
    $result = \Plugins\Products\Services\ProductMoldMutationAdmission::admitCreation(
        ['organization_id' => $selection],
        $user,
        $repo
    );
    $check(($result['allowed'] ?? true) === false, 'missing or malformed context fails closed');
}

$unauthorized = \Plugins\Products\Services\ProductMoldMutationAdmission::admitCreation(
    ['organization_id' => 99],
    $user,
    $repo
);
$check(($unauthorized['allowed'] ?? true) === false, 'unauthorized organization selection is denied');

$ownedDeletion = \Plugins\Products\Services\ProductMoldMutationAdmission::admitDeletion(
    ['id' => 7, 'product_id' => 3, 'organization_id' => 41],
    41,
    $user,
    $repo
);
$check(($ownedDeletion['allowed'] ?? false) === true, 'authorized deletion selection resolves');
$check(($ownedDeletion['context']?->organizationId() ?? 0) === 41, 'deletion receives selected opaque context');

$repo->evidence = [
    $activeEvidence(9001, 41),
    array_merge($activeEvidence(9001, 42), ['is_revoked' => true]),
];
$stale = \Plugins\Products\Services\ProductMoldMutationAdmission::admitDeletion(
    ['id' => 7, 'product_id' => 3, 'organization_id' => 42],
    42,
    $user,
    $repo
);
$check(($stale['allowed'] ?? true) === false, 'stale revoked organization context is denied');
$check(($stale['mold'] ?? null) === null, 'stale denial does not disclose mold details');

$crossOrganization = \Plugins\Products\Services\ProductMoldMutationAdmission::admitDeletion(
    ['id' => 7, 'product_id' => 3, 'organization_id' => 42],
    41,
    $user,
    $repo
);
$check(($crossOrganization['allowed'] ?? true) === false, 'cross-organization mold deletion is denied');
$check(($crossOrganization['mold'] ?? null) === null, 'cross-organization denial is non-disclosing');

echo "IPM-016 mold organization-context delivery probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
