<?php

require_once __DIR__ . '/impl/CropImpl.php';

class Crop
{
    public static function statuses(): array
    {
        return crop_statuses();
    }

    public static function allForUser(int $userId, string $role = 'agriculteur'): array
    {
        return crop_all_for_user($userId, $role);
    }

    public static function find(int $cropId, ?int $userId = null, ?string $role = null): ?array
    {
        return crop_find($cropId, $userId, $role);
    }

    public static function create(array $data, int $userId, string $role = 'agriculteur'): int
    {
        return crop_create($data, $userId, $role);
    }

    public static function update(int $cropId, array $data, int $userId, string $role): bool
    {
        return crop_update($cropId, $data, $userId, $role);
    }

    public static function delete(int $cropId, int $userId, string $role): bool
    {
        return crop_delete($cropId, $userId, $role);
    }

    public static function stats(array $crops): array
    {
        return crop_stats($crops);
    }
}
