<?php

function dashboard_controller_index(DashboardController $controller): void
{
    $user = Auth::requireUser();
    $modules = Module::available($user);
    $counts = [];
    $error = null;

    try {
        $counts = Module::counts($user);
    } catch (Throwable $exception) {
        $error = 'Les données sont temporairement indisponibles. Vérifiez MySQL et la configuration.';
    }

    $controller->render('dashboard/index', compact('user', 'modules', 'counts', 'error') + [
        'title' => 'Vue d’ensemble',
        'currentPage' => 'dashboard',
    ], 'back');
}

function dashboard_controller_module(DashboardController $controller, ?string $overrideKey = null): void
{
    $user = Auth::requireUser();
    $modules = Module::available($user);
    $key = $overrideKey ?? (is_string($_GET['key'] ?? null) ? $_GET['key'] : '');

    if (!isset($modules[$key])) {
        http_response_code(403);
        $controller->render('dashboard/forbidden', compact('user', 'modules') + [
            'title' => 'Accès limité',
            'currentPage' => '',
        ], 'back');
        return;
    }

    if ($key === 'utilisateurs') {
        (new UserController())->index();
        return;
    }

    $module = $modules[$key];
    $rows = [];
    $error = null;

    $commentsCounts = [];
    $allComments = [];
    $userOrders = [];
    $orderHistories = [];
    $userOffers = [];
    $userAuctions = [];
    $favoriteIds = [];
    $sellerStats = [];
    $eligibleReviewOrderIds = [];
    $userNotifications = [];
    $categoriesOverview = [];
    $sellerReviews = [];
    $productComments = [];
    $reportsSummary = [];
    $allUsers = [];
    $units = [];
    $families = [];
    $orderStatuses = [];
    $categories = [];
    $familySchemas = [];
    $delegations = [];
    $availabilities = [];
    $listingStatuses = [];
    $sellingModes = [];
    $conditions = [];
    $offerStatuses = [];
    $auctionStatuses = [];
    $marketplaceCategories = [];

    $plots = [];
    $plotStats = [];
    $soilTypes = [];
    $surfaceUnits = [];
    $irrigationStatuses = [];
    $regions = [];
    $crops = [];
    $cropStats = [];
    $cropStatuses = [];
    $farmTasks = [];
    $calendarEvents = [];
    $taskTypes = [];
    $taskPriorities = [];
    $farmIrrigations = [];
    $irrigationStats = [];
    $irrigationMethods = [];
    $farmExpenses = [];
    $farmHarvests = [];
    $harvestStats = [];
    $financialSummary = [];
    $harvestUnits = [];
    $harvestQuality = [];
    $expenseCategories = [];
    $farmWeather = [];
    $farmNotifications = [];
    $farmTimeline = [];

    if ($key === 'marketplace') {
        $categories      = Product::categories();
        $families        = Product::families();
        $familySchemas   = Product::familySchemas();
        $units           = Product::units();
        $regions         = Product::regions();
        $delegations     = Product::delegations();
        $availabilities  = Product::availabilities();
        $listingStatuses = Product::listingStatuses();
        $sellingModes    = Product::sellingModes();
        $conditions      = Product::conditions();
        $orderStatuses   = Order::statuses();
        $offerStatuses   = Negotiation::statuses();
        $auctionStatuses = Auction::statuses();
        try {
            $userId = (int)$user['id_user'];
            $role = $user['nom_role'] ?? 'acheteur';
            $rows = Module::rows('marketplace', $user);
            $commentsCounts = Comment::counts();
            $allComments = Comment::allGrouped();
            $userOrders = Order::forUser($userId, $role);
            $orderHistories = Order::historiesGrouped(array_column($userOrders, 'id_commande'));
            $userOffers = Negotiation::forUser($userId, $role);
            $userAuctions = Auction::listForUser($userId, $role);
            $favoriteIds = Favorite::idsForUser($userId);
            $sellerStats = Product::sellerStats($userId);
            $eligibleReviewOrderIds = array_map('intval', array_column(SellerProfile::eligibleOrdersForReview($userId), 'id_commande'));
            $userNotifications = Notification::forUser($userId, 20);
        } catch (PDOException $e) {
            $error = 'Impossible de charger les données de la marketplace. Vérifiez la connexion MySQL.';
            $rows = [];
        }
    } elseif ($key === 'parcelles') {
        $marketplaceCategories = Product::categories();
        $userId = (int)$user['id_user'];
        $role = $user['nom_role'] ?? 'agriculteur';

        $soilTypes = Plot::soilTypes();
        $surfaceUnits = Plot::surfaceUnits();
        $irrigationStatuses = Plot::irrigationStatuses();
        $regions = Plot::regions();
        $cropStatuses = Crop::statuses();
        $taskTypes = FarmTask::activityTypes();
        $taskPriorities = FarmTask::priorities();
        $irrigationMethods = FarmIrrigation::methods();
        $harvestUnits = FarmHarvest::units();
        $harvestQuality = FarmHarvest::qualityGrades();
        $expenseCategories = FarmExpense::categories();

        try {
            $plots = Plot::allForUser($userId, $role);
            $plotStats = Plot::stats($plots);

            $crops = Crop::allForUser($userId, $role);
            $cropStats = Crop::stats($crops);

            $farmTasks = FarmTask::allForUser($userId, $role);
            $calendarEvents = FarmTask::calendarEvents($userId, $role, $farmTasks, $crops);

            $farmIrrigations = FarmIrrigation::allForUser($userId, $role);
            $irrigationStats = FarmIrrigation::stats($farmIrrigations);

            $farmExpenses = FarmExpense::allForUser($userId, $role);
            $farmHarvests = FarmHarvest::allForUser($userId, $role);
            $harvestStats = FarmHarvest::stats($farmHarvests);
            $financialSummary = FarmExpense::financialSummary($farmExpenses, $farmHarvests);

            $activeRegion = !empty($plots[0]['localisation']) ? $plots[0]['localisation'] : 'Béja';
            $farmWeather = WeatherService::forRegion($activeRegion);
            $farmNotifications = FarmNotification::forUser($userId, $role, $crops, $farmTasks);
            $farmTimeline = FarmTimeline::forUser($userId, $role, null, [
                'plots'       => $plots,
                'crops'       => $crops,
                'irrigations' => $farmIrrigations,
                'tasks'       => $farmTasks,
                'harvests'    => $farmHarvests,
                'expenses'    => $farmExpenses,
            ]);
        } catch (PDOException $e) {
            $error = 'Impossible de charger les données de votre exploitation. Vérifiez MySQL et le schéma ECOAGRI.';
        }
    } elseif ($key === 'categories') {
        $categoriesOverview = AdminCatalog::categoriesOverview();
        $units = Product::units();
    } elseif ($key === 'avis') {
        $sellerReviews = AdminCatalog::allSellerReviews();
        $productComments = AdminCatalog::allProductComments();
    } elseif ($key === 'rapports') {
        $reportsSummary = AdminCatalog::reportsSummary();
        $families = Product::families();
        $orderStatuses = Order::statuses();
    } elseif ($key === 'parametres') {
        $allUsers = User::all();
    } else {
        try {
            $rows = Module::rows($key, $user);
        } catch (PDOException $exception) {
            $error = 'Impossible de charger les données. Vérifiez MySQL et le schéma ECOAGRI.';
        }
    }

    $pageTitle = ($key === 'parcelles') ? 'Gestion de l’Exploitation Agricole' : $module['name'];

    $controller->render(
        'dashboard/module',
        compact(
            'user', 'modules', 'key', 'module', 'rows', 'error', 'commentsCounts', 'allComments', 'userOrders',
            'orderHistories', 'userOffers', 'userAuctions', 'favoriteIds', 'sellerStats', 'eligibleReviewOrderIds', 'userNotifications',
            'categoriesOverview', 'sellerReviews', 'productComments', 'reportsSummary',
            'allUsers', 'units', 'families', 'orderStatuses', 'categories', 'familySchemas',
            'delegations', 'availabilities', 'listingStatuses', 'sellingModes', 'conditions',
            'offerStatuses', 'auctionStatuses', 'marketplaceCategories',
            'plots', 'plotStats', 'soilTypes', 'surfaceUnits', 'irrigationStatuses', 'regions',
            'crops', 'cropStats', 'cropStatuses', 'farmTasks', 'calendarEvents', 'taskTypes', 'taskPriorities',
            'farmIrrigations', 'irrigationStats', 'irrigationMethods', 'farmExpenses', 'farmHarvests',
            'harvestStats', 'financialSummary', 'harvestUnits', 'harvestQuality', 'expenseCategories',
            'farmWeather', 'farmNotifications', 'farmTimeline'
        ) + [
            'title' => $pageTitle,
            'currentPage' => $key,
        ],
        'back'
    );
}
