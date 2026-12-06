<?php

require_once __DIR__ . '/impl/MarketplaceControllerImpl.php';

class MarketplaceController extends Controller
{
    public function addProduct(): void { marketplace_controller_add_product($this); }
    public function editProductForm(): void { marketplace_controller_edit_product_form($this); }
    public function updateProduct(): void { marketplace_controller_update_product($this); }
    public function deleteProduct(): void { marketplace_controller_delete_product($this); }
    public function updateProductStatus(): void { marketplace_controller_update_product_status($this); }
    public function updateListingStatus(): void { marketplace_controller_update_listing_status($this); }
    public function duplicateProduct(): void { marketplace_controller_duplicate_product($this); }
    public function setPrimaryImage(): void { marketplace_controller_set_primary_image($this); }
    public function deleteImage(): void { marketplace_controller_delete_image($this); }
    public function orderProduct(): void { marketplace_controller_order_product($this); }
    public function updateOrderStatus(): void { marketplace_controller_update_order_status($this); }
    public function addComment(): void { marketplace_controller_add_comment($this); }
    public function deleteComment(): void { marketplace_controller_delete_comment($this); }
    public function submitOffer(): void { marketplace_controller_submit_offer($this); }
    public function respondOffer(): void { marketplace_controller_respond_offer($this); }
    public function cancelOffer(): void { marketplace_controller_cancel_offer($this); }
    public function placeBid(): void { marketplace_controller_place_bid($this); }
    public function confirmAuctionPurchase(): void { marketplace_controller_confirm_auction_purchase($this); }
    public function submitReview(): void { marketplace_controller_submit_review($this); }
    public function adminDeleteReview(): void { marketplace_controller_admin_delete_review($this); }
    public function adminVerifyUser(): void { marketplace_controller_admin_verify_user($this); }
    public function adminCreateCategoryType(): void { marketplace_controller_admin_create_category_type($this); }
    public function adminUpdateCategoryType(): void { marketplace_controller_admin_update_category_type($this); }
    public function adminToggleCategoryTypeStatus(): void { marketplace_controller_admin_toggle_category_type_status($this); }
    public function adminDeleteCategoryType(): void { marketplace_controller_admin_delete_category_type($this); }
    public function toggleFavorite(): void { marketplace_controller_toggle_favorite($this); }
    public function markNotificationsRead(): void { marketplace_controller_mark_notifications_read($this); }
    public function priceAssistant(): void { marketplace_controller_price_assistant($this); }
}
