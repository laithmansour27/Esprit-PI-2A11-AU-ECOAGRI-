<?php
/**
 * Fonctions du module Parcelles & cultures (même principe que conseils_helpers.php).
 * Elles s'appuient sur les fonctions communes e(), url() et base_path() de helpers.php.
 */

/** Racine du projet, utilisée par PhotoUpload pour public/uploads/. */
defined('APP_ROOT') || define('APP_ROOT', dirname(__DIR__));

require_once __DIR__ . '/Core/ValidationException.php';
require_once __DIR__ . '/Core/PhotoUpload.php';

/** Raccourci d'échappement utilisé par les vues du module. */
function h($value): string
{
    return e($value);
}

/** Ressource du module avec un numéro de version (évite un CSS/JS périmé en cache). */
function parcelles_asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . $path;
    return $path . '?v=' . (is_file($file) ? filemtime($file) : 0);
}

/** URL publique d'une photo enregistrée ("uploads/parcelles/x.jpg"), null si absente du disque. */
function parcelles_photo_url(?string $photo): ?string
{
    if ($photo === null || $photo === '' || !is_file(APP_ROOT . '/public/' . $photo)) {
        return null;
    }
    return base_path() . '/public/' . $photo;
}

/** Configuration lue par public/assets/parcelles/js/parcelles-api.js. */
function parcelles_js_config(): string
{
    return '<script>window.PARCELLES_CONFIG = ' . json_encode(
        ['base' => base_path(), 'csrf' => GeneralController::csrfToken()],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
    ) . ';</script>';
}

/** Icônes utilisées par les vues du module. */
function parcelles_icons(): string
{
    return '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">';
}
