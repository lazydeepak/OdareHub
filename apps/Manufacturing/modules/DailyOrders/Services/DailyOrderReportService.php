<?php
declare(strict_types=1);

namespace Plugins\DailyOrders\Services;

use App\Core\Auth;
use App\Core\DB;
use Plugins\Organization\Services\OrganizationMembershipRepository;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';

/**
 * Daily Orders operational report data (OH-MFG-REPORT-EXPORT-01).
 *
 * Owns the query definitions previously embedded in Views/report.php.
 * Business definitions are preserved exactly; the only change is the
 * organization predicate: an order is in scope only when its ordered
 * Product currently belongs to the admitted organization. That is a
 * current-Product-ownership admission boundary for reporting, not a claim
 * about historical order ownership. Orders whose Product has no
 * organization are outside every admitted report (disclosed in the view,
 * never backfilled).
 *
 * Query failures propagate to the caller: an unavailable report must never
 * be presented as zero demand.
 */
final class DailyOrderReportService
{
    public const PREVIEW_LIMIT = 20;

    private const OPEN_STATUS_EXCLUSIONS = "('closed', 'completed', 'cancelled', 'canceled')";

    /**
     * Open-order summary for one admitted organization.
     *
     * @return array{total_open:int|string,total_qty:float|string,total_shortage:float|string,due_today:int|string,due_7day:int|string,low_coverage:int|string,full_coverage:int|string}
     */
    public static function summary(int $organizationId): array
    {
        $row = DB::fetchOne(
            'SELECT
                COUNT(*) AS total_open,
                COALESCE(SUM(d.qty), 0) AS total_qty,
                COALESCE(SUM(COALESCE(d.shortage_qty, 0)), 0) AS total_shortage,
                COALESCE(SUM(CASE WHEN DATE(COALESCE(d.required_date, d.order_date)) <= CURDATE() THEN 1 ELSE 0 END), 0) AS due_today,
                COALESCE(SUM(CASE WHEN DATE(COALESCE(d.required_date, d.order_date)) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END), 0) AS due_7day,
                COALESCE(SUM(CASE WHEN d.coverage_status = \'Low\' THEN 1 ELSE 0 END), 0) AS low_coverage,
                COALESCE(SUM(CASE WHEN d.coverage_status = \'Full\' THEN 1 ELSE 0 END), 0) AS full_coverage
             FROM daily_orders d
             INNER JOIN products p ON p.id = d.product_id
             WHERE p.organization_id = ?
               AND LOWER(COALESCE(d.status, \'\')) NOT IN ' . self::OPEN_STATUS_EXCLUSIONS,
            [$organizationId]
        );

        return [
            'total_open' => $row['total_open'] ?? 0,
            'total_qty' => $row['total_qty'] ?? 0,
            'total_shortage' => $row['total_shortage'] ?? 0,
            'due_today' => $row['due_today'] ?? 0,
            'due_7day' => $row['due_7day'] ?? 0,
            'low_coverage' => $row['low_coverage'] ?? 0,
            'full_coverage' => $row['full_coverage'] ?? 0,
        ];
    }

    /**
     * Status distribution for one admitted organization.
     *
     * Preserves the existing distinction: unlike the open summary and the
     * order list, this distribution covers every status.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function byStatus(int $organizationId): array
    {
        return DB::fetchAll(
            "SELECT COALESCE(NULLIF(d.status, ''), '(none)') AS status, COUNT(*) AS n
             FROM daily_orders d
             INNER JOIN products p ON p.id = d.product_id
             WHERE p.organization_id = ?
             GROUP BY d.status
             ORDER BY n DESC",
            [$organizationId]
        ) ?: [];
    }

    /**
     * Open orders due within seven days (including overdue), newest due first
     * by required date. Preview callers pass PREVIEW_LIMIT; the export passes
     * 0 for the complete admitted set.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function upcoming(int $organizationId, int $limit = self::PREVIEW_LIMIT): array
    {
        $sql = 'SELECT d.id, d.customer_name, d.order_date, d.required_date, d.qty,
                    COALESCE(d.shortage_qty, 0) AS shortage_qty,
                    COALESCE(d.coverage_status, \'\') AS coverage_status,
                    p.parts_number, p.parts_name
             FROM daily_orders d
             INNER JOIN products p ON p.id = d.product_id
             WHERE p.organization_id = ?
               AND LOWER(COALESCE(d.status, \'\')) NOT IN ' . self::OPEN_STATUS_EXCLUSIONS . '
               AND COALESCE(d.required_date, d.order_date) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
             ORDER BY COALESCE(d.required_date, d.order_date) ASC, d.id ASC';
        if ($limit > 0) {
            // Internal constant-derived only; never request input.
            $sql .= ' LIMIT ' . (int)$limit;
        }

        return DB::fetchAll($sql, [$organizationId]) ?: [];
    }

    /** Count of the complete admitted export set (same predicate as upcoming). */
    public static function eligibleCount(int $organizationId): int
    {
        $row = DB::fetchOne(
            'SELECT COUNT(*) AS n
             FROM daily_orders d
             INNER JOIN products p ON p.id = d.product_id
             WHERE p.organization_id = ?
               AND LOWER(COALESCE(d.status, \'\')) NOT IN ' . self::OPEN_STATUS_EXCLUSIONS . '
               AND COALESCE(d.required_date, d.order_date) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)',
            [$organizationId]
        );

        return (int)($row['n'] ?? 0);
    }

    /** Complete admitted seven-day/overdue open-order set for CSV export. */
    public static function exportRows(int $organizationId): array
    {
        return self::upcoming($organizationId, 0);
    }

    /**
     * @return list<string>
     */
    public static function csvHeaders(): array
    {
        return [
            'organization_id',
            'order_id',
            'customer_name',
            'order_date',
            'required_date',
            'qty',
            'shortage_qty',
            'coverage_status',
            'parts_number',
            'parts_name',
        ];
    }

    /**
     * One spreadsheet-safe CSV row for an eligible order.
     *
     * @return list<int|string>
     */
    public static function csvRow(array $order, int $organizationId): array
    {
        return [
            $organizationId,
            (int)($order['id'] ?? 0),
            self::csvSafeText($order['customer_name'] ?? ''),
            (string)($order['order_date'] ?? ''),
            (string)($order['required_date'] ?? ''),
            self::csvNumericText($order['qty'] ?? ''),
            self::csvNumericText($order['shortage_qty'] ?? ''),
            self::csvSafeText($order['coverage_status'] ?? ''),
            self::csvSafeText($order['parts_number'] ?? ''),
            self::csvSafeText($order['parts_name'] ?? ''),
        ];
    }

    /**
     * Neutralize spreadsheet formula interpretation in untrusted text.
     *
     * Leading whitespace/control characters are ignored when detecting a
     * formula trigger (=, +, -, @), mirroring spreadsheet parsing. Affected
     * values are prefixed with a single quote so spreadsheets treat them as
     * text; the stored record and the displayed text are never modified.
     * Numeric text is returned unchanged so legitimate numbers stay numeric.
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
     * resolver composition with no fabricated selection. Multiple valid
     * memberships are a legitimate result set; unavailable repository
     * evidence and malformed evidence are distinguished from a legitimate
     * empty membership set. Widget-only: the operational report keeps its
     * explicit-selection contract.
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
