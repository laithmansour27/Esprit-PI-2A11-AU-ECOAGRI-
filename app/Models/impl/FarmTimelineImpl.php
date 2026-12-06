<?php

function farm_timeline_for_user(
    int $userId,
    string $role,
    ?int $parcelFilter = null,
    ?array $preloaded = null
): array {
    $timeline = [];

    $plots = $preloaded['plots'] ?? Plot::allForUser($userId, $role);
    foreach ($plots as $p) {
        $pId = (int)$p['id_parcelle'];
        if ($parcelFilter && $pId !== $parcelFilter) {
            continue;
        }
        $timeline[] = [
            'date'         => substr($p['date_creation_format'] ?? date('d/m/Y'), 0, 10),
            'sort_date'    => $p['date_creation'] ?? date('Y-m-d'),
            'type'         => 'parcelle',
            'icon'         => '🌿',
            'badge'        => 'badge-dispo',
            'title'        => 'Enregistrement de la parcelle',
            'description'  => "Enregistrement de « {$p['nom']} » ({$p['surface_valeur']} {$p['unite_surface']}) à {$p['localisation']}. Sol : {$p['type_sol']}.",
            'parcelle_nom' => $p['nom'],
            'id_parcelle'  => $pId,
        ];
    }

    $crops = $preloaded['crops'] ?? Crop::allForUser($userId, $role);
    foreach ($crops as $c) {
        $pId = (int)$c['id_parcelle'];
        if ($parcelFilter && $pId !== $parcelFilter) {
            continue;
        }
        if (!empty($c['date_semis'])) {
            $timeline[] = [
                'date'         => date('d/m/Y', strtotime($c['date_semis'])),
                'sort_date'    => $c['date_semis'],
                'type'         => 'semis',
                'icon'         => '🌱',
                'badge'        => 'badge-dispo',
                'title'        => 'Semis / Mise en place : ' . $c['nom_culture'],
                'description'  => 'Implantation de la culture ' . ($c['variete'] ? "variété « {$c['variete']} »" : '') . " sur « {$c['parcelle_nom']} ». Statut : {$c['statut']}.",
                'parcelle_nom' => $c['parcelle_nom'] ?? 'Parcelle',
                'id_parcelle'  => $pId,
            ];
        }
    }

    $irrigations = $preloaded['irrigations'] ?? FarmIrrigation::allForUser($userId, $role);
    foreach ($irrigations as $ir) {
        $pId = (int)$ir['id_parcelle'];
        if ($parcelFilter && $pId !== $parcelFilter) {
            continue;
        }
        $methodeLabel = FarmIrrigation::methods()[$ir['methode']]['label'] ?? $ir['methode'];
        $timeline[] = [
            'date'         => date('d/m/Y', strtotime($ir['date_irrigation'])),
            'sort_date'    => $ir['date_irrigation'],
            'type'         => 'irrigation',
            'icon'         => '💧',
            'badge'        => 'badge-reserve',
            'title'        => "Irrigation : {$ir['volume_m3']} m³ apportés",
            'description'  => "Méthode : {$methodeLabel}" . (!empty($ir['duree_min']) ? " ({$ir['duree_min']} min)" : '') . (!empty($ir['notes']) ? " — {$ir['notes']}" : ''),
            'parcelle_nom' => $ir['parcelle_nom'] ?? 'Parcelle',
            'id_parcelle'  => $pId,
        ];
    }

    $tasks = $preloaded['tasks'] ?? FarmTask::allForUser($userId, $role);
    foreach ($tasks as $t) {
        $pId = (int)($t['id_parcelle'] ?? 0);
        if ($parcelFilter && $pId !== $parcelFilter) {
            continue;
        }
        $timeline[] = [
            'date'         => date('d/m/Y', strtotime($t['date_echeance'])),
            'sort_date'    => $t['date_echeance'],
            'type'         => 'tache',
            'icon'         => FarmTask::activityTypes()[$t['type_activite']]['icon'] ?? '📋',
            'badge'        => ($t['statut'] === 'termine') ? 'badge-dispo' : 'badge-warning',
            'title'        => 'Intervention : ' . $t['titre'],
            'description'  => 'Statut : ' . (($t['statut'] === 'termine') ? 'Terminé' : 'Programmé') . (!empty($t['description']) ? " — {$t['description']}" : ''),
            'parcelle_nom' => $t['parcelle_nom'] ?? 'Exploitation générale',
            'id_parcelle'  => $pId,
        ];
    }

    $harvests = $preloaded['harvests'] ?? FarmHarvest::allForUser($userId, $role);
    foreach ($harvests as $h) {
        $pId = (int)$h['id_parcelle'];
        if ($parcelFilter && $pId !== $parcelFilter) {
            continue;
        }
        $timeline[] = [
            'date'         => date('d/m/Y', strtotime($h['date_recolte'])),
            'sort_date'    => $h['date_recolte'],
            'type'         => 'recolte',
            'icon'         => '🧺',
            'badge'        => 'badge-vendu',
            'title'        => "Récolte effectuée : {$h['quantite']} {$h['unite']}",
            'description'  => 'Culture : ' . ($h['nom_culture'] ?? 'Générale') . (!empty($h['valeur_estimee_dt']) ? " (Valeur estimée : {$h['valeur_estimee_dt']} DT)" : ''),
            'parcelle_nom' => $h['parcelle_nom'] ?? 'Parcelle',
            'id_parcelle'  => $pId,
        ];
    }

    $expenses = $preloaded['expenses'] ?? FarmExpense::allForUser($userId, $role);
    foreach ($expenses as $e) {
        $pId = (int)($e['id_parcelle'] ?? 0);
        if ($parcelFilter && $pId !== $parcelFilter) {
            continue;
        }
        $catLabel = FarmExpense::categories()[$e['categorie']]['label'] ?? $e['categorie'];
        $timeline[] = [
            'date'         => date('d/m/Y', strtotime($e['date_depense'])),
            'sort_date'    => $e['date_depense'],
            'type'         => 'depense',
            'icon'         => '💰',
            'badge'        => 'badge-autre',
            'title'        => "Dépense engagée : {$e['montant']} DT",
            'description'  => "Poste : {$catLabel}" . (!empty($e['description']) ? " — {$e['description']}" : ''),
            'parcelle_nom' => $e['parcelle_nom'] ?? 'Général',
            'id_parcelle'  => $pId,
        ];
    }

    usort($timeline, static fn(array $a, array $b): int => strcmp($b['sort_date'], $a['sort_date']));
    return $timeline;
}
