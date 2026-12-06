<?php

function seller_profile_rating_summary(int $sellerId): array
{
    if ($sellerId <= 0) {
        return ['avg_rating' => 0.0, 'review_count' => 0];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COALESCE(ROUND(AVG(note), 1), 0) AS avg_rating, COUNT(*) AS review_count FROM avis_vendeurs WHERE id_vendeur = ?');
        $stmt->execute([$sellerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'avg_rating'   => (float)($row['avg_rating'] ?? 0.0),
            'review_count' => (int)($row['review_count'] ?? 0),
        ];
    } catch (PDOException $e) {
        error_log('SellerProfile::ratingSummary error: ' . $e->getMessage());
        return ['avg_rating' => 0.0, 'review_count' => 0];
    }
}

function seller_profile_reviews(int $sellerId): array
{
    if ($sellerId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT av.id_avis, av.id_vendeur, av.id_acheteur, av.id_commande, av.note, av.commentaire, av.date_creation,
                    u.nom AS acheteur_nom, u.photo AS acheteur_photo, c.nom_produit
             FROM avis_vendeurs av
             JOIN utilisateurs u ON u.id_user = av.id_acheteur
             LEFT JOIN commandes_produits c ON c.id_commande = av.id_commande
             WHERE av.id_vendeur = ?
             ORDER BY av.id_avis DESC
             LIMIT 50"
        );
        $stmt->execute([$sellerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('SellerProfile::reviews error: ' . $e->getMessage());
        return [];
    }
}

function seller_profile_find(int $sellerId): ?array
{
    if ($sellerId <= 0) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT u.id_user, u.nom, u.email, u.telephone, u.photo, u.gouvernorat, u.delegation,
                    u.description_vendeur, u.est_verifie, u.date_creation, r.nom_role,
                    e.nom AS nom_exploitation, e.localisation AS exploitation_localisation
             FROM utilisateurs u
             JOIN roles r ON r.id_role = u.id_role
             LEFT JOIN exploitations e ON e.id_agriculteur = u.id_user
             WHERE u.id_user = ?
             LIMIT 1"
        );
        $stmt->execute([$sellerId]);
        $seller = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$seller) {
            return null;
        }

        $activeStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM produits
             WHERE id_agriculteur = ? AND statut = 'valide'
               AND COALESCE(statut_annonce, 'publiee') IN ('publiee', 'reservee')"
        );
        $activeStmt->execute([$sellerId]);

        $completedStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM commandes_produits WHERE id_vendeur = ? AND statut = 'livree'"
        );
        $completedStmt->execute([$sellerId]);

        $rating = seller_profile_rating_summary($sellerId);
        $seller['active_listings_count'] = (int)$activeStmt->fetchColumn();
        $seller['completed_transactions_count'] = (int)$completedStmt->fetchColumn();
        $seller['avg_rating'] = $rating['avg_rating'];
        $seller['review_count'] = $rating['review_count'];
        $seller['est_verifie'] = !empty($seller['est_verifie']) ? 1 : 0;

        return $seller;
    } catch (PDOException $e) {
        error_log('SellerProfile::find error: ' . $e->getMessage());
        return null;
    }
}

function seller_profile_eligible_orders_for_review(int $buyerId, ?int $sellerId = null): array
{
    if ($buyerId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $sql = "SELECT c.id_commande, c.id_produit, c.id_vendeur, c.nom_produit, c.quantite, c.unite, c.prix_total, c.date_creation,
                       u.nom AS vendeur_nom
                FROM commandes_produits c
                JOIN utilisateurs u ON u.id_user = c.id_vendeur
                LEFT JOIN avis_vendeurs av ON av.id_commande = c.id_commande
                WHERE c.id_acheteur = ?
                  AND c.id_vendeur != ?
                  AND c.statut = 'livree'
                  AND av.id_avis IS NULL";
        $params = [$buyerId, $buyerId];
        if ($sellerId !== null && $sellerId > 0) {
            $sql .= ' AND c.id_vendeur = ?';
            $params[] = $sellerId;
        }
        $sql .= ' ORDER BY c.id_commande DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('SellerProfile::eligibleOrders error: ' . $e->getMessage());
        return [];
    }
}

function seller_profile_submit_review(int $buyerId, int $orderId, int $rating, string $comment): int
{
    if ($buyerId <= 0) {
        throw new InvalidArgumentException('Vous devez être connecté pour publier un avis.');
    }
    if ($orderId <= 0) {
        throw new InvalidArgumentException('Commande invalide.');
    }
    if ($rating < 1 || $rating > 5) {
        throw new InvalidArgumentException('La note doit être comprise entre 1 et 5 étoiles.');
    }

    $cleanComment = trim($comment);
    if (strlen($cleanComment) > 1000) {
        throw new InvalidArgumentException('Le commentaire ne doit pas dépasser 1000 caractères.');
    }

    $pdo = Database::connection();
    $orderStmt = $pdo->prepare(
        'SELECT id_commande, id_acheteur, id_vendeur, statut FROM commandes_produits WHERE id_commande = ? LIMIT 1'
    );
    $orderStmt->execute([$orderId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        throw new InvalidArgumentException('Transaction introuvable.');
    }
    if ((int)$order['id_acheteur'] !== $buyerId) {
        throw new RuntimeException('Seul l’acheteur concerné peut évaluer cette transaction.');
    }
    if ((int)$order['id_vendeur'] === $buyerId) {
        throw new InvalidArgumentException('Vous ne pouvez pas vous évaluer vous-même.');
    }
    if (($order['statut'] ?? '') !== 'livree') {
        throw new InvalidArgumentException('Seules les commandes livrées / finalisées peuvent faire l’objet d’un avis.');
    }

    $dupStmt = $pdo->prepare('SELECT id_avis FROM avis_vendeurs WHERE id_commande = ? LIMIT 1');
    $dupStmt->execute([$orderId]);
    if ($dupStmt->fetchColumn()) {
        throw new InvalidArgumentException('Un avis a déjà été déposé pour cette transaction.');
    }

    $ins = $pdo->prepare(
        'INSERT INTO avis_vendeurs (id_vendeur, id_acheteur, id_commande, note, commentaire, date_creation)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        (int)$order['id_vendeur'],
        $buyerId,
        $orderId,
        $rating,
        $cleanComment,
        date('Y-m-d H:i:s'),
    ]);

    return (int)$pdo->lastInsertId();
}

function seller_profile_verified_sellers(int $limit = 6): array
{
    try {
        $pdo = Database::connection();
        $sql = "SELECT u.id_user, u.nom, u.photo, u.gouvernorat, u.delegation, u.description_vendeur,
                       u.est_verifie, u.date_creation, r.nom_role,
                       (SELECT COUNT(*) FROM produits p WHERE p.id_agriculteur = u.id_user AND p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee','reservee')) AS active_listings_count,
                       (SELECT COUNT(*) FROM commandes_produits c WHERE c.id_vendeur = u.id_user AND c.statut = 'livree') AS completed_transactions_count,
                       COALESCE((SELECT ROUND(AVG(av.note), 1) FROM avis_vendeurs av WHERE av.id_vendeur = u.id_user), 0) AS avg_rating,
                       (SELECT COUNT(*) FROM avis_vendeurs av WHERE av.id_vendeur = u.id_user) AS review_count
                FROM utilisateurs u
                JOIN roles r ON r.id_role = u.id_role
                WHERE u.est_verifie = 1
                ORDER BY active_listings_count DESC, avg_rating DESC, u.id_user ASC
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('SellerProfile::verifiedSellers error: ' . $e->getMessage());
        return [];
    }
}
