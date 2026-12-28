<?php

declare(strict_types=1);

namespace Apps\Shell\Services;

use App\Core\DB;

/**
 * ShiftHandoffService
 *
 * Manages operator shift handoff notes.
 * Operators write notes at end of shift; incoming operators read and acknowledge.
 *
 * Tables:
 *   operator_shift_handoff      — the notes
 *   operator_shift_handoff_ack  — read acknowledgements (user × note)
 */
final class ShiftHandoffService
{
    // -------------------------------------------------------------------------
    // Read
    // -------------------------------------------------------------------------

    /**
     * Return notes for a given date (default: today), newest-first.
     *
     * @return array{
     *   notes: array<int,array<string,mixed>>,
     *   unacked_count: int,
     *   error: string
     * }
     */
    public static function getForDate(int $userId, string $date = ''): array
    {
        $result = ['notes' => [], 'unacked_count' => 0, 'error' => ''];

        if ($date === '') {
            $date = date('Y-m-d');
        }
        $result['shift_date'] = $date;

        try {
            self::ensureHandoffTables();
            [$visibilitySql, $visibilityParams] = self::authorVisibilityClause($userId, 'h.author_user_id');
            $rows = DB::fetchAll(
                "SELECT h.id, h.author_user_id, h.author_display,
                        h.note_text, h.shift_date, h.shift_label,
                        h.created_at,
                        a.acked_at
                   FROM operator_shift_handoff h
                   LEFT JOIN operator_shift_handoff_ack a
                          ON a.handoff_id = h.id AND a.user_id = ?
                  WHERE h.shift_date = ?" . $visibilitySql . "
                  ORDER BY h.created_at DESC",
                array_merge([$userId, $date], $visibilityParams)
            );

            $unacked = 0;
            foreach ($rows as &$row) {
                $row['acked']      = ($row['acked_at'] !== null);
                $row['is_own']     = ((int)$row['author_user_id'] === $userId);
                $row['note_safe']  = nl2br(htmlspecialchars((string)$row['note_text']));
                if (!$row['acked'] && !$row['is_own']) {
                    $unacked++;
                }
            }
            unset($row);

            $result['notes']        = $rows;
            $result['unacked_count'] = $unacked;
        } catch (\Throwable $e) {
            $result['error'] = 'Unable to load handoff notes.';
        }

        return $result;
    }

    /**
     * Count unacknowledged notes for today for a user.
     * Used for sidebar badge. Returns 0 on DB error.
     */
    public static function countUnacked(int $userId): int
    {
        try {
            self::ensureHandoffTables();
            [$visibilitySql, $visibilityParams] = self::authorVisibilityClause($userId, 'h.author_user_id');
            $row = DB::fetchOne(
                "SELECT COUNT(*) AS cnt
                   FROM operator_shift_handoff h
                   LEFT JOIN operator_shift_handoff_ack a
                          ON a.handoff_id = h.id AND a.user_id = ?
                  WHERE h.shift_date = ?
                    AND a.acked_at IS NULL
                    AND h.author_user_id <> ?" . $visibilitySql,
                array_merge([$userId, date('Y-m-d'), $userId], $visibilityParams)
            );
            return (int)($row['cnt'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    // -------------------------------------------------------------------------
    // Write
    // -------------------------------------------------------------------------

    /**
     * Create a new handoff note.
     *
     * @param array{
     *   author_user_id: int,
     *   author_display: string,
     *   note_text: string,
     *   shift_date?: string,
     *   shift_label?: string
     * } $data
     * @return array{ok: bool, id: int, error: string}
     */
    public static function createNote(array $data): array
    {
        $authorId      = (int)($data['author_user_id'] ?? 0);
        $authorDisplay = substr(trim((string)($data['author_display'] ?? '')), 0, 190);
        $noteText      = trim((string)($data['note_text'] ?? ''));
        $shiftDate     = trim((string)($data['shift_date'] ?? date('Y-m-d')));
        $shiftLabel    = substr(trim((string)($data['shift_label'] ?? '')), 0, 40);

        if ($authorId <= 0) {
            return ['ok' => false, 'id' => 0, 'error' => 'Invalid author.'];
        }
        if ($noteText === '') {
            return ['ok' => false, 'id' => 0, 'error' => 'Note cannot be empty.'];
        }
        if (strlen($noteText) > 5000) {
            return ['ok' => false, 'id' => 0, 'error' => 'Note too long (max 5000 characters).'];
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $shiftDate)) {
            $shiftDate = date('Y-m-d');
        }

        try {
            self::ensureHandoffTables();
            $inserted = DB::query(
                "INSERT INTO operator_shift_handoff
                   (author_user_id, author_display, note_text, shift_date, shift_label, updated_at)
                 VALUES (?, ?, ?, ?, ?, NOW())",
                [$authorId, $authorDisplay, $noteText, $shiftDate, $shiftLabel]
            );
            if ($inserted === false) {
                return ['ok' => false, 'id' => 0, 'error' => 'Failed to save note.'];
            }
            $id = (int)DB::conn()->insert_id;
            return ['ok' => true, 'id' => $id, 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'id' => 0, 'error' => 'Failed to save note.'];
        }
    }

    /**
     * Acknowledge (mark read) a handoff note for a user.
     *
     * @return array{ok: bool, error: string}
     */
    public static function acknowledgeNote(int $handoffId, int $userId): array
    {
        if ($handoffId <= 0 || $userId <= 0) {
            return ['ok' => false, 'error' => 'Invalid parameters.'];
        }
        try {
            self::ensureHandoffTables();
            // Verify the note exists, belongs to today (prevent mass ack
            // of old notes), is visible to this reader's organizations,
            // and is not the reader's own note (consistent with
            // acknowledgeAll/countUnacked self-exclusion).
            [$visibilitySql, $visibilityParams] = self::authorVisibilityClause($userId, 'author_user_id');
            $row = DB::fetchOne(
                "SELECT id FROM operator_shift_handoff WHERE id = ? AND shift_date = ? AND author_user_id <> ?" . $visibilitySql,
                array_merge([$handoffId, date('Y-m-d'), $userId], $visibilityParams)
            );
            if ($row === null || $row === false) {
                return ['ok' => false, 'error' => 'Note not found or not from today.'];
            }

            $acked = DB::query(
                "INSERT IGNORE INTO operator_shift_handoff_ack (handoff_id, user_id, acked_at)
                 VALUES (?, ?, NOW())",
                [$handoffId, $userId]
            );
            if ($acked === false) {
                return ['ok' => false, 'error' => 'Failed to acknowledge note.'];
            }
            return ['ok' => true, 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Failed to acknowledge note.'];
        }
    }

    /**
     * Acknowledge all unread notes for today for a user.
     *
     * @return array{ok: bool, error: string}
     */
    public static function acknowledgeAll(int $userId): array
    {
        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'Invalid user.'];
        }
        try {
            self::ensureHandoffTables();
            [$visibilitySql, $visibilityParams] = self::authorVisibilityClause($userId, 'h.author_user_id');
            $ackedAll = DB::query(
                "INSERT IGNORE INTO operator_shift_handoff_ack (handoff_id, user_id, acked_at)
                 SELECT h.id, ?, NOW()
                   FROM operator_shift_handoff h
                   LEFT JOIN operator_shift_handoff_ack a
                          ON a.handoff_id = h.id AND a.user_id = ?
                  WHERE h.shift_date = ?
                    AND a.acked_at IS NULL
                    AND h.author_user_id <> ?" . $visibilitySql,
                array_merge([$userId, $userId, date('Y-m-d'), $userId], $visibilityParams)
            );
            if ($ackedAll === false) {
                return ['ok' => false, 'error' => 'Failed to acknowledge notes.'];
            }
            return ['ok' => true, 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Failed to acknowledge notes.'];
        }
    }

    /**
     * Owned-or-legacy author-visibility clause for handoff reads/acks.
     * A reader with resolved active memberships sees notes whose author
     * shares an active membership in one of those organizations, plus
     * notes from authors with no memberships at all (legacy lane).
     * Readers without resolved memberships keep the unrestricted lane
     * (legacy installs; never more restrictive than before Pass 191).
     *
     * @return array{0:string,1:array<int,int>}
     */
    private static function authorVisibilityClause(int $userId, string $authorExpr): array
    {
        $readerOrganizationIds = [];
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId($userId);
            if (($memberships['state'] ?? '') === 'ok') {
                foreach ((array)($memberships['ids'] ?? []) as $organizationId) {
                    if ((int)$organizationId > 0) {
                        $readerOrganizationIds[] = (int)$organizationId;
                    }
                }
            }
        } catch (\Throwable) {
            $readerOrganizationIds = [];
        }
        if ($readerOrganizationIds === []) {
            return ['', []];
        }
        $placeholders = implode(',', array_fill(0, count($readerOrganizationIds), '?'));
        $sql = " AND (EXISTS (SELECT 1 FROM org_user_memberships m WHERE m.user_id = {$authorExpr} AND m.status = 'active' AND (m.valid_from IS NULL OR m.valid_from <= NOW()) AND (m.valid_until IS NULL OR m.valid_until > NOW()) AND m.organization_id IN ({$placeholders})) OR NOT EXISTS (SELECT 1 FROM org_user_memberships m2 WHERE m2.user_id = {$authorExpr}))";
        return [$sql, $readerOrganizationIds];
    }

    // Provisioning (Pass 135): these operator tables were only present in
    // restore dumps, so fresh installs failed every read/write with an
    // honest-but-permanent load error. Create them lazily, mirroring
    // DataExchangeService::ensureImportJobsTable(); failures surface
    // through each caller's existing honest error handling.
    private static function ensureHandoffTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        DB::query(
            "CREATE TABLE IF NOT EXISTS operator_shift_handoff (id INT AUTO_INCREMENT PRIMARY KEY, author_user_id INT NOT NULL, author_display VARCHAR(190) NOT NULL DEFAULT '', note_text TEXT NOT NULL, shift_date DATE NOT NULL, shift_label VARCHAR(40) NOT NULL DEFAULT '', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_shift_date (shift_date), INDEX idx_author (author_user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        DB::query(
            "CREATE TABLE IF NOT EXISTS operator_shift_handoff_ack (id INT AUTO_INCREMENT PRIMARY KEY, handoff_id INT NOT NULL, user_id INT NOT NULL, acked_at DATETIME NOT NULL, UNIQUE KEY uq_handoff_user (handoff_id, user_id), INDEX idx_handoff (handoff_id), INDEX idx_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $ensured = true;
    }

}
