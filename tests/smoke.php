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
            'marketplace'   => '/marketplace',
            'favoris'       => '/favoris',
            'notifications' => '/notifications',
            default         => '/missing',
        };
    } else { $_GET['route'] = $case; }
    ob_start();
    (new Router(require dirname(__DIR__).'/app/routes.php'))->dispatch();
    $html = ob_get_clean();
    if (str_contains($html, 'Warning:') || str_contains($html, 'Fatal error:')) { throw new RuntimeException('PHP error in '.$case); }
    if (substr_count($html, '<!DOCTYPE html>')!==1) { throw new RuntimeException('Invalid layout in '.$case); }
    if (str_contains($html, 'Test <script>')) { throw new RuntimeException('Unescaped user name'); }
    if ($case==='/missing' && http_response_code()!==404) { throw new RuntimeException('Missing 404'); }
    if ($case==='/inscription') {
        if (!str_contains($html, 'name="csrf"')) { throw new RuntimeException('Missing CSRF field'); }
        if (!str_contains($html, 'name="password_confirmation"')) { throw new RuntimeException('Missing password confirmation field'); }
        if (!str_contains($html, 'name="role"')) { throw new RuntimeException('Missing role selector'); }
        if (!str_contains($html, 'value="agriculteur"') || !str_contains($html, 'value="acheteur"') || str_contains($html, 'value="conseiller"')) { throw new RuntimeException('Marketplace registration role options are incorrect'); }
    }
    if ($case==='role:agriculteur:marketplace') {
        if (!str_contains($html, 'Catalogue agricole du terroir tunisien.') || !str_contains($html, 'id="frontMarketplaceFilterForm"')) {
            throw new RuntimeException('Farmer marketplace catalog or filters are missing');
        }
        if (str_contains($html, 'Publier un produit') || str_contains($html, '/dashboard') || str_contains($html, '/module')) {
            throw new RuntimeException('Farmer marketplace contains removed dashboard workflow');
        }
    }
    if ($case==='role:acheteur:marketplace') {
        if (!str_contains($html, 'Catalogue agricole du terroir tunisien.') || !str_contains($html, 'id="frontMarketplaceFilterForm"')) {
            throw new RuntimeException('Buyer marketplace catalog or filters are missing');
        }
        if (str_contains($html, 'Publier un produit') || str_contains($html, '/dashboard') || str_contains($html, '/module')) {
            throw new RuntimeException('Buyer marketplace contains removed dashboard workflow');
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
$cases = ['/','/marketplace','/connexion','/inscription','/missing',
 'role:acheteur:favoris','role:acheteur:notifications',
 'role:agriculteur:marketplace','role:acheteur:marketplace'];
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
passthru($phpBin . escapeshellarg(__DIR__.'/marketplace_advanced_test.php'), $status);
if ($status!==0) { exit($status); }
passthru($phpBin . escapeshellarg(__DIR__.'/route_audit_test.php'), $status);
if ($status!==0) { exit($status); }
