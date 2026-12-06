<?php

require_once __DIR__ . '/impl/FarmNotificationImpl.php';

class FarmNotification
{
    public static function forUser(int $userId, string $role, ?array $preloadedCrops = null, ?array $preloadedTasks = null): array
    {
        return farm_notification_for_user($userId, $role, $preloadedCrops, $preloadedTasks);
    }
}
