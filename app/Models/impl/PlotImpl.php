<?php

function plot_soil_types(): array
{
    return [
        'Argileux' => [
            'label' => 'Sol Argileux (Terre lourde)',
            'desc'  => 'Forte rétention hydrique et minérale, compact, excellent pour les céréales et les oliviers bien enracinés.',
            'icon'  => '🧱',
            'badge' => 'badge-argileux',
        ],
        'Limoneux' => [
            'label' => 'Sol Limoneux (Sol franc)',
            'desc'  => 'Très fertile, texture équilibrée et aérée, facile à travailler, idéal pour maraîchage et grandes cultures.',
            'icon'  => '🪨',
            'badge' => 'badge-limoneux',
        ],
        'Sableux' => [
            'label' => 'Sol Sableux (Terre légère)',
            'desc'  => 'Léger, meuble, très drainant et filtrant, nécessite un arrosage régulier et des apports de matière organique.',
            'icon'  => '🏖️',
            'badge' => 'badge-sableux',
        ],
        'Calcaire' => [
            'label' => 'Sol Calcaire / Argilo-calcaire',
            'desc'  => 'Alcalin (pH > 7.5), chaud et perméable, traditionnel du nord et centre tunisien pour l’olivier et la vigne.',
            'icon'  => '⛰️',
            'badge' => 'badge-calcaire',
        ],
        'Humifère' => [
            'label' => 'Sol Humifère (Terre noire)',
            'desc'  => 'Riche en humus et matière organique (> 3%), excellente rétention en eau et nutriments, structure meuble.',
            'icon'  => '🌱',
            'badge' => 'badge-humifere',
        ],
        'Alluvial' => [
            'label' => 'Sol Alluvial (Bord d’oued / vallée)',
            'desc'  => 'Sédiments fertiles de plaines fluviales (ex. Medjerda), profond, meuble et hautement productif.',
            'icon'  => '🌊',
            'badge' => 'badge-alluvial',
        ],
        'Autre' => [
            'label' => 'Autre type de sol spécifique',
            'desc'  => 'Type de sol particulier ou mixte précisé par l’agriculteur.',
            'icon'  => '📍',
            'badge' => 'badge-autre',
        ],
    ];
}

function plot_surface_units(): array
{
    return [
        'ha' => 'Hectares (ha)',
        'm²' => 'Mètres carrés (m²)',
    ];
}

function plot_irrigation_statuses(): array
{
    return [
        'goutte_a_goutte' => ['label' => 'Goutte-à-goutte moderne', 'badge' => 'badge-dispo', 'icon' => '💧', 'irrigated' => true],
        'aspersion'       => ['label' => 'Irrigation par aspersion', 'badge' => 'badge-reserve', 'icon' => '💦', 'irrigated' => true],
        'puit_prive'      => ['label' => 'Puit / Forage privé', 'badge' => 'badge-dispo', 'icon' => '🚰', 'irrigated' => true],
        'reseau_public'   => ['label' => 'Périmètre irrigué public (GDA)', 'badge' => 'badge-dispo', 'icon' => '🏛️', 'irrigated' => true],
        'pluviale'        => ['label' => 'Pluviale / En sec (Non irriguée)', 'badge' => 'badge-vendu', 'icon' => '⛅', 'irrigated' => false],
    ];
}

function plot_base_select(): string
{
    return "SELECT p.*,
                   COALESCE(p.surface_valeur, p.surface_ha) AS surface_valeur,
                   COALESCE(p.unite_surface, 'ha') AS unite_surface,
                   COALESCE(p.type_sol_nom, t.nom, 'Limoneux') AS type_sol,
                   COALESCE(e.nom, 'Exploitation Principale') AS exploitation_nom,
                   COALESCE(u.nom, 'Agriculteur') AS agriculteur_nom,
                   COALESCE(p.id_agriculteur, e.id_agriculteur) AS id_agriculteur,
                   DATE_FORMAT(COALESCE(p.date_creation, NOW()), '%d/%m/%Y à %H:%i') AS date_creation_format
            FROM parcelles p
            LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation
            LEFT JOIN types_sol t ON t.id_type_sol = p.id_type_sol
            LEFT JOIN utilisateurs u ON u.id_user = COALESCE(p.id_agriculteur, e.id_agriculteur)";
}

function plot_validate_payload(array $data, ?string $defaultImage = null, bool $isCreate = true): array
{
    $nom = trim((string)($data['nom'] ?? ''));
    $surfaceValeur = (float)($data['surface'] ?? 0);
    $uniteSurface = ($data['unite_surface'] ?? 'ha') === 'm²' ? 'm²' : 'ha';
    $localisation = trim((string)($data['localisation'] ?? ''));
    $typeSol = trim((string)($data['type_sol'] ?? 'Limoneux'));
    $typeSolAutre = trim((string)($data['type_sol_autre'] ?? ''));
    if ($typeSol === 'Autre' && $typeSolAutre !== '') {
        $typeSol = $typeSolAutre;
    }

    if (strlen($nom) < 2 || strlen($nom) > 120) {
        throw new InvalidArgumentException('Le nom de la parcelle doit comporter entre 2 et 120 caractères.');
    }
    if ($surfaceValeur <= 0) {
        throw new InvalidArgumentException('La superficie de la parcelle doit être un nombre strictement positif.');
    }
    if ($localisation === '') {
        throw new InvalidArgumentException(
            $isCreate
                ? 'Veuillez indiquer la localisation de la parcelle (gouvernorat, adresse ou coordonnées).'
                : 'Veuillez indiquer la localisation de la parcelle.'
        );
    }

    return [
        'nom'                  => $nom,
        'surface_valeur'       => $surfaceValeur,
        'unite_surface'        => $uniteSurface,
        'surface_ha'           => ($uniteSurface === 'm²') ? round($surfaceValeur / 10000, 4) : round($surfaceValeur, 2),
        'localisation'         => $localisation,
        'type_sol'             => $typeSol,
        'caracteristiques_sol' => trim((string)($data['caracteristiques_sol'] ?? '')),
        'description'          => trim((string)($data['description'] ?? '')),
        'statut_irrigation'    => trim((string)($data['statut_irrigation'] ?? 'pluviale')),
        'culture_actuelle'     => trim((string)($data['culture_actuelle'] ?? '')),
        'image'                => isset($data['image']) ? $data['image'] : $defaultImage,
    ];
}

function plot_format_row(array $row): array
{
    $sol = $row['type_sol_nom'] ?? $row['type_sol'] ?? 'Limoneux';
    $unite = $row['unite_surface'] ?? 'ha';
    $surfaceVal = (float)($row['surface_valeur'] ?? $row['surface_ha'] ?? 0);
    $surfaceHa = (float)($row['surface_ha'] ?? ($unite === 'm²' ? $surfaceVal / 10000 : $surfaceVal));

    return [
        'id_parcelle'             => (int)$row['id_parcelle'],
        'nom'                     => $row['nom'],
        'surface_valeur'          => $surfaceVal,
        'unite_surface'           => $unite,
        'surface_ha'              => round($surfaceHa, 2),
        'localisation'            => $row['localisation'] ?? 'Tunisie',
        'type_sol'                => $sol,
        'type_sol_label'          => plot_soil_types()[$sol]['label'] ?? $sol,
        'caracteristiques_sol'    => $row['caracteristiques_sol'] ?? '',
        'statut_irrigation'       => $row['statut_irrigation'] ?? 'pluviale',
        'statut_irrigation_label' => plot_irrigation_statuses()[$row['statut_irrigation'] ?? 'pluviale']['label'] ?? ($row['statut_irrigation'] ?? 'Pluviale'),
        'culture_actuelle'        => $row['culture_actuelle'] ?? '',
        'description'             => $row['description'] ?? '',
        'image'                   => $row['image'] ?? null,
        'id_agriculteur'          => (int)($row['id_agriculteur'] ?? 0),
        'agriculteur_nom'         => $row['agriculteur_nom'] ?? 'Exploitant Partenaire',
        'date_creation'           => $row['date_creation_format'] ?? date('d/m/Y'),
    ];
}

function plot_ensure_exploitation(PDO $pdo, int $userId, string $localisation = 'Tunisie'): int
{
    $stmt = $pdo->prepare('SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ? LIMIT 1');
    $stmt->execute([$userId]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }

    $userStmt = $pdo->prepare('SELECT nom FROM utilisateurs WHERE id_user = ? LIMIT 1');
    $userStmt->execute([$userId]);
    $farmerName = $userStmt->fetchColumn() ?: 'Exploitation Agricole';

    $pdo->prepare('INSERT IGNORE INTO agriculteurs (id_user) VALUES (?)')->execute([$userId]);

    $ins = $pdo->prepare('INSERT INTO exploitations (nom, localisation, id_agriculteur) VALUES (?, ?, ?)');
    $ins->execute(['Domaine ' . $farmerName, $localisation, $userId]);
    return (int)$pdo->lastInsertId();
}

function plot_all_for_user(int $userId, string $role = 'agriculteur'): array
{
    try {
        $pdo = Database::connection();
        $sql = plot_base_select();
        $params = [];

        if (!BaseModel::isGlobalRole($role)) {
            $sql .= ' WHERE p.id_agriculteur = ? OR e.id_agriculteur = ?';
            $params = [$userId, $userId];
        }
        $sql .= ' ORDER BY p.id_parcelle DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return array_map('plot_format_row', $stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        error_log('Plot::allForUser error: ' . $e->getMessage());
        throw $e;
    }
}

function plot_find(int $plotId, ?int $userId = null, ?string $role = null): ?array
{
    if ($plotId <= 0) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(plot_base_select() . ' WHERE p.id_parcelle = ? LIMIT 1');
        $stmt->execute([$plotId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $plot = plot_format_row($row);
        if ($userId !== null && !BaseModel::isGlobalRole((string)$role) && (int)$plot['id_agriculteur'] !== $userId) {
            return null;
        }
        return $plot;
    } catch (PDOException $e) {
        error_log('Plot::find error: ' . $e->getMessage());
        throw $e;
    }
}

function plot_create(array $data, int $userId): int
{
    if ($userId <= 0) {
        throw new InvalidArgumentException('Utilisateur non authentifié.');
    }

    $fields = plot_validate_payload($data, null, true);
    $pdo = Database::connection();

    try {
        $pdo->beginTransaction();
        $idExploitation = plot_ensure_exploitation($pdo, $userId, $fields['localisation']);

        $stmt = $pdo->prepare(
            'INSERT INTO parcelles (nom, surface_ha, surface_valeur, unite_surface, localisation, id_exploitation, id_agriculteur, type_sol_nom, caracteristiques_sol, description, statut_irrigation, culture_actuelle, image, date_creation)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $fields['nom'],
            $fields['surface_ha'],
            $fields['surface_valeur'],
            $fields['unite_surface'],
            $fields['localisation'],
            $idExploitation,
            $userId,
            $fields['type_sol'],
            $fields['caracteristiques_sol'],
            $fields['description'],
            $fields['statut_irrigation'],
            $fields['culture_actuelle'],
            $fields['image'],
            date('Y-m-d H:i:s'),
        ]);

        $plotId = (int)$pdo->lastInsertId();
        $pdo->commit();
        return $plotId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Plot::create error: ' . $e->getMessage());
        throw $e;
    }
}

function plot_update(int $plotId, array $data, int $userId, string $role): bool
{
    $existing = plot_find($plotId);
    if (!$existing) {
        throw new RuntimeException('Parcelle introuvable.');
    }
    if (!BaseModel::isAdmin($role) && (int)($existing['id_agriculteur'] ?? 0) !== $userId) {
        throw new RuntimeException('Accès refusé : vous ne pouvez modifier que les parcelles de votre exploitation.');
    }

    $fields = plot_validate_payload($data, $existing['image'] ?? null, false);

    try {
        $pdo = Database::connection();
        $sql = 'UPDATE parcelles
                SET nom = ?, surface_ha = ?, surface_valeur = ?, unite_surface = ?, localisation = ?,
                    type_sol_nom = ?, caracteristiques_sol = ?, description = ?, statut_irrigation = ?,
                    culture_actuelle = ?, image = ?
                WHERE id_parcelle = ?';
        $params = [
            $fields['nom'],
            $fields['surface_ha'],
            $fields['surface_valeur'],
            $fields['unite_surface'],
            $fields['localisation'],
            $fields['type_sol'],
            $fields['caracteristiques_sol'],
            $fields['description'],
            $fields['statut_irrigation'],
            $fields['culture_actuelle'],
            $fields['image'],
            $plotId,
        ];

        $stmt = $pdo->prepare($sql);
        $ok = $stmt->execute($params);

        if ($ok && !empty($existing['image']) && $existing['image'] !== $fields['image']) {
            $oldPath = dirname(__DIR__, 3) . '/public/uploads/parcelles/' . basename((string)$existing['image']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return $ok;
    } catch (PDOException $e) {
        error_log('Plot::update error: ' . $e->getMessage());
        throw $e;
    }
}

function plot_delete(int $plotId, int $userId, string $role): bool
{
    $existing = plot_find($plotId);
    if (!$existing) {
        return false;
    }
    if (!BaseModel::isAdmin($role) && (int)($existing['id_agriculteur'] ?? 0) !== $userId) {
        throw new RuntimeException('Accès refusé : vous ne pouvez supprimer que les parcelles de votre exploitation.');
    }

    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM recoltes WHERE id_parcelle = ?')->execute([$plotId]);
        $pdo->prepare('UPDATE taches_agricoles SET id_parcelle = NULL WHERE id_parcelle = ?')->execute([$plotId]);
        $pdo->prepare('UPDATE depenses_agricoles SET id_parcelle = NULL WHERE id_parcelle = ?')->execute([$plotId]);

        $stmt = $pdo->prepare('DELETE FROM parcelles WHERE id_parcelle = ?');
        $stmt->execute([$plotId]);
        $deleted = $stmt->rowCount() > 0;
        $pdo->commit();

        if ($deleted && !empty($existing['image'])) {
            $plotImgPath = dirname(__DIR__, 3) . '/public/uploads/parcelles/' . basename((string)$existing['image']);
            if (is_file($plotImgPath)) {
                @unlink($plotImgPath);
            }
        }

        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Plot::delete error: ' . $e->getMessage());
        throw $e;
    }
}

function plot_stats(array $plots): array
{
    $totalParcelles = count($plots);
    $totalSurfaceHa = 0.0;
    $soilCounts = [];
    $irrigatedCount = 0;
    $crops = [];

    foreach ($plots as $p) {
        $totalSurfaceHa += (float)($p['surface_ha'] ?? 0);
        $sol = $p['type_sol'] ?? 'Autre';
        $soilCounts[$sol] = ($soilCounts[$sol] ?? 0) + 1;

        $irrStatus = $p['statut_irrigation'] ?? 'pluviale';
        if ($irrStatus !== 'pluviale' && stripos($irrStatus, 'sec') === false) {
            $irrigatedCount++;
        }

        if (!empty($p['culture_actuelle']) && stripos($p['culture_actuelle'], 'jachère') === false) {
            $crops[] = $p['culture_actuelle'];
        }
    }

    arsort($soilCounts);
    $dominantSoil = !empty($soilCounts) ? array_key_first($soilCounts) : '—';
    $irrigationPct = ($totalParcelles > 0) ? round(($irrigatedCount / $totalParcelles) * 100) : 0;

    return [
        'total_parcelles'    => $totalParcelles,
        'total_surface_ha'   => round($totalSurfaceHa, 2),
        'dominant_soil'      => $dominantSoil,
        'irrigated_count'    => $irrigatedCount,
        'irrigation_pct'     => $irrigationPct,
        'unique_crops_count' => count(array_unique($crops)),
    ];
}

function plot_as_table_rows(array $plots): array
{
    $rows = [];
    $irrStatuses = plot_irrigation_statuses();
    foreach ($plots as $p) {
        $rows[] = [
            'Parcelle'     => $p['nom'],
            'Surface'      => number_format((float)$p['surface_valeur'], 2, '.', ' ') . ' ' . ($p['unite_surface'] ?? 'ha'),
            'Surface (ha)' => number_format((float)$p['surface_ha'], 2, '.', ' ') . ' ha',
            'Localisation' => $p['localisation'],
            'Sol'          => $p['type_sol'],
            'Irrigation'   => $irrStatuses[$p['statut_irrigation'] ?? 'pluviale']['label'] ?? ($p['statut_irrigation'] ?? 'Pluviale'),
            'Culture'      => !empty($p['culture_actuelle']) ? $p['culture_actuelle'] : 'En jachère',
        ];
    }
    return $rows;
}
