<?php

class Database
{
    private static $connection;

    public static function connection()
    {
        if (self::$connection === null) {
            $host = getenv('ECOAGRI_DB_HOST') ?: '127.0.0.1';
            $name = getenv('ECOAGRI_DB_NAME') ?: 'ecoagri';
            $username = getenv('ECOAGRI_DB_USER') ?: 'root';
            $password = getenv('ECOAGRI_DB_PASSWORD');
            if ($password === false) {
                $password = '';
            }

            self::$connection = new PDO(
                'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4',
                $username,
                $password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                )
            );
        }

        return self::$connection;
    }
}
