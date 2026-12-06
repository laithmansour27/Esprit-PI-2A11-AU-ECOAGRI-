<?php

function base_model_is_global_role(string $role): bool
{
    return in_array($role, ['administrateur', 'conseiller'], true);
}

function base_model_is_admin(string $role): bool
{
    return $role === 'administrateur';
}

function base_model_allowed_owned_tables(): array
{
    return [
        'taches_agricoles'   => 'id_tache',
        'irrigations'        => 'id_irrigation',
        'depenses_agricoles' => 'id_depense',
        'recoltes'           => 'id_recolte',
    ];
}

function base_model_require_owned_plot(int $plotId, int $userId, string $role = 'agriculteur'): array
{
    $plot = Plot::find($plotId);
    if (!$plot) {
        throw new InvalidArgumentException('La parcelle sélectionnée est introuvable.');
    }
    if (!base_model_is_admin($role) && (int)($plot['id_agriculteur'] ?? 0) !== $userId) {
        throw new RuntimeException("Accès refusé : cette parcelle n'appartient pas à votre exploitation.");
    }
    return $plot;
}

function base_model_delete_owned(string $table, string $pkColumn, int $id, int $userId, string $role): bool
{
    $allowed = base_model_allowed_owned_tables();
    if (!isset($allowed[$table]) || $allowed[$table] !== $pkColumn) {
        throw new InvalidArgumentException('Cible de suppression non autorisée.');
    }
    if ($id <= 0) {
        return false;
    }

    try {
        $pdo = Database::connection();
        $sql = "DELETE FROM {$table} WHERE {$pkColumn} = :id";
        $params = [':id' => $id];

        if (!base_model_is_admin($role)) {
            $sql .= ' AND id_agriculteur = :id_agriculteur';
            $params[':id_agriculteur'] = $userId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("BaseModel::deleteOwned ({$table}) error: " . $e->getMessage());
        throw $e;
    }
}
