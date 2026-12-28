<?php

declare(strict_types=1);

namespace Apps\Procurement\Services;

use App\Core\DB;

/**
 * Procurement-owned recent-activity entity summary rows (extracted
 * Pass 255 from the Shell recent-activity composer; SQL verbatim).
 * Shell shapes display text from the returned ref/part/date fields.
 */
final class ProcurementRecentReadService
{
    /**
     * @return array{ref:string,part_name:string,date:string}|null
     */
    public static function recentEntitySummaryRow(string $type, int $entityId): ?array
    {
        try {
            if ($type === 'procurement_request') {
                $row = DB::fetchOne(
                    "SELECT
                        r.request_ref,
                        r.needed_date,
                        r.product_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), NULLIF(TRIM(p.parts_number), ''), CONCAT('Part #', r.product_id)) AS part_name
                     FROM procurement_requests r
                     LEFT JOIN products p ON p.id = r.product_id
                     WHERE r.id = ?
                     LIMIT 1",
                    [$entityId]
                );
                $refKey = 'request_ref';
                $dateKey = 'needed_date';
            } elseif ($type === 'procurement_order') {
                $row = DB::fetchOne(
                    "SELECT
                        po.po_ref,
                        po.expected_date,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), NULLIF(TRIM(p.parts_number), ''), '') AS part_name
                     FROM procurement_purchase_orders po
                     LEFT JOIN procurement_purchase_order_lines pol ON pol.po_id = po.id
                     LEFT JOIN products p ON p.id = pol.product_id
                     WHERE po.id = ?
                     ORDER BY pol.id ASC
                     LIMIT 1",
                    [$entityId]
                );
                $refKey = 'po_ref';
                $dateKey = 'expected_date';
            } elseif ($type === 'procurement_receipt') {
                $row = DB::fetchOne(
                    "SELECT
                        r.receipt_ref,
                        r.receipt_date,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), NULLIF(TRIM(p.parts_number), ''), '') AS part_name
                     FROM procurement_receipts r
                     LEFT JOIN procurement_purchase_order_lines pol ON pol.id = r.po_line_id
                     LEFT JOIN products p ON p.id = pol.product_id
                     WHERE r.id = ?
                     LIMIT 1",
                    [$entityId]
                );
                $refKey = 'receipt_ref';
                $dateKey = 'receipt_date';
            } else {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($row) || $row === []) {
            return null;
        }

        return [
            'ref' => trim((string)($row[$refKey] ?? '')),
            'part_name' => trim((string)($row['part_name'] ?? '')),
            'date' => (string)($row[$dateKey] ?? ''),
        ];
    }
}
