<?php

require_once __DIR__ . '/impl/AuctionImpl.php';

class Auction
{
    public static function statuses(): array
    {
        return auction_statuses();
    }

    public static function syncStatuses(): void
    {
        auction_sync_statuses();
    }

    public static function createOrUpdateForProduct(int $productId, float $startPrice, float $minStep, string $startAt, string $endAt): int
    {
        return auction_create_or_update($productId, $startPrice, $minStep, $startAt, $endAt);
    }

    public static function forProduct(int $productId): ?array
    {
        return auction_for_product($productId);
    }

    public static function bidsForProduct(int $productId): array
    {
        return auction_bids_for_product($productId);
    }

    public static function placeBid(int $productId, int $bidderId, float $amount): array
    {
        return auction_place_bid($productId, $bidderId, $amount);
    }

    public static function listForUser(int $userId, string $role): array
    {
        return auction_list_for_user($userId, $role);
    }

    public static function confirmPurchase(int $auctionId, int $userId, string $role, array $deliveryData = []): int
    {
        return auction_confirm_purchase($auctionId, $userId, $role, $deliveryData);
    }

    public static function cancelAuction(int $auctionId, int $userId, string $role): bool
    {
        return auction_cancel($auctionId, $userId, $role);
    }
}
