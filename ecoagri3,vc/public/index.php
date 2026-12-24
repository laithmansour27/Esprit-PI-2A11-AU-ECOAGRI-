<?php

require dirname(__DIR__) . '/app/Core/bootstrap.php';

$route = isset($_GET['route']) ? (string)$_GET['route'] : 'home';
$routes = array(
    'home' => array('HomeController', 'index'),
    'dashboard' => array('DashboardController', 'index'),
    'parcelles' => array('ParcellesController', 'index'),
    'irrigation' => array('IrrigationController', 'index'),
    'marketplace' => array('MarketplaceController', 'index'),
    'dechets' => array('DechetsController', 'index'),
    'conseils' => array('ConseilsController', 'index'),
    'equipements' => array('EquipementsController', 'index'),
    'users' => array('UsersController', 'index'),
    'profile' => array('ProfileController', 'index'),
    'login' => array('AuthController', 'login'),
    'register' => array('AuthController', 'register'),
    'logout' => array('AuthController', 'logout'),
    'api' => array('ApiController', 'handle'),
);

if (!isset($routes[$route])) {
    http_response_code(404);
    exit('Page introuvable.');
}

if (!in_array($route, array('home', 'login', 'register'), true) && current_user() === null) {
    if ($route === 'api') {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'ok' => false,
            'error' => 'Connectez-vous ou créez un compte pour accéder à cette page.'
        ));
        exit;
    }

    set_flash('error', 'Connectez-vous ou créez un compte pour accéder à cette page.');
    redirect_to('login');
}

list($controllerClass, $action) = $routes[$route];
$controller = new $controllerClass();
$controller->$action();
