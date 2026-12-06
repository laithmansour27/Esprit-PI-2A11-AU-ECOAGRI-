<?php

function farm_task_activity_types(): array
{
    return [
        'semis'         => ['label' => 'Semis / Plantation', 'icon' => '🌱', 'badge' => 'badge-dispo'],
        'irrigation'    => ['label' => 'Irrigation / Arrosage', 'icon' => '💧', 'badge' => 'badge-reserve'],
        'fertilisation' => ['label' => 'Fertilisation / Amendement', 'icon' => '🧪', 'badge' => 'badge-autre'],
        'traitement'    => ['label' => 'Traitement phytosanitaire', 'icon' => '🛡️', 'badge' => 'badge-vendu'],
        'recolte'       => ['label' => 'Récolte / Moisson', 'icon' => '🧺', 'badge' => 'badge-dispo'],
        'entretien'     => ['label' => 'Entretien / Désherbage', 'icon' => '✂️', 'badge' => 'badge-autre'],
        'autre'         => ['label' => 'Autre travail agricole', 'icon' => '📋', 'badge' => 'badge-autre'],
    ];
}

function farm_task_priorities(): array
{
    return [
        'haute'   => ['label' => 'Haute priorité', 'badge' => 'badge-danger', 'icon' => '🔴'],
        'moyenne' => ['label' => 'Priorité moyenne', 'badge' => 'badge-warning', 'icon' => '🟡'],
        'basse'   => ['label' => 'Basse priorité', 'badge' => 'badge-info', 'icon' => '🟢'],
    ];
}

function farm_task_normalize(array $t): array
{
    $today = date('Y-m-d');
    if (($t['statut'] ?? '') !== 'termine' && !empty($t['date_echeance']) && $t['date_echeance'] < $today) {
        $t['statut_reel'] = 'en_retard';
    } else {
        $t['statut_reel'] = $t['statut'] ?? 'a_faire';
    }
    return $t;
}

function farm_task_all_for_user(int $userId, string $role = 'agriculteur'): array
{
    try {
        $pdo = Database::connection();
        $sql = 'SELECT t.*, p.nom AS parcelle_nom, c.nom_culture
                FROM taches_agricoles t
                LEFT JOIN parcelles p ON p.id_parcelle = t.id_parcelle
                LEFT JOIN cultures c ON c.id_culture = t.id_culture';

        $params = [];
        if (!BaseModel::isGlobalRole($role)) {
            $sql .= ' WHERE t.id_agriculteur = ?';
            $params = [$userId];
        }
        $sql .= ' ORDER BY t.date_echeance ASC, t.id_tache DESC LIMIT 200';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return array_map('farm_task_normalize', $stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        error_log('FarmTask::allForUser error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_task_find(int $taskId, ?int $userId = null, ?string $role = null): ?array
{
    if ($taskId <= 0) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT t.*, p.nom AS parcelle_nom
             FROM taches_agricoles t
             LEFT JOIN parcelles p ON t.id_parcelle = p.id_parcelle
             WHERE t.id_tache = ?
             LIMIT 1'
        );
        $stmt->execute([$taskId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        if ($userId !== null && !BaseModel::isGlobalRole((string)$role) && (int)($row['id_agriculteur'] ?? 0) !== $userId) {
            return null;
        }
        return farm_task_normalize($row);
    } catch (PDOException $e) {
        error_log('FarmTask::find error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_task_create(array $data, int $userId, string $role = 'agriculteur'): int
{
    $titre = trim((string)($data['titre'] ?? ''));
    $description = trim((string)($data['description'] ?? ''));
    $type = trim((string)($data['type_activite'] ?? 'autre'));
    $echeance = !empty($data['date_echeance']) ? trim((string)$data['date_echeance']) : date('Y-m-d');
    $priorite = trim((string)($data['priorite'] ?? 'moyenne'));
    $idParcelle = !empty($data['id_parcelle']) ? (int)$data['id_parcelle'] : null;
    $idCulture = !empty($data['id_culture']) ? (int)$data['id_culture'] : null;

    if (strlen($titre) < 3 || strlen($titre) > 150) {
        throw new InvalidArgumentException('Le titre de la tâche doit comporter entre 3 et 150 caractères.');
    }
    if (!array_key_exists($type, farm_task_activity_types())) {
        $type = 'autre';
    }
    if (!array_key_exists($priorite, farm_task_priorities())) {
        $priorite = 'moyenne';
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
            "INSERT INTO taches_agricoles (titre, description, type_activite, date_echeance, priorite, statut, id_parcelle, id_culture, id_agriculteur, date_creation)
             VALUES (?, ?, ?, ?, ?, 'a_faire', ?, ?, ?, ?)"
        );
        $stmt->execute([
            $titre,
            $description,
            $type,
            $echeance,
            $priorite,
            $idParcelle,
            $idCulture,
            $userId,
            date('Y-m-d H:i:s'),
        ]);
        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('FarmTask::create error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_task_toggle_complete(int $taskId, int $userId, string $role): bool
{
    if ($taskId <= 0) {
        return false;
    }

    try {
        $pdo = Database::connection();
        $sql = "UPDATE taches_agricoles
                SET statut = CASE WHEN statut = 'termine' THEN 'a_faire' ELSE 'termine' END
                WHERE id_tache = ?";
        $params = [$taskId];

        if (!BaseModel::isAdmin($role)) {
            $sql .= ' AND id_agriculteur = ?';
            $params[] = $userId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('FarmTask::toggleComplete error: ' . $e->getMessage());
        throw $e;
    }
}

function farm_task_delete(int $taskId, int $userId, string $role): bool
{
    return BaseModel::deleteOwned('taches_agricoles', 'id_tache', $taskId, $userId, $role);
}

function farm_task_calendar_events(int $userId, string $role, ?array $preloadedTasks = null, ?array $preloadedCrops = null): array
{
    $events = [];
    $tasks = $preloadedTasks ?? farm_task_all_for_user($userId, $role);
    $crops = $preloadedCrops ?? Crop::allForUser($userId, $role);
    $types = farm_task_activity_types();

    foreach ($tasks as $t) {
        $typeKey = $t['type_activite'] ?? 'autre';
        $events[] = [
            'id'           => 'task_' . $t['id_tache'],
            'title'        => $t['titre'],
            'date'         => $t['date_echeance'],
            'type'         => $typeKey,
            'type_label'   => $types[$typeKey]['label'] ?? 'Tâche',
            'icon'         => $types[$typeKey]['icon'] ?? '📋',
            'badge'        => $types[$typeKey]['badge'] ?? 'badge-autre',
            'parcelle'     => $t['parcelle_nom'] ?? 'Exploitation générale',
            'status'       => $t['statut_reel'] ?? 'a_faire',
            'is_completed' => ($t['statut'] ?? '') === 'termine',
        ];
    }

    foreach ($crops as $c) {
        if (!empty($c['date_semis'])) {
            $events[] = [
                'id'           => 'crop_sow_' . $c['id_culture'],
                'title'        => 'Semis : ' . $c['nom_culture'],
                'date'         => $c['date_semis'],
                'type'         => 'semis',
                'type_label'   => 'Semis / Plantation',
                'icon'         => '🌱',
                'badge'        => 'badge-dispo',
                'parcelle'     => $c['parcelle_nom'] ?? 'Parcelle',
                'status'       => 'termine',
                'is_completed' => true,
            ];
        }
        if (!empty($c['date_recolte_prevue'])) {
            $events[] = [
                'id'           => 'crop_harv_' . $c['id_culture'],
                'title'        => 'Récolte prévue : ' . $c['nom_culture'],
                'date'         => $c['date_recolte_prevue'],
                'type'         => 'recolte',
                'type_label'   => 'Récolte programmée',
                'icon'         => '🧺',
                'badge'        => 'badge-reserve',
                'parcelle'     => $c['parcelle_nom'] ?? 'Parcelle',
                'status'       => (strtotime($c['date_recolte_prevue']) < time() && ($c['statut'] ?? '') !== 'Récoltée') ? 'en_retard' : 'a_faire',
                'is_completed' => ($c['statut'] ?? '') === 'Récoltée',
            ];
        }
    }

    usort($events, static fn(array $a, array $b): int => strcmp($a['date'], $b['date']));
    return $events;
}
