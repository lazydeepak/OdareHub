<?php
declare(strict_types=1);

namespace Apps\Hospitality\Services;

use App\Core\DB;

/**
 * Housekeeping current-status board. One current row per active room; no
 * history/work-order workflow in v1.
 */
final class HousekeepingService
{
    public const STATUSES = ['clean', 'dirty', 'inspected', 'maintenance', 'out_of_service'];

    public static function requireSchema(): void
    {
        foreach (['hosp_rooms', 'hosp_housekeeping_status'] as $table) {
            $row = DB::fetchOne(
                'SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
                [$table]
            );
            if ((int)($row['c'] ?? 0) === 0) {
                throw new \RuntimeException('HOSPITALITY_SCHEMA_PENDING');
            }
        }
    }

    /**
     * Current status for every active room. Missing status rows are shown as
     * pending until the first update lazily creates the row.
     *
     * @return array<int,array<string,mixed>>|null
     */
    /**
     * Exact housekeeping read for one room. A missing row stays null
     * (no housekeeping record) and is never interpreted as clean.
     *
     * @return array<string,mixed>|null
     */
    public static function forRoom(int $roomId): ?array
    {
        if ($roomId <= 0) {
            return null;
        }
        $row = DB::fetchOne(
            'SELECT hk_status, last_cleaned_at, updated_at FROM hosp_housekeeping_status WHERE room_id=? LIMIT 1',
            [$roomId]
        );

        return is_array($row) ? $row : null;
    }

    public static function board(): ?array
    {
        try {
            self::requireSchema();
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'HOSPITALITY_SCHEMA_PENDING') {
                return null;
            }
            throw $e;
        }

        return DB::fetchAll(
            "SELECT r.id AS room_id, r.room_number, r.room_type, r.floor,
                    hk.id AS housekeeping_id, hk.hk_status, hk.last_cleaned_at,
                    hk.assigned_to, hk.note, hk.updated_at
             FROM hosp_rooms r
             LEFT JOIN hosp_housekeeping_status hk ON hk.room_id = r.id
             WHERE r.room_status = 'active'
             ORDER BY r.room_number ASC
             LIMIT 500"
        );
    }

    /**
     * Read-only departure/occupancy handoff projection over every room
     * (OH-HOSP-HOUSEKEEPING-CONTINUITY-01): current housekeeping record,
     * persisted checked-in occupancy count, and latest recorded
     * departure per exact room. Derived timing is descriptive only —
     * no readiness state is calculated and no guest identity is
     * selected. Returns null only when schema is pending (same
     * contract as board()).
     *
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool}|null
     */
    public static function handoffBoard(): ?array
    {
        try {
            self::requireSchema();
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'HOSPITALITY_SCHEMA_PENDING') {
                return null;
            }
            throw $e;
        }

        // Active operational rooms sort first so the bounded preview can
        // never silently displace them with inactive historical records;
        // truncation is reported, never implied complete.
        $rows = DB::fetchAll(
            "SELECT r.id AS room_id, r.room_number, r.room_type, r.floor, r.room_status,
                    hk.id AS housekeeping_id, hk.hk_status, hk.last_cleaned_at, hk.updated_at,
                    (SELECT COUNT(*) FROM hosp_reservations x
                      WHERE x.room_id = r.id AND x.reservation_status = 'checked_in') AS checked_in_count,
                    (SELECT MAX(x.actual_check_out_at) FROM hosp_reservations x
                      WHERE x.room_id = r.id AND x.reservation_status = 'checked_out'
                        AND x.actual_check_out_at IS NOT NULL) AS latest_departure_at
             FROM hosp_rooms r
             LEFT JOIN hosp_housekeeping_status hk ON hk.room_id = r.id
             ORDER BY (r.room_status = 'active') DESC, r.room_number ASC, r.id ASC
             LIMIT 501"
        ) ?: [];

        $truncated = count($rows) > 500;
        if ($truncated) {
            $rows = array_slice($rows, 0, 500);
        }

        return [
            'rows' => array_map(static fn(array $row): array => self::handoffRow($row), $rows),
            'truncated' => $truncated,
        ];
    }

    /**
     * Pure handoff interpretation of one raw projection row: occupancy
     * from persisted checked-in evidence (contradictory when more than
     * one stay references the room) and cleaning timing relative to
     * the latest recorded departure. Never derives readiness.
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public static function handoffRow(array $row): array
    {
        $checkedInCount = max(0, (int)($row['checked_in_count'] ?? 0));
        $hkPresent = (int)($row['housekeeping_id'] ?? 0) > 0;
        $latestDepartureAt = (string)($row['latest_departure_at'] ?? '');
        $lastCleanedAt = (string)($row['last_cleaned_at'] ?? '');
        if (!$hkPresent) {
            $timing = 'absent';
        } elseif ($latestDepartureAt === '') {
            $timing = 'no_departure';
        } elseif ($lastCleanedAt === '') {
            $timing = 'not_recorded';
        } elseif ($lastCleanedAt === $latestDepartureAt) {
            // Equal timestamps cannot establish ordering.
            $timing = 'contemporaneous';
        } else {
            $timing = $lastCleanedAt > $latestDepartureAt ? 'after_departure' : 'before_departure';
        }

        return [
            'room_id' => (int)($row['room_id'] ?? 0),
            'room_number' => (string)($row['room_number'] ?? ''),
            'room_type' => (string)($row['room_type'] ?? ''),
            'floor' => (string)($row['floor'] ?? ''),
            'room_status' => strtolower(trim((string)($row['room_status'] ?? ''))),
            'hk_present' => $hkPresent,
            'hk_status' => strtolower(trim((string)($row['hk_status'] ?? ''))),
            'last_cleaned_at' => $lastCleanedAt,
            'hk_updated_at' => (string)($row['updated_at'] ?? ''),
            'checked_in_count' => $checkedInCount,
            'occupancy' => $checkedInCount > 1 ? 'contradictory' : ($checkedInCount === 1 ? 'occupied' : 'vacant'),
            'latest_departure_at' => $latestDepartureAt,
            'cleaning_timing' => $timing,
        ];
    }

    /**
     * Complete count of active rooms whose recorded housekeeping
     * status requires attention (dirty, maintenance, out_of_service),
     * mirroring the existing board definition. Direct COUNT query —
     * never derived from a bounded preview slice.
     */
    public static function attentionCount(): ?int
    {
        self::requireSchema();
        $row = DB::fetchOne(
            "SELECT COUNT(*) AS c
             FROM hosp_rooms r
             INNER JOIN hosp_housekeeping_status hk ON hk.room_id = r.id
             WHERE r.room_status = 'active'
               AND LOWER(COALESCE(hk.hk_status, '')) IN ('dirty', 'maintenance', 'out_of_service')"
        );
        if (!is_array($row) || !isset($row['c']) || !is_numeric($row['c'])) {
            return null;
        }

        return (int)$row['c'];
    }

    public static function updateStatus(int $roomId, array $post): void
    {
        self::requireSchema();
        if ($roomId <= 0 || !self::activeRoomExists($roomId)) {
            throw new \RuntimeException('HOSPITALITY_HK_ROOM_NOT_FOUND');
        }

        $status = strtolower(trim((string)($post['hk_status'] ?? '')));
        if (!in_array($status, self::STATUSES, true)) {
            throw new \RuntimeException('HOSPITALITY_HK_STATUS_INVALID');
        }

        // Only fields actually supplied are written on the update path:
        // omitted assignee/note keys leave stored values untouched (the
        // confined status-only form must not silently clear them, and a
        // concurrent administrative edit must not be overwritten by
        // values read before locking). Explicitly submitted values,
        // including empty, keep their established clearing semantics.
        $suppliedAssignedTo = array_key_exists('assigned_to', $post)
            ? self::validateAssignedTo((string)($post['assigned_to'] ?? ''))
            : null;
        $suppliedNote = array_key_exists('note', $post)
            ? self::validateNote((string)($post['note'] ?? ''))
            : null;
        $existing = DB::fetchOne('SELECT id FROM hosp_housekeeping_status WHERE room_id=? LIMIT 1', [$roomId]);

        if (is_array($existing)) {
            $sets = ['hk_status=?'];
            $params = [$status];
            if ($suppliedAssignedTo !== null) {
                $sets[] = 'assigned_to=?';
                $params[] = $suppliedAssignedTo;
            }
            if ($suppliedNote !== null) {
                $sets[] = 'note=?';
                $params[] = $suppliedNote;
            }
            if (in_array($status, ['clean', 'inspected'], true)) {
                $sets[] = 'last_cleaned_at=NOW()';
            }
            $params[] = $roomId;
            DB::query(
                'UPDATE hosp_housekeeping_status SET ' . implode(', ', $sets) . ' WHERE room_id=? LIMIT 1',
                $params
            );
            return;
        }

        DB::query(
            "INSERT INTO hosp_housekeeping_status (room_id, hk_status, assigned_to, note, last_cleaned_at)
             VALUES (?,?,?,?, " . (in_array($status, ['clean', 'inspected'], true) ? 'NOW()' : 'NULL') . ')',
            [$roomId, $status, $suppliedAssignedTo ?? '', $suppliedNote ?? '']
        );
    }

    private static function activeRoomExists(int $roomId): bool
    {
        $row = DB::fetchOne("SELECT id FROM hosp_rooms WHERE id=? AND room_status='active' LIMIT 1", [$roomId]);
        return is_array($row);
    }

    private static function validateAssignedTo(string $raw): string
    {
        $value = trim($raw);
        if (mb_strlen($value) > 190) {
            throw new \RuntimeException('HOSPITALITY_HK_ASSIGNED_INVALID');
        }
        return $value;
    }

    private static function validateNote(string $raw): string
    {
        return mb_substr(trim($raw), 0, 1000);
    }
}
