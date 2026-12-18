<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-INVENTORY-MUTATION-01 (M1).
 *
 * Exercises the real LedgerMutationService ordering, in-lock validation,
 * idempotency and rollback with doubles. Database concurrency remains
 * deferred to authorized qualification.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/app/Core/helpers.php';
require_once $root . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';

use Plugins\Ledger\Services\LedgerMutationService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};
$threw = static function (callable $fn): ?string {
    try {
        $fn();
        return null;
    } catch (Throwable $e) {
        return $e->getMessage();
    }
};
$fakeConnection = static function (): object {
    return new class {
        public int $begins = 0;
        public int $commits = 0;
        public int $rollbacks = 0;
        public bool $beginResult = true;
        public bool $commitResult = true;
        public function begin_transaction(): bool { $this->begins++; return $this->beginResult; }
        public function commit(): bool { $this->commits++; return $this->commitResult; }
        public function rollback(): bool { $this->rollbacks++; return true; }
    };
};

$state = ['balance' => 100.0, 'rows' => []];
$events = [];
$locker = static function (int $id) use (&$events): bool { $events[] = 'lock'; return $id === 7; };
$reader = static function (int $id, string $module, int $source, string $movement) use (&$state, &$events): array {
    $events[] = 'read';
    $existing = null;
    foreach ($state['rows'] as $row) {
        if ((int)$row['source_id'] === $source && $row['movement_type'] === $movement) { $existing = $row; break; }
    }
    return ['balance' => $state['balance'], 'existing' => $existing];
};
$writer = static function (array $row) use (&$state, &$events): int {
    $events[] = 'write';
    $state['balance'] += (float)$row['qty_delta'];
    $row['id'] = count($state['rows']) + 1;
    $state['rows'][] = $row;
    return (int)$row['id'];
};
$validate80 = static function (float $balance) use (&$events): void {
    $events[] = 'validate';
    if ($balance + 0.0001 < 80.0) {
        throw new RuntimeException('insufficient stock available');
    }
};
$post = static fn(int $productId, int $source, float $qty, ?callable $validate, object $connection): array => LedgerMutationService::post(
    $productId, 'DISPATCH_OUT', $qty, 'DE-' . $source, 'DispatchEntries', $source, '', $validate, false, $connection, $locker, $reader, $writer
);

// 1. First conditional clearance executes against 100.
$connection = $fakeConnection();
$events = [];
$first = $post(7, 1, -80.0, $validate80, $connection);
$check($first['posted'] === true && $first['balance_before'] === 100.0 && $first['balance_after'] === 20.0, 'first 80-unit mutation posts against 100 with balance 20');
$check($events === ['lock', 'read', 'validate', 'write'], 'lock precedes balance read, validation and write');
$check($connection->begins === 1 && $connection->commits === 1 && $connection->rollbacks === 0, 'successful mutation commits once');

// 2. Second clearance revalidates under the same serialization and is rejected.
$connection = $fakeConnection();
$events = [];
$message = $threw(static fn() => $post(7, 2, -80.0, $validate80, $connection));
$check($message !== null && str_contains($message, 'insufficient stock'), 'second 80-unit mutation is rejected against the remaining 20');
$check($state['balance'] === 20.0 && count($state['rows']) === 1, 'rejected mutation changes no stock and writes no ledger row');
$check($connection->rollbacks === 1 && $connection->commits === 0, 'rejected mutation rolls back');

// 3. Replay of the same source identity is idempotent.
$connection = $fakeConnection();
$events = [];
$replay = $post(7, 1, -80.0, $validate80, $connection);
$check($replay['replayed'] === true && $replay['posted'] === false, 'duplicate source identity is replayed, not posted');
$check(count($state['rows']) === 1 && !in_array('write', $events, true), 'replay writes no second ledger row');

// 4. Missing Product fails closed before any read or write.
$connection = $fakeConnection();
$events = [];
$check($threw(static fn() => $post(999, 3, -10.0, null, $connection)) !== null, 'missing Product is rejected');
$check(!in_array('read', $events, true) && !in_array('write', $events, true), 'missing Product performs no balance read or write');
$check($connection->rollbacks === 1, 'missing Product rolls back');

// 5. Transaction initiation failure is not reported as success.
$connection = $fakeConnection();
$connection->beginResult = false;
$events = [];
$check($threw(static fn() => $post(7, 4, -10.0, null, $connection)) !== null, 'failed transaction initiation is rejected');
$check(!in_array('lock', $events, true), 'failed initiation acquires no lock');

// 6. Commit failure rolls back.
$connection = $fakeConnection();
$connection->commitResult = false;
$check($threw(static fn() => $post(7, 5, -10.0, null, $connection)) !== null, 'failed commit is rejected');
$check($connection->rollbacks === 1, 'failed commit rolls back');

// 7. Replace mode subtracts existing row qty_delta before validating availability.
$state = ['balance' => 20.0, 'rows' => [['id' => 1, 'source_id' => 1, 'movement_type' => 'DISPATCH_OUT', 'qty_delta' => -80.0, 'balance_after' => 20.0]]];
$connection = $fakeConnection();
$events = [];
$deleter = static function (int $id, string $module, int $source, string $movement) use (&$state, &$events): void {
    $events[] = 'delete';
    $next = [];
    foreach ($state['rows'] as $row) {
        if ((int)$row['source_id'] === $source && $row['movement_type'] === $movement) {
            $state['balance'] -= (float)$row['qty_delta'];
            continue;
        }
        $next[] = $row;
    }
    $state['rows'] = $next;
};
$validate90 = static function (float $balance) use (&$events): void {
    $events[] = 'validate';
    if ($balance + 0.0001 < 90.0) {
        throw new RuntimeException('insufficient stock available');
    }
};
$replaced = LedgerMutationService::post(
    7, 'DISPATCH_OUT', -90.0, 'DE-1', 'DispatchEntries', 1, '', $validate90, true, $connection, $locker, $reader, $writer, null, $deleter
);
$check($replaced['posted'] === true && $replaced['balance_before'] === 100.0 && $replaced['balance_after'] === 10.0, 'replace mode excludes existing row delta before validation and balance calculation');
$check($events === ['lock', 'read', 'validate', 'delete', 'write'], 'replace mode deletes existing row inside lock before write');
$check($state['balance'] === 10.0 && count($state['rows']) === 1, 'replace mode leaves one updated ledger row with remaining balance 10');

// 8. Input contract.
$check($threw(static fn() => LedgerMutationService::post(0, 'DISPATCH_OUT', -1.0, '', 'DispatchEntries', 1)) !== null, 'missing Product identity is rejected');

echo "\nLedger mutation service probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
