<?php

require_once __DIR__ . '/impl/FavoriteImpl.php';

class Favorite
{
    public static function toggle(int $userId, int $productId): bool
    {
        return favorite_toggle($userId, $productId);
    }

    public static function idsForUser(int $userId): array
    {
        return favorite_ids_for_user($userId);
    }

    public static function productsForUser(int $userId): array
    {
        return favorite_products_for_user($userId);
    }

    public static function isFavorite(int $userId, int $productId): bool
    {
        return favorite_is_favorite($userId, $productId);
    }
}
