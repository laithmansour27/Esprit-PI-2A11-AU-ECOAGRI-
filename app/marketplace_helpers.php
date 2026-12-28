<?php
declare(strict_types=1);

function resolve_upload_url(?string $file, string $folder): ?string
{
    if (empty($file)) {
        return null;
    }
    if (str_starts_with($file, 'http://') || str_starts_with($file, 'https://')) {
        return $file;
    }
    if (str_starts_with($file, '/uploads/')) {
        return url('/public' . $file);
    }
    if (str_starts_with($file, '/')) {
        return url($file);
    }
    if (str_starts_with($file, 'uploads/')) {
        return url('/public/' . $file);
    }
    if (str_starts_with($file, 'assets/')) {
        return asset(substr($file, strlen('assets/')));
    }
    return url('/public/uploads/' . trim($folder, '/') . '/' . rawurlencode($file));
}

function product_image_url(?string $image): ?string
{
    return resolve_upload_url($image, 'products');
}

function user_avatar_url(?string $photo): ?string
{
    return resolve_upload_url($photo, 'avatars');
}

function format_whatsapp_phone(?string $phone): string
{
    if (empty($phone)) {
        return '21698450120';
    }
    $clean = preg_replace('/[^0-9]/', '', $phone);
    if (empty($clean)) {
        return '21698450120';
    }
    if (str_starts_with($clean, '00')) {
        $clean = substr($clean, 2);
    }
    if (strlen($clean) === 8) {
        $clean = '216' . $clean;
    }
    return $clean;
}

function whatsapp_inquiry_url(
    ?string $phone,
    string $productName,
    ?string $sellerName = null,
    ?float $price = null,
    ?string $unit = null
): string {
    $cleanPhone = format_whatsapp_phone($phone);
    $greeting = !empty($sellerName) ? 'Bonjour ' . trim($sellerName) . ', ' : 'Bonjour, ';
    $pricePart = ($price !== null && $price > 0 && !empty($unit))
        ? ' (' . number_format($price, 2, ',', ' ') . " DT/{$unit})"
        : '';
    $message = "{$greeting}j'ai vu votre annonce « {$productName} »{$pricePart} sur ECOAGRI. Est-ce que ce produit est toujours disponible ?";
    return 'https://wa.me/' . $cleanPhone . '?text=' . rawurlencode($message);
}

function format_phone_display(?string $phone): string
{
    if (empty($phone)) {
        return '+216 98 450 120';
    }
    $clean = preg_replace('/[^0-9]/', '', $phone);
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
    return $phone;
}

function safe_truncate(?string $value, int $length = 30, string $append = '...'): string
{
    if ($value === null || $value === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($value, 'UTF-8') <= $length
            ? $value
            : mb_substr($value, 0, $length, 'UTF-8') . $append;
    }
    return strlen($value) <= $length ? $value : substr($value, 0, $length) . $append;
}

function product_detail_url(int $productId): string
{
    return url('/marketplace/produit?id=' . $productId);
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
            $query[$key] = (string) $_GET[$key];
        }
    }
    foreach ($remove as $key) {
        unset($query[$key]);
    }
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = (string) $value;
        }
    }
    $queryString = http_build_query($query);
    return url('/marketplace/catalogue') . ($queryString !== '' ? '?' . $queryString : '');
}

function sanitize_internal_redirect(?string $target, string $fallback = '/marketplace/catalogue'): string
{
    $target = trim((string) $target);
    if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//')) {
        return $fallback;
    }
    return $target;
}

function product_hierarchy_parts(array $product, bool $includeTitle = false): array
{
    $candidates = [
        trim((string) ($product['categorie'] ?? ($product['Catégorie'] ?? ''))),
        trim((string) ($product['sous_categorie'] ?? '')),
        trim((string) ($product['type_personnalise'] ?? '')),
    ];
    if ($includeTitle) {
        $candidates[] = trim((string) ($product['nom'] ?? ($product['Produit'] ?? '')));
    }

    $parts = [];
    $seen = [];
    foreach ($candidates as $item) {
        if ($item === '') {
            continue;
        }
        $normalized = function_exists('mb_strtolower') ? mb_strtolower($item) : strtolower($item);
        if (isset($seen[$normalized])) {
            continue;
        }
        $seen[$normalized] = true;
        $parts[] = $item;
    }
    return $parts;
}

function product_hierarchy_label(
    array $product,
    bool $includeTitle = false,
    string $separator = ' → '
): string {
    return implode($separator, product_hierarchy_parts($product, $includeTitle));
}
