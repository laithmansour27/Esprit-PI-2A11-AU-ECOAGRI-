<?php

require_once __DIR__ . '/ProductImpl.php';

function favorite_toggle(int $userId, int $productId): bool
{
    if ($userId <= 0) {
        throw new InvalidArgumentException('Vous devez être connecté pour gérer vos favoris.');
    }
    if ($productId <= 0 || !Product::find($productId)) {
        throw new InvalidArgumentException('Annonce introuvable.');
    }

    $pdo = Database::connection();
    $check = $pdo->prepare('SELECT id_favori FROM favoris_produits WHERE id_user = ? AND id_produit = ?');
    $check->execute([$userId, $productId]);
    if ($check->fetchColumn()) {
        $pdo->prepare('DELETE FROM favoris_produits WHERE id_user = ? AND id_produit = ?')->execute([$userId, $productId]);
        return false;
    }

    $pdo->prepare('INSERT INTO favoris_produits (id_user, id_produit, date_ajout) VALUES (?, ?, ?)')
        ->execute([$userId, $productId, date('Y-m-d H:i:s')]);
    return true;
}

function favorite_ids_for_user(int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id_produit FROM favoris_produits WHERE id_user = ? ORDER BY date_ajout DESC');
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (PDOException $e) {
        error_log('Favorite::idsForUser error: ' . $e->getMessage());
        return [];
    }
}

function favorite_products_for_user(int $userId): array
{
    if ($userId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $sql = product_base_select_sql() . "
                JOIN favoris_produits fp ON fp.id_produit = p.id_produit
                WHERE fp.id_user = ?
                  AND p.statut = 'valide'
                  AND COALESCE(p.statut_annonce, 'publiee') NOT IN ('archivee', 'brouillon')
                ORDER BY fp.date_ajout DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        return array_map(static fn(array $r): array => product_row_to_entity($r)->toArray(), $stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        error_log('Favorite::productsForUser error: ' . $e->getMessage());
        return [];
    }
}

function favorite_is_favorite(int $userId, int $productId): bool
{
    if ($userId <= 0 || $productId <= 0) {
        return false;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT 1 FROM favoris_produits WHERE id_user = ? AND id_produit = ? LIMIT 1');
        $stmt->execute([$userId, $productId]);
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return false;
    }
}
