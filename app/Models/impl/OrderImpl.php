<?php

function order_statuses(): array
{
    return [
        'en_attente' => [
            'label' => 'En attente de confirmation',
            'badge' => 'badge-reserve',
            'icon'  => '🟡',
            'desc'  => 'Demande transmise au vendeur, en attente de confirmation.',
        ],
        'confirmee' => [
            'label' => 'Confirmée',
            'badge' => 'badge-dispo',
            'icon'  => '🟢',
            'desc'  => 'Commande confirmée. Paiement à la livraison ou lors du retrait.',
        ],
        'en_preparation' => [
            'label' => 'En préparation',
            'badge' => 'badge-reserve',
            'icon'  => '📦',
            'desc'  => 'Le lot est en cours de préparation et de conditionnement.',
        ],
        'prete_retrait' => [
            'label' => 'Prête pour retrait',
            'badge' => 'badge-dispo',
            'icon'  => '🚜',
            'desc'  => 'Commande prête au point de retrait convenu avec le producteur.',
        ],
        'expediee' => [
            'label' => 'Expédiée / En livraison',
            'badge' => 'badge-dispo',
            'icon'  => '🚚',
            'desc'  => 'Commande en cours d’acheminement vers le lieu de livraison.',
        ],
        'livree' => [
            'label' => 'Livrée / Terminée',
            'badge' => 'badge-dispo',
            'icon'  => '✅',
            'desc'  => 'Transaction finalisée avec succès.',
        ],
        'annulee' => [
            'label' => 'Annulée',
            'badge' => 'badge-vendu',
            'icon'  => '⚪',
            'desc'  => 'Commande annulée ou lot indisponible.',
        ],
    ];
}

function order_record_history(PDO $pdo, int $orderId, string $status, string $note, ?int $actorId = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO commandes_historique (id_commande, statut, note, id_acteur, date_evenement) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$orderId, $status, substr($note, 0, 255), $actorId, date('Y-m-d H:i:s')]);
}

function order_find(int $orderId): ?array
{
    if ($orderId <= 0) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT c.*, COALESCE(c.prix_total, ROUND(c.quantite * c.prix_unitaire, 2)) AS total_estime,
                    ua.nom AS acheteur_nom, uv.nom AS vendeur_nom
             FROM commandes_produits c
             LEFT JOIN utilisateurs ua ON ua.id_user = c.id_acheteur
             LEFT JOIN utilisateurs uv ON uv.id_user = c.id_vendeur
             WHERE c.id_commande = ?
             LIMIT 1"
        );
        $stmt->execute([$orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    } catch (PDOException $e) {
        error_log('Order::find error: ' . $e->getMessage());
        return null;
    }
}

function order_create(array $data): int
{
    $idProduit = (int)($data['id_produit'] ?? 0);
    $idAcheteur = (int)($data['id_acheteur'] ?? 0);
    $quantite = (float)($data['quantite'] ?? 1);
    $telephone = trim((string)($data['telephone'] ?? ''));
    $message = trim((string)($data['message'] ?? ''));
    $modeRetraitCandidate = (string)($data['mode_retrait'] ?? 'retrait_ferme');
    $modeRetrait = in_array($modeRetraitCandidate, ['retrait_ferme', 'livraison'], true)
        ? $modeRetraitCandidate
        : 'retrait_ferme';
    $adresseLivraison = trim((string)($data['adresse_livraison'] ?? ''));

    if ($idProduit <= 0) {
        throw new InvalidArgumentException('Produit introuvable.');
    }
    if ($idAcheteur <= 0) {
        throw new InvalidArgumentException('Vous devez être connecté pour commander un produit.');
    }
    if ($quantite <= 0) {
        throw new InvalidArgumentException('La quantité commandée doit être supérieure à 0.');
    }
    if (strlen($telephone) < 8) {
        throw new InvalidArgumentException('Veuillez renseigner un numéro de téléphone de contact valide.');
    }

    $product = Product::find($idProduit);
    if (!$product || ($product['Statut'] ?? $product['statut'] ?? '') !== 'valide') {
        throw new InvalidArgumentException('Ce produit est introuvable ou indisponible.');
    }
    if (in_array($product['statut_annonce'] ?? 'publiee', ['brouillon', 'archivee', 'vendue'], true)) {
        throw new InvalidArgumentException('Cette annonce n’accepte plus de commandes.');
    }
    $idVendeur = (int)($product['id_agriculteur'] ?? 0);
    if (($product['mode_vente'] ?? 'prix_fixe') === 'enchere') {
        throw new InvalidArgumentException('Ce lot est en cours d’enchère : veuillez utiliser l’interface d’enchères.');
    }

    $minOrder = max(0.01, (float)($product['quantite_min'] ?? 0.01));
    if (($product['quantite_min'] ?? 0) > 1 && $quantite < $minOrder) {
        throw new InvalidArgumentException('La quantité minimale de commande pour ce produit est de ' . $minOrder . ' ' . ($product['unite'] ?? 'unités') . '.');
    }
    $stock = (float)($product['stock'] ?? 0);
    if ($stock > 0 && $quantite > $stock) {
        throw new InvalidArgumentException('La quantité demandée dépasse le stock disponible (' . $stock . ').');
    }

    if ($modeRetrait === 'livraison' && $adresseLivraison === '') {
        throw new InvalidArgumentException('Veuillez indiquer l’adresse ou la délégation de livraison.');
    }

    $nomProduit = $product['Produit'] ?? $product['nom'] ?? 'Produit agricole';
    $unite = $product['Unité'] ?? $product['unite'] ?? 'kg';
    $prix = (float)($product['Prix (DT)'] ?? $product['prix'] ?? 0);
    $prixTotal = round($prix * $quantite, 2);

    try {
        $pdo = Database::connection();
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare(
            "INSERT INTO commandes_produits (
                id_produit, id_acheteur, id_vendeur, nom_produit, quantite, unite, prix_unitaire, prix_total,
                telephone, message, mode_retrait, adresse_livraison, mode_paiement, source_transaction, statut, date_creation
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'paiement_livraison', 'prix_fixe', 'en_attente', ?)"
        );
        $stmt->execute([
            $idProduit,
            $idAcheteur,
            $idVendeur,
            $nomProduit,
            $quantite,
            $unite,
            $prix,
            $prixTotal,
            $telephone,
            $message !== '' ? $message : null,
            $modeRetrait,
            $adresseLivraison !== '' ? $adresseLivraison : null,
            $now,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        order_record_history($pdo, $orderId, 'en_attente', 'Commande créée — Paiement à la livraison', $idAcheteur);

        Notification::notify(
            $idVendeur,
            'order_status_changed',
            'Nouvelle commande reçue',
            "Nouvelle demande (#{$orderId}) de {$quantite} {$unite} pour « {$nomProduit} » (" . number_format($prixTotal, 2, ',', ' ') . " DT).",
            '/module?key=marketplace#ordersSection'
        );

        return $orderId;
    } catch (PDOException $e) {
        error_log('Order::create error: ' . $e->getMessage());
        throw $e;
    }
}

function order_for_user(int $idUser, string $role): array
{
    try {
        $pdo = Database::connection();
        $sql = 'SELECT c.*, COALESCE(c.prix_total, ROUND(c.quantite * c.prix_unitaire, 2)) AS total_estime,
                       ua.nom AS acheteur_nom, ua.telephone AS acheteur_telephone,
                       uv.nom AS vendeur_nom, uv.telephone AS vendeur_telephone,
                       (SELECT COUNT(*) FROM avis_vendeurs av WHERE av.id_commande = c.id_commande) AS has_review
                FROM commandes_produits c
                LEFT JOIN utilisateurs ua ON ua.id_user = c.id_acheteur
                LEFT JOIN utilisateurs uv ON uv.id_user = c.id_vendeur';

        if (BaseModel::isAdmin($role)) {
            $sql .= ' ORDER BY c.id_commande DESC LIMIT 100';
            $stmt = $pdo->query($sql);
        } else {
            $sql .= ' WHERE c.id_acheteur = ? OR c.id_vendeur = ? ORDER BY c.id_commande DESC LIMIT 100';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$idUser, $idUser]);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Order::forUser error: ' . $e->getMessage());
        throw $e;
    }
}

function order_update_status(int $id_commande, string $status, int $id_user, string $role): bool
{
    $allowedStatuses = array_keys(order_statuses());
    if ($id_commande <= 0 || !in_array($status, $allowedStatuses, true)) {
        return false;
    }

    try {
        $pdo = Database::connection();
        $existing = order_find($id_commande);
        if (!$existing) {
            return false;
        }

        $isAdmin = BaseModel::isAdmin($role);
        $isSeller = (int)$existing['id_vendeur'] === $id_user;
        $isBuyer = (int)$existing['id_acheteur'] === $id_user;

        if (!$isAdmin && !$isSeller && !($isBuyer && $status === 'annulee' && ($existing['statut'] ?? '') === 'en_attente')) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare('UPDATE commandes_produits SET statut = ?, date_mise_a_jour = ? WHERE id_commande = ?');
        $stmt->execute([$status, $now, $id_commande]);
        if ($stmt->rowCount() === 0 && ($existing['statut'] ?? '') !== $status) {
            return false;
        }

        $statusLabels = order_statuses();
        $label = $statusLabels[$status]['label'] ?? $status;
        order_record_history($pdo, $id_commande, $status, "Statut mis à jour : {$label}", $id_user);

        if ($status === 'livree') {
            $pdo->prepare("UPDATE produits SET disponibilite = 'vendu', statut_annonce = 'vendue' WHERE id_produit = ? AND stock <= ?")
                ->execute([(int)$existing['id_produit'], (float)$existing['quantite']]);
        }

        $notifTarget = ($id_user === (int)$existing['id_acheteur']) ? (int)$existing['id_vendeur'] : (int)$existing['id_acheteur'];
        $notifType = $status === 'confirmee' ? 'order_confirmed' : 'order_status_changed';
        Notification::notify(
            $notifTarget,
            $notifType,
            $status === 'confirmee' ? "Commande #{$id_commande} confirmée" : "Mise à jour commande #{$id_commande}",
            "La commande #{$id_commande} (« {$existing['nom_produit']} ») est désormais : {$label}.",
            '/module?key=marketplace#ordersSection'
        );

        return true;
    } catch (PDOException $e) {
        error_log('Order::updateStatus error: ' . $e->getMessage());
        throw $e;
    }
}

function order_history(int $orderId): array
{
    if ($orderId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT ch.*, COALESCE(u.nom, 'Système') AS acteur_nom
             FROM commandes_historique ch
             LEFT JOIN utilisateurs u ON u.id_user = ch.id_acteur
             WHERE ch.id_commande = ?
             ORDER BY ch.id_hist ASC"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

function order_histories_grouped(array $orderIds): array
{
    $ids = array_values(array_filter(array_map('intval', $orderIds), static fn(int $id): bool => $id > 0));
    if (empty($ids)) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT ch.*, COALESCE(u.nom, 'Système') AS acteur_nom
             FROM commandes_historique ch
             LEFT JOIN utilisateurs u ON u.id_user = ch.id_acteur
             WHERE ch.id_commande IN ({$placeholders})
             ORDER BY ch.id_hist ASC"
        );
        $stmt->execute($ids);
        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grouped[(int)$row['id_commande']][] = $row;
        }
        return $grouped;
    } catch (PDOException $e) {
        return [];
    }
}
