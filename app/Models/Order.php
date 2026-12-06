<?php

require_once __DIR__ . '/impl/OrderImpl.php';

class Order
{
    public static function statuses(): array
    {
        return order_statuses();
    }

    public static function create(array $data): int
    {
        return order_create($data);
    }

    public static function find(int $orderId): ?array
    {
        return order_find($orderId);
    }

    public static function forUser(int $idUser, string $role): array
    {
        return order_for_user($idUser, $role);
    }

    public static function updateStatus(int $id_commande, string $status, int $id_user, string $role): bool
    {
        return order_update_status($id_commande, $status, $id_user, $role);
    }

    public static function history(int $orderId): array
    {
        return order_history($orderId);
    }

    public static function historiesGrouped(array $orderIds): array
    {
        return order_histories_grouped($orderIds);
    }
}
