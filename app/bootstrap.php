<?php
declare(strict_types=1);

require __DIR__ . '/helpers.php';
require __DIR__ . '/conseils_helpers.php';
require __DIR__ . '/marketplace_helpers.php';

spl_autoload_register(static function (string $class): void {
    foreach (['Core', 'Controllers', 'Models'] as $folder) {
        $file = __DIR__ . '/' . $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$configFile = __DIR__ . '/config/config.php';
if (!is_file($configFile)) {
    $configFile = __DIR__ . '/config/config.example.php';
}
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Configuration manquante : app/config/config.php ou app/config/config.example.php');
}
$GLOBALS['config'] = require $configFile;

ini_set('display_errors', config('debug', false) ? '1' : '0');
error_reporting(E_ALL);

GeneralController::startSession();
