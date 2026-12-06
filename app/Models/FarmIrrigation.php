<?php

require_once __DIR__ . '/impl/FarmIrrigationImpl.php';

class FarmIrrigation
{
    public static function methods(): array
    {
        return farm_irrigation_methods();
    }

    public static function allForUser(int $userId, string $role = 'agriculteur'): array
    {
        return farm_irrigation_all_for_user($userId, $role);
    }

    public static function create(array $data, int $userId, string $role = 'agriculteur'): int
    {
        return farm_irrigation_create($data, $userId, $role);
    }

    public static function delete(int $irrigationId, int $userId, string $role): bool
    {
        return farm_irrigation_delete($irrigationId, $userId, $role);
    }

    public static function stats(array $irrigations): array
    {
        return farm_irrigation_stats($irrigations);
    }
}
