<?php

/**
 * Connexion PDO unique (singleton) - style Chapitre 6.
 * Modifier ici les identifiants MySQL si besoin.
 */
class config
{
    const DB_HOST = '127.0.0.1';
    const DB_NAME = 'ecoagri';
    const DB_USER = 'root';
    const DB_PASS = '';

    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . self::DB_HOST . ';dbname=' . self::DB_NAME . ';charset=utf8mb4',
                    self::DB_USER,
                    self::DB_PASS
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
