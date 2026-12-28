<?php
declare(strict_types=1);

$_SERVER['SCRIPT_NAME'] = '/public/index.php';
require dirname(__DIR__) . '/app/bootstrap.php';

$routes = require dirname(__DIR__) . '/app/routes.php';
foreach ([
    'GET /marketplace' => ['MarketplaceController', 'marketplaceOverview'],
    'GET /marketplace/catalogue' => ['MarketplaceController', 'marketplace'],
    'GET /marketplace/produit' => ['MarketplaceController', 'productDetail'],
    'GET /espace/conseils/fil' => ['ConseilController', 'privateFeed'],
    'POST /espace/conseils/publier' => ['ConseilController', 'publierBackOffice'],
    'POST /espace/conseils/fil/supprimer' => ['ConseilController', 'supprimerBackOffice'],
    'GET /espace/conseils/fil/modifier' => ['ConseilController', 'modifierBackOffice'],
    'POST /espace/conseils/fil/modifier' => ['ConseilController', 'modifierBackOffice'],
    'GET /equipements' => ['HomeController', 'equipments'],
    'GET /irrigation' => ['HomeController', 'irrigation'],
    'GET /dechets' => ['HomeController', 'waste'],
    'GET /encheres' => ['MarketplaceController', 'auctions'],
    'GET /favoris' => ['MarketplaceController', 'favorites'],
    'POST /marketplace/publier' => ['MarketplaceController', 'publishProduct'],
    'POST /marketplace/panier/commander' => ['MarketplaceController', 'orderCart'],
    'POST /marketplace/commander' => ['MarketplaceController', 'orderProduct'],
    'POST /marketplace/favoris/toggle' => ['MarketplaceController', 'toggleFavorite'],
] as $route => $handler) {
    if (($routes[$route] ?? null) !== $handler) {
        throw new RuntimeException("Marketplace route is missing or misconfigured: {$route}");
    }
}

$navbar = file_get_contents(dirname(__DIR__) . '/app/Views/front/includes/navbar.php');
$head = file_get_contents(dirname(__DIR__) . '/app/Views/front/includes/head.php');
$coreController = file_get_contents(dirname(__DIR__) . '/app/Core/Controller.php');
$adviceCss = file_get_contents(dirname(__DIR__) . '/public/assets/css/conseils-front.css');
$marketplaceCss = file_get_contents(dirname(__DIR__) . '/public/assets/css/marketplace.css');
$sidebar = file_get_contents(dirname(__DIR__) . '/app/Views/partials/sidebar.php');
$dashboardSource = file_get_contents(dirname(__DIR__) . '/app/Controllers/DashboardController.php');
if (!str_contains($navbar, "'marketplace' => ['/marketplace', 'Marketplace']")
    || !str_contains($navbar, "'equipements' => ['/equipements', 'Équipements']")
    || !str_contains($navbar, "'irrigation' => ['/irrigation', 'Irrigation']")
    || !str_contains($navbar, "'dechets' => ['/dechets', 'Déchets agricoles']")
    || !str_contains($head, 'css/site-navigation.css')
    || !str_contains($sidebar, "url('/marketplace/catalogue')")
    || !str_contains($sidebar, "\$currentPage === 'marketplace'")
    || !str_contains($sidebar, "url('/espace/conseils/fil')")
    || !str_contains($sidebar, 'Marketplace')) {
    throw new RuntimeException('Marketplace must be linked from the shared navigation and authenticated sidebar.');
}
if (!str_contains($dashboardSource, "if (\$key === 'conseils' && isset(\$modules['conseils']))")
    || !str_contains($dashboardSource, "redirect('/espace/conseils/fil');")
    || preg_match('/if \(\\$key === \'conseils\'.*?redirect\(\'\/conseils\'\)/s', $dashboardSource)) {
    throw new RuntimeException('Back-office Conseils must open the private community feed for every allowed role.');
}
$adviceController = file_get_contents(dirname(__DIR__) . '/app/Controllers/ConseilController.php');
$adviceFeed = file_get_contents(dirname(__DIR__) . '/app/Views/front/conseils/feed.php');
$advicePublication = file_get_contents(dirname(__DIR__) . '/app/Views/front/conseils/_publication.php');
$adviceEdit = file_get_contents(dirname(__DIR__) . '/app/Views/front/conseils/modifier.php');
if (!str_contains($adviceController, 'public function privateFeed(): void')
    || !str_contains($adviceController, "'isBackOfficeFeed' => true")
    || !str_contains($adviceFeed, '$feedUrl = !empty($isBackOfficeFeed)')
    || !str_contains($adviceFeed, '$publishUrl = !empty($isBackOfficeFeed)')
    || !str_contains($adviceController, 'public function publierBackOffice(): void')
    || !str_contains($adviceController, '$this->enregistrerPublication(\'/espace/conseils/fil\');')
    || !str_contains($adviceController, 'public function supprimerBackOffice(): void')
    || !str_contains($adviceController, '$this->supprimerVers(\'/espace/conseils/fil\');')
    || !str_contains($advicePublication, '$deleteUrl = $backOffice ?')
    || !str_contains($adviceFeed, 'false, !empty($isBackOfficeFeed)')
    || !str_contains($adviceController, 'public function modifierBackOffice(): void')
    || !str_contains($adviceController, '$this->modifierVers(\'/espace/conseils/fil\', \'/espace/conseils/fil/modifier\');')
    || !str_contains($advicePublication, '$editUrl = $backOffice ?')
    || !str_contains($adviceEdit, '$backUrl ?? \'/conseils\'')
    || !str_contains($adviceEdit, '$formAction ?? \'/conseils/modifier\'')) {
    throw new RuntimeException('Back-office advice publishing, editing, and deletion must stay inside the private feed.');
}
if (preg_match('/(?:^|})\s*(?:html\[[^\]]+\]\s*)?\.site-header(?:[\s,{:#.]|$)/m', $adviceCss)) {
    throw new RuntimeException('Conseils must use the shared public navigation styles.');
}
if (!str_contains($navbar, 'marketplace-navigation')
    || !str_contains($marketplaceCss, '.site-header.marketplace-navigation nav a.active')) {
    throw new RuntimeException('Marketplace navigation must match the shared public navigation style.');
}

$controllerSource = file_get_contents(dirname(__DIR__) . '/app/Controllers/MarketplaceController.php');
$overviewCss = dirname(__DIR__) . '/public/assets/css/module-overview.css';
if (!str_contains($dashboardSource, "if (\$key === 'marketplace') {\n            redirect('/marketplace/catalogue');")) {
    throw new RuntimeException('The back-office Marketplace module must open the catalog inside its private shell.');
}
if (!str_contains($controllerSource, 'public function marketplaceOverview(): void')
    || !str_contains($controllerSource, "'contentAnchor' => url('/marketplace/catalogue')")
    || !is_file($overviewCss)) {
    throw new RuntimeException('The public Marketplace overview must link to the database-backed catalog.');
}
foreach (['marketplace', 'productDetail'] as $action) {
    $signature = 'public function ' . $action . '(): void';
    $start = strpos($controllerSource, $signature);
    if ($start === false) {
        throw new RuntimeException("Marketplace action is missing: {$action}");
    }
    $next = strpos($controllerSource, "\n    public function ", $start + strlen($signature));
    $body = substr($controllerSource, $start, $next === false ? null : $next - $start);
    if (!str_contains($body, 'Auth::user()')
        || ($action === 'productDetail' && str_contains($body, 'Auth::requireUser()'))
        || ($action === 'productDetail' && str_contains($body, "'publicShell'"))
        || ($action === 'marketplace' && (!str_contains($body, 'Auth::requireUser()') || str_contains($body, "'publicShell'")))) {
        throw new RuntimeException("Marketplace shell configuration is incorrect: {$action}");
    }
}
if (!str_contains(file_get_contents(dirname(__DIR__) . '/app/Controllers/UserController.php'), 'marketplace_return_after_login')) {
    throw new RuntimeException('Unauthenticated catalog visitors must return to the private catalog after login.');
}
if (!str_contains($coreController, "empty(\$data['publicShell'])")
    || !str_contains($coreController, '$data[\'privateShell\'] = true;')) {
    throw new RuntimeException('Authenticated catalog browsing must use the private sidebar layout.');
}

$template = dirname(__DIR__) . '/app/Views/marketplace/front/content.php';
if (!is_file($template)) {
    throw new RuntimeException('The integrated Marketplace catalog view is missing.');
}
$templateContent = file_get_contents($template);
if (!str_contains($templateContent, "case 'marketplace_overview':")
    || !str_contains($templateContent, "case 'marketplace':")
    || preg_match('/<section class="container section">/', $templateContent)) {
    throw new RuntimeException('Marketplace pages must render inside the shared site layout.');
}
$marketplaceButtonCss = file_get_contents(dirname(__DIR__) . '/public/assets/css/marketplace-redesign.css');
$marketplaceScript = file_get_contents(dirname(__DIR__) . '/public/assets/js/marketplace.bundle.js');
if (
    str_contains($templateContent, '<svg') ||
    str_contains($templateContent, '<i class="fas ') ||
    str_contains($templateContent, '<?= $catIcon ?>') ||
    str_contains($templateContent, '<?= $modeMeta[\'icon\'] ?>') ||
    str_contains($templateContent, '<?= $dispoMeta[\'icon\'] ?>') ||
    preg_match('/[\x{2300}-\x{27BF}\x{1F000}-\x{1FAFF}]/u', $templateContent) ||
    preg_match('/[\x{2300}-\x{27BF}\x{1F000}-\x{1FAFF}]/u', $marketplaceScript) ||
    str_contains($marketplaceScript, 'info.icon') ||
    !str_contains($marketplaceButtonCss, '.marketplace-page .btn-primary:hover') ||
    !str_contains($marketplaceButtonCss, '@media (prefers-reduced-motion: reduce)')
) {
    throw new RuntimeException('Marketplace controls must be icon-free and keep accessible button animations.');
}
$categoryFormatter = new ReflectionMethod(MarketplaceController::class, 'formatCategoryEntry');
$marketplaceController = new MarketplaceController();
$formattedCategory = $categoryFormatter->invoke($marketplaceController, [
    'id_categorie' => 2,
    'code' => 'animaux_elevage',
    'nom' => 'Animaux & ?????levage',
    'icon' => '',
    'description' => 'Bovins et cam????lid????s.',
    'ordre' => 2,
    'est_active' => 1,
    'subcategories_detailed' => [
        [
            'id_sous_categorie' => 15,
            'id_categorie' => 2,
            'nom' => 'Caprins (Ch????vres)',
            'unite_defaut' => 't????te',
            'est_personnalisable' => 0,
            'est_active' => 1,
            'ordre' => 3,
        ],
        [
            'id_sous_categorie' => 16,
            'id_categorie' => 2,
            'nom' => 'Caprins (Chèvres)',
            'unite_defaut' => 'tête',
            'est_personnalisable' => 0,
            'est_active' => 1,
            'ordre' => 4,
        ],
        [
            'id_sous_categorie' => 17,
            'id_categorie' => 2,
            'nom' => 'Camélidés',
            'unite_defaut' => 'tête',
            'est_personnalisable' => 0,
            'est_active' => 1,
            'ordre' => 5,
        ],
        [
            'id_sous_categorie' => 18,
            'id_categorie' => 2,
            'nom' => 'Camélidés',
            'unite_defaut' => 'tête',
            'est_personnalisable' => 0,
            'est_active' => 1,
            'ordre' => 6,
        ],
    ],
]);
if (
    $formattedCategory['nom'] !== 'Animaux & Élevage' ||
    str_contains($formattedCategory['description'], '?') ||
    $formattedCategory['subcategories_detailed'][0]['nom'] !== 'Caprins (Chèvres)' ||
    $formattedCategory['subcategories_detailed'][0]['unite_defaut'] !== 'tête' ||
    count($formattedCategory['subcategories_detailed']) !== 2 ||
    count(array_filter(
        $formattedCategory['subcategories'],
        static fn(string $name): bool => $name === 'Caprins (Chèvres)'
    )) !== 1
) {
    throw new RuntimeException('Broken question-mark text must be replaced with canonical Marketplace labels.');
}
foreach (['css/marketplace.css', 'css/marketplace-redesign.css', 'css/marketplace-dashboard.css', 'js/marketplace.bundle.js', 'js/marketplace-shop.js'] as $asset) {
    if (!is_file(dirname(__DIR__) . '/public/assets/' . $asset)) {
        throw new RuntimeException('Marketplace asset is missing: ' . $asset);
    }
}

$mainConfig = file_get_contents(dirname(__DIR__) . '/app/config/config.example.php');
if (!str_contains($mainConfig, "'name' => 'ecoagri'")) {
    throw new RuntimeException('Marketplace must use the ECOAGRI database configuration.');
}

$marketplaceView = file_get_contents($template);
foreach (['id="productForm"', 'data-add-to-cart', 'id="checkoutForm"', "url('/marketplace/publier')", "url('/marketplace/panier/commander')"] as $feature) {
    if (!str_contains($marketplaceView, $feature)) {
        throw new RuntimeException('The database-backed Marketplace shop is missing: ' . $feature);
    }
}
foreach (['public function publishProduct(): void', 'public function orderCart(): void', 'public function createOrders(array $ordersData): array', 'Auth::csrf()', "'statut'           => 'valide'", "'statut_annonce'   => 'publiee'", 'Votre annonce est publiée immédiatement dans le catalogue.'] as $feature) {
    if (!str_contains($controllerSource, $feature)) {
        throw new RuntimeException('Marketplace database action is missing: ' . $feature);
    }
}
$sellerListingsStart = strpos($controllerSource, 'public function sellerListings(');
$sellerListingsEnd = $sellerListingsStart === false
    ? false
    : strpos($controllerSource, "\n    public function ", $sellerListingsStart + 1);
$sellerListingsBody = $sellerListingsStart === false
    ? ''
    : substr($controllerSource, $sellerListingsStart, $sellerListingsEnd === false ? null : $sellerListingsEnd - $sellerListingsStart);
if (!str_contains($controllerSource, '$myListings = in_array(($user[\'nom_role\'] ?? \'\')')
    || !str_contains($controllerSource, '$pc->sellerListings((int)($user[\'id_user\'] ?? 0))')
    || !str_contains($sellerListingsBody, 'WHERE p.id_agriculteur = :id_agriculteur')
    || str_contains($sellerListingsBody, "p.statut = 'valide'")
    || str_contains($sellerListingsBody, 'statut_annonce')
    || !str_contains($templateContent, 'Mes annonces récentes')
    || !str_contains($templateContent, 'En attente de validation')
    || !str_contains($templateContent, 'ne paraissent pas encore dans le catalogue public')
    || !str_contains($templateContent, 'Votre annonce sera publiée immédiatement après son enregistrement.')
    || str_contains($templateContent, 'vérifiées avant publication')) {
    throw new RuntimeException('Marketplace sellers must be able to find their own unpublished listings without making them public.');
}

$databaseDump = file_get_contents(dirname(__DIR__) . '/database/ecoagri.sql');
if (!preg_match('/CREATE TABLE `produits`/i', $databaseDump)
    || !preg_match('/CREATE TABLE `produits_images`/i', $databaseDump)) {
    throw new RuntimeException('Marketplace tables were removed from the preserved dump.');
}

if (($routes['GET /connexion'] ?? null) !== ['UserController', 'login']
    || ($routes['POST /deconnexion'] ?? null) !== ['UserController', 'logout']) {
    throw new RuntimeException('The Marketplace must retain ECOAGRI authentication and sign-out routes.');
}

echo "PASS Marketplace routes, shared shell, assets, and database integration\n";
