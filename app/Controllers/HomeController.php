<?php

require_once __DIR__ . '/impl/HomeControllerImpl.php';

class HomeController extends Controller
{
    public function index(): void { home_controller_index($this); }
    public function services(): void { home_controller_services($this); }
    public function project(): void { home_controller_project($this); }
    public function marketplace(): void { home_controller_marketplace($this); }
    public function productDetail(): void { home_controller_product_detail($this); }
    public function sellerProfile(): void { home_controller_seller_profile($this); }
    public function favorites(): void { home_controller_favorites($this); }
    public function notifications(): void { home_controller_notifications($this); }
    public function auctions(): void { home_controller_auctions($this); }
    public function contact(): void { home_controller_contact($this); }
    public function publishRedirect(): void { home_controller_publish_redirect($this); }
    public function myListingsRedirect(): void { home_controller_my_listings_redirect($this); }
    public function myOffersRedirect(): void { home_controller_my_offers_redirect($this); }
    public function myOrdersRedirect(): void { home_controller_my_orders_redirect($this); }
    public function parcelles(): void { home_controller_parcelles($this); }
    public function irrigation(): void { home_controller_irrigation($this); }
    public function dechets(): void { home_controller_dechets($this); }
    public function conseils(): void { home_controller_conseils($this); }
    public function notFound(): void { home_controller_not_found($this); }
}
