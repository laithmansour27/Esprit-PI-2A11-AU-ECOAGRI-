<?php
require_once dirname(__DIR__, 2) . '/config.php';

// Database bridge delegating to the 3-Tier config::getConnexion() singleton.
class Database
{
    public static function connection(): PDO
    {
        return config::getConnexion();
    }
}
