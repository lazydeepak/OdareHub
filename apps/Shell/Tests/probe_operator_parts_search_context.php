<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-SHELL-PARTS-NAV-01 parts search-context continuity.
 *
 * Exercises the pure navigation helpers and renders the two operator views
 * with fixtures. No database connection or schema initialization occurs.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Shell/Composers/OperatorDashboardComposer.php';

use Apps\Shell\Composers\OperatorDashboardComposer;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

// --- Search normalization ---
$check(OperatorDashboardComposer::normalizePartsSearch('  ABC  ') === 'ABC', 'outer whitespace is trimmed');
$check(OperatorDashboardComposer::normalizePartsSearch(' A  B ') === 'A  B', 'interior whitespace is preserved like the search consumer');
$check(OperatorDashboardComposer::normalizePartsSearch(str_repeat('x', 80)) === str_repeat('x', 80), 'exactly 80 code points is accepted');
$check(OperatorDashboardComposer::normalizePartsSearch(str_repeat('x', 81)) === '', 'over-limit search is rejected, never truncated');
$check(OperatorDashboardComposer::normalizePartsSearch(['x']) === '', 'non-scalar search is rejected');
$check(OperatorDashboardComposer::normalizePartsSearch(null) === '', 'missing search is empty');
$check(OperatorDashboardComposer::normalizePartsSearch("\xC3") === '', 'malformed UTF-8 is rejected');
$check(OperatorDashboardComposer::normalizePartsSearch(str_repeat('あ', 80)) !== '', 'multibyte search within 80 code points is preserved');
$check(OperatorDashboardComposer::normalizePartsSearch(str_repeat('あ', 81)) === '', 'over-limit multibyte search is rejected');
$check(OperatorDashboardComposer::normalizePartsSearch(str_repeat('😀', 80)) !== '', 'supplementary-plane characters count as code points');
$check(OperatorDashboardComposer::normalizePartsSearch("e\u{0301}") === "e\u{0301}", 'combining sequences are preserved');
$check(OperatorDashboardComposer::normalizePartsSearch('A&B/C?D') === 'A&B/C?D', 'reserved characters are preserved as search data');
$check(OperatorDashboardComposer::normalizePartsSearch('部品 検索') === '部品 検索', 'Japanese search is preserved');
$check(OperatorDashboardComposer::normalizePartsSearch('खोज शब्द') === 'खोज शब्द', 'Nepali search is preserved');

// --- Destination construction ---
$base = '/u/alice/parts/detail';
$check(OperatorDashboardComposer::partsDetailUrl($base, 7, '') === $base . '?part_id=7', 'unfiltered destination carries only the exact part id');
$check(OperatorDashboardComposer::partsDetailUrl($base, '7', 'A B&C/D') === $base . '?part_id=7&q=A%20B%26C%2FD',
    'reserved characters are percent-encoded');
$check(OperatorDashboardComposer::partsDetailUrl($base, '07', 'x') === '', 'non-canonical ids are rejected');
$check(OperatorDashboardComposer::partsDetailUrl($base, ['7'], 'x') === '', 'array ids are rejected');
$check(OperatorDashboardComposer::partsDetailUrl($base, '99999999999999999999999999', 'x') === '', 'unrepresentable numeric ids are rejected');
$check(OperatorDashboardComposer::partsDetailUrl($base, 0, 'x') === '', 'zero ids are rejected');
$malicious = OperatorDashboardComposer::partsDetailUrl($base, 7, '../bob?x=1');
$check(str_starts_with($malicious, $base . '?'), 'search cannot alter the destination path');
$check(str_contains($malicious, 'q=..%2Fbob%3Fx%3D1'), 'search is encoded as data');

$partsBase = '/u/alice/parts';
$check(OperatorDashboardComposer::partsBackUrl($partsBase, '') === $partsBase, 'unfiltered back link is unchanged');
$check(OperatorDashboardComposer::partsBackUrl($partsBase, ' Widget ') === $partsBase . '?q=Widget', 'back link restores the normalized search');
$check(OperatorDashboardComposer::partsBackUrl($partsBase, ['x']) === $partsBase, 'malformed search cannot generate a back destination');

// --- Rendered fixtures ---
$renderer = new class {
    public function tr(string $key, string $fallback = '', array $params = []): string
    {
        return $fallback !== '' ? $fallback : $key;
    }

    /** @param array<string,mixed> $vars */
    public function render(string $view, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        include APP_ROOT . '/apps/Shell/Views/operator/' . $view;
        return (string)ob_get_clean();
    }
};

$row = ['id' => 7, 'parts_name' => 'Widget', 'parts_number' => 'W-7', 'model' => 'M1', 'stock' => 1, 'today_demand' => 2, 'coverage' => '90%', 'next_plan_date' => '-', 'next_plan_qty' => 0];
$listHtml = $renderer->render('parts.php', [
    'data' => ['username' => 'alice'],
    'currentQuery' => ['q' => 'Widget 7'],
    'partsTable' => ['rows' => [$row], 'empty_label' => 'No parts found.'],
    'partsBaseUrl' => $partsBase,
    'partsDetailBaseUrl' => $base,
]);
$expectedDetail = $base . '?part_id=7&amp;q=Widget%207';
$check(substr_count($listHtml, $expectedDetail) >= 2, 'row navigation and part-name anchor share the filtered destination');
$check(str_contains($listHtml, 'href="/u/alice/parts"'), 'Clear remains intentionally unfiltered');
$check(str_contains($listHtml, 'value="Widget 7"'), 'the search input keeps the normalized value');

$detailHtml = $renderer->render('parts-detail.php', [
    'data' => ['username' => 'alice'],
    'currentQuery' => ['q' => 'Widget 7'],
    'partsBaseUrl' => $partsBase,
    'partsDetailBaseUrl' => $base,
    'partDetail' => [],
]);
$check(str_contains($detailHtml, 'href="/u/alice/parts?q=Widget%207"'), 'Back to Parts restores the search context');

$directHtml = $renderer->render('parts-detail.php', [
    'data' => ['username' => 'alice'],
    'currentQuery' => [],
    'partsBaseUrl' => $partsBase,
    'partsDetailBaseUrl' => $base,
    'partDetail' => [],
]);
$check(str_contains($directHtml, 'href="/u/alice/parts"') && !str_contains($directHtml, '?q='), 'direct detail entry keeps the unfiltered back link');

$malformedHtml = $renderer->render('parts-detail.php', [
    'data' => ['username' => 'alice'],
    'currentQuery' => ['q' => ['x']],
    'partsBaseUrl' => $partsBase,
    'partsDetailBaseUrl' => $base,
    'partDetail' => [],
]);
$check(!str_contains($malformedHtml, '?q='), 'malformed search cannot reach the back link');

$unicodeHtml = $renderer->render('parts-detail.php', [
    'data' => ['username' => 'alice'],
    'currentQuery' => ['q' => '部品 検索'],
    'partsBaseUrl' => $partsBase,
    'partsDetailBaseUrl' => $base,
    'partDetail' => [],
]);
$check(str_contains($unicodeHtml, 'q=%E9%83%A8%E5%93%81%20%E6%A4%9C%E7%B4%A2'), 'Japanese search is encoded in the rendered link');
$check(!str_contains($unicodeHtml, 'href="/u/alice/parts?q=部品'), 'raw Japanese is not emitted inside the URL');

// --- Source boundary ---
$partsSource = (string)file_get_contents($root . '/apps/Shell/Views/operator/parts.php');
$detailSource = (string)file_get_contents($root . '/apps/Shell/Views/operator/parts-detail.php');
$check(substr_count($partsSource, '$_partsDetailHref(') >= 2, 'both navigation mechanisms use the shared destination helper');
$check(!str_contains($partsSource, "\$partsDetailBaseUrl . '?part_id='"), 'no ad-hoc detail URL remains');
$check(str_contains($detailSource, 'partsBackUrl('), 'the back link is built by the shared helper');
foreach ([$partsSource, $detailSource] as $source) {
    $check(!str_contains($source, 'HTTP_REFERER') && !str_contains($source, '$_SESSION'), 'no referrer or session state is used');
}

echo sprintf("Parts search-context continuity: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
