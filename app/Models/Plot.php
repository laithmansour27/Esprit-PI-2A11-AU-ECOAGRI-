<?php

require_once __DIR__ . '/impl/PlotImpl.php';

class Plot
{
    public static function soilTypes(): array
    {
        return plot_soil_types();
    }

    public static function surfaceUnits(): array
    {
        return plot_surface_units();
    }

    public static function irrigationStatuses(): array
    {
        return plot_irrigation_statuses();
    }

    public static function regions(): array
    {
        return Product::regions();
    }

    public static function allForUser(int $userId, string $role = 'agriculteur'): array
    {
        return plot_all_for_user($userId, $role);
    }

    public static function find(int $plotId, ?int $userId = null, ?string $role = null): ?array
    {
        return plot_find($plotId, $userId, $role);
    }

    public static function create(array $data, int $userId): int
    {
        return plot_create($data, $userId);
    }

    public static function update(int $plotId, array $data, int $userId, string $role): bool
    {
        return plot_update($plotId, $data, $userId, $role);
    }

    public static function delete(int $plotId, int $userId, string $role): bool
    {
        return plot_delete($plotId, $userId, $role);
    }

    public static function stats(array $plots): array
    {
        return plot_stats($plots);
    }

    public static function asTableRows(array $plots): array
    {
        return plot_as_table_rows($plots);
    }
}
