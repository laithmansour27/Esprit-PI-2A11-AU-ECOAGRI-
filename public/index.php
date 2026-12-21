<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));

require ROOT . '/app/bootstrap.php';

$routes = require ROOT . '/app/routes.php';

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
$base = base_path();

// Suppression du préfixe du projet.
if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
    $path = substr($path, strlen($base));
}

// Compatibilité avec les anciennes URL.
if (isset($_GET['route']) && is_string($_GET['route'])) {
    $path = $_GET['route'];
} elseif ($path === '/public/index.php' || $path === '/index.php' || $path === '') {
    $path = '/';
}

// Normalisation du chemin.
$path = '/' . trim((string) $path, '/');

if ($path === '//') {
    $path = '/';
}

// Recherche de la route.
$handler = $routes[$method . ' ' . $path] ?? null;

if ($handler === null) {
    http_response_code(404);
    (new HomeController())->notFound();
    exit;
}

// Exécution du contrôleur.
[$controller, $action] = $handler;

if (!class_exists($controller) || !method_exists($controller, $action)) {
    throw new RuntimeException(
        'Route mal configurée : ' . $method . ' ' . $path
    );
}

(new $controller())->$action();
