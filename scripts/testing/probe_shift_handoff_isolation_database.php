<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for ShiftHandoffService
 * organization visibility (Pass 191): readers with resolved active
 * memberships see only co-organization and legacy (membership-less)
 * authors' notes; foreign-organization notes are hidden from reads,
 * counts, and both ack paths; self-ack is excluded on the single-note
 * path like everywhere else; legacy readers keep the unrestricted lane.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: shift handoff isolation authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Shell\Services\ShiftHandoffService;

require_once APP_ROOT . '/apps/Shell/Services/ShiftHandoffService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL DEFAULT '',
    display_name VARCHAR(190) NULL,
    username VARCHAR(190) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'User',
    authority_role VARCHAR(50) NULL,
    role_tier TINYINT(1) NOT NULL DEFAULT 0,
    account_status VARCHAR(30) NOT NULL DEFAULT 'active',
    twofa_enabled TINYINT(1) NOT NULL DEFAULT 0,
    twofa_secret VARCHAR(255) NULL,
    auth_session_version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'Handoff ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');

$insertUser = static function (string $label) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['handoff-' . $label . '-' . $suffix . '@example.test', 'not-used', 'handoff' . $label . $suffix, 'Operator', 'app_user', 0]
    );
    return (int)DB::conn()->insert_id;
};
$userA = $insertUser('a');
$userB = $insertUser('b');
$userLegacy = $insertUser('l');
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userA, $orgA, 'active']);
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userB, $orgB, 'active']);

$noteA = ShiftHandoffService::createNote(['author_user_id' => $userA, 'author_display' => 'A', 'note_text' => 'org A note', 'shift_date' => date('Y-m-d'), 'shift_label' => 'Day']);
$noteB = ShiftHandoffService::createNote(['author_user_id' => $userB, 'author_display' => 'B', 'note_text' => 'org B note', 'shift_date' => date('Y-m-d'), 'shift_label' => 'Day']);
$noteL = ShiftHandoffService::createNote(['author_user_id' => $userLegacy, 'author_display' => 'L', 'note_text' => 'legacy note', 'shift_date' => date('Y-m-d'), 'shift_label' => 'Day']);
$check(!empty($noteA['ok']) && !empty($noteB['ok']) && !empty($noteL['ok']), 'fixtures: three handoff notes created', json_encode([$noteA, $noteB, $noteL]));

$idsFor = static function (int $userId): array {
    $data = ShiftHandoffService::getForDate($userId, date('Y-m-d'));
    return array_map(static fn ($r): int => (int)($r['id'] ?? 0), (array)($data['notes'] ?? []));
};

$idsA = $idsFor($userA);
$check(in_array((int)$noteA['id'], $idsA, true) && in_array((int)$noteL['id'], $idsA, true) && !in_array((int)$noteB['id'], $idsA, true), 'org A reader sees own + legacy notes, not org B', json_encode($idsA));

$idsB = $idsFor($userB);
$check(in_array((int)$noteB['id'], $idsB, true) && in_array((int)$noteL['id'], $idsB, true) && !in_array((int)$noteA['id'], $idsB, true), 'org B reader sees own + legacy notes, not org A', json_encode($idsB));

$idsL = $idsFor($userLegacy);
$check(count($idsL) === 3, 'legacy reader keeps unrestricted lane (all notes)', json_encode($idsL));

$check(ShiftHandoffService::countUnacked($userA) === 1, 'org A unacked count = legacy note only (own excluded, foreign invisible)', (string)ShiftHandoffService::countUnacked($userA));

$ackForeign = ShiftHandoffService::acknowledgeNote((int)$noteB['id'], $userA);
$check(($ackForeign['ok'] ?? false) === false, 'org A cannot acknowledge org B note', json_encode($ackForeign));

$ackSelf = ShiftHandoffService::acknowledgeNote((int)$noteA['id'], $userA);
$check(($ackSelf['ok'] ?? false) === false, 'self-ack excluded on single-note path');

$ackLegacy = ShiftHandoffService::acknowledgeNote((int)$noteL['id'], $userA);
$check(($ackLegacy['ok'] ?? false) === true, 'org A can acknowledge legacy note', json_encode($ackLegacy));

ShiftHandoffService::acknowledgeAll($userA);
$foreignAck = DB::fetchOne('SELECT id FROM operator_shift_handoff_ack WHERE handoff_id = ? AND user_id = ?', [(int)$noteB['id'], $userA]);
$check(!is_array($foreignAck), 'acknowledgeAll does not ack foreign-organization notes');
$check(ShiftHandoffService::countUnacked($userA) === 0, 'org A unacked count zero after acking visible notes');

ShiftHandoffService::acknowledgeAll($userB);
$legacyAckB = DB::fetchOne('SELECT id FROM operator_shift_handoff_ack WHERE handoff_id = ? AND user_id = ?', [(int)$noteL['id'], $userB]);
$foreignAckB = DB::fetchOne('SELECT id FROM operator_shift_handoff_ack WHERE handoff_id = ? AND user_id = ?', [(int)$noteA['id'], $userB]);
$check(is_array($legacyAckB) && !is_array($foreignAckB), 'org B acknowledgeAll acks legacy note only, not org A note');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
