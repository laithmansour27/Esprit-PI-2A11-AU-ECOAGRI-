<?php
declare(strict_types=1);

$_SERVER['SCRIPT_NAME'] = '/public/index.php';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = '';

require dirname(__DIR__) . '/app/bootstrap.php';

$routes = require dirname(__DIR__) . '/app/routes.php';
$marketplaceRoutes = [
    'GET /marketplace' => 'marketplace',
    'GET /marketplace/inscription' => 'register',
    'POST /marketplace/inscription' => 'register',
    'GET /marketplace/produit' => 'productDetail',
    'GET /produit' => 'productDetail',
    'GET /enchere' => 'productDetail',
    'GET /encheres' => 'auctions',
    'GET /vendeur' => 'sellerProfile',
    'GET /favoris' => 'favorites',
    'GET /notifications' => 'notifications',
    'POST /marketplace/commander' => 'orderProduct',
    'POST /produit/commander' => 'orderProduct',
    'POST /marketplace/commentaire/ajouter' => 'addComment',
    'POST /produit/commentaire/ajouter' => 'addComment',
    'POST /marketplace/offre/soumettre' => 'submitOffer',
    'POST /marketplace/offre/annuler' => 'cancelOffer',
    'POST /marketplace/enchere/encherir' => 'placeBid',
    'POST /marketplace/avis/ajouter' => 'submitReview',
    'POST /marketplace/favoris/toggle' => 'toggleFavorite',
    'POST /marketplace/notifications/lire' => 'markNotificationsRead',
];

foreach ($marketplaceRoutes as $route => $action) {
    if (!isset($routes[$route]) || $routes[$route] !== ['MarketplaceController', $action]) {
        throw new RuntimeException("Marketplace route is missing or invalid: {$route}");
    }
    [$controller] = $routes[$route];
    if (!class_exists($controller) || !method_exists($controller, $action)) {
        throw new RuntimeException("Marketplace route has an invalid handler: {$route}");
    }
}

foreach (['GET /espace/irrigation', 'GET /espace/dechets', 'GET /conseils', 'GET /parcelles'] as $route) {
    if (!isset($routes[$route])) {
        throw new RuntimeException("Existing module route was lost: {$route}");
    }
}

if (!isset(GeneralController::availableModules(['nom_role' => 'agriculteur'])['marketplace'])) {
    throw new RuntimeException('Marketplace is not available to farmers.');
}
if (!isset(GeneralController::availableModules(['nom_role' => 'acheteur'])['marketplace'])) {
    throw new RuntimeException('Marketplace is not available to buyers.');
}

foreach ([
    'GET /connexion' => ['UserController', 'login'],
    'GET /inscription' => ['UserController', 'register'],
    'POST /deconnexion' => ['UserController', 'logout'],
] as $route => $handler) {
    if (($routes[$route] ?? null) !== $handler) {
        throw new RuntimeException("Existing authentication route was replaced: {$route}");
    }
}

$_GET = ['page' => '2'];
if (marketplace_query_url() !== '/marketplace?page=2') {
    throw new RuntimeException('Marketplace pagination URL is malformed.');
}
if (marketplace_query_url(['categorie' => 'Produits agricoles']) !== '/marketplace?page=2&categorie=Produits+agricoles') {
    throw new RuntimeException('Marketplace category URL is malformed.');
}

if (sanitize_internal_redirect('//example.com') !== '/marketplace') {
    throw new RuntimeException('Marketplace redirect sanitizer accepts an external target.');
}

ob_start();
(new MarketplaceController())->notFound();
$notFoundHtml = (string) ob_get_clean();
if (!str_contains($notFoundHtml, '<!DOCTYPE html>') || !str_contains($notFoundHtml, 'introuvable')) {
    throw new RuntimeException('Marketplace views are not rendered through the isolated Marketplace layout.');
}

$_SERVER['REQUEST_METHOD'] = 'GET';
ob_start();
(new MarketplaceController())->register();
$registrationHtml = (string) ob_get_clean();
if (!str_contains($registrationHtml, 'action="/marketplace/inscription"')
    || !str_contains($registrationHtml, 'value="acheteur"')) {
    throw new RuntimeException('Marketplace buyer registration does not use its integrated route.');
}

$_SESSION['user'] = ['id_user' => 1, 'nom' => 'Test Agriculteur', 'nom_role' => 'agriculteur'];
ob_start();
(new MarketplaceController())->notFound();
$dashboardHtml = (string) ob_get_clean();
if (!str_contains($dashboardHtml, '<body class="dashboard-body">')
    || !str_contains($dashboardHtml, 'Navigation de l’espace privé')
    || !str_contains($dashboardHtml, 'Pages Marketplace')
    || !str_contains($dashboardHtml, 'Espace privé')
    || !str_contains($dashboardHtml, 'marketplace-private-tabs')) {
    throw new RuntimeException('Signed-in Marketplace pages do not use the ECOAGRI dashboard shell.');
}
unset($_SESSION['user']);

echo "PASS Marketplace integration routes, module access, and helpers\n";
