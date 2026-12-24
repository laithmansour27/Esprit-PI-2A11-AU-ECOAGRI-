<?php

class DashboardController extends Controller
{
    public function index()
    {
        $user = require_login();
        $stats = null;
        $userStats = null;
        $auctionWinners = array();
        $canViewWinnerEmails = $user['role'] === 'administrateur';
        $error = null;

        try {
            $stats = $this->wasteStats();
            $userStats = (new UsersController())->roleStats();
            $auctionWinners = (new DechetsController())->auctionWinners($canViewWinnerEmails);
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        $this->render('dashboard/dashboard.php', array(
            'user' => $user,
            'stats' => $stats,
            'userStats' => $userStats,
            'auctionWinners' => $auctionWinners,
            'canViewWinnerEmails' => $canViewWinnerEmails,
            'error' => $error,
            'roleLabel' => ucfirst($user['role']),
            'initial' => mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8'),
        ));
    }

    private function wasteStats()
    {
        $db = config::getConnexion();
        $waste = $db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN unite = 'kg' THEN quantite ELSE 0 END), 0) AS quantity_kg
             FROM dechet_agricole"
        )->fetch();
        $plans = $db->query(
            "SELECT COUNT(*) FROM suivi_dechet WHERE statut <> 'Terminé'"
        )->fetchColumn();
        $auctions = $db->query(
            "SELECT COUNT(*) FROM enchere WHERE statut = 'active'"
        )->fetchColumn();

        return array(
            'waste' => (int)$waste['total'],
            'quantityKg' => (float)$waste['quantity_kg'],
            'plans' => (int)$plans,
            'auctions' => (int)$auctions,
        );
    }
}
