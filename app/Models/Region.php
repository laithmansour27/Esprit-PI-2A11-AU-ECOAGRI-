<?php

/** Regions (gouvernorats) de Tunisie, lues depuis la base (table region_tn). */
class Region
{
    public static function noms(): array
    {
        try {
            return GeneralController::connection()
                ->query('SELECT nom FROM region_tn ORDER BY nom')
                ->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}