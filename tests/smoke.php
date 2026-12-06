<?php
// Run with: php -n tests/smoke.php
// Each request runs in isolation; no application or database records are created.
if (isset($argv[1])) {
    $case = $argv[1];
    $_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTPS'] = '';
    session_save_path(sys_get_temp_dir());
    require dirname(__DIR__).'/app/bootstrap.php';
    if (str_starts_with($case, 'role:')) {
        [, $role, $key] = explode(':', $case);
        $_SESSION['user'] = ['id_user'=>999999, 'nom'=>'Test <script>', 'nom_role'=>$role];
        $_GET['route'] = match ($key) {
            'dashboard'     => '/dashboard',
            'profil'        => '/profil',
            'favoris'       => '/favoris',
            'notifications' => '/notifications',
            default         => '/module',
        };
        $_GET['key'] = $key;
    } else { $_GET['route'] = $case; }
    ob_start();
    (new Router(require dirname(__DIR__).'/app/routes.php'))->dispatch();
    $html = ob_get_clean();
    if (str_contains($html, 'Warning:') || str_contains($html, 'Fatal error:')) { throw new RuntimeException('PHP error in '.$case); }
    if (substr_count($html, '<!DOCTYPE html>')!==1) { throw new RuntimeException('Invalid layout in '.$case); }
    if (str_contains($html, 'Test <script>')) { throw new RuntimeException('Unescaped user name'); }
    $forbidden = in_array($case, [
        'role:agriculteur:utilisateurs',
        'role:conseiller:marketplace',
        'role:administrateur:dechets',
        'role:acheteur:irrigation',
        'role:acheteur:utilisateurs',
    ], true);
    if ($forbidden && http_response_code()!==403) { throw new RuntimeException('Missing role restriction'); }
    if ($case==='/missing' && http_response_code()!==404) { throw new RuntimeException('Missing 404'); }
    if ($case==='/inscription') {
        if (!str_contains($html, 'name="csrf"')) { throw new RuntimeException('Missing CSRF field'); }
        if (!str_contains($html, 'name="password_confirmation"')) { throw new RuntimeException('Missing password confirmation field'); }
        if (!str_contains($html, 'name="role"')) { throw new RuntimeException('Missing role selector'); }
        if (!str_contains($html, 'value="agriculteur"') || !str_contains($html, 'value="conseiller"') || !str_contains($html, 'value="acheteur"')) { throw new RuntimeException('Missing role options'); }
    }
    if ($case==='role:agriculteur:marketplace') {
        if (!str_contains($html, 'Publier un produit') || !str_contains($html, 'name="description"') || !str_contains($html, 'name="photo"')) {
            throw new RuntimeException('Farmer marketplace missing publication form or photo field');
        }
        if (!str_contains($html, 'Bovins') || !str_contains($html, 'Ovins') || !str_contains($html, 'Légumes')) {
            throw new RuntimeException('Farmer marketplace missing categories');
        }
        if (!str_contains($html, 'id="commentsSection"') || !str_contains($html, 'id="detailCommentsList"')) {
            throw new RuntimeException('Farmer marketplace missing comment components');
        }
    }
    if ($case==='role:acheteur:marketplace') {
        if (!str_contains($html, 'Publier un produit') || !str_contains($html, 'name="description"') || !str_contains($html, 'name="photo"')) {
            throw new RuntimeException('Buyer marketplace missing publication form or photo field');
        }
        if (!str_contains($html, 'Bovins') || !str_contains($html, 'Ovins') || !str_contains($html, 'Légumes')) {
            throw new RuntimeException('Buyer marketplace missing categories');
        }
        if (!str_contains($html, 'id="commentsSection"') || !str_contains($html, 'id="detailCommentsList"')) {
            throw new RuntimeException('Buyer marketplace missing comment components');
        }
    }
    if ($case==='role:acheteur:parcelles') {
        if (!str_contains($html, 'Cartographie & Gestion des Parcelles')) {
            throw new RuntimeException('Buyer parcelles missing main view');
        }
        if (!str_contains($html, 'id="togglePlotFormBtn"')) {
            throw new RuntimeException('Buyer parcelles missing plot registration button');
        }
        if (!str_contains($html, 'id="plotCreateForm"')) {
            throw new RuntimeException('Buyer parcelles missing plot creation form');
        }
    }
    if ($case==='role:administrateur:utilisateurs') {
        if (!str_contains($html, 'Gestion des Utilisateurs') || !str_contains($html, 'Ajouter un nouvel utilisateur')) {
            throw new RuntimeException('Admin utilisateurs missing management header or add modal');
        }
    }
    if ($case==='role:administrateur:categories') {
        if (!str_contains($html, 'Produits agricoles') || !str_contains($html, 'Animaux &amp; Élevage') || !str_contains($html, 'Ajouter un nouveau type de produit')) {
            throw new RuntimeException('Admin categories missing 4 main categories or add type form');
        }
    }
    unset($_SESSION['csrf']);
    if (Session::checkCsrf('') || Session::checkCsrf(null)) { throw new RuntimeException('Empty CSRF accepted'); }
    $token = Session::csrfToken();
    if (!Session::checkCsrf($token) || Session::checkCsrf('incorrect')) { throw new RuntimeException('CSRF validation failed'); }
    session_destroy();
    echo "PASS $case\n";
    exit;
}
$cases = ['/','/projet','/services','/marketplace','/connexion','/inscription','/missing',
 'role:agriculteur:dashboard','role:conseiller:dashboard','role:administrateur:dashboard',
 'role:acheteur:dashboard','role:acheteur:favoris','role:acheteur:notifications',
 'role:agriculteur:parcelles','role:agriculteur:irrigation','role:agriculteur:marketplace',
 'role:agriculteur:dechets','role:agriculteur:conseils','role:administrateur:utilisateurs',
 'role:agriculteur:utilisateurs','role:conseiller:marketplace','role:administrateur:dechets',
 'role:acheteur:marketplace','role:acheteur:conseils','role:acheteur:parcelles',
 'role:administrateur:categories','role:administrateur:profil','role:agriculteur:profil'];
$extDir = ini_get('extension_dir') ?: 'C:/xampp_lite_8_5/apps/php/ext';
$phpOpts = ' -n -d extension_dir=' . escapeshellarg($extDir)
    . ' -d extension=php_pdo_mysql.dll -d extension=php_fileinfo.dll -d extension=php_mbstring.dll -d extension=php_openssl.dll ';
$phpBin = escapeshellarg(PHP_BINARY) . $phpOpts;

foreach ($cases as $case) {
    passthru($phpBin . escapeshellarg(__FILE__) . ' ' . escapeshellarg($case), $status);
    if ($status!==0) { exit($status); }
}
passthru($phpBin . escapeshellarg(__DIR__.'/registration_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/marketplace_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/user_crud_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/avatar_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/marketplace_extended_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/comment_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/conversion_and_publishing_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/plot_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/profile_dropdown_and_logout_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/marketplace_advanced_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/route_audit_test.php'), $status);
if ($status!==0) { exit($status); }
