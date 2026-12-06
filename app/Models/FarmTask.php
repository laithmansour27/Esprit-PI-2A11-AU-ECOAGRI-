<?php

require_once __DIR__ . '/impl/FarmTaskImpl.php';

class FarmTask
{
    public static function activityTypes(): array
    {
        return farm_task_activity_types();
    }

    public static function priorities(): array
    {
        return farm_task_priorities();
    }

    public static function allForUser(int $userId, string $role = 'agriculteur'): array
    {
        return farm_task_all_for_user($userId, $role);
    }

    public static function normalizeTask(array $t): array
    {
        return farm_task_normalize($t);
    }

    public static function find(int $taskId, ?int $userId = null, ?string $role = null): ?array
    {
        return farm_task_find($taskId, $userId, $role);
    }

    public static function create(array $data, int $userId, string $role = 'agriculteur'): int
    {
        return farm_task_create($data, $userId, $role);
    }

    public static function toggleComplete(int $taskId, int $userId, string $role): bool
    {
        return farm_task_toggle_complete($taskId, $userId, $role);
    }

    public static function delete(int $taskId, int $userId, string $role): bool
    {
        return farm_task_delete($taskId, $userId, $role);
    }

    public static function calendarEvents(int $userId, string $role, ?array $preloadedTasks = null, ?array $preloadedCrops = null): array
    {
        return farm_task_calendar_events($userId, $role, $preloadedTasks, $preloadedCrops);
    }
}
