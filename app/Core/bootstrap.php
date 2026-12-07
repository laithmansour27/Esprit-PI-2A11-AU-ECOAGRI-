<?php

/**
 * Démarrage de l'application : session, configuration, helpers et autoload MVC.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}

define('APP_ROOT', dirname(__DIR__, 2));
define('APP_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'app');

require_once APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'helpers.php';

// Autoload : Core -> Controllers -> Models
spl_autoload_register(function ($class) {
    foreach (array('Core', 'Controllers', 'Models') as $folder) {
        $file = APP_DIR . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
