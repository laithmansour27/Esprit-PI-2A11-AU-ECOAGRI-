<?php
// Loads centralized config singleton, helpers, classes and the session.
require_once dirname(__DIR__, 2) . '/config.php';
require_once __DIR__ . '/helpers.php';

// Load core classes and the feature controllers and models.
spl_autoload_register(function (string $class): void {
    foreach ([
        __DIR__,
        dirname(__DIR__) . '/Features/Controllers',
        dirname(__DIR__) . '/Features/Models',
    ] as $folder) {
        $file = $folder . "/$class.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$configFile = __DIR__ . '/config.php';
$GLOBALS['config'] = is_file($configFile)
    ? require $configFile
    : require __DIR__ . '/config.example.php';

ini_set('display_errors', config('debug') ? '1' : '0');
error_reporting(E_ALL);

Session::start();
