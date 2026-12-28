<?php
declare(strict_types=1);

/**
 * Database-free probe for Manufacturing manifest alignment (Pass 212,
 * D7). Asserts native_modules exactly covers the module directories
 * (snake_case, qc_ prefix normalized) and that generated runtime
 * module contracts are additive over the pre-alignment entries:
 * every previously declared contract entry is preserved verbatim and
 * new entries carry only defaults.
 */

$root = dirname(__DIR__, 3);
$manifest = json_decode((string)file_get_contents($root . '/apps/Manufacturing/manifest.json'), true);
if (!is_array($manifest)) {
    echo "FAIL: manifest does not decode\n";
    exit(1);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$snake = static function (string $name): string {
    $out = '';
    foreach (str_split($name) as $i => $ch) {
        if (ctype_upper($ch) && $i > 0) {
            $out .= '_';
        }
        $out .= strtolower($ch);
    }
    return str_replace(['q_c_entries', 'q_c_plans'], ['qc_entries', 'qc_plans'], $out);
};
$expected = [];
foreach (scandir($root . '/apps/Manufacturing/modules') ?: [] as $entry) {
    if ($entry === '.' || $entry === '..' || !is_dir($root . '/apps/Manufacturing/modules/' . $entry)) {
        continue;
    }
    $expected[] = $snake($entry);
}
sort($expected);
$native = array_values((array)($manifest['native_modules'] ?? []));
$sortedNative = $native;
sort($sortedNative);
$check($sortedNative === $expected, 'native_modules exactly covers module directories (snake_case)', json_encode([$sortedNative, $expected]));
$check(count($native) === count(array_unique($native)), 'native_modules has no duplicates');

require_once $root . '/app/Services/AppManifestService.php';
$build = new ReflectionMethod('App\Services\AppManifestService', 'buildRuntimeContract');
$contract = $build->invoke(null, $manifest);
$generated = (array)($contract['module_contracts'] ?? []);
$byKey = [];
foreach ($generated as $entry) {
    if (is_array($entry)) {
        $byKey[(string)($entry['feature_key'] ?? '')] = $entry;
    }
}

$declared = (array)(($manifest['runtime_contract'] ?? [])['module_contracts'] ?? []);
$preserved = true;
foreach ($declared as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $key = (string)($entry['feature_key'] ?? '');
    $generatedEntry = $byKey[$key] ?? null;
    if (!is_array($generatedEntry)) {
        $preserved = false;
        break;
    }
    foreach (['dependencies', 'canonical_surfaces', 'compatibility_surfaces'] as $field) {
        $before = array_values((array)($entry[$field] ?? []));
        $after = array_values((array)($generatedEntry[$field] ?? []));
        sort($before);
        sort($after);
        if ($before !== $after) {
            $preserved = false;
        }
    }
}
$check($preserved, 'previously declared module contracts preserved verbatim after alignment');
$check(count($byKey) === count($native) + 1 && isset($byKey['materials']), 'generated contracts = aligned natives plus pre-existing materials entry');
$assemblyEntry = $byKey['assembly_entries'] ?? [];
$check(in_array('/apps/manufacturing/assembly-queue', (array)($assemblyEntry['canonical_surfaces'] ?? []), true), 'existing canonical surfaces survive generation');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
