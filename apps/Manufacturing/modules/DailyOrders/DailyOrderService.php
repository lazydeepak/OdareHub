<?php

declare(strict_types=1);

namespace Plugins\DailyOrders;

use App\Core\EntityStore;
use App\Core\EntityRegistry;
use App\Core\EntityHookRunner;
use App\Core\EntityPolicyResolver;
use App\Core\EntitySlaEngine;
use App\Core\EntityWorkflowGuard;
use App\Core\EntityDefinitionValidator;
use App\Core\EntityContext;

/**
 * Responsibility: EntityStore facade for the DailyOrder entity
 * plus the verbatim data-exchange import insert.
 * Layer: Plugins\DailyOrders
 * Dependencies: App\Core EntityStore stack, DBDailyOrderGateway
 * (atomic record-level admission: mutations re-verify product
 * organization membership inside the statement, fail-closed).
 * Lifecycle: import inserts start coverage at 0/Low exactly as
 * imports behaved before delegation (Pass 315); entity CRUD goes
 * through definition/hooks/policy.
 * Tables: daily_orders (master owned by this module).
 */
class DailyOrderService
{
    private static ?object $store = null;

    public static function getStore(): object
    {
        if (self::$store === null) {
            self::$store = new EntityStore(
                new EntityRegistry(),
                new DBDailyOrderGateway(),
                new EntityHookRunner(),
                new EntityPolicyResolver(),
                new EntitySlaEngine(),
                new EntityWorkflowGuard(),
                new EntityDefinitionValidator()
            );
        }
        return self::$store;
    }

    public static function setStore(object $store): void
    {
        self::$store = $store;
    }

    public static function resetStore(): void
    {
        self::$store = null;
    }

    public static function create(array $data, EntityContext $context): int
    {
        register_daily_orders_entity();
        return self::getStore()->create('DailyOrder', $data, $context);
    }

    public static function update(int $id, array $data, EntityContext $context, ?array $original = null): bool
    {
        register_daily_orders_entity();
        return self::getStore()->update('DailyOrder', $id, $data, $context, $original);
    }

    public static function delete(int $id, EntityContext $context): bool
    {
        register_daily_orders_entity();
        return self::getStore()->delete('DailyOrder', $id, $context);
    }

    public static function find(int $id, EntityContext $context): ?array
    {
        register_daily_orders_entity();
        return self::getStore()->find('DailyOrder', $id, $context);
    }

    /**
     * Import insert for the Shell data-exchange `mfg.daily_orders`
     * definition (Pass 315; verbatim column list/defaults from the
     * former Shell-side insert). Coverage starts at 0/Low with zero
     * shortage/planned supply, exactly as imports behaved before;
     * per-row failure propagates to the caller's skip handling.
     *
     * @param array<string,mixed> $fields Normalized import fields:
     *   order_date, required_date (nullable), customer_name,
     *   product_id, qty, dispatch_deadline (nullable), status, notes (nullable)
     */
    public static function insertImportedDailyOrder(array $fields): bool
    {
        \App\Core\DB::query(
            'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, dispatch_deadline, coverage_pct, coverage_status, shortage_qty, planned_supply_qty, status, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $fields['order_date'],
                $fields['required_date'],
                $fields['customer_name'],
                $fields['product_id'],
                $fields['qty'],
                $fields['dispatch_deadline'],
                0.0,
                'Low',
                0.0,
                0.0,
                $fields['status'],
                $fields['notes'],
            ]
        );
        return true;
    }
}

class DBDailyOrderGateway
{
    public function create(string $entityKey, array $row): int
    {
        $columns = implode(', ', array_keys($row));
        $placeholders = implode(', ', array_fill(0, count($row), '?'));
        $values = array_values($row);

        \App\Core\DB::query(
            "INSERT INTO daily_orders ({$columns}) VALUES ({$placeholders})",
            $values
        );

        return (int)\App\Core\DB::conn()->insert_id;
    }

    public function read(string $entityKey, int $id): ?array
    {
        return \App\Core\DB::fetchOne('SELECT * FROM daily_orders WHERE id=? LIMIT 1', [$id]);
    }

    /**
     * Atomic record-level admission for DailyOrders mutations: the target
     * order's current product organization must be positively admitted for
     * the current actor, evaluated inside the mutation statement itself.
     * Membership is recomputed here server-side; callers cannot widen it.
     * Non-ok/empty evidence fails closed (1=0).
     *
     * @return array{sql:string,params:array<int,int>}
     */
    private function admissionPredicate(): array
    {
        $memberships = \Plugins\DailyOrders\Services\DailyOrderReportService::eligibleMembershipsForCurrentUser();
        $ids = [];
        if (($memberships['state'] ?? '') === 'ok') {
            foreach ((array)($memberships['ids'] ?? []) as $candidate) {
                $candidateId = (int)$candidate;
                if ($candidateId > 0) {
                    $ids[$candidateId] = $candidateId;
                }
            }
        }
        $ids = array_values($ids);
        if ($ids === []) {
            return ['sql' => '1=0', 'params' => []];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        return [
            'sql' => "EXISTS (SELECT 1 FROM products p WHERE p.id = daily_orders.product_id AND p.organization_id IN ({$placeholders}))",
            'params' => $ids,
        ];
    }

    private function isAdmitted(int $id): bool
    {
        $predicate = $this->admissionPredicate();
        $row = \App\Core\DB::fetchOne(
            "SELECT 1 AS ok FROM daily_orders WHERE id = ? AND {$predicate['sql']} LIMIT 1",
            array_merge([$id], $predicate['params'])
        );
        return is_array($row);
    }

    public function update(string $entityKey, int $id, array $row): bool
    {
        if (empty($row)) {
            return true;
        }

        $sets = [];
        $values = [];
        foreach ($row as $col => $val) {
            $sets[] = "{$col}=?";
            $values[] = $val;
        }
        $values[] = $id;

        $predicate = $this->admissionPredicate();
        $sql = 'UPDATE daily_orders SET ' . implode(', ', $sets) . " WHERE id=? AND {$predicate['sql']}";
        \App\Core\DB::query($sql, array_merge($values, $predicate['params']));

        if ((\App\Core\DB::conn()->affected_rows ?? 0) > 0) {
            return true;
        }
        // Zero changed rows is ambiguous (unchanged values vs denied): only
        // an admitted no-op may report success.
        if (!$this->isAdmitted($id)) {
            throw new \RuntimeException('Daily order organization admission denied.');
        }
        return true;
    }

    public function delete(string $entityKey, int $id): bool
    {
        $predicate = $this->admissionPredicate();
        \App\Core\DB::query(
            "DELETE FROM daily_orders WHERE id=? AND {$predicate['sql']} LIMIT 1",
            array_merge([$id], $predicate['params'])
        );
        if ((\App\Core\DB::conn()->affected_rows ?? 0) > 0) {
            return true;
        }
        $existing = \App\Core\DB::fetchOne('SELECT id FROM daily_orders WHERE id=? LIMIT 1', [$id]);
        if (is_array($existing)) {
            throw new \RuntimeException('Daily order organization admission denied.');
        }
        return true;
    }
}
