<?php
declare(strict_types=1);

session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__).'/app/bootstrap.php';

echo "=== ECOAGRI ADVANCED FARM MANAGEMENT INTEGRATION TEST ===\n";

$db = Database::connection();

// 1. Get or create test farmer user
$stmt = $db->query("SELECT id_user, nom_role FROM utilisateurs u JOIN roles r ON u.id_role = r.id_role WHERE r.nom_role = 'agriculteur' LIMIT 1");
$farmer = $stmt->fetch();
if (!$farmer) {
    die("Error: No farmer found for testing.\n");
}
$farmerId = (int)$farmer['id_user'];
echo "✓ Using test farmer ID: $farmerId\n";

// 2. Ensure test plot exists
$plotData = [
    'nom' => 'Parcelle Test Excellence',
    'localisation' => 'Béja',
    'surface' => 5.5,
    'unite_surface' => 'ha',
    'type_sol' => 'argileux',
    'statut_irrigation' => 'irriguee',
    'culture_actuelle' => 'Blé dur',
    'caracteristiques_sol' => 'Riche en matière organique, pH 7.2',
    'description' => 'Parcelle expérimentale de test unitaire'
];
$plotId = Plot::create($plotData, $farmerId);
assert($plotId > 0, "Failed to create test plot");
echo "✓ Test plot created (ID: $plotId)\n";

// 3. Test Crop Model
$cropData = [
    'id_parcelle' => $plotId,
    'id_agriculteur' => $farmerId,
    'nom_culture' => 'Blé dur Karim',
    'variete' => 'Karim Certifié',
    'date_semis' => date('Y-m-d', strtotime('-30 days')),
    'date_recolte_prevue' => date('Y-m-d', strtotime('+10 days')), // Imminent harvest (<= 14 days)
    'statut' => 'En cours',
    'superficie_occupee_ha' => 4.0
];
$cropId = Crop::create($cropData, $farmerId);
assert($cropId > 0, "Failed to create crop");
echo "✓ Crop created (ID: $cropId)\n";

$cropFound = Crop::find($cropId);
assert($cropFound !== null && $cropFound['nom_culture'] === 'Blé dur Karim', "Crop find failed");
echo "✓ Crop retrieved successfully\n";

$cropsList = Crop::allForUser($farmerId, 'agriculteur');
assert(count($cropsList) >= 1, "Crops list count failed");
$cropStats = Crop::stats($cropsList);
assert($cropStats['en_cours'] >= 1, "Crop stats en_cours failed");
assert($cropStats['recoltes_prevues'] >= 1, "Crop stats recoltes_prevues failed");
echo "✓ Crop stats aggregated: Total={$cropStats['total_cultures']}, En cours={$cropStats['en_cours']}, Récoltes prévues={$cropStats['recoltes_prevues']}\n";

// 4. Test FarmTask Model
$taskData = [
    'id_agriculteur' => $farmerId,
    'id_parcelle' => $plotId,
    'titre' => 'Épandage engrais azoté ammonitrate',
    'type_activite' => 'fertilisation',
    'date_echeance' => date('Y-m-d', strtotime('-2 days')), // Overdue task
    'priorite' => 'haute',
    'notes' => 'Apport d\'appoint avant la pluie'
];
$taskId = FarmTask::create($taskData, $farmerId);
assert($taskId > 0, "Failed to create farm task");
echo "✓ FarmTask created (ID: $taskId)\n";

$tasksList = FarmTask::allForUser($farmerId, 'agriculteur');
assert(count($tasksList) >= 1, "Tasks list failed");
// Check overdue status normalization
$overdueFound = false;
foreach ($tasksList as $t) {
    if ((int)$t['id_tache'] === $taskId) {
        assert($t['statut_reel'] === 'en_retard', "Task overdue calculation failed: " . $t['statut_reel']);
        $overdueFound = true;
        break;
    }
}
assert($overdueFound, "Created task not found in list");
echo "✓ Task status correctly calculated as 'en_retard'\n";

// Toggle task to completed
FarmTask::toggleComplete($taskId, $farmerId, 'agriculteur');
$taskToggled = FarmTask::find($taskId);
assert($taskToggled['statut'] === 'termine', "Task toggle failed");
echo "✓ Task toggled to 'termine'\n";

// Calendar events aggregator
$calEvents = FarmTask::calendarEvents($farmerId, 'agriculteur');
assert(count($calEvents) >= 2, "Calendar events aggregator failed (expected at least 2: crop semis + crop recolte + task)");
echo "✓ Calendar events aggregated: " . count($calEvents) . " events\n";

// 5. Test FarmIrrigation Model
$irrigData = [
    'id_parcelle' => $plotId,
    'id_agriculteur' => $farmerId,
    'date_irrigation' => date('Y-m-d'),
    'volume_eau_m3' => 85.5,
    'duree_minutes' => 180,
    'methode' => 'goutte_a_goutte',
    'cout_estime_dt' => 38.50,
    'notes' => 'Irrigation de fin de cycle'
];
$irrigId = FarmIrrigation::create($irrigData, $farmerId);
assert($irrigId > 0, "Failed to create irrigation");
echo "✓ Irrigation record created (ID: $irrigId)\n";

$irrigList = FarmIrrigation::allForUser($farmerId, 'agriculteur');
$irrigStats = FarmIrrigation::stats($irrigList);
assert($irrigStats['volume_total_m3'] >= 85.5, "Irrigation volume calculation failed");
assert($irrigStats['total_interventions'] >= 1, "Irrigation count failed");
echo "✓ Irrigation stats: Total Volume={$irrigStats['volume_total_m3']} m³, Interventions={$irrigStats['total_interventions']}\n";

// 6. Test FarmExpense Model
$expData = [
    'id_agriculteur' => $farmerId,
    'id_parcelle' => $plotId,
    'categorie' => 'engrais',
    'montant_dt' => 450.00,
    'date_depense' => date('Y-m-d'),
    'description' => 'Achat 10 sacs ammonitrate 33.5%',
    'fournisseur' => 'Société Centrale d\'Engrais',
    'notes' => 'Facture F-2026/89'
];
$expId = FarmExpense::create($expData, $farmerId);
assert($expId > 0, "Failed to create farm expense");
echo "✓ FarmExpense created (ID: $expId)\n";

$expList = FarmExpense::allForUser($farmerId, 'agriculteur');
assert(count($expList) >= 1, "Expense list failed");
echo "✓ Expense retrieved: " . count($expList) . " expenses\n";

// 7. Test FarmHarvest Model & Marketplace Bridge
$harvestData = [
    'id_parcelle' => $plotId,
    'id_culture' => $cropId,
    'id_agriculteur' => $farmerId,
    'date_recolte' => date('Y-m-d'),
    'quantite' => 1500.00,
    'unite' => 'kg',
    'qualite' => 'extra',
    'rendement_kg_ha' => 375.0,
    'prix_unitaire_estime' => 1.400,
    'notes' => 'Grains dorés de très haute qualité'
];
$harvestId = FarmHarvest::create($harvestData, $farmerId);
assert($harvestId > 0, "Failed to create harvest");
echo "✓ Harvest record created (ID: $harvestId)\n";

$harvestList = FarmHarvest::allForUser($farmerId, 'agriculteur');
$harvestStats = FarmHarvest::stats($harvestList);
assert($harvestStats['total_kg_estime'] >= 1500, "Harvest total kg failed");
assert($harvestStats['valeur_estimee_totale'] >= 2100, "Harvest market valuation failed");
echo "✓ Harvest stats: Volume={$harvestStats['total_kg_estime']} kg, Valeur={$harvestStats['valeur_estimee_totale']} DT\n";

// Financial summary calculation
$financialSummary = FarmExpense::financialSummary($expList, $harvestList);
assert($financialSummary['total_depenses'] >= 450.00, "Financial summary expenses failed");
assert($financialSummary['recettes_estimees'] >= 2100.00, "Financial summary revenue failed");
assert($financialSummary['marge_nette'] > 0, "Financial summary net margin failed");
assert($financialSummary['rentable'] === true, "Financial summary profitability failed");
echo "✓ Financial summary: Dépenses={$financialSummary['total_depenses']} DT, Recettes={$financialSummary['recettes_estimees']} DT, Marge={$financialSummary['marge_nette']} DT (Rentable: Oui)\n";

// Convert Harvest to Marketplace Listing (Bridge test)
$productData = [
    'nom' => 'Blé dur Karim extra récolté',
    'categorie' => 'Céréales',
    'prix' => 1.400,
    'stock' => 1500,
    'unite' => 'kg',
    'lieu' => 'Béja',
    'description' => 'Blé dur directement de notre parcelle. Qualité Extra.',
    'image' => null
];
$listingSuccess = FarmHarvest::toProduct($harvestId, $farmerId, $productData);
assert($listingSuccess, "Bridge conversion harvest to product failed");
echo "✓ Harvest successfully published to Marketplace as active listing\n";

// 8. Test WeatherService
$weather = WeatherService::forRegion('Béja');
assert(isset($weather['temp'], $weather['humidity'], $weather['advice']), "WeatherService for Béja failed");
assert(isset($weather['advice']['traitement'], $weather['advice']['irrigation']), "WeatherService advice missing");
echo "✓ WeatherService active for Béja: Temp={$weather['temp']}°C, Advice={$weather['advice']['traitement']['text']}\n";

// 9. Test Smart Notifications
$notifs = FarmNotification::forUser($farmerId, 'agriculteur');
assert(count($notifs) >= 1, "Farm notifications empty (should have detected imminent harvest or task)");
echo "✓ Farm notifications generated: " . count($notifs) . " active alerts\n";
foreach ($notifs as $n) {
    echo "  - [{$n['type']}] {$n['message']}\n";
}

// 10. Test Unified Agricultural Timeline
$timeline = FarmTimeline::forUser($farmerId, 'agriculteur');
assert(count($timeline) >= 4, "Farm timeline aggregator failed (expected at least 4 items: crop, task, irrigation, expense, harvest)");
echo "✓ Unified farm timeline contains " . count($timeline) . " historical chronological entries\n";

// Clean up test records
$db->prepare("DELETE FROM produits WHERE nom = 'Blé dur Karim extra récolté' AND id_agriculteur = ?")->execute([$farmerId]);
$db->prepare("DELETE FROM recoltes WHERE id_recolte = ?")->execute([$harvestId]);
$db->prepare("DELETE FROM depenses_agricoles WHERE id_depense = ?")->execute([$expId]);
$db->prepare("DELETE FROM irrigations WHERE id_irrigation = ?")->execute([$irrigId]);
$db->prepare("DELETE FROM taches_agricoles WHERE id_tache = ?")->execute([$taskId]);
$db->prepare("DELETE FROM cultures WHERE id_culture = ?")->execute([$cropId]);
$db->prepare("DELETE FROM parcelles WHERE id_parcelle = ?")->execute([$plotId]);
echo "✓ Test fixtures cleaned up successfully\n";

echo "\n>>> ALL ADVANCED FARM MANAGEMENT TESTS PASSED WITH 100% SUCCESS <<<\n";
