<?php
// Smoke tests sans écriture en base : php tests/smoke.php
if (isset($argv[1])) {
    $case = $argv[1];
    $_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTPS'] = '';
    session_save_path(sys_get_temp_dir());
    require dirname(__DIR__) . '/app/bootstrap.php';

    if ($case === 'permissions') {
        $farmer = Module::available(['nom_role' => 'agriculteur']);
        $advisor = Module::available(['nom_role' => 'conseiller']);
        $admin = Module::available(['nom_role' => 'administrateur']);
        if (isset($farmer['utilisateurs']) || !isset($farmer['equipements'])
            || isset($advisor['marketplace']) || !isset($advisor['conseils'])
            || !isset($admin['utilisateurs']) || isset($admin['equipements'])) {
            throw new RuntimeException('Permissions des modules incorrectes.');
        }
        $routes = require dirname(__DIR__) . '/app/routes.php';
        if (!isset($routes['GET /admin/utilisateurs'], $routes['GET /espace/dashboard'])
            || isset($routes['GET /utilisateurs'], $routes['GET /dashboard'])) {
            throw new RuntimeException('Préfixes de routes incohérents.');
        }
        echo "PASS permissions et routes\n";
        exit;
    }
    $_GET['route'] = $case;

    $routes = require dirname(__DIR__) . '/app/routes.php';
    $router = new Router($routes);
    ob_start();
    $router->dispatch();
    $html = (string) ob_get_clean();

    if (str_contains($html, 'Warning:') || str_contains($html, 'Fatal error:')) {
        throw new RuntimeException('Erreur PHP détectée pour ' . $case);
    }
    if (in_array($case, ['/', '/projet', '/services', '/connexion', '/inscription'], true)
        && substr_count($html, '<!DOCTYPE html>') !== 1) {
        throw new RuntimeException('Layout public incorrect pour ' . $case);
    }
    if ($case === '/inscription' && !str_contains($html, 'name="csrf"')) {
        throw new RuntimeException('Champ CSRF absent du formulaire d’inscription.');
    }
    if ($case === '/missing' && http_response_code() !== 404) {
        throw new RuntimeException('La route inconnue ne retourne pas 404.');
    }
    echo "PASS {$case}\n";
    exit;
}

$cases = [
    '/', '/projet', '/services', '/connexion', '/inscription', '/missing',
    'permissions',
];
foreach ($cases as $case) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($case), $status);
    if ($status !== 0) {
        exit($status);
    }
}
