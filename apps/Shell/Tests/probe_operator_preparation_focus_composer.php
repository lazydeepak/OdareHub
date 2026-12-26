<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/apps/Shell/Composers/OperatorPreparationFocusComposer.php';

use Apps\Shell\Composers\OperatorPreparationFocusComposer;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$translator = static fn(string $key, string $fallback, array $params = []): string => 'L:' . $key;

$expectedKeys = [
    'ready_rows', 'title', 'subtitle', 'selected_date', 'selected_product_id', 'products',
    'assembly_rows', 'qc_rows', 'authorized', 'can_mutate', 'assembly_allowed',
    'qc_allowed', 'flash', 'error',
];

// ── Populated projection ──
$_SESSION = [
    'operator_processing_flash_ok' => 'Saved',
    'operator_processing_flash_err' => 'Old error',
    'unrelated' => 'keep',
];
$calls = [];
$projection = static function (string $date, ?array $user, int $productId, string $dashboardType) use (&$calls): array {
    $calls[] = [$date, $user, $productId, $dashboardType];
    return [
        'selected_date' => '2026-12-05',
        'selected_product_id' => 77,
        'products' => [['id' => 1]],
        'assembly_rows' => [['id' => 2]],
        'qc_rows' => [['id' => 3]],
        'authorized' => 1,
        'can_mutate' => 0,
        'assembly_allowed' => true,
        'qc_allowed' => false,
        'extra_secret' => 'must not leak',
    ];
};
$user = ['id' => 9, 'name' => 'Ada'];
$payload = (new OperatorPreparationFocusComposer($projection, static fn() => $user, $translator))->build(['preparation_date' => '2026-12-01', 'product_id' => '42'], 'leader');

$assert(count($calls) === 1, 'the owner projection adapter is called exactly once');
$assert($calls[0] === ['2026-12-01', ['id' => 9, 'name' => 'Ada'], 42, 'leader'], 'adapter receives the validated date, user array, product id, and supplied dashboard type');
$assert(array_keys($payload) === $expectedKeys, 'payload keeps the exact owner-facing key allowlist');
$assert(!array_key_exists('extra_secret', $payload), 'unexpected projection keys do not leak into the payload');
$assert($payload['selected_date'] === '2026-12-05' && $payload['selected_product_id'] === 77, 'projection identity wins over the requested defaults');
$assert($payload['products'] === [['id' => 1]] && $payload['assembly_rows'] === [['id' => 2]] && $payload['qc_rows'] === [['id' => 3]], 'projection rows are preserved as arrays');
$assert($payload['ready_rows'] === [], 'ready rows stay empty without a dispatch projection (existing fixtures unaffected)');
$assert($payload['authorized'] === true && $payload['can_mutate'] === false, 'authority flags are cast to booleans');
$assert($payload['assembly_allowed'] === true && $payload['qc_allowed'] === false, 'lane flags are cast to booleans');
$assert($payload['flash'] === 'Saved' && $payload['error'] === 'Old error', 'session flash values populate the payload');
$assert(!isset($_SESSION['operator_processing_flash_ok'], $_SESSION['operator_processing_flash_err']), 'both flash keys are consumed');
$assert(($_SESSION['unrelated'] ?? null) === 'keep', 'unrelated session values are preserved');
$assert($payload['title'] === 'L:operator.processing.title' && $payload['subtitle'] === 'L:operator.processing.subtitle', 'titles use the translation seam');

// ── Missing projection keys ──
$_SESSION = [];
$empty = (new OperatorPreparationFocusComposer(
    static fn(string $date, ?array $user, int $productId, string $dashboardType): array => [],
    static fn() => null,
    $translator
))->build(['preparation_date' => '2026-12-02']);
$assert($empty['selected_date'] === '2026-12-02' && $empty['selected_product_id'] === 0, 'missing projection identity falls back to the requested date and zero product');
$assert($empty['products'] === [] && $empty['assembly_rows'] === [] && $empty['qc_rows'] === [], 'missing projection rows fall back to empty arrays');
$assert($empty['authorized'] === false && $empty['can_mutate'] === false && $empty['assembly_allowed'] === false && $empty['qc_allowed'] === false, 'missing projection flags fall back to false');
$assert($empty['flash'] === '' && $empty['error'] === '', 'absent session flash yields empty strings');

// ── Invalid date shape and non-numeric product ──
$invalidCalls = [];
$invalid = (new OperatorPreparationFocusComposer(
    static function (string $date, ?array $user, int $productId, string $dashboardType) use (&$invalidCalls): array {
        $invalidCalls[] = [$date, $productId, $dashboardType];
        return [];
    },
    static fn() => ['id' => 1],
    $translator
))->build(['preparation_date' => 'not-a-date', 'product_id' => 'abc']);
$assert($invalidCalls === [[date('Y-m-d'), 0, 'operator']], 'invalid date shape falls back to today and defaults product/type');
$assert($invalid['selected_date'] === date('Y-m-d'), 'payload date falls back to today when the projection omits it');

// ── Calendar-invalid date keeps the original throw and does not consume flash ──
$_SESSION = ['operator_processing_flash_ok' => 'Pending'];
$adapterCalled = false;
$threw = false;
try {
    (new OperatorPreparationFocusComposer(
        static function () use (&$adapterCalled): array {
            $adapterCalled = true;
            return [];
        },
        static fn() => ['id' => 1],
        $translator
    ))->build(['preparation_date' => '2026-13-99']);
} catch (Throwable $e) {
    $threw = true;
}
$assert($threw && $adapterCalled === false, 'calendar-invalid date throws before the adapter, preserving original behavior');
$assert(($_SESSION['operator_processing_flash_ok'] ?? null) === 'Pending', 'failed date parsing does not consume flash');

// ── Projection failure propagates and does not consume flash ──
$_SESSION = ['operator_processing_flash_ok' => 'Pending'];
$propagated = false;
try {
    (new OperatorPreparationFocusComposer(
        static fn(): array => throw new RuntimeException('projection unavailable'),
        static fn() => ['id' => 1],
        $translator
    ))->build([]);
} catch (RuntimeException $e) {
    $propagated = $e->getMessage() === 'projection unavailable';
}
$assert($propagated, 'projection failure propagates instead of being silently swallowed');
$assert(($_SESSION['operator_processing_flash_ok'] ?? null) === 'Pending', 'projection failure does not consume flash');

echo "\nPreparation focus composer probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
