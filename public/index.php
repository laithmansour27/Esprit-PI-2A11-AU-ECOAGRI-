<?php

require dirname(__DIR__) . '/app/Core/bootstrap.php';

$route = isset($_GET['route']) ? (string)$_GET['route'] : 'irrigation';
$routes = array(
    'irrigation' => array('IrrigationController', 'index'),
    'api' => array('IrrigationController', 'handle'),
);

if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}

list($controllerClass, $action) = $routes[$route];
$controller = new $controllerClass();
$controller->$action();
