<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-PARTS-SEARCH-01.
 *
 * Verifies the 80-code-point search contract, UTF-8-safe byte-bounded selector
 * truncation, and source-level storage compatibility. No database is booted.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/OperatorPartsWorkspaceService.php';

use Apps\Manufacturing\Services\OperatorPartsWorkspaceService;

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

// --- Input validity ---
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(null) === null, 'null input is rejected');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(['x']) === null, 'array input is rejected');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(42) === null, 'non-string input is rejected');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm('') === '', 'empty input is an empty search');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm('   ') === null, 'whitespace-only input is rejected');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm("\xC3") === null, 'malformed UTF-8 is rejected');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm("A\x00B") === "A\x00B", 'valid interior bytes are preserved as data');

// --- ASCII boundary ---
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(str_repeat('a', 79)) !== null, '79 ASCII characters are accepted');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(str_repeat('a', 80)) !== null, '80 ASCII characters are accepted');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(str_repeat('a', 81)) === null, '81 ASCII characters are rejected');

// --- Multilingual input above 80 bytes but within 80 code points ---
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(str_repeat('あ', 80)) !== null, '80 Japanese characters (240 bytes) are accepted');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(str_repeat('あ', 81)) === null, '81 Japanese characters are rejected');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(str_repeat('क', 80)) !== null, '80 Nepali characters (240 bytes) are accepted');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm(str_repeat('😀', 80)) !== null, '80 supplementary-plane characters are accepted');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm("e\u{0301}") === "e\u{0301}", 'combining sequence is preserved');

// --- Whitespace and reserved characters ---
$check(OperatorPartsWorkspaceService::normalizeSearchTerm('  A  B  ') === 'A  B', 'trim only; interior whitespace is preserved');
$check(OperatorPartsWorkspaceService::normalizeSearchTerm('A&B/C?D') === 'A&B/C?D', 'reserved URL characters remain search data');

// --- 120-byte selector truncation stays byte-bounded and UTF-8-safe ---
$long = OperatorPartsWorkspaceService::utf8PrefixBytes(str_repeat('a', 200), 120);
$check(strlen($long) === 120, 'ASCII prefix preserves the 120-byte limit');
$multibyte = OperatorPartsWorkspaceService::utf8PrefixBytes(str_repeat('あ', 50), 120);
$check(strlen($multibyte) === 120 && preg_match('//u', $multibyte) === 1, 'multibyte prefix is exactly 120 bytes and valid');
$mixed = OperatorPartsWorkspaceService::utf8PrefixBytes('a' . str_repeat('あ', 50), 120);
$check(strlen($mixed) <= 120 && preg_match('//u', $mixed) === 1, 'mixed prefix never splits a character');
$check($mixed === 'a' . str_repeat('あ', 39), 'mixed prefix drops only the incomplete trailing sequence');
$check(OperatorPartsWorkspaceService::utf8PrefixBytes('abc', 120) === 'abc', 'short values are unchanged');
$check(OperatorPartsWorkspaceService::utf8PrefixBytes('abc', 0) === '', 'zero budget yields empty');

// --- Storage compatibility (source level) ---
$productsMigration = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/migrations/001_products.sql');
$productsExtend = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/migrations/002_products_extend.sql');
$check(str_contains($productsMigration, 'parts_name VARCHAR(255)') && str_contains($productsMigration, 'parts_number VARCHAR(100)'),
    'searchable columns are declared with character-based limits');
$check(str_contains($productsMigration, 'utf8mb4') && str_contains($productsExtend, 'model VARCHAR(190)'),
    'utf8mb4 storage spans the searchable columns');
$check(!str_contains((string)file_get_contents($root . '/apps/Manufacturing/Services/OperatorPartsWorkspaceService.php'), 'strictest'),
    'no unrelated constraint was invented');
$check(str_contains((string)file_get_contents($root . '/apps/Manufacturing/Services/OperatorPartsWorkspaceService.php'), 'strlen($value) <= $maxBytes'),
    'byte truncation remains the semantic limit');

echo sprintf("Manufacturing parts search Unicode contract: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
