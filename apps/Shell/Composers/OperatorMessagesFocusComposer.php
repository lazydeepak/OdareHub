<?php

declare(strict_types=1);

namespace Apps\Shell\Composers;

use App\Core\Auth;
use Plugins\Base\Services\NotificationService;

/**
 * Builds the operator messages focus payload without rendering markup.
 *
 * Production defaults retain the existing Auth, notification, and event-label
 * authorities. Injectable callbacks are limited to isolated non-database
 * verification.
 */
final class OperatorMessagesFocusComposer
{
    /** @var callable():mixed */
    private $userResolver;

    /** @var callable(mixed, string):array<int,array<string,mixed>> */
    private $listForUser;

    /** @var callable(string):string */
    private $eventLabel;

    /**
     * @param null|callable():mixed $userResolver
     * @param null|callable(mixed, string):array<int,array<string,mixed>> $listForUser
     * @param null|callable(string):string $eventLabel
     */
    public function __construct(
        ?callable $userResolver = null,
        ?callable $listForUser = null,
        ?callable $eventLabel = null
    ) {
        $this->userResolver = $userResolver ?? static fn () => Auth::user();
        $this->listForUser = $listForUser ?? static fn (mixed $user, string $status): array => NotificationService::listForUser($user, $status);
        $this->eventLabel = $eventLabel ?? static fn (string $eventType): string => NotificationService::eventLabel($eventType);
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function build(string $username, array $context = []): array
    {
        try {
            $user = ($this->userResolver)();
            $rows = ($this->listForUser)(is_array($user) ? $user : (array)$user, '');
            $items = [];
            $unread = 0;
            $warning = 0;
            $info = 0;

            foreach ($rows as $row) {
                $eventType = strtolower(trim((string)($row['event_type'] ?? '')));
                if (!in_array($eventType, [NotificationService::EVENT_ADMIN_MESSAGE, NotificationService::EVENT_ADMIN_GUIDE], true)) {
                    continue;
                }

                $status = strtolower(trim((string)($row['status'] ?? NotificationService::STATUS_NEW)));
                if ($status === NotificationService::STATUS_DISMISSED) {
                    continue;
                }

                $severity = OperatorNotificationPresentationComposer::mapSeverityToFocus((string)($row['severity'] ?? NotificationService::SEVERITY_INFO));
                if ($severity === 'warning') {
                    $warning++;
                } else {
                    $info++;
                }

                if ($status === NotificationService::STATUS_NEW) {
                    $unread++;
                }

                $title = trim((string)($row['title'] ?? ''));
                if ($title === '') {
                    $title = ($this->eventLabel)($eventType);
                }

                $items[] = [
                    'id' => (int)($row['id'] ?? 0),
                    'icon' => OperatorNotificationPresentationComposer::iconForEvent($eventType, $severity),
                    'title' => $title,
                    'message' => (string)($row['message'] ?? ''),
                    'count' => 1,
                    'status' => $status,
                    'severity' => $severity,
                    'link' => OperatorNotificationPresentationComposer::normalizeUrl(
                        (string)($row['action_url'] ?? ''),
                        '/u/' . rawurlencode($username) . '/messages',
                        $context,
                        $username
                    ),
                ];
            }

            return [
                'items' => $items,
                'total' => count($items),
                'unread' => $unread,
                'total_warning' => $warning,
                'total_info' => $info,
                'empty' => count($items) === 0,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildMessagesFocusData: ' . $e->getMessage());
            return ['items' => [], 'total' => 0, 'unread' => 0, 'total_warning' => 0, 'total_info' => 0, 'empty' => true, 'error' => 'operator.common.data_unavailable'];
        }
    }
}
