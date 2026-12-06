<?php

function farm_expense_categories(): array
{
    return [
        'semences'     => ['label' => 'Semences & Plants certifiés', 'icon' => '🌱'],
        'engrais'      => ['label' => 'Engrais, Compost & Fertilisants', 'icon' => '🧪'],
        'traitements'  => ['label' => 'Produits phytosanitaires & Bio-contrôle', 'icon' => '🛡️'],
        'irrigation'   => ['label' => 'Factures d’eau & Électricité de pompage', 'icon' => '💧'],
        'main_oeuvre'  => ['label' => 'Main-d’œuvre & Journaliers', 'icon' => '👥'],
        'mecanisation' => ['label' => 'Carburant, Tracteur & Travaux mécanisés', 'icon' => '🚜'],
        'transport'    => ['label' => 'Transport des récoltes & Logistique', 'icon' => '🚚'],
        'autre'        => ['label' => 'Autres charges et fournitures', 'icon' => '🧾'],
    ];
}

function farm_expense_all_for_user(int $userId, string $role = 'agriculteur'): array
{
    try {
        $pdo = Database::connection();
        $sql = 'SELECT d.*, p.nom AS parcelle_nom, c.nom_culture
                FROM depenses_agricoles d
                LEFT JOIN parcelles p ON p.id_parcelle = d.id_parcelle
                LEFT JOIN cultures c ON c.id_culture = d.id_culture';

        $params = [];
        if (!BaseModel::isGlobalRole($role)) {
            $sql .= ' WHERE d.id_agriculteur = ?';
            $params = [$userId];
        }
        $sql .= ' ORDER BY d.date_depense DESC, d.id_depense DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('FarmExpense::allForUser error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_expense_create(array $data, int $userId, string $role = 'agriculteur'): int
{
    $dateDepense = !empty($data['date_depense']) ? trim((string)$data['date_depense']) : date('Y-m-d');
    $categorie = trim((string)($data['categorie'] ?? 'autre'));
    $montant = (float)($data['montant'] ?? ($data['montant_dt'] ?? 0));
    $description = trim((string)($data['description'] ?? ''));
    $idParcelle = !empty($data['id_parcelle']) ? (int)$data['id_parcelle'] : null;
    $idCulture = !empty($data['id_culture']) ? (int)$data['id_culture'] : null;

    if ($montant <= 0) {
        throw new InvalidArgumentException('Le montant de la dépense doit être strictement positif.');
    }
    if (!array_key_exists($categorie, farm_expense_categories())) {
        $categorie = 'autre';
    }
    if ($idParcelle !== null) {
        BaseModel::requireOwnedPlot($idParcelle, $userId, $role);
    }
    if ($idCulture !== null && !Crop::find($idCulture, $userId, $role)) {
        throw new InvalidArgumentException('La culture sélectionnée est introuvable ou non autorisée.');
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO depenses_agricoles (date_depense, categorie, montant, description, id_parcelle, id_culture, id_agriculteur, date_creation)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $dateDepense,
            $categorie,
            $montant,
            $description !== '' ? $description : null,
            $idParcelle,
            $idCulture,
            $userId,
            date('Y-m-d H:i:s'),
        ]);

        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('FarmExpense::create error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_expense_delete(int $expenseId, int $userId, string $role): bool
{
    return BaseModel::deleteOwned('depenses_agricoles', 'id_depense', $expenseId, $userId, $role);
}

function farm_expense_financial_summary(array $expenses, array $harvests): array
{
    $totalDepenses = 0.0;
    $byCategory = [];
    $byParcel = [];

    foreach ($expenses as $d) {
        $amt = (float)($d['montant'] ?? ($d['montant_dt'] ?? 0));
        $totalDepenses += $amt;
        $cat = $d['categorie'] ?? 'autre';
        $byCategory[$cat] = ($byCategory[$cat] ?? 0) + $amt;
        $pName = $d['parcelle_nom'] ?? 'Général';
        $byParcel[$pName] = ($byParcel[$pName] ?? 0) + $amt;
    }

    $totalRecettesEstimees = 0.0;
    foreach ($harvests as $h) {
        $qty = (float)($h['quantite'] ?? 0);
        $price = (float)($h['prix_unitaire_estime'] ?? 0);
        $val = (float)($h['valeur_estimee_dt'] ?? ($qty * $price));
        $totalRecettesEstimees += $val;
    }

    $margeNette = $totalRecettesEstimees - $totalDepenses;

    return [
        'total_depenses'          => round($totalDepenses, 2),
        'total_recettes_estimees' => round($totalRecettesEstimees, 2),
        'recettes_estimees'       => round($totalRecettesEstimees, 2),
        'marge_nette'             => round($margeNette, 2),
        'est_beneficiaire'        => ($margeNette >= 0),
        'rentable'                => ($margeNette >= 0),
        'by_category'             => $byCategory,
        'par_categorie'           => $byCategory,
        'by_parcel'               => $byParcel,
    ];
}
