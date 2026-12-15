<?php
declare(strict_types=1);

namespace Apps\Hospitality\Services;

use App\Core\DB;

/**
 * Reservations lifecycle (L2 with L3 status-transition semantics).
 * Hospitality-local only: guests stay hosp_guests, rooms stay hosp_rooms.
 *
 * Status machine (audit-friendly timestamps via existing lifecycle fields):
 *   booked -> checked_in   (actual_check_in_at set)
 *   checked_in -> checked_out (actual_check_out_at set)
 *   booked -> cancelled
 *   booked -> no_show
 */
final class ReservationsService
{
    public const STATUSES = ['booked', 'checked_in', 'checked_out', 'cancelled', 'no_show'];

    /** @var array<string, string> allowed from => to transitions */
    public const TRANSITIONS = [
        'booked' => ['checked_in', 'cancelled', 'no_show'],
        'checked_in' => ['checked_out'],
        'checked_out' => [],
        'cancelled' => [],
        'no_show' => [],
    ];

    public static function requireSchema(): void
    {
        $row = DB::fetchOne(
            "SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'hosp_reservations'"
        );
        if ((int)($row['c'] ?? 0) === 0) {
            throw new \RuntimeException('HOSPITALITY_SCHEMA_PENDING');
        }
    }

    /**
     * Reservations joined with room/guest labels for display.
     * @return array<int,array<string,mixed>>
     */
    public static function listReservations(): array
    {
        self::requireSchema();
        return DB::fetchAll(
            'SELECT r.id, r.guest_id, r.room_id, r.check_in_date, r.check_out_date, r.adults, r.children,
                    r.rate, r.reservation_status, r.actual_check_in_at, r.actual_check_out_at, r.note,
                    g.full_name AS guest_label, rm.room_number AS room_label
             FROM hosp_reservations r
             LEFT JOIN hosp_guests g ON g.id = r.guest_id
             LEFT JOIN hosp_rooms rm ON rm.id = r.room_id
             ORDER BY r.check_in_date DESC, r.id DESC
             LIMIT 500'
        );
    }

    /**
     * Read one reservation by its exact identity for the post-create operator
     * continuation card. This is intentionally narrower than the admin list.
     *
     * @return array<string,mixed>|null
     */
    public static function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        self::requireSchema();
        $row = DB::fetchOne(
            'SELECT r.id, r.guest_id, r.room_id, r.check_in_date, r.check_out_date,
                    r.adults, r.children, r.rate, r.reservation_status,
                    r.actual_check_in_at, r.actual_check_out_at, r.note,
                    g.full_name AS guest_label, rm.room_number AS room_label
             FROM hosp_reservations r
             LEFT JOIN hosp_guests g ON g.id = r.guest_id
             LEFT JOIN hosp_rooms rm ON rm.id = r.room_id
             WHERE r.id = ?
             LIMIT 1',
            [$id]
        );

        return is_array($row) ? $row : null;
    }

    /**
     * Bounded operator search over the existing reservation visibility surface.
     * Filters are intentionally limited to established status and planned
     * check-in date boundaries; guest identity/free-text matching is excluded.
     *
     * @param array<string,mixed> $filters
     * @return array{rows:array<int,array<string,mixed>>,truncated:bool,limit:int,next_cursor:?string,filters:array{status:string,from:string,to:string}}
     */
    public static function searchOperator(array $filters, int $limit = 50, string $cursor = ''): array
    {
        $limit = max(1, min(50, $limit));
        $normalized = self::normalizeOperatorSearchFilters($filters);
        $cursorState = self::decodeOperatorSearchCursor($cursor, $normalized);
        self::requireSchema();

        $where = [];
        $params = [];
        if ($normalized['status'] !== '') {
            $where[] = 'r.reservation_status = ?';
            $params[] = $normalized['status'];
        }
        if ($normalized['from'] !== '') {
            $where[] = 'r.check_in_date >= ?';
            $params[] = $normalized['from'];
        }
        if ($normalized['to'] !== '') {
            $where[] = 'r.check_in_date <= ?';
            $params[] = $normalized['to'];
        }
        if ($cursorState !== null) {
            $where[] = '(r.check_in_date > ? OR (r.check_in_date = ? AND r.id > ?))';
            $params[] = $cursorState['date'];
            $params[] = $cursorState['date'];
            $params[] = $cursorState['id'];
        }

        $rows = DB::fetchAll(
            'SELECT r.id, r.guest_id, r.room_id, r.check_in_date, r.check_out_date,
                    r.adults, r.children, r.rate, r.reservation_status,
                    r.actual_check_in_at, r.actual_check_out_at,
                    g.full_name AS guest_label, rm.room_number AS room_label
             FROM hosp_reservations r
             LEFT JOIN hosp_guests g ON g.id = r.guest_id
             LEFT JOIN hosp_rooms rm ON rm.id = r.room_id
             ' . ($where === [] ? '' : 'WHERE ' . implode(' AND ', $where)) . '
             ORDER BY r.check_in_date ASC, r.id ASC
             LIMIT ' . ($limit + 1),
            $params
        );

        $truncated = count($rows) > $limit;
        $nextCursor = null;
        if ($truncated) {
            $lastRow = (array)$rows[$limit - 1];
            $nextCursor = self::encodeOperatorSearchCursor(
                (string)($lastRow['check_in_date'] ?? ''),
                (string)($lastRow['id'] ?? ''),
                $normalized
            );
        }
        return [
            'rows' => array_values(array_slice($rows, 0, $limit)),
            'truncated' => $truncated,
            'limit' => $limit,
            'next_cursor' => $nextCursor,
            'filters' => $normalized,
        ];
    }

    /**
     * Active guests and rooms for the create form.
     * @return array{guests:array<int,array<string,mixed>>,rooms:array<int,array<string,mixed>>}
     */
    public static function formOptions(): array
    {
        self::requireSchema();
        return [
            'guests' => DB::fetchAll("SELECT id, full_name FROM hosp_guests WHERE guest_status = 'active' ORDER BY full_name ASC LIMIT 500"),
            'rooms' => DB::fetchAll("SELECT id, room_number FROM hosp_rooms WHERE room_status = 'active' ORDER BY room_number ASC LIMIT 500"),
        ];
    }

    public static function create(array $post): int
    {
        self::requireSchema();

        $guestId = (int)($post['guest_id'] ?? 0);
        $roomId = (int)($post['room_id'] ?? 0);
        $checkIn = self::validateDate((string)($post['check_in_date'] ?? ''), 'HOSPITALITY_RES_CHECKIN_INVALID');
        $checkOut = self::validateDate((string)($post['check_out_date'] ?? ''), 'HOSPITALITY_RES_CHECKOUT_INVALID');
        if ($checkOut <= $checkIn) {
            throw new \RuntimeException('HOSPITALITY_RES_DATE_ORDER_INVALID');
        }

        if (!self::activeGuestExists($guestId)) {
            throw new \RuntimeException('HOSPITALITY_RES_GUEST_INACTIVE');
        }
        // room is optional at booking time (unassigned stays allowed by schema).
        // Assigned-room overlap validation and insertion must share a transaction:
        // the room-row lock serializes concurrent callers before either caller
        // evaluates the existing overlap predicate.
        $roomAssigned = false;
        $transactionStarted = false;
        try {
            DB::query('START TRANSACTION');
            $transactionStarted = true;

            if ($roomId > 0) {
                $room = DB::fetchOne(
                    'SELECT id, room_status FROM hosp_rooms WHERE id=? LIMIT 1 FOR UPDATE',
                    [$roomId]
                );
                if (!is_array($room) || (string)($room['room_status'] ?? '') !== 'active') {
                    throw new \RuntimeException('HOSPITALITY_RES_ROOM_INACTIVE');
                }
                self::assertNoOverlap($roomId, $checkIn, $checkOut);
                $roomAssigned = true;
            }

            $adults = self::validateCount((string)($post['adults'] ?? '1'));
            $children = self::validateCount((string)($post['children'] ?? '0'));
            $rate = self::validateRate((string)($post['rate'] ?? ''));
            $note = mb_substr(trim((string)($post['note'] ?? '')), 0, 1000);

            DB::query(
                'INSERT INTO hosp_reservations (guest_id, room_id, check_in_date, check_out_date, adults, children, rate, reservation_status, note)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [$guestId, $roomAssigned ? $roomId : null, $checkIn, $checkOut, $adults, $children, $rate, 'booked', $note]
            );
            $reservationId = (int)DB::conn()->insert_id;
            if ($reservationId <= 0) {
                throw new \RuntimeException('HOSPITALITY_RES_ID_INVALID');
            }

            if ($transactionStarted) {
                DB::query('COMMIT');
            }
            return $reservationId;
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try {
                    DB::query('ROLLBACK');
                } catch (\Throwable) {
                    // Preserve the original validation/database error.
                }
            }
            throw $e;
        }
    }

    /**
     * Pure first-assignment eligibility decision over locked rows
     * (OH-HOSP-RESERVATION-PREPARATION-01). Returns 'ok' or
     * 'already_assigned_same_room'; throws the canonical lifecycle
     * codes otherwise. An idempotent same-room repeat is reported
     * before lifecycle rejection so accurate duplicate feedback is
     * preserved without mutating anything.
     *
     * @param array<string,mixed> $reservation Locked reservation row.
     * @param array<string,mixed> $room Locked room row.
     * @return 'ok'|'already_assigned_same_room'
     */
    public static function assignmentEligibility(array $reservation, array $room, int $roomId): string
    {
        // Only a genuinely absent (NULL) room_id is unassigned. Any
        // populated value — including zero, negative, or malformed
        // historical identities — is inconsistent evidence, matching
        // the persistence predicate (room_id IS NULL).
        $rawRoomId = $reservation['room_id'] ?? null;
        $currentRoomId = (int)$rawRoomId;
        if ($rawRoomId !== null && $currentRoomId > 0 && $currentRoomId === $roomId) {
            return 'already_assigned_same_room';
        }
        if ((string)($reservation['reservation_status'] ?? '') !== 'booked') {
            throw new \RuntimeException('HOSPITALITY_RES_NOT_BOOKED');
        }
        if ($rawRoomId !== null) {
            if ($currentRoomId > 0) {
                throw new \RuntimeException('HOSPITALITY_RES_ALREADY_ASSIGNED');
            }

            throw new \RuntimeException('HOSPITALITY_RES_ROOM_INCONSISTENT');
        }
        if ((string)($room['room_status'] ?? '') !== 'active') {
            throw new \RuntimeException('HOSPITALITY_RES_ROOM_INACTIVE');
        }

        return 'ok';
    }

    /**
     * First room assignment for a booked, unassigned reservation
     * (OH-HOSP-RESERVATION-PREPARATION-01). Shared by administrative and
     * confined consumers. Lock order matches creation (room row first,
     * then reservation row) so concurrent creation/assignment serialize
     * compatibly; state is re-read under lock and the write is a
     * compare-and-set on booked+unassigned. Only room_id changes.
     *
     * @return array{outcome:string,reservation_id:int,room_id:int}
     */
    public static function assignRoomToBookedReservation(int $reservationId, int $roomId): array
    {
        self::requireSchema();
        if ($reservationId <= 0 || $roomId <= 0) {
            throw new \RuntimeException('HOSPITALITY_ID_INVALID');
        }

        $transactionStarted = false;
        try {
            DB::query('START TRANSACTION');
            $transactionStarted = true;

            $room = DB::fetchOne(
                'SELECT id, room_status FROM hosp_rooms WHERE id=? LIMIT 1 FOR UPDATE',
                [$roomId]
            );
            if (!is_array($room)) {
                throw new \RuntimeException('HOSPITALITY_RES_ROOM_NOT_FOUND');
            }

            $reservation = DB::fetchOne(
                'SELECT id, room_id, check_in_date, check_out_date, reservation_status
                 FROM hosp_reservations WHERE id=? LIMIT 1 FOR UPDATE',
                [$reservationId]
            );
            if (!is_array($reservation)) {
                throw new \RuntimeException('HOSPITALITY_RES_NOT_FOUND');
            }

            $decision = self::assignmentEligibility($reservation, $room, $roomId);
            if ($decision === 'already_assigned_same_room') {
                DB::query('COMMIT');
                $transactionStarted = false;

                return ['outcome' => 'already_assigned_same_room', 'reservation_id' => $reservationId, 'room_id' => $roomId];
            }

            $checkIn = self::validateDate((string)($reservation['check_in_date'] ?? ''), 'HOSPITALITY_RES_CHECKIN_INVALID');
            $checkOut = self::validateDate((string)($reservation['check_out_date'] ?? ''), 'HOSPITALITY_RES_CHECKOUT_INVALID');
            if ($checkOut <= $checkIn) {
                throw new \RuntimeException('HOSPITALITY_RES_DATE_ORDER_INVALID');
            }
            self::assertNoOverlap($roomId, $checkIn, $checkOut);

            DB::query(
                "UPDATE hosp_reservations SET room_id=?
                 WHERE id=? AND reservation_status='booked' AND room_id IS NULL LIMIT 1",
                [$roomId, $reservationId]
            );
            if ((int)(DB::conn()->affected_rows ?? 0) !== 1) {
                throw new \RuntimeException('HOSPITALITY_RES_TRANSITION_INVALID');
            }

            DB::query('COMMIT');
            $transactionStarted = false;

            return ['outcome' => 'assigned', 'reservation_id' => $reservationId, 'room_id' => $roomId];
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                try {
                    DB::query('ROLLBACK');
                } catch (\Throwable) {
                    // Preserve the original validation/database error.
                }
            }
            throw $e;
        }
    }

    /**
     * Advisory candidate rooms for first assignment to one booked,
     * unassigned reservation. The shared assignment operation remains
     * authoritative; planned-conflict evidence is descriptive and a
     * candidate is never an availability guarantee.
     *
     * @return array{eligible:bool,candidates:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function roomAssignmentCandidates(int $reservationId): array
    {
        self::requireSchema();
        $reservation = DB::fetchOne(
            'SELECT id, room_id, check_in_date, check_out_date, reservation_status
             FROM hosp_reservations WHERE id=? LIMIT 1',
            [$reservationId]
        );
        if (!is_array($reservation)
            || (string)($reservation['reservation_status'] ?? '') !== 'booked'
            || ($reservation['room_id'] ?? null) !== null) {
            return ['eligible' => false, 'candidates' => [], 'truncated' => false];
        }

        try {
            $checkIn = self::validateDate((string)($reservation['check_in_date'] ?? ''), 'HOSPITALITY_RES_CHECKIN_INVALID');
            $checkOut = self::validateDate((string)($reservation['check_out_date'] ?? ''), 'HOSPITALITY_RES_CHECKOUT_INVALID');
            if ($checkOut <= $checkIn) {
                throw new \RuntimeException('HOSPITALITY_RES_DATE_ORDER_INVALID');
            }
        } catch (\RuntimeException) {
            // Malformed persisted dates can never produce apparently
            // valid planned-conflict evidence.
            return ['eligible' => false, 'candidates' => [], 'truncated' => false, 'reason' => 'invalid_dates'];
        }
        $rows = DB::fetchAll(
            "SELECT r.id AS room_id, r.room_number, r.room_type, r.floor, r.room_status,
                    hk.hk_status, hk.last_cleaned_at,
                    EXISTS(
                        SELECT 1 FROM hosp_reservations x
                        WHERE x.room_id = r.id AND x.id <> ?
                          AND x.reservation_status IN ('booked','checked_in')
                          AND x.check_in_date < ? AND x.check_out_date > ?
                    ) AS planned_conflict
             FROM hosp_rooms r
             LEFT JOIN hosp_housekeeping_status hk ON hk.room_id = r.id
             WHERE r.room_status = 'active'
             ORDER BY r.room_number ASC, r.id ASC
             LIMIT 51",
            [$reservationId, $checkOut, $checkIn]
        ) ?: [];

        $truncated = count($rows) > 50;
        $candidates = [];
        foreach (array_slice($rows, 0, 50) as $row) {
            $candidates[] = [
                'room_id' => (int)($row['room_id'] ?? 0),
                'room_number' => (string)($row['room_number'] ?? ''),
                'room_type' => (string)($row['room_type'] ?? ''),
                'floor' => (string)($row['floor'] ?? ''),
                'room_status' => (string)($row['room_status'] ?? ''),
                'planned_conflict' => (int)($row['planned_conflict'] ?? 0) > 0,
                'hk_status' => strtolower(trim((string)($row['hk_status'] ?? ''))),
                'last_cleaned_at' => (string)($row['last_cleaned_at'] ?? ''),
            ];
        }

        return ['eligible' => true, 'candidates' => $candidates, 'truncated' => $truncated];
    }

    /**
     * Apply an allowed status transition. checked_in/checked_out write the existing
     * actual_*_at lifecycle fields; cancelled/no_show change status only.
     */
    public static function transition(int $id, string $to): void
    {
        self::requireSchema();
        if (!in_array($to, self::STATUSES, true)) {
            throw new \RuntimeException('HOSPITALITY_RES_STATUS_UNKNOWN');
        }
        $row = DB::fetchOne('SELECT id, reservation_status, actual_check_in_at FROM hosp_reservations WHERE id=? LIMIT 1', [$id]);
        if (!is_array($row)) {
            throw new \RuntimeException('HOSPITALITY_RES_NOT_FOUND');
        }
        $from = (string)$row['reservation_status'];
        if ($from === $to || !in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new \RuntimeException('HOSPITALITY_RES_TRANSITION_INVALID');
        }

        // Compare-and-set guard: the UPDATE only applies when the row still
        // carries the status observed during validation. A concurrent winner
        // changes the row, so this UPDATE affects zero rows and we surface the
        // canonical invalid-transition rejection instead of overwriting the
        // winner. Safe standalone and inside an outer transaction.
        $affected = 0;
        if ($to === 'checked_in') {
            $affected = DB::query(
                "UPDATE hosp_reservations SET reservation_status='checked_in', actual_check_in_at = NOW()
                 WHERE id=? AND reservation_status='booked' LIMIT 1",
                [$id]
            ) === true ? mysqli_affected_rows(DB::conn()) : 0;
            if ($affected === 0) { throw new \RuntimeException('HOSPITALITY_RES_TRANSITION_INVALID'); }
            return;
        }
        if ($to === 'checked_out') {
            if (empty($row['actual_check_in_at'])) {
                throw new \RuntimeException('HOSPITALITY_RES_TRANSITION_INVALID');
            }
            $affected = DB::query(
                "UPDATE hosp_reservations SET reservation_status='checked_out', actual_check_out_at = NOW()
                 WHERE id=? AND reservation_status='checked_in' LIMIT 1",
                [$id]
            ) === true ? mysqli_affected_rows(DB::conn()) : 0;
            if ($affected === 0) { throw new \RuntimeException('HOSPITALITY_RES_TRANSITION_INVALID'); }
            return;
        }
        // cancelled / no_show: audit trail stays in status + updated_at + note fields
        $affected = DB::query(
            'UPDATE hosp_reservations SET reservation_status=? WHERE id=? AND reservation_status=? LIMIT 1',
            [$to, $id, $from]
        ) === true ? mysqli_affected_rows(DB::conn()) : 0;
        if ($affected === 0) { throw new \RuntimeException('HOSPITALITY_RES_TRANSITION_INVALID'); }
    }

    private static function activeGuestExists(int $guestId): bool
    {
        $row = DB::fetchOne("SELECT id FROM hosp_guests WHERE id=? AND guest_status='active' LIMIT 1", [$guestId]);
        return is_array($row);
    }

    /**
     * @param array<string,mixed> $filters
     * @return array{status:string,from:string,to:string}
     */
    private static function normalizeOperatorSearchFilters(array $filters): array
    {
        $status = $filters['status'] ?? '';
        $from = $filters['from'] ?? '';
        $to = $filters['to'] ?? '';
        if (!is_string($status) || !is_string($from) || !is_string($to)) {
            throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_FILTER_INVALID');
        }

        $status = strtolower(trim($status));
        $from = trim($from);
        $to = trim($to);
        if ($status !== '' && !in_array($status, self::STATUSES, true)) {
            throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_FILTER_INVALID');
        }
        foreach ([$from, $to] as $date) {
            if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
                throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_FILTER_INVALID');
            }
            if ($date !== '' && !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))) {
                throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_FILTER_INVALID');
            }
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_FILTER_INVALID');
        }

        return ['status' => $status, 'from' => $from, 'to' => $to];
    }

    /**
     * Cursor is opaque to the view but contains only a validated page key and
     * the filter fingerprint that produced it. It is not an authorization
     * boundary; the existing operator admission remains the boundary.
     *
     * @param array{status:string,from:string,to:string} $filters
     * @return array{date:string,id:int}|null
     */
    private static function decodeOperatorSearchCursor(string $cursor, array $filters): ?array
    {
        if ($cursor === '') {
            return null;
        }
        if (strlen($cursor) > 256 || !preg_match('/^[A-Za-z0-9_-]+$/D', $cursor)) {
            throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_CURSOR_INVALID');
        }
        $padding = str_repeat('=', (4 - (strlen($cursor) % 4)) % 4);
        $decoded = base64_decode(strtr($cursor, '-_', '+/') . $padding, true);
        $payload = is_string($decoded) ? json_decode($decoded, true) : null;
        if (!is_array($payload) || array_keys($payload) !== ['v', 'date', 'id', 'filter']) {
            throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_CURSOR_INVALID');
        }
        $date = $payload['date'] ?? null;
        $id = $payload['id'] ?? null;
        $filter = $payload['filter'] ?? null;
        if (($payload['v'] ?? null) !== 1 || !is_string($date) || !is_string($id) || !is_string($filter)) {
            throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_CURSOR_INVALID');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))
            || !preg_match('/^[1-9]\d*$/D', $id)
            || (strlen($id) > strlen((string)PHP_INT_MAX) || (strlen($id) === strlen((string)PHP_INT_MAX) && strcmp($id, (string)PHP_INT_MAX) > 0))
            || !preg_match('/^[a-f0-9]{64}$/D', $filter)
            || !hash_equals(self::operatorSearchFilterFingerprint($filters), $filter)) {
            throw new \InvalidArgumentException('HOSPITALITY_RES_SEARCH_CURSOR_INVALID');
        }

        return ['date' => $date, 'id' => (int)$id];
    }

    /**
     * @param array{status:string,from:string,to:string} $filters
     */
    private static function encodeOperatorSearchCursor(string $date, string $id, array $filters): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))
            || !preg_match('/^[1-9]\d*$/D', $id)
            || (strlen($id) > strlen((string)PHP_INT_MAX) || (strlen($id) === strlen((string)PHP_INT_MAX) && strcmp($id, (string)PHP_INT_MAX) > 0))) {
            throw new \RuntimeException('HOSPITALITY_RES_SEARCH_CURSOR_BUILD_FAILED');
        }
        $json = json_encode([
            'v' => 1,
            'date' => $date,
            'id' => $id,
            'filter' => self::operatorSearchFilterFingerprint($filters),
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    /**
     * @param array{status:string,from:string,to:string} $filters
     */
    private static function operatorSearchFilterFingerprint(array $filters): string
    {
        return hash('sha256', $filters['status'] . "\0" . $filters['from'] . "\0" . $filters['to']);
    }

    private static function activeRoomExists(int $roomId): bool
    {
        $row = DB::fetchOne("SELECT id FROM hosp_rooms WHERE id=? AND room_status='active' LIMIT 1", [$roomId]);
        return is_array($row);
    }

    /**
     * Obvious-conflict guard: same active room already held by a booked/checked_in
     * reservation whose date range overlaps the requested range.
     */
    private static function assertNoOverlap(int $roomId, string $checkIn, string $checkOut): void
    {
        $row = DB::fetchOne(
            "SELECT id FROM hosp_reservations
             WHERE room_id = ? AND reservation_status IN ('booked','checked_in')
               AND check_in_date < ? AND check_out_date > ?
             LIMIT 1",
            [$roomId, $checkOut, $checkIn]
        );
        if (is_array($row)) {
            throw new \RuntimeException('HOSPITALITY_RES_ROOM_CONFLICT');
        }
    }

    private static function validateDate(string $raw, string $errorCode): string
    {
        $raw = trim($raw);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
            throw new \RuntimeException($errorCode);
        }
        if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            throw new \RuntimeException($errorCode);
        }
        return $raw;
    }

    private static function validateCount(string $raw): int
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 0;
        }
        if (!preg_match('/^\d{1,2}$/', $raw)) {
            throw new \RuntimeException('HOSPITALITY_RES_COUNT_INVALID');
        }
        return (int)$raw;
    }

    private static function validateRate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $raw)) {
            throw new \RuntimeException('HOSPITALITY_RES_RATE_INVALID');
        }
        return $raw;
    }
}
