<?php

declare(strict_types=1);

namespace Apps\Shell\Composers;

use App\Core\Auth;
use Apps\Shell\Services\OperatorPreferencesService;
use Plugins\Base\Services\NotificationService;

/**
 * Builds the operator notifications focus payload without rendering markup.
 *
 * Production defaults retain the existing Auth, preference, notification, and
 * translation authorities. Injectable callbacks are limited to isolated
 * non-database verification.
 */
final class OperatorNotificationsFocusComposer
{
    /** @var callable():mixed */
    private $userResolver;

    /** @var callable(int, string):string */
    private $preferenceReader;

    /** @var callable(mixed, string):array<int,array<string,mixed>> */
    private $listForUser;

    /** @var callable(string):string */
    private $eventLabel;

    /**
     * @param null|callable():mixed $userResolver
     * @param null|callable(int, string):string $preferenceReader
     * @param null|callable(mixed, string):array<int,array<string,mixed>> $listForUser
     * @param null|callable(string):string $eventLabel
     */
    public function __construct(
        ?callable $userResolver = null,
        ?callable $preferenceReader = null,
        ?callable $listForUser = null,
        ?callable $eventLabel = null
    ) {
        $this->userResolver = $userResolver ?? static fn () => Auth::user();
        $this->preferenceReader = $preferenceReader ?? static fn (int $userId, string $key): string => (string)OperatorPreferencesService::get($userId, $key);
        $this->listForUser = $listForUser ?? static fn (mixed $user, string $status): array => NotificationService::listForUser($user, $status);
        $this->eventLabel = $eventLabel ?? static fn (string $eventType): string => NotificationService::eventLabel($eventType);
    }

    /** @var null|string */
    private $resolvedNotificationLevel = null;

    private function resolveNotificationLevel(int $userId = 0): string
    {
        if ($this->resolvedNotificationLevel !== null) {
            return $this->resolvedNotificationLevel;
        }
        try {
            if ($userId <= 0) {
                $user = ($this->userResolver)();
                $userId = (int)(is_array($user) ? ($user['id'] ?? 0) : 0);
            }
            $level = $userId > 0
                ? ($this->preferenceReader)($userId, 'notification_level')
                : 'all';
            $this->resolvedNotificationLevel = in_array($level, ['all', 'critical', 'none'], true) ? $level : 'all';
        } catch (\Throwable) {
            $this->resolvedNotificationLevel = 'all';
        }
        return $this->resolvedNotificationLevel;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function build(string $username, array $context = []): array
    {
        try {
            $user = ($this->userResolver)();
            $userId = (int)(is_array($user) ? ($user['id'] ?? 0) : 0);
            $notifLevel = $this->resolveNotificationLevel($userId);

            // If preference is "none", suppress all notifications
            if ($notifLevel === 'none') {
                return ['alerts' => [], 'total_critical' => 0, 'total_warning' => 0, 'total_info' => 0, 'total_all' => 0, 'unread' => 0, 'empty' => true, 'error' => null, 'suppressed' => true];
            }

            $rows = ($this->listForUser)(is_array($user) ? $user : (array)$user, NotificationService::STATUS_NEW);

            $alerts = [];
            $critical = 0;
            $warning = 0;
            $info = 0;

            foreach ($rows as $row) {
                $eventType = strtolower(trim((string)($row['event_type'] ?? '')));
                if (in_array($eventType, [NotificationService::EVENT_ADMIN_MESSAGE, NotificationService::EVENT_ADMIN_GUIDE], true)) {
                    continue;
                }

                $severity = OperatorNotificationPresentationComposer::mapSeverityToFocus((string)($row['severity'] ?? NotificationService::SEVERITY_INFO));

                // When preference is "critical", skip non-critical notifications
                if ($notifLevel === 'critical' && $severity !== 'critical') {
                    continue;
                }

                if ($severity === 'critical') {
                    $critical++;
                } elseif ($severity === 'warning') {
                    $warning++;
                } else {
                    $info++;
                }

                $title = trim((string)($row['title'] ?? ''));
                if ($title === '') {
                    $title = ($this->eventLabel)($eventType);
                }

                $rowStatus = strtolower(trim((string)($row['status'] ?? NotificationService::STATUS_NEW)));

                $alerts[] = [
                    'id' => (int)($row['id'] ?? 0),
                    'type' => $eventType,
                    'severity' => $severity,
                    'status' => $rowStatus,
                    'title' => $title,
                    'description' => (string)($row['message'] ?? ''),
                    'count' => 1,
                    'link' => OperatorNotificationPresentationComposer::normalizeUrl(
                        (string)($row['action_url'] ?? ''),
                        '/u/' . rawurlencode($username) . '/notifications',
                        $context,
                        $username
                    ),
                    'icon' => OperatorNotificationPresentationComposer::iconForEvent($eventType, $severity),
                    'timestamp' => (string)($row['created_at'] ?? ''),
                ];
            }

            // History: dismissed + read rows from last 7 days (max 30)
            $historyRows = ($this->listForUser)(is_array($user) ? $user : (array)$user, '');
            $history = [];
            $cutoff = strtotime('-7 days');
            foreach ($historyRows as $hr) {
                $hrStatus = strtolower(trim((string)($hr['status'] ?? '')));
                if ($hrStatus !== NotificationService::STATUS_DISMISSED && $hrStatus !== NotificationService::STATUS_READ) {
                    continue;
                }
                $hrEventType = strtolower(trim((string)($hr['event_type'] ?? '')));
                if (in_array($hrEventType, [NotificationService::EVENT_ADMIN_MESSAGE, NotificationService::EVENT_ADMIN_GUIDE], true)) {
                    continue;
                }
                // Only include rows dismissed/read within the last 7 days
                $ts = max((int)strtotime((string)($hr['dismissed_at'] ?? '')), (int)strtotime((string)($hr['read_at'] ?? '')));
                if ($ts < $cutoff) {
                    continue;
                }
                $hrSeverity = OperatorNotificationPresentationComposer::mapSeverityToFocus((string)($hr['severity'] ?? NotificationService::SEVERITY_INFO));
                $hrTitle = trim((string)($hr['title'] ?? ''));
                if ($hrTitle === '') {
                    $hrTitle = ($this->eventLabel)($hrEventType);
                }
                $history[] = [
                    'id'       => (int)($hr['id'] ?? 0),
                    'severity' => $hrSeverity,
                    'status'   => $hrStatus,
                    'title'    => $hrTitle,
                    'icon'     => OperatorNotificationPresentationComposer::iconForEvent($hrEventType, $hrSeverity),
                    'ts'       => $ts,
                ];
                if (count($history) >= 30) {
                    break;
                }
            }

            return [
                'alerts' => $alerts,
                'total_critical' => $critical,
                'total_warning' => $warning,
                'total_info' => $info,
                'total_all' => count($alerts),
                'unread' => count($alerts),
                'empty' => count($alerts) === 0,
                'error' => null,
                'suppressed' => false,
                'history' => $history,
            ];
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildNotificationsFocusData: ' . $e->getMessage());
            return ['alerts' => [], 'total_critical' => 0, 'total_warning' => 0, 'total_info' => 0, 'total_all' => 0, 'empty' => true, 'error' => 'operator.common.data_unavailable', 'suppressed' => false, 'history' => []];
        }
    }
}
