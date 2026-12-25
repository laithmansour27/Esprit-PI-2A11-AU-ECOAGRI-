<?php
// Test suite for Marketplace Comments and Reviews
session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__) . '/app/bootstrap.php';

echo "=== Running Comment Controller Tests ===\n";

$uc = new MarketplaceController();
$pc = new MarketplaceController();
$mc = new MarketplaceController();

$buyerUser = $uc->byEmail('acheteur@ecoagri.tn');
$farmerUser = $uc->byEmail('agriculteur@ecoagri.tn');
$buyerId = (int)$buyerUser['id_user'];
$otherUserId = (int)$farmerUser['id_user'];

$_SESSION['user'] = $buyerUser;

// 1. Validation Tests
$validationPasses = 0;

try {
    $mc->createComment(['id_produit' => 0, 'id_user' => $buyerId, 'contenu' => 'Question']);
} catch (InvalidArgumentException $e) {
    $validationPasses++;
}

try {
    $mc->createComment(['id_produit' => 1, 'id_user' => 0, 'contenu' => 'Question']);
} catch (InvalidArgumentException $e) {
    $validationPasses++;
}

$publicProducts = $pc->allPublic(1);
$pId = !empty($publicProducts) ? (int)$publicProducts[0]['id_produit'] : $pc->createFromData([
    'nom' => 'Produit Test Commentaire',
    'categorie' => 'Légumes',
    'description' => 'Produit de test pour commentaires.',
    'prix' => 2.5,
    'stock' => 10,
    'id_agriculteur' => $otherUserId,
]);

try {
    $mc->createComment(['id_produit' => $pId, 'id_user' => $buyerId, 'contenu' => 'a']);
} catch (InvalidArgumentException $e) {
    $validationPasses++;
}

try {
    $mc->createComment(['id_produit' => $pId, 'id_user' => $buyerId, 'contenu' => str_repeat('X', 1001)]);
} catch (InvalidArgumentException $e) {
    $validationPasses++;
}

if ($validationPasses !== 4) {
    throw new RuntimeException("Comment validation checks failed: expected 4 exceptions, got $validationPasses");
}
echo "✓ Validation tests passed (4/4)\n";

// 2. Creation Tests
$cId1 = $mc->createComment([
    'id_produit' => $pId,
    'id_user' => $buyerId,
    'contenu' => "Bonjour, est-ce que les tomates sont issues de culture biologique sous serre ?",
    'note' => 5
]);

if ($cId1 <= 0) {
    throw new RuntimeException("Failed to create first comment");
}

$cId2 = $mc->createComment([
    'id_produit' => $pId,
    'id_user' => $otherUserId,
    'contenu' => "Livraison rapide et excellente fraîcheur des produits !",
    'note' => 4
]);

if ($cId2 <= 0) {
    throw new RuntimeException("Failed to create second comment");
}
echo "✓ Comments creation passed (ids: $cId1, $cId2)\n";

// 3. Retrieval & Counts Tests
$comments = $mc->commentsForProduct($pId);
if (count($comments) < 2) {
    throw new RuntimeException("Expected at least 2 comments for product $pId, got " . count($comments));
}

$counts = $mc->commentCounts();
if (($counts[$pId] ?? 0) < 2) {
    throw new RuntimeException("Expected count for product $pId to be >= 2 in MarketplaceController::commentCounts()");
}
echo "✓ Retrieval and comment counting passed (total: " . count($comments) . ")\n";

// 4. Deletion Permissions Tests
$unauthorizedDelete = $mc->deleteCommentById($cId1, $otherUserId, 'acheteur');
if ($unauthorizedDelete === true) {
    throw new RuntimeException("Security failure: unauthorized buyer was able to delete someone else's comment!");
}

$authorizedDelete = $mc->deleteCommentById($cId1, $buyerId, 'acheteur');
if (!$authorizedDelete) {
    throw new RuntimeException("Author was unable to delete their own comment");
}

$adminDelete = $mc->deleteCommentById($cId2, 999, 'administrateur');
if (!$adminDelete) {
    throw new RuntimeException("Administrator was unable to moderate/delete comment");
}

echo "✓ Security & deletion permission tests passed\n";
echo "=== All Comment Tests Passed Successfully! ===\n";
