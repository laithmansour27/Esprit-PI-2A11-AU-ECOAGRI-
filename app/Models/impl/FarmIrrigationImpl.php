<?php

function farm_irrigation_methods(): array
{
    return [
        'goutte_a_goutte' => ['label' => 'Goutte-à-goutte localisé', 'icon' => '💧', 'efficiency' => '90-95% (Élevée)'],
        'aspersion'       => ['label' => 'Aspersion / Micro-jets', 'icon' => '💦', 'efficiency' => '75-80% (Modérée)'],
        'gravitaire'      => ['label' => 'Gravitaire / Submersion / Raies', 'icon' => '🌊', 'efficiency' => '50-60% (Traditionnelle)'],
        'forage_prive'    => ['label' => 'Pompage forage / Puits de surface', 'icon' => '🚰', 'efficiency' => 'Variable'],
        'canal_gda'       => ['label' => 'Tour d’eau périmètre irrigué (GDA)', 'icon' => '🏛️', 'efficiency' => 'Canal collectif'],
    ];
}

function farm_irrigation_all_for_user(int $userId, string $role = 'agriculteur'): array
{
    try {
        $pdo = Database::connection();
        $sql = 'SELECT i.*, p.nom AS parcelle_nom, p.surface_ha AS parcelle_surface,
                       COALESCE(i.id_agriculteur, p.id_agriculteur, e.id_agriculteur) AS id_agriculteur
                FROM irrigations i
                JOIN parcelles p ON p.id_parcelle = i.id_parcelle
                LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation';

        $params = [];
        if (!BaseModel::isGlobalRole($role)) {
            $sql .= ' WHERE p.id_agriculteur = ? OR i.id_agriculteur = ? OR e.id_agriculteur = ?';
            $params = [$userId, $userId, $userId];
        }
        $sql .= ' ORDER BY i.date_irrigation DESC, i.id_irrigation DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('FarmIrrigation::allForUser error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_irrigation_resolve_source_id(PDO $pdo, ?int $requestedId): int
{
    if ($requestedId && $requestedId > 0) {
        $check = $pdo->prepare('SELECT id_source FROM sources_eau WHERE id_source = ? LIMIT 1');
        $check->execute([$requestedId]);
        $found = $check->fetchColumn();
        if ($found) {
            return (int)$found;
        }
    }

    $fallback = $pdo->query('SELECT id_source FROM sources_eau ORDER BY id_source ASC LIMIT 1')->fetchColumn();
    if (!$fallback) {
        throw new RuntimeException('Aucune source d’eau configurée en base de données.');
    }
    return (int)$fallback;
}

function farm_irrigation_create(array $data, int $userId, string $role = 'agriculteur'): int
{
    $idParcelle = (int)($data['id_parcelle'] ?? 0);
    $dateIrrigation = !empty($data['date_irrigation']) ? trim((string)$data['date_irrigation']) : date('Y-m-d');
    $volumeM3 = (float)($data['volume_m3'] ?? ($data['volume_eau_m3'] ?? 0));
    $dureeMin = (int)($data['duree_min'] ?? ($data['duree_minutes'] ?? 0));
    $methode = trim((string)($data['methode'] ?? 'goutte_a_goutte'));
    $notes = trim((string)($data['notes'] ?? ''));

    if ($idParcelle <= 0) {
        throw new InvalidArgumentException('Veuillez sélectionner la parcelle irriguée.');
    }
    if ($volumeM3 <= 0) {
        throw new InvalidArgumentException('Le volume d’eau doit être un nombre strictement positif en m³.');
    }
    if (!array_key_exists($methode, farm_irrigation_methods())) {
        $methode = 'goutte_a_goutte';
    }

    BaseModel::requireOwnedPlot($idParcelle, $userId, $role);

    try {
        $pdo = Database::connection();
        $idSource = farm_irrigation_resolve_source_id($pdo, !empty($data['id_source']) ? (int)$data['id_source'] : null);

        $stmt = $pdo->prepare(
            'INSERT INTO irrigations (date_irrigation, volume_m3, methode, duree_min, notes, id_source, id_parcelle, id_agriculteur)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $dateIrrigation,
            $volumeM3,
            $methode,
            $dureeMin > 0 ? $dureeMin : null,
            $notes !== '' ? $notes : null,
            $idSource,
            $idParcelle,
            $userId,
        ]);

        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('FarmIrrigation::create error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_irrigation_delete(int $irrigationId, int $userId, string $role): bool
{
    if ($irrigationId <= 0) {
        return false;
    }

    try {
        $pdo = Database::connection();
        if (BaseModel::isAdmin($role)) {
            $stmt = $pdo->prepare('DELETE FROM irrigations WHERE id_irrigation = :id');
            $stmt->execute([':id' => $irrigationId]);
        } else {
            $stmt = $pdo->prepare(
                'DELETE i FROM irrigations i
                 JOIN parcelles p ON p.id_parcelle = i.id_parcelle
                 LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation
                 WHERE i.id_irrigation = :id
                   AND (i.id_agriculteur = :uid1 OR p.id_agriculteur = :uid2 OR e.id_agriculteur = :uid3)'
            );
            $stmt->execute([
                ':id'   => $irrigationId,
                ':uid1' => $userId,
                ':uid2' => $userId,
                ':uid3' => $userId,
            ]);
        }
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('FarmIrrigation::delete error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_irrigation_stats(array $irrigations): array
{
    $totalVol = 0.0;
    $byParcel = [];
    $uniqueParcels = [];

    foreach ($irrigations as $ir) {
        $vol = (float)($ir['volume_m3'] ?? ($ir['volume_eau_m3'] ?? 0));
        $totalVol += $vol;
        $pName = $ir['parcelle_nom'] ?? 'Autre';
        $byParcel[$pName] = ($byParcel[$pName] ?? 0) + $vol;
        if (!empty($ir['id_parcelle'])) {
            $uniqueParcels[(int)$ir['id_parcelle']] = true;
        }
    }

    return [
        'total_volume_m3'     => round($totalVol, 2),
        'volume_total_m3'     => round($totalVol, 2),
        'operations_count'    => count($irrigations),
        'total_interventions' => count($irrigations),
        'parcelles_irriguees' => count($uniqueParcels),
        'by_parcel'           => $byParcel,
    ];
}
