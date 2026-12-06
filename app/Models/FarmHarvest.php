<?php

require_once __DIR__ . '/impl/FarmHarvestImpl.php';

class FarmHarvest
{
    public static function units(): array
    {
        return farm_harvest_units();
    }

    public static function qualityGrades(): array
    {
        return farm_harvest_quality_grades();
    }

    public static function allForUser(int $userId, string $role = 'agriculteur'): array
    {
        return farm_harvest_all_for_user($userId, $role);
    }

    public static function create(array $data, int $userId, string $role = 'agriculteur'): int
    {
        return farm_harvest_create($data, $userId, $role);
    }

    public static function delete(int $harvestId, int $userId, string $role): bool
    {
        return farm_harvest_delete($harvestId, $userId, $role);
    }

    public static function stats(array $harvests): array
    {
        return farm_harvest_stats($harvests);
    }

    public static function find(int $harvestId, ?int $userId = null, ?string $role = null): ?array
    {
        return farm_harvest_find($harvestId, $userId, $role);
    }

    public static function toProduct(int $harvestId, int $userId, array $overrideData = [], string $role = 'agriculteur'): bool
    {
        return farm_harvest_to_product($harvestId, $userId, $overrideData, $role);
    }
}
