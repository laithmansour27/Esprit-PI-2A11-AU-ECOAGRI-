<?php

require_once __DIR__ . '/impl/NegotiationImpl.php';

class Negotiation
{
    public static function statuses(): array
    {
        return negotiation_statuses();
    }

    public static function submit(int $productId, int $buyerId, float $proposedPrice, float $quantity, string $message = ''): int
    {
        return negotiation_submit($productId, $buyerId, $proposedPrice, $quantity, $message);
    }

    public static function accept(int $offerId, int $sellerId, string $role, array $orderMeta = []): array
    {
        return negotiation_accept($offerId, $sellerId, $role, $orderMeta);
    }

    public static function reject(int $offerId, int $sellerId, string $role): bool
    {
        return negotiation_reject($offerId, $sellerId, $role);
    }

    public static function cancel(int $offerId, int $buyerId): bool
    {
        return negotiation_cancel($offerId, $buyerId);
    }

    public static function forUser(int $userId, string $role): array
    {
        return negotiation_for_user($userId, $role);
    }

    public static function forProductByBuyer(int $productId, int $buyerId): array
    {
        return negotiation_for_product_by_buyer($productId, $buyerId);
    }
}
