<?php

require_once __DIR__ . '/impl/CategoryImpl.php';

class Category
{
    public static function clearCache(): void
    {
        category_clear_cache();
    }

    public static function mainCategories(bool $activeOnly = true): array
    {
        return category_main_categories($activeOnly);
    }

    public static function allWithTypes(bool $activeOnly = false): array
    {
        return category_all_with_types($activeOnly);
    }

    public static function findMainCategory($identifier): ?array
    {
        return category_find_main($identifier);
    }

    public static function findType($identifier, ?int $categoryId = null): ?array
    {
        return category_find_type($identifier, $categoryId);
    }

    public static function normalizeSelection($categoryInput, $typeInput = null, ?string $customType = null): ?array
    {
        return category_normalize_selection($categoryInput, $typeInput, $customType);
    }

    public static function legacyCategoryMap(): array
    {
        return category_legacy_map();
    }

    public static function createType(int $categoryId, string $name, ?string $defaultUnit = null, bool $isCustomizable = false, int $order = 50): int
    {
        return category_create_type($categoryId, $name, $defaultUnit, $isCustomizable, $order);
    }

    public static function updateType(int $typeId, int $categoryId, string $name, ?string $defaultUnit = null, bool $isCustomizable = false, int $order = 50): bool
    {
        return category_update_type($typeId, $categoryId, $name, $defaultUnit, $isCustomizable, $order);
    }

    public static function toggleTypeActive(int $typeId, bool $active): bool
    {
        return category_toggle_type_active($typeId, $active);
    }

    public static function deleteOrReassignType(int $typeId, ?int $reassignToTypeId = null): bool
    {
        return category_delete_or_reassign_type($typeId, $reassignToTypeId);
    }
}
