<?php

function negotiation_statuses(): array
{
    return [
        'en_attente' => ['label' => 'En attente', 'badge' => 'badge-reserve', 'icon' => '🟡'],
        'acceptee'   => ['label' => 'Acceptée', 'badge' => 'badge-dispo', 'icon' => '✅'],
        'refusee'    => ['label' => 'Refusée', 'badge' => 'badge-vendu', 'icon' => '✕'],
        'annulee'    => ['label' => 'Annulée', 'badge' => 'badge-vendu', 'icon' => '⚪'],
        'expiree'    => ['label' => 'Expirée', 'badge' => 'badge-vendu', 'icon' => '⌛'],
    ];
}

function negotiation_submit(int $productId, int $buyerId, float $proposedPrice, float $quantity, string $message = ''): int
{
    if ($buyerId <= 0) {
        throw new InvalidArgumentException('Vous devez être connecté pour soumettre une offre.');
    }
    if ($productId <= 0) {
        throw new InvalidArgumentException('Annonce introuvable.');
    }
    if ($proposedPrice <= 0) {
        throw new InvalidArgumentException('Le prix proposé doit être supérieur à 0 DT.');
    }
    if ($quantity <= 0) {
        throw new InvalidArgumentException('La quantité proposée doit être supérieure à 0.');
    }

    $cleanMsg = trim($message);
    if (strlen($cleanMsg) > 1000) {
        throw new InvalidArgumentException('Le message ne doit pas dépasser 1000 caractères.');
    }

    $pdo = Database::connection();
    $stmt = $pdo->prepare(
        "SELECT id_produit, nom, prix, stock, id_agriculteur, statut, statut_annonce, disponibilite, mode_vente
         FROM produits WHERE id_produit = ? LIMIT 1"
    );
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product || ($product['statut'] ?? '') !== 'valide' || ($product['statut_annonce'] ?? 'publiee') !== 'publiee') {
        throw new InvalidArgumentException('Cette annonce n’est pas disponible pour une négociation.');
    }
    if (($product['mode_vente'] ?? '') === 'enchere') {
        throw new InvalidArgumentException('Ce lot est vendu aux enchères : veuillez placer une enchère.');
    }

    $sellerId = (int)$product['id_agriculteur'];
    if ($sellerId === $buyerId) {
        throw new InvalidArgumentException('Vous ne pouvez pas soumettre une offre sur votre propre annonce.');
    }

    if ((float)$product['stock'] > 0 && $quantity > (float)$product['stock']) {
        throw new InvalidArgumentException('La quantité demandée dépasse le stock disponible.');
    }

    $ins = $pdo->prepare(
        "INSERT INTO marketplace_negociations (id_produit, id_acheteur, id_vendeur, prix_propose, quantite, message, statut, date_creation)
         VALUES (?, ?, ?, ?, ?, ?, 'en_attente', ?)"
    );
    $ins->execute([
        $productId,
        $buyerId,
        $sellerId,
        round($proposedPrice, 2),
        round($quantity, 2),
        $cleanMsg !== '' ? $cleanMsg : null,
        date('Y-m-d H:i:s'),
    ]);
    $offerId = (int)$pdo->lastInsertId();

    Notification::notify(
        $sellerId,
        'new_offer',
        'Nouvelle offre reçue',
        "Un acheteur propose " . number_format($proposedPrice, 2, ',', ' ') . " DT/u pour « {$product['nom']} » (qté : {$quantity}).",
        '/module?key=marketplace#offersSection'
    );

    return $offerId;
}

function negotiation_accept(int $offerId, int $sellerId, string $role, array $orderMeta = []): array
{
    if ($offerId <= 0 || $sellerId <= 0) {
        throw new InvalidArgumentException('Offre introuvable.');
    }

    $pdo = Database::connection();
    $pdo->beginTransaction();

    try {
        $lock = $pdo->prepare(
            "SELECT mn.*, p.nom AS nom_produit, p.unite, p.stock, p.statut_annonce, p.disponibilite
             FROM marketplace_negociations mn
             JOIN produits p ON p.id_produit = mn.id_produit
             WHERE mn.id_negociation = ?
             FOR UPDATE"
        );
        $lock->execute([$offerId]);
        $offer = $lock->fetch(PDO::FETCH_ASSOC);

        if (!$offer) {
            throw new InvalidArgumentException('Offre introuvable.');
        }
        if (!BaseModel::isAdmin($role) && (int)$offer['id_vendeur'] !== $sellerId) {
            throw new RuntimeException('Action non autorisée sur cette offre.');
        }
        if (($offer['statut'] ?? '') !== 'en_attente') {
            throw new InvalidArgumentException('Seule une offre en attente peut être acceptée.');
        }

        $productId = (int)$offer['id_produit'];
        if (in_array($offer['statut_annonce'] ?? 'publiee', ['reservee', 'vendue', 'archivee', 'brouillon'], true)) {
            throw new InvalidArgumentException('Ce produit n’est plus disponible (déjà réservé, vendu ou archivé).');
        }

        // Guard strictly against multiple conflicting accepted offers on the same product
        $conflictCheck = $pdo->prepare(
            "SELECT COUNT(*) FROM marketplace_negociations WHERE id_produit = ? AND statut = 'acceptee' AND id_negociation != ? FOR UPDATE"
        );
        $conflictCheck->execute([$productId, $offerId]);
        if ((int)$conflictCheck->fetchColumn() > 0) {
            throw new InvalidArgumentException('Une autre offre a déjà été acceptée pour cette annonce.');
        }

        $now = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE marketplace_negociations SET statut = 'acceptee', date_reponse = ? WHERE id_negociation = ?")
            ->execute([$now, $offerId]);

        // Expire competing pending offers for the same listing and notify those buyers
        $competingStmt = $pdo->prepare(
            "SELECT id_negociation, id_acheteur FROM marketplace_negociations WHERE id_produit = ? AND id_negociation != ? AND statut = 'en_attente' FOR UPDATE"
        );
        $competingStmt->execute([$productId, $offerId]);
        $competing = $competingStmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($competing)) {
            $pdo->prepare(
                "UPDATE marketplace_negociations SET statut = 'expiree', date_reponse = ? WHERE id_produit = ? AND id_negociation != ? AND statut = 'en_attente'"
            )->execute([$now, $productId, $offerId]);
        }

        // Reserve listing/quantity strictly according to transaction rules
        $remainingStock = max(0.0, (float)$offer['stock'] - (float)$offer['quantite']);
        if ($remainingStock <= 0.001) {
            $pdo->prepare("UPDATE produits SET disponibilite = 'reserve', statut_annonce = 'reservee' WHERE id_produit = ?")
                ->execute([$productId]);
        } else {
            $pdo->prepare("UPDATE produits SET stock = ?, disponibilite = 'reserve', statut_annonce = 'reservee' WHERE id_produit = ?")
                ->execute([$remainingStock, $productId]);
        }

        // Create transaction order with agreed price (Cash on Delivery)
        $buyer = User::find((int)$offer['id_acheteur']);
        $buyerPhone = trim((string)($orderMeta['telephone'] ?? ($buyer['telephone'] ?? '+216 98 000 000')));
        $agreedPrice = (float)$offer['prix_propose'];
        $qty = (float)$offer['quantite'];
        $total = round($agreedPrice * $qty, 2);

        $insOrder = $pdo->prepare(
            "INSERT INTO commandes_produits (
                id_produit, id_acheteur, id_vendeur, nom_produit, quantite, unite, prix_unitaire, prix_total,
                telephone, message, mode_retrait, mode_paiement, source_transaction, id_reference_source, statut, date_creation
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'retrait_ferme', 'paiement_livraison', 'negociation', ?, 'confirmee', ?)"
        );
        $insOrder->execute([
            $productId,
            (int)$offer['id_acheteur'],
            (int)$offer['id_vendeur'],
            $offer['nom_produit'],
            $qty,
            $offer['unite'] ?: 'kg',
            $agreedPrice,
            $total,
            $buyerPhone,
            'Offre #' . $offerId . ' acceptée par le vendeur : ' . ($offer['message'] ?? ''),
            $offerId,
            $now,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO commandes_historique (id_commande, statut, note, id_acteur, date_evenement) VALUES (?, ?, ?, ?, ?)')
            ->execute([$orderId, 'confirmee', 'Commande créée après acceptation de l’offre négociée #' . $offerId, $sellerId, $now]);

        $pdo->commit();

        Notification::notify(
            (int)$offer['id_acheteur'],
            'offer_accepted',
            'Offre acceptée !',
            "Votre offre de " . number_format($agreedPrice, 2, ',', ' ') . " DT/u sur « {$offer['nom_produit']} » a été acceptée. Commande #{$orderId} prête.",
            '/module?key=marketplace#ordersSection'
        );

        foreach ($competing as $c) {
            Notification::notify(
                (int)$c['id_acheteur'],
                'offer_rejected',
                'Offre non retenue',
                "L'annonce « {$offer['nom_produit']} » a été réservée suite à une autre négociation.",
                '/marketplace/produit?id=' . $productId
            );
        }

        return ['offer_id' => $offerId, 'order_id' => $orderId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function negotiation_reject(int $offerId, int $sellerId, string $role): bool
{
    if ($offerId <= 0 || $sellerId <= 0) {
        return false;
    }

    $pdo = Database::connection();
    $stmt = $pdo->prepare(
        "SELECT mn.*, p.nom AS nom_produit FROM marketplace_negociations mn JOIN produits p ON p.id_produit = mn.id_produit WHERE mn.id_negociation = ? LIMIT 1"
    );
    $stmt->execute([$offerId]);
    $offer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$offer || (!BaseModel::isAdmin($role) && (int)$offer['id_vendeur'] !== $sellerId) || ($offer['statut'] ?? '') !== 'en_attente') {
        return false;
    }

    $upd = $pdo->prepare("UPDATE marketplace_negociations SET statut = 'refusee', date_reponse = ? WHERE id_negociation = ? AND statut = 'en_attente'");
    $upd->execute([date('Y-m-d H:i:s'), $offerId]);
    $ok = $upd->rowCount() > 0;

    if ($ok) {
        Notification::notify(
            (int)$offer['id_acheteur'],
            'offer_rejected',
            'Offre refusée',
            "Votre proposition sur « {$offer['nom_produit']} » n’a pas été retenue par le vendeur.",
            '/marketplace/produit?id=' . (int)$offer['id_produit']
        );
    }

    return $ok;
}

function negotiation_cancel(int $offerId, int $buyerId): bool
{
    if ($offerId <= 0 || $buyerId <= 0) {
        return false;
    }

    $pdo = Database::connection();
    $upd = $pdo->prepare(
        "UPDATE marketplace_negociations SET statut = 'annulee', date_reponse = ? WHERE id_negociation = ? AND id_acheteur = ? AND statut = 'en_attente'"
    );
    $upd->execute([date('Y-m-d H:i:s'), $offerId, $buyerId]);
    return $upd->rowCount() > 0;
}

function negotiation_for_user(int $userId, string $role): array
{
    if ($userId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $sql = "SELECT mn.*, p.nom AS nom_produit, p.prix AS prix_annonce, p.unite, p.image,
                       ua.nom AS acheteur_nom, ua.telephone AS acheteur_tel, ua.gouvernorat AS acheteur_gouvernorat, ua.photo AS acheteur_photo,
                       uv.nom AS vendeur_nom, uv.telephone AS vendeur_tel
                FROM marketplace_negociations mn
                JOIN produits p ON p.id_produit = mn.id_produit
                LEFT JOIN utilisateurs ua ON ua.id_user = mn.id_acheteur
                LEFT JOIN utilisateurs uv ON uv.id_user = mn.id_vendeur";
        if (BaseModel::isAdmin($role)) {
            $sql .= ' ORDER BY mn.id_negociation DESC LIMIT 100';
            $stmt = $pdo->query($sql);
        } else {
            $sql .= ' WHERE mn.id_acheteur = ? OR mn.id_vendeur = ? ORDER BY mn.id_negociation DESC LIMIT 100';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $userId]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Negotiation::forUser error: ' . $e->getMessage());
        return [];
    }
}

function negotiation_for_product_by_buyer(int $productId, int $buyerId): array
{
    if ($productId <= 0 || $buyerId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM marketplace_negociations WHERE id_produit = ? AND id_acheteur = ? ORDER BY id_negociation DESC'
        );
        $stmt->execute([$productId, $buyerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}
