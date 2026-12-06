<?php

require_once __DIR__ . '/impl/AdminCatalogImpl.php';

class AdminCatalog
{
    public static function categoriesOverview(): array
    {
        return admin_catalog_categories_overview();
    }

    public static function allSellerReviews(int $limit = 60): array
    {
        return admin_catalog_all_seller_reviews($limit);
    }

    public static function deleteSellerReview(int $reviewId): bool
    {
        return admin_catalog_delete_seller_review($reviewId);
    }

    public static function allProductComments(int $limit = 60): array
    {
        return admin_catalog_all_product_comments($limit);
    }

    public static function reportsSummary(): array
    {
        return admin_catalog_reports_summary();
    }

    public static function toggleUserVerification(int $targetUserId, bool $verified): bool
    {
        return admin_catalog_toggle_user_verification($targetUserId, $verified);
    }
}
