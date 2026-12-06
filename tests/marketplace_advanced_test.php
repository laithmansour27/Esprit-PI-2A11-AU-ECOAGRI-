<?php
// Comprehensive integration tests for ECOAGRI Marketplace Phases 5-16
session_save_path(sys_get_temp_dir());
$_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
$_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
require_once dirname(__DIR__) . '/app/bootstrap.php';

echo "=== DÉBUT DES TESTS MARKETPLACE AVANCÉS (PHASES 5-16) ===\n";

$pdo = Database::connection();
$farmer = User::byEmail('agriculteur@ecoagri.tn');
$buyer  = User::byEmail('acheteur@ecoagri.tn');
$admin  = User::byEmail('admin@ecoagri.tn');
$farmerId = (int)$farmer['id_user'];
$buyerId  = (int)$buyer['id_user'];
$adminId  = (int)$admin['id_user'];

$createdProducts = [];
$createdOrders   = [];
$createdFiles    = [];

// Cleanup helper
$cleanup = static function () use ($pdo, &$createdProducts, &$createdOrders, &$createdFiles, $farmerId): void {
    foreach ($createdOrders as $oid) {
        $pdo->prepare('DELETE FROM avis_vendeurs WHERE id_commande = ?')->execute([$oid]);
        $pdo->prepare('DELETE FROM commandes_historique WHERE id_commande = ?')->execute([$oid]);
        $pdo->prepare('DELETE FROM commandes_produits WHERE id_commande = ?')->execute([$oid]);
    }
    foreach ($createdProducts as $pid) {
        Product::delete($pid, $farmerId, 'administrateur');
    }
    foreach ($createdFiles as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
};

try {
    // 1. Phase 5: Dynamic category attributes & strict JSON validation
    $wasteCheck = Product::validateAttributes('Déchets & Sous-produits agricoles', [
        'intended_use' => 'Engrais / Compost',
        'processing_condition' => 'Composté',
        'logistics_option' => 'Collecte sur place',
        'brand' => 'ShouldBeFilteredOutForWasteCategory',
    ]);
    assert(empty($wasteCheck['errors']), 'Valid waste attributes should have no errors');
    assert(!isset($wasteCheck['clean']['brand']), 'Irrelevant equipment attributes must be stripped for waste category');
    assert(($wasteCheck['clean']['intended_use'] ?? '') === 'Engrais / Compost', 'Waste attribute preserved');

    $badEquipCheck = Product::validateAttributes('Équipements agricoles', [
        'manufacturing_year' => 'not-a-number',
        'condition' => 'InvalidCondition',
    ]);
    assert(count($badEquipCheck['errors']) === 2, 'Invalid attribute types/options must be rejected');
    echo "PASS: Phase 5 attributs dynamiques & validation JSON par catégorie\n";

    // 2. Phase 6: Listing lifecycle statuses, upload binary security & multi-image gallery
    $draftId = Product::create([
        'nom' => 'Tracteur Test Brouillon 4RM',
        'categorie' => 'Équipements & Matériel agricole',
        'description' => 'Tracteur test complet pour validation brouillon et galerie.',
        'prix' => 45000,
        'mode_vente' => 'location',
        'stock' => 1,
        'unite' => 'pièce',
        'gouvernorat' => 'Béja',
        'delegation' => 'Téboursouk',
        'telephone' => '+216 98 450 120',
        'statut_annonce' => 'brouillon',
        'etat_produit' => 'Excellent',
        'id_agriculteur' => $farmerId,
        'attributs' => ['brand' => 'New Holland', 'model' => 'T6', 'condition' => 'Excellent'],
    ]);
    $createdProducts[] = $draftId;

    $searchBeforePublish = Product::search(['keyword' => 'Tracteur Test Brouillon 4RM']);
    assert($searchBeforePublish['total'] === 0, 'Draft listings must NOT appear in public SQL search');

    Product::updateListingStatus($draftId, 'publiee', $farmerId, 'agriculteur');
    $searchAfterPublish = Product::search(['keyword' => 'Tracteur Test Brouillon 4RM', 'gouvernorat' => 'Béja', 'delegation' => 'Téboursouk']);
    assert($searchAfterPublish['total'] === 1, 'Published listing must appear in filtered SQL search');

    // Verify executable/spoofed .jpg upload is rejected by Controller binary signature check
    $fakeExe = tempnam(sys_get_temp_dir(), 'spoof') . '.jpg';
    file_put_contents($fakeExe, '<?php echo "hacked"; ?>');
    $createdFiles[] = $fakeExe;
    $_FILES['test_spoof'] = [
        'name' => 'payload.jpg',
        'type' => 'image/jpeg',
        'tmp_name' => $fakeExe,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($fakeExe),
    ];
    $spoofRejected = false;
    try {
        (new MarketplaceController())->handleImageUpload('test_spoof', 'products', 'sec');
    } catch (InvalidArgumentException $e) {
        $spoofRejected = true;
    }
    assert($spoofRejected === true, 'Spoofed PHP script with .jpg extension MUST be rejected');

    // Multi-image add + primary image switching + view increment
    $pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FAP5FDvcfRYWgAAAAAElFTkSuQmCC');
    $pDir = dirname(__DIR__) . '/public/uploads/products';
    if (!is_dir($pDir)) mkdir($pDir, 0755, true);
    $img1 = 'test_multi_1_' . bin2hex(random_bytes(3)) . '.png';
    $img2 = 'test_multi_2_' . bin2hex(random_bytes(3)) . '.png';
    file_put_contents($pDir . '/' . $img1, $pngData);
    file_put_contents($pDir . '/' . $img2, $pngData);
    Product::addImages($draftId, [$img1, $img2], true);
    $gallery = Product::images($draftId);
    assert(count($gallery) === 2, 'Product must have 2 gallery images');
    Product::setPrimaryImage($draftId, (int)$gallery[1]['id_image'], $farmerId, 'agriculteur');
    $refreshedDraft = Product::find($draftId);
    assert(($refreshedDraft['image'] ?? '') === $img2, 'Primary image must update to selected second image');
    Product::incrementViews($draftId);
    $refreshedDraft2 = Product::find($draftId);
    assert((int)$refreshedDraft2['vues'] >= 1, 'Product views counter must increment');
    echo "PASS: Phase 6 multi-images, sécurité binaire, vues & cycle de vie brouillon/publiée\n";

    // 3. Phase 7: Homepage 8 sections + SQL filter/pagination checks
    $sections = Product::homepageSections($buyer);
    foreach (['featured', 'recent', 'auctions_ending', 'best_deals', 'nearby', 'verified_sellers', 'seasonal', 'recommended'] as $secKey) {
        assert(array_key_exists($secKey, $sections), "Homepage section '{$secKey}' must exist");
    }
    echo "PASS: Phase 7 sections d'accueil (8/8) et recherche SQL filtrée\n";

    // 4. Phase 9: Auction engine rules (self-bid block, outbid notifications, late-bid block, confirm before sold)
    $aucProdId = Product::create([
        'nom' => 'Lot Brebis Enchère Test',
        'categorie' => 'Ovins (Moutons & Agneaux)',
        'description' => 'Enchère test pour vérification transactionnelle complète.',
        'prix' => 500,
        'mode_vente' => 'enchere',
        'stock' => 4,
        'unite' => 'tête',
        'gouvernorat' => 'Kairouan',
        'telephone' => '+216 98 450 120',
        'id_agriculteur' => $farmerId,
    ]);
    $createdProducts[] = $aucProdId;
    $encId = Auction::createOrUpdateForProduct($aucProdId, 500.00, 25.00, date('Y-m-d H:i:s', strtotime('-1 hour')), date('Y-m-d H:i:s', strtotime('+1 hour')));

    $selfBidBlocked = false;
    try { Auction::placeBid($aucProdId, $farmerId, 520); } catch (InvalidArgumentException $e) { $selfBidBlocked = true; }
    assert($selfBidBlocked, 'Seller cannot bid on own auction');

    $lowBidBlocked = false;
    try { Auction::placeBid($aucProdId, $buyerId, 450); } catch (InvalidArgumentException $e) { $lowBidBlocked = true; }
    assert($lowBidBlocked, 'Bid below starting price must fail');

    $bidRes1 = Auction::placeBid($aucProdId, $buyerId, 500);
    assert((float)$bidRes1['amount'] === 500.0, 'First valid bid at starting price accepted');
    $bidRes2 = Auction::placeBid($aucProdId, $adminId, 550);
    assert((float)$bidRes2['amount'] === 550.0, 'Higher outbid accepted');
    assert(Notification::unreadCount($buyerId) >= 1, 'Outbid buyer receives notification');

    // Simulate expired server time on auction -> sync closes it and blocks late bid without auto-marking sold
    $pdo->prepare('UPDATE encheres SET date_fin = ? WHERE id_enchere = ?')->execute([date('Y-m-d H:i:s', strtotime('-5 minutes')), $encId]);
    $lateBidBlocked = false;
    try { Auction::placeBid($aucProdId, $buyerId, 600); } catch (InvalidArgumentException $e) { $lateBidBlocked = true; }
    assert($lateBidBlocked, 'Closed/expired auction MUST reject late bids');

    $closedAuc = Auction::forProduct($aucProdId);
    assert(($closedAuc['statut'] ?? '') === 'terminee' && (int)$closedAuc['id_gagnant'] === $adminId, 'Winning bidder must be identified');
    $aucProdRow = Product::find($aucProdId);
    assert(($aucProdRow['statut_annonce'] ?? '') === 'publiee', 'Product must NOT be auto-marked sold until purchase confirmed');

    $aucOrderId = Auction::confirmPurchase($encId, $farmerId, 'agriculteur');
    $createdOrders[] = $aucOrderId;
    assert($aucOrderId > 0, 'Confirming auction purchase creates Cash-on-Delivery order');
    echo "PASS: Phase 9 moteur d'enchères (anti auto-enchère, surenchère, anti-retard, confirmation vente)\n";

    // 5. Phase 10: Negotiation & Offer Management + Conflict Prevention
    $negProdId = Product::create([
        'nom' => 'Lot Huile Négociation Test',
        'categorie' => 'Produits du terroir & Huiles',
        'description' => 'Huile vierge pour test négociation.',
        'prix' => 24.00,
        'mode_vente' => 'negociable',
        'stock' => 20,
        'unite' => 'litre',
        'gouvernorat' => 'Béja',
        'telephone' => '+216 98 450 120',
        'id_agriculteur' => $farmerId,
    ]);
    $createdProducts[] = $negProdId;

    $selfOfferBlocked = false;
    try { Negotiation::submit($negProdId, $farmerId, 20, 5); } catch (InvalidArgumentException $e) { $selfOfferBlocked = true; }
    assert($selfOfferBlocked, 'Seller cannot make offer on own listing');

    $offer1 = Negotiation::submit($negProdId, $buyerId, 21.50, 20, 'Enlèvement demain');
    $offer2 = Negotiation::submit($negProdId, $adminId, 22.00, 10, 'Offre concurrente');

    $acceptedRes = Negotiation::accept($offer1, $farmerId, 'agriculteur');
    $createdOrders[] = (int)$acceptedRes['order_id'];
    assert((int)$acceptedRes['order_id'] > 0, 'Accepted offer generates order');

    $conflictBlocked = false;
    try { Negotiation::accept($offer2, $farmerId, 'agriculteur'); } catch (InvalidArgumentException $e) { $conflictBlocked = true; }
    assert($conflictBlocked, 'Conflicting offer cannot be accepted after another offer accepted');
    echo "PASS: Phase 10 négociations & offres (soumission, acceptation transactionnelle, anti-conflit)\n";

    // 6. Phase 11 & 12: 7-Status Cash on Delivery Order + Seller Verified Reviews
    $fixProdId = Product::create([
        'nom' => 'Tomates Avis Vérifié Test',
        'categorie' => 'Légumes',
        'description' => 'Lot pour cycle commande complet et avis vendeur.',
        'prix' => 3.00,
        'mode_vente' => 'prix_fixe',
        'stock' => 50,
        'unite' => 'kg',
        'gouvernorat' => 'Nabeul',
        'telephone' => '+216 98 450 120',
        'id_agriculteur' => $farmerId,
    ]);
    $createdProducts[] = $fixProdId;

    $codOrder = Order::create([
        'id_produit' => $fixProdId,
        'id_acheteur' => $buyerId,
        'quantite' => 10,
        'telephone' => '+216 20 889 110',
        'mode_retrait' => 'livraison',
        'adresse_livraison' => 'Nabeul Centre',
    ]);
    $createdOrders[] = $codOrder;
    $orderRow = Order::find($codOrder);
    assert(($orderRow['mode_paiement'] ?? '') === 'paiement_livraison' && (float)$orderRow['prix_total'] === 30.00, 'Cash on Delivery & exact total stored');

    // Review blocked before order delivered
    $prematureReviewBlocked = false;
    try { SellerProfile::submitReview($buyerId, $codOrder, 5, 'Trop tôt'); } catch (InvalidArgumentException $e) { $prematureReviewBlocked = true; }
    assert($prematureReviewBlocked, 'Review must be blocked before order reaches livree');

    foreach (['confirmee', 'en_preparation', 'expediee', 'livree'] as $st) {
        assert(Order::updateStatus($codOrder, $st, $farmerId, 'agriculteur'), "Order transition to {$st} must succeed");
    }
    assert(count(Order::history($codOrder)) >= 5, 'Order history must track all status changes');

    // Verified vs Unverified Seller check (Phase 12)
    $farmerProfile = SellerProfile::find($farmerId);
    $buyerProfile  = SellerProfile::find($buyerId);
    assert((int)$farmerProfile['est_verifie'] === 1, 'Demo farmer verified account is marked verified');
    assert((int)$buyerProfile['est_verifie'] === 0, 'Standard unverified account must NOT be falsely labeled verified');

    $reviewId = SellerProfile::submitReview($buyerId, $codOrder, 5, 'Excellente fraîcheur et livraison ponctuelle.');
    assert($reviewId > 0, 'Eligible completed transaction review succeeded');
    $dupReviewBlocked = false;
    try { SellerProfile::submitReview($buyerId, $codOrder, 4, 'Doublon'); } catch (InvalidArgumentException $e) { $dupReviewBlocked = true; }
    assert($dupReviewBlocked, 'One review per eligible transaction enforced');
    echo "PASS: Phases 11 & 12 commandes paiement à la livraison (7 statuts), historique & avis vendeurs vérifiés\n";

    // 7. Phase 13: DB Favorites & Notifications
    $addedFav = Favorite::toggle($buyerId, $fixProdId);
    assert($addedFav === true && Favorite::isFavorite($buyerId, $fixProdId), 'Favorite added in DB');
    $removedFav = Favorite::toggle($buyerId, $fixProdId);
    assert($removedFav === false && !Favorite::isFavorite($buyerId, $fixProdId), 'Favorite toggled off cleanly');
    assert(Notification::markAllRead($buyerId) >= 0, 'Mark all notifications read succeeds');
    echo "PASS: Phase 13 favoris persistants DB & notifications utilisateur\n";

    // 8. Phase 14: Smart Price Assistant
    $estWithData = PriceAssistant::estimate(['categorie' => 'Produits agricoles', 'unite' => 'kg', 'qualite' => 'Extra / Premium']);
    assert($estWithData['has_data'] === true && $estWithData['suggested_price'] > 0 && !empty($estWithData['explanation']), 'Price Assistant calculates real ECOAGRI benchmark');
    $estEmpty = PriceAssistant::estimate(['categorie' => 'CatégorieInconnueSansDonnées']);
    assert($estEmpty['has_data'] === false && $estEmpty['is_limited_data'] === true, 'Price Assistant honestly reports when comparable data is absent');
    echo "PASS: Phase 14 Assistant Prix Intelligent (calcul réel & transparence données limitées)\n";

    // 9. Simplified 4-Category Hierarchy End-to-End (Publish, Edit, Filter, Hierarchy Display & Admin Types CRUD)
    $samples = [
        [
            'nom' => 'Vache Holstein E2E',
            'categorie' => 'Animaux & Élevage',
            'sous_categorie' => 'Bovins (Vaches & Veaux)',
            'prix' => 6800,
            'stock' => 2,
            'unite' => 'tête',
            'attributs' => ['breed' => 'Holstein', 'age' => '3 ans', 'gender' => 'Femelle', 'average_weight' => '520 kg'],
            'edit_nom' => 'Vache Holstein Laitière E2E Modifiée',
            'edit_prix' => 7100,
        ],
        [
            'nom' => 'Tomates Serre E2E',
            'categorie' => 'Produits agricoles',
            'sous_categorie' => 'Tomates',
            'prix' => 2.40,
            'stock' => 300,
            'unite' => 'kg',
            'attributs' => ['variety' => 'Rio Grande', 'production_method' => 'Biologique'],
            'edit_nom' => 'Tomates Bio E2E Modifiées',
            'edit_prix' => 2.65,
        ],
        [
            'nom' => 'Tracteur Compact E2E',
            'categorie' => 'Équipements agricoles',
            'sous_categorie' => 'Tracteurs',
            'prix' => 39000,
            'stock' => 1,
            'unite' => 'pièce',
            'attributs' => ['brand' => 'New Holland', 'model' => 'TD5.85', 'condition' => 'Excellent'],
            'edit_nom' => 'Tracteur 85CV E2E Modifié',
            'edit_prix' => 37500,
        ],
        [
            'nom' => 'Grignons Olive E2E',
            'categorie' => 'Déchets & Sous-produits agricoles',
            'sous_categorie' => 'Grignons d’olive',
            'prix' => 160,
            'stock' => 12,
            'unite' => 'tonne',
            'attributs' => ['intended_use' => 'Biomasse / Énergie', 'processing_condition' => 'Séché'],
            'edit_nom' => 'Grignons Secs E2E Modifiés',
            'edit_prix' => 175,
        ],
    ];

    foreach ($samples as $sample) {
        $newPid = Product::create([
            'nom' => $sample['nom'],
            'categorie' => $sample['categorie'],
            'sous_categorie' => $sample['sous_categorie'],
            'description' => 'Annonce de vérification complète 4 catégories.',
            'prix' => $sample['prix'],
            'stock' => $sample['stock'],
            'unite' => $sample['unite'],
            'gouvernorat' => 'Béja',
            'telephone' => '+216 98 450 120',
            'id_agriculteur' => $farmerId,
            'attributs' => $sample['attributs'],
        ]);
        $createdProducts[] = $newPid;

        $found = Product::find($newPid);
        assert($found !== null && $found['categorie'] === $sample['categorie'] && $found['sous_categorie'] === $sample['sous_categorie'], "Created product {$sample['nom']} must keep exact main category & subtype");
        assert((int)$found['id_categorie'] > 0 && (int)$found['id_sous_categorie'] > 0, "Created product {$sample['nom']} must link foreign keys");

        $hierarchy = product_hierarchy_label($found);
        assert($hierarchy === ($sample['categorie'] . ' → ' . $sample['sous_categorie']), "Unexpected hierarchy label: {$hierarchy}");

        $edited = Product::update($newPid, [
            'nom' => $sample['edit_nom'],
            'categorie' => $sample['categorie'],
            'sous_categorie' => $sample['sous_categorie'],
            'description' => 'Description mise à jour après édition.',
            'prix' => $sample['edit_prix'],
            'stock' => $sample['stock'],
            'unite' => $sample['unite'],
            'gouvernorat' => 'Béja',
            'telephone' => '+216 98 450 120',
            'attributs' => $sample['attributs'],
        ], $farmerId, 'agriculteur');
        assert($edited === true, "Editing {$sample['nom']} must succeed");

        $catSearch = Product::search(['categorie' => $sample['categorie'], 'keyword' => $sample['edit_nom']]);
        assert($catSearch['total'] === 1, "Main category search must find edited {$sample['edit_nom']}");

        $subSearch = Product::search(['categorie' => $sample['categorie'], 'sous_categorie' => $sample['sous_categorie'], 'keyword' => $sample['edit_nom']]);
        assert($subSearch['total'] === 1, "Product type filter must find edited {$sample['edit_nom']}");
    }

    // Admin Category Type CRUD
    $cropsCat = Category::findMainCategory('Produits agricoles');
    assert($cropsCat !== null && (int)$cropsCat['id_categorie'] === 1, 'Main category 1 exists');
    $customTypeId = Category::createType((int)$cropsCat['id_categorie'], 'Artichauts Test Admin', 'kg', false, 55);
    assert($customTypeId > 0, 'Admin can create product type');
    assert(Category::updateType($customTypeId, (int)$cropsCat['id_categorie'], 'Artichauts Bio Test', 'cageot', false, 56), 'Admin can update product type');
    assert(Category::toggleTypeActive($customTypeId, false), 'Admin can deactivate product type');
    $activeList = Product::categories()['Produits agricoles']['subcategories'];
    assert(!in_array('Artichauts Bio Test', $activeList, true), 'Deactivated product type hidden from active publish list');
    assert(Category::toggleTypeActive($customTypeId, true), 'Admin can reactivate product type');
    assert(Category::deleteOrReassignType($customTypeId), 'Admin can delete unused product type cleanly');
    echo "PASS: Hiérarchie 4 catégories (Vache/Tomates/Tracteur/Déchets), édition, filtres & CRUD Admin Types\n";

    echo "=== TOUS LES TESTS MARKETPLACE AVANCÉS ONT RÉUSSI (100%) ===\n";
} finally {
    $cleanup();
}
