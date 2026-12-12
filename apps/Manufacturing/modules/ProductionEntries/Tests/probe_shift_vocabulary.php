<?php
declare(strict_types=1);

/**
 * Database-free probe for shift vocabulary normalization (leader authority B3).
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ShiftVocabularyService.php';

use Plugins\ProductionEntries\Services\ShiftVocabularyService;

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

$check(ShiftVocabularyService::normalize('Day') === 'day', 'day is normalized');
$check(ShiftVocabularyService::normalize(' 1st Shift ') === 'day', 'first shift alias maps to day');
$check(ShiftVocabularyService::normalize('2nd shift') === 'swing', 'second shift maps to swing');
$check(ShiftVocabularyService::normalize('graveyard') === 'night', 'graveyard maps to night');
$check(ShiftVocabularyService::normalize('general') === 'general', 'general is canonical');
$check(ShiftVocabularyService::normalize('rotating') === null, 'unknown shift is not guessed');
$check(ShiftVocabularyService::normalize('') === null, 'empty shift is not guessed');
$check(ShiftVocabularyService::normalize(3) === null, 'non-string shift is rejected');
$check(ShiftVocabularyService::isCanonical('night') === true && ShiftVocabularyService::isCanonical('3rd') === false, 'canonical check is exact');

$summary = ShiftVocabularyService::summarize('Night Shift');
$check($summary['canonical'] === 'night' && $summary['state'] === 'normalized', 'summary normalizes');
$check($summary['historical_value_preserved'] === true, 'historical value is preserved');
$check(ShiftVocabularyService::summarize(null)['state'] === 'unrecognized', 'missing shift is unrecognized');

$source = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ShiftVocabularyService.php');
$check(!str_contains($source, 'DB::') && !preg_match('/\b(?:INSERT|UPDATE|DELETE)\b/', $source), 'normalization never reads or writes the database');
$check(str_contains($source, 'CANONICAL') && str_contains($source, 'ALIASES'), 'aliases are explicit, not inferred');

$entryMigration = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/migrations/001_production_entries.sql');
$check(str_contains($entryMigration, 'shift VARCHAR(30)'), 'the stored free-text shift column is unchanged');

echo sprintf("Shift vocabulary: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
