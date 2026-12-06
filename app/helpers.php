<?php
// Small functions used everywhere in the views and controllers.

function config(string $key, $default = null)
{
    return $GLOBALS['config'][$key] ?? $default;
}

/** Escape text before printing it in HTML (protects against XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Base folder of the app, e.g. "/ecoagri/public" under XAMPP or "" on a virtual host. */
function base_path(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $dir === '.' ? '' : $dir;
}

function url(string $path = '/'): string
{
    [$cleanPath, $fragment] = array_pad(explode('#', $path, 2), 2, '');
    if (!str_contains($cleanPath, '?') && str_contains($cleanPath, '&')) {
        $ampPos = strpos($cleanPath, '&');
        if ($ampPos !== false) {
            $cleanPath = substr_replace($cleanPath, '?', $ampPos, 1);
        }
    }
    $parts = explode('?', $cleanPath, 2);
    $route = $parts[0];
    $query = isset($parts[1]) && $parts[1] !== '' ? '&' . $parts[1] : '';
    $frag  = $fragment !== '' ? '#' . $fragment : '';
    return base_path() . '/index.php?route=' . rawurlencode('/' . ltrim($route, '/')) . $query . $frag;
}

function asset(string $path): string
{
    return base_path() . '/assets/' . ltrim($path, '/');
}

function resolve_upload_url(?string $file, string $folder): ?string
{
    if (empty($file)) {
        return null;
    }
    if (str_starts_with($file, 'http://') || str_starts_with($file, 'https://')) {
        return $file;
    }
    if (str_starts_with($file, '/')) {
        return base_path() . $file;
    }
    if (str_starts_with($file, 'uploads/') || str_starts_with($file, 'assets/')) {
        return base_path() . '/' . $file;
    }
    return base_path() . '/uploads/' . trim($folder, '/') . '/' . $file;
}

function product_image_url(?string $image): ?string
{
    return resolve_upload_url($image, 'products');
}

function user_avatar_url(?string $photo): ?string
{
    return resolve_upload_url($photo, 'avatars');
}

function plot_image_url(?string $image): ?string
{
    return resolve_upload_url($image, 'parcelles');
}

function redirect(string $path): void
{
    if (!headers_sent()) {
        header('Location: ' . url($path));
    }
    exit;
}

/** Formats any Tunisian or international phone number into a clean WhatsApp-ready international number (no +, no leading 00). */
function format_whatsapp_phone(?string $phone): string
{
    if (empty($phone)) {
        return '21698450120';
    }
    $clean = preg_replace('/[^0-9]/', '', (string)$phone);
    if (empty($clean)) {
        return '21698450120';
    }
    // Handle leading 00 (e.g. 00216...)
    if (str_starts_with($clean, '00')) {
        $clean = substr($clean, 2);
    }
    // If standard 8-digit Tunisian number (e.g. 98450120, 20889110, 50123456)
    if (strlen($clean) === 8) {
        $clean = '216' . $clean;
    }
    return $clean;
}

/** Generates a personalized, properly URL-encoded WhatsApp inquiry link with product name and details. */
function whatsapp_inquiry_url(?string $phone, string $productName, ?string $sellerName = null, ?float $price = null, ?string $unit = null): string
{
    $cleanPhone = format_whatsapp_phone($phone);
    $greeting = !empty($sellerName) ? "Bonjour " . trim($sellerName) . ", " : "Bonjour, ";
    $pricePart = ($price !== null && $price > 0 && !empty($unit)) ? " (" . number_format($price, 2, ',', ' ') . " DT/{$unit})" : "";
    $message = "{$greeting}j'ai vu votre annonce « {$productName} »{$pricePart} sur ECOAGRI. Est-ce que ce produit est toujours disponible ?";
    return "https://wa.me/{$cleanPhone}?text=" . rawurlencode($message);
}

/** Formats phone number for clean human display (e.g. +216 98 450 120). */
function format_phone_display(?string $phone): string
{
    if (empty($phone)) {
        return '+216 98 450 120';
    }
    $clean = preg_replace('/[^0-9]/', '', (string)$phone);
    if (str_starts_with($clean, '00216')) {
        $clean = substr($clean, 2);
    }
    if (str_starts_with($clean, '216') && strlen($clean) === 11) {
        $local = substr($clean, 3);
        return '+216 ' . substr($local, 0, 2) . ' ' . substr($local, 2, 3) . ' ' . substr($local, 5);
    }
    if (strlen($clean) === 8) {
        return '+216 ' . substr($clean, 0, 2) . ' ' . substr($clean, 2, 3) . ' ' . substr($clean, 5);
    }
    return (string)$phone;
}

/** Safely truncates a string with fallback if mbstring is not enabled. */
function safe_truncate(?string $str, int $length = 30, string $append = '...'): string
{
    if ($str === null || $str === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($str, 'UTF-8') <= $length) {
            return $str;
        }
        return mb_substr($str, 0, $length, 'UTF-8') . $append;
    }
    if (strlen($str) <= $length) {
        return $str;
    }
    return substr($str, 0, $length) . $append;
}

function product_detail_url(int $productId): string
{
    return url('/marketplace/produit?id=' . $productId);
}

function product_edit_url(int $productId): string
{
    return url('/marketplace/modifier?id=' . $productId);
}

function seller_profile_url(int $sellerId): string
{
    return url('/vendeur?id=' . $sellerId);
}

function marketplace_query_url(array $overrides = [], array $remove = []): string
{
    $allowedKeys = [
        'search', 'categorie', 'famille', 'sous_categorie', 'gouvernorat', 'region',
        'delegation', 'prix_min', 'prix_max', 'quantite_min', 'mode_vente',
        'etat_produit', 'min_rating', 'livraison_disponible', 'date_pub', 'sort', 'page',
    ];
    $query = [];
    foreach ($allowedKeys as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $query[$key] = (string)$_GET[$key];
        }
    }
    foreach ($remove as $rk) {
        unset($query[$rk]);
    }
    foreach ($overrides as $ok => $ov) {
        if ($ov === null || $ov === '') {
            unset($query[$ok]);
        } else {
            $query[$ok] = (string)$ov;
        }
    }
    $qs = http_build_query($query);
    return url('/marketplace') . ($qs !== '' ? '&' . $qs : '');
}

function sanitize_internal_redirect(?string $target, string $fallback = '/module?key=marketplace'): string
{
    $target = trim((string)$target);
    if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//')) {
        return $fallback;
    }
    return $target;
}

function product_hierarchy_parts(array $product, bool $includeTitle = false): array
{
    $candidates = [
        trim((string)($product['categorie'] ?? ($product['Catégorie'] ?? ''))),
        trim((string)($product['sous_categorie'] ?? '')),
        trim((string)($product['type_personnalise'] ?? '')),
    ];
    if ($includeTitle) {
        $candidates[] = trim((string)($product['nom'] ?? ($product['Produit'] ?? '')));
    }

    $parts = [];
    $seen = [];
    foreach ($candidates as $item) {
        if ($item === '') {
            continue;
        }
        $norm = mb_strtolower($item);
        if (isset($seen[$norm])) {
            continue;
        }
        $seen[$norm] = true;
        $parts[] = $item;
    }
    return $parts;
}

function product_hierarchy_label(array $product, bool $includeTitle = false, string $separator = ' → '): string
{
    return implode($separator, product_hierarchy_parts($product, $includeTitle));
}
