<?php
// Agricultural Land/Plot Management Test Suite (Gestion des parcelles)
// Run with: php -n tests/plot_test.php

session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__).'/app/bootstrap.php';

echo "=== DÉBUT DES TESTS GESTION DES PARCELLES AGRICOLES ===\n";

// 1. Soil Types & Surface Units
$soilTypes = Plot::soilTypes();
if (!isset($soilTypes['Argileux'], $soilTypes['Limoneux'], $soilTypes['Sableux'], $soilTypes['Calcaire'], $soilTypes['Humifère'])) {
    throw new RuntimeException("Missing standard agricultural soil types");
}
echo "PASS: Types de sols agricoles tunisiens validés\n";

$units = Plot::surfaceUnits();
if (!isset($units['ha'], $units['m²'])) {
    throw new RuntimeException("Missing surface measurement units (ha, m²)");
}
echo "PASS: Unités de superficie conformes (ha, m²)\n";

// 2. Validation Checks on Creation
$farmerUser = User::byEmail('agriculteur@ecoagri.tn');
$buyerUser = User::byEmail('acheteur@ecoagri.tn');
if (!$farmerUser || !$buyerUser) {
    throw new RuntimeException("Demo farmer/buyer users must exist in MySQL");
}
$farmerId = (int)$farmerUser['id_user'];
$otherFarmerId = (int)$buyerUser['id_user'];
try {
    Plot::create([
        'nom' => 'P', // Too short
        'surface' => 10,
        'unite_surface' => 'ha',
        'localisation' => 'Béja',
    ], $farmerId);
    throw new RuntimeException("Should have rejected plot with name < 2 chars");
} catch (InvalidArgumentException $e) {
    echo "PASS: Rejet du nom de parcelle trop court\n";
}

try {
    Plot::create([
        'nom' => 'Parcelle Test',
        'surface' => -5, // Invalid negative surface
        'unite_surface' => 'ha',
        'localisation' => 'Béja',
    ], $farmerId);
    throw new RuntimeException("Should have rejected negative surface");
} catch (InvalidArgumentException $e) {
    echo "PASS: Rejet d'une superficie négative ou nulle\n";
}

try {
    Plot::create([
        'nom' => 'Parcelle Test',
        'surface' => 10,
        'unite_surface' => 'ha',
        'localisation' => '   ', // Empty location
    ], $farmerId);
    throw new RuntimeException("Should have rejected empty location");
} catch (InvalidArgumentException $e) {
    echo "PASS: Rejet d'une localisation vide\n";
}

// 3. Creating Valid Plots
$plotId1 = Plot::create([
    'nom' => 'Parcelle Test Oued Medjerda',
    'surface' => 12.50,
    'unite_surface' => 'ha',
    'localisation' => 'Tébourba, Manouba',
    'type_sol' => 'Alluvial',
    'caracteristiques_sol' => 'pH 7.2, meuble et profond, alluvions fertiles',
    'statut_irrigation' => 'goutte_a_goutte',
    'culture_actuelle' => 'Tomates de plein champ',
    'description' => 'Parcelle principale d’exploitation avec station de pompage'
], $farmerId);

if ($plotId1 <= 0) {
    throw new RuntimeException("Failed to create plot 1");
}
echo "PASS: Création d'une parcelle valide en hectares (ID: $plotId1)\n";

// Create second plot with m² unit (conversion test)
$plotId2 = Plot::create([
    'nom' => 'Parcelle Pépinière et Fourrage',
    'surface' => 25000, // 25,000 m² = 2.5 ha
    'unite_surface' => 'm²',
    'localisation' => 'Testour, Béja',
    'type_sol' => 'Limoneux',
    'caracteristiques_sol' => 'pH 7.5, sol franc très équilibré',
    'statut_irrigation' => 'aspersion',
    'culture_actuelle' => 'Luzerne et trèfle'
], $farmerId);

$createdPlot2 = Plot::find($plotId2);
if (!$createdPlot2 || abs((float)$createdPlot2['surface_ha'] - 2.50) > 0.01) {
    throw new RuntimeException("Conversion m² to ha failed: expected 2.50 ha, got " . ($createdPlot2['surface_ha'] ?? 'null'));
}
echo "PASS: Conversion automatique m² -> hectares vérifiée (25 000 m² = 2.50 ha)\n";

// 4. Retrieving & KPI Stats Calculation
$farmerPlots = Plot::allForUser($farmerId, 'agriculteur');
if (count($farmerPlots) < 2) {
    throw new RuntimeException("Farmer should have at least 2 plots");
}

$stats = Plot::stats($farmerPlots);
if ($stats['total_parcelles'] < 2 || $stats['total_surface_ha'] < 15.0) {
    throw new RuntimeException("KPI stats calculation incorrect");
}
echo "PASS: Calcul des indicateurs agronomiques (Parcelles: {$stats['total_parcelles']}, Surface: {$stats['total_surface_ha']} ha, Irrigation: {$stats['irrigation_pct']}%)\n";

// 5. Ownership Security on Update
try {
    Plot::update($plotId1, [
        'nom' => 'Piratage de parcelle',
        'surface' => 10,
        'unite_surface' => 'ha',
        'localisation' => 'Autre lieu'
    ], $otherFarmerId, 'agriculteur');
    throw new RuntimeException("Should have rejected unauthorized update from other farmer");
} catch (RuntimeException $e) {
    echo "PASS: Contrôle d'accès strict : tentative de modification par un autre agriculteur bloquée\n";
}

// Authorized update by owner
$updateSuccess = Plot::update($plotId1, [
    'nom' => 'Parcelle Oued Medjerda — Mise à jour',
    'surface' => 15.00,
    'unite_surface' => 'ha',
    'localisation' => 'Tébourba Nord, Manouba',
    'type_sol' => 'Alluvial',
    'caracteristiques_sol' => 'pH 7.3, excellent drainage',
    'statut_irrigation' => 'goutte_a_goutte',
    'culture_actuelle' => 'Oliviers et maraîchage'
], $farmerId, 'agriculteur');

if (!$updateSuccess) {
    throw new RuntimeException("Owner update failed");
}
$updatedPlot1 = Plot::find($plotId1);
if ($updatedPlot1['nom'] !== 'Parcelle Oued Medjerda — Mise à jour' || (float)$updatedPlot1['surface_ha'] !== 15.00) {
    throw new RuntimeException("Updated values not reflected");
}
echo "PASS: Modification réussie de la parcelle par son propriétaire légitime\n";

// 6. Ownership Security on Deletion
try {
    Plot::delete($plotId1, $otherFarmerId, 'agriculteur');
    throw new RuntimeException("Should have rejected unauthorized deletion from other farmer");
} catch (RuntimeException $e) {
    echo "PASS: Contrôle d'accès strict : tentative de suppression par un autre agriculteur bloquée\n";
}

$deleteSuccess = Plot::delete($plotId1, $farmerId, 'agriculteur');
if (!$deleteSuccess) {
    throw new RuntimeException("Owner deletion failed");
}
Plot::delete($plotId2, $farmerId, 'agriculteur');
$afterDelete = Plot::find($plotId1);
if ($afterDelete !== null) {
    throw new RuntimeException("Plot should be deleted");
}
echo "PASS: Suppression sécurisée de la parcelle par son propriétaire\n";

// 7. Full Controller & View Dispatch
$_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
$_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php?route=/module&key=parcelles';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTPS'] = '';
$_GET['route'] = '/module';
$_GET['key'] = 'parcelles';
$_SESSION['user'] = [
    'id_user' => $farmerId,
    'nom' => 'Mohamed Ben Ali (Agriculteur)',
    'nom_role' => 'agriculteur',
    'email' => 'agriculteur@ecoagri.tn'
];

ob_start();
(new Router(require dirname(__DIR__).'/app/routes.php'))->dispatch();
$html = ob_get_clean();

if (str_contains($html, 'Fatal error:') || str_contains($html, 'Warning:')) {
    throw new RuntimeException("PHP error rendered in /module?key=parcelles: " . substr($html, 0, 500));
}
if (!str_contains($html, 'plots-section') || !str_contains($html, 'plot-kpi-ribbon')) {
    throw new RuntimeException("Parcelles markup missing required plots-section or KPI ribbon");
}
if (!str_contains($html, 'plotCardsGrid') || !str_contains($html, 'plotDetailModal') || !str_contains($html, 'plotEditModal')) {
    throw new RuntimeException("Parcelles markup missing cards grid or modals");
}
if (!str_contains($html, 'action="/ecoagri/public/index.php?route=%2Fparcelles%2Fajouter"')) {
    throw new RuntimeException("Parcelles markup missing creation form action");
}

echo "PASS: Module /module?key=parcelles rendu avec succès avec KPI, formulaires et modales (agriculteur)\n";

// 8. Buyer Publishing & Consultation Access Test
$_SESSION['user'] = $buyerUser;

ob_start();
(new Router(require dirname(__DIR__).'/app/routes.php'))->dispatch();
$buyerHtml = ob_get_clean();

if (str_contains($buyerHtml, 'Fatal error:') || str_contains($buyerHtml, 'Warning:')) {
    throw new RuntimeException("PHP error for buyer in /module?key=parcelles");
}
if (!str_contains($buyerHtml, 'plots-section') || !str_contains($buyerHtml, 'plot-kpi-ribbon')) {
    throw new RuntimeException("Buyer parcelles markup missing required plots-section or KPI ribbon");
}
if (!str_contains($buyerHtml, 'id="togglePlotFormBtn"')) {
    throw new RuntimeException("Buyer parcelles missing plot registration button");
}
if (!str_contains($buyerHtml, 'id="plotCreateForm"')) {
    throw new RuntimeException("Buyer parcelles missing plot creation form");
}

// Buyer creates a parcel
$buyerPlotId = Plot::create([
    'nom' => 'Terre Partenariale — Acheteur',
    'surface' => 5.2,
    'unite_surface' => 'ha',
    'localisation' => 'Bizerte',
    'type_sol' => 'Alluvial',
    'statut_irrigation' => 'goutte_a_goutte',
    'culture_actuelle' => 'Agrumes & Maraîchage',
    'description' => 'Parcelle enregistrée par le profil acheteur.'
], $otherFarmerId);

if ($buyerPlotId <= 0) {
    throw new RuntimeException("Buyer plot creation failed");
}

// Buyer updates their own parcel
$buyerUpdate = Plot::update($buyerPlotId, [
    'nom' => 'Terre Partenariale — Acheteur Modifiée',
    'surface' => 6.0,
    'unite_surface' => 'ha',
    'localisation' => 'Bizerte Centre',
    'type_sol' => 'Alluvial',
    'statut_irrigation' => 'goutte_a_goutte',
    'culture_actuelle' => 'Agrumes Certifiés',
    'description' => 'Mise à jour effectuée avec succès.'
], $otherFarmerId, 'acheteur');

if (!$buyerUpdate) {
    throw new RuntimeException("Buyer plot update failed");
}

// Clean up
Plot::delete($buyerPlotId, $otherFarmerId, 'acheteur');

echo "PASS: Publication, modification et consultation des parcelles autorisées avec succès pour l'acheteur\n";
echo "=== TOUS LES TESTS GESTION DES PARCELLES ONT RÉUSSI (100%) ===\n";
