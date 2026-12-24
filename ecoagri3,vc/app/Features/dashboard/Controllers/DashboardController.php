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
            $stats = DashboardModel::stats($user);
            $userStats = UserModel::roleStats();
            $auctionWinners = EnchereModel::winners($canViewWinnerEmails);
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
}
