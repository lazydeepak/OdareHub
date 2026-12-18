<?php
declare(strict_types=1);

/**
 * Database-free probe for the OH-MFG-DISPATCH-RELEASE-01 transactional executor.
 *
 * Uses doubles for the connection, locked-entry reader, owner updater,
 * transition recorder, audit logger, release validator and authority. The real
 * executor control flow, transaction boundaries and rollback intent are
 * exercised; database concurrency remains deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/app/Core/helpers.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchReleaseExecutor.php';

use App\Core\EntityContext;
use Plugins\DispatchEntries\Services\DispatchReleaseAuthority;
use Plugins\DispatchEntries\Services\DispatchReleaseExecutor;
use Plugins\DispatchEntries\Services\DispatchWorkflow;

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

$context = new EntityContext(5, ['app_user']);
$entry = ['id' => 88, 'dispatch_status' => 'Draft', 'dispatched_at' => null, 'completion_status' => 'draft', 'released_at' => null, 'product_id' => 7, 'production_entry_id' => 55, 'qc_entry_id' => 101, 'locked_at' => null, 'approval_status' => ''];

$fakeConnection = static function (): object {
    return new class {
        public int $begins = 0;
        public int $commits = 0;
        public int $rollbacks = 0;
        public bool $commitResult = true;
        public function begin_transaction(): bool { $this->begins++; return true; }
        public function commit(): bool { $this->commits++; return $this->commitResult; }
        public function rollback(): bool { $this->rollbacks++; return true; }
    };
};
$authorityAllow = static fn(array $record, string $action, ?array $scope): array => ['allowed' => true, 'reason' => '', 'capability' => DispatchReleaseAuthority::CAP_RELEASE];
$authorityDeny = static fn(string $reason): callable => static fn(array $record, string $action, ?array $scope): array => ['allowed' => false, 'reason' => $reason, 'capability' => DispatchReleaseAuthority::CAP_RELEASE];
$validatorOk = static fn(array $record): array => [];
$validatorFail = static function (array $record): array {
    throw new RuntimeException('Dispatch quantity exceeds releasable QC quantity.');
};

$run = static function (
    array $input,
    object $connection,
    array $lockedEntry = [],
    ?callable $authority = null,
    ?callable $validator = null,
    ?callable $audit = null,
    mixed &$capturedUpdate = null,
    mixed &$capturedTransition = null,
    ?callable $updater = null
) use ($context, $entry, $authorityAllow, $validatorOk): array {
    $lockedEntry = $lockedEntry === [] ? $entry : $lockedEntry;
    $input['expected_status'] = $input['expected_status'] ?? (string)($lockedEntry['dispatch_status'] ?? '');
    $capturedUpdate = null;
    $capturedTransition = null;
    return DispatchReleaseExecutor::execute(
        $input,
        $context,
        null,
        ['id' => 5],
        static fn(int $id): ?array => (int)($lockedEntry['id'] ?? 0) === $id ? $lockedEntry : null,
        $updater ?? static function (int $id, array $data, EntityContext $ctx, array $original) use (&$capturedUpdate): bool {
            $capturedUpdate = $data;
            return true;
        },
        static function (int $id, string $from, string $to, string $reason) use (&$capturedTransition): void {
            $capturedTransition = [$id, $from, $to, $reason];
        },
        $audit ?? static fn(int $id, string $from, string $to, string $action): array => ['ok' => true],
        $validator ?? $validatorOk,
        $authority ?? $authorityAllow,
        $connection
    );
};

// Successful release.
$connection = $fakeConnection();
$result = $run(['dispatch_entry_id' => '88', 'action' => 'release'], $connection, [], null, null, null, $update, $transition);
$check($result['target'] === 'Ready' && $result['dispatch_entry_id'] === 88, 'release returns the exact record and Ready target');
$check(($update['dispatch_status'] ?? '') === 'Ready' && ($update['released_at'] ?? '') !== '', 'release persists Ready with release evidence');
$check(($transition[1] ?? '') === 'Draft' && ($transition[2] ?? '') === 'Ready', 'release records the lifecycle transition');
$check($connection->begins === 1 && $connection->commits === 1 && $connection->rollbacks === 0, 'successful release commits exactly once');

// Release allowance failure.
$connection = $fakeConnection();
$failedUpdate = null;
$failedTransition = null;
$message = $threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release'], $connection, [], null, $validatorFail, null, $failedUpdate, $failedTransition));
$check($message !== null && str_contains($message, 'releasable QC'), 'insufficient allowance is rejected');
$check($connection->rollbacks === 1 && $connection->commits === 0 && $failedUpdate === null, 'allowance failure rolls back before any write');

// Stale state.
$connection = $fakeConnection();
$message = $threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release', 'expected_status' => 'Open'], $connection));
$check($message !== null && str_contains($message, 'state changed'), 'stale expected state is rejected');
$check($connection->rollbacks === 1 && $connection->commits === 0, 'stale state rolls back');

// Forged / missing trusted evidence for suspension.
$connection = $fakeConnection();
$message = $threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'suspend', 'reason' => 'quality hold'], $connection, array_merge($entry, ['dispatch_status' => 'Ready', 'released_at' => null]), $authorityDeny('release_evidence_missing')));
$check($message !== null && str_contains($message, 'release_evidence_missing'), 'suspension without trusted release evidence is rejected');
$check($connection->rollbacks === 1 && $connection->commits === 0, 'forged evidence rolls back');

// Audit failure.
$connection = $fakeConnection();
$message = $threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release'], $connection, [], null, null, static fn(int $id, string $from, string $to, string $action): array => ['ok' => false]));
$check($message !== null && str_contains($message, 'audit evidence'), 'audit failure is rejected');
$check($connection->rollbacks === 1 && $connection->commits === 0, 'audit failure rolls back the mutation');

// Failed entry update.
$connection = $fakeConnection();
$message = $threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release'], $connection, [], null, null, null, $failedWrite, $failedTransition, static fn(int $id, array $data, EntityContext $ctx, array $original): bool => false));
$check($message !== null && str_contains($message, 'update failed'), 'a failed entry update is rejected');
$check($connection->rollbacks === 1 && $connection->commits === 0, 'failed entry update rolls back');
$check($failedTransition === null, 'no transition is recorded after a failed entry update');

// Terminal and executed records.
$connection = $fakeConnection();
$check($threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release'], $connection, array_merge($entry, ['dispatch_status' => 'Dispatched']))) !== null, 'executed record is rejected');
$check($connection->rollbacks === 1, 'executed record rolls back');
$connection = $fakeConnection();
$check($threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release'], $connection, array_merge($entry, ['dispatched_at' => '2026-12-18 09:00:00']))) !== null, 'record with physical dispatch timestamp is rejected');
$connection = $fakeConnection();
$check($threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release'], $connection, array_merge($entry, ['completion_status' => 'completed']))) !== null, 'completed record is rejected');

// Governance lock.
$connection = $fakeConnection();
$message = $threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'release'], $connection, array_merge($entry, ['locked_at' => '2026-12-18 00:00:00'])));
$check($message !== null && str_contains($message, 'governance-locked'), 'governance-locked record is rejected');
$check($connection->rollbacks === 1 && $connection->commits === 0, 'governance lock rolls back');

// Malformed identity and unknown action never open a transaction.
$connection = $fakeConnection();
$check($threw(static fn() => $run(['dispatch_entry_id' => 'abc', 'action' => 'release'], $connection)) !== null, 'malformed record identity is rejected');
$check($connection->begins === 0, 'malformed identity opens no transaction');
$connection = $fakeConnection();
$check($threw(static fn() => $run(['dispatch_entry_id' => 88, 'action' => 'explode'], $connection)) !== null, 'unknown action is rejected');
$check($connection->begins === 0, 'unknown action opens no transaction');

// Two conditional clearances of 80 against 100: no quantity commitment.
$available = 100.0;
$conditionalValidator = static function (array $record) use (&$available): array {
    if (80.0 > $available + 0.0001) {
        throw new RuntimeException('insufficient available quantity');
    }
    return [];
};
$first = $run(['dispatch_entry_id' => 88, 'action' => 'release'], $fakeConnection(), [], null, $conditionalValidator, null, $updateA);
$second = $run(['dispatch_entry_id' => 89, 'action' => 'release'], $fakeConnection(), array_merge($entry, ['id' => 89]), null, $conditionalValidator, null, $updateB);
$check($first['target'] === 'Ready' && $second['target'] === 'Ready', 'both conditional clearances are authorized against the same 100 available');
$check($available === 100.0, 'conditional clearance commits no quantity');
$check(!array_key_exists('reserved_qty', (array)$updateA) && !array_key_exists('allocated_qty', (array)$updateA), 'release writes no reservation or allocation fields');
$check(DispatchWorkflow::countsAsReleased('Ready') === false, 'Ready performs no released-quantity accounting');

echo "\nDispatch release executor probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
