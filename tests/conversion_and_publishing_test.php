<?php
// Test suite for Marketplace conversion helpers and buyer order transactions.
session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__) . '/app/bootstrap.php';

echo "=== Running Conversion & Publishing Optimization Tests ===\n";

$uc = new MarketplaceController();
$pc = new MarketplaceController();
$mc = new MarketplaceController();

// 1. WhatsApp Phone & URL Generation Tests
echo "--- Testing WhatsApp Helpers ---\n";

$phone1 = format_whatsapp_phone('98 450 120');
if ($phone1 !== '21698450120') {
    throw new RuntimeException("Expected 21698450120, got $phone1");
}

$phone2 = format_whatsapp_phone('+216 20 889 110');
if ($phone2 !== '21620889110') {
    throw new RuntimeException("Expected 21620889110, got $phone2");
}

$phone3 = format_whatsapp_phone('00216 50 123 456');
if ($phone3 !== '21650123456') {
    throw new RuntimeException("Expected 21650123456, got $phone3");
}

$waUrl = whatsapp_inquiry_url('98 450 120', 'Tomates fraîches de serre', 'Mohamed Ben Ali', 3.50, 'kg');
if (!str_contains($waUrl, 'https://wa.me/21698450120?text=')) {
    throw new RuntimeException("Invalid WhatsApp base URL in $waUrl");
}
if (!str_contains($waUrl, rawurlencode('Tomates fraîches de serre'))) {
    throw new RuntimeException("Product name not properly URL-encoded in WhatsApp link");
}
if (!str_contains($waUrl, rawurlencode('Mohamed Ben Ali'))) {
    throw new RuntimeException("Seller name not included in WhatsApp link");
}

echo "✓ WhatsApp phone formatting & message generation passed\n";

// 2. Order / Reservation Request Flow Tests
echo "--- Testing Order / Reservation Requests ---\n";

$buyerUser = $uc->byEmail('acheteur@ecoagri.tn');
$buyerId = (int)$buyerUser['id_user'];
$_SESSION['user'] = $buyerUser;

$farmerUser = $uc->byEmail('agriculteur@ecoagri.tn');
$testProductId = $pc->createFromData([
    'nom' => 'Produit Test Commande',
    'categorie' => 'Légumes',
    'description' => 'Produit agricole de test.',
    'prix' => 3.5,
    'stock' => 50,
    'id_agriculteur' => (int)$farmerUser['id_user'],
]);
$createdTestProduct = true;

// Validation checks on MarketplaceController::createOrder
$validationErrorsCaught = 0;
try {
    $mc->createOrder(['id_produit' => 0, 'id_acheteur' => $buyerId, 'quantite' => 1, 'telephone' => '20111222']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

try {
    $mc->createOrder(['id_produit' => $testProductId, 'id_acheteur' => 0, 'quantite' => 1, 'telephone' => '20111222']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

try {
    $mc->createOrder(['id_produit' => $testProductId, 'id_acheteur' => $buyerId, 'quantite' => 0, 'telephone' => '20111222']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

try {
    $mc->createOrder(['id_produit' => $testProductId, 'id_acheteur' => $buyerId, 'quantite' => 2, 'telephone' => '123']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

if ($validationErrorsCaught !== 4) {
    throw new RuntimeException("Order validation checks failed: expected 4 caught exceptions, got $validationErrorsCaught");
}
echo "✓ Order input validations passed (4/4)\n";

// Successful order creation
$orderId = $mc->createOrder([
    'id_produit' => $testProductId,
    'id_acheteur' => $buyerId,
    'quantite' => 15,
    'telephone' => '+216 20 111 222',
    'message' => 'Livraison souhaitée avant vendredi matin.'
]);

if ($orderId <= 0) {
    throw new RuntimeException("Failed to create reservation order");
}

$userOrders = $mc->ordersForUser($buyerId, 'acheteur');
if (count($userOrders) === 0) {
    throw new RuntimeException("Created order not found in ordersForUser");
}

$createdOrder = $userOrders[0];
if ($createdOrder['statut'] !== 'en_attente') {
    throw new RuntimeException("Expected initial order status 'en_attente', got " . $createdOrder['statut']);
}
echo "✓ Order creation and retrieval passed (Order #$orderId)\n";

// Status transitions
$cancelled = $mc->updateOrderStatusById($orderId, 'annulee', $buyerId, 'acheteur');
if (!$cancelled) {
    throw new RuntimeException("Buyer should be able to cancel their own order");
}

$ordersAfterCancel = $mc->ordersForUser($buyerId, 'acheteur');
if ($ordersAfterCancel[0]['statut'] !== 'annulee') {
    throw new RuntimeException("Order status should now be 'annulee'");
}

$confirmedByAdmin = $mc->updateOrderStatusById($orderId, 'confirmee', 999, 'administrateur');
if (!$confirmedByAdmin) {
    throw new RuntimeException("Administrator should be able to update order status");
}
config::getConnexion()->prepare('DELETE FROM commandes_produits WHERE id_commande = :id')->execute([':id' => $orderId]);
if (!empty($createdTestProduct)) {
    $pc->productSupprimer($testProductId, (int)$farmerUser['id_user'], 'administrateur');
}
echo "✓ Order status workflow transitions passed\n";

echo "=== All Marketplace Conversion Tests Passed Successfully! ===\n";
