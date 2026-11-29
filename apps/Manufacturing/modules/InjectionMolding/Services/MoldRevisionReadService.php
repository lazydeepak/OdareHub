<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

require_once __DIR__ . '/MoldRevisionReadException.php';

/**
 * Internal, organization-scoped read seam for the IPM revision foundation.
 *
 * The caller must provide opaque Platform membership evidence. This service
 * does not resolve request organization input, count globally visible rows,
 * retrieve unscoped revisions, or apply ownership filtering after retrieval.
 * It remains disconnected from routes, controllers, UI, Part 360, and writes.
 */
final class MoldRevisionReadService
{
    private const DEFAULT_LIMIT = 50;
    private const MAX_LIMIT = 100;
    private const MAX_OFFSET = 100000;

    /**
     * Explicit persisted revision projection; wildcard selection is forbidden.
     */
    private const REVISION_PROJECTION = <<<'SQL'
r.revision_id,
r.mold_id,
r.organization_id,
r.revision_no,
r.status,
r.cavity_count,
r.is_family_mold,
r.tool_weight_kg,
r.mold_width_mm,
r.mold_height_mm,
r.mold_thickness_mm,
r.min_clamp_ton_required,
r.min_shot_g_required,
r.runner_type,
r.cycle_time_sec,
r.preferred_machine_group,
r.preferred_machine_type,
r.spec_notes,
r.effective_from,
r.effective_to,
r.released_at,
r.released_by_user_id,
r.created_by_user_id,
r.created_at,
r.updated_at
SQL;

    /**
     * Find one revision only when the canonical mold and both ownership
     * identities match the validated organization context.
     *
     * Missing, malformed, NULL-owned, cross-organization, and mismatched
     * records all return null without disclosure. Database failures throw
     * MoldRevisionReadException with no database message exposed.
     *
     * @return array<string,mixed>|null
     */
    public static function findByRevisionId(
        int $revisionId,
        int $moldId,
        ?OrganizationMembershipContext $context
    ): ?array {
        if (!self::validIdentity($revisionId)
            || !self::validIdentity($moldId)
            || !self::usableContext($context)
        ) {
            return null;
        }

        $sql = 'SELECT ' . self::REVISION_PROJECTION . '
                FROM ipm_mold_revisions r
                INNER JOIN part_molds m
                    ON m.id=r.mold_id
                   AND m.organization_id=r.organization_id
                WHERE r.revision_id=?
                  AND r.mold_id=?
                  AND m.id=?
                  AND m.organization_id=?
                  AND r.organization_id=?
                LIMIT 1';

        try {
            return DB::fetchOne($sql, [
                $revisionId,
                $moldId,
                $moldId,
                $context->organizationId(),
                $context->organizationId(),
            ]);
        } catch (\Throwable $e) {
            throw new MoldRevisionReadException('Mold revision read unavailable.', 0, $e);
        }
    }

    /**
     * Return a bounded, deterministic revision page for one canonical mold.
     *
     * The extra row is read only to derive page-local has_more metadata. No
     * global COUNT query or unscoped fallback is used.
     *
     * @return array{
     *     rows:array<int,array<string,mixed>>,
     *     limit:int,
     *     offset:int,
     *     has_more:bool,
     *     next_offset:int|null
     * }
     */
    public static function listForMold(
        int $moldId,
        ?OrganizationMembershipContext $context,
        int $limit = self::DEFAULT_LIMIT,
        int $offset = 0
    ): array {
        $limit = self::normalizeLimit($limit);
        if (!self::validIdentity($moldId)
            || !self::usableContext($context)
            || $offset < 0
            || $offset > self::MAX_OFFSET
        ) {
            return self::emptyPage($limit, max(0, $offset));
        }

        $sql = 'SELECT ' . self::REVISION_PROJECTION . '
                FROM ipm_mold_revisions r
                INNER JOIN part_molds m
                    ON m.id=r.mold_id
                   AND m.organization_id=r.organization_id
                WHERE m.id=?
                  AND m.organization_id=?
                  AND r.mold_id=?
                  AND r.organization_id=?
                ORDER BY r.revision_no DESC, r.revision_id DESC
                LIMIT ? OFFSET ?';

        try {
            $rows = DB::fetchAll($sql, [
                $moldId,
                $context->organizationId(),
                $moldId,
                $context->organizationId(),
                $limit + 1,
                $offset,
            ]);
        } catch (\Throwable $e) {
            throw new MoldRevisionReadException('Mold revision listing unavailable.', 0, $e);
        }

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        return [
            'rows' => array_values($rows),
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => $hasMore,
            'next_offset' => $hasMore ? $offset + $limit : null,
        ];
    }

    /**
     * Return only canonical mold identities owned by the validated context.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function listMoldOptions(
        ?OrganizationMembershipContext $context,
        int $limit = 200
    ): array {
        if (!self::usableContext($context)) {
            return [];
        }
        $limit = max(1, min(500, $limit));
        try {
            return DB::fetchAll(
                'SELECT id, product_id, organization_id, mold_code, mold_name,
                        cavity_count, status
                 FROM part_molds
                 WHERE organization_id=?
                 ORDER BY mold_code ASC, id ASC
                 LIMIT ' . $limit,
                [$context->organizationId()]
            );
        } catch (\Throwable $e) {
            throw new MoldRevisionReadException('Mold listing unavailable.', 0, $e);
        }
    }

    private static function validIdentity(int $value): bool
    {
        return $value > 0;
    }

    private static function usableContext(?OrganizationMembershipContext $context): bool
    {
        return $context instanceof OrganizationMembershipContext
            && $context->userId() > 0
            && $context->organizationId() > 0
            && trim($context->evidenceFingerprint()) !== '';
    }

    private static function normalizeLimit(int $limit): int
    {
        if ($limit <= 0) {
            return self::DEFAULT_LIMIT;
        }
        return min($limit, self::MAX_LIMIT);
    }

    /**
     * @return array{
     *     rows:array<int,array<string,mixed>>,
     *     limit:int,
     *     offset:int,
     *     has_more:bool,
     *     next_offset:int|null
     * }
     */
    private static function emptyPage(int $limit, int $offset): array
    {
        return [
            'rows' => [],
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => false,
            'next_offset' => null,
        ];
    }
}
