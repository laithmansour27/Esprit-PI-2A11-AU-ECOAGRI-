<?php
// Extended Marketplace unit tests: update, status toggle, duplicate, order, public listings
require_once __DIR__ . '/../app/bootstrap.php';

echo "=== DÉBUT DES TESTS MARKETPLACE ÉTENDUS ===\n";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$existingFarmer = User::byEmail('agriculteur@ecoagri.tn');
$farmerId = $existingFarmer ? (int)$existingFarmer['id_user'] : 4;

$_SESSION['user'] = [
    'id_user' => $farmerId,
    'nom' => 'Hédi Mabrouk',
    'nom_role' => 'agriculteur',
    'telephone' => '+216 98 111 222',
];

// 1. Test create product
$prodId = Product::create([
    'nom' => 'Pommes de terre Spunta',
    'categorie' => 'Légumes',
    'description' => 'Récolte fraîche de Béja, calibre moyen, excellente conservation.',
    'prix' => 1.80,
    'stock' => 500,
    'unite' => 'kg',
    'localisation' => 'Béja',
    'telephone' => '+216 98 111 222',
    'disponibilite' => 'disponible',
    'id_agriculteur' => $farmerId,
]);

assert($prodId > 0, "Product must be created with a positive ID");
echo "PASS: Création d'un produit agricole (ID: $prodId)\n";

// 2. Test update product
$updated = Product::update($prodId, [
    'nom' => 'Pommes de terre Spunta Extra',
    'categorie' => 'Légumes',
    'description' => 'Récolte fraîche de Béja calibre supérieur sélectionné.',
    'prix' => 2.10,
    'stock' => 450,
    'unite' => 'kg',
    'localisation' => 'Béja',
    'telephone' => '+216 98 111 222',
    'disponibilite' => 'reserve',
], $farmerId, 'agriculteur');

assert($updated === true, "Product update must return true");
$fetchUpdated = Product::find($prodId);
assert($fetchUpdated !== null, "Product must be retrievable");
assert(str_contains($fetchUpdated['Produit'] ?? $fetchUpdated['nom'], 'Extra'), "Product name must be updated");
assert(($fetchUpdated['Disponibilite'] ?? '') === 'reserve', "Product availability must be 'reserve'");
echo "PASS: Modification d'une annonce (nom, prix, disponibilité)\n";

// 3. Test updateStatus
$statusOk = Product::updateStatus($prodId, 'vendu', $farmerId, 'agriculteur');
assert($statusOk === true, "updateStatus must return true");
$fetchStatus = Product::find($prodId);
assert(($fetchStatus['Disponibilite'] ?? '') === 'vendu', "Product availability must be 'vendu'");
echo "PASS: Basculement rapide du statut de disponibilité (disponible -> reserve -> vendu)\n";

// 4. Test duplicate product
$dupId = Product::duplicate($prodId, $farmerId, 'agriculteur');
assert($dupId > 0, "Duplicate product must return a positive ID");
$fetchDup = Product::find($dupId);
assert($fetchDup !== null, "Duplicated product must exist");
assert(str_contains($fetchDup['Produit'] ?? $fetchDup['nom'], '(Copie)'), "Duplicated product name must contain '(Copie)'");
echo "PASS: Duplication d'une annonce agricole pour publication rapide\n";

// 5. Test public listings retrieval
$publicList = Product::allPublic(5);
assert(is_array($publicList), "allPublic must return an array");
echo "PASS: Récupération des annonces publiques pour la vitrine d'accueil\n";

// Cleanup test products
Product::delete($prodId, $farmerId, 'agriculteur');
Product::delete($dupId, $farmerId, 'agriculteur');

echo "=== TOUS LES TESTS MARKETPLACE ÉTENDUS ONT RÉUSSI (5/5) ===\n";
