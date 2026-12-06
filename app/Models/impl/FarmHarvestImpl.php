<?php

function farm_harvest_units(): array
{
    return [
        'kg'      => 'Kilogrammes (kg)',
        'quintal' => 'Quintaux (q - 100 kg)',
        'tonne'   => 'Tonnes (t)',
        'caisse'  => 'Caisses de récolte',
        'botte'   => 'Bottes / Bottes de foin',
        'litre'   => 'Litres (ex: huile d’olive)',
    ];
}

function farm_harvest_quality_grades(): array
{
    return [
        'extra'          => ['label' => 'Catégorie Extra / Qualité Supérieure', 'badge' => 'badge-dispo', 'icon' => '⭐'],
        'standard'       => ['label' => 'Standard / Consommation courante', 'badge' => 'badge-reserve', 'icon' => '✅'],
        'transformation' => ['label' => 'Destiné à l’agro-industrie / Transformation', 'badge' => 'badge-autre', 'icon' => '🏭'],
    ];
}

function farm_harvest_all_for_user(int $userId, string $role = 'agriculteur'): array
{
    try {
        $pdo = Database::connection();
        $sql = 'SELECT r.*, p.nom AS parcelle_nom, c.nom_culture
                FROM recoltes r
                JOIN parcelles p ON p.id_parcelle = r.id_parcelle
                LEFT JOIN cultures c ON c.id_culture = r.id_culture';

        $params = [];
        if (!BaseModel::isGlobalRole($role)) {
            $sql .= ' WHERE r.id_agriculteur = ?';
            $params = [$userId];
        }
        $sql .= ' ORDER BY r.date_recolte DESC, r.id_recolte DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('FarmHarvest::allForUser error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_harvest_create(array $data, int $userId, string $role = 'agriculteur'): int
{
    $dateRecolte = !empty($data['date_recolte']) ? trim((string)$data['date_recolte']) : date('Y-m-d');
    $quantite = (float)($data['quantite'] ?? 0);
    $unite = trim((string)($data['unite'] ?? 'kg'));
    $qualite = trim((string)($data['qualite'] ?? 'standard'));
    $notes = trim((string)($data['notes'] ?? ''));
    $valeurEstimee = (float)($data['valeur_estimee_dt'] ?? 0);
    if ($valeurEstimee <= 0 && !empty($data['prix_unitaire_estime'])) {
        $valeurEstimee = round($quantite * (float)$data['prix_unitaire_estime'], 2);
    }
    $idParcelle = (int)($data['id_parcelle'] ?? 0);
    $idCulture = !empty($data['id_culture']) ? (int)$data['id_culture'] : null;

    if ($idParcelle <= 0) {
        throw new InvalidArgumentException('Veuillez sélectionner la parcelle récoltée.');
    }
    if ($quantite <= 0) {
        throw new InvalidArgumentException('La quantité récoltée doit être un nombre strictement positif.');
    }
    if (!array_key_exists($qualite, farm_harvest_quality_grades())) {
        $qualite = 'standard';
    }

    BaseModel::requireOwnedPlot($idParcelle, $userId, $role);
    if ($idCulture !== null && !Crop::find($idCulture, $userId, $role)) {
        throw new InvalidArgumentException('La culture sélectionnée est introuvable ou non autorisée.');
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO recoltes (date_recolte, quantite, unite, qualite, notes, valeur_estimee_dt, id_culture, id_parcelle, id_agriculteur, date_creation)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $dateRecolte,
            $quantite,
            $unite,
            $qualite,
            $notes !== '' ? $notes : null,
            $valeurEstimee > 0 ? $valeurEstimee : null,
            $idCulture,
            $idParcelle,
            $userId,
            date('Y-m-d H:i:s'),
        ]);

        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('FarmHarvest::create error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_harvest_delete(int $harvestId, int $userId, string $role): bool
{
    return BaseModel::deleteOwned('recoltes', 'id_recolte', $harvestId, $userId, $role);
}

function farm_harvest_stats(array $harvests): array
{
    $totalVal = 0.0;
    $totalKg = 0.0;
    $latestDate = null;
    $byCrop = [];
    $byParcel = [];

    foreach ($harvests as $h) {
        $qty = (float)($h['quantite'] ?? 0);
        $unit = strtolower($h['unite'] ?? 'kg');
        if ($unit === 'tonne' || $unit === 't') {
            $totalKg += ($qty * 1000);
        } elseif ($unit === 'quintal' || $unit === 'q') {
            $totalKg += ($qty * 100);
        } else {
            $totalKg += $qty;
        }

        $price = (float)($h['prix_unitaire_estime'] ?? 0);
        $val = (float)($h['valeur_estimee_dt'] ?? ($qty * $price));
        $totalVal += $val;

        $d = $h['date_recolte'] ?? null;
        if ($d && (!$latestDate || $d > $latestDate)) {
            $latestDate = $d;
        }

        $cName = $h['nom_culture'] ?? ($h['culture_nom'] ?? 'Autre');
        $pName = $h['parcelle_nom'] ?? 'Autre';
        $byCrop[$cName] = ($byCrop[$cName] ?? 0) + $qty;
        $byParcel[$pName] = ($byParcel[$pName] ?? 0) + $qty;
    }

    return [
        'total_recoltes'        => count($harvests),
        'total_kg_estime'       => round($totalKg, 2),
        'valeur_totale_dt'      => round($totalVal, 2),
        'valeur_estimee_totale' => round($totalVal, 2),
        'derniere_recolte'      => $latestDate,
        'by_crop'               => $byCrop,
        'by_parcel'             => $byParcel,
    ];
}

function farm_harvest_find(int $harvestId, ?int $userId = null, ?string $role = null): ?array
{
    if ($harvestId <= 0) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT h.*, p.nom AS parcelle_nom, c.nom_culture AS culture_nom
             FROM recoltes h
             LEFT JOIN parcelles p ON h.id_parcelle = p.id_parcelle
             LEFT JOIN cultures c ON h.id_culture = c.id_culture
             WHERE h.id_recolte = ?
             LIMIT 1'
        );
        $stmt->execute([$harvestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        if ($userId !== null && !BaseModel::isGlobalRole((string)$role) && (int)($row['id_agriculteur'] ?? 0) !== $userId) {
            return null;
        }
        return $row;
    } catch (PDOException $e) {
        error_log('FarmHarvest::find error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_harvest_to_product(int $harvestId, int $userId, array $overrideData = [], string $role = 'agriculteur'): bool
{
    $h = farm_harvest_find($harvestId);
    if (!$h) {
        return false;
    }
    if (!BaseModel::isAdmin($role) && (int)($h['id_agriculteur'] ?? 0) !== $userId) {
        return false;
    }

    $catSelection = Category::normalizeSelection(
        $overrideData['categorie'] ?? 'Produits agricoles',
        $overrideData['sous_categorie'] ?? 'Légumes',
        $overrideData['type_personnalise'] ?? null
    ) ?? Category::normalizeSelection('Produits agricoles', 'Légumes');
    $categorie = $catSelection['categorie'];

    $prodData = [
        'nom'               => $overrideData['nom'] ?? ($h['culture_nom'] ?? ($h['nom_culture'] ?? 'Récolte fraîche')),
        'id_categorie'      => $catSelection['id_categorie'] ?? null,
        'id_sous_categorie' => $catSelection['id_sous_categorie'] ?? null,
        'categorie'         => $categorie,
        'famille_categorie' => $catSelection['famille_categorie'] ?? 'produits_agricoles',
        'sous_categorie'    => $catSelection['sous_categorie'] ?? null,
        'type_personnalise' => $catSelection['type_personnalise'] ?? null,
        'description'    => $overrideData['description'] ?? ('Issue de notre récolte du ' . date('d/m/Y', strtotime($h['date_recolte'])) . ' sur la parcelle ' . ($h['parcelle_nom'] ?? '') . '. Qualité : ' . ($h['qualite'] ?? 'standard')),
        'prix'           => !empty($overrideData['prix']) ? (float)$overrideData['prix'] : (float)($h['prix_unitaire_estime'] ?? 2.50),
        'stock'          => !empty($overrideData['stock']) ? (float)$overrideData['stock'] : (float)$h['quantite'],
        'unite'          => $overrideData['unite'] ?? ($h['unite'] ?? 'kg'),
        'telephone'      => $overrideData['telephone'] ?? '+216 98 000 000',
        'localisation'   => $overrideData['lieu'] ?? ($h['parcelle_nom'] ?? 'Tunisie'),
        'statut'         => 'valide',
        'disponibilite'  => 'disponible',
        'id_agriculteur' => (int)$h['id_agriculteur'],
    ];

    return Product::create($prodData) > 0;
}
