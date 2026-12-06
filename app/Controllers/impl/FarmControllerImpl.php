<?php

function farm_extract_plot_payload(): array
{
    return [
        'nom'                  => trim((string)($_POST['nom'] ?? '')),
        'surface'              => (float)($_POST['surface'] ?? 0),
        'unite_surface'        => trim((string)($_POST['unite_surface'] ?? 'ha')),
        'localisation'         => trim((string)($_POST['localisation'] ?? '')),
        'type_sol'             => trim((string)($_POST['type_sol'] ?? 'Limoneux')),
        'type_sol_autre'       => trim((string)($_POST['type_sol_autre'] ?? '')),
        'caracteristiques_sol' => trim((string)($_POST['caracteristiques_sol'] ?? '')),
        'description'          => trim((string)($_POST['description'] ?? '')),
        'statut_irrigation'    => trim((string)($_POST['statut_irrigation'] ?? 'pluviale')),
        'culture_actuelle'     => trim((string)($_POST['culture_actuelle'] ?? '')),
    ];
}

function farm_run_tab_action(callable $action, string $successMessage, string $tab, int $idRequired = -1): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    if (!in_array($user['nom_role'] ?? '', ['agriculteur', 'acheteur', 'administrateur'], true)) {
        Session::flash('error', 'Action non autorisée pour votre rôle.');
        redirect('/module?key=parcelles&tab=' . $tab);
        return;
    }

    if ($idRequired === -1 || $idRequired > 0) {
        try {
            $res = $action($user);
            if ($res === false) {
                Session::flash('error', 'Action impossible ou élément introuvable.');
            } else {
                Session::flash('success', $successMessage);
            }
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
    }

    redirect('/module?key=parcelles&tab=' . $tab);
}

function farm_controller_add_plot(FarmController $controller): void
{
    $user = Auth::requireUser();
    if (!in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)) {
        $controller->flashRedirect('error', 'Seuls les utilisateurs autorisés peuvent enregistrer des parcelles.', '/module?key=parcelles');
        return;
    }
    Auth::csrf();

    $data = farm_extract_plot_payload();
    try {
        $data['image'] = $controller->handleImageUpload('photo', 'parcelles', 'plot');
    } catch (InvalidArgumentException $e) {
        $_SESSION['old_plot_form'] = $_POST;
        $controller->flashRedirect('error', $e->getMessage(), '/module?key=parcelles');
        return;
    }

    try {
        Plot::create($data, (int)$user['id_user']);
        Session::flash('success', "Parcelle « {$data['nom']} » enregistrée avec succès dans votre exploitation !");
    } catch (InvalidArgumentException $e) {
        $_SESSION['old_plot_form'] = $_POST;
        Session::flash('error', $e->getMessage());
    } catch (Throwable $e) {
        $_SESSION['old_plot_form'] = $_POST;
        Session::flash('error', "Erreur lors de l'enregistrement de la parcelle.");
    }

    redirect('/module?key=parcelles');
}

function farm_controller_update_plot(FarmController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $idPlot = (int)($_POST['id_parcelle'] ?? 0);
    if ($idPlot <= 0) {
        $controller->flashRedirect('error', 'Identifiant de parcelle invalide.', '/module?key=parcelles');
    }

    $data = farm_extract_plot_payload();
    try {
        $img = $controller->handleImageUpload('photo', 'parcelles', 'plot');
        if ($img !== null) {
            $data['image'] = $img;
        }
    } catch (InvalidArgumentException $ignore) {
    }

    try {
        $ok = Plot::update($idPlot, $data, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur');
        Session::flash(
            $ok ? 'success' : 'error',
            $ok ? "Informations de la parcelle « {$data['nom']} » mises à jour avec succès !" : 'Échec de la mise à jour de la parcelle.'
        );
    } catch (Throwable $e) {
        Session::flash('error', $e->getMessage());
    }

    redirect('/module?key=parcelles');
}

function farm_controller_delete_plot(FarmController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    $idPlot = (int)($_POST['id_parcelle'] ?? 0);
    if ($idPlot > 0) {
        try {
            $ok = Plot::delete($idPlot, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur');
            Session::flash(
                $ok ? 'success' : 'error',
                $ok ? 'La parcelle a été retirée définitivement de votre exploitation.' : 'Action impossible : vous ne pouvez supprimer que vos propres parcelles.'
            );
        } catch (Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
    }

    redirect('/module?key=parcelles');
}

function farm_controller_add_crop(): void
{
    farm_run_tab_action(
        static fn(array $user) => Crop::create($_POST, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Culture enregistrée avec succès sur la parcelle !',
        'cultures'
    );
}

function farm_controller_update_crop(): void
{
    $idCrop = (int)($_POST['id_culture'] ?? 0);
    farm_run_tab_action(
        static fn(array $user) => Crop::update($idCrop, $_POST, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Culture mise à jour avec succès !',
        'cultures',
        $idCrop
    );
}

function farm_controller_delete_crop(): void
{
    $idCrop = (int)($_POST['id_culture'] ?? 0);
    farm_run_tab_action(
        static fn(array $user) => Crop::delete($idCrop, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'La culture a été supprimée.',
        'cultures',
        $idCrop
    );
}

function farm_controller_add_task(): void
{
    farm_run_tab_action(
        static fn(array $user) => FarmTask::create($_POST, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Tâche agricole programmée avec succès dans votre calendrier !',
        'taches'
    );
}

function farm_controller_toggle_task(): void
{
    $idTask = (int)($_POST['id_tache'] ?? 0);
    $tab = !empty($_POST['redirect_tab']) ? urlencode((string)$_POST['redirect_tab']) : 'taches';
    farm_run_tab_action(
        static fn(array $user) => FarmTask::toggleComplete($idTask, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Statut de la tâche mis à jour.',
        $tab,
        $idTask
    );
}

function farm_controller_delete_task(): void
{
    $idTask = (int)($_POST['id_tache'] ?? 0);
    farm_run_tab_action(
        static fn(array $user) => FarmTask::delete($idTask, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Tâche retirée.',
        'taches',
        $idTask
    );
}

function farm_controller_add_irrigation(): void
{
    farm_run_tab_action(
        static fn(array $user) => FarmIrrigation::create($_POST, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        "Opération d'irrigation enregistrée avec succès dans le journal de bord !",
        'irrigation'
    );
}

function farm_controller_delete_irrigation(): void
{
    $idIrr = (int)($_POST['id_irrigation'] ?? 0);
    farm_run_tab_action(
        static fn(array $user) => FarmIrrigation::delete($idIrr, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        "Ligne d'irrigation supprimée.",
        'irrigation',
        $idIrr
    );
}

function farm_controller_add_expense(): void
{
    farm_run_tab_action(
        static fn(array $user) => FarmExpense::create($_POST, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Dépense agricole comptabilisée avec succès !',
        'finances'
    );
}

function farm_controller_delete_expense(): void
{
    $idExp = (int)($_POST['id_depense'] ?? 0);
    farm_run_tab_action(
        static fn(array $user) => FarmExpense::delete($idExp, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Dépense supprimée du registre.',
        'finances',
        $idExp
    );
}

function farm_controller_add_harvest(): void
{
    farm_run_tab_action(
        static fn(array $user) => FarmHarvest::create($_POST, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Récolte enregistrée avec succès !',
        'recoltes'
    );
}

function farm_controller_delete_harvest(): void
{
    $idHarv = (int)($_POST['id_recolte'] ?? 0);
    farm_run_tab_action(
        static fn(array $user) => FarmHarvest::delete($idHarv, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur'),
        'Fiche de récolte supprimée.',
        'recoltes',
        $idHarv
    );
}

function farm_controller_convert_harvest_to_product(FarmController $controller): void
{
    $user = Auth::requireUser();
    Auth::csrf();

    if (!in_array($user['nom_role'] ?? '', ['agriculteur', 'acheteur', 'administrateur'], true)) {
        $controller->flashRedirect('error', 'Action non autorisée pour votre rôle.', '/module?key=parcelles&tab=recoltes');
        return;
    }

    $idHarv = (int)($_POST['id_recolte'] ?? 0);
    $target = FarmHarvest::find($idHarv, (int)$user['id_user'], $user['nom_role'] ?? 'agriculteur');

    if (!$target || ($user['nom_role'] !== 'administrateur' && (int)$target['id_agriculteur'] !== (int)$user['id_user'])) {
        $controller->flashRedirect('error', 'Récolte introuvable.', '/module?key=parcelles&tab=recoltes');
        return;
    }

    $nomProd = trim((string)($_POST['nom'] ?? '')) ?: ($target['culture_nom'] ?? $target['nom_culture'] ?? 'Produit Récolté');
    $qty = max((float)($_POST['stock'] ?? $target['quantite']), 0.01);
    $unite = trim((string)($_POST['unite'] ?? '')) ?: ($target['unite'] ?? 'kg');
    $localisation = trim((string)($_POST['lieu'] ?? '')) ?: ($target['parcelle_nom'] ?? 'Tunisie');
    $categorie = trim((string)($_POST['categorie'] ?? ''));
    $sousCategorie = trim((string)($_POST['sous_categorie'] ?? ''));
    if (empty($categorie)) {
        $categorie = 'Produits agricoles';
    }
    $resolvedCat = Category::normalizeSelection($categorie, $sousCategorie);
    if (!$resolvedCat) {
        $categorie = 'Produits agricoles';
        $sousCategorie = 'Légumes';
    } else {
        $categorie = $resolvedCat['categorie'];
        $sousCategorie = $resolvedCat['sous_categorie'] ?? ($sousCategorie !== '' ? $sousCategorie : 'Légumes');
    }
    $prix = (float)($_POST['prix'] ?? 0);
    if ($prix <= 0) {
        $prix = 2.50;
    }
    $desc = trim((string)($_POST['description'] ?? ''));
    if (empty($desc)) {
        $qualLabel = FarmHarvest::qualityGrades()[$target['qualite']]['label'] ?? 'Standard';
        $desc = "Récolte certifiée de l'exploitation provenant de la parcelle « " . ($target['parcelle_nom'] ?? 'Parcelle') . " ». Qualité : {$qualLabel}.";
    }

    try {
        $imageName = $controller->handleImageUpload('image', 'products', 'product');
    } catch (InvalidArgumentException $e) {
        $controller->flashRedirect('error', $e->getMessage(), '/module?key=parcelles&tab=recoltes');
        return;
    }

    try {
        Product::create([
            'nom'               => $nomProd,
            'id_categorie'      => $resolvedCat['id_categorie'] ?? null,
            'id_sous_categorie' => $resolvedCat['id_sous_categorie'] ?? null,
            'categorie'         => $categorie,
            'famille_categorie' => $resolvedCat['famille_categorie'] ?? 'produits_agricoles',
            'sous_categorie'    => $sousCategorie,
            'description'       => $desc,
            'prix'           => $prix,
            'stock'          => $qty,
            'unite'          => $unite,
            'image'          => $imageName,
            'telephone'      => $user['telephone'] ?? '+216 98 000 000',
            'localisation'   => $localisation,
            'statut'         => 'valide',
            'disponibilite'  => 'disponible',
            'id_agriculteur' => (int)$target['id_agriculteur'],
        ]);

        $controller->flashRedirect('success', "Récolte transformée en annonce Marketplace avec succès ! ({$nomProd} - {$qty} {$unite} à {$prix} DT).", '/module?key=marketplace');
    } catch (Throwable $e) {
        $controller->flashRedirect('error', 'Erreur lors de la publication : ' . $e->getMessage(), '/module?key=parcelles&tab=recoltes');
    }
}

function farm_controller_export_csv(): void
{
    $user = Auth::requireUser();
    $type = $_GET['export'] ?? 'parcelles';
    $userId = (int)$user['id_user'];
    $role = $user['nom_role'] ?? 'agriculteur';

    $filename = "ecoagri_{$type}_" . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header("Content-Disposition: attachment; filename=\"{$filename}\"");
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

    if ($type === 'parcelles') {
        fputcsv($out, ['ID', 'Nom Parcelle', 'Surface Déclarée', 'Unité', 'Surface (ha)', 'Localisation', 'Type de Sol', 'Statut Irrigation', 'Culture en Place']);
        foreach (Plot::allForUser($userId, $role) as $item) {
            fputcsv($out, [
                $item['id_parcelle'], $item['nom'], $item['surface_valeur'], $item['unite_surface'],
                $item['surface_ha'], $item['localisation'], $item['type_sol'], $item['statut_irrigation'], $item['culture_actuelle'],
            ]);
        }
    } elseif ($type === 'cultures') {
        fputcsv($out, ['ID', 'Nom Culture', 'Variété', 'Parcelle', 'Date Semis', 'Date Récolte Prévue', 'Statut', 'Surface Occupée (ha)']);
        foreach (Crop::allForUser($userId, $role) as $item) {
            fputcsv($out, [
                $item['id_culture'], $item['nom_culture'], $item['variete'] ?? '', $item['parcelle_nom'] ?? '',
                $item['date_semis'] ?? '', $item['date_recolte_prevue'] ?? '', $item['statut'], $item['superficie_occupee_ha'] ?? '',
            ]);
        }
    } elseif ($type === 'recoltes') {
        fputcsv($out, ['ID', 'Date Récolte', 'Culture', 'Parcelle', 'Quantité', 'Unité', 'Qualité', 'Valeur Estimée (DT)', 'Notes']);
        foreach (FarmHarvest::allForUser($userId, $role) as $item) {
            fputcsv($out, [
                $item['id_recolte'], $item['date_recolte'], $item['nom_culture'] ?? '', $item['parcelle_nom'] ?? '',
                $item['quantite'], $item['unite'], $item['qualite'], $item['valeur_estimee_dt'] ?? '', $item['notes'] ?? '',
            ]);
        }
    } elseif ($type === 'depenses') {
        fputcsv($out, ['ID', 'Date Dépense', 'Catégorie', 'Montant (DT)', 'Parcelle', 'Description']);
        foreach (FarmExpense::allForUser($userId, $role) as $item) {
            fputcsv($out, [
                $item['id_depense'], $item['date_depense'],
                FarmExpense::categories()[$item['categorie']]['label'] ?? $item['categorie'],
                $item['montant'], $item['parcelle_nom'] ?? 'Général', $item['description'] ?? '',
            ]);
        }
    }

    fclose($out);
    exit;
}
