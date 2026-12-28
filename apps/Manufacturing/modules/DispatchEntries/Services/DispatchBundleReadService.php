<?php

declare(strict_types=1);

namespace Plugins\DispatchEntries\Services;

use App\Core\DB;

/**
 * Dispatch-bundle read model (extracted Pass 256 from the Shell
 * surface composer; SQL verbatim). Admission predicates are computed
 * by callers through ProductionPlanRecordAdmissionService and passed
 * in; this service owns only bundle/product/destination queries.
 * Read-only: no dispatch execution or mutation paths live here.
 */
final class DispatchBundleReadService
{
    /**
     * Product options admitted for bundle creation (predicate SQL +
     * params built by the caller from membership evidence).
     *
     * @param array<int,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public static function productOptions(string $predicateSql, array $params): array
    {
$products = DB::fetchAll(
     "SELECT id, parts_name, parts_number
  FROM products
  WHERE {$predicateSql}
  ORDER BY parts_name ASC, id ASC
  LIMIT 300",
     $params
 );
        return $products;
    }

    /**
     * Dispatch focus datasets for a date window: admitted bundle rows,
     * destinations, and default driver/truck (SQL verbatim).
     *
     * @param array<int,mixed> $lineAggregateParams
     * @param array<int,mixed> $bundleAdmissionParams
     * @return array{rows:array<int,array<string,mixed>>,destinations:array<int,string>,default_driver_name:string,default_truck_no:string}
     */
    public static function focusData(
        string $lineAggregateSql,
        array $lineAggregateParams,
        string $bundleAdmissionSql,
        array $bundleAdmissionParams,
        string $selectedDate,
        string $toDate,
        int $selectedProductId
    ): array {
        $destinations = [];
        $defaultDriver = '';
        $defaultTruck = '';
$sql =
     "SELECT
     h.id AS bundle_id,
     MIN(CASE WHEN {$lineAggregateSql} THEN l.dispatch_date END) AS dispatch_date,
     COALESCE(NULLIF(TRIM(h.destination), ''), 'Unspecified Destination') AS destination,
     COALESCE(NULLIF(TRIM(h.driver_name), ''), '-') AS driver_name,
     COALESCE(NULLIF(TRIM(h.truck_no), ''), '-') AS truck_no,
     COALESCE(NULLIF(TRIM(h.bundle_code), ''), CONCAT('B-', h.id)) AS load_reference,
     COALESCE(NULLIF(TRIM(h.pallet_code), ''), '') AS pallet_code,
     h.eta_load_at,
     ROUND(COALESCE(SUM(CASE WHEN {$lineAggregateSql} THEN l.qty ELSE 0 END), 0), 2) AS dispatchable_qty,
     GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', l.product_id)) END ORDER BY p.parts_name ASC SEPARATOR ', ') AS part_name,
     GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') END ORDER BY p.parts_number ASC SEPARATOR ', ') AS part_number,
     COALESCE(NULLIF(TRIM(h.status), ''), 'draft') AS bundle_status,
     GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(d.dispatch_status), ''), 'Ready') END ORDER BY d.dispatch_status ASC SEPARATOR ', ') AS dispatch_statuses,
     GROUP_CONCAT(DISTINCT CASE WHEN {$lineAggregateSql} THEN COALESCE(NULLIF(TRIM(d.completion_status), ''), 'draft') END ORDER BY d.completion_status ASC SEPARATOR ', ') AS completion_statuses
  FROM mfg_dispatch_bundle_headers h
  INNER JOIN mfg_dispatch_bundle_lines l ON l.bundle_id = h.id
  INNER JOIN products p ON p.id = l.product_id
  LEFT JOIN dispatch_entries d ON d.id = l.dispatch_entry_id
  WHERE l.dispatch_date BETWEEN ? AND ?";
 // Positional binding order: the six SELECT CASE predicates
 // (MIN, SUM, part_name, part_number, dispatch_statuses,
 // completion_statuses) precede the WHERE parameters; the
 // ORDER BY CASE copy is appended after them below.
 $params = [];
 for ($caseIndex = 0; $caseIndex < 6; $caseIndex++) {
     $params = array_merge($params, $lineAggregateParams);
 }
 $params[] = $selectedDate;
 $params[] = $toDate;
 if ($selectedProductId > 0) {
     $sql .= ' AND l.product_id = ?';
     $params[] = $selectedProductId;
 }
 $sql .= " AND {$bundleAdmissionSql}";
 $params = array_merge($params, $bundleAdmissionParams);
 $params = array_merge($params, $lineAggregateParams);
 $sql .=
     " GROUP BY h.id, destination, driver_name, truck_no, load_reference, h.eta_load_at, bundle_status
   ORDER BY COALESCE(h.eta_load_at, CONCAT(MIN(CASE WHEN {$lineAggregateSql} THEN l.dispatch_date END), ' 23:59:59')) ASC, destination ASC, h.id ASC
   LIMIT 240";
 $rows = DB::fetchAll($sql, $params);
$destinationRows = DB::fetchAll(
     "SELECT DISTINCT COALESCE(NULLIF(TRIM(h.destination), ''), '') AS destination
  FROM mfg_dispatch_bundle_headers h
  WHERE h.destination IS NOT NULL
    AND {$bundleAdmissionSql}
  ORDER BY destination ASC
  LIMIT 200",
     $bundleAdmissionParams
 );
$defaultRow = DB::fetchOne(
     "SELECT
     COALESCE(NULLIF(TRIM(h.driver_name), ''), '') AS driver_name,
     COALESCE(NULLIF(TRIM(h.truck_no), ''), '') AS truck_no
       FROM mfg_dispatch_bundle_headers h
  WHERE (COALESCE(NULLIF(TRIM(h.driver_name), ''), '') <> ''
     OR COALESCE(NULLIF(TRIM(h.truck_no), ''), '') <> '')
    AND {$bundleAdmissionSql}
  ORDER BY h.updated_at DESC, h.id DESC
  LIMIT 1",
     $bundleAdmissionParams
 );
        return [
            'rows' => $rows,
            'destinations' => $destinations,
            'default_driver_name' => $defaultDriver,
            'default_truck_no' => $defaultTruck,
        ];
    }

    /**
     * Exact bundle header admitted for the actor (detail surface).
     *
     * @param array<int,mixed> $admissionParams
     * @return array<string,mixed>|null
     */
    public static function detailHeader(int $bundleId, string $bundleAdmissionSql, array $admissionParams): ?array
    {
$header = DB::fetchOne(
     "SELECT
     h.id,
     COALESCE(NULLIF(TRIM(h.bundle_code), ''), CONCAT('B-', h.id)) AS bundle_code,
     COALESCE(NULLIF(TRIM(h.pallet_code), ''), '-') AS pallet_code,
     COALESCE(NULLIF(TRIM(h.destination), ''), 'Unspecified Destination') AS destination,
     h.eta_load_at,
     COALESCE(NULLIF(TRIM(h.driver_name), ''), '-') AS driver_name,
     COALESCE(NULLIF(TRIM(h.truck_no), ''), '-') AS truck_no,
     COALESCE(NULLIF(TRIM(h.status), ''), 'draft') AS bundle_status,
     COALESCE(NULLIF(TRIM(h.notes), ''), '-') AS notes
  FROM mfg_dispatch_bundle_headers h
  WHERE h.id = ?
    AND {$bundleAdmissionSql}
  LIMIT 1",
     array_merge([$bundleId], $admissionParams)
 );
        return is_array($header) ? $header : null;
    }

    /**
     * Admitted bundle lines for the exact-detail surface.
     *
     * @param array<int,mixed> $linePredicateParams
     * @return array<int,array<string,mixed>>
     */
    public static function detailLines(int $bundleId, string $linePredicateSql, array $linePredicateParams): array
    {
  $lines = DB::fetchAll(
       "SELECT
   l.id,
   l.dispatch_date,
   l.product_id,
   COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', l.product_id)) AS part_name,
   COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') AS part_number,
   ROUND(COALESCE(l.qty, 0), 2) AS qty,
   COALESCE(NULLIF(TRIM(d.dispatch_status), ''), '-') AS dispatch_status,
   COALESCE(NULLIF(TRIM(d.completion_status), ''), '-') AS completion_status,
   COALESCE(NULLIF(TRIM(d.load_reference), ''), '-') AS load_reference
FROM mfg_dispatch_bundle_lines l
INNER JOIN products p ON p.id = l.product_id
LEFT JOIN dispatch_entries d ON d.id = l.dispatch_entry_id
WHERE l.bundle_id = ?
  AND {$linePredicateSql}
ORDER BY l.dispatch_date ASC, p.parts_name ASC, l.id ASC",
       array_merge([$bundleId], $linePredicateParams)
   );
        return $lines;
    }
}
