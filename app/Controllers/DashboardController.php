<?php

require_once __DIR__ . '/impl/DashboardControllerImpl.php';

class DashboardController extends Controller
{
    public function index(): void { dashboard_controller_index($this); }
    public function module(): void { dashboard_controller_module($this); }
    public function adminCategories(): void { dashboard_controller_module($this, 'categories'); }
    public function adminReviews(): void { dashboard_controller_module($this, 'avis'); }
    public function adminReports(): void { dashboard_controller_module($this, 'rapports'); }
    public function adminSettings(): void { dashboard_controller_module($this, 'parametres'); }
    public function adminOrders(): void { Auth::requireRole('administrateur'); redirect('/module?key=marketplace&tab=orders#ordersSection'); }
    public function adminOffers(): void { Auth::requireRole('administrateur'); redirect('/module?key=marketplace&tab=offers#offersSection'); }
    public function adminAuctions(): void { Auth::requireRole('administrateur'); redirect('/module?key=marketplace&tab=auctions#auctionsSection'); }
}
