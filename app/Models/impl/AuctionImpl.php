<?php

function auction_statuses(): array
{
    return [
        'programmee' => ['label' => 'Programmée', 'badge' => 'badge-reserve', 'icon' => '🗓️'],
        'active'     => ['label' => 'Enchère en cours', 'badge' => 'badge-dispo', 'icon' => '🔨'],
        'terminee'   => ['label' => 'Clôturée', 'badge' => 'badge-vendu', 'icon' => '🏁'],
        'annulee'    => ['label' => 'Annulée', 'badge' => 'badge-vendu', 'icon' => '✕'],
    ];
}

function auction_sync_statuses(): void
{
    try {
        $pdo = Database::connection();
        $now = date('Y-m-d H:i:s');

        // Activate scheduled auctions whose start time has passed and end time is still ahead
        $actStmt = $pdo->prepare(
            "UPDATE encheres SET statut = 'active'
             WHERE statut = 'programmee' AND date_debut <= ? AND date_fin > ?"
        );
        $actStmt->execute([$now, $now]);

        // Close any active/scheduled auction whose server end time has passed
        $dueStmt = $pdo->prepare(
            "SELECT e.id_enchere, e.id_produit, p.nom AS nom_produit, p.id_agriculteur
             FROM encheres e
             JOIN produits p ON p.id_produit = e.id_produit
             WHERE e.statut IN ('programmee', 'active') AND e.date_fin <= ?"
        );
        $dueStmt->execute([$now]);
        $dueAuctions = $dueStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($dueAuctions as $due) {
            $encId = (int)$due['id_enchere'];
            $prodId = (int)$due['id_produit'];
            $sellerId = (int)$due['id_agriculteur'];

            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare('SELECT * FROM encheres WHERE id_enchere = ? FOR UPDATE');
                $lock->execute([$encId]);
                $locked = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$locked || !in_array($locked['statut'], ['programmee', 'active'], true) || $locked['date_fin'] > $now) {
                    $pdo->rollBack();
                    continue;
                }

                $topStmt = $pdo->prepare(
                    'SELECT id_acheteur, montant FROM encheres_offres WHERE id_enchere = ? ORDER BY montant DESC, id_offre_enchere ASC LIMIT 1'
                );
                $topStmt->execute([$encId]);
                $topBid = $topStmt->fetch(PDO::FETCH_ASSOC);

                $winnerId = $topBid ? (int)$topBid['id_acheteur'] : null;
                $finalPrice = $topBid ? (float)$topBid['montant'] : (float)$locked['prix_actuel'];

                $upd = $pdo->prepare(
                    "UPDATE encheres SET statut = 'terminee', id_gagnant = ?, prix_actuel = ? WHERE id_enchere = ?"
                );
                $upd->execute([$winnerId, $finalPrice, $encId]);
                $pdo->commit();

                $link = '/marketplace/produit?id=' . $prodId;
                if ($winnerId) {
                    Notification::notify(
                        $sellerId,
                        'auction_ended',
                        'Enchère clôturée avec adjudicataire',
                        "Votre enchère sur « {$due['nom_produit']} » s'est terminée à {$finalPrice} DT. Confirmez la transaction avec l'acheteur.",
                        '/module?key=marketplace#auctionsSection'
                    );
                    Notification::notify(
                        $winnerId,
                        'auction_ended',
                        'Vous avez remporté l’enchère !',
                        "Félicitations ! Votre offre de {$finalPrice} DT sur « {$due['nom_produit']} » est gagnante. Confirmez le retrait ou la livraison.",
                        $link
                    );
                } else {
                    Notification::notify(
                        $sellerId,
                        'auction_ended',
                        'Enchère clôturée sans offre',
                        "Votre enchère sur « {$due['nom_produit']} » est arrivée à échéance sans mise.",
                        '/module?key=marketplace#auctionsSection'
                    );
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Auction close error: ' . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        error_log('Auction::syncStatuses error: ' . $e->getMessage());
    }
}

function auction_create_or_update(int $productId, float $startPrice, float $minStep, string $startAt, string $endAt): int
{
    if ($productId <= 0) {
        throw new InvalidArgumentException('Produit introuvable pour l’enchère.');
    }
    if ($startPrice <= 0) {
        throw new InvalidArgumentException('Le prix de départ doit être supérieur à 0 DT.');
    }
    if ($minStep <= 0) {
        $minStep = 1.00;
    }

    $startTs = strtotime($startAt);
    $endTs = strtotime($endAt);
    if ($startTs === false || $endTs === false || $endTs <= $startTs) {
        throw new InvalidArgumentException('Les dates de début et de fin de l’enchère sont invalides (fin après début requis).');
    }

    $nowTs = time();
    $startFormatted = date('Y-m-d H:i:s', $startTs);
    $endFormatted = date('Y-m-d H:i:s', $endTs);
    $statut = ($startTs > $nowTs) ? 'programmee' : (($endTs <= $nowTs) ? 'terminee' : 'active');

    $pdo = Database::connection();
    $existing = $pdo->prepare('SELECT id_enchere, prix_actuel FROM encheres WHERE id_produit = ? LIMIT 1');
    $existing->execute([$productId]);
    $row = $existing->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $bidCountStmt = $pdo->prepare('SELECT COUNT(*) FROM encheres_offres WHERE id_enchere = ?');
        $bidCountStmt->execute([(int)$row['id_enchere']]);
        $hasBids = (int)$bidCountStmt->fetchColumn() > 0;

        $newCurrent = $hasBids ? (float)$row['prix_actuel'] : $startPrice;
        $upd = $pdo->prepare(
            'UPDATE encheres SET prix_depart = ?, pas_minimum = ?, prix_actuel = ?, date_debut = ?, date_fin = ?, statut = ? WHERE id_enchere = ?'
        );
        $upd->execute([$startPrice, $minStep, $newCurrent, $startFormatted, $endFormatted, $statut, (int)$row['id_enchere']]);
        return (int)$row['id_enchere'];
    }

    $ins = $pdo->prepare(
        'INSERT INTO encheres (id_produit, prix_depart, pas_minimum, prix_actuel, date_debut, date_fin, statut)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$productId, $startPrice, $minStep, $startPrice, $startFormatted, $endFormatted, $statut]);
    return (int)$pdo->lastInsertId();
}

function auction_for_product(int $productId): ?array
{
    if ($productId <= 0) {
        return null;
    }

    auction_sync_statuses();

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT e.*,
                    u.nom AS gagnant_nom,
                    (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = e.id_enchere) AS nb_offres
             FROM encheres e
             LEFT JOIN utilisateurs u ON u.id_user = e.id_gagnant
             WHERE e.id_produit = ?
             LIMIT 1"
        );
        $stmt->execute([$productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $nbOffres = (int)$row['nb_offres'];
        $current = (float)$row['prix_actuel'];
        $start = (float)$row['prix_depart'];
        $step = (float)$row['pas_minimum'];
        $row['min_next_bid'] = $nbOffres === 0 ? max($start, $current) : round($current + $step, 2);
        $row['server_now'] = date('Y-m-d H:i:s');
        return $row;
    } catch (PDOException $e) {
        error_log('Auction::forProduct error: ' . $e->getMessage());
        return null;
    }
}

function auction_bids_for_product(int $productId): array
{
    if ($productId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT eo.id_offre_enchere, eo.id_enchere, eo.id_produit, eo.id_acheteur, eo.montant, eo.date_enchere,
                    COALESCE(u.nom, 'Membre ECOAGRI') AS acheteur_nom, u.gouvernorat AS acheteur_gouvernorat
             FROM encheres_offres eo
             LEFT JOIN utilisateurs u ON u.id_user = eo.id_acheteur
             WHERE eo.id_produit = ?
             ORDER BY eo.montant DESC, eo.id_offre_enchere DESC
             LIMIT 50"
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Auction::bidsForProduct error: ' . $e->getMessage());
        return [];
    }
}

function auction_place_bid(int $productId, int $bidderId, float $amount): array
{
    if ($bidderId <= 0) {
        throw new InvalidArgumentException('Vous devez être connecté pour placer une enchère.');
    }
    if ($productId <= 0) {
        throw new InvalidArgumentException('Annonce introuvable.');
    }
    if ($amount <= 0) {
        throw new InvalidArgumentException('Le montant de votre enchère doit être supérieur à 0 DT.');
    }

    auction_sync_statuses();
    $pdo = Database::connection();
    $now = date('Y-m-d H:i:s');

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare(
            "SELECT e.*, p.nom AS nom_produit, p.id_agriculteur, p.statut AS prod_statut, p.statut_annonce, p.mode_vente, p.unite
             FROM encheres e
             JOIN produits p ON p.id_produit = e.id_produit
             WHERE e.id_produit = ?
             FOR UPDATE"
        );
        $lock->execute([$productId]);
        $auction = $lock->fetch(PDO::FETCH_ASSOC);

        if (!$auction) {
            throw new InvalidArgumentException('Aucune enchère active n’est associée à cette annonce.');
        }
        if (($auction['prod_statut'] ?? '') !== 'valide' || ($auction['statut_annonce'] ?? 'publiee') !== 'publiee' || ($auction['mode_vente'] ?? '') !== 'enchere') {
            throw new InvalidArgumentException('Cette annonce n’est actuellement pas ouverte aux enchères.');
        }

        $sellerId = (int)$auction['id_agriculteur'];
        if ($sellerId === $bidderId) {
            throw new InvalidArgumentException('Vous ne pouvez pas enchérir sur votre propre annonce.');
        }

        if (($auction['statut'] ?? '') === 'programmee' || $now < $auction['date_debut']) {
            throw new InvalidArgumentException('Cette enchère n’a pas encore démarré (ouverture prévue le ' . $auction['date_debut'] . ').');
        }
        if (($auction['statut'] ?? '') !== 'active' || $now >= $auction['date_fin']) {
            throw new InvalidArgumentException('Cette enchère est clôturée et n’accepte plus de nouvelles offres.');
        }

        $encId = (int)$auction['id_enchere'];
        $topStmt = $pdo->prepare(
            'SELECT id_acheteur, montant FROM encheres_offres WHERE id_enchere = ? ORDER BY montant DESC, id_offre_enchere ASC LIMIT 1 FOR UPDATE'
        );
        $topStmt->execute([$encId]);
        $topBid = $topStmt->fetch(PDO::FETCH_ASSOC);

        $currentPrice = (float)$auction['prix_actuel'];
        $step = max(0.01, (float)$auction['pas_minimum']);
        $startPrice = (float)$auction['prix_depart'];

        if (!$topBid) {
            $minAllowed = max($startPrice, $currentPrice);
            if ($amount < $minAllowed) {
                throw new InvalidArgumentException('Votre première offre doit être d’au moins ' . number_format($minAllowed, 2, ',', ' ') . ' DT.');
            }
        } else {
            $highestVal = (float)$topBid['montant'];
            $minAllowed = round($highestVal + $step, 2);
            if ($amount <= $highestVal || $amount < $minAllowed) {
                throw new InvalidArgumentException('Votre enchère doit être au moins égale à ' . number_format($minAllowed, 2, ',', ' ') . ' DT (offre actuelle : ' . number_format($highestVal, 2, ',', ' ') . ' DT).');
            }
        }

        $ins = $pdo->prepare(
            'INSERT INTO encheres_offres (id_enchere, id_produit, id_acheteur, montant, date_enchere) VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$encId, $productId, $bidderId, round($amount, 2), $now]);
        $bidId = (int)$pdo->lastInsertId();

        $upd = $pdo->prepare('UPDATE encheres SET prix_actuel = ?, id_gagnant = ? WHERE id_enchere = ?');
        $upd->execute([round($amount, 2), $bidderId, $encId]);

        $pdo->commit();

        $prodLink = '/marketplace/produit?id=' . $productId;
        Notification::notify(
            $sellerId,
            'new_bid',
            'Nouvelle enchère reçue',
            "Une mise de " . number_format($amount, 2, ',', ' ') . " DT vient d'être placée sur « {$auction['nom_produit']} ».",
            $prodLink
        );

        if ($topBid && (int)$topBid['id_acheteur'] !== $bidderId) {
            Notification::notify(
                (int)$topBid['id_acheteur'],
                'outbid',
                'Vous avez été surenchéri',
                "Votre offre sur « {$auction['nom_produit']} » a été dépassée (" . number_format($amount, 2, ',', ' ') . " DT).",
                $prodLink
            );
        }

        return [
            'bid_id'       => $bidId,
            'amount'       => round($amount, 2),
            'min_next_bid' => round($amount + $step, 2),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function auction_list_for_user(int $userId, string $role): array
{
    if ($userId <= 0) {
        return [];
    }

    auction_sync_statuses();

    try {
        $pdo = Database::connection();
        $sql = "SELECT e.*, p.nom AS nom_produit, p.unite, p.stock, p.id_agriculteur, p.statut_annonce, p.image,
                       uv.nom AS vendeur_nom, ug.nom AS gagnant_nom,
                       (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = e.id_enchere) AS nb_offres,
                       (SELECT MAX(eo2.montant) FROM encheres_offres eo2 WHERE eo2.id_enchere = e.id_enchere AND eo2.id_acheteur = ?) AS ma_meilleure_offre
                FROM encheres e
                JOIN produits p ON p.id_produit = e.id_produit
                LEFT JOIN utilisateurs uv ON uv.id_user = p.id_agriculteur
                LEFT JOIN utilisateurs ug ON ug.id_user = e.id_gagnant";

        if (BaseModel::isAdmin($role)) {
            $sql .= ' ORDER BY e.date_fin DESC LIMIT 100';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId]);
        } else {
            $sql .= ' WHERE p.id_agriculteur = ?
                         OR e.id_gagnant = ?
                         OR EXISTS (SELECT 1 FROM encheres_offres eo3 WHERE eo3.id_enchere = e.id_enchere AND eo3.id_acheteur = ?)
                      ORDER BY e.date_fin DESC LIMIT 100';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $userId, $userId, $userId]);
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Auction::listForUser error: ' . $e->getMessage());
        return [];
    }
}

function auction_confirm_purchase(int $auctionId, int $userId, string $role, array $deliveryData = []): int
{
    if ($auctionId <= 0 || $userId <= 0) {
        throw new InvalidArgumentException('Paramètres invalides pour confirmer l’enchère.');
    }

    auction_sync_statuses();
    $pdo = Database::connection();

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare(
            "SELECT e.*, p.nom AS nom_produit, p.stock, p.unite, p.id_agriculteur
             FROM encheres e
             JOIN produits p ON p.id_produit = e.id_produit
             WHERE e.id_enchere = ?
             FOR UPDATE"
        );
        $lock->execute([$auctionId]);
        $auc = $lock->fetch(PDO::FETCH_ASSOC);

        if (!$auc) {
            throw new InvalidArgumentException('Enchère introuvable.');
        }
        if (($auc['statut'] ?? '') !== 'terminee') {
            throw new InvalidArgumentException('La transaction ne peut être confirmée qu’après la clôture de l’enchère.');
        }
        $winnerId = (int)($auc['id_gagnant'] ?? 0);
        $sellerId = (int)($auc['id_agriculteur'] ?? 0);
        if ($winnerId <= 0) {
            throw new InvalidArgumentException('Aucun gagnant identifié pour cette enchère.');
        }
        if (!empty($auc['achat_confirme'])) {
            throw new InvalidArgumentException('L’achat issu de cette enchère a déjà été confirmé.');
        }
        if (!BaseModel::isAdmin($role) && $userId !== $sellerId && $userId !== $winnerId) {
            throw new RuntimeException('Action non autorisée pour cette enchère.');
        }

        $winner = User::find($winnerId);
        $phone = trim((string)($deliveryData['telephone'] ?? ($winner['telephone'] ?? '+216 98 000 000')));
        $modeRetraitCandidate = (string)($deliveryData['mode_retrait'] ?? 'retrait_ferme');
        $modeRetrait = in_array($modeRetraitCandidate, ['retrait_ferme', 'livraison'], true)
            ? $modeRetraitCandidate
            : 'retrait_ferme';
        $adresse = trim((string)($deliveryData['adresse_livraison'] ?? ''));
        $qty = max(1.0, (float)($auc['stock'] ?: 1.0));
        $unitPrice = (float)$auc['prix_actuel'];
        $total = round($unitPrice * $qty, 2);

        $insOrder = $pdo->prepare(
            "INSERT INTO commandes_produits (
                id_produit, id_acheteur, id_vendeur, nom_produit, quantite, unite, prix_unitaire, prix_total,
                telephone, message, mode_retrait, adresse_livraison, mode_paiement, source_transaction, id_reference_source, statut, date_creation
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'paiement_livraison', 'enchere', ?, 'confirmee', ?)"
        );
        $now = date('Y-m-d H:i:s');
        $insOrder->execute([
            (int)$auc['id_produit'],
            $winnerId,
            $sellerId,
            $auc['nom_produit'],
            $qty,
            $auc['unite'] ?: 'lot',
            $unitPrice,
            $total,
            $phone,
            'Commande générée suite à l’adjudication de l’enchère #' . $auctionId,
            $modeRetrait,
            $adresse !== '' ? $adresse : null,
            $auctionId,
            $now,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO commandes_historique (id_commande, statut, note, id_acteur, date_evenement) VALUES (?, ?, ?, ?, ?)')
            ->execute([$orderId, 'confirmee', 'Adjudication confirmée (paiement à la livraison)', $userId, $now]);

        $pdo->prepare('UPDATE encheres SET achat_confirme = 1 WHERE id_enchere = ?')->execute([$auctionId]);
        $pdo->prepare("UPDATE produits SET disponibilite = 'reserve', statut_annonce = 'reservee' WHERE id_produit = ?")
            ->execute([(int)$auc['id_produit']]);

        $pdo->commit();

        Notification::notify(
            $winnerId,
            'order_confirmed',
            'Commande d’enchère confirmée',
            "La commande #{$orderId} pour « {$auc['nom_produit']} » est confirmée (Paiement à la livraison).",
            '/module?key=marketplace#ordersSection'
        );
        Notification::notify(
            $sellerId,
            'order_confirmed',
            'Vente d’enchère confirmée',
            "La commande #{$orderId} suite à votre enchère sur « {$auc['nom_produit']} » a été enregistrée.",
            '/module?key=marketplace#ordersSection'
        );

        return $orderId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function auction_cancel(int $auctionId, int $userId, string $role): bool
{
    if ($auctionId <= 0) {
        return false;
    }

    $pdo = Database::connection();
    $stmt = $pdo->prepare(
        "SELECT e.id_enchere, p.id_agriculteur,
                (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = e.id_enchere) AS nb_offres
         FROM encheres e
         JOIN produits p ON p.id_produit = e.id_produit
         WHERE e.id_enchere = ? LIMIT 1"
    );
    $stmt->execute([$auctionId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || (!BaseModel::isAdmin($role) && (int)$row['id_agriculteur'] !== $userId)) {
        return false;
    }
    if ((int)$row['nb_offres'] > 0 && !BaseModel::isAdmin($role)) {
        throw new InvalidArgumentException('Impossible d’annuler une enchère qui comporte déjà des offres.');
    }

    $upd = $pdo->prepare("UPDATE encheres SET statut = 'annulee' WHERE id_enchere = ?");
    $upd->execute([$auctionId]);
    return $upd->rowCount() > 0;
}
