<?php

declare(strict_types=1);

/**
 * DB-free focused contract for Machine realtime false-zero containment
 * (Planner assignment 1c089641): getKpiMachines must return null
 * unconditionally (omission, never fabricated zeros), must not invoke
 * the adapter or database, must leave no cache entries, and must not
 * disturb the QC extractor or other provider paths.
 *
 * Executable assertions via reflection in a DB-less process: reaching
 * the return proves no adapter/DB call (any DB touch would throw
 * without configuration); source assertions pin the method body.
 * Browser/client behavior is source-traced in the umbrella brief and
 * intentionally not claimed here.
 */

$root = dirname(__DIR__, 2);
$autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$provider = new \Apps\Shell\Services\OperatorRealtimeKpiProvider();
$ref = new \ReflectionClass($provider);
$method = $ref->getMethod('getKpiMachines');

$result = $method->invoke($provider, 'anyone', 'summary');
$check($result === null, 'machines extractor returns null for summary key (DB-less execution)');
$resultOther = $method->invoke($provider, 'anyone', 'critical_orders');
$check($resultOther === null, 'machines extractor returns null for non-summary key');

$cache = new \Apps\Shell\Services\OperatorRealtimeCacheManager();
$viewResult = $provider->getKpiForView('machines', 'anyone', ['summary'], $cache);
$check($viewResult === [], 'getKpiForView machines omits summary key entirely', json_encode($viewResult));
$check($cache->get('kpi:machines:anyone:summary') === null, 'no new machine KPI cache entry written');

$source = (string)file_get_contents($root . '/apps/Shell/Services/OperatorRealtimeKpiProvider.php');
$start = strpos($source, 'private function getKpiMachines');
$end = $start === false ? false : strpos($source, "\n    }", $start);
$body = ($start === false || $end === false) ? '' : substr($source, $start, $end - $start);
$check($body !== '', 'getKpiMachines body located');
$check(
    !str_contains($body, 'MachinesAdapter') && !str_contains($body, 'getData(') && !str_contains($body, 'DB::'),
    'extractor body invokes neither adapter nor database'
);
$check(!str_contains($body, "?? 0"), 'no zero-coalesced fabrication remains in extractor body');
$check(str_contains($body, 'Containment (2026-12-27)'), 'containment rationale comment present');
$check(str_contains($source, "'machines' => \$this->getKpiMachines(\$username, \$key)"), 'machines view registration retained');
$check(str_contains($source, "\$adapter->getData(['user_id' => \$userId])"), 'QC extractor unchanged');

echo sprintf("Machine realtime containment contract: %d passed, %d failed\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
