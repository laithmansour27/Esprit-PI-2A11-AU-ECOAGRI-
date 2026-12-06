<?php

require_once __DIR__ . '/impl/BaseModelImpl.php';

class BaseModel
{
    public static function isGlobalRole(string $role): bool
    {
        return base_model_is_global_role($role);
    }

    public static function isAdmin(string $role): bool
    {
        return base_model_is_admin($role);
    }

    public static function requireOwnedPlot(int $plotId, int $userId, string $role = 'agriculteur'): array
    {
        return base_model_require_owned_plot($plotId, $userId, $role);
    }

    public static function deleteOwned(string $table, string $pkColumn, int $id, int $userId, string $role): bool
    {
        return base_model_delete_owned($table, $pkColumn, $id, $userId, $role);
    }
}
