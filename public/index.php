<?php
// Front controller: every request enters here, then the Router picks a Controller.
if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '';
    if ($path !== '/' && $path !== '/index.php' && is_file(__DIR__ . $path)) {
        return false;
    }
}

define('ROOT', dirname(__DIR__));
require ROOT . '/app/Core/bootstrap.php';

$router = new Router(require ROOT . '/app/Core/routes.php');
$router->dispatch();
