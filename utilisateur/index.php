<?php

require __DIR__ . '/app/bootstrap.php';

$route = isset($_GET['route']) && is_string($_GET['route']) ? $_GET['route'] : 'home';
$routes = array(
    'home' => array('HomeController', 'index'),
    'register' => array('AuthController', 'register'),
    'login' => array('AuthController', 'login'),
    'logout' => array('AuthController', 'logout'),
    'users' => array('UsersController', 'index'),
    'users-delete' => array('UsersController', 'delete'),
);

if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}

list($controllerClass, $action) = $routes[$route];
try {
    $controller = new $controllerClass();
    $controller->$action();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    echo 'La base de données est temporairement indisponible.';
}
