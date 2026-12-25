<?php
// Marketplace metadata and route-scope regression tests.
// Run with: php tests/marketplace_test.php

$cases = ['categories', 'regions_and_sellers', 'dashboard_routes_removed'];

if (isset($argv[1])) {
    $case = $argv[1];
    $_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
    $_SERVER['HTTPS'] = '';
    session_save_path(sys_get_temp_dir());
    require dirname(__DIR__) . '/app/bootstrap.php';

    if ($case === 'categories') {
        $marketplace = new MarketplaceController();
        $categories = $marketplace->categories();
        foreach (['Produits agricoles', 'Animaux & Élevage', 'Équipements agricoles', 'Déchets & Sous-produits agricoles'] as $category) {
            if (!isset($categories[$category])) {
                throw new RuntimeException("Missing main category: {$category}");
            }
        }
        foreach (['kg', 'tonne', 'pièce', 'tête', 'litre', 'botte', 'cageot', 'sac'] as $unit) {
            if (!isset($marketplace->units()[$unit])) {
                throw new RuntimeException("Missing unit: {$unit}");
            }
        }
        echo "PASS categories and units\n";
    } elseif ($case === 'regions_and_sellers') {
        $marketplace = new MarketplaceController();
        $regions = $marketplace->regions();
        if (count($regions) < 10 || !in_array('Béja', $regions, true) || !in_array('Nabeul', $regions, true)) {
            throw new RuntimeException('Incomplete regions list');
        }
        foreach ($marketplace->allPublic(5) as $product) {
            if (empty($product['Vendeur']) || empty($product['Produit'])) {
                throw new RuntimeException('Missing seller metadata in public product');
            }
        }
        echo "PASS regions_and_sellers\n";
    } elseif ($case === 'dashboard_routes_removed') {
        $routes = require dirname(__DIR__) . '/app/routes.php';
        foreach ([
            'GET /dashboard', 'GET /module', 'GET /marketplace/publier', 'POST /marketplace/ajouter',
            'GET /marketplace/modifier', 'POST /marketplace/modifier', 'GET /admin/categories',
        ] as $removedRoute) {
            if (isset($routes[$removedRoute])) {
                throw new RuntimeException("Dashboard route remains registered: {$removedRoute}");
            }
        }
        if (is_dir(dirname(__DIR__) . '/app/Views/back')) {
            throw new RuntimeException('Dashboard views directory still exists');
        }
        echo "PASS dashboard_routes_removed\n";
    } else {
        throw new InvalidArgumentException("Unknown test case: {$case}");
    }
    exit(0);
}

$extDir = ini_get('extension_dir') ?: 'C:/xampp_lite_8_5/apps/php/ext';
$phpOpts = ' -n -d extension_dir=' . escapeshellarg($extDir)
    . ' -d extension=php_pdo_mysql.dll -d extension=php_fileinfo.dll -d extension=php_mbstring.dll -d extension=php_openssl.dll ';
$phpBin = escapeshellarg(PHP_BINARY) . $phpOpts;
foreach ($cases as $case) {
    passthru($phpBin . escapeshellarg(__FILE__) . ' ' . escapeshellarg($case), $status);
    if ($status !== 0) {
        exit($status);
    }
}
echo "ALL MARKETPLACE TESTS PASSED!\n";