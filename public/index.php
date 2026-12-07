<?php

/**
 * Point d'entrée unique (Front Controller).
 */
require dirname(__DIR__) . '/app/Core/bootstrap.php';

$router = new Router();
$router->dispatch();
