<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

$dispositionRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $dispositionRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once __DIR__ . '/ProductionDispositionException.php';

/**
 * Organization-admitted, append-only disposition evidence (leader authority C1-C2).
 *
 * A disposition records what happened to a rejected quantity: rework, reject,
 * or scrap. Records are never updated or deleted. The sum of dispositions can
 * never exceed the entry's recorded rejected quantity. Exactly one production
 * entry is required; a QC entry is recorded only when it is exactly linked.
 *
 * This is not a rework routing, costing, or quality-metric system.
 */
final class ProductionDispositionService
{
    public const DISPOSITIONS = ['rework', 'reject', 'scrap'];

    public const MAX_READ = 100;

    /**
     * @return array<string,mixed>
     */
    public static function record(
        int $entryId,
        ?int $qcEntryId,
        string $quantity,
        string $disposition,
        string $reasonCode,
        string $note,
        int $actorUserId,
        ?OrganizationMembershipContext $context,
        ?callable $lockedEntryGuard = null
    ): array {
        $disposition = self::normalizeDisposition($disposition);
        $quantityUnits = self::submittedQuantityUnits($quantity);
        $reasonCode = trim($reasonCode);
        $note = trim($note);

        if ($entryId <= 0 || $actorUserId <= 0 || !self::usableContext($context)
            || $disposition === null || $quantityUnits === null || $quantityUnits <= 0) {
            return self::rejected('invalid_disposition_request');
        }
        if ($reasonCode === '' || strlen($reasonCode) > 40) {
            return self::rejected('invalid_disposition_reason');
        }
        if (strlen($note) > 255) {
            return self::rejected('disposition_note_too_long');
        }
        if ($qcEntryId !== null && $qcEntryId <= 0) {
            return self::rejected('invalid_qc_identity');
        }

        $conn = null;
        $open = false;
        try {
            $conn = DB::conn();
            self::begin($conn, $open);

            $entry = DB::fetchOne(
                'SELECT id, organization_id, rejected_qty, product_id, machine_id, planned_machine_id, production_plan_id, status
                 FROM production_entries
                 WHERE id=? AND organization_id=?
                 LIMIT 1 FOR UPDATE',
                [$entryId, $context->organizationId()]
            );
            if (!is_array($entry)) {
                self::rollback($conn, $open);
                return self::rejected('production_entry_not_available');
            }

            if ($qcEntryId !== null) {
                $qc = DB::fetchOne(
                    'SELECT id, product_id, production_plan_id FROM qc_entries
                     WHERE id=? AND production_entry_id=?
                     LIMIT 1',
                    [$qcEntryId, $entryId]
                );
                if (!is_array($qc)
                    || (int)($qc['product_id'] ?? 0) !== (int)($entry['product_id'] ?? 0)
                    || (int)($qc['production_plan_id'] ?? 0) !== (int)($entry['production_plan_id'] ?? 0)) {
                    self::rollback($conn, $open);
                    return self::rejected('qc_entry_not_exactly_linked');
                }
            }

            if ($lockedEntryGuard !== null) {
                $guardReason = $lockedEntryGuard($entry);
                if (is_string($guardReason) && $guardReason !== '') {
                    self::rollback($conn, $open);
                    return self::rejected($guardReason);
                }
            }

            $recorded = DB::fetchOne(
                'SELECT COALESCE(SUM(quantity), 0) AS total
                 FROM production_dispositions
                 WHERE production_entry_id=? AND organization_id=?',
                [$entryId, $context->organizationId()]
            );
            $alreadyUnits = self::quantityUnits(is_array($recorded) ? ($recorded['total'] ?? 0) : 0);
            if ($alreadyUnits === null) {
                self::rollback($conn, $open);
                return self::rejected('disposition_evidence_unavailable');
            }
            $rejectedUnits = self::quantityUnits($entry['rejected_qty'] ?? 0) ?? 0;
            if ($alreadyUnits + $quantityUnits > $rejectedUnits) {
                self::rollback($conn, $open);
                return self::rejected('disposition_exceeds_rejected_quantity');
            }

            $now = date('Y-m-d H:i:s');
            DB::query(
                'INSERT INTO production_dispositions
                    (organization_id, production_entry_id, qc_entry_id, quantity,
                     disposition, reason_code, note, decided_by_user_id, decided_at)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [
                    $context->organizationId(),
                    $entryId,
                    $qcEntryId,
                    self::formatUnits($quantityUnits),
                    $disposition,
                    $reasonCode,
                    $note === '' ? null : $note,
                    $actorUserId,
                    $now,
                ]
            );
            $id = (int)$conn->insert_id;
            if ($id <= 0) {
                throw new ProductionDispositionException('Disposition identity unavailable.');
            }

            self::commit($conn, $open);

            return [
                'state' => 'recorded',
                'reason' => 'disposition_recorded',
                'disposition_id' => $id,
                'quantity' => self::formatUnits($quantityUnits),
                'disposition' => $disposition,
                'semantics' => 'append_only_quantity_evidence',
            ];
        } catch (\Throwable) {
            self::rollback($conn, $open);
            return self::rejected('disposition_write_unavailable');
        }
    }

    /**
     * @return array<string,mixed>
     */
    public static function listForEntry(int $entryId, ?OrganizationMembershipContext $context): array
    {
        if ($entryId <= 0 || !self::usableContext($context)) {
            return ['state' => 'unavailable', 'reason' => 'organization_context_unavailable', 'rows' => []];
        }

        try {
            $rows = DB::fetchAll(
                'SELECT id, production_entry_id, qc_entry_id, quantity, disposition,
                        reason_code, note, decided_by_user_id, decided_at
                 FROM production_dispositions
                 WHERE production_entry_id=? AND organization_id=?
                 ORDER BY decided_at ASC, id ASC
                 LIMIT ' . self::MAX_READ,
                [$entryId, $context->organizationId()]
            );
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'reason' => 'disposition_evidence_unavailable', 'rows' => []];
        }

        return [
            'state' => 'available',
            'reason' => 'organization_admitted_dispositions',
            'rows' => $rows,
            'semantics' => 'append_only_quantity_evidence',
        ];
    }

    /**
     * Pure summary. It reports quantities only and derives no yield, defect
     * rate, or quality score.
     *
     * @param array<string,mixed> $entry
     * @param array<int,array<string,mixed>> $dispositions
     * @return array<string,mixed>
     */
    public static function summarize(array $entry, array $dispositions): array
    {
        $rejected = self::quantityUnits($entry['rejected_qty'] ?? 0) ?? 0;
        $byDisposition = ['rework' => 0, 'reject' => 0, 'scrap' => 0, 'unknown' => 0];
        $total = 0;
        foreach ($dispositions as $row) {
            $units = self::quantityUnits(is_array($row) ? ($row['quantity'] ?? 0) : 0) ?? 0;
            $key = self::normalizeDisposition(is_array($row) ? ($row['disposition'] ?? null) : null) ?? 'unknown';
            $byDisposition[$key] += $units;
            $total += $units;
        }

        return [
            'state' => $rejected > 0 && $total > 0 ? 'recorded' : 'unrecorded',
            'rejected_quantity' => self::formatUnits($rejected),
            'disposed_quantity' => self::formatUnits($total),
            'remaining_quantity' => self::formatUnits(max(0, $rejected - $total)),
            'over_disposed' => $total > $rejected,
            'rework_quantity' => self::formatUnits($byDisposition['rework']),
            'reject_quantity' => self::formatUnits($byDisposition['reject']),
            'scrap_quantity' => self::formatUnits($byDisposition['scrap']),
            'unknown_quantity' => self::formatUnits($byDisposition['unknown']),
            'semantics' => 'quantity_evidence_only',
        ];
    }

    /**
     * Complete disposition summary from authoritative aggregates (not from
     * the bounded preview list). A missing/malformed rejected quantity is
     * unavailable evidence, never silently zero.
     *
     * @return array<string,mixed>
     */
    public static function summarizeComplete(?OrganizationMembershipContext $context, int $entryId, mixed $rejectedQuantityRaw): array
    {
        $unavailable = static fn(string $reason): array => [
            'state' => 'unavailable',
            'reason' => $reason,
            'rejected_quantity' => null,
            'disposed_quantity' => null,
            'remaining_quantity' => null,
            'over_disposed' => false,
            'rework_quantity' => null,
            'reject_quantity' => null,
            'scrap_quantity' => null,
            'unknown_quantity' => null,
            'complete' => false,
            'semantics' => 'quantity_evidence_only',
        ];

        if ($entryId <= 0 || !self::usableContext($context)) {
            return $unavailable('organization_context_unavailable');
        }
        $rejectedUnits = self::quantityUnits($rejectedQuantityRaw);
        if ($rejectedUnits === null) {
            return $unavailable('rejected_quantity_unavailable');
        }

        try {
            $rows = DB::fetchAll(
                'SELECT disposition, COALESCE(SUM(quantity), 0) AS total
                 FROM production_dispositions
                 WHERE production_entry_id=? AND organization_id=?
                 GROUP BY disposition',
                [$entryId, $context->organizationId()]
            ) ?: [];
        } catch (\Throwable) {
            return $unavailable('disposition_evidence_unavailable');
        }

        $byDisposition = ['rework' => 0, 'reject' => 0, 'scrap' => 0, 'unknown' => 0];
        $total = 0;
        foreach ($rows as $row) {
            $units = self::quantityUnits(is_array($row) ? ($row['total'] ?? 0) : 0);
            if ($units === null || $total > PHP_INT_MAX - $units) {
                return $unavailable('disposition_evidence_unavailable');
            }
            $key = self::normalizeDisposition(is_array($row) ? ($row['disposition'] ?? null) : null) ?? 'unknown';
            $byDisposition[$key] += $units;
            $total += $units;
        }

        return [
            'state' => $rejectedUnits > 0 && $total > 0 ? 'recorded' : 'unrecorded',
            'reason' => 'organization_admitted_complete_summary',
            'rejected_quantity' => self::formatUnits($rejectedUnits),
            'disposed_quantity' => self::formatUnits($total),
            'remaining_quantity' => self::formatUnits(max(0, $rejectedUnits - $total)),
            'over_disposed' => $total > $rejectedUnits,
            'rework_quantity' => self::formatUnits($byDisposition['rework']),
            'reject_quantity' => self::formatUnits($byDisposition['reject']),
            'scrap_quantity' => self::formatUnits($byDisposition['scrap']),
            'unknown_quantity' => self::formatUnits($byDisposition['unknown']),
            'complete' => true,
            'semantics' => 'quantity_evidence_only',
        ];
    }

    /**
     * Most recent disposition records (bounded preview). Unlike
     * listForEntry()'s ascending read, this orders newest first so a
     * preview slice always contains the latest actual records.
     *
     * @return array<string,mixed>
     */
    public static function recentForEntry(int $entryId, ?OrganizationMembershipContext $context, int $limit = 5): array
    {
        if ($entryId <= 0 || !self::usableContext($context)) {
            return ['state' => 'unavailable', 'reason' => 'organization_context_unavailable', 'rows' => []];
        }

        $boundedLimit = max(1, min(20, $limit));
        try {
            $rows = DB::fetchAll(
                'SELECT id, production_entry_id, qc_entry_id, quantity, disposition,
                        reason_code, note, decided_by_user_id, decided_at
                 FROM production_dispositions
                 WHERE production_entry_id=? AND organization_id=?
                 ORDER BY decided_at DESC, id DESC
                 LIMIT ' . $boundedLimit,
                [$entryId, $context->organizationId()]
            );
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'reason' => 'disposition_evidence_unavailable', 'rows' => []];
        }

        return [
            'state' => 'available',
            'reason' => 'organization_admitted_dispositions',
            'rows' => $rows,
            'semantics' => 'append_only_quantity_evidence',
        ];
    }

    public static function normalizeDisposition(mixed $value): ?string
    {
        $disposition = strtolower(trim(is_string($value) ? $value : ''));

        return in_array($disposition, self::DISPOSITIONS, true) ? $disposition : null;
    }

    /** Maximum integer units representable by DECIMAL(14,4). */
    public const MAX_QUANTITY_UNITS = 99999999999999;

    /** Maximum whole-number part representable by DECIMAL(14,4). */
    public const MAX_QUANTITY_WHOLE = 9999999999;

    /**
     * Exact decimal to ten-thousandths; no float conversion.
     *
     * General parser for both individual rows and aggregates (a DECIMAL(14,2)
     * rejected quantity reaches 9,999,999,999,999,900 units). It is bounded
     * only by the signed 64-bit integer limit so oversized input cannot
     * overflow or violate the return type. The disposition column bound is
     * applied by submittedQuantityUnits() at the insertion boundary.
     */
    public static function quantityUnits(mixed $value): ?int
    {
        if (PHP_INT_SIZE < 8) {
            // Ten-thousandth units of a DECIMAL(14,2) value exceed a 32-bit integer.
            return null;
        }
        $text = is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? (string)$value : '');
        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $text) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');

        $wholeLimit = intdiv(PHP_INT_MAX, 10000);
        if (strlen($whole) > strlen((string)$wholeLimit)) {
            return null;
        }
        $wholeUnits = (int)$whole;
        if ($wholeUnits > $wholeLimit) {
            return null;
        }
        $fractionUnits = (int)str_pad(substr($fraction, 0, 4), 4, '0');
        if ($wholeUnits === $wholeLimit && $fractionUnits > (PHP_INT_MAX % 10000)) {
            return null;
        }

        return ($wholeUnits * 10000) + $fractionUnits;
    }

    /**
     * Submitted disposition quantity: additionally bounded by the
     * DECIMAL(14,4) storage column.
     */
    public static function submittedQuantityUnits(mixed $value): ?int
    {
        $units = self::quantityUnits($value);
        if ($units === null || $units <= 0 || $units > self::MAX_QUANTITY_UNITS) {
            return null;
        }

        return $units;
    }

    public static function formatUnits(int $units): string
    {
        return intdiv($units, 10000) . '.' . str_pad((string)($units % 10000), 4, '0', STR_PAD_LEFT);
    }

    private static function usableContext(?OrganizationMembershipContext $context): bool
    {
        return $context instanceof OrganizationMembershipContext
            && $context->userId() > 0
            && $context->organizationId() > 0
            && trim($context->evidenceFingerprint()) !== '';
    }

    /** @return array<string,mixed> */
    private static function rejected(string $reason): array
    {
        return ['state' => 'rejected', 'reason' => $reason, 'disposition_id' => null];
    }

    private static function begin(\mysqli $conn, bool &$open): void
    {
        if (!$conn->begin_transaction()) {
            throw new ProductionDispositionException('Disposition transaction could not start.');
        }
        $open = true;
    }

    private static function commit(\mysqli $conn, bool &$open): void
    {
        if (!$conn->commit()) {
            throw new ProductionDispositionException('Disposition transaction could not commit.');
        }
        $open = false;
    }

    private static function rollback(?\mysqli $conn, bool &$open): void
    {
        if (!$open || !$conn instanceof \mysqli) {
            return;
        }
        try {
            $conn->rollback();
        } catch (\Throwable) {
        }
        $open = false;
    }
}
