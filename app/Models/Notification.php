<?php

require_once __DIR__ . '/impl/NotificationImpl.php';

class Notification
{
    public static function notify(int $userId, string $type, string $title, string $message, string $link = '/marketplace'): int
    {
        return notification_create($userId, $type, $title, $message, $link);
    }

    public static function forUser(int $userId, int $limit = 40): array
    {
        return notification_for_user($userId, $limit);
    }

    public static function unreadCount(int $userId): int
    {
        return notification_unread_count($userId);
    }

    public static function markRead(int $notificationId, int $userId): bool
    {
        return notification_mark_read($notificationId, $userId);
    }

    public static function markAllRead(int $userId): int
    {
        return notification_mark_all_read($userId);
    }
}
