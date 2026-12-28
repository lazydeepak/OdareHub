# Core Correction Proposal — ManufacturingPostPersistHelper Ledger Boundary (Pass 235)

Status: **APPROVED by Owner (2026-12-28) and APPLIED in Pass 238** (superseding the Pass 237 deferral; see decision record in core-decisions-pending-2026-12-28.md).
Owner of the fix if approved: Core (`app/Core/ManufacturingPostPersistHelper.php`), delegating to the Manufacturing-owned ledger boundary prepared in Pass 235 (`LedgerMutationService::deleteForSource` / `::recalculateBalancesForProduct`, disposable-qualified 12/12).

## Current defect (exact)

Locked Core helper writes the Manufacturing-owned `stock_ledger_entries` directly:

- `syncLedgerForEntry()` — read-modify-write balance (`SELECT SUM(qty_delta)` outside any lock/transaction), then `INSERT ... movement_type='PRODUCTION_IN', source_module=$entryType`. No `uniq_source` idempotency (duplicate posts accumulate), no product-row lock (concurrent writers race the balance), no participation in a caller's transaction (each statement autocommits).
- `recalculateBalancesForProduct()` — row-by-row `UPDATE balance_after` in PHP without lock/transaction.
- `deleteLedgerForEntry()` — `DELETE WHERE source_module=? AND source_id=?` without movement scoping, no balance repair.

## Live callers (verified by grep, Pass 235)

- `afterEntryCreated/Updated/Deleted`, `syncLedgerForEntry`, `deleteLedgerForEntry`, `recalculateBalancesForProduct`: **no live callers** in `apps/` or `app/` outside the helper itself.
- Live entry points are only the coverage hooks: `afterPlanUpdated()` called from `apps/Manufacturing/modules/ProductionPlans/Controllers/ProductionPlansController.php:399` (the `use` import in `apps/Manufacturing/Controllers/ProductionPlansController.php` has no call sites). `recalculateCoverage()` already delegates via `class_exists` to `Plugins\Coverage\Services\CoverageService` and must stay untouched.
- The governed live ledger path is `ProductionEntryRecordingService::syncLedgerForEntry` / QC / Dispatch recording services → `LedgerMutationService::post` (locked, uniq_source-idempotent, transaction-participating).

## Proposed change (exact, Core only)

Replace the three ledger method bodies in `app/Core/ManufacturingPostPersistHelper.php`. Public signatures unchanged. Coverage/handoff/audit methods unchanged.

```php
public static function syncLedgerForEntry(int $entryId, string $entryType, int $productId, float $qty, string $notes = ''): void
{
    if ($productId <= 0 || $entryId <= 0 || trim($entryType) === '') {
        return;
    }
    if (!self::hasLedgerTable()
        || !class_exists(\Plugins\Ledger\Services\LedgerMutationService::class)) {
        return; // Manufacturing absent: no ledger write (prior table-guard parity).
    }
    \Plugins\Ledger\Services\LedgerMutationService::post(
        $productId,
        'PRODUCTION_IN',
        $qty,
        strtoupper($entryType) . '-' . $entryId,
        $entryType,
        $entryId,
        $notes,
        null,
        true,   // replace: re-posting one source identity never duplicates
        null,
        null,
        null,
        null,
        null,
        null,
        DB::conn()->in_transaction ?? false // participate iff caller opened a tx
    );
}

public static function deleteLedgerForEntry(int $entryId, string $entryType): void
{
    if (!self::hasLedgerTable()
        || !class_exists(\Plugins\Ledger\Services\LedgerMutationService::class)) {
        return;
    }
    // Movement-scoped delete requires the product; resolve from the
    // existing ledger rows inside the service-boundary call below by
    // product when known. Legacy callers passed no product id, so
    // resolve the (single) owning product from the source identity.
    $row = DB::fetchOne(
        'SELECT product_id FROM stock_ledger_entries WHERE source_module=? AND source_id=? LIMIT 1',
        [$entryType, $entryId]
    );
    if (!is_array($row)) {
        return;
    }
    \Plugins\Ledger\Services\LedgerMutationService::deleteForSource(
        (int)$row['product_id'],
        $entryType,
        $entryId,
        'PRODUCTION_IN',
        DB::conn()->in_transaction ?? false
    );
}

public static function recalculateBalancesForProduct(int $productId): void
{
    if (!self::hasLedgerTable()
        || !class_exists(\Plugins\Ledger\Services\LedgerMutationService::class)) {
        return;
    }
    \Plugins\Ledger\Services\LedgerMutationService::recalculateBalancesForProduct(
        $productId,
        DB::conn()->in_transaction ?? false
    );
}
```

Notes on the sketch:

- `DB::conn()->in_transaction` is `bool` on mysqli; the service's
  explicit-participation contract means participant callers who
  already began a transaction do not trigger nested begin/commit or
  the schema-ensure DDL (which would implicit-commit). Independent
  calls run the service's own transaction including `uniq_source`
  schema ensure.
- `deleteLedgerForEntry` keeps its legacy signature (no product id);
  the product is resolved from the existing source row. If a source
  identity somehow spans products (impossible under the service's
  postings, which are product-scoped), only the first product's rows
  are removed — flagged as residual risk; no live callers exist.
- Balance semantics: `post()` computes balance_after in-lock from the
  locking-read chain (identical totals, race-free); recalculation
  rewrites the chain under the product-row lock in one transaction.

## Behavior deltas (intended)

| Aspect | Before (Core direct SQL) | After (delegated) |
|---|---|---|
| Duplicate post of same source | Duplicate row, balance double-counted | Idempotent replace, single row |
| Concurrent writers | Racy read-modify-write balance | Serialized on product-row lock, NOWAIT retry |
| Caller transaction | Ledger write autocommits independently (survives rollback) | Participates when caller tx open (rolls back together); own tx otherwise |
| Manufacturing absent | Table guard only; writes if table exists | No-op unless Ledger service class exists |
| Balance repair | Unlocked row UPDATEs per row (autocommit each) | Single locked transaction |

## Qualification plan (post-approval, before merge)

1. Disposable `ledger-source-boundary` suite (already green for the service boundary): re-run after the Core edit.
2. Disposable `ledger-writer-locking` + `manufacturing-e2e-cycle` suites: regression evidence that governed paths are unchanged.
3. Grep evidence: no `INSERT INTO stock_ledger_entries` / `UPDATE stock_ledger_entries` / `DELETE FROM stock_ledger_entries` remain under `app/Core/`.
4. Live coverage hooks: ProductionPlans update flow smoke in browser (coverage recalculation unchanged code path).

## Approval requested

One Core change: the three method bodies above in
`app/Core/ManufacturingPostPersistHelper.php`. No signature changes,
no schema changes, no other Core files. Until approved, Core stays
untouched and the bypass stays latent (no live callers).
