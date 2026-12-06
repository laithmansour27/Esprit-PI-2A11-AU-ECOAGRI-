<?php

function crop_statuses(): array
{
    return [
        'Planifiée' => [
            'label' => 'Planifiée',
            'badge' => 'badge-reserve',
            'icon'  => '📋',
            'desc'  => 'Semis ou plantation programmée pour le prochain créneau.',
        ],
        'En cours' => [
            'label' => 'En cours (En végétation)',
            'badge' => 'badge-dispo',
            'icon'  => '🌱',
            'desc'  => 'Culture en plein développement végétatif ou floraison.',
        ],
        'Récoltée' => [
            'label' => 'Récoltée',
            'badge' => 'badge-vendu',
            'icon'  => '🧺',
            'desc'  => 'Cycle de production terminé et récolte effectuée.',
        ],
        'Annulée' => [
            'label' => 'Annulée / Perdue',
            'badge' => 'badge-autre',
            'icon'  => '⚠️',
            'desc'  => 'Culture abandonnée pour aléa climatique ou rotation anticipée.',
        ],
    ];
}

function crop_validate_payload(array $data, ?int $defaultParcelId = null, string $defaultStatus = 'En cours'): array
{
    $nom = trim((string)($data['nom_culture'] ?? ''));
    $idParcelle = (int)($data['id_parcelle'] ?? $defaultParcelId ?? 0);
    $dateSemis = !empty($data['date_semis']) ? trim((string)$data['date_semis']) : null;
    $dateRecolte = !empty($data['date_recolte_prevue']) ? trim((string)$data['date_recolte_prevue']) : null;
    $statut = trim((string)($data['statut'] ?? $defaultStatus));
    $variete = trim((string)($data['variete'] ?? ''));
    $superficie = (float)($data['superficie_occupee_ha'] ?? 0);

    if (strlen($nom) < 2 || strlen($nom) > 100) {
        throw new InvalidArgumentException('Le nom de la culture doit comporter entre 2 et 100 caractères.');
    }
    if ($dateSemis && $dateRecolte && strtotime($dateRecolte) < strtotime($dateSemis)) {
        throw new InvalidArgumentException('La date de récolte prévue doit être postérieure à la date de semis.');
    }

    return [
        'nom_culture'           => $nom,
        'id_parcelle'           => $idParcelle,
        'date_semis'            => $dateSemis,
        'date_recolte_prevue'   => $dateRecolte,
        'statut'                => in_array($statut, array_keys(crop_statuses()), true) ? $statut : $defaultStatus,
        'variete'               => $variete,
        'superficie_occupee_ha' => $superficie,
    ];
}

function crop_all_for_user(int $userId, string $role = 'agriculteur'): array
{
    try {
        $pdo = Database::connection();
        $sql = 'SELECT c.*, p.nom AS parcelle_nom, p.localisation AS parcelle_localisation, p.surface_ha AS parcelle_surface,
                       COALESCE(p.id_agriculteur, e.id_agriculteur) AS id_agriculteur
                FROM cultures c
                JOIN parcelles p ON p.id_parcelle = c.id_parcelle
                LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation';

        $params = [];
        if (!BaseModel::isGlobalRole($role)) {
            $sql .= ' WHERE p.id_agriculteur = ? OR e.id_agriculteur = ?';
            $params = [$userId, $userId];
        }
        $sql .= ' ORDER BY c.id_culture DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Crop::allForUser error: ' . $e->getMessage());
        throw $e;
    }
}

function crop_find(int $cropId, ?int $userId = null, ?string $role = null): ?array
{
    if ($cropId <= 0) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT c.*, p.nom AS parcelle_nom, COALESCE(p.id_agriculteur, e.id_agriculteur) AS id_agriculteur
             FROM cultures c
             JOIN parcelles p ON p.id_parcelle = c.id_parcelle
             LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation
             WHERE c.id_culture = ?
             LIMIT 1'
        );
        $stmt->execute([$cropId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        if ($userId !== null && !BaseModel::isGlobalRole((string)$role) && (int)($row['id_agriculteur'] ?? 0) !== $userId) {
            return null;
        }
        return $row;
    } catch (PDOException $e) {
        error_log('Crop::find error: ' . $e->getMessage());
        throw $e;
    }
}

function crop_create(array $data, int $userId, string $role = 'agriculteur'): int
{
    $fields = crop_validate_payload($data);
    if ($fields['id_parcelle'] <= 0) {
        throw new InvalidArgumentException('Veuillez sélectionner une parcelle valide pour cette culture.');
    }

    BaseModel::requireOwnedPlot($fields['id_parcelle'], $userId, $role);

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO cultures (nom_culture, date_semis, date_recolte_prevue, statut, variete, superficie_occupee_ha, id_parcelle)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $fields['nom_culture'],
            $fields['date_semis'],
            $fields['date_recolte_prevue'],
            $fields['statut'],
            $fields['variete'] !== '' ? $fields['variete'] : null,
            $fields['superficie_occupee_ha'] > 0 ? $fields['superficie_occupee_ha'] : null,
            $fields['id_parcelle'],
        ]);

        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('Crop::create error: ' . $e->getMessage());
        throw $e;
    }
}

function crop_update(int $cropId, array $data, int $userId, string $role): bool
{
    $existing = crop_find($cropId);
    if (!$existing) {
        throw new RuntimeException('Culture introuvable.');
    }
    if (!BaseModel::isAdmin($role) && (int)($existing['id_agriculteur'] ?? 0) !== $userId) {
        throw new RuntimeException('Accès refusé : vous ne pouvez modifier que les cultures de votre exploitation.');
    }

    $fields = crop_validate_payload($data, (int)$existing['id_parcelle'], (string)$existing['statut']);
    BaseModel::requireOwnedPlot($fields['id_parcelle'], $userId, $role);

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE cultures
             SET nom_culture = ?, id_parcelle = ?, date_semis = ?, date_recolte_prevue = ?, statut = ?, variete = ?, superficie_occupee_ha = ?
             WHERE id_culture = ?'
        );
        return $stmt->execute([
            $fields['nom_culture'],
            $fields['id_parcelle'],
            $fields['date_semis'],
            $fields['date_recolte_prevue'],
            $fields['statut'],
            $fields['variete'] !== '' ? $fields['variete'] : null,
            $fields['superficie_occupee_ha'] > 0 ? $fields['superficie_occupee_ha'] : null,
            $cropId,
        ]);
    } catch (PDOException $e) {
        error_log('Crop::update error: ' . $e->getMessage());
        throw $e;
    }
}

function crop_delete(int $cropId, int $userId, string $role): bool
{
    $existing = crop_find($cropId);
    if (!$existing) {
        return false;
    }
    if (!BaseModel::isAdmin($role) && (int)($existing['id_agriculteur'] ?? 0) !== $userId) {
        return false;
    }

    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE recoltes SET id_culture = NULL WHERE id_culture = ?')->execute([$cropId]);
        $pdo->prepare('UPDATE taches_agricoles SET id_culture = NULL WHERE id_culture = ?')->execute([$cropId]);
        $pdo->prepare('UPDATE depenses_agricoles SET id_culture = NULL WHERE id_culture = ?')->execute([$cropId]);

        $stmt = $pdo->prepare('DELETE FROM cultures WHERE id_culture = ?');
        $stmt->execute([$cropId]);
        $deleted = $stmt->rowCount() > 0;
        $pdo->commit();
        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Crop::delete error: ' . $e->getMessage());
        throw $e;
    }
}

function crop_stats(array $crops): array
{
    $totalCrops = count($crops);
    $inProgress = 0;
    $planned = 0;
    $harvested = 0;
    $upcomingHarvests = 0;
    $now = time();
    $twoWeeks = $now + (14 * 86400);

    foreach ($crops as $c) {
        $st = $c['statut'] ?? '';
        if ($st === 'En cours') {
            $inProgress++;
        } elseif ($st === 'Planifiée') {
            $planned++;
        } elseif ($st === 'Récoltée') {
            $harvested++;
        }

        if (!empty($c['date_recolte_prevue']) && in_array($st, ['En cours', 'Planifiée'], true)) {
            $recolteTs = strtotime($c['date_recolte_prevue']);
            if ($recolteTs >= $now && $recolteTs <= $twoWeeks) {
                $upcomingHarvests++;
            }
        }
    }

    return [
        'total_cultures'   => $totalCrops,
        'en_cours'         => $inProgress,
        'planifiees'       => $planned,
        'recoltees'        => $harvested,
        'recoltes_prevues' => $upcomingHarvests,
    ];
}
