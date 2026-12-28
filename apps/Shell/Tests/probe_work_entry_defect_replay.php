<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-SHELL-QC-DEFECT-REPLAY-01.
 *
 * Exercises the real purpose-scoped session token: defect tokens are
 * single-use, expire, support multiple open forms and cannot be consumed
 * by the inspection workflow (or vice versa). Then asserts the Shell
 * work-entry integration consumes the defect token before the QC insert,
 * keeps CSRF and leaves other actions untouched. No database is
 * contacted; authenticated browser qualification remains deferred, and
 * the concurrency guarantee is the PHP session file lock at source level.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php';

use Plugins\QCEntries\Services\QcSubmissionTokenService as Tokens;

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

// --- Purpose isolation ---
$_SESSION = [];
$defect = Tokens::issue(purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT);
$inspection = Tokens::issue(purpose: Tokens::PURPOSE_INSPECTION);
$check(!Tokens::consume($defect, purpose: Tokens::PURPOSE_INSPECTION),
    'a defect token cannot authorize an inspection submission');
$check(Tokens::consume($defect, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT),
    'the wrong-purpose attempt left the defect token usable for its own purpose');
$check(!Tokens::consume($inspection, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT),
    'an inspection token cannot authorize a defect submission');
$check(Tokens::consume($inspection, purpose: Tokens::PURPOSE_INSPECTION),
    'the inspection token remains valid for its own purpose');
$check(!Tokens::consume($defect, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT),
    'a defect token is single-use after consumption');

// --- Missing, malformed, expiry, multiple forms ---
$check(!Tokens::consume('', purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT), 'missing token is rejected');
$check(!Tokens::consume('not-a-token', purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT), 'malformed token is rejected');
$expiring = Tokens::issue(now: 3000, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT);
$check(!Tokens::consume($expiring, now: 3000 + Tokens::TTL_SECONDS, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT),
    'token at the TTL boundary is rejected');
$first = Tokens::issue(purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT);
$second = Tokens::issue(purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT);
$check(Tokens::consume($first, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT)
    && Tokens::consume($second, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT),
    'multiple simultaneously open defect forms keep independent tokens');

// --- Bounded retention and legacy entries ---
$_SESSION = [Tokens::SESSION_KEY => [
    str_repeat('a', 32) => 100,
    str_repeat('b', 32) => 100 - Tokens::TTL_SECONDS - 1,
]];
Tokens::issue(now: 1000, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT);
$stored = $_SESSION[Tokens::SESSION_KEY] ?? [];
$check(isset($stored[str_repeat('a', 32)]) && !isset($stored[str_repeat('b', 32)]),
    'bounded cleanup prunes expired entries and keeps live ones');
$check(($stored[str_repeat('a', 32)]['purpose'] ?? '') === Tokens::PURPOSE_INSPECTION,
    'legacy bare-timestamp entries remain inspection tokens');
$_SESSION = [];
for ($i = 0; $i <= Tokens::MAX_TOKENS; $i++) {
    Tokens::issue(now: 4000 + $i, purpose: Tokens::PURPOSE_WORK_ENTRY_DEFECT);
}
$check(count($_SESSION[Tokens::SESSION_KEY] ?? []) === Tokens::MAX_TOKENS, 'retention stays bounded');

// --- Shell integration ---
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');
$check(str_contains($composer, "QcSubmissionTokenService.php"),
    'work-entry composer loads the shared token service');
$defectFieldsPos = strpos($composer, 'function fieldsReportDefect');
$defectFields = $defectFieldsPos === false ? '' : substr($composer, $defectFieldsPos, 1400);
$check(str_contains($defectFields, 'PURPOSE_WORK_ENTRY_DEFECT')
    && !str_contains($composer, "currentAction === 'report/defect'"),
    'defect form issues a defect-purpose token in its field renderer (Pass 190: prior composite-action condition could never hold)');
$check(str_contains($composer, 'name="submission_token"'),
    'defect form submits the token');
$handlePost = strpos($composer, 'public static function handlePost');
$branchStart = strpos($composer, "case 'report/defect':", (int)$handlePost);
$branchEnd = strpos($composer, "case 'report/waste':", (int)$branchStart);
$branch = substr($composer, (int)$branchStart, (int)$branchEnd - (int)$branchStart);
$consumePos = strpos($branch, 'QcSubmissionTokenService::consume(');
$savePos = strpos($branch, 'saveReportDefect(');
$check($consumePos !== false && $savePos !== false && $consumePos < $savePos,
    'defect token is consumed before the QC insertion');
$check(str_contains($branch, "header('Location: /u/'.\$uenc.'/work-entry'"),
    'rejected defect replay redirects without claiming success');
$check(str_contains($composer, 'Auth::requireCsrf((string)($post[\'csrf\'] ?? \'\'));'),
    'CSRF remains enforced before action dispatch');
$wasteBranch = substr($composer, (int)$branchEnd, (int)strpos($composer, "case 'report/machine_issue':", (int)$branchEnd) - (int)$branchEnd);
$check(!str_contains($wasteBranch, 'PURPOSE_WORK_ENTRY_DEFECT'),
    'other work-entry actions are unaffected by the defect token');
$service = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php');
$check(!str_contains($service, 'DB::') && !str_contains($service, 'CREATE TABLE'),
    'purpose-scoped tokens add no database or schema work');

echo sprintf("QC defect replay: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
