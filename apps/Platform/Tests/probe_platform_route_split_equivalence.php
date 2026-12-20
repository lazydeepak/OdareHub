<?php
declare(strict_types=1);

/**
 * Database-free equivalence harness for the OH-ARCH-ROUTES-3B Platform route
 * split. Reconstructs the route file from the parent plus its ordered chunk
 * files and proves token-level equality with the pre-split baseline, ordered
 * registration parity, complete statement accounting, resolved import
 * equality and the absence of path-sensitive expressions in chunks.
 */

$root = dirname(__DIR__, 3);
$parentPath = $root . '/apps/Platform/routes.php';
$routesDir = $root . '/apps/Platform/Routes';
$mapPath = $routesDir . '/split-map.json';

// sha256 of the significant-token stream of apps/Platform/routes.php before
// the split. Update only together with an intentional route-file change.
const BASELINE_TOKEN_SHA256 = 'b9d35836fa9b73b3278c52e8ad23b0d32856a7a73068cc78e4f7ee43fe9b12b6';
const BASELINE_DIRECT_REGISTRATIONS = 108;
const BASELINE_DYNAMIC_REGISTRATIONS = 5;
const BASELINE_ROUTER_TOKENS = 109;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$significant = static function (string $text): string {
    $out = '';
    foreach (token_get_all($text) as $token) {
        if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $out .= is_array($token) ? $token[1] : $token;
    }
    return $out;
};

$parent = (string)file_get_contents($parentPath);
$map = json_decode((string)file_get_contents($mapPath), true);
$check(is_array($map) && $map !== [], 'split map exists and is non-empty');

// ── 1. Complete top-level statement accounting ──
$previousEnd = 81;
$accounting = true;
$allFilesPresent = true;
foreach ((array)$map as $file => $range) {
    $start = (int)($range['start'] ?? 0);
    $end = (int)($range['end'] ?? 0);
    if ($start !== $previousEnd + 1 || $end < $start) {
        $accounting = false;
    }
    $previousEnd = $end;
    if (!is_file($routesDir . '/' . $file)) {
        $allFilesPresent = false;
    }
}
$check($accounting, 'chunk ranges are contiguous from line 82 with no overlap or gap');
$check($allFilesPresent, 'every mapped chunk file exists');

// ── 2. Reconstruct the parent route source from chunks ──
$blockStart = strpos($parent, '// ── Route split:');
$blockEndMarker = '// ── End route split ──';
$blockEnd = strpos($parent, $blockEndMarker);
$check($blockStart !== false && $blockEnd !== false && $blockEnd > $blockStart, 'parent contains the ordered route-split block');

$chunkBody = static function (string $chunk): string {
    $body = preg_replace('/^<\?php\ndeclare\(strict_types=1\);\n\n/', '', $chunk) ?? $chunk;
    $body = preg_replace('/^(use [^;]+;\n)+\n?/', '', $body) ?? $body;
    return $body;
};

$bodies = [];
foreach ((array)$map as $file => $range) {
    $bodies[] = $chunkBody((string)file_get_contents($routesDir . '/' . $file));
}
$reconstructed = substr($parent, 0, (int)$blockStart)
    . implode("\n", $bodies)
    . substr($parent, (int)$blockEnd + strlen($blockEndMarker));

$check(hash('sha256', $significant($reconstructed)) === BASELINE_TOKEN_SHA256,
    'normalized token reconstruction equals the pre-split baseline (order, conditions, handlers and guards)');

// ── 3. Ordered registration parity ──
$routerTokens = preg_match_all('/\$router\b/', $reconstructed);
$check($routerTokens === BASELINE_ROUTER_TOKENS, 'router token count matches the baseline accounting (109)');
$registrations = preg_match_all('/\$router->(get|post)\(/', $reconstructed);
$check($registrations === BASELINE_DIRECT_REGISTRATIONS, 'direct registrations match the baseline (108)');
$check(substr_count($reconstructed, 'studio_register_gui_studio_routes($router') === 1, 'conditional Studio registrar call is preserved exactly once');

$manifest = [];
$tokens = token_get_all($reconstructed);
$count = count($tokens);
for ($i = 0; $i < $count; $i++) {
    if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_VARIABLE || $tokens[$i][1] !== '$router') {
        continue;
    }
    $j = $i + 1;
    while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { $j++; }
    $operator = $j < $count && is_array($tokens[$j]) ? $tokens[$j][1] : ($tokens[$j] ?? '');
    if ($operator !== '->') { continue; }
    $j++;
    while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { $j++; }
    $method = is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j];
    if (!in_array($method, ['get', 'post'], true)) { continue; }
    $j++;
    while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { $j++; }
    if (($tokens[$j] ?? '') !== '(') { continue; }
    $j++;
    while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) { $j++; }
    $expression = '';
    $depth = 0;
    for (; $j < $count; $j++) {
        $token = $tokens[$j];
        $text = is_array($token) ? $token[1] : $token;
        if ($text === '(' || $text === '[') { $depth++; }
        if ($text === ')' || $text === ']') {
            if ($depth === 0) { break; }
            $depth--;
        }
        if ($depth === 0 && $text === ',') { break; }
        if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT], true)) { continue; }
        $expression .= $text;
    }
    $manifest[] = strtolower($method) . ' ' . $expression;
}
$dynamic = count(array_filter($manifest, static fn(string $row): bool => !str_starts_with(explode(' ', $row, 2)[1] ?? '', "'") && !str_starts_with(explode(' ', $row, 2)[1] ?? '', '"')));
$check(count($manifest) === BASELINE_DIRECT_REGISTRATIONS, 'ordered manifest contains all 108 registrations');
$check($dynamic === BASELINE_DYNAMIC_REGISTRATIONS, 'manifest preserves the 5 dynamic path expressions');
$check(count($manifest) - $dynamic === BASELINE_DIRECT_REGISTRATIONS - BASELINE_DYNAMIC_REGISTRATIONS, 'manifest preserves the 103 literal path expressions');

// ── 4. Resolved import equality ──
preg_match_all('/^use\s+([^;]+);/m', $parent, $parentUse);
$globalImports = [];
foreach ($parentUse[1] as $import) {
    $parts = explode('\\', trim($import));
    $globalImports[end($parts)] = trim($import);
}
$importsByChunk = [];
foreach ((array)$map as $file => $range) {
    $chunk = (string)file_get_contents($routesDir . '/' . $file);
    preg_match_all('/^use\s+([^;]+);/m', $chunk, $chunkUse);
    $chunkImports = [];
    foreach ($chunkUse[1] as $import) {
        $parts = explode('\\', trim($import));
        $chunkImports[end($parts)] = trim($import);
    }
    $importsByChunk[$file] = $chunkImports;
    $body = $chunkBody($chunk);
    $missing = [];
    foreach ($globalImports as $short => $fqcn) {
        if (preg_match('/\b' . preg_quote($short, '/') . '\b/', $body) === 1
            && ($chunkImports[$short] ?? null) !== $fqcn) {
            $missing[] = $short;
        }
    }
    $check($missing === [], 'chunk ' . $file . ' resolves every referenced import');
}

// ── 5. Path-sensitive expressions stay in the parent ──
$pathSensitive = ['__DIR__', '__FILE__', '__LINE__'];
$chunkLeaks = [];
foreach ((array)$map as $file => $range) {
    $chunk = (string)file_get_contents($routesDir . '/' . $file);
    foreach ($pathSensitive as $needle) {
        if (str_contains($chunkBody($chunk), $needle)) {
            $chunkLeaks[] = $file . ':' . $needle;
        }
    }
}
$check($chunkLeaks === [], 'no chunk contains __DIR__, __FILE__ or __LINE__');
$check(str_contains($parent, "require_once __DIR__ . '/bootstrap.php';"), 'bootstrap and path-sensitive requires remain in the parent');

echo "\nPlatform route-split equivalence: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
