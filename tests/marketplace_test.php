<?php
// Tests for Marketplace functionality:
// 1. Categories availability (Légumes, Bovins, Ovins, etc.)
// 2. Units availability
// 3. Role authorization (Agriculteur AND Acheteur allowed to post; Conseiller forbidden)
// 4. Product validation rules in Controller (nom, categorie, description, prix, stock)
// 5. Photo upload validation (format, error handling)
//
// Run with: php -n tests/marketplace_test.php

if (isset($argv[1])) {
    $case = $argv[1];
    $_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
    $_SERVER['HTTPS'] = '';
    session_save_path(sys_get_temp_dir());
    require dirname(__DIR__) . '/app/bootstrap.php';

    if ($case === 'categories') {
        $categories = Product::categories();
        foreach (['Produits agricoles', 'Animaux & Élevage', 'Équipements agricoles', 'Déchets & Sous-produits agricoles'] as $cat) {
            if (!isset($categories[$cat])) throw new RuntimeException("Missing main category: $cat");
        }
        if (count($categories) !== 4) {
            throw new RuntimeException("Expected exactly 4 main categories, got " . count($categories));
        }
        foreach (['Légumes', 'Fruits', 'Tomates'] as $sub) {
            if (!in_array($sub, $categories['Produits agricoles']['subcategories'] ?? [], true)) {
                throw new RuntimeException("Missing crop type: $sub");
            }
        }
        foreach (['Bovins (Vaches & Veaux)', 'Ovins (Moutons & Agneaux)', 'Caprins (Chèvres)', 'Volaille'] as $sub) {
            if (!in_array($sub, $categories['Animaux & Élevage']['subcategories'] ?? [], true)) {
                throw new RuntimeException("Missing animal type: $sub");
            }
        }
        $units = Product::units();
        foreach (['kg', 'tonne', 'pièce', 'tête', 'litre', 'botte', 'cageot', 'sac'] as $u) {
            if (!isset($units[$u])) throw new RuntimeException("Missing unit: $u");
        }
        echo "PASS categories and units\n";
        exit(0);
    }

    if ($case === 'regions_and_sellers') {
        $regions = Product::regions();
        if (count($regions) < 10 || !in_array('Béja', $regions, true) || !in_array('Nabeul', $regions, true)) {
            throw new RuntimeException("Incomplete regions list");
        }
        $public = Product::allPublic(5);
        foreach ($public as $p) {
            if (empty($p['Vendeur']) || empty($p['Produit'])) {
                throw new RuntimeException("Missing seller platform metadata in public product: " . ($p['Produit'] ?? 'unknown'));
            }
        }
        echo "PASS regions_and_sellers\n";
        exit(0);
    }

    register_shutdown_function(function() use ($case) {
        $flashes = Session::pullFlash();
        $msgs = array_column($flashes, 'message');
        $all = implode(' | ', $msgs);

        if ($case === 'conseiller_forbidden_post') {
            if (!str_contains($all, 'Seuls les utilisateurs autorisés')) {
                throw new RuntimeException("Failed conseiller_forbidden_post. Flashes: $all");
            }
            echo "PASS conseiller_forbidden_post\n";
        } elseif ($case === 'buyer_allowed_post') {
            if (!str_contains($all, 'avec succès')) {
                throw new RuntimeException("Failed buyer_allowed_post. Flashes: $all");
            }
            Database::connection()->prepare('DELETE FROM produits WHERE nom = ?')->execute(['Miel de Thym Sauvage']);
            echo "PASS buyer_allowed_post\n";
        } elseif ($case === 'farmer_short_description') {
            if (!str_contains($all, 'description détaillée')) {
                throw new RuntimeException("Failed farmer_short_description. Flashes: $all");
            }
            echo "PASS farmer_short_description\n";
        } elseif ($case === 'farmer_invalid_category') {
            if (!str_contains($all, 'catégorie principale valide')) {
                throw new RuntimeException("Failed farmer_invalid_category. Flashes: $all");
            }
            echo "PASS farmer_invalid_category\n";
        } elseif ($case === 'farmer_invalid_price') {
            if (!str_contains($all, 'prix unitaire')) {
                throw new RuntimeException("Failed farmer_invalid_price. Flashes: $all");
            }
            echo "PASS farmer_invalid_price\n";
        } elseif ($case === 'invalid_photo_extension') {
            if (!str_contains($all, 'Format d’image non supporté')) {
                throw new RuntimeException("Failed invalid_photo_extension. Flashes: $all");
            }
            echo "PASS invalid_photo_extension\n";
        } elseif ($case === 'valid_photo_upload') {
            if (!str_contains($all, 'publié avec succès')) {
                throw new RuntimeException("Failed valid_photo_upload. Flashes: $all");
            }
            $pdo = Database::connection();
            $imgs = $pdo->prepare("SELECT image FROM produits WHERE nom = ?");
            $imgs->execute(['Oranges Maltaises']);
            foreach ($imgs->fetchAll(PDO::FETCH_COLUMN) as $fName) {
                if ($fName) @unlink(dirname(__DIR__) . '/public/uploads/products/' . $fName);
            }
            $pdo->prepare('DELETE FROM produits WHERE nom = ?')->execute(['Oranges Maltaises']);
            echo "PASS valid_photo_upload\n";
        }
    });

    if ($case === 'conseiller_forbidden_post') {
        $_SESSION['user'] = ['id_user' => 12, 'nom' => 'Conseiller Test', 'nom_role' => 'conseiller'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET['route'] = '/marketplace/ajouter';
        $_POST = [
            'csrf' => Session::csrfToken(),
            'nom' => 'Test',
            'categorie' => 'Légumes',
            'description' => 'Test description',
            'prix' => 5,
            'stock' => 10,
            'unite' => 'kg',
        ];
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    }

    if ($case === 'buyer_allowed_post') {
        $buyerUser = User::byEmail('acheteur@ecoagri.tn');
        $_SESSION['user'] = $buyerUser ?: ['id_user' => 5, 'nom' => 'Acheteur Test', 'nom_role' => 'acheteur'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET['route'] = '/marketplace/ajouter';
        $_POST = [
            'csrf' => Session::csrfToken(),
            'nom' => 'Miel de Thym Sauvage',
            'categorie' => 'Produits agricoles',
            'sous_categorie' => 'Produits laitiers & Miel',
            'description' => 'Miel pur naturel récolté dans les collines de Zaghouan.',
            'prix' => 32.0,
            'stock' => 15,
            'unite' => 'pièce',
        ];
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    }

    if ($case === 'farmer_short_description') {
        $_SESSION['user'] = ['id_user' => 5, 'nom' => 'Agriculteur Ali', 'nom_role' => 'agriculteur'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET['route'] = '/marketplace/ajouter';
        $_POST = [
            'csrf' => Session::csrfToken(),
            'nom' => 'Tomates fraîches',
            'categorie' => 'Légumes',
            'description' => 'abc',
            'prix' => 3.5,
            'stock' => 50,
            'unite' => 'kg',
        ];
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    }

    if ($case === 'farmer_invalid_category') {
        $_SESSION['user'] = ['id_user' => 5, 'nom' => 'Agriculteur Ali', 'nom_role' => 'agriculteur'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET['route'] = '/marketplace/ajouter';
        $_POST = [
            'csrf' => Session::csrfToken(),
            'nom' => 'Tomates fraîches',
            'categorie' => 'Inexistante',
            'description' => 'Description détaillée de test',
            'prix' => 3.5,
            'stock' => 50,
            'unite' => 'kg',
        ];
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    }

    if ($case === 'farmer_invalid_price') {
        $_SESSION['user'] = ['id_user' => 5, 'nom' => 'Agriculteur Ali', 'nom_role' => 'agriculteur'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET['route'] = '/marketplace/ajouter';
        $_POST = [
            'csrf' => Session::csrfToken(),
            'nom' => 'Tomates fraîches',
            'categorie' => 'Légumes',
            'description' => 'Description détaillée de test',
            'prix' => -5,
            'stock' => 50,
            'unite' => 'kg',
        ];
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    }

    if ($case === 'invalid_photo_extension') {
        $_SESSION['user'] = ['id_user' => 5, 'nom' => 'Agriculteur Ali', 'nom_role' => 'agriculteur'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET['route'] = '/marketplace/ajouter';
        $_POST = [
            'csrf' => Session::csrfToken(),
            'nom' => 'Tomates fraîches',
            'categorie' => 'Légumes',
            'description' => 'Description détaillée de test',
            'prix' => 3.5,
            'stock' => 50,
            'unite' => 'kg',
        ];
        // Fake invalid file
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_photo');
        file_put_contents($tmpFile, 'malicious script');
        $_FILES['photo'] = [
            'name' => 'virus.exe',
            'type' => 'application/octet-stream',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => 150
        ];
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    }

    if ($case === 'valid_photo_upload') {
        $_SESSION['user'] = ['id_user' => 5, 'nom' => 'Agriculteur Ali', 'nom_role' => 'agriculteur'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_GET['route'] = '/marketplace/ajouter';
        $_POST = [
            'csrf' => Session::csrfToken(),
            'nom' => 'Oranges Maltaises',
            'categorie' => 'Fruits',
            'description' => 'Oranges de Nabeul juteuses sans traitement chimique.',
            'prix' => 2.8,
            'stock' => 300,
            'unite' => 'kg',
        ];
        // Create 1x1 valid PNG
        $tmpPng = tempnam(sys_get_temp_dir(), 'test_png') . '.png';
        file_put_contents($tmpPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $_FILES['photo'] = [
            'name' => 'orange.png',
            'type' => 'image/png',
            'tmp_name' => $tmpPng,
            'error' => UPLOAD_ERR_OK,
            'size' => 70
        ];
        (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    }

    exit(0);
}

$cases = [
    'categories',
    'regions_and_sellers',
    'conseiller_forbidden_post',
    'buyer_allowed_post',
    'farmer_short_description',
    'farmer_invalid_category',
    'farmer_invalid_price',
    'invalid_photo_extension',
    'valid_photo_upload',
];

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
