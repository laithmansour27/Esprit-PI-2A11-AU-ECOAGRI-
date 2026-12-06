<?php

function home_controller_index(HomeController $controller): void
{
    $user = Auth::user();
    $sections = Product::homepageSections($user);
    $favoriteIds = $user ? Favorite::idsForUser((int)$user['id_user']) : [];

    $controller->render('home/index', [
        'title'            => 'Cultivons demain',
        'currentPage'      => 'accueil',
        'modules'          => Module::definitions(),
        'sections'         => $sections,
        'featuredProducts' => $sections['recent'] ?? Product::allPublic(6),
        'categories'       => Product::categories(),
        'families'         => Product::families(),
        'regions'          => Product::regions(),
        'favoriteIds'      => $favoriteIds,
        'sellingModes'     => Product::sellingModes(),
        'availabilities'   => Product::availabilities(),
    ]);
}

function home_controller_services(HomeController $controller): void
{
    $controller->render('home/services', [
        'title' => 'Nos solutions',
        'currentPage' => 'services',
        'modules' => Module::definitions(),
    ]);
}

function home_controller_project(HomeController $controller): void
{
    $controller->render('home/project', [
        'title' => 'Notre projet',
        'currentPage' => 'projet',
    ]);
}

function home_controller_marketplace(HomeController $controller): void
{
    $user = Auth::user();
    $filters = [
        'search'               => trim((string)($_GET['search'] ?? $_GET['q'] ?? '')),
        'gouvernorat'          => trim((string)($_GET['gouvernorat'] ?? $_GET['region'] ?? '')),
        'delegation'           => trim((string)($_GET['delegation'] ?? '')),
        'categorie'            => trim((string)($_GET['categorie'] ?? '')),
        'famille'              => trim((string)($_GET['famille'] ?? '')),
        'sous_categorie'       => trim((string)($_GET['sous_categorie'] ?? '')),
        'prix_min'             => trim((string)($_GET['prix_min'] ?? '')),
        'prix_max'             => trim((string)($_GET['prix_max'] ?? '')),
        'quantite_min'         => trim((string)($_GET['quantite_min'] ?? '')),
        'mode_vente'           => trim((string)($_GET['mode_vente'] ?? '')),
        'etat_produit'         => trim((string)($_GET['etat_produit'] ?? '')),
        'min_rating'           => trim((string)($_GET['min_rating'] ?? '')),
        'livraison_disponible' => !empty($_GET['livraison_disponible']),
        'date_pub'             => trim((string)($_GET['date_pub'] ?? '')),
        'sort'                 => trim((string)($_GET['sort'] ?? 'recent')),
    ];
    $page = max(1, (int)($_GET['page'] ?? 1));
    $results = Product::search($filters, $page, 12, $user);
    $categories = Product::categories();

    $selectedMainCat = '';
    if ($filters['categorie'] !== '') {
        $matchedMain = Category::findMainCategory($filters['categorie']);
        $selectedMainCat = $matchedMain ? $matchedMain['nom'] : $filters['categorie'];
    } elseif ($filters['famille'] !== '') {
        $matchedMain = Category::findMainCategory($filters['famille']);
        $selectedMainCat = $matchedMain ? $matchedMain['nom'] : '';
    } elseif ($filters['sous_categorie'] !== '') {
        $matchedType = Category::findType($filters['sous_categorie']);
        $selectedMainCat = $matchedType['main_category']['nom'] ?? '';
    }
    $selectedSubtypes = ($selectedMainCat !== '' && !empty($categories[$selectedMainCat]['subcategories']))
        ? $categories[$selectedMainCat]['subcategories']
        : [];

    $controller->render('pages/marketplace', [
        'title'            => 'Marketplace agricole',
        'currentPage'      => 'marketplace',
        'products'         => $results['items'],
        'pagination'       => $results,
        'filters'          => $filters,
        'categories'       => $categories,
        'families'         => Product::families(),
        'regions'          => Product::regions(),
        'delegations'      => Product::delegations(),
        'sellingModes'     => Product::sellingModes(),
        'availabilities'   => Product::availabilities(),
        'conditions'       => Product::conditions(),
        'selectedMainCat'  => $selectedMainCat,
        'selectedSubtypes' => $selectedSubtypes,
        'favoriteIds'      => $user ? Favorite::idsForUser((int)$user['id_user']) : [],
        'search'           => $filters['search'],
        'selectedCategory' => $filters['categorie'],
        'selectedRegion'   => $filters['gouvernorat'],
    ], 'front');
}

function home_controller_product_detail(HomeController $controller): void
{
    $user = Auth::user();
    $productId = (int)($_GET['id'] ?? 0);
    Auction::syncStatuses();
    $product = Product::find($productId);

    $isOwnerOrAdmin = $user && $product && (
        ($user['nom_role'] ?? '') === 'administrateur'
        || (int)($product['id_agriculteur'] ?? 0) === (int)$user['id_user']
    );

    if (!$product || (($product['statut'] ?? '') !== 'valide' && !$isOwnerOrAdmin) || (in_array($product['statut_annonce'] ?? 'publiee', ['brouillon', 'archivee'], true) && !$isOwnerOrAdmin)) {
        http_response_code(404);
        home_controller_not_found($controller);
        return;
    }

    if (!$isOwnerOrAdmin) {
        Product::incrementViews($productId);
        $product['vues'] = (int)($product['vues'] ?? 0) + 1;
    }

    $sellerId = (int)($product['id_agriculteur'] ?? 0);
    $sellerProfile = SellerProfile::find($sellerId);
    $sellerReviews = SellerProfile::reviewsForSeller($sellerId);
    $auction = ($product['mode_vente'] ?? '') === 'enchere' ? Auction::forProduct($productId) : null;
    $bidHistory = $auction ? Auction::bidsForProduct($productId) : [];
    $buyerOffers = $user ? Negotiation::forProductByBuyer($productId, (int)$user['id_user']) : [];
    $comments = Comment::forProduct($productId);
    $isFavorite = $user ? Favorite::isFavorite((int)$user['id_user'], $productId) : false;

    $priceEstimate = PriceAssistant::estimate([
        'categorie'   => $product['categorie'] ?? '',
        'nom'         => $product['nom'] ?? '',
        'gouvernorat' => $product['gouvernorat'] ?? '',
        'quantite'    => $product['stock'] ?? 0,
        'qualite'     => $product['attributs']['quality_grade'] ?? '',
        'etat'        => $product['etat_produit'] ?? '',
        'unite'       => $product['unite'] ?? 'kg',
    ]);

    $controller->render('pages/product_detail', [
        'title'           => $product['nom'] ?? 'Fiche produit',
        'currentPage'     => 'marketplace',
        'product'         => $product,
        'images'          => $product['images'] ?? Product::images($productId),
        'sellerProfile'   => $sellerProfile,
        'sellerReviews'   => $sellerReviews,
        'auction'         => $auction,
        'bidHistory'      => $bidHistory,
        'buyerOffers'     => $buyerOffers,
        'comments'        => $comments,
        'isFavorite'      => $isFavorite,
        'isOwnerOrAdmin'  => $isOwnerOrAdmin,
        'categories'      => Product::categories(),
        'familySchemas'   => Product::familySchemas(),
        'availabilities'  => Product::availabilities(),
        'listingStatuses' => Product::listingStatuses(),
        'sellingModes'    => Product::sellingModes(),
        'offerStatuses'   => Negotiation::statuses(),
        'auctionStatuses' => Auction::statuses(),
        'priceEstimate'   => $priceEstimate,
        'similarProducts' => Product::similar($productId, (string)($product['categorie'] ?? ''), (string)($product['famille_categorie'] ?? 'produits_agricoles'), 4),
        'sellerProducts'  => Product::bySeller($sellerId, $productId, 4),
        'favoriteIds'     => $user ? Favorite::idsForUser((int)$user['id_user']) : [],
    ], 'front');
}

function home_controller_seller_profile(HomeController $controller): void
{
    $user = Auth::user();
    $sellerId = (int)($_GET['id'] ?? 0);
    $seller = SellerProfile::find($sellerId);

    if (!$seller) {
        http_response_code(404);
        home_controller_not_found($controller);
        return;
    }

    $listings = Product::bySeller($sellerId, 0, 24);
    $reviews = SellerProfile::reviewsForSeller($sellerId);
    $eligibleOrders = ($user && (int)$user['id_user'] !== $sellerId)
        ? SellerProfile::eligibleOrdersForReview((int)$user['id_user'], $sellerId)
        : [];

    $controller->render('pages/seller_profile', [
        'title'          => ($seller['nom'] ?? 'Vendeur') . ' — Profil Vendeur',
        'currentPage'    => 'marketplace',
        'seller'         => $seller,
        'listings'       => $listings,
        'reviews'        => $reviews,
        'eligibleOrders' => $eligibleOrders,
        'categories'     => Product::categories(),
        'sellingModes'   => Product::sellingModes(),
        'availabilities' => Product::availabilities(),
        'favoriteIds'    => $user ? Favorite::idsForUser((int)$user['id_user']) : [],
    ], 'front');
}

function home_controller_favorites(HomeController $controller): void
{
    $user = Auth::requireUser();
    $favorites = Favorite::productsForUser((int)$user['id_user']);

    $controller->render('pages/favorites', [
        'title'        => 'Mes favoris Marketplace',
        'currentPage'  => 'favoris',
        'products'     => $favorites,
        'categories'   => Product::categories(),
        'sellingModes' => Product::sellingModes(),
        'availabilities' => Product::availabilities(),
        'favoriteIds'  => array_map(static fn(array $p): int => (int)$p['id_produit'], $favorites),
    ], 'front');
}

function home_controller_notifications(HomeController $controller): void
{
    $user = Auth::requireUser();
    $notifications = Notification::forUser((int)$user['id_user'], 60);

    $controller->render('pages/notifications', [
        'title'         => 'Mes notifications',
        'currentPage'   => 'notifications',
        'notifications' => $notifications,
    ], 'front');
}

function home_controller_auctions(HomeController $controller): void
{
    $user = Auth::user();
    $results = Product::search(['mode_vente' => 'enchere', 'sort' => 'ending_soon'], 1, 24, $user);
    $allAuctionItems = $results['items'] ?? [];
    $activeAuctions = [];
    $closedAuctions = [];

    foreach ($allAuctionItems as $item) {
        $st = $item['enchere']['statut'] ?? 'active';
        if ($st === 'terminee' || $st === 'annulee') {
            $closedAuctions[] = $item;
        } else {
            $activeAuctions[] = $item;
        }
    }

    $controller->render('pages/auctions', [
        'title'          => 'Enchères agricoles',
        'currentPage'    => 'marketplace',
        'activeAuctions' => $activeAuctions,
        'closedAuctions' => $closedAuctions,
        'categories'     => Product::categories(),
        'sellingModes'   => Product::sellingModes(),
        'availabilities' => Product::availabilities(),
        'favoriteIds'    => $user ? Favorite::idsForUser((int)$user['id_user']) : [],
    ], 'front');
}

function home_controller_contact(HomeController $controller): void
{
    $old = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Auth::csrf();
        $nom = trim((string)($_POST['nom'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $sujet = trim((string)($_POST['sujet'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        $old = compact('nom', 'email', 'sujet', 'message');

        if (strlen($nom) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($sujet) < 3 || strlen($message) < 10) {
            Session::flash('error', 'Veuillez remplir tous les champs requis avec un e-mail valide et un message détaillé.');
        } else {
            foreach (User::all(null, 'administrateur') as $adm) {
                Notification::notify(
                    (int)$adm['id_user'],
                    'contact_message',
                    "Message Contact : {$sujet}",
                    "De {$nom} ({$email}) — {$message}",
                    '/notifications'
                );
            }
            Session::flash('success', 'Votre message a bien été transmis à l’équipe ECOAGRI. Nous vous répondrons rapidement !');
            redirect('/contact');
        }
    }

    $controller->render('home/contact', [
        'title'       => 'Contact & Assistance',
        'currentPage' => 'contact',
        'old'         => $old,
    ], 'front');
}

function home_controller_publish_redirect(HomeController $controller): void
{
    $user = Auth::requireUser();
    if (!isset(Module::available($user)['marketplace'])) {
        $controller->flashRedirect('error', 'Votre rôle actuel ne permet pas de publier sur la marketplace.', '/marketplace');
    }
    redirect('/module?key=marketplace&action=publish#publishFormPanel');
}

function home_controller_my_listings_redirect(HomeController $controller): void
{
    $user = Auth::requireUser();
    if (!isset(Module::available($user)['marketplace'])) {
        $controller->flashRedirect('error', 'Espace annonces réservé aux comptes vendeurs.', '/marketplace');
    }
    redirect('/module?key=marketplace&tab=mine');
}

function home_controller_my_offers_redirect(HomeController $controller): void
{
    $user = Auth::requireUser();
    if (!isset(Module::available($user)['marketplace'])) {
        redirect('/marketplace');
    }
    redirect('/module?key=marketplace&tab=offers#offersSection');
}

function home_controller_my_orders_redirect(HomeController $controller): void
{
    $user = Auth::requireUser();
    if (!isset(Module::available($user)['marketplace'])) {
        redirect('/marketplace');
    }
    redirect('/module?key=marketplace&tab=orders#ordersSection');
}

function home_controller_parcelles(HomeController $controller): void
{
    $user = Auth::user();
    $userPlots = $user
        ? Plot::allForUser((int)$user['id_user'], (string)($user['nom_role'] ?? 'agriculteur'))
        : [];

    $region = !empty($userPlots[0]['localisation']) ? (string)$userPlots[0]['localisation'] : 'Béja';

    $controller->render('pages/parcelles', [
        'title' => 'Parcelles agricoles',
        'currentPage' => 'parcelles',
        'soilTypes' => Plot::soilTypes(),
        'irrigationStatuses' => Plot::irrigationStatuses(),
        'weather' => WeatherService::forRegion($region),
        'userPlots' => $userPlots,
    ], 'front');
}

function home_controller_irrigation(HomeController $controller): void
{
    $controller->render('pages/agro_module', [
        'title' => 'Irrigation intelligente',
        'currentPage' => 'irrigation',
        'pageKey' => 'irrigation',
        'eyebrow' => 'Gestion hydrique & climat',
        'heading' => 'Pilotez chaque goutte d’eau avec précision.',
        'subtitle' => 'Comparez l’efficience des systèmes d’irrigation et adaptez vos apports hydriques selon la météo tunisienne.',
        'allowedRoles' => ['agriculteur', 'administrateur'],
        'methods' => FarmIrrigation::methods(),
        'weather' => WeatherService::forRegion('Béja'),
    ], 'front');
}

function home_controller_dechets(HomeController $controller): void
{
    $controller->render('pages/agro_module', [
        'title' => 'Déchets organiques',
        'currentPage' => 'dechets',
        'pageKey' => 'dechets',
        'eyebrow' => 'Économie circulaire agricole',
        'heading' => 'Valorisez vos résidus et biomasses agricoles.',
        'subtitle' => 'Transformez les sous-produits végétaux, grignons et fumiers en fertilisants naturels et énergie durable.',
        'allowedRoles' => ['agriculteur', 'administrateur'],
    ], 'front');
}

function home_controller_conseils(HomeController $controller): void
{
    $controller->render('pages/agro_module', [
        'title' => 'Conseils & alertes',
        'currentPage' => 'conseils',
        'pageKey' => 'conseils',
        'eyebrow' => 'Veille phytosanitaire & climat',
        'heading' => 'Conseils agronomiques et alertes de terrain.',
        'subtitle' => 'Consultez les recommandations pratiques adaptées aux cultures et aux régions agricoles de Tunisie.',
        'allowedRoles' => ['agriculteur', 'conseiller', 'administrateur'],
        'publications' => Module::publicAdvices(12),
    ], 'front');
}

function home_controller_not_found(HomeController $controller): void
{
    $controller->render('errors/404', [
        'title' => 'Page introuvable',
        'currentPage' => '',
    ]);
}
