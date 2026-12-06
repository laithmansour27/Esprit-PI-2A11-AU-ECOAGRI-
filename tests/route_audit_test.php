<?php
// Stage F — Comprehensive Route, Redirect, Auth & Broken-Link Verification Suite
if (isset($argv[1])) {
    $case = $argv[1];
    $_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTPS'] = '';
    session_save_path(sys_get_temp_dir());
    require dirname(__DIR__) . '/app/bootstrap.php';

    $farmer = User::byEmail('agriculteur@ecoagri.tn');
    $buyer  = User::byEmail('acheteur@ecoagri.tn');
    $admin  = User::byEmail('admin@ecoagri.tn');
    $farmerId = (int)($farmer['id_user'] ?? 4);
    $buyerId  = (int)($buyer['id_user'] ?? 5);

    // Find a valid farmer product & auction if any exist
    $public = Product::allPublic(5);
    $anyProdId = !empty($public) ? (int)$public[0]['id_produit'] : 78;
    $farmerProds = Product::bySeller($farmerId, 0, 1);
    $farmerProdId = !empty($farmerProds) ? (int)$farmerProds[0]['id_produit'] : $anyProdId;

    $dispatchGet = static function (string $route, array $query = [], ?array $sessionUser = null): array {
        if ($sessionUser !== null) {
            $_SESSION['user'] = $sessionUser;
        } else {
            unset($_SESSION['user']);
        }
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = array_merge(['route' => $route], $query);
        http_response_code(200);
        ob_start();
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
        $html = ob_get_clean();
        return ['code' => http_response_code(), 'html' => $html];
    };

    if ($case === 'url_normalization') {
        $u1 = url('/marketplace/produit&id=80');
        $u2 = url('/marketplace/produit?id=80');
        assert($u1 === $u2, "url() must normalize '&id=' to same URL as '?id=': {$u1} vs {$u2}");
        $u3 = url('/module&key=marketplace#offersSection');
        $u4 = url('/module?key=marketplace#offersSection');
        assert($u3 === $u4 && str_ends_with($u3, '#offersSection'), "url() must preserve fragment and normalize '&key=': {$u3}");
        echo "PASS url_normalization\n";
        exit(0);
    }

    if ($case === 'public_routes') {
        $publicCases = [
            ['/', [], 'Cultivons mieux'],
            ['/projet', [], 'ecoagri'],
            ['/services', [], 'Nos solutions'],
            ['/marketplace', [], 'Catalogue agricole'],
            ['/marketplace/produit', ['id' => (string)$anyProdId], 'Description'],
            ['/produit', ['id' => (string)$anyProdId], 'Description'],
            ['/enchere', ['id' => (string)$anyProdId], 'Description'],
            ['/vendeur', ['id' => (string)$farmerId], $farmer['nom']],
            ['/encheres', [], 'Enchères'],
            ['/contact', [], 'CONTACT & ASSISTANCE'],
            ['/connexion', [], 'Connexion'],
            ['/inscription', [], 'csrf'],
        ];

        foreach ($publicCases as [$route, $q, $needle]) {
            $res = $dispatchGet($route, $q, null);
            assert($res['code'] === 200, "Route {$route} expected 200, got {$res['code']}");
            assert(substr_count($res['html'], '<!DOCTYPE html>') === 1, "Route {$route} invalid layout");
            assert(!str_contains($res['html'], 'Warning:') && !str_contains($res['html'], 'Fatal error:'), "PHP error in {$route}");
            assert(stripos($res['html'], $needle) !== false, "Route {$route} missing expected content '{$needle}'");
        }
        echo "PASS public_routes (" . count($publicCases) . "/" . count($publicCases) . ")\n";
        exit(0);
    }

    if ($case === 'edit_and_member_routes') {
        // Owner can access GET /marketplace/modifier?id=...
        $resOwner = $dispatchGet('/marketplace/modifier', ['id' => (string)$farmerProdId], $farmer);
        assert($resOwner['code'] === 200 && str_contains($resOwner['html'], 'Modifier'), 'Owner GET /marketplace/modifier must load edit form');

        // Member pages load cleanly
        foreach ([['/favoris', [], 'Mes produits favoris'], ['/notifications', [], 'Notifications']] as [$r, $q, $needle]) {
            $res = $dispatchGet($r, $q, $buyer);
            assert($res['code'] === 200 && str_contains($res['html'], $needle), "Route {$r} failed for logged user");
        }
        echo "PASS edit_and_member_routes\n";
        exit(0);
    }

    if ($case === 'admin_routes') {
        // Admin routes load cleanly with admin user
        $adminRoutes = [
            ['/admin/categories', [], 'Catégories Marketplace'],
            ['/categories', [], 'Catégories Marketplace'],
            ['/module', ['key' => 'categories'], 'Catégories Marketplace'],
            ['/admin/avis', [], 'Modération des avis vendeurs'],
            ['/module', ['key' => 'avis'], 'Modération des avis vendeurs'],
            ['/admin/rapports', [], 'Volume commandes'],
            ['/rapports', [], 'Volume commandes'],
            ['/module', ['key' => 'rapports'], 'Volume commandes'],
            ['/admin/parametres', [], 'vérification des comptes vendeurs'],
            ['/parametres', [], 'vérification des comptes vendeurs'],
            ['/module', ['key' => 'parametres'], 'vérification des comptes vendeurs'],
        ];
        foreach ($adminRoutes as [$r, $q, $needle]) {
            $res = $dispatchGet($r, $q, $admin);
            assert($res['code'] === 200, "Admin route {$r} expected 200, got {$res['code']}");
            assert(!str_contains($res['html'], 'Warning:') && !str_contains($res['html'], 'Fatal error:'), "PHP error in admin route {$r}");
            assert(stripos($res['html'], $needle) !== false, "Admin route {$r} missing expected content");
        }

        // Non-admin buyer must receive 403 on admin module keys
        foreach (['categories', 'avis', 'rapports', 'parametres', 'utilisateurs'] as $restrictedKey) {
            $resForbidden = $dispatchGet('/module', ['key' => $restrictedKey], $buyer);
            assert($resForbidden['code'] === 403, "Buyer MUST get 403 on /module?key={$restrictedKey}");
        }
        echo "PASS admin_routes & RBAC enforcement\n";
        exit(0);
    }

    if ($case === 'redirect_routes_registration') {
        $routes = require dirname(__DIR__) . '/app/routes.php';
        $expectedGetRoutes = [
            '/', '/projet', '/services', '/contact', '/marketplace', '/marketplace/produit', '/produit',
            '/marketplace/publier', '/publier', '/marketplace/modifier', '/produit/modifier',
            '/mes-annonces', '/offres', '/mes-offres', '/encheres', '/enchere',
            '/commandes', '/mes-commandes', '/vendeur', '/favoris', '/notifications',
            '/utilisateurs', '/profil', '/dashboard', '/module',
            '/admin/categories', '/categories', '/admin/avis', '/admin/rapports', '/rapports',
            '/admin/parametres', '/parametres', '/admin/commandes', '/admin/offres', '/admin/encheres',
        ];
        foreach ($expectedGetRoutes as $r) {
            assert(isset($routes["GET {$r}"]), "Missing GET route registration: {$r}");
            [$cls, $act] = $routes["GET {$r}"];
            assert(class_exists($cls) && method_exists($cls, $act), "Invalid handler {$cls}::{$act} for {$r}");
        }
        echo "PASS all " . count($expectedGetRoutes) . " GET routes map cleanly to Controller methods\n";
        exit(0);
    }

    if ($case === 'not_found_routes') {
        foreach ([['/route-inexistante-404', []], ['/marketplace/produit', ['id' => '999999']], ['/vendeur', ['id' => '999999']], ['/marketplace/modifier', ['id' => '999999']]] as [$r, $q]) {
            $res = $dispatchGet($r, $q, $admin);
            assert($res['code'] === 404, "Expected 404 for {$r}");
            assert(str_contains($res['html'], 'introuvable'), "Expected 404 view for {$r}");
        }
        echo "PASS not_found_routes (4/4)\n";
        exit(0);
    }

    exit(0);
}

$cases = [
    'url_normalization',
    'redirect_routes_registration',
    'public_routes',
    'edit_and_member_routes',
    'admin_routes',
    'not_found_routes',
];

$extDir = ini_get('extension_dir') ?: 'C:/xampp_lite_8_5/apps/php/ext';
$phpOpts = ' -n -d extension_dir=' . escapeshellarg($extDir)
    . ' -d extension=php_pdo_mysql.dll -d extension=php_fileinfo.dll -d extension=php_mbstring.dll -d extension=php_openssl.dll ';
$phpBin = escapeshellarg(PHP_BINARY) . $phpOpts;

echo "=== DÉBUT DES TESTS AUDIT ROUTES & NAVIGATION (STAGE F) ===\n";
foreach ($cases as $case) {
    passthru($phpBin . escapeshellarg(__FILE__) . ' ' . escapeshellarg($case), $status);
    if ($status !== 0) {
        exit($status);
    }
}
echo "=== TOUS LES TESTS AUDIT ROUTES & NAVIGATION ONT RÉUSSI (100%) ===\n";
