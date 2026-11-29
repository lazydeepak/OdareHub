<?php
declare(strict_types=1);

/**
 * Database-free IPM-019 source-contract probe.
 *
 * It verifies the read seam statically and deliberately does not load the
 * application bootstrap, connect to a database, or execute SQL.
 */
$root = dirname(__DIR__, 5);
$ipm = $root . '/apps/Manufacturing/modules/InjectionMolding';
$servicePath = $ipm . '/Services/MoldRevisionReadService.php';
$exceptionPath = $ipm . '/Services/MoldRevisionReadException.php';
$service = (string)file_get_contents($servicePath);
$exception = (string)file_get_contents($exceptionPath);
$contract = (string)file_get_contents($root . '/docs/architecture/ipm/ipm-018-mold-revision-organization-consistency.md');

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

$check(is_file($servicePath), 'organization-scoped mold revision read service exists');
$check(is_file($exceptionPath), 'internal read failure exception exists');
$check(
    str_contains($service, 'OrganizationMembershipContext')
        && str_contains($service, '?OrganizationMembershipContext $context'),
    'read methods require nullable opaque membership context'
);
$check(
    str_contains($service, 'findByRevisionId(')
        && str_contains($service, 'listForMold('),
    'service exposes individual lookup and bounded mold listing'
);
$check(
    str_contains($service, 'private const DEFAULT_LIMIT = 50')
        && str_contains($service, 'private const MAX_LIMIT = 100')
        && str_contains($service, 'private const MAX_OFFSET = 100000'),
    'listing has explicit bounded pagination limits'
);
$check(
    str_contains($service, 'revision_id')
        && str_contains($service, 'updated_at')
        && !str_contains($service, 'SELECT *')
        && !str_contains($service, 'r.*'),
    'queries use an explicit revision field projection'
);
$check(
    substr_count($service, 'ipm_mold_revisions r') >= 2
        && substr_count($service, 'part_molds m') >= 2
        && substr_count($service, 'm.organization_id=r.organization_id') >= 2,
    'authoritative revision queries join canonical mold and revision ownership equality'
);
$check(
    substr_count($service, 'r.organization_id=?') >= 2
        && substr_count($service, 'm.organization_id=?') >= 2
        && substr_count($service, 'r.mold_id=?') >= 2,
    'individual and list queries apply direct mold and organization predicates'
);
$check(
    str_contains($service, 'r.revision_id=?')
        && str_contains($service, 'm.id=?')
        && str_contains($service, 'LIMIT 1'),
    'individual lookup scopes revision and canonical mold identity'
);
$check(
    str_contains($service, 'ORDER BY r.revision_no DESC, r.revision_id DESC')
        && str_contains($service, 'LIMIT ? OFFSET ?'),
    'listing has deterministic ordering and parameterized pagination'
);
$check(
    str_contains($service, '$limit + 1')
        && str_contains($service, 'array_pop($rows)')
        && str_contains($service, "'has_more'"),
    'pagination metadata is derived from the bounded scoped page'
);
$check(
    !str_contains($service, 'COUNT(')
        && !str_contains($service, 'SELECT COUNT')
        && !str_contains($service, 'SELECT id FROM ipm_mold_revisions'),
    'listing has no global count or unscoped metadata query'
);
$check(
    str_contains($service, 'return null;')
        && str_contains($service, 'return self::emptyPage')
        && str_contains($service, 'usableContext'),
    'missing or malformed context and identities fail closed before SQL'
);
$check(
    str_contains($service, 'MoldRevisionReadException')
        && substr_count($service, 'catch (\\Throwable $e)') >= 3
        && !str_contains($service, '$e->getMessage()'),
    'database failures are distinguished without exposing database details'
);
$check(
    str_contains($service, 'status')
        && !str_contains($service, "status = 'released'")
        && !str_contains($service, "status === 'released'"),
    'stored lifecycle states are projected without selecting an assumed current state'
);
$check(
    !preg_match('/INSERT\\s+INTO|UPDATE\\s+ipm_mold_revisions|DELETE\\s+FROM/i', $service)
        && !str_contains($service, 'begin_transaction')
        && !str_contains($service, 'commit()'),
    'service is read-only with no revision mutation or transaction authority'
);
$check(
    !str_contains($service, 'Part360')
        && !str_contains($service, 'ProductsController')
        && !str_contains($service, 'routes.php'),
    'service remains disconnected from Part 360, controllers, and routes'
);
$check(
    str_contains($exception, 'extends \\RuntimeException')
        && str_contains($service, 'MoldRevisionReadException'),
    'internal database failure has a dedicated non-disclosing error boundary'
);
$check(
    str_contains($contract, 'read-only')
        && str_contains($contract, 'context-scoped revision lookup contract/projection')
        && str_contains($contract, 'no revision runtime workflow'),
    'IPM-018 authorizes this read-only milestone without activating workflows'
);
$check(
    str_contains($contract, 'membership context')
        && str_contains($contract, 'part_molds.organization_id')
        && str_contains($contract, 'ipm_mold_revisions.organization_id'),
    'service contract remains bound to the IPM-018 ownership invariant'
);

echo "IPM-019 mold revision read-service probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
