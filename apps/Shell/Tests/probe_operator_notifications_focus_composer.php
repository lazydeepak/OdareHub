<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/app/Core/helpers.php';
require_once APP_ROOT . '/plugins/Base/Services/NotificationService.php';
require_once APP_ROOT . '/apps/Shell/Services/WorkspaceWrapperRegistry.php';
require_once APP_ROOT . '/apps/Shell/Services/OperatorLayerWidgetService.php';
require_once APP_ROOT . '/apps/Shell/Composers/OperatorNotificationPresentationComposer.php';
require_once APP_ROOT . '/apps/Shell/Composers/OperatorNotificationsFocusComposer.php';

use Apps\Shell\Composers\OperatorNotificationsFocusComposer;
use Plugins\Base\Services\NotificationService;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$username = 'lazydeepak';
$user = ['id' => 5, 'name' => 'Ada'];

$make = static function (
    array $newRows,
    array $historyRows,
    string $level = 'all',
    ?Throwable $preferenceError = null,
    ?Throwable $listError = null,
    mixed $resolvedUser = '__default__',
    ?array &$calls = null
) use ($user): OperatorNotificationsFocusComposer {
    $resolvedUser = $resolvedUser === '__default__' ? $user : $resolvedUser;
    return new OperatorNotificationsFocusComposer(
        static fn() => $resolvedUser,
        static function (int $userId, string $key) use ($level, $preferenceError, &$calls): string {
            $calls['preference'][] = [$userId, $key];
            if ($preferenceError !== null) {
                throw $preferenceError;
            }
            return $level;
        },
        static function (mixed $u, string $status) use ($newRows, $historyRows, $listError, &$calls): array {
            $calls['list'][] = $status;
            if ($listError !== null) {
                throw $listError;
            }
            return $status === NotificationService::STATUS_NEW ? $newRows : $historyRows;
        },
        static fn(string $eventType): string => 'EV:' . $eventType
    );
};

// ── Suppressed preference ──
$calls = ['preference' => [], 'list' => []];
$suppressed = $make([], [], 'none', null, null, '__default__', $calls)->build($username);
$assert($suppressed == [
    'alerts' => [], 'total_critical' => 0, 'total_warning' => 0, 'total_info' => 0,
    'total_all' => 0, 'unread' => 0, 'empty' => true, 'error' => null, 'suppressed' => true,
], 'none preference returns the suppressed payload');
$assert(!array_key_exists('history', $suppressed), 'suppressed payload keeps its original short shape');
$assert($calls['list'] === [], 'none preference never reads notifications');

// ── Full fixture ──
$now = time();
$newRows = [
    ['id' => 1, 'event_type' => 'admin_message', 'severity' => 'critical', 'title' => 'Admin'],
    ['id' => 2, 'event_type' => 'item_assigned', 'severity' => 'critical', 'title' => '', 'message' => 'm1', 'action_url' => '/apps/manufacturing/qc-entries/edit?id=7', 'created_at' => '2026-12-01 10:00:00'],
    ['id' => 3, 'event_type' => 'sla_at_risk', 'severity' => 'warning', 'title' => 'SLA', 'action_url' => 'https://evil.example/x'],
    ['id' => 4, 'event_type' => 'workflow_approved', 'severity' => 'action_required', 'title' => 'Approved'],
    ['id' => 5, 'event_type' => 'custom_event', 'severity' => 'unknown', 'title' => 'Custom', 'status' => 'READ'],
];
$historyRows = [
    ['id' => 10, 'event_type' => 'item_assigned', 'severity' => 'warning', 'status' => 'dismissed', 'title' => '', 'dismissed_at' => date('Y-m-d H:i:s', $now - 3600)],
    ['id' => 11, 'event_type' => 'item_assigned', 'severity' => 'info', 'status' => 'read', 'title' => 'Read one', 'read_at' => date('Y-m-d H:i:s', $now - 7200)],
    ['id' => 12, 'event_type' => 'item_assigned', 'severity' => 'info', 'status' => 'new', 'title' => 'New one'],
    ['id' => 13, 'event_type' => 'admin_guide', 'severity' => 'info', 'status' => 'read', 'title' => 'Guide', 'read_at' => date('Y-m-d H:i:s', $now - 60)],
    ['id' => 14, 'event_type' => 'item_assigned', 'severity' => 'info', 'status' => 'read', 'title' => 'Old', 'read_at' => date('Y-m-d H:i:s', $now - 8 * 86400)],
];

$calls = ['preference' => [], 'list' => []];
$payload = $make($newRows, $historyRows, 'all', null, null, '__default__', $calls)->build($username, ['username' => $username]);
$assert($payload['error'] === null && $payload['suppressed'] === false, 'all preference returns the active payload');
$assert(count($payload['alerts']) === 4, 'admin messages/guides are excluded from alerts');
$assert($payload['total_critical'] === 1 && $payload['total_warning'] === 2 && $payload['total_info'] === 1, 'severity totals classify critical, warning, and info');
$assert($payload['total_all'] === 4 && $payload['unread'] === 4 && $payload['empty'] === false, 'alert aggregates follow the filtered rows');
$assert($payload['alerts'][0]['id'] === 2 && $payload['alerts'][0]['title'] === 'EV:item_assigned', 'blank alert titles fall back to the event label');
$assert($payload['alerts'][0]['link'] === '/u/lazydeepak/qc', 'manufacturing action URLs normalize into the operator surface');
$assert($payload['alerts'][0]['icon'] === '🧩', 'alert icons follow the event and severity mapping');
$assert($payload['alerts'][1]['link'] === '/u/lazydeepak/notifications', 'unsafe or admin-side URLs fall back to notifications');
$assert($payload['alerts'][2]['severity'] === 'warning', 'action-required severity maps to warning focus');
$assert($payload['alerts'][3]['severity'] === 'info' && $payload['alerts'][3]['status'] === 'read', 'unknown severity maps to info and status is lowercased');
$assert($calls['list'] === [NotificationService::STATUS_NEW, ''], 'alerts and history each read the owner service once');
$assert($calls['preference'] === [[5, 'notification_level']], 'the user preference is read once for the authenticated id');

$assert(count($payload['history']) === 2, 'history keeps only recent dismissed/read non-admin rows');
$assert(array_column($payload['history'], 'id') === [10, 11], 'history preserves service order and excludes new, old, and admin rows');
$assert($payload['history'][0]['ts'] === strtotime($historyRows[0]['dismissed_at']), 'history timestamp uses the latest of dismissed/read time');
$assert($payload['history'][0]['title'] === 'EV:item_assigned', 'blank history titles fall back to the event label');

// ── Critical-only preference ──
$criticalOnly = $make($newRows, $historyRows, 'critical')->build($username);
$assert(count($criticalOnly['alerts']) === 1 && $criticalOnly['alerts'][0]['id'] === 2, 'critical preference keeps only critical alerts');
$assert($criticalOnly['total_warning'] === 0 && $criticalOnly['total_info'] === 0, 'critical preference excludes lower severities from totals');

// ── Preference fallbacks ──
$invalidLevel = $make($newRows, [], 'weird')->build($username);
$assert(count($invalidLevel['alerts']) === 4, 'unknown preference value falls back to all');
$throwLevel = $make($newRows, [], 'all', new RuntimeException('pref unavailable'))->build($username);
$assert(count($throwLevel['alerts']) === 4, 'preference read failure falls back to all');
$noUserCalls = ['preference' => [], 'list' => []];
$noUser = $make([], [], 'none', null, null, null, $noUserCalls)->build($username);
$assert($noUserCalls['preference'] === [], 'missing identity resolves level without reading a preference');

// ── History cap ──
$manyHistory = [];
for ($i = 0; $i < 31; $i++) {
    $manyHistory[] = ['id' => 100 + $i, 'event_type' => 'item_assigned', 'severity' => 'info', 'status' => 'read', 'title' => 'H' . $i, 'read_at' => date('Y-m-d H:i:s', $now - 60)];
}
$capped = $make([], $manyHistory, 'all')->build($username);
$assert(count($capped['history']) === 30, 'history is capped at thirty rows');

// ── Owner service failure ──
$previousErrorLog = ini_set('error_log', '/dev/null');
$failure = $make([], [], 'all', null, new RuntimeException('notifications unavailable'))->build($username);
ini_set('error_log', (string)$previousErrorLog);
$assert($failure['error'] === 'operator.common.data_unavailable' && $failure['history'] === [], 'service failure returns the localized error payload');
$assert($failure['alerts'] === [] && $failure['suppressed'] === false, 'service failure payload keeps the original shape');

echo "\nNotifications focus composer probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
