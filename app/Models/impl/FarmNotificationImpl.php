<?php

function farm_notification_for_user(int $userId, string $role, ?array $preloadedCrops = null, ?array $preloadedTasks = null): array
{
    $notifications = [];
    $today = date('Y-m-d');
    $twoWeeks = date('Y-m-d', strtotime('+14 days'));

    $crops = $preloadedCrops ?? Crop::allForUser($userId, $role);
    foreach ($crops as $c) {
        $recDate = $c['date_recolte_prevue'] ?? null;
        $st = $c['statut'] ?? '';
        if ($recDate && in_array($st, ['En cours', 'Planifiée'], true)) {
            if ($recDate < $today) {
                $notifications[] = [
                    'type'    => 'warning',
                    'icon'    => '🧺',
                    'title'   => 'Récolte en retard : ' . ($c['nom_culture'] ?? 'Culture'),
                    'message' => "La récolte prévue pour le {$recDate} sur la parcelle « " . ($c['parcelle_nom'] ?? 'Parcelle') . " » est arrivée à échéance.",
                    'tab'     => 'cultures',
                    'date'    => $recDate,
                    'level'   => 'urgent',
                ];
            } elseif ($recDate <= $twoWeeks) {
                $daysRemaining = round((strtotime($recDate) - strtotime($today)) / 86400);
                $notifications[] = [
                    'type'    => 'info',
                    'icon'    => '📅',
                    'title'   => 'Récolte imminente : ' . ($c['nom_culture'] ?? 'Culture'),
                    'message' => "Récolte estimée dans {$daysRemaining} jour(s) ({$recDate}) sur « " . ($c['parcelle_nom'] ?? 'Parcelle') . " ». Préparez le matériel et la logistique.",
                    'tab'     => 'cultures',
                    'date'    => $recDate,
                    'level'   => 'normal',
                ];
            }
        }
    }

    $tasks = $preloadedTasks ?? FarmTask::allForUser($userId, $role);
    foreach ($tasks as $t) {
        $echeance = $t['date_echeance'] ?? null;
        $st = $t['statut'] ?? '';
        if ($st !== 'termine' && $echeance) {
            if ($echeance < $today) {
                $notifications[] = [
                    'type'    => 'danger',
                    'icon'    => '⚠️',
                    'title'   => 'Tâche en retard : ' . ($t['titre'] ?? 'Tâche'),
                    'message' => "La tâche « " . ($t['titre'] ?? '') . " » programmée pour le {$echeance} n'est pas encore finalisée.",
                    'tab'     => 'taches',
                    'date'    => $echeance,
                    'level'   => 'urgent',
                ];
            } elseif ($echeance === $today) {
                $notifications[] = [
                    'type'    => 'today',
                    'icon'    => '⚡',
                    'title'   => 'À réaliser aujourd’hui : ' . ($t['titre'] ?? 'Tâche'),
                    'message' => 'Priorité ' . ($t['priorite'] ?? 'moyenne') . " sur la parcelle « " . ($t['parcelle_nom'] ?? 'Général') . ' ».',
                    'tab'     => 'taches',
                    'date'    => $echeance,
                    'level'   => 'important',
                ];
            }
        }
    }

    return $notifications;
}
