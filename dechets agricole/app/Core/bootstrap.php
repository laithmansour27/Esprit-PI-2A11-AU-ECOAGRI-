<?php
header('Content-Type: text/html; charset=utf-8');

// Connexion PDO - style Chapitre 6
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo == null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=127.0.0.1;dbname=ecoagri;charset=utf8mb4',
                    'root',
                    ''
                );
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                throw new RuntimeException('Erreur de connexion BD: ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}

function app_db()
{
    return config::getConnexion();
}

function db_call($fn)
{
    return $fn(app_db());
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function app_url($route, $fragment = '')
{
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php';
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    $url = $basePath . '/index.php?route=' . rawurlencode($route);

    if ($fragment !== '') {
        $url .= '#' . rawurlencode($fragment);
    }

    return $url;
}

spl_autoload_register(function ($class) {
    $coreFile = __DIR__ . DIRECTORY_SEPARATOR . $class . '.php';
    if (is_file($coreFile)) {
        require_once $coreFile;
        return;
    }

    $dechetsAggregateFiles = array(
        'DechetsController' => 'dechets.php',
        'DechetModel' => 'dechets.php',
        'EnchereModel' => 'dechets.php',
        'EntrepriseTraitementModel' => 'dechets.php',
        'SuiviDechetModel' => 'dechets.php',
    );
    if (isset($dechetsAggregateFiles[$class])) {
        $aggregateFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Features' . DIRECTORY_SEPARATOR . $dechetsAggregateFiles[$class];
        if (is_file($aggregateFile)) {
            require_once $aggregateFile;
        }
    }
});
