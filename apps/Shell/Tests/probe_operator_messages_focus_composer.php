<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/app/Core/helpers.php';
require_once APP_ROOT . '/plugins/Base/Services/NotificationService.php';
require_once APP_ROOT . '/apps/Shell/Services/WorkspaceWrapperRegistry.php';
require_once APP_ROOT . '/apps/Shell/Services/OperatorLayerWidgetService.php';
require_once APP_ROOT . '/apps/Shell/Composers/OperatorNotificationPresentationComposer.php';
require_once APP_ROOT . '/apps/Shell/Composers/OperatorMessagesFocusComposer.php';

use Apps\Shell\Composers\OperatorMessagesFocusComposer;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$username = 'lazydeepak';
$user = ['id' => 7, 'name' => 'Ada'];

$make = static function (array $rows, mixed $resolvedUser = '__default__', ?Throwable $listError = null, ?array &$calls = null) use ($user): OperatorMessagesFocusComposer {
    $resolvedUser = $resolvedUser === '__default__' ? $user : $resolvedUser;
    return new OperatorMessagesFocusComposer(
        static fn() => $resolvedUser,
        static function (mixed $u, string $status) use ($rows, $listError, &$calls): array {
            $calls['list'][] = [$u, $status];
            if ($listError !== null) {
                throw $listError;
            }
            return $rows;
        },
        static fn(string $eventType): string => 'EV:' . $eventType
    );
};

$rows = [
    ['id' => 1, 'event_type' => 'admin_message', 'severity' => 'warning', 'title' => '', 'message' => 'm1', 'action_url' => '/apps/manufacturing/qc-entries/edit?id=7', 'status' => 'new'],
    ['id' => 2, 'event_type' => 'admin_guide', 'severity' => 'info', 'title' => 'Guide', 'status' => 'read'],
    ['id' => 3, 'event_type' => 'admin_guide', 'severity' => 'warning', 'status' => 'dismissed'],
    ['id' => 4, 'event_type' => 'item_assigned', 'severity' => 'critical', 'title' => 'Other event'],
    ['id' => 5, 'event_type' => 'admin_message', 'severity' => 'critical', 'title' => 'Crit'],
    ['id' => 6, 'event_type' => 'admin_message', 'severity' => 'unknown', 'title' => 'Unknown', 'action_url' => 'https://evil.example/x'],
];

$calls = ['list' => []];
$payload = $make($rows, '__default__', null, $calls)->build($username, ['username' => $username]);

$assert($payload['error'] === '', 'successful read reports no error');
$assert($payload['total'] === 4 && count($payload['items']) === 4, 'only non-dismissed admin messages/guides are listed');
$assert(array_column($payload['items'], 'id') === [1, 2, 5, 6], 'items preserve service order and exclude other events');
$assert($payload['unread'] === 3, 'unread counts new rows, including rows with a defaulted status');
$assert($payload['total_warning'] === 1 && $payload['total_info'] === 3, 'warning/info totals follow the existing classification');
$assert($payload['empty'] === false, 'non-empty payload reports empty=false');
$assert($payload['items'][0]['title'] === 'EV:admin_message', 'blank titles fall back to the event label');
$assert($payload['items'][0]['link'] === '/u/lazydeepak/qc', 'manufacturing action URLs normalize into the operator surface');
$assert($payload['items'][1]['link'] === '/u/lazydeepak/messages', 'non-operator URLs fall back to messages');
$assert($payload['items'][1]['status'] === 'read', 'status is lowercased');
$assert($payload['items'][0]['icon'] === '💬', 'icons follow the event mapping');
$assert($payload['items'][0]['count'] === 1 && $payload['items'][0]['message'] === 'm1', 'count and message are carried through');
$assert($calls['list'] === [[$user, '']], 'the owner service is read once with the resolved user and empty status');

// ── Default status and empty rows ──
$defaultStatus = $make([['id' => 9, 'event_type' => 'admin_message', 'severity' => 'info']])->build($username);
$assert($defaultStatus['items'][0]['status'] === 'new' && $defaultStatus['unread'] === 1, 'missing status defaults to new and counts as unread');

$empty = $make([])->build($username);
$assert($empty['items'] === [] && $empty['total'] === 0 && $empty['empty'] === true && $empty['error'] === '', 'empty rows return the empty payload');

// ── Missing identity ──
$noUserCalls = ['list' => []];
$noUser = $make([], null, null, $noUserCalls)->build($username);
$assert($noUserCalls['list'] === [[[], '']], 'missing identity passes an empty user array to the owner service');

// ── Owner service failure ──
$previousErrorLog = ini_set('error_log', '/dev/null');
$failure = $make([], '__default__', new RuntimeException('messages unavailable'))->build($username);
ini_set('error_log', (string)$previousErrorLog);
$assert($failure === ['items' => [], 'total' => 0, 'unread' => 0, 'total_warning' => 0, 'total_info' => 0, 'empty' => true, 'error' => 'operator.common.data_unavailable'], 'service failure returns the localized error payload');

echo "\nMessages focus composer probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
