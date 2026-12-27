<?php
class config
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            $host = '127.0.0.1';
            $dbname = 'ecoagri';
            $user = 'root';
            $pass = '';
            $charset = 'utf8mb4';

            if (function_exists('config')) {
                $dbConfig = config('db');
                if (is_array($dbConfig)) {
                    $host = $dbConfig['host'] ?? $host;
                    $dbname = $dbConfig['name'] ?? $dbname;
                    $user = $dbConfig['user'] ?? $user;
                    $pass = $dbConfig['pass'] ?? $pass;
                    $charset = $dbConfig['charset'] ?? $charset;
                }
            }

            $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$pdo;
    }
}