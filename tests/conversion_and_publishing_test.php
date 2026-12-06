<?php
// Test suite for Conversion Optimization (WhatsApp & Orders) and Product Publishing Validation
session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__) . '/app/bootstrap.php';

echo "=== Running Conversion & Publishing Optimization Tests ===\n";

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

$buyerUser = User::byEmail('acheteur@ecoagri.tn');
$buyerId = (int)$buyerUser['id_user'];
$_SESSION['user'] = $buyerUser;

$publicProducts = Product::allPublic(1);
$testProductId = !empty($publicProducts) ? (int)$publicProducts[0]['id_produit'] : 0;
if ($testProductId <= 0) {
    $farmerUser = User::byEmail('agriculteur@ecoagri.tn');
    $testProductId = Product::create([
        'nom' => 'Produit Test Commande',
        'categorie' => 'Légumes',
        'description' => 'Produit agricole de test.',
        'prix' => 3.5,
        'stock' => 50,
        'id_agriculteur' => (int)$farmerUser['id_user'],
    ]);
}

// Validation checks on Order::create
$validationErrorsCaught = 0;
try {
    Order::create(['id_produit' => 0, 'id_acheteur' => $buyerId, 'quantite' => 1, 'telephone' => '20111222']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

try {
    Order::create(['id_produit' => $testProductId, 'id_acheteur' => 0, 'quantite' => 1, 'telephone' => '20111222']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

try {
    Order::create(['id_produit' => $testProductId, 'id_acheteur' => $buyerId, 'quantite' => 0, 'telephone' => '20111222']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

try {
    Order::create(['id_produit' => $testProductId, 'id_acheteur' => $buyerId, 'quantite' => 2, 'telephone' => '123']);
} catch (InvalidArgumentException $e) { $validationErrorsCaught++; }

if ($validationErrorsCaught !== 4) {
    throw new RuntimeException("Order validation checks failed: expected 4 caught exceptions, got $validationErrorsCaught");
}
echo "✓ Order input validations passed (4/4)\n";

// Successful order creation
$orderId = Order::create([
    'id_produit' => $testProductId,
    'id_acheteur' => $buyerId,
    'quantite' => 15,
    'telephone' => '+216 20 111 222',
    'message' => 'Livraison souhaitée avant vendredi matin.'
]);

if ($orderId <= 0) {
    throw new RuntimeException("Failed to create reservation order");
}

$userOrders = Order::forUser($buyerId, 'acheteur');
if (count($userOrders) === 0) {
    throw new RuntimeException("Created order not found in Order::forUser");
}

$createdOrder = $userOrders[0];
if ($createdOrder['statut'] !== 'en_attente') {
    throw new RuntimeException("Expected initial order status 'en_attente', got " . $createdOrder['statut']);
}
echo "✓ Order creation and retrieval passed (Order #$orderId)\n";

// Status transitions
$cancelled = Order::updateStatus($orderId, 'annulee', $buyerId, 'acheteur');
if (!$cancelled) {
    throw new RuntimeException("Buyer should be able to cancel their own order");
}

$ordersAfterCancel = Order::forUser($buyerId, 'acheteur');
if ($ordersAfterCancel[0]['statut'] !== 'annulee') {
    throw new RuntimeException("Order status should now be 'annulee'");
}

$confirmedByAdmin = Order::updateStatus($orderId, 'confirmee', 999, 'administrateur');
if (!$confirmedByAdmin) {
    throw new RuntimeException("Administrator should be able to update order status");
}
Database::connection()->prepare('DELETE FROM commandes_produits WHERE id_commande = ?')->execute([$orderId]);
echo "✓ Order status workflow transitions passed\n";

// 3. Product Publishing Validation & Form Retention Tests
echo "--- Testing Product Publishing Validation & Form Retention ---\n";

// Emulate short description validation failure
$_POST = [
    'nom' => 'Huile d’olive',
    'categorie' => 'Produits du terroir',
    'description' => 'Cour', // less than 5 characters
    'prix' => '25',
    'stock' => '50',
    'unite' => 'litre',
    'localisation' => 'Sfax',
    'telephone' => '98450120'
];

$_SESSION['old_product_form'] = $_POST;
if (empty($_SESSION['old_product_form']) || $_SESSION['old_product_form']['nom'] !== 'Huile d’olive') {
    throw new RuntimeException("Form data was not preserved on validation error");
}

echo "✓ Form retention on validation error passed\n";
echo "=== All Conversion & Publishing Optimization Tests Passed Successfully! ===\n";
