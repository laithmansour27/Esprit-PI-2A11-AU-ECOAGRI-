<?php

function comment_for_product(int $id_produit): array
{
    if ($id_produit <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT c.id_commentaire, c.id_produit, c.id_user, c.contenu, c.note, c.date_creation,
                    COALESCE(u.nom, 'Utilisateur') AS auteur, COALESCE(r.nom_role, 'acheteur') AS role_auteur, u.photo AS photo_auteur
             FROM commentaires_produits c
             LEFT JOIN utilisateurs u ON u.id_user = c.id_user
             LEFT JOIN roles r ON r.id_role = u.id_role
             WHERE c.id_produit = ?
             ORDER BY c.id_commentaire DESC
             LIMIT 100"
        );
        $stmt->execute([$id_produit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Comment::forProduct error: ' . $e->getMessage());
        throw $e;
    }
}

function comment_all_grouped(): array
{
    try {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            "SELECT c.id_commentaire, c.id_produit, c.id_user, c.contenu, c.note, c.date_creation,
                    COALESCE(u.nom, 'Utilisateur') AS auteur, COALESCE(r.nom_role, 'acheteur') AS role_auteur, u.photo AS photo_auteur
             FROM commentaires_produits c
             LEFT JOIN utilisateurs u ON u.id_user = c.id_user
             LEFT JOIN roles r ON r.id_role = u.id_role
             ORDER BY c.id_commentaire DESC"
        );
        $grouped = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $grouped[(int)$row['id_produit']][] = $row;
        }
        return $grouped;
    } catch (PDOException $e) {
        error_log('Comment::allGrouped error: ' . $e->getMessage());
        throw $e;
    }
}

function comment_counts(): array
{
    try {
        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT id_produit, COUNT(*) AS total FROM commentaires_produits GROUP BY id_produit');
        $counts = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $counts[(int)$row['id_produit']] = (int)$row['total'];
        }
        return $counts;
    } catch (PDOException $e) {
        error_log('Comment::counts error: ' . $e->getMessage());
        throw $e;
    }
}

function comment_create(array $data): int
{
    $idProduit = (int)($data['id_produit'] ?? 0);
    $idUser = (int)($data['id_user'] ?? 0);
    $contenu = trim((string)($data['contenu'] ?? ''));
    $note = isset($data['note']) && $data['note'] !== '' ? max(1, min(5, (int)$data['note'])) : null;

    if ($idProduit <= 0 || !Product::find($idProduit)) {
        throw new InvalidArgumentException('Identifiant de produit invalide.');
    }
    if ($idUser <= 0) {
        throw new InvalidArgumentException('Vous devez être connecté pour publier un commentaire.');
    }
    if (strlen($contenu) < 2) {
        throw new InvalidArgumentException('Le commentaire doit comporter au moins 2 caractères.');
    }
    if (strlen($contenu) > 1000) {
        throw new InvalidArgumentException('Le commentaire ne doit pas dépasser 1000 caractères.');
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO commentaires_produits (id_produit, id_user, contenu, note, date_creation) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$idProduit, $idUser, $contenu, $note, date('Y-m-d H:i:s')]);
        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('Comment::create error: ' . $e->getMessage());
        throw $e;
    }
}

function comment_delete(int $id_commentaire, int $id_user, string $role): bool
{
    if ($id_commentaire <= 0) {
        return false;
    }

    try {
        $pdo = Database::connection();
        if (BaseModel::isAdmin($role)) {
            $stmt = $pdo->prepare('DELETE FROM commentaires_produits WHERE id_commentaire = ?');
            $stmt->execute([$id_commentaire]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM commentaires_produits WHERE id_commentaire = ? AND id_user = ?');
            $stmt->execute([$id_commentaire, $id_user]);
        }
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('Comment::delete error: ' . $e->getMessage());
        throw $e;
    }
}
