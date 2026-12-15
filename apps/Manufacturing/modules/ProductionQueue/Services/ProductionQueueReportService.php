<?php
declare(strict_types=1);

namespace Plugins\ProductionQueue\Services;

use App\Core\Auth;
use App\Core\DB;
use Plugins\Organization\Services\OrganizationMembershipRepository;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

/**
 * ProductionQueue operational report data (OH-MFG-QUEUE-REPORT-01).
 *
 * Owns the query definitions previously embedded in Views/report.php.
 * Business definitions are preserved exactly; the only change is the
 * organization predicate on the persisted production_plans.organization_id.
 * Unlike the general ProductionPlans index, this explicitly
 * organization-selected report excludes legacy NULL-owned plans (disclosed
 * in the view, never backfilled) and never derives ownership from the
 * current Product, machine, creator, or request input.
 *
 * Machine figures are scheduled plan volume only — not verified machine
 * availability, utilization, or allocated capacity.
 *
 * Query failures propagate to the caller: unavailable evidence must never
 * be presented as an empty queue.
 */
final class ProductionQueueReportService
{
    public const WINDOW_DAYS = 14;
    public const FOCUS_DAYS = 2;
    public const FOCUS_LIMIT = 30;
    public const MACHINE_LIMIT = 15;

    private const OPEN_STATUS_EXCLUSIONS = "('closed', 'completed', 'cancelled', 'canceled')";

    /**
     * Queue summary for open plans in [today, today + 14 days] inclusive.
     *
     * @return array<string,mixed>
     */
    public static function summary(int $organizationId): array
    {
        $row = DB::fetchOne(
            'SELECT COUNT(*) AS queued,
                    COALESCE(SUM(CASE WHEN pp.plan_date = CURDATE() THEN 1 ELSE 0 END),0) AS today,
                    COALESCE(SUM(CASE WHEN pp.plan_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY) THEN 1 ELSE 0 END),0) AS tomorrow,
                    COALESCE(SUM(CASE WHEN pp.plan_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END),0) AS week,
                    COALESCE(SUM(pp.planned_qty),0) AS planned_qty,
                    COALESCE(SUM(COALESCE(pp.shortage_qty, 0)),0) AS shortage_qty,
                    COALESCE(SUM(CASE WHEN COALESCE(pp.coverage_pct,0) < 50 THEN 1 ELSE 0 END),0) AS low_cov,
                    COALESCE(SUM(CASE WHEN COALESCE(pp.shortage_qty,0) <= 0 THEN 1 ELSE 0 END),0) AS full_cov,
                    COALESCE(SUM(CASE WHEN LOWER(COALESCE(pp.approval_status,\'\'))=\'draft\' THEN 1 ELSE 0 END),0) AS draft,
                    COALESCE(SUM(CASE WHEN LOWER(COALESCE(pp.approval_status,\'\'))=\'approved\' THEN 1 ELSE 0 END),0) AS approved
             FROM production_plans pp
             WHERE pp.organization_id = ?
               AND LOWER(COALESCE(pp.status,\'\')) NOT IN ' . self::OPEN_STATUS_EXCLUSIONS . '
               AND pp.plan_date >= CURDATE()
               AND pp.plan_date <= DATE_ADD(CURDATE(), INTERVAL ' . self::WINDOW_DAYS . ' DAY)',
            [$organizationId]
        );

        return [
            'queued' => $row['queued'] ?? 0,
            'today' => $row['today'] ?? 0,
            'tomorrow' => $row['tomorrow'] ?? 0,
            'week' => $row['week'] ?? 0,
            'planned_qty' => $row['planned_qty'] ?? 0,
            'shortage_qty' => $row['shortage_qty'] ?? 0,
            'low_cov' => $row['low_cov'] ?? 0,
            'full_cov' => $row['full_cov'] ?? 0,
            'draft' => $row['draft'] ?? 0,
            'approved' => $row['approved'] ?? 0,
        ];
    }

    /**
     * Status distribution across ALL statuses in the window (deliberately
     * not restricted to open plans, preserving the existing distinction).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function byStatus(int $organizationId): array
    {
        return DB::fetchAll(
            "SELECT COALESCE(NULLIF(pp.status,''),'(none)') AS status, COUNT(*) AS n
             FROM production_plans pp
             WHERE pp.organization_id = ?
               AND pp.plan_date >= CURDATE()
               AND pp.plan_date <= DATE_ADD(CURDATE(), INTERVAL " . self::WINDOW_DAYS . " DAY)
             GROUP BY pp.status ORDER BY n DESC",
            [$organizationId]
        ) ?: [];
    }

    /**
     * Scheduled plan volume by machine for open plans in the window.
     * Missing machine references keep their plan evidence as unassigned.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function byMachine(int $organizationId): array
    {
        return DB::fetchAll(
            "SELECT COALESCE(m.machine_no,'(unassigned)') AS machine_no, m.machine_name, COUNT(*) AS n,
                    COALESCE(SUM(pp.planned_qty),0) AS qty
             FROM production_plans pp
             LEFT JOIN machines m ON m.id = pp.machine_id
             WHERE pp.organization_id = ?
               AND pp.plan_date >= CURDATE()
               AND pp.plan_date <= DATE_ADD(CURDATE(), INTERVAL " . self::WINDOW_DAYS . " DAY)
               AND LOWER(COALESCE(pp.status,'')) NOT IN " . self::OPEN_STATUS_EXCLUSIONS . "
             GROUP BY pp.machine_id ORDER BY n DESC LIMIT " . self::MACHINE_LIMIT,
            [$organizationId]
        ) ?: [];
    }

    /**
     * Near-term focus list: open plans from today through today + 2 days.
     * LEFT JOINs preserve eligible plan evidence when Product/machine
     * reference rows are missing (shown honestly as empty references).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function focus(int $organizationId): array
    {
        return DB::fetchAll(
            'SELECT pp.id, pp.plan_date, pp.sequence_no, pp.machine_id, pp.status, pp.planned_qty,
                    COALESCE(pp.shortage_qty,0) AS shortage_qty,
                    COALESCE(pp.coverage_pct,0) AS coverage_pct,
                    p.parts_number, p.parts_name,
                    m.machine_no, m.machine_name
             FROM production_plans pp
             LEFT JOIN products p ON p.id = pp.product_id
             LEFT JOIN machines m ON m.id = pp.machine_id
             WHERE pp.organization_id = ?
               AND pp.plan_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ' . self::FOCUS_DAYS . ' DAY)
               AND LOWER(COALESCE(pp.status,\'\')) NOT IN ' . self::OPEN_STATUS_EXCLUSIONS . '
             ORDER BY pp.plan_date ASC, pp.sequence_no ASC, pp.id ASC LIMIT ' . self::FOCUS_LIMIT,
            [$organizationId]
        ) ?: [];
    }

    /** Count of the complete admitted export set (same predicate as exportRows). */
    public static function eligibleCount(int $organizationId): int
    {
        $row = DB::fetchOne(
            'SELECT COUNT(*) AS n
             FROM production_plans pp
             WHERE pp.organization_id = ?
               AND LOWER(COALESCE(pp.status,\'\')) NOT IN ' . self::OPEN_STATUS_EXCLUSIONS . '
               AND pp.plan_date >= CURDATE()
               AND pp.plan_date <= DATE_ADD(CURDATE(), INTERVAL ' . self::WINDOW_DAYS . ' DAY)',
            [$organizationId]
        );

        return (int)($row['n'] ?? 0);
    }

    /** Complete admitted planning window (today + 14 days inclusive) for CSV. */
    public static function exportRows(int $organizationId): array
    {
        return DB::fetchAll(
            'SELECT pp.id, pp.plan_date, pp.sequence_no, pp.machine_id,
                    m.machine_no, m.machine_name,
                    p.parts_number, p.parts_name,
                    pp.planned_qty,
                    COALESCE(pp.shortage_qty,0) AS shortage_qty,
                    COALESCE(pp.coverage_pct,0) AS coverage_pct,
                    pp.status, pp.approval_status
             FROM production_plans pp
             LEFT JOIN machines m ON m.id = pp.machine_id
             LEFT JOIN products p ON p.id = pp.product_id
             WHERE pp.organization_id = ?
               AND LOWER(COALESCE(pp.status,\'\')) NOT IN ' . self::OPEN_STATUS_EXCLUSIONS . '
               AND pp.plan_date >= CURDATE()
               AND pp.plan_date <= DATE_ADD(CURDATE(), INTERVAL ' . self::WINDOW_DAYS . ' DAY)
             ORDER BY pp.plan_date ASC, pp.sequence_no ASC, pp.id ASC',
            [$organizationId]
        ) ?: [];
    }

    /**
     * @return list<string>
     */
    public static function csvHeaders(): array
    {
        return [
            'organization_id',
            'production_plan_id',
            'plan_date',
            'sequence_no',
            'machine_id',
            'machine_no',
            'machine_name',
            'parts_number',
            'parts_name',
            'planned_qty',
            'shortage_qty',
            'coverage_pct',
            'status',
            'approval_status',
        ];
    }

    /**
     * One spreadsheet-safe CSV row for an eligible plan.
     *
     * @return list<int|string>
     */
    public static function csvRow(array $plan, int $organizationId): array
    {
        return [
            $organizationId,
            (int)($plan['id'] ?? 0),
            (string)($plan['plan_date'] ?? ''),
            self::csvNumericText($plan['sequence_no'] ?? ''),
            self::csvNumericText($plan['machine_id'] ?? ''),
            self::csvSafeText($plan['machine_no'] ?? ''),
            self::csvSafeText($plan['machine_name'] ?? ''),
            self::csvSafeText($plan['parts_number'] ?? ''),
            self::csvSafeText($plan['parts_name'] ?? ''),
            self::csvNumericText($plan['planned_qty'] ?? ''),
            self::csvNumericText($plan['shortage_qty'] ?? ''),
            self::csvNumericText($plan['coverage_pct'] ?? ''),
            self::csvSafeText($plan['status'] ?? ''),
            self::csvSafeText($plan['approval_status'] ?? ''),
        ];
    }

    /**
     * Neutralize spreadsheet formula interpretation in untrusted text.
     * Leading whitespace/control characters are ignored when detecting a
     * formula trigger (=, +, -, @); affected values are apostrophe-prefixed
     * so spreadsheets treat them as text. Numeric text is unchanged.
     */
    public static function csvSafeText(mixed $value): string
    {
        $text = (string)$value;
        if ($text === '' || is_numeric($text)) {
            return $text;
        }
        $stripped = ltrim($text, " \t\r\n\x0B\x00\x01\x02\x03\x04\x05\x06\x07\x08\x0E\x0F\x10\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1A\x1B\x1C\x1D\x1E\x1F\x7F");
        if ($stripped !== '' && str_contains('=+-@', $stripped[0])) {
            return "'" . $text;
        }

        return $text;
    }

    private static function csvNumericText(mixed $value): string
    {
        $text = (string)$value;

        return is_numeric($text) ? $text : self::csvSafeText($text);
    }

    /**
     * Enumerate the authenticated user's eligible organizations for widget
     * scoping, reusing the authoritative membership repository and pure
     * resolver composition with no fabricated selection. Widget-only: the
     * operational report keeps its explicit-selection contract.
     *
     * @return array{state:string,ids:array<int,int>}
     */
    public static function eligibleMembershipsForCurrentUser(): array
    {
        $user = Auth::user();
        $userId = self::strictPositiveId(is_array($user) ? ($user['id'] ?? null) : null);
        if ($userId === null) {
            return ['state' => 'malformed', 'ids' => []];
        }

        try {
            $evidence = (new OrganizationMembershipRepository())
                ->listEvidenceForUser($userId, new \DateTimeImmutable('now'));
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'ids' => []];
        }

        $resolved = \Apps\Platform\Services\OrganizationMembershipResolver::resolve(
            $userId,
            is_array($evidence) ? $evidence : [],
            null
        );
        $reasonCode = (string)($resolved['reason_code'] ?? '');
        $malformedReasons = [
            'malformed_evidence',
            'organization_evidence_malformed',
            'organization_evidence_contradictory',
            'duplicate_active_membership',
            'invalid_identity',
        ];
        if (in_array($reasonCode, $malformedReasons, true)) {
            return ['state' => 'malformed', 'ids' => []];
        }

        $ids = [];
        foreach ((array)($resolved['eligible_organization_ids'] ?? []) as $candidate) {
            $id = self::strictPositiveId($candidate);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        sort($ids, SORT_NUMERIC);

        return ['state' => 'ok', 'ids' => $ids];
    }

    private static function strictPositiveId(mixed $value): ?int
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
}
