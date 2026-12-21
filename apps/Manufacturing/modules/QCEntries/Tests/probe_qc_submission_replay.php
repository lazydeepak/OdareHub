<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-SUBMISSION-REPLAY-01.
 *
 * Exercises the real session-backed single-use token: issuance, replay,
 * missing/malformed tokens, expiry, multiple open forms and bounded
 * retention. Then asserts both creation paths consume a token before any
 * QC mutation, keep CSRF separate and add no schema or database access.
 * The PHP session file lock (default handler, no early close in these
 * HTTP paths) is what serializes same-session concurrent requests; that
 * concurrency guarantee remains source-level, not database-qualified.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php';

use Plugins\QCEntries\Services\QcSubmissionTokenService;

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

// --- Token lifecycle (actual service) ---
$_SESSION = [];
$token = QcSubmissionTokenService::issue(1000);
$check(preg_match('/^[a-f0-9]{32}$/', $token) === 1, 'issued token is 128-bit hex');
$check(QcSubmissionTokenService::consume($token, 1001), 'first submission is accepted');
$check(!QcSubmissionTokenService::consume($token, 1002), 'replayed submission is rejected');
$check(!QcSubmissionTokenService::consume('', 1002), 'missing token is rejected');
$check(!QcSubmissionTokenService::consume('not-a-token', 1002), 'malformed token is rejected');

$first = QcSubmissionTokenService::issue(2000);
$second = QcSubmissionTokenService::issue(2001);
$check(QcSubmissionTokenService::consume($first, 2002) && QcSubmissionTokenService::consume($second, 2003),
    'multiple simultaneously open forms keep independent tokens');

$expiring = QcSubmissionTokenService::issue(3000);
$check(!QcSubmissionTokenService::consume($expiring, 3000 + QcSubmissionTokenService::TTL_SECONDS),
    'token at the TTL boundary is rejected');
$check(!QcSubmissionTokenService::consume($expiring, 3000 + QcSubmissionTokenService::TTL_SECONDS + 1),
    'expired token stays rejected');

$_SESSION = [QcSubmissionTokenService::SESSION_KEY => [
    str_repeat('a', 32) => 100,
    str_repeat('b', 32) => 100 - QcSubmissionTokenService::TTL_SECONDS - 1,
]];
$fresh = QcSubmissionTokenService::issue(1000);
$check(isset($_SESSION[QcSubmissionTokenService::SESSION_KEY][str_repeat('a', 32)])
    && !isset($_SESSION[QcSubmissionTokenService::SESSION_KEY][str_repeat('b', 32)]),
    'issuance prunes expired tokens and keeps unexpired ones');

$_SESSION = [];
$issued = [];
for ($i = 0; $i <= QcSubmissionTokenService::MAX_TOKENS; $i++) {
    $issued[] = QcSubmissionTokenService::issue(4000 + $i);
}
$stored = $_SESSION[QcSubmissionTokenService::SESSION_KEY] ?? [];
$check(count($stored) === QcSubmissionTokenService::MAX_TOKENS, 'token retention is bounded');
$check(!isset($stored[$issued[0]]), 'oldest token is pruned beyond the bound');
$check(isset($stored[$issued[count($issued) - 1]]), 'newest token is retained');

// --- Admin creation path ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php');
$createStart = (int)strpos($controller, 'public static function create(array $input): void');
$createEnd = (int)strpos($controller, 'public static function createDraft', $createStart);
$createBody = substr($controller, $createStart, $createEnd - $createStart);
$consumePos = strpos($createBody, 'QcSubmissionTokenService::consume(');
$mutationPos = strpos($createBody, 'QCEntryService::create(');
$transactionPos = strpos($createBody, 'begin_transaction()');
$check($consumePos !== false && $mutationPos !== false && $consumePos < $mutationPos,
    'admin creation consumes the token before any QC insert');
$check($consumePos !== false && $transactionPos !== false && $consumePos < $transactionPos,
    'admin creation consumes the token before the transaction starts');
$check(str_contains($createBody, "self::flash('err', 'This inspection form was already submitted or has expired.")
    && str_contains($createBody, "header('Location: /qc-entries/add');"),
    'rejected admin replay redirects with an error and no success claim');

$addView = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/add.php');
$check(str_contains($addView, 'name="submission_token"') && str_contains($addView, '$submission_token'),
    'admin creation form carries the single-use token');

// --- Operator creation path ---
$shellRoutes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$operatorStart = (int)strpos($shellRoutes, "\$router->post('/u/production/qc/record'");
$csrfPos = strpos($shellRoutes, 'requireCsrf', $operatorStart);
$operatorConsumePos = strpos($shellRoutes, 'QcSubmissionTokenService::consume', $operatorStart);
$recordPos = strpos($shellRoutes, 'recordOperatorQcInspection', $operatorStart);
$check($csrfPos !== false && $operatorConsumePos !== false && $recordPos !== false
    && $csrfPos < $operatorConsumePos && $operatorConsumePos < $recordPos,
    'operator path keeps CSRF, then consumes the token, then records');
$operatorView = (string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php');
$check(str_contains($operatorView, 'name="submission_token"')
    && str_contains($operatorView, 'QcSubmissionTokenService::issue()'),
    'operator QC form issues and submits a token');

// --- Separation, scope and absence of schema/database work ---
$service = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php');
$check(str_contains($service, "SESSION_KEY = 'qc_submission_tokens'")
    && !str_contains($service, "\$_SESSION['csrf']"),
    'submission tokens are separate from the CSRF token');
$check(!str_contains($service, 'DB::') && !str_contains($service, 'SELECT ')
    && !str_contains($service, 'CREATE TABLE') && !str_contains($service, 'migration'),
    'token service performs no database or schema work');
$check(!str_contains($createBody, 'production_entry_id IS NULL') && str_contains($createBody, 'production_entry_id'),
    'admin creation keeps the production-entry identity available for repeat inspections');

echo sprintf("QC submission replay: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
