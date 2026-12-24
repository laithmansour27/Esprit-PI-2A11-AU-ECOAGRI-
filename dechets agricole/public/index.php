<?php

require dirname(__DIR__) . '/app/Core/bootstrap.php';

$route = isset($_GET['route']) ? (string)$_GET['route'] : 'dechets';
$routes = array(
    'dechets' => array('DechetsController', 'index'),
    'api' => array('ApiController', 'handle'),
);

if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}

list($controllerClass, $action) = $routes[$route];
$controller = new $controllerClass();
$controller->$action();
