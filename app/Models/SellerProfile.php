<?php

require_once __DIR__ . '/impl/SellerProfileImpl.php';

class SellerProfile
{
    public static function find(int $sellerId): ?array
    {
        return seller_profile_find($sellerId);
    }

    public static function reviewsForSeller(int $sellerId): array
    {
        return seller_profile_reviews($sellerId);
    }

    public static function ratingSummary(int $sellerId): array
    {
        return seller_profile_rating_summary($sellerId);
    }

    public static function eligibleOrdersForReview(int $buyerId, ?int $sellerId = null): array
    {
        return seller_profile_eligible_orders_for_review($buyerId, $sellerId);
    }

    public static function submitReview(int $buyerId, int $orderId, int $rating, string $comment): int
    {
        return seller_profile_submit_review($buyerId, $orderId, $rating, $comment);
    }

    public static function verifiedSellers(int $limit = 6): array
    {
        return seller_profile_verified_sellers($limit);
    }
}
