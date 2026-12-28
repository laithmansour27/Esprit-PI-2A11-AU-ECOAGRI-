<?php

trait AuthControllerActions
{
    public function login(): void
    {
        if (Auth::user()) {
            redirect('/marketplace');
        }

        $userController = new MarketplaceController();
        $demo = $_GET['demo'] ?? null;
        if ($demo) {
            $demoMap = [
                'agriculteur' => ['email' => 'agriculteur@ecoagri.tn', 'dest' => '/marketplace'],
                'acheteur'    => ['email' => 'acheteur@ecoagri.tn',    'dest' => '/marketplace'],
                'admin'       => ['email' => 'admin@ecoagri.tn',       'dest' => '/marketplace'],
            ];
            if (isset($demoMap[$demo])) {
                $target = $demoMap[$demo];
                try {
                    $dbUser = $userController->byEmail($target['email']);
                    if ($dbUser) {
                        if (!headers_sent()) {
                            session_regenerate_id(true);
                        }
                        unset($dbUser['mot_de_passe'], $_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
                        $_SESSION['last_activity'] = time();
                        $_SESSION['user'] = $dbUser;
                        Session::flash('success', 'Connecté en mode Démo ' . ucfirst($demo) . '.');
                        redirect($target['dest']);
                        return;
                    }
                    Session::flash('error', 'Compte de démonstration introuvable dans MySQL. Exécutez la migration initiale.');
                } catch (PDOException $e) {
                    error_log('MarketplaceController::login demo error: ' . $e->getMessage());
                    Session::flash('error', 'Connexion aux données indisponible. Vérifiez la configuration MySQL.');
                }
            }
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::csrf();
            if (($_SESSION['login_blocked_until'] ?? 0) > time()) {
                $error = 'Trop de tentatives. Réessayez dans quelques minutes.';
            } else {
                try {
                    $user = $userController->byEmail(trim((string)($_POST['email'] ?? '')));
                    if ($user && GeneralController::verifyPassword((string)($_POST['password'] ?? ''), $user['mot_de_passe'])) {
                        if (!headers_sent()) {
                            session_regenerate_id(true);
                        }
                        unset($user['mot_de_passe'], $_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
                        $_SESSION['last_activity'] = time();
                        $_SESSION['user'] = $user;
                        redirect('/marketplace');
                    }
                    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                    if ($_SESSION['login_attempts'] >= 5) {
                        $_SESSION['login_blocked_until'] = time() + 300;
                        $_SESSION['login_attempts'] = 0;
                    }
                    $error = 'Adresse e-mail ou mot de passe incorrect.';
                } catch (PDOException $e) {
                    error_log('MarketplaceController::login error: ' . $e->getMessage());
                    $error = 'Connexion aux données indisponible. Vérifiez la configuration MySQL.';
                }
            }
        }

        $this->render('auth/form', [
            'title' => 'Connexion',
            'currentPage' => 'connexion',
            'register' => false,
            'error' => $error,
            'old' => ['email' => trim((string)($_POST['email'] ?? ''))],
        ]);
    }

    public function register(): void
    {
        if (Auth::user()) {
            redirect('/marketplace');
        }

        $userController = new MarketplaceController();
        $error = null;
        $old = [
            'nom'       => trim((string)($_POST['nom'] ?? '')),
            'telephone' => trim((string)($_POST['telephone'] ?? '')),
            'role'      => trim((string)($_POST['role'] ?? '')),
            'email'     => trim((string)($_POST['email'] ?? '')),
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::csrf();
            $name = $old['nom'];
            $email = $old['email'];
            $password = (string)($_POST['password'] ?? '');
            $passwordConfirm = (string)($_POST['password_confirmation'] ?? $_POST['confirm_password'] ?? '');
            $role = $old['role'];
            $telephone = $old['telephone'];

            if (strlen($name) < 2 || strlen($name) > 100 || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 72) {
                $error = 'Indiquez un nom valide, un e-mail et un mot de passe de 8 à 72 caractères.';
            } elseif ($userController->passwordError($password) !== null) {
                $error = 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un symbole.';
            } elseif ($password !== $passwordConfirm) {
                $error = 'Les mots de passe ne correspondent pas.';
            } elseif (!in_array($role, ['agriculteur', 'acheteur'], true)) {
                $error = 'Veuillez choisir un profil valide (agriculteur ou acheteur).';
            } else {
                try {
                    $userController->createUser([
                        'nom' => $name,
                        'email' => $email,
                        'password' => $password,
                        'role' => $role,
                        'telephone' => $telephone,
                    ]);
                    Session::flash('success', 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
                    redirect('/connexion');
                } catch (InvalidArgumentException $e) {
                    $error = $e->getMessage();
                } catch (PDOException $e) {
                    error_log('MarketplaceController::register error: ' . $e->getMessage());
                    $error = $e->getCode() === '23000'
                        ? 'Cette adresse e-mail est déjà utilisée.'
                        : 'Inscription indisponible. Vérifiez la configuration MySQL.';
                } catch (RuntimeException $e) {
                    $error = $e->getMessage() ?: 'Impossible de créer le compte. Vérifiez les informations saisies.';
                }
            }
        }

        $this->render('auth/form', [
            'title' => 'Inscription',
            'currentPage' => 'inscription',
            'register' => true,
            'error' => $error,
            'old' => $old,
        ]);
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Auth::csrf();
        }

        unset($_SESSION['user'], $_SESSION['last_activity']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();
        }

        Session::start();
        if (!headers_sent()) {
            session_regenerate_id(true);
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        Session::flash('success', 'Vous êtes déconnecté.');
        redirect('/connexion');
    }
}

trait HomeControllerActions
{
    public function index(): void
    {
        redirect('/marketplace');
    }

    public function marketplaceOverview(): void
    {
        $this->render('pages/marketplace_overview', [
            'title'       => 'Marketplace agricole',
            'currentPage' => 'marketplace',
            'publicShell' => true,
            'extraCss'    => ['css/module-overview.css'],
            'publicOverview' => [
                'eyebrow' => 'Échanges agricoles en circuit court',
                'icon' => '🌾',
                'title' => 'Marketplace agricole',
                'lead' => 'Découvrez les produits et ressources agricoles proposés par les producteurs, et trouvez des offres près de chez vous.',
                'contentAnchor' => url('/marketplace/catalogue'),
                'contentLabel' => 'Explorer le catalogue',
                'contentExternal' => true,
                'sectionTitle' => 'Acheter et vendre directement, au rythme des producteurs.',
                'features' => [
                    [
                        'title' => 'Catalogue des produits',
                        'text' => 'Parcourez les produits et ressources proposés par les vendeurs de la communauté ECOAGRI.',
                        'href' => url('/marketplace/catalogue'),
                        'linkLabel' => 'Voir le catalogue',
                    ],
                    [
                        'title' => 'Catégories de produits',
                        'text' => 'Choisissez une catégorie pour trouver plus facilement les produits qui vous intéressent.',
                        'href' => url('/marketplace/catalogue#frontFilterCat'),
                        'linkLabel' => 'Choisir une catégorie',
                    ],
                ],
            ],
        ], 'front');
    }

    public function marketplace(): void
    {
        if (!Auth::user()) {
            $_SESSION['marketplace_return_after_login'] = '/marketplace/catalogue';
        }
        $user = Auth::requireUser();
        $pc = new MarketplaceController();
        $mc = new MarketplaceController();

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
        $results = $pc->search($filters, $page, 12, $user);
        $categories = $pc->categories();
        $myListings = in_array(($user['nom_role'] ?? ''), ['agriculteur', 'administrateur'], true)
            ? $pc->sellerListings((int)($user['id_user'] ?? 0))
            : [];

        $selectedMainCat = '';
        if ($filters['categorie'] !== '') {
            $matchedMain = $pc->findMainCategory($filters['categorie']);
            $selectedMainCat = $matchedMain ? $matchedMain['nom'] : $filters['categorie'];
        } elseif ($filters['famille'] !== '') {
            $matchedMain = $pc->findMainCategory($filters['famille']);
            $selectedMainCat = $matchedMain ? $matchedMain['nom'] : '';
        } elseif ($filters['sous_categorie'] !== '') {
            $matchedType = $pc->findType($filters['sous_categorie']);
            $selectedMainCat = $matchedType['main_category']['nom'] ?? '';
        }
        $selectedSubtypes = ($selectedMainCat !== '' && !empty($categories[$selectedMainCat]['subcategories']))
            ? $categories[$selectedMainCat]['subcategories']
            : [];

        $this->render('pages/marketplace', [
            'title'            => 'Marketplace agricole',
            'currentPage'      => 'marketplace',
            'currentUri'       => '/marketplace/catalogue',
            'extraCss'         => [
                'https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap',
                'css/marketplace.css',
                'css/marketplace-redesign.css',
            ],
            'extraJs'          => ['js/marketplace-shop.js'],
            'products'         => $results['items'],
            'myListings'       => $myListings,
            'pagination'       => $results,
            'filters'          => $filters,
            'categories'       => $categories,
            'families'         => $pc->families(),
            'regions'          => $pc->regions(),
            'delegations'      => $pc->delegations(),
            'sellingModes'     => $pc->sellingModes(),
            'availabilities'   => $pc->availabilities(),
            'conditions'       => $pc->conditions(),
            'selectedMainCat'  => $selectedMainCat,
            'selectedSubtypes' => $selectedSubtypes,
            'favoriteIds'      => $user ? $mc->favoriteIdsForUser((int)$user['id_user']) : [],
            'search'           => $filters['search'],
            'selectedCategory' => $filters['categorie'],
            'selectedRegion'   => $filters['gouvernorat'],
        ], 'front');
    }

    public function publishProduct(): void
    {
        $user = Auth::requireRole(['agriculteur', 'administrateur']);
        Auth::csrf();

        $name = trim((string)($_POST['nom'] ?? ''));
        $category = trim((string)($_POST['categorie'] ?? ''));
        $price = filter_var($_POST['prix'] ?? null, FILTER_VALIDATE_FLOAT);
        $quantity = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_FLOAT);
        $unit = trim((string)($_POST['unite'] ?? ''));
        $location = trim((string)($_POST['localisation'] ?? ''));

        if ($name === '' || mb_strlen($name, 'UTF-8') > 120
            || $price === false || $price <= 0
            || $quantity === false || $quantity <= 0
            || !in_array($unit, ['kg', 'tonne', 'unité', 'lot'], true)
            || $location === '' || mb_strlen($location, 'UTF-8') > 100) {
            Session::flash('error', 'Vérifiez le nom, le prix, le stock, l’unité et la localisation de votre annonce.');
            redirect('/marketplace/catalogue');
        }

        try {
            $categories = $this->categories();
            if (!isset($categories[$category])) {
                throw new InvalidArgumentException('Veuillez choisir une catégorie valide.');
            }

            $this->createFromData([
                'nom'              => $name,
                'categorie'        => $category,
                'prix'             => (float)$price,
                'stock'            => (float)$quantity,
                'unite'            => $unit,
                'telephone'        => (string)($user['telephone'] ?? ''),
                'localisation'     => $location,
                'gouvernorat'      => $location,
                'id_agriculteur'   => (int)$user['id_user'],
                'mode_vente'       => 'prix_fixe',
                'statut'           => 'valide',
                'disponibilite'    => 'disponible',
                'statut_annonce'   => 'publiee',
            ]);

            Session::flash('success', 'Votre annonce est publiée immédiatement dans le catalogue.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceController::publishProduct error: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de l’enregistrement de votre annonce.');
        }

        redirect('/marketplace/catalogue');
    }

    public function productDetail(): void
    {
        $user = Auth::user();
        $productId = (int)($_GET['id'] ?? 0);
        $pc = new MarketplaceController();
        $mc = new MarketplaceController();
        $uc = new MarketplaceController();

        $mc->syncAuctionStatuses();
        $product = $pc->afficherParId($productId);

        $isOwnerOrAdmin = $user && $product && (
            ($user['nom_role'] ?? '') === 'administrateur'
            || (int)($product['id_agriculteur'] ?? 0) === (int)$user['id_user']
        );

        if (!$product || (($product['statut'] ?? '') !== 'valide' && !$isOwnerOrAdmin) || (in_array($product['statut_annonce'] ?? 'publiee', ['brouillon', 'archivee'], true) && !$isOwnerOrAdmin)) {
            http_response_code(404);
            $this->notFound();
            return;
        }

        if (!$isOwnerOrAdmin) {
            $pc->incrementViews($productId);
            $product['vues'] = (int)($product['vues'] ?? 0) + 1;
        }

        $sellerId = (int)($product['id_agriculteur'] ?? 0);
        $sellerProfile = $uc->sellerProfileFind($sellerId);
        $sellerReviews = $mc->reviewsForSeller($sellerId);
        $auction = ($product['mode_vente'] ?? '') === 'enchere' ? $mc->auctionForProduct($productId) : null;
        $bidHistory = $auction ? $mc->bidsForProduct($productId) : [];
        $buyerOffers = $user ? $mc->negotiationsForProductByBuyer($productId, (int)$user['id_user']) : [];
        $comments = $mc->commentsForProduct($productId);
        $isFavorite = $user ? $mc->isFavoriteProduct((int)$user['id_user'], $productId) : false;

        $priceEstimate = $mc->estimatePrice([
            'categorie'   => $product['categorie'] ?? '',
            'nom'         => $product['nom'] ?? '',
            'gouvernorat' => $product['gouvernorat'] ?? '',
            'quantite'    => $product['stock'] ?? 0,
            'qualite'     => $product['attributs']['quality_grade'] ?? '',
            'etat'        => $product['etat_produit'] ?? '',
            'unite'       => $product['unite'] ?? 'kg',
        ]);

        $this->render('pages/product_detail', [
            'title'           => $product['nom'] ?? 'Fiche produit',
            'currentPage'     => 'marketplace',
            'currentUri'      => '/marketplace/produit?id=' . $productId,
            'product'         => $product,
            'images'          => $product['images'] ?? $pc->images($productId),
            'sellerProfile'   => $sellerProfile,
            'sellerReviews'   => $sellerReviews,
            'auction'         => $auction,
            'bidHistory'      => $bidHistory,
            'buyerOffers'     => $buyerOffers,
            'comments'        => $comments,
            'isFavorite'      => $isFavorite,
            'categories'      => $pc->categories(),
            'familySchemas'   => $pc->familySchemas(),
            'availabilities'  => $pc->availabilities(),
            'sellingModes'    => $pc->sellingModes(),
            'offerStatuses'   => $mc->negotiationStatuses(),
            'auctionStatuses' => $mc->auctionStatuses(),
            'priceEstimate'   => $priceEstimate,
            'similarProducts' => $pc->similar($productId, (string)($product['categorie'] ?? ''), (string)($product['famille_categorie'] ?? 'produits_agricoles'), 4),
            'sellerProducts'  => $pc->bySeller($sellerId, $productId, 4),
            'favoriteIds'     => $user ? $mc->favoriteIdsForUser((int)$user['id_user']) : [],
        ], 'front');
    }

    public function sellerProfile(): void
    {
        $user = Auth::requireUser();
        $sellerId = (int)($_GET['id'] ?? 0);
        $uc = new MarketplaceController();
        $pc = new MarketplaceController();
        $mc = new MarketplaceController();

        $seller = $uc->sellerProfileFind($sellerId);
        if (!$seller) {
            http_response_code(404);
            $this->notFound();
            return;
        }

        $listings = $pc->bySeller($sellerId, 0, 24);
        $reviews = $mc->reviewsForSeller($sellerId);
        $eligibleOrders = ($user && (int)$user['id_user'] !== $sellerId)
            ? $mc->eligibleOrdersForReview((int)$user['id_user'], $sellerId)
            : [];

        $this->render('pages/seller_profile', [
            'title'          => ($seller['nom'] ?? 'Vendeur') . ' — Profil Vendeur',
            'currentPage'    => 'marketplace',
            'currentUri'     => '/vendeur?id=' . $sellerId,
            'seller'         => $seller,
            'listings'       => $listings,
            'reviews'        => $reviews,
            'eligibleOrders' => $eligibleOrders,
            'categories'     => $pc->categories(),
            'sellingModes'   => $pc->sellingModes(),
            'availabilities' => $pc->availabilities(),
            'favoriteIds'    => $user ? $mc->favoriteIdsForUser((int)$user['id_user']) : [],
        ], 'front');
    }

    public function favorites(): void
    {
        $user = Auth::requireUser();
        $pc = new MarketplaceController();
        $mc = new MarketplaceController();
        $favorites = $mc->favoriteProductsForUser((int)$user['id_user']);

        $this->render('pages/favorites', [
            'title'          => 'Mes favoris Marketplace',
            'currentPage'    => 'favoris',
            'currentUri'     => '/favoris',
            'products'       => $favorites,
            'categories'     => $pc->categories(),
            'sellingModes'   => $pc->sellingModes(),
            'availabilities' => $pc->availabilities(),
            'favoriteIds'    => array_map(static fn(array $p): int => (int)$p['id_produit'], $favorites),
        ], 'front');
    }

    public function notifications(): void
    {
        $user = Auth::requireUser();
        $notifications = (new MarketplaceController())->notificationsForUser((int)$user['id_user'], 60);

        $this->render('pages/notifications', [
            'title'         => 'Mes notifications',
            'currentPage'   => 'notifications',
            'notifications' => $notifications,
        ], 'front');
    }

    public function auctions(): void
    {
        $user = Auth::requireUser();
        $pc = new MarketplaceController();
        $mc = new MarketplaceController();
        $results = $pc->search(['mode_vente' => 'enchere', 'sort' => 'ending_soon'], 1, 24, $user);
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

        $this->render('pages/auctions', [
            'title'          => 'Enchères agricoles',
            'currentPage'    => 'marketplace',
            'currentUri'     => '/encheres',
            'activeAuctions' => $activeAuctions,
            'closedAuctions' => $closedAuctions,
            'categories'     => $pc->categories(),
            'sellingModes'   => $pc->sellingModes(),
            'availabilities' => $pc->availabilities(),
            'favoriteIds'    => $user ? $mc->favoriteIdsForUser((int)$user['id_user']) : [],
        ], 'front');
    }

    public function notFound(): void
    {
        $this->render('home/errors/404', [
            'title'       => 'Page introuvable',
            'currentPage' => '',
        ]);
    }
}

trait ProductControllerActions
{
    private static array $categoryCache = [];

    public static function clearCategoryCache(): void
    {
        self::$categoryCache = [];
    }

    // ---- Reference Metadata & Category Hierarchy ----

    private function fallbackCategoryDefinitions(): array
    {
        return [
            [
                'id_categorie' => 1,
                'code' => 'produits_agricoles',
                'nom' => 'Produits agricoles',
                'icon' => '🌱',
                'description' => 'Fruits, légumes, céréales, olives, dattes, semences et productions agricoles',
                'ordre' => 1,
                'est_active' => 1,
                'subcategories_detailed' => [
                    ['id_sous_categorie' => 1, 'id_categorie' => 1, 'nom' => 'Fruits', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                    ['id_sous_categorie' => 2, 'id_categorie' => 1, 'nom' => 'Légumes', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                    ['id_sous_categorie' => 3, 'id_categorie' => 1, 'nom' => 'Tomates', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                    ['id_sous_categorie' => 4, 'id_categorie' => 1, 'nom' => 'Pommes de terre', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                    ['id_sous_categorie' => 5, 'id_categorie' => 1, 'nom' => 'Céréales & Grains', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 5],
                    ['id_sous_categorie' => 6, 'id_categorie' => 1, 'nom' => 'Olives & Produits oléicoles', 'unite_defaut' => 'litre', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 6],
                    ['id_sous_categorie' => 7, 'id_categorie' => 1, 'nom' => 'Dattes', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 7],
                    ['id_sous_categorie' => 8, 'id_categorie' => 1, 'nom' => 'Oranges & Agrumes', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 8],
                    ['id_sous_categorie' => 9, 'id_categorie' => 1, 'nom' => 'Semences', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 9],
                    ['id_sous_categorie' => 10, 'id_categorie' => 1, 'nom' => 'Fourrage', 'unite_defaut' => 'botte', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 10],
                    ['id_sous_categorie' => 11, 'id_categorie' => 1, 'nom' => 'Produits laitiers & Miel', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 11],
                    ['id_sous_categorie' => 12, 'id_categorie' => 1, 'nom' => 'Autres produits', 'unite_defaut' => 'kg', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
                ],
            ],
            [
                'id_categorie' => 2,
                'code' => 'animaux_elevage',
                'nom' => 'Animaux & Élevage',
                'icon' => '🐄',
                'description' => 'Bovins, ovins, caprins, volaille, camélidés et élevage agricole',
                'ordre' => 2,
                'est_active' => 1,
                'subcategories_detailed' => [
                    ['id_sous_categorie' => 13, 'id_categorie' => 2, 'nom' => 'Bovins (Vaches & Veaux)', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                    ['id_sous_categorie' => 14, 'id_categorie' => 2, 'nom' => 'Ovins (Moutons & Agneaux)', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                    ['id_sous_categorie' => 15, 'id_categorie' => 2, 'nom' => 'Caprins (Chèvres)', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                    ['id_sous_categorie' => 16, 'id_categorie' => 2, 'nom' => 'Volaille', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                    ['id_sous_categorie' => 17, 'id_categorie' => 2, 'nom' => 'Camélidés', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 5],
                    ['id_sous_categorie' => 18, 'id_categorie' => 2, 'nom' => 'Autres animaux', 'unite_defaut' => 'tête', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
                ],
            ],
            [
                'id_categorie' => 3,
                'code' => 'equipements_agricoles',
                'nom' => 'Équipements agricoles',
                'icon' => '🚜',
                'description' => 'Tracteurs, moissonneuses, systèmes d’irrigation et outillage agricole',
                'ordre' => 3,
                'est_active' => 1,
                'subcategories_detailed' => [
                    ['id_sous_categorie' => 19, 'id_categorie' => 3, 'nom' => 'Tracteurs', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                    ['id_sous_categorie' => 20, 'id_categorie' => 3, 'nom' => 'Moissonneuses', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                    ['id_sous_categorie' => 21, 'id_categorie' => 3, 'nom' => 'Systèmes d’irrigation', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                    ['id_sous_categorie' => 22, 'id_categorie' => 3, 'nom' => 'Outillage agricole', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                    ['id_sous_categorie' => 23, 'id_categorie' => 3, 'nom' => 'Autres équipements', 'unite_defaut' => 'pièce', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
                ],
            ],
            [
                'id_categorie' => 4,
                'code' => 'dechets_sous_produits',
                'nom' => 'Déchets & Sous-produits agricoles',
                'icon' => '♻️',
                'description' => 'Grignons d’olive, paille, fumier, résidus de taille et biomasse',
                'ordre' => 4,
                'est_active' => 1,
                'subcategories_detailed' => [
                    ['id_sous_categorie' => 24, 'id_categorie' => 4, 'nom' => 'Grignons d’olive', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                    ['id_sous_categorie' => 25, 'id_categorie' => 4, 'nom' => 'Paille', 'unite_defaut' => 'botte', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                    ['id_sous_categorie' => 26, 'id_categorie' => 4, 'nom' => 'Fumier', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                    ['id_sous_categorie' => 27, 'id_categorie' => 4, 'nom' => 'Résidus de taille', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                    ['id_sous_categorie' => 28, 'id_categorie' => 4, 'nom' => 'Biomasse', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 5],
                    ['id_sous_categorie' => 29, 'id_categorie' => 4, 'nom' => 'Autres sous-produits', 'unite_defaut' => 'tonne', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
                ],
            ],
        ];
    }

    public function legacyCategoryMap(): array
    {
        return [
            'produits agricoles' => ['main' => 'Produits agricoles', 'type' => null],
            'produits_agricoles' => ['main' => 'Produits agricoles', 'type' => null],
            'produits_frais' => ['main' => 'Produits agricoles', 'type' => null],
            'animaux & élevage' => ['main' => 'Animaux & Élevage', 'type' => null],
            'animaux & elevage' => ['main' => 'Animaux & Élevage', 'type' => null],
            'animaux_elevage' => ['main' => 'Animaux & Élevage', 'type' => null],
            'betail_animaux' => ['main' => 'Animaux & Élevage', 'type' => null],
            'équipements agricoles' => ['main' => 'Équipements agricoles', 'type' => null],
            'equipements agricoles' => ['main' => 'Équipements agricoles', 'type' => null],
            'equipements_agricoles' => ['main' => 'Équipements agricoles', 'type' => null],
            'equipements' => ['main' => 'Équipements agricoles', 'type' => null],
            'déchets & sous-produits agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => null],
            'dechets & sous-produits agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => null],
            'dechets_sous_produits' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => null],
            'fruits' => ['main' => 'Produits agricoles', 'type' => 'Fruits'],
            'légumes' => ['main' => 'Produits agricoles', 'type' => 'Légumes'],
            'legumes' => ['main' => 'Produits agricoles', 'type' => 'Légumes'],
            'tomates' => ['main' => 'Produits agricoles', 'type' => 'Tomates'],
            'pommes de terre' => ['main' => 'Produits agricoles', 'type' => 'Pommes de terre'],
            'céréales & grains' => ['main' => 'Produits agricoles', 'type' => 'Céréales & Grains'],
            'cereales' => ['main' => 'Produits agricoles', 'type' => 'Céréales & Grains'],
            'olives & huile' => ['main' => 'Produits agricoles', 'type' => 'Olives & Produits oléicoles'],
            'olives & produits oléicoles' => ['main' => 'Produits agricoles', 'type' => 'Olives & Produits oléicoles'],
            'dattes' => ['main' => 'Produits agricoles', 'type' => 'Dattes'],
            'agrumes' => ['main' => 'Produits agricoles', 'type' => 'Oranges & Agrumes'],
            'oranges & agrumes' => ['main' => 'Produits agricoles', 'type' => 'Oranges & Agrumes'],
            'semences' => ['main' => 'Produits agricoles', 'type' => 'Semences'],
            'fourrage' => ['main' => 'Produits agricoles', 'type' => 'Fourrage'],
            'laitier & miel' => ['main' => 'Produits agricoles', 'type' => 'Produits laitiers & Miel'],
            'produits laitiers & miel' => ['main' => 'Produits agricoles', 'type' => 'Produits laitiers & Miel'],
            'produits du terroir' => ['main' => 'Produits agricoles', 'type' => 'Autres produits'],
            'bovins' => ['main' => 'Animaux & Élevage', 'type' => 'Bovins (Vaches & Veaux)'],
            'vache' => ['main' => 'Animaux & Élevage', 'type' => 'Bovins (Vaches & Veaux)'],
            'ovins' => ['main' => 'Animaux & Élevage', 'type' => 'Ovins (Moutons & Agneaux)'],
            'mouton' => ['main' => 'Animaux & Élevage', 'type' => 'Ovins (Moutons & Agneaux)'],
            'caprins' => ['main' => 'Animaux & Élevage', 'type' => 'Caprins (Chèvres)'],
            'volaille' => ['main' => 'Animaux & Élevage', 'type' => 'Volaille'],
            'camélidés' => ['main' => 'Animaux & Élevage', 'type' => 'Camélidés'],
            'tracteurs' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
            'tracteur' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
            'matériel agricole' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
            'materiel agricole' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
            'moissonneuses' => ['main' => 'Équipements agricoles', 'type' => 'Moissonneuses'],
            'systèmes d’irrigation' => ['main' => 'Équipements agricoles', 'type' => 'Systèmes d’irrigation'],
            'outillage agricole' => ['main' => 'Équipements agricoles', 'type' => 'Outillage agricole'],
            'déchets agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Grignons d’olive'],
            'dechets agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Grignons d’olive'],
            'grignons d’olive' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Grignons d’olive'],
            'paille' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Paille'],
            'fumier' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Fumier'],
            'résidus de taille' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Résidus de taille'],
            'biomasse' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Biomasse'],
        ];
    }

    private function fetchCategoriesFromDb(): array
    {
        if (isset(self::$categoryCache['raw'])) {
            return self::$categoryCache['raw'];
        }

        try {
            $pdo = $this->pdo();
            $catStmt = $pdo->prepare(
                "SELECT c.id_categorie, c.code, c.nom, c.icon, c.description, c.ordre, c.est_active,
                        COUNT(DISTINCT p.id_produit) AS total_products,
                        SUM(CASE WHEN p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') = 'publiee' THEN 1 ELSE 0 END) AS active_products,
                        COALESCE(SUM(p.stock), 0) AS total_stock
                 FROM marketplace_categories c
                 LEFT JOIN produits p ON p.id_categorie = c.id_categorie
                 GROUP BY c.id_categorie
                 ORDER BY c.ordre ASC, c.id_categorie ASC"
            );
            $catStmt->execute();
            $cats = $catStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($cats)) {
                self::$categoryCache['raw'] = $this->fallbackCategoryDefinitions();
                return self::$categoryCache['raw'];
            }

            $subStmt = $pdo->prepare(
                "SELECT s.id_sous_categorie, s.id_categorie, s.nom, s.unite_defaut,
                        s.est_personnalisable, s.est_active, s.ordre,
                        COUNT(DISTINCT p.id_produit) AS product_count
                 FROM marketplace_sous_categories s
                 LEFT JOIN produits p ON p.id_sous_categorie = s.id_sous_categorie
                 GROUP BY s.id_sous_categorie
                 ORDER BY s.id_categorie ASC, s.ordre ASC, s.id_sous_categorie ASC"
            );
            $subStmt->execute();
            $subs = $subStmt->fetchAll(PDO::FETCH_ASSOC);

            $subsByCat = [];
            foreach ($subs as $sub) {
                $catId = (int)$sub['id_categorie'];
                $sub['id_sous_categorie'] = (int)$sub['id_sous_categorie'];
                $sub['id_categorie'] = $catId;
                $sub['est_personnalisable'] = (int)$sub['est_personnalisable'];
                $sub['est_active'] = (int)$sub['est_active'];
                $sub['ordre'] = (int)$sub['ordre'];
                $sub['product_count'] = (int)($sub['product_count'] ?? 0);
                $subsByCat[$catId][] = $sub;
            }

            foreach ($cats as &$cat) {
                $catId = (int)$cat['id_categorie'];
                $cat['id_categorie'] = $catId;
                $cat['ordre'] = (int)$cat['ordre'];
                $cat['est_active'] = (int)$cat['est_active'];
                $cat['total_products'] = (int)($cat['total_products'] ?? 0);
                $cat['active_products'] = (int)($cat['active_products'] ?? 0);
                $cat['total_stock'] = (float)($cat['total_stock'] ?? 0);
                $cat['subcategories_detailed'] = $subsByCat[$catId] ?? [];
            }
            unset($cat);

            self::$categoryCache['raw'] = $cats;
            return $cats;
        } catch (PDOException $e) {
            error_log('MarketplaceController::fetchCategoriesFromDb error: ' . $e->getMessage());
            self::$categoryCache['raw'] = $this->fallbackCategoryDefinitions();
            return self::$categoryCache['raw'];
        }
    }

    private function formatCategoryEntry(array $cat, bool $activeOnly = true): array
    {
        $detailed = [];
        $names = [];
        $customizable = [];
        $defaultUnits = [];
        $seenSubcategories = [];
        $categoryCode = (string) ($cat['code'] ?? '');
        $canonicalCategory = null;
        $canonicalSubcategories = [];

        foreach ($this->fallbackCategoryDefinitions() as $fallbackCategory) {
            if ((string) $fallbackCategory['code'] === $categoryCode) {
                $canonicalCategory = $fallbackCategory;
            }
            foreach ($fallbackCategory['subcategories_detailed'] as $fallbackSubcategory) {
                $canonicalSubcategories[(int) $fallbackSubcategory['id_sous_categorie']] = $fallbackSubcategory;
            }
        }

        $categoryName = (string) $cat['nom'];
        if (str_contains($categoryName, '?') && $canonicalCategory !== null) {
            $categoryName = $canonicalCategory['nom'];
        }
        $description = (string) ($cat['description'] ?? '');
        if (str_contains($description, '?') && $canonicalCategory !== null) {
            $description = $canonicalCategory['description'];
        }

        foreach ($cat['subcategories_detailed'] ?? [] as $sub) {
            if ($activeOnly && empty($sub['est_active'])) {
                continue;
            }
            $subcategoryId = (int) ($sub['id_sous_categorie'] ?? 0);
            $canonicalSubcategory = $canonicalSubcategories[$subcategoryId] ?? null;
            if (str_contains((string) ($sub['nom'] ?? ''), '?') && $canonicalSubcategory !== null) {
                $sub['nom'] = $canonicalSubcategory['nom'];
            }
            if (str_contains((string) ($sub['unite_defaut'] ?? ''), '?') && $canonicalSubcategory !== null) {
                $sub['unite_defaut'] = $canonicalSubcategory['unite_defaut'];
            }
            $subcategoryName = trim((string) $sub['nom']);
            $subcategoryKey = function_exists('mb_strtolower')
                ? mb_strtolower($subcategoryName, 'UTF-8')
                : strtolower($subcategoryName);
            if (isset($seenSubcategories[$subcategoryKey])) {
                continue;
            }
            $seenSubcategories[$subcategoryKey] = true;

            $detailed[] = $sub;
            $names[] = $subcategoryName;
            if (!empty($sub['est_personnalisable'])) {
                $customizable[] = $sub['nom'];
            }
            if (!empty($sub['unite_defaut'])) {
                $defaultUnits[$sub['nom']] = $sub['unite_defaut'];
            }
        }

        return [
            'id_categorie'           => (int)$cat['id_categorie'],
            'code'                   => $categoryCode,
            'family'                 => $categoryCode,
            'nom'                    => $categoryName,
            'icon'                   => (string)$cat['icon'],
            'description'            => $description,
            'ordre'                  => (int)($cat['ordre'] ?? 0),
            'est_active'             => (int)($cat['est_active'] ?? 1),
            'total_products'         => (int)($cat['total_products'] ?? 0),
            'active_products'        => (int)($cat['active_products'] ?? 0),
            'total_stock'            => (float)($cat['total_stock'] ?? 0),
            'subcategories'          => $names,
            'subcategories_detailed' => $detailed,
            'customizable_types'     => $customizable,
            'default_units'          => $defaultUnits,
        ];
    }

    public function mainCategories(bool $activeOnly = true): array
    {
        $cacheKey = $activeOnly ? 'main_active' : 'main_all';
        if (isset(self::$categoryCache[$cacheKey])) {
            return self::$categoryCache[$cacheKey];
        }

        $result = [];
        foreach ($this->fetchCategoriesFromDb() as $cat) {
            if ($activeOnly && empty($cat['est_active'])) {
                continue;
            }
            $formattedCategory = $this->formatCategoryEntry($cat, $activeOnly);
            $result[$formattedCategory['nom']] = $formattedCategory;
        }

        self::$categoryCache[$cacheKey] = $result;
        return $result;
    }

    public function allCategoriesWithTypes(bool $activeOnly = false): array
    {
        return array_values($this->mainCategories($activeOnly));
    }

    public function findMainCategory($identifier): ?array
    {
        if ($identifier === null || $identifier === '') {
            return null;
        }

        $cats = $this->mainCategories(false);
        if (is_numeric($identifier)) {
            $id = (int)$identifier;
            foreach ($cats as $cat) {
                if ($cat['id_categorie'] === $id) {
                    return $cat;
                }
            }
        }

        $needle = mb_strtolower(trim((string)$identifier));
        foreach ($cats as $cat) {
            if (mb_strtolower($cat['nom']) === $needle || mb_strtolower($cat['code']) === $needle) {
                return $cat;
            }
        }

        $legacy = $this->legacyCategoryMap();
        if (isset($legacy[$needle])) {
            $mainName = $legacy[$needle]['main'];
            return $cats[$mainName] ?? null;
        }

        return null;
    }

    public function findType($identifier, ?int $categoryId = null): ?array
    {
        if ($identifier === null || $identifier === '') {
            return null;
        }

        $cats = $this->mainCategories(false);
        $isNumeric = is_numeric($identifier);
        $needle = mb_strtolower(trim((string)$identifier));

        foreach ($cats as $cat) {
            if ($categoryId !== null && $cat['id_categorie'] !== $categoryId) {
                continue;
            }
            foreach ($cat['subcategories_detailed'] as $sub) {
                if ($isNumeric && (int)$sub['id_sous_categorie'] === (int)$identifier) {
                    $sub['main_category'] = $cat;
                    return $sub;
                }
                if (mb_strtolower($sub['nom']) === $needle) {
                    $sub['main_category'] = $cat;
                    return $sub;
                }
            }
        }

        if ($categoryId === null) {
            $legacy = $this->legacyCategoryMap();
            if (isset($legacy[$needle]) && !empty($legacy[$needle]['type'])) {
                $mappedType = mb_strtolower($legacy[$needle]['type']);
                $mappedMain = $legacy[$needle]['main'];
                if (isset($cats[$mappedMain])) {
                    foreach ($cats[$mappedMain]['subcategories_detailed'] as $sub) {
                        if (mb_strtolower($sub['nom']) === $mappedType) {
                            $sub['main_category'] = $cats[$mappedMain];
                            return $sub;
                        }
                    }
                }
            }
        }

        return null;
    }

    public function normalizeCategorySelection($categoryInput, $typeInput = null, ?string $customType = null): ?array
    {
        $catRaw = trim((string)($categoryInput ?? ''));
        $typeRaw = trim((string)($typeInput ?? ''));
        $customRaw = trim((string)($customType ?? ''));

        $legacy = $this->legacyCategoryMap();
        $catNeedle = mb_strtolower($catRaw);
        $main = $this->findMainCategory($catRaw);

        if ($main === null && $typeRaw !== '') {
            $foundType = $this->findType($typeRaw);
            if ($foundType !== null) {
                $main = $foundType['main_category'];
            }
        }

        if ($main === null) {
            return null;
        }

        $resolvedType = null;
        if ($typeRaw !== '') {
            $resolvedType = $this->findType($typeRaw, $main['id_categorie']);
            if ($resolvedType === null) {
                $typeNeedle = mb_strtolower($typeRaw);
                if (isset($legacy[$typeNeedle]) && !empty($legacy[$typeNeedle]['type']) && $legacy[$typeNeedle]['main'] === $main['nom']) {
                    $resolvedType = $this->findType($legacy[$typeNeedle]['type'], $main['id_categorie']);
                }
            }
            if ($resolvedType === null && $customRaw === '') {
                $customCandidate = $typeRaw;
                foreach ($main['subcategories_detailed'] as $sub) {
                    if (!empty($sub['est_personnalisable']) && !empty($sub['est_active'])) {
                        $resolvedType = $sub;
                        $customRaw = $customCandidate;
                        break;
                    }
                }
            }
        }

        if ($resolvedType === null && isset($legacy[$catNeedle]) && !empty($legacy[$catNeedle]['type'])) {
            $resolvedType = $this->findType($legacy[$catNeedle]['type'], $main['id_categorie']);
        }

        $finalCustom = null;
        if ($resolvedType !== null && !empty($resolvedType['est_personnalisable']) && $customRaw !== '') {
            $finalCustom = mb_substr($customRaw, 0, 100);
        }

        return [
            'id_categorie'      => $main['id_categorie'],
            'id_sous_categorie' => $resolvedType ? (int)$resolvedType['id_sous_categorie'] : null,
            'categorie'         => $main['nom'],
            'famille_categorie' => $main['code'],
            'sous_categorie'    => $resolvedType ? (string)$resolvedType['nom'] : null,
            'type_personnalise' => $finalCustom,
            'unite_defaut'      => $resolvedType['unite_defaut'] ?? null,
        ];
    }

    public function createCategoryType(int $categoryId, string $name, ?string $defaultUnit = null, bool $isCustomizable = false, int $order = 50): int
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Le nom du type de produit est requis (max 100 caractères).');
        }
        $main = $this->findMainCategory($categoryId);
        if (!$main) {
            throw new InvalidArgumentException('Catégorie principale introuvable.');
        }

        $sub = MarketplaceModel::SubCategory(
            null,
            $categoryId,
            $name,
            $defaultUnit !== null && trim($defaultUnit) !== '' ? mb_substr(trim($defaultUnit), 0, 20) : 'kg',
            $isCustomizable,
            true,
            max(1, min(999, $order))
        );

        try {
            $pdo = $this->pdo();
            $dup = $pdo->prepare(
                'SELECT id_sous_categorie FROM marketplace_sous_categories
                 WHERE id_categorie = :id_categorie AND LOWER(nom) = LOWER(:nom) LIMIT 1'
            );
            $dup->execute([':id_categorie' => $sub->getIdCategorie(), ':nom' => $sub->getNom()]);
            if ($dup->fetchColumn()) {
                throw new InvalidArgumentException('Ce type de produit existe déjà dans cette catégorie.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO marketplace_sous_categories (id_categorie, nom, unite_defaut, est_personnalisable, est_active, ordre)
                 VALUES (:id_categorie, :nom, :unite_defaut, :est_personnalisable, 1, :ordre)'
            );
            $stmt->execute([
                ':id_categorie'        => $sub->getIdCategorie(),
                ':nom'                 => $sub->getNom(),
                ':unite_defaut'        => $sub->getUniteDefaut(),
                ':est_personnalisable' => $sub->isEstPersonnalisable() ? 1 : 0,
                ':ordre'               => $sub->getOrdre(),
            ]);

            self::clearCategoryCache();
            return (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('MarketplaceController::createCategoryType error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateCategoryType(int $typeId, int $categoryId, string $name, ?string $defaultUnit = null, bool $isCustomizable = false, int $order = 50): bool
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Le nom du type de produit est requis (max 100 caractères).');
        }
        $existing = $this->findType($typeId);
        if (!$existing) {
            throw new InvalidArgumentException('Type de produit introuvable.');
        }
        $main = $this->findMainCategory($categoryId);
        if (!$main) {
            throw new InvalidArgumentException('Catégorie principale introuvable.');
        }

        $pdo = $this->pdo();
        try {
            $dup = $pdo->prepare(
                'SELECT id_sous_categorie FROM marketplace_sous_categories
                 WHERE id_categorie = :id_categorie AND LOWER(nom) = LOWER(:nom) AND id_sous_categorie != :id_sous_categorie LIMIT 1'
            );
            $dup->execute([':id_categorie' => $categoryId, ':nom' => $name, ':id_sous_categorie' => $typeId]);
            if ($dup->fetchColumn()) {
                throw new InvalidArgumentException('Un autre type de produit porte déjà ce nom dans cette catégorie.');
            }

            $unit = $defaultUnit !== null && trim($defaultUnit) !== '' ? mb_substr(trim($defaultUnit), 0, 20) : 'kg';

            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'UPDATE marketplace_sous_categories
                 SET id_categorie = :id_categorie, nom = :nom, unite_defaut = :unite_defaut,
                     est_personnalisable = :est_personnalisable, ordre = :ordre
                 WHERE id_sous_categorie = :id_sous_categorie'
            );
            $stmt->execute([
                ':id_categorie'        => $categoryId,
                ':nom'                 => $name,
                ':unite_defaut'        => $unit,
                ':est_personnalisable' => $isCustomizable ? 1 : 0,
                ':ordre'               => max(1, min(999, $order)),
                ':id_sous_categorie'   => $typeId,
            ]);

            $sync = $pdo->prepare(
                'UPDATE produits
                 SET id_categorie = :id_categorie, categorie = :categorie,
                     famille_categorie = :famille_categorie, sous_categorie = :sous_categorie
                 WHERE id_sous_categorie = :id_sous_categorie'
            );
            $sync->execute([
                ':id_categorie'      => $main['id_categorie'],
                ':categorie'         => $main['nom'],
                ':famille_categorie' => $main['code'],
                ':sous_categorie'    => $name,
                ':id_sous_categorie' => $typeId,
            ]);

            $pdo->commit();
            self::clearCategoryCache();
            return true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::updateCategoryType error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function toggleCategoryTypeActive(int $typeId, bool $active): bool
    {
        if ($typeId <= 0) {
            return false;
        }

        try {
            $stmt = $this->pdo()->prepare(
                'UPDATE marketplace_sous_categories SET est_active = :est_active WHERE id_sous_categorie = :id_sous_categorie'
            );
            $stmt->execute([':est_active' => $active ? 1 : 0, ':id_sous_categorie' => $typeId]);
            self::clearCategoryCache();
            return $stmt->rowCount() >= 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::toggleCategoryTypeActive error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteOrReassignCategoryType(int $typeId, ?int $reassignToTypeId = null): bool
    {
        $existing = $this->findType($typeId);
        if (!$existing) {
            throw new InvalidArgumentException('Type de produit introuvable.');
        }

        $pdo = $this->pdo();
        try {
            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE id_sous_categorie = :id_sous_categorie');
            $countStmt->execute([':id_sous_categorie' => $typeId]);
            $usedCount = (int)$countStmt->fetchColumn();

            if ($usedCount > 0) {
                if ($reassignToTypeId === null || $reassignToTypeId === $typeId) {
                    throw new RuntimeException('Ce type est utilisé par ' . $usedCount . ' annonce(s). Choisissez un type de remplacement avant de le supprimer ou désactivez-le.');
                }
                $target = $this->findType($reassignToTypeId);
                if (!$target) {
                    throw new InvalidArgumentException('Type de remplacement introuvable.');
                }

                $pdo->beginTransaction();
                $targetMain = $target['main_category'];
                $upd = $pdo->prepare(
                    'UPDATE produits
                     SET id_categorie = :id_categorie, id_sous_categorie = :new_sub_id,
                         categorie = :categorie, famille_categorie = :famille_categorie, sous_categorie = :sous_categorie
                     WHERE id_sous_categorie = :old_sub_id'
                );
                $upd->execute([
                    ':id_categorie'      => $targetMain['id_categorie'],
                    ':new_sub_id'        => (int)$target['id_sous_categorie'],
                    ':categorie'         => $targetMain['nom'],
                    ':famille_categorie' => $targetMain['code'],
                    ':sous_categorie'    => $target['nom'],
                    ':old_sub_id'        => $typeId,
                ]);
                $del = $pdo->prepare('DELETE FROM marketplace_sous_categories WHERE id_sous_categorie = :id_sous_categorie');
                $del->execute([':id_sous_categorie' => $typeId]);
                $pdo->commit();
            } else {
                $del = $pdo->prepare('DELETE FROM marketplace_sous_categories WHERE id_sous_categorie = :id_sous_categorie');
                $del->execute([':id_sous_categorie' => $typeId]);
            }

            self::clearCategoryCache();
            return true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::deleteOrReassignCategoryType error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function families(): array
    {
        $families = [];
        foreach ($this->mainCategories(false) as $cat) {
            $families[$cat['code']] = [
                'id'    => $cat['id_categorie'],
                'label' => $cat['nom'],
                'icon'  => $cat['icon'],
                'desc'  => $cat['description'],
            ];
        }
        return $families;
    }

    public function categories(): array
    {
        $out = [];
        foreach ($this->mainCategories(true) as $name => $cat) {
            $out[$name] = [
                'id_categorie'           => $cat['id_categorie'],
                'code'                   => $cat['code'],
                'label'                  => $name,
                'family'                 => $cat['code'],
                'icon'                   => $cat['icon'],
                'description'            => $cat['description'],
                'subcategories'          => $cat['subcategories'],
                'subcategories_detailed' => $cat['subcategories_detailed'],
                'customizable_types'     => $cat['customizable_types'],
                'default_units'          => $cat['default_units'],
            ];
        }
        return $out;
    }

    public function familyForCategory(string $category): string
    {
        $main = $this->findMainCategory($category);
        return $main ? (string)$main['code'] : 'produits_agricoles';
    }

    public function familySchemas(): array
    {
        return [
            'produits_agricoles' => [
                'variety'            => ['label' => 'Variété', 'type' => 'text', 'placeholder' => 'Ex: Rio Grande, Deglet Nour, Maltaise, Chemlali'],
                'harvest_date'       => ['label' => 'Date de récolte', 'type' => 'date', 'placeholder' => ''],
                'production_method'  => ['label' => 'Mode de production', 'type' => 'select', 'options' => ['Biologique', 'Conventionnel', 'Raisonnée', 'Autre']],
                'quality_grade'      => ['label' => 'Calibre / Grade qualité', 'type' => 'select', 'options' => ['Extra / Premium', 'Premier choix', 'Standard', 'Industriel']],
                'storage_conditions' => ['label' => 'Conditions de stockage', 'type' => 'text', 'placeholder' => 'Ex: Chambre froide 8°C, hangar ventilé'],
                'expected_freshness' => ['label' => 'Fraîcheur estimée', 'type' => 'text', 'placeholder' => 'Ex: 7 jours, 18 mois en cuve inox'],
                'min_order_quantity' => ['label' => 'Quantité minimale de commande', 'type' => 'text', 'placeholder' => 'Ex: 10 kg ou 2 caisses'],
            ],
            'animaux_elevage' => [
                'breed'            => ['label' => 'Race', 'type' => 'text', 'placeholder' => 'Ex: Holstein, Barbarine, Alpine'],
                'age'              => ['label' => 'Âge', 'type' => 'text', 'placeholder' => 'Ex: 18 mois, 2 ans'],
                'gender'           => ['label' => 'Sexe', 'type' => 'select', 'options' => ['Mâle', 'Femelle', 'Mixte / Lot']],
                'average_weight'   => ['label' => 'Poids moyen', 'type' => 'text', 'placeholder' => 'Ex: 480 kg, 45 kg'],
                'health_info'      => ['label' => 'État sanitaire', 'type' => 'text', 'placeholder' => 'Ex: Suivi vétérinaire mensuel, excellent état'],
                'vaccination_info' => ['label' => 'Vaccination', 'type' => 'text', 'placeholder' => 'Ex: Fièvre aphteuse, clavelée à jour'],
            ],
            'equipements_agricoles' => [
                'brand'                 => ['label' => 'Marque', 'type' => 'text', 'placeholder' => 'Ex: New Holland, Massey Ferguson, Netafim'],
                'model'                 => ['label' => 'Modèle', 'type' => 'text', 'placeholder' => 'Ex: TD5.95, 290'],
                'manufacturing_year'    => ['label' => 'Année de fabrication', 'type' => 'number', 'placeholder' => 'Ex: 2021'],
                'condition'             => ['label' => 'État du matériel', 'type' => 'select', 'options' => ['Neuf', 'Excellent', 'Bon', 'Occasion']],
                'transaction_type'      => ['label' => 'Vente ou Location', 'type' => 'select', 'options' => ['Vente', 'Location', 'Vente ou Location']],
                'rental_rate_day'       => ['label' => 'Tarif location / jour (DT)', 'type' => 'number', 'placeholder' => 'Ex: 220'],
                'rental_rate_week'      => ['label' => 'Tarif location / semaine (DT)', 'type' => 'number', 'placeholder' => 'Ex: 1350'],
                'rental_rate_month'     => ['label' => 'Tarif location / mois (DT)', 'type' => 'number', 'placeholder' => 'Ex: 4500'],
                'availability_schedule' => ['label' => 'Disponibilité', 'type' => 'text', 'placeholder' => 'Ex: Immédiate / À partir de lundi'],
            ],
            'dechets_sous_produits' => [
                'intended_use'         => ['label' => 'Usage prévu', 'type' => 'select', 'options' => ['Engrais / Compost', 'Alimentation animale', 'Biomasse / Énergie', 'Autre']],
                'processing_condition' => ['label' => 'État de préparation', 'type' => 'select', 'options' => ['Brut', 'Séché', 'Composté', 'Broyé', 'Conditionné']],
                'logistics_option'     => ['label' => 'Collecte ou livraison', 'type' => 'select', 'options' => ['Collecte sur place', 'Livraison possible', 'Collecte ou livraison']],
            ],
        ];
    }

    public function validateAttributes(string $category, array $rawAttrs): array
    {
        $family = $this->familyForCategory($category);
        $schemas = $this->familySchemas();
        $schema = $schemas[$family] ?? [];

        $clean = [];
        $errors = [];

        foreach ($schema as $key => $field) {
            if (!array_key_exists($key, $rawAttrs)) {
                continue;
            }
            $val = trim((string)$rawAttrs[$key]);
            if ($val === '') {
                continue;
            }
            if (($field['type'] ?? '') === 'select' && !empty($field['options']) && !in_array($val, $field['options'], true)) {
                $errors[$key] = "Valeur invalide pour « {$field['label']} ».";
                continue;
            }
            if (($field['type'] ?? '') === 'number' && !is_numeric($val)) {
                $errors[$key] = "Le champ « {$field['label']} » doit être numérique.";
                continue;
            }
            if (($field['type'] ?? '') === 'date' && strtotime($val) === false) {
                $errors[$key] = "Date invalide pour « {$field['label']} ».";
                continue;
            }
            $clean[$key] = mb_substr($val, 0, 200, 'UTF-8');
        }

        return ['clean' => $clean, 'errors' => $errors];
    }

    public function units(): array
    {
        return [
            'kg'     => 'Kilogramme (kg)',
            'tonne'  => 'Tonne (t)',
            'tête'   => 'Tête (bétail : vaches, moutons, chèvres)',
            'pièce'  => 'Pièce / Unité / Équipement',
            'litre'  => 'Litre (l)',
            'botte'  => 'Botte (foin, paille)',
            'cageot' => 'Cageot / Caisse',
            'sac'    => 'Sac (25kg / 50kg)',
            'jour'   => 'Par jour (location)',
        ];
    }

    public function availabilities(): array
    {
        return [
            'disponible' => ['label' => 'Disponible immédiatement', 'badge' => 'badge-dispo', 'icon' => '🟢', 'short' => 'En stock'],
            'reserve'    => ['label' => 'Réservé / En cours', 'badge' => 'badge-reserve', 'icon' => '🟡', 'short' => 'Réservé'],
            'vendu'      => ['label' => 'Vendu / Épuisé', 'badge' => 'badge-vendu', 'icon' => '⚪', 'short' => 'Épuisé'],
        ];
    }

    public function listingStatuses(): array
    {
        return [
            'brouillon' => ['label' => 'Brouillon', 'badge' => 'badge-vendu', 'icon' => '📝'],
            'publiee'   => ['label' => 'Publiée', 'badge' => 'badge-dispo', 'icon' => '🟢'],
            'reservee'  => ['label' => 'Réservée', 'badge' => 'badge-reserve', 'icon' => '🟡'],
            'vendue'    => ['label' => 'Vendue', 'badge' => 'badge-vendu', 'icon' => '✅'],
            'archivee'  => ['label' => 'Archivée', 'badge' => 'badge-vendu', 'icon' => '📦'],
        ];
    }

    public function sellingModes(): array
    {
        return [
            'prix_fixe'  => ['label' => 'Prix fixe (Achat direct)', 'short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'],
            'negociable' => ['label' => 'Négociable (Faire une offre)', 'short' => 'Négociable', 'badge' => 'badge-reserve', 'icon' => '🤝'],
            'enchere'    => ['label' => 'Enchère en ligne', 'short' => 'Enchère', 'badge' => 'badge-admin', 'icon' => '🔨'],
            'location'   => ['label' => 'Location d’équipement', 'short' => 'Location', 'badge' => 'badge-farmer', 'icon' => '🚜'],
        ];
    }

    public function conditions(): array
    {
        return ['Frais', 'Neuf', 'Excellent', 'Bon', 'Occasion', 'Standard'];
    }

    public function regions(): array
    {
        return [
            'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba',
            'Kairouan', 'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'La Manouba',
            'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana',
            'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan',
        ];
    }

    public function delegations(): array
    {
        return [
            'Ariana'      => ['Ariana Ville', 'La Soukra', 'Raoued', 'Sidi Thabet', 'Kalâat el-Andalous', 'Mnihla'],
            'Béja'        => ['Béja Nord', 'Béja Sud', 'Téboursouk', 'Medjez El Bab', 'Testour', 'Nefza', 'Amdoun'],
            'Ben Arous'   => ['Ben Arous', 'Mornag', 'Fouchana', 'Hammam Lif', 'Rades', 'Ezzahra'],
            'Bizerte'     => ['Bizerte Nord', 'Mateur', 'Menzel Bourguiba', 'Ras Jebel', 'Ghezala', 'Sejnane', 'Utique'],
            'Gabès'       => ['Gabès Ville', 'El Hamma', 'Mareth', 'Métouia', 'Ghannouch'],
            'Gafsa'       => ['Gafsa Nord', 'Gafsa Sud', 'El Guettar', 'Métlaoui', 'Redeyef', 'Sidi Aïch'],
            'Jendouba'    => ['Jendouba', 'Bou Salem', 'Tabarka', 'Aïn Draham', 'Ghardimaou', 'Fernana'],
            'Kairouan'    => ['Kairouan Nord', 'Sbikha', 'Haffouz', 'Oueslatia', 'Bouhajla', 'Nasrallah'],
            'Kasserine'   => ['Kasserine Nord', 'Sbeïtla', 'Fériana', 'Thala', 'Foussana'],
            'Kébili'      => ['Kébili Nord', 'Kébili Sud', 'Douz Nord', 'Douz Sud', 'Souk Lahad'],
            'Le Kef'      => ['Le Kef Ouest', 'Dahmani', 'Tajerouine', 'Nebeur', 'Sakiet Sidi Youssef'],
            'Mahdia'      => ['Mahdia', 'Ksour Essef', 'El Jem', 'Chorbane', 'Bou Merdes', 'Souassi'],
            'La Manouba'  => ['Manouba', 'Oued Ellil', 'Tebourba', 'Mornaguia', 'Jedaida', 'Borj El Amri'],
            'Médenine'    => ['Médenine Nord', 'Zarzis', 'Ben Gardane', 'Djerba Houmt Souk', 'Beni Khedache'],
            'Monastir'    => ['Monastir', 'Moknine', 'Jemmal', 'Téboulba', 'Sahline', 'Zéramdine'],
            'Nabeul'      => ['Nabeul', 'Korba', 'Menzel Temime', 'Grombalia', 'Soliman', 'Hammamet', 'Kélibia', 'Haouaria'],
            'Sfax'        => ['Sfax Ville', 'El Amra', 'Jebeniana', 'Agareb', 'Mahrès', 'Skhira', 'Hencha'],
            'Sidi Bouzid' => ['Sidi Bouzid Ouest', 'Regueb', 'Meknassy', 'Jilma', 'Bir El Hafey', 'Menzel Bouzaiane'],
            'Siliana'     => ['Siliana Nord', 'Gaâfour', 'Makthar', 'Bou Arada', 'El Krib', 'Bargou'],
            'Sousse'      => ['Sousse Ville', 'Enfidha', 'Msaken', 'Kalâa Kebira', 'Sidi Bou Ali', 'Kondar'],
            'Tataouine'   => ['Tataouine Nord', 'Ghomrassen', 'Remada', 'Bir Lahmar', 'Dehiba'],
            'Tozeur'      => ['Tozeur', 'Nefta', 'Degache', 'Tamaghza', 'Hazoua'],
            'Tunis'       => ['Tunis Médina', 'Le Bardo', 'La Marsa', 'Sidi Hassine', 'Carthage', 'El Kram'],
            'Zaghouan'    => ['Zaghouan', 'El Fahs', 'Zriba', 'Bir Mcherga', 'Nadhour'],
        ];
    }

    public function validateProduct(array $data): array
    {
        $errors = [];
        $nom = trim((string)($data['nom'] ?? ''));
        $categorie = trim((string)($data['categorie'] ?? ''));
        $sousCategorie = trim((string)($data['sous_categorie'] ?? ''));
        $typePerso = trim((string)($data['type_personnalise'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $prix = (float)($data['prix'] ?? 0);
        $stock = (float)($data['stock'] ?? 0);

        if (strlen($nom) < 2 || strlen($nom) > 120) {
            $errors['nom'] = 'Le nom du produit doit comporter entre 2 et 120 caractères.';
        }
        $resolvedCat = $this->normalizeCategorySelection($categorie, $sousCategorie, $typePerso);
        if ($categorie === '' || !$resolvedCat) {
            $errors['categorie'] = 'Veuillez sélectionner une catégorie principale valide.';
        } elseif ($sousCategorie !== '' && empty($resolvedCat['sous_categorie'])) {
            $errors['sous_categorie'] = 'Veuillez sélectionner un type de produit valide pour cette catégorie.';
        }
        if (strlen($description) < 5) {
            $errors['description'] = 'Veuillez fournir une description détaillée du produit (au moins 5 caractères).';
        }
        if ($prix <= 0) {
            $errors['prix'] = 'Le prix unitaire doit être supérieur à 0 DT.';
        }
        if ($stock < 0) {
            $errors['stock'] = 'La quantité en stock ne peut pas être négative.';
        }
        $modeVente = (string)($data['mode_vente'] ?? 'prix_fixe');
        if (!array_key_exists($modeVente, $this->sellingModes())) {
            $errors['mode_vente'] = 'Mode de vente invalide.';
        }
        return $errors;
    }

    // ---- Entity Hydration & Presentation Array Mapping ----

    private function baseSelectSql(): string
    {
        return "SELECT p.id_produit, p.nom, p.id_categorie, p.id_sous_categorie,
                       p.categorie, p.famille_categorie, p.sous_categorie, p.type_personnalise,
                       p.description, p.attributs_json, p.prix, p.mode_vente, p.stock, p.quantite_min, p.unite,
                       p.image, p.telephone, p.localisation, p.gouvernorat, p.delegation,
                       p.livraison_disponible, p.retrait_sur_place, p.modalites_livraison, p.vues, p.est_en_vedette,
                       p.date_publication, p.statut, p.disponibilite, p.statut_annonce, p.etat_produit,
                       p.id_agriculteur,
                       COALESCE(u.nom, 'Agriculteur Partenaire') AS vendeur,
                       COALESCE(r.nom_role, 'agriculteur') AS role_vendeur,
                       u.photo AS photo_vendeur,
                       COALESCE(u.est_verifie, 0) AS est_verifie_vendeur,
                       COALESCE(sr.avg_rating, 0) AS note_vendeur,
                       COALESCE(sr.nb_avis, 0) AS nb_avis_vendeur,
                       enc.id_enchere, enc.prix_depart AS enchere_prix_depart, enc.pas_minimum AS enchere_pas_minimum,
                       enc.prix_actuel AS enchere_prix_actuel, enc.date_debut AS enchere_date_debut,
                       enc.date_fin AS enchere_date_fin, enc.statut AS enchere_statut, enc.id_gagnant AS enchere_id_gagnant,
                       enc.achat_confirme AS enchere_achat_confirme,
                       (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = enc.id_enchere) AS enchere_nb_offres
                FROM produits AS p
                LEFT JOIN utilisateurs AS u ON u.id_user = p.id_agriculteur
                LEFT JOIN roles AS r ON r.id_role = u.id_role
                LEFT JOIN encheres AS enc ON enc.id_produit = p.id_produit
                LEFT JOIN (
                    SELECT id_vendeur, ROUND(AVG(note), 1) AS avg_rating, COUNT(*) AS nb_avis
                    FROM avis_vendeurs
                    GROUP BY id_vendeur
                ) AS sr ON sr.id_vendeur = p.id_agriculteur";
    }

    public function buildEntityFromData(?int $id, array $data, int $defaultOwnerId = 0): MarketplaceModel
    {
        $catSelection = $this->normalizeCategorySelection(
            $data['id_categorie'] ?? ($data['categorie'] ?? ''),
            $data['id_sous_categorie'] ?? ($data['sous_categorie'] ?? ''),
            $data['type_personnalise'] ?? null
        );
        $categorie = $catSelection ? $catSelection['categorie'] : trim((string)($data['categorie'] ?? ''));
        $gouvernorat = trim((string)($data['gouvernorat'] ?? $data['localisation'] ?? ($id === null ? 'Béja' : '')));
        $dispo = trim((string)($data['disponibilite'] ?? 'disponible'));
        $statutAnnonce = trim((string)($data['statut_annonce'] ?? ''));

        if ($statutAnnonce === '') {
            $statutAnnonce = $dispo === 'vendu' ? 'vendue' : ($dispo === 'reserve' ? 'reservee' : 'publiee');
        }

        $attrs = $data['attributs'] ?? [];
        if (is_array($attrs)) {
            $attrsJson = json_encode($attrs, JSON_UNESCAPED_UNICODE) ?: '{}';
        } elseif (!empty($data['attributs_json'])) {
            $attrsJson = (string)$data['attributs_json'];
        } else {
            $attrsJson = '{}';
        }

        $ownerId = $id === null ? (int)($data['id_agriculteur'] ?? $defaultOwnerId) : $defaultOwnerId;

        return MarketplaceModel::Product(
            $id,
            trim((string)($data['nom'] ?? '')),
            $catSelection['id_categorie'] ?? (isset($data['id_categorie']) ? (int)$data['id_categorie'] : null),
            $catSelection['id_sous_categorie'] ?? (isset($data['id_sous_categorie']) ? (int)$data['id_sous_categorie'] : null),
            $categorie,
            $catSelection ? $catSelection['famille_categorie'] : trim((string)($data['famille_categorie'] ?? $this->familyForCategory($categorie))),
            $catSelection ? $catSelection['sous_categorie'] : (trim((string)($data['sous_categorie'] ?? '')) ?: null),
            $catSelection ? $catSelection['type_personnalise'] : (trim((string)($data['type_personnalise'] ?? '')) ?: null),
            trim((string)($data['description'] ?? '')),
            $attrsJson,
            (float)($data['prix'] ?? 0.0),
            trim((string)($data['mode_vente'] ?? 'prix_fixe')),
            (float)($data['stock'] ?? 0.0),
            max(0.01, (float)($data['quantite_min'] ?? 1)),
            trim((string)($data['unite'] ?? ($catSelection['unite_defaut'] ?? 'kg'))),
            $data['image'] ?? null,
            trim((string)($data['telephone'] ?? ($id === null ? '+216 98 000 000' : ''))),
            $gouvernorat ?: 'Tunisie',
            $gouvernorat ?: 'Tunisie',
            trim((string)($data['delegation'] ?? '')) ?: null,
            !empty($data['livraison_disponible']),
            array_key_exists('retrait_sur_place', $data) ? !empty($data['retrait_sur_place']) : true,
            trim((string)($data['modalites_livraison'] ?? '')) ?: null,
            (int)($data['vues'] ?? 0),
            !empty($data['est_en_vedette']),
            $data['date_publication'] ?? null,
            $data['statut'] ?? 'valide',
            $dispo,
            $statutAnnonce,
            trim((string)($data['etat_produit'] ?? '')) ?: null,
            $ownerId
        );
    }

    public function rowToEntity(array $r): MarketplaceModel
    {
        return MarketplaceModel::Product(
            isset($r['id_produit']) ? (int)$r['id_produit'] : null,
            (string)($r['nom'] ?? ''),
            isset($r['id_categorie']) ? (int)$r['id_categorie'] : null,
            isset($r['id_sous_categorie']) ? (int)$r['id_sous_categorie'] : null,
            (string)($r['categorie'] ?? ''),
            $r['famille_categorie'] ?? $this->familyForCategory((string)($r['categorie'] ?? '')),
            $r['sous_categorie'] ?? null,
            $r['type_personnalise'] ?? null,
            $r['description'] ?? null,
            $r['attributs_json'] ?? '{}',
            isset($r['prix']) ? (float)$r['prix'] : 0.0,
            $r['mode_vente'] ?? 'prix_fixe',
            isset($r['stock']) ? (float)$r['stock'] : 0.0,
            isset($r['quantite_min']) ? (float)$r['quantite_min'] : 1.0,
            $r['unite'] ?? 'kg',
            $r['image'] ?? null,
            $r['telephone'] ?? null,
            $r['localisation'] ?? null,
            $r['gouvernorat'] ?? ($r['localisation'] ?? 'Béja'),
            $r['delegation'] ?? null,
            !empty($r['livraison_disponible']),
            array_key_exists('retrait_sur_place', $r) ? !empty($r['retrait_sur_place']) : true,
            $r['modalites_livraison'] ?? null,
            (int)($r['vues'] ?? 0),
            !empty($r['est_en_vedette']),
            $r['date_publication'] ?? null,
            $r['statut'] ?? 'valide',
            $r['disponibilite'] ?? 'disponible',
            $r['statut_annonce'] ?? 'publiee',
            $r['etat_produit'] ?? null,
            isset($r['id_agriculteur']) ? (int)$r['id_agriculteur'] : null
        );
    }

    private function formatRowToViewArray(array $r, array $images = []): array
    {
        $entity = $this->rowToEntity($r);
        $attrs = [];
        if ($entity->getAttributsJson()) {
            $decoded = json_decode((string)$entity->getAttributsJson(), true);
            if (is_array($decoded)) {
                $attrs = $decoded;
            }
        }

        $enchere = null;
        if (!empty($r['id_enchere'])) {
            $nbOffres = (int)($r['enchere_nb_offres'] ?? 0);
            $current = (float)($r['enchere_prix_actuel'] ?? 0);
            $start = (float)($r['enchere_prix_depart'] ?? 0);
            $step = (float)($r['enchere_pas_minimum'] ?? 1);
            $enchere = [
                'id_enchere'     => (int)$r['id_enchere'],
                'prix_depart'    => $start,
                'pas_minimum'    => $step,
                'prix_actuel'    => $current,
                'date_debut'     => $r['enchere_date_debut'] ?? null,
                'date_fin'       => $r['enchere_date_fin'] ?? null,
                'statut'         => $r['enchere_statut'] ?? 'active',
                'id_gagnant'     => isset($r['enchere_id_gagnant']) ? (int)$r['enchere_id_gagnant'] : null,
                'achat_confirme' => !empty($r['enchere_achat_confirme']),
                'nb_offres'      => $nbOffres,
                'min_next_bid'   => $nbOffres === 0 ? max($start, $current) : round($current + $step, 2),
            ];
        }

        return [
            'id_produit'          => $entity->getIdProduit(),
            'nom'                 => $entity->getNom(),
            'id_categorie'        => $entity->getIdCategorie(),
            'id_sous_categorie'   => $entity->getIdSousCategorie(),
            'categorie'           => $entity->getCategorie(),
            'famille_categorie'   => $entity->getFamilleCategorie(),
            'sous_categorie'      => $entity->getSousCategorie(),
            'type_personnalise'   => $entity->getTypePersonnalise(),
            'description'         => $entity->getDescription(),
            'attributs'           => $attrs,
            'attributs_json'      => $entity->getAttributsJson(),
            'prix'                => $entity->getPrix(),
            'mode_vente'          => $entity->getModeVente(),
            'stock'               => $entity->getStock(),
            'quantite_min'        => $entity->getQuantiteMin(),
            'unite'               => $entity->getUnite(),
            'image'               => $entity->getImage(),
            'telephone'           => $entity->getTelephone(),
            'localisation'        => $entity->getLocalisation(),
            'gouvernorat'         => $entity->getGouvernorat(),
            'delegation'          => $entity->getDelegation(),
            'livraison_disponible'=> $entity->isLivraisonDisponible() ? 1 : 0,
            'retrait_sur_place'   => $entity->isRetraitSurPlace() ? 1 : 0,
            'modalites_livraison' => $entity->getModalitesLivraison(),
            'vues'                => $entity->getVues(),
            'est_en_vedette'      => $entity->isEstEnVedette() ? 1 : 0,
            'date_publication'    => $entity->getDatePublication(),
            'statut'              => $entity->getStatut(),
            'disponibilite'       => $entity->getDisponibilite(),
            'statut_annonce'      => $entity->getStatutAnnonce(),
            'etat_produit'        => $entity->getEtatProduit(),
            'id_agriculteur'      => $entity->getIdAgriculteur(),
            'vendeur'             => $r['vendeur'] ?? null,
            'role_vendeur'        => $r['role_vendeur'] ?? null,
            'photo_vendeur'       => $r['photo_vendeur'] ?? null,
            'est_verifie_vendeur' => !empty($r['est_verifie_vendeur']) ? 1 : 0,
            'note_vendeur'        => (float)($r['note_vendeur'] ?? 0.0),
            'nb_avis_vendeur'     => (int)($r['nb_avis_vendeur'] ?? 0),
            'enchere'             => $enchere,
            'images'              => $images,
            // Legacy display keys preserved for views/tests
            'Produit'             => $entity->getNom(),
            'Catégorie'           => $entity->getCategorie(),
            'Description'         => $entity->getDescription(),
            'Prix (DT)'           => $entity->getPrix(),
            'Stock'               => $entity->getStock(),
            'Unité'               => $entity->getUnite(),
            'Image'               => $entity->getImage(),
            'Telephone'           => $entity->getTelephone(),
            'Localisation'        => $entity->getLocalisation(),
            'Date_Publication'    => $entity->getDatePublication(),
            'Statut'              => $entity->getStatut(),
            'Disponibilite'       => $entity->getDisponibilite(),
            'Vendeur'             => $r['vendeur'] ?? null,
            'Role_Vendeur'        => $r['role_vendeur'] ?? null,
            'Photo_Vendeur'       => $r['photo_vendeur'] ?? null,
        ];
    }

    // ---- Product CRUD & Queries ----

    private function attachImagesBatch(PDO $pdo, array $rows): array
    {
        $imagesByProduct = [];
        $ids = array_values(array_filter(array_map(static fn(array $r): int => (int)($r['id_produit'] ?? 0), $rows)));
        if (empty($ids)) {
            return $imagesByProduct;
        }

        $namedKeys = [];
        $params = [];
        foreach ($ids as $idx => $id) {
            $key = ':pid_' . $idx;
            $namedKeys[] = $key;
            $params[$key] = $id;
        }
        $placeholders = implode(',', $namedKeys);

        $imgStmt = $pdo->prepare(
            "SELECT * FROM produits_images
             WHERE id_produit IN ({$placeholders})
             ORDER BY est_principale DESC, ordre ASC, id_image ASC"
        );
        $imgStmt->execute($params);
        foreach ($imgStmt->fetchAll(PDO::FETCH_ASSOC) as $img) {
            $imagesByProduct[(int)$img['id_produit']][] = $img;
        }
        return $imagesByProduct;
    }

    public function afficher(?string $category = null, ?string $search = null, ?array $user = null): array
    {
        try {
            (new MarketplaceController())->syncAuctionStatuses();
            $pdo = $this->pdo();
            $sql = $this->baseSelectSql() . ' WHERE 1=1';
            $params = [];

            if ($user === null) {
                $sql .= " AND p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')";
            } elseif (!Auth::isAdmin((string)($user['nom_role'] ?? ''))) {
                $sql .= " AND ((p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')) OR p.id_agriculteur = :user_id)";
                $params[':user_id'] = (int)$user['id_user'];
            }

            if (!empty($category)) {
                $sql .= ' AND p.categorie = :category';
                $params[':category'] = $category;
            }
            if (!empty($search)) {
                $sql .= ' AND (p.nom LIKE :search_nom OR p.description LIKE :search_desc OR p.localisation LIKE :search_loc)';
                $searchWildcard = '%' . $search . '%';
                $params[':search_nom'] = $searchWildcard;
                $params[':search_desc'] = $searchWildcard;
                $params[':search_loc'] = $searchWildcard;
            }

            $sql .= ' ORDER BY p.id_produit DESC LIMIT 200';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $imagesByProduct = $this->attachImagesBatch($pdo, $rows);
            $products = [];
            foreach ($rows as $row) {
                $pid = (int)($row['id_produit'] ?? 0);
                $products[] = $this->formatRowToViewArray($row, $imagesByProduct[$pid] ?? []);
            }
            return $products;
        } catch (PDOException $e) {
            error_log('MarketplaceController::afficher error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function afficherProduits(?string $category = null, ?string $search = null, ?array $user = null): array
    {
        $rows = $this->afficher($category, $search, $user);
        return array_map(fn(array $row): MarketplaceModel => $this->rowToEntity($row), $rows);
    }

    public function afficherParId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        try {
            $pdo = $this->pdo();
            $sql = $this->baseSelectSql() . ' WHERE p.id_produit = :id_produit LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id_produit' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            return $this->formatRowToViewArray($row, $this->images($id));
        } catch (PDOException $e) {
            error_log('MarketplaceController::afficherParId error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function recupererProduit(int $id): ?MarketplaceModel
    {
        $row = $this->afficherParId($id);
        return $row ? $this->rowToEntity($row) : null;
    }

    public function ajouter(MarketplaceModel $p): int
    {
        $ownerId = (int)($p->getIdAgriculteur() ?? 0);
        if ($ownerId <= 0) {
            throw new InvalidArgumentException('Identifiant du vendeur invalide.');
        }

        try {
            $pdo = $this->pdo();
            $sql = 'INSERT INTO produits (
                        nom, id_categorie, id_sous_categorie, categorie, famille_categorie, sous_categorie, type_personnalise,
                        description, attributs_json,
                        prix, mode_vente, stock, quantite_min, unite, image,
                        telephone, localisation, gouvernorat, delegation,
                        livraison_disponible, retrait_sur_place, modalites_livraison, est_en_vedette,
                        statut, disponibilite, statut_annonce, etat_produit, id_agriculteur, date_publication
                    ) VALUES (
                        :nom, :id_categorie, :id_sous_categorie, :categorie, :famille_categorie, :sous_categorie, :type_personnalise,
                        :description, :attributs_json,
                        :prix, :mode_vente, :stock, :quantite_min, :unite, :image,
                        :telephone, :localisation, :gouvernorat, :delegation,
                        :livraison_disponible, :retrait_sur_place, :modalites_livraison, :est_en_vedette,
                        :statut, :disponibilite, :statut_annonce, :etat_produit, :id_agriculteur, :date_publication
                    )';

            $catSel = $this->normalizeCategorySelection(
                $p->getIdCategorie() ?: $p->getCategorie(),
                $p->getIdSousCategorie() ?: $p->getSousCategorie(),
                $p->getTypePersonnalise()
            );

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom'                  => $p->getNom(),
                ':id_categorie'         => $catSel['id_categorie'] ?? $p->getIdCategorie(),
                ':id_sous_categorie'    => $catSel['id_sous_categorie'] ?? $p->getIdSousCategorie(),
                ':categorie'            => $catSel['categorie'] ?? $p->getCategorie(),
                ':famille_categorie'    => $catSel['famille_categorie'] ?? $p->getFamilleCategorie(),
                ':sous_categorie'       => $catSel['sous_categorie'] ?? $p->getSousCategorie(),
                ':type_personnalise'    => $catSel['type_personnalise'] ?? $p->getTypePersonnalise(),
                ':description'          => $p->getDescription(),
                ':attributs_json'       => $p->getAttributsJson() ?: '{}',
                ':prix'                 => $p->getPrix(),
                ':mode_vente'           => $p->getModeVente() ?? 'prix_fixe',
                ':stock'                => $p->getStock(),
                ':quantite_min'         => $p->getQuantiteMin() ?? 1.0,
                ':unite'                => $p->getUnite(),
                ':image'                => $p->getImage(),
                ':telephone'            => $p->getTelephone(),
                ':localisation'         => $p->getLocalisation(),
                ':gouvernorat'          => $p->getGouvernorat() ?: $p->getLocalisation(),
                ':delegation'           => $p->getDelegation(),
                ':livraison_disponible' => $p->isLivraisonDisponible() ? 1 : 0,
                ':retrait_sur_place'    => $p->isRetraitSurPlace() ? 1 : 0,
                ':modalites_livraison'  => $p->getModalitesLivraison(),
                ':est_en_vedette'       => $p->isEstEnVedette() ? 1 : 0,
                ':statut'               => $p->getStatut() ?? 'valide',
                ':disponibilite'        => $p->getDisponibilite() ?? 'disponible',
                ':statut_annonce'       => $p->getStatutAnnonce() ?? 'publiee',
                ':etat_produit'         => $p->getEtatProduit(),
                ':id_agriculteur'       => $ownerId,
                ':date_publication'     => $p->getDatePublication() ?? date('Y-m-d H:i:s'),
            ]);

            $newId = (int)$pdo->lastInsertId();
            $p->setIdProduit($newId);
            if ($p->getImage()) {
                $this->addImages($newId, [$p->getImage()], true);
            }
            return $newId;
        } catch (PDOException $e) {
            error_log('MarketplaceController::ajouter error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function ajouterProduit(MarketplaceModel $p): int
    {
        return $this->ajouter($p);
    }

    public function createFromData(array $data): int
    {
        return $this->ajouter($this->buildEntityFromData(null, $data));
    }

    public function modifier(MarketplaceModel $p, int $userId, string $role): bool
    {
        $id = (int)($p->getIdProduit() ?? 0);
        $target = $this->afficherParId($id);
        if (!$target || (!Auth::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
            return false;
        }

        try {
            $pdo = $this->pdo();
            $catSel = $this->normalizeCategorySelection(
                $p->getIdCategorie() ?: $p->getCategorie(),
                $p->getIdSousCategorie() ?: $p->getSousCategorie(),
                $p->getTypePersonnalise()
            );

            $hasNewImage = !empty($p->getImage());
            $params = [
                ':nom'                  => $p->getNom(),
                ':id_categorie'         => $catSel['id_categorie'] ?? $p->getIdCategorie(),
                ':id_sous_categorie'    => $catSel['id_sous_categorie'] ?? $p->getIdSousCategorie(),
                ':categorie'            => $catSel['categorie'] ?? $p->getCategorie(),
                ':famille_categorie'    => $catSel['famille_categorie'] ?? $p->getFamilleCategorie(),
                ':sous_categorie'       => $catSel['sous_categorie'] ?? $p->getSousCategorie(),
                ':type_personnalise'    => $catSel['type_personnalise'] ?? $p->getTypePersonnalise(),
                ':description'          => $p->getDescription(),
                ':attributs_json'       => $p->getAttributsJson() ?: '{}',
                ':prix'                 => $p->getPrix(),
                ':mode_vente'           => $p->getModeVente() ?? 'prix_fixe',
                ':stock'                => $p->getStock(),
                ':quantite_min'         => $p->getQuantiteMin() ?? 1.0,
                ':unite'                => $p->getUnite(),
                ':telephone'            => $p->getTelephone(),
                ':localisation'         => $p->getLocalisation(),
                ':gouvernorat'          => $p->getGouvernorat() ?: $p->getLocalisation(),
                ':delegation'           => $p->getDelegation(),
                ':livraison_disponible' => $p->isLivraisonDisponible() ? 1 : 0,
                ':retrait_sur_place'    => $p->isRetraitSurPlace() ? 1 : 0,
                ':modalites_livraison'  => $p->getModalitesLivraison(),
                ':disponibilite'        => $p->getDisponibilite(),
                ':statut_annonce'       => $p->getStatutAnnonce() ?? ($target['statut_annonce'] ?? 'publiee'),
                ':etat_produit'         => $p->getEtatProduit(),
                ':id_produit'           => $id,
            ];

            $imageSql = '';
            if ($hasNewImage) {
                $params[':image'] = $p->getImage();
                $imageSql = ', image = :image';
            }

            $sql = "UPDATE produits
                    SET nom = :nom, id_categorie = :id_categorie, id_sous_categorie = :id_sous_categorie,
                        categorie = :categorie, famille_categorie = :famille_categorie,
                        sous_categorie = :sous_categorie, type_personnalise = :type_personnalise,
                        description = :description, attributs_json = :attributs_json,
                        prix = :prix, mode_vente = :mode_vente, stock = :stock, quantite_min = :quantite_min,
                        unite = :unite{$imageSql}, telephone = :telephone, localisation = :localisation,
                        gouvernorat = :gouvernorat, delegation = :delegation,
                        livraison_disponible = :livraison_disponible, retrait_sur_place = :retrait_sur_place,
                        modalites_livraison = :modalites_livraison, disponibilite = :disponibilite,
                        statut_annonce = :statut_annonce, etat_produit = :etat_produit
                    WHERE id_produit = :id_produit";

            if (!Auth::isAdmin($role)) {
                $sql .= ' AND id_agriculteur = :id_agriculteur';
                $params[':id_agriculteur'] = $userId;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if ($hasNewImage && $p->getImage()) {
                $this->addImages($id, [$p->getImage()], false);
                $newImgIdStmt = $pdo->prepare(
                    'SELECT id_image FROM produits_images
                     WHERE id_produit = :id_produit AND chemin_image = :chemin_image
                     ORDER BY id_image DESC LIMIT 1'
                );
                $newImgIdStmt->execute([':id_produit' => $id, ':chemin_image' => $p->getImage()]);
                $newImgId = (int)$newImgIdStmt->fetchColumn();
                if ($newImgId > 0) {
                    $this->productSetPrimaryImage($id, $newImgId, $userId, $role);
                }
            }
            return true;
        } catch (PDOException $e) {
            error_log('MarketplaceController::modifier error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function modifierProduit(MarketplaceModel $p, int $userId, string $role): bool
    {
        return $this->modifier($p, $userId, $role);
    }

    public function updateFromData(int $id, array $data, int $userId, string $role): bool
    {
        return $this->modifier($this->buildEntityFromData($id, $data, $userId), $userId, $role);
    }

    public function supprimer(int $id, int $userId, string $role): bool
    {
        $target = $this->afficherParId($id);
        if (!$target || (!Auth::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
            return false;
        }

        $gallery = $this->images($id);
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            foreach ([
                'commentaires_produits',
                'favoris_produits',
                'marketplace_negociations',
                'encheres_offres',
                'encheres',
                'produits_images',
                'commandes_produits',
                'commandes',
            ] as $childTable) {
                $pdo->prepare("DELETE FROM {$childTable} WHERE id_produit = :id_produit")
                    ->execute([':id_produit' => $id]);
            }

            $sql = 'DELETE FROM produits WHERE id_produit = :id_produit';
            $params = [':id_produit' => $id];
            if (!Auth::isAdmin($role)) {
                $sql .= ' AND id_agriculteur = :id_agriculteur';
                $params[':id_agriculteur'] = $userId;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $deleted = $stmt->rowCount() > 0;
            $pdo->commit();

            if ($deleted) {
                $allFiles = array_filter(array_unique(array_merge(
                    [$target['image'] ?? null],
                    array_column($gallery, 'chemin_image')
                )));
                foreach ($allFiles as $fname) {
                    $filePath = dirname(__DIR__, 2) . '/public/uploads/products/' . basename((string)$fname);
                    if (is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
            }
            return $deleted;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::supprimer error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::supprimer error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function supprimerProduit(int $id, int $userId, string $role): bool
    {
        return $this->supprimer($id, $userId, $role);
    }

    public function dupliquerProduit(int $id, int $userId, string $role): ?int
    {
        $orig = $this->afficherParId($id);
        if (!$orig || (!Auth::isAdmin($role) && (int)($orig['id_agriculteur'] ?? 0) !== $userId)) {
            return null;
        }

        $ownerId = Auth::isAdmin($role) ? (int)($orig['id_agriculteur'] ?? $userId) : $userId;
        return $this->createFromData([
            'nom'                  => ($orig['nom'] ?? 'Produit') . ' (Copie)',
            'id_categorie'         => $orig['id_categorie'] ?? null,
            'id_sous_categorie'    => $orig['id_sous_categorie'] ?? null,
            'categorie'            => $orig['categorie'] ?? '',
            'famille_categorie'    => $orig['famille_categorie'] ?? '',
            'sous_categorie'       => $orig['sous_categorie'] ?? null,
            'type_personnalise'    => $orig['type_personnalise'] ?? null,
            'description'          => $orig['description'] ?? '',
            'attributs'            => $orig['attributs'] ?? [],
            'prix'                 => $orig['prix'] ?? 0.0,
            'mode_vente'           => ($orig['mode_vente'] ?? 'prix_fixe') === 'enchere' ? 'prix_fixe' : ($orig['mode_vente'] ?? 'prix_fixe'),
            'stock'                => $orig['stock'] ?? 0.0,
            'quantite_min'         => $orig['quantite_min'] ?? 1.0,
            'unite'                => $orig['unite'] ?? 'kg',
            'image'                => $orig['image'] ?? null,
            'telephone'            => $orig['telephone'] ?? '',
            'localisation'         => $orig['localisation'] ?? 'Béja',
            'gouvernorat'          => $orig['gouvernorat'] ?? 'Béja',
            'delegation'           => $orig['delegation'] ?? null,
            'livraison_disponible' => !empty($orig['livraison_disponible']),
            'retrait_sur_place'    => !empty($orig['retrait_sur_place']),
            'modalites_livraison'  => $orig['modalites_livraison'] ?? null,
            'statut'               => 'valide',
            'disponibilite'        => 'disponible',
            'statut_annonce'       => 'publiee',
            'etat_produit'         => $orig['etat_produit'] ?? null,
            'id_agriculteur'       => $ownerId,
        ]);
    }

    private function syncStatusColumns(int $id, string $dispo, string $listingStatus, int $userId, string $role): bool
    {
        $target = $this->afficherParId($id);
        if (!$target || (!Auth::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
            return false;
        }

        try {
            $pdo = $this->pdo();
            $sql = 'UPDATE produits SET disponibilite = :dispo, statut_annonce = :listing_status WHERE id_produit = :id_produit';
            $params = [
                ':dispo'          => $dispo,
                ':listing_status' => $listingStatus,
                ':id_produit'     => $id,
            ];
            if (!Auth::isAdmin($role)) {
                $sql .= ' AND id_agriculteur = :id_agriculteur';
                $params[':id_agriculteur'] = $userId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return true;
        } catch (PDOException $e) {
            error_log('MarketplaceController::syncStatusColumns error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function changerStatut(int $id, string $status, int $userId, string $role): bool
    {
        if (!in_array($status, ['disponible', 'reserve', 'vendu'], true)) {
            throw new InvalidArgumentException('Statut de disponibilité invalide.');
        }

        $listingStatus = match ($status) {
            'vendu'   => 'vendue',
            'reserve' => 'reservee',
            default   => 'publiee',
        };
        return $this->syncStatusColumns($id, $status, $listingStatus, $userId, $role);
    }

    public function updateListingStatus(int $id, string $listingStatus, int $userId, string $role): bool
    {
        if (!in_array($listingStatus, array_keys($this->listingStatuses()), true)) {
            throw new InvalidArgumentException('État de publication invalide.');
        }

        $dispo = match ($listingStatus) {
            'vendue'   => 'vendu',
            'reservee' => 'reserve',
            default    => 'disponible',
        };
        return $this->syncStatusColumns($id, $dispo, $listingStatus, $userId, $role);
    }

    public function allPublic(int $limit = 8): array
    {
        try {
            $sql = $this->baseSelectSql() . "
                    WHERE p.statut = 'valide'
                      AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')
                    ORDER BY p.id_produit DESC
                    LIMIT :limit_rows";
            $stmt = $this->pdo()->prepare($sql);
            $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();

            return array_map(
                fn(array $row): array => $this->formatRowToViewArray($row),
                $stmt->fetchAll(PDO::FETCH_ASSOC)
            );
        } catch (PDOException $e) {
            error_log('MarketplaceController::allPublic error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function recupererPublic(int $limit = 8): array
    {
        return array_map(
            fn(array $row): MarketplaceModel => $this->rowToEntity($row),
            $this->allPublic($limit)
        );
    }

    // ---- Gallery Operations ----

    public function images(int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT * FROM produits_images
                 WHERE id_produit = :id_produit
                 ORDER BY est_principale DESC, ordre ASC, id_image ASC'
            );
            $stmt->execute([':id_produit' => $productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::images error: ' . $e->getMessage());
            return [];
        }
    }

    public function addImages(int $productId, array $filenames, bool $setFirstAsPrimary = true): void
    {
        if ($productId <= 0 || empty($filenames)) {
            return;
        }

        try {
            $pdo = $this->pdo();
            $existingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM produits_images WHERE id_produit = :id_produit');
            $existingCountStmt->execute([':id_produit' => $productId]);
            $existingCount = (int)$existingCountStmt->fetchColumn();

            $ins = $pdo->prepare(
                'INSERT INTO produits_images (id_produit, chemin_image, est_principale, ordre, date_ajout)
                 VALUES (:id_produit, :chemin_image, :est_principale, :ordre, :date_ajout)'
            );
            $now = date('Y-m-d H:i:s');
            $primaryFilename = null;

            foreach (array_values($filenames) as $idx => $file) {
                $cleanFile = basename(trim((string)$file));
                if ($cleanFile === '') {
                    continue;
                }
                $isPrimary = ($existingCount === 0 && $idx === 0 && $setFirstAsPrimary) ? 1 : 0;
                if ($isPrimary === 1) {
                    $primaryFilename = $cleanFile;
                }
                $ins->execute([
                    ':id_produit'     => $productId,
                    ':chemin_image'   => $cleanFile,
                    ':est_principale' => $isPrimary,
                    ':ordre'          => $existingCount + $idx,
                    ':date_ajout'     => $now,
                ]);
            }

            if ($primaryFilename !== null) {
                $pdo->prepare('UPDATE produits SET image = :image WHERE id_produit = :id_produit')
                    ->execute([':image' => $primaryFilename, ':id_produit' => $productId]);
            }
        } catch (PDOException $e) {
            error_log('MarketplaceController::addImages error: ' . $e->getMessage());
        }
    }

    public function setPrimaryImage(int $productId, int $imageId, int $userId, string $role): bool
    {
        $target = $this->afficherParId($productId);
        if (!$target || (!Auth::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
            return false;
        }

        $pdo = $this->pdo();
        try {
            $imgStmt = $pdo->prepare(
                'SELECT * FROM produits_images WHERE id_image = :id_image AND id_produit = :id_produit LIMIT 1'
            );
            $imgStmt->execute([':id_image' => $imageId, ':id_produit' => $productId]);
            $img = $imgStmt->fetch(PDO::FETCH_ASSOC);
            if (!$img) {
                return false;
            }

            $pdo->beginTransaction();
            $pdo->prepare('UPDATE produits_images SET est_principale = 0 WHERE id_produit = :id_produit')
                ->execute([':id_produit' => $productId]);
            $pdo->prepare('UPDATE produits_images SET est_principale = 1 WHERE id_image = :id_image')
                ->execute([':id_image' => $imageId]);
            $pdo->prepare('UPDATE produits SET image = :image WHERE id_produit = :id_produit')
                ->execute([':image' => $img['chemin_image'], ':id_produit' => $productId]);
            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::setPrimaryImage error: ' . $e->getMessage());
            return false;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    public function deleteImage(int $productId, int $imageId, int $userId, string $role): bool
    {
        $target = $this->afficherParId($productId);
        if (!$target || (!Auth::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
            return false;
        }

        try {
            $pdo = $this->pdo();
            $imgStmt = $pdo->prepare(
                'SELECT * FROM produits_images WHERE id_image = :id_image AND id_produit = :id_produit LIMIT 1'
            );
            $imgStmt->execute([':id_image' => $imageId, ':id_produit' => $productId]);
            $img = $imgStmt->fetch(PDO::FETCH_ASSOC);
            if (!$img) {
                return false;
            }

            $pdo->prepare('DELETE FROM produits_images WHERE id_image = :id_image')
                ->execute([':id_image' => $imageId]);

            $filePath = dirname(__DIR__, 2) . '/public/uploads/products/' . basename((string)$img['chemin_image']);
            if (is_file($filePath)) {
                @unlink($filePath);
            }

            if (!empty($img['est_principale'])) {
                $nextStmt = $pdo->prepare(
                    'SELECT id_image, chemin_image FROM produits_images
                     WHERE id_produit = :id_produit ORDER BY ordre ASC, id_image ASC LIMIT 1'
                );
                $nextStmt->execute([':id_produit' => $productId]);
                $next = $nextStmt->fetch(PDO::FETCH_ASSOC);
                if ($next) {
                    $pdo->prepare('UPDATE produits_images SET est_principale = 1 WHERE id_image = :id_image')
                        ->execute([':id_image' => (int)$next['id_image']]);
                    $pdo->prepare('UPDATE produits SET image = :image WHERE id_produit = :id_produit')
                        ->execute([':image' => $next['chemin_image'], ':id_produit' => $productId]);
                } else {
                    $pdo->prepare('UPDATE produits SET image = NULL WHERE id_produit = :id_produit')
                        ->execute([':id_produit' => $productId]);
                }
            }

            return true;
        } catch (PDOException $e) {
            error_log('MarketplaceController::deleteImage error: ' . $e->getMessage());
            return false;
        }
    }

    // ---- Search, Discovery, Recommendations & Seller Stats ----

    public function incrementViews(int $productId): void
    {
        if ($productId <= 0) {
            return;
        }
        try {
            $this->pdo()->prepare('UPDATE produits SET vues = vues + 1 WHERE id_produit = :id_produit')
                ->execute([':id_produit' => $productId]);
        } catch (PDOException $e) {
            error_log('MarketplaceController::incrementViews error: ' . $e->getMessage());
        }
    }

    public function search(array $filters = [], int $page = 1, int $perPage = 12, ?array $user = null): array
    {
        try {
            (new MarketplaceController())->syncAuctionStatuses();

            $pdo = $this->pdo();
            $page = max(1, $page);
            $perPage = max(4, min(48, $perPage));
            $offset = ($page - 1) * $perPage;

            $where = ["p.statut = 'valide'"];
            $params = [];

            if (empty($filters['include_all_statuses'])) {
                $where[] = "COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')";
            }

            $keyword = trim((string)($filters['keyword'] ?? $filters['search'] ?? $filters['q'] ?? ''));
            if ($keyword !== '') {
                $where[] = '(p.nom LIKE :kw1 OR p.description LIKE :kw2 OR p.sous_categorie LIKE :kw3 OR p.gouvernorat LIKE :kw4 OR p.delegation LIKE :kw5 OR u.nom LIKE :kw6 OR p.type_personnalise LIKE :kw7)';
                $kwTerm = '%' . $keyword . '%';
                $params[':kw1'] = $kwTerm;
                $params[':kw2'] = $kwTerm;
                $params[':kw3'] = $kwTerm;
                $params[':kw4'] = $kwTerm;
                $params[':kw5'] = $kwTerm;
                $params[':kw6'] = $kwTerm;
                $params[':kw7'] = $kwTerm;
            }

            $gov = trim((string)($filters['gouvernorat'] ?? $filters['region'] ?? ''));
            if ($gov !== '') {
                $where[] = '(p.gouvernorat = :gov1 OR p.localisation LIKE :gov2)';
                $params[':gov1'] = $gov;
                $params[':gov2'] = '%' . $gov . '%';
            }

            $delegation = trim((string)($filters['delegation'] ?? ''));
            if ($delegation !== '') {
                $where[] = 'p.delegation LIKE :deleg';
                $params[':deleg'] = '%' . $delegation . '%';
            }

            $categoryInput = trim((string)($filters['categorie'] ?? ''));
            $familyInput = trim((string)($filters['famille'] ?? ''));
            $mainFilter = $this->findMainCategory($categoryInput !== '' ? $categoryInput : $familyInput);
            if ($mainFilter !== null) {
                $where[] = '(p.id_categorie = :cat_id OR p.categorie = :categorie)';
                $params[':cat_id'] = (int)$mainFilter['id_categorie'];
                $params[':categorie'] = $mainFilter['nom'];
            } elseif ($categoryInput !== '') {
                $where[] = 'p.categorie = :categorie';
                $params[':categorie'] = $categoryInput;
            } elseif ($familyInput !== '') {
                $where[] = 'p.famille_categorie = :famille';
                $params[':famille'] = $familyInput;
            }

            $subcatInput = trim((string)($filters['sous_categorie'] ?? ''));
            if ($subcatInput !== '') {
                $subMatch = $this->findType($subcatInput, $mainFilter ? (int)$mainFilter['id_categorie'] : null);
                if ($subMatch !== null) {
                    $where[] = '(p.id_sous_categorie = :sub_id OR p.sous_categorie = :sous_cat)';
                    $params[':sub_id'] = (int)$subMatch['id_sous_categorie'];
                    $params[':sous_cat'] = $subMatch['nom'];
                } else {
                    $where[] = '(p.sous_categorie = :sous_cat OR p.type_personnalise = :type_perso)';
                    $params[':sous_cat'] = $subcatInput;
                    $params[':type_perso'] = $subcatInput;
                }
            }

            if (isset($filters['prix_min']) && $filters['prix_min'] !== '' && is_numeric($filters['prix_min'])) {
                $where[] = 'COALESCE(enc.prix_actuel, p.prix) >= :pmin';
                $params[':pmin'] = (float)$filters['prix_min'];
            }
            if (isset($filters['prix_max']) && $filters['prix_max'] !== '' && is_numeric($filters['prix_max'])) {
                $where[] = 'COALESCE(enc.prix_actuel, p.prix) <= :pmax';
                $params[':pmax'] = (float)$filters['prix_max'];
            }
            if (isset($filters['quantite_min']) && $filters['quantite_min'] !== '' && is_numeric($filters['quantite_min'])) {
                $where[] = 'p.stock >= :qmin';
                $params[':qmin'] = (float)$filters['quantite_min'];
            }

            $modeVente = trim((string)($filters['mode_vente'] ?? ''));
            if ($modeVente !== '') {
                $where[] = 'p.mode_vente = :mode_vente';
                $params[':mode_vente'] = $modeVente;
            }

            $etat = trim((string)($filters['etat_produit'] ?? ''));
            if ($etat !== '') {
                $where[] = 'p.etat_produit = :etat';
                $params[':etat'] = $etat;
            }

            if (!empty($filters['livraison_disponible'])) {
                $where[] = 'p.livraison_disponible = 1';
            }

            $datePub = trim((string)($filters['date_pub'] ?? ''));
            if ($datePub === '24h') {
                $where[] = 'p.date_publication >= :dpub';
                $params[':dpub'] = date('Y-m-d H:i:s', strtotime('-24 hours'));
            } elseif ($datePub === '7d') {
                $where[] = 'p.date_publication >= :dpub';
                $params[':dpub'] = date('Y-m-d H:i:s', strtotime('-7 days'));
            } elseif ($datePub === '30d') {
                $where[] = 'p.date_publication >= :dpub';
                $params[':dpub'] = date('Y-m-d H:i:s', strtotime('-30 days'));
            }

            if (isset($filters['min_rating']) && $filters['min_rating'] !== '' && is_numeric($filters['min_rating'])) {
                $where[] = 'COALESCE(sr.avg_rating, 0) >= :min_rating';
                $params[':min_rating'] = (float)$filters['min_rating'];
            }

            if (!empty($filters['seller_id'])) {
                $where[] = 'p.id_agriculteur = :seller_id';
                $params[':seller_id'] = (int)$filters['seller_id'];
            }

            $whereSql = implode(' AND ', $where);
            $joinsSql = "
                LEFT JOIN utilisateurs AS u ON u.id_user = p.id_agriculteur
                LEFT JOIN roles AS r ON r.id_role = u.id_role
                LEFT JOIN encheres AS enc ON enc.id_produit = p.id_produit
                LEFT JOIN (
                    SELECT id_vendeur, ROUND(AVG(note), 1) AS avg_rating, COUNT(*) AS nb_avis
                    FROM avis_vendeurs GROUP BY id_vendeur
                ) AS sr ON sr.id_vendeur = p.id_agriculteur
            ";

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM produits AS p {$joinsSql} WHERE {$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sort = trim((string)($filters['sort'] ?? 'recent'));
            $orderBy = match ($sort) {
                'price_asc'   => 'COALESCE(enc.prix_actuel, p.prix) ASC, p.id_produit DESC',
                'price_desc'  => 'COALESCE(enc.prix_actuel, p.prix) DESC, p.id_produit DESC',
                'ending_soon' => "CASE WHEN p.mode_vente = 'enchere' AND enc.statut = 'active' THEN 0 ELSE 1 END ASC, enc.date_fin ASC, p.id_produit DESC",
                default       => 'p.date_publication DESC, p.id_produit DESC',
            };

            $dataSql = $this->baseSelectSql() . " WHERE {$whereSql} ORDER BY {$orderBy} LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($dataSql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $items = array_map(
                fn(array $row): array => $this->formatRowToViewArray($row),
                $stmt->fetchAll(PDO::FETCH_ASSOC)
            );

            return [
                'items'       => $items,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => max(1, (int)ceil($total / $perPage)),
            ];
        } catch (PDOException $e) {
            error_log('MarketplaceController::search error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function homepageSections(?array $user = null): array
    {
        try {
            (new MarketplaceController())->syncAuctionStatuses();
            $pdo = $this->pdo();
            $base = $this->baseSelectSql();
            $publishedWhere = " WHERE p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') = 'publiee'";

            $fetch = function (string $extraWhere, string $orderBy, int $limit = 4, array $params = []) use ($pdo, $base, $publishedWhere): array {
                $stmt = $pdo->prepare($base . $publishedWhere . $extraWhere . " ORDER BY {$orderBy} LIMIT :limit_rows");
                foreach ($params as $k => $v) {
                    $stmt->bindValue($k, $v);
                }
                $stmt->bindValue(':limit_rows', $limit, PDO::PARAM_INT);
                $stmt->execute();
                return array_map(
                    fn(array $r): array => $this->formatRowToViewArray($r),
                    $stmt->fetchAll(PDO::FETCH_ASSOC)
                );
            };

            $buyerGov = trim((string)($user['gouvernorat'] ?? ''));

            return [
                'featured'         => $fetch('', 'p.est_en_vedette DESC, p.vues DESC, p.id_produit DESC', 4),
                'recent'           => $fetch('', 'p.date_publication DESC, p.id_produit DESC', 6),
                'auctions_ending'  => $fetch(" AND p.mode_vente = 'enchere' AND enc.statut = 'active' AND enc.date_fin > :now_dt", 'enc.date_fin ASC', 4, [':now_dt' => date('Y-m-d H:i:s')]),
                'best_deals'       => $fetch(" AND p.mode_vente IN ('prix_fixe', 'negociable')", "CASE WHEN p.mode_vente = 'negociable' THEN 0 ELSE 1 END ASC, p.prix ASC, p.id_produit DESC", 4),
                'nearby'           => $buyerGov !== ''
                    ? $fetch(' AND (p.gouvernorat = :gov_eq OR p.localisation LIKE :gov_like)', 'p.date_publication DESC', 4, [':gov_eq' => $buyerGov, ':gov_like' => '%' . $buyerGov . '%'])
                    : $fetch('', 'p.gouvernorat ASC, p.date_publication DESC', 4),
                'nearby_region'    => $buyerGov,
                'verified_sellers' => (new MarketplaceController())->verifiedSellers(6),
                'seasonal'         => $fetch(" AND p.famille_categorie IN ('produits_agricoles', 'animaux_elevage')", 'p.date_publication DESC, p.vues DESC', 4),
                'recommended'      => $fetch('', 'COALESCE(sr.avg_rating, 0) DESC, p.vues DESC, p.id_produit DESC', 4),
            ];
        } catch (PDOException $e) {
            error_log('MarketplaceController::homepageSections error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function similar(int $productId, string $category, string $family, int $limit = 4): array
    {
        try {
            $sql = $this->baseSelectSql() . "
                    WHERE p.id_produit != :id_produit
                      AND p.statut = 'valide'
                      AND COALESCE(p.statut_annonce, 'publiee') = 'publiee'
                      AND (p.categorie = :categorie_match OR p.famille_categorie = :famille_match)
                    ORDER BY CASE WHEN p.categorie = :categorie_order THEN 0 ELSE 1 END ASC, p.date_publication DESC
                    LIMIT :limit_rows";
            $stmt = $this->pdo()->prepare($sql);
            $stmt->bindValue(':id_produit', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':categorie_match', $category);
            $stmt->bindValue(':famille_match', $family);
            $stmt->bindValue(':categorie_order', $category);
            $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return array_map(
                fn(array $r): array => $this->formatRowToViewArray($r),
                $stmt->fetchAll(PDO::FETCH_ASSOC)
            );
        } catch (PDOException $e) {
            error_log('MarketplaceController::similar error: ' . $e->getMessage());
            return [];
        }
    }

    public function bySeller(int $sellerId, int $excludeProductId = 0, int $limit = 4): array
    {
        if ($sellerId <= 0) {
            return [];
        }

        try {
            $sql = $this->baseSelectSql() . "
                    WHERE p.id_agriculteur = :id_agriculteur
                      AND p.id_produit != :exclude_id
                      AND p.statut = 'valide'
                      AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')
                    ORDER BY p.date_publication DESC
                    LIMIT :limit_rows";
            $stmt = $this->pdo()->prepare($sql);
            $stmt->bindValue(':id_agriculteur', $sellerId, PDO::PARAM_INT);
            $stmt->bindValue(':exclude_id', $excludeProductId, PDO::PARAM_INT);
            $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return array_map(
                fn(array $r): array => $this->formatRowToViewArray($r),
                $stmt->fetchAll(PDO::FETCH_ASSOC)
            );
        } catch (PDOException $e) {
            error_log('MarketplaceController::bySeller error: ' . $e->getMessage());
            return [];
        }
    }

    public function sellerListings(int $sellerId, int $limit = 10): array
    {
        if ($sellerId <= 0) {
            return [];
        }

        $sql = $this->baseSelectSql() . "
                WHERE p.id_agriculteur = :id_agriculteur
                ORDER BY p.date_publication DESC, p.id_produit DESC
                LIMIT :limit_rows";
        $stmt = $this->pdo()->prepare($sql);
        $stmt->bindValue(':id_agriculteur', $sellerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return array_map(
            fn(array $r): array => $this->formatRowToViewArray($r),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function sellerStats(int $sellerId): array
    {
        $empty = ['total' => 0, 'published' => 0, 'drafts' => 0, 'reserved' => 0, 'sold' => 0, 'archived' => 0, 'total_views' => 0];
        if ($sellerId <= 0) {
            return $empty;
        }

        try {
            $stmt = $this->pdo()->prepare(
                "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN COALESCE(statut_annonce, 'publiee') = 'publiee' THEN 1 ELSE 0 END) AS published,
                    SUM(CASE WHEN statut_annonce = 'brouillon' THEN 1 ELSE 0 END) AS drafts,
                    SUM(CASE WHEN statut_annonce = 'reservee' OR disponibilite = 'reserve' THEN 1 ELSE 0 END) AS reserved,
                    SUM(CASE WHEN statut_annonce = 'vendue' OR disponibilite = 'vendu' THEN 1 ELSE 0 END) AS sold,
                    SUM(CASE WHEN statut_annonce = 'archivee' THEN 1 ELSE 0 END) AS archived,
                    COALESCE(SUM(vues), 0) AS total_views
                 FROM produits WHERE id_agriculteur = :id_agriculteur"
            );
            $stmt->execute([':id_agriculteur' => $sellerId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            return array_map('intval', $row ?: $empty);
        } catch (PDOException $e) {
            error_log('MarketplaceController::sellerStats error: ' . $e->getMessage());
            return $empty;
        }
    }
}


trait UserControllerActions
{
    public function roles(): array
    {
        return [
            'administrateur' => [
                'nom'         => 'administrateur',
                'label'       => 'Administrateur',
                'icon'        => '🛡️',
                'badge'       => 'badge-admin',
                'description' => 'Gestion globale, supervision des utilisateurs, validation et modération.',
            ],
            'agriculteur' => [
                'nom'         => 'agriculteur',
                'label'       => 'Agriculteur',
                'icon'        => '🌱',
                'badge'       => 'badge-farmer',
                'description' => 'Publie et gère ses annonces sur la Marketplace agricole.',
            ],
            'acheteur' => [
                'nom'         => 'acheteur',
                'label'       => 'Acheteur / Client',
                'icon'        => '🛒',
                'badge'       => 'badge-buyer',
                'description' => 'Consulte la marketplace, contacte les agriculteurs et commande.',
            ],
        ];
    }

    public function passwordError(string $password): ?string
    {
        if (strlen($password) < 8 || strlen($password) > 72) {
            return 'Le mot de passe doit comporter entre 8 et 72 caractères.';
        }
        if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
            return 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial.';
        }
        return null;
    }

    public function byEmail(string $email): ?array
    {
        try {
            $stmt = $this->pdo()->prepare(
                'SELECT u.*, r.nom_role, r.description AS role_description
                 FROM utilisateurs u
                 INNER JOIN roles r ON r.id_role = u.id_role
                 WHERE u.email = :email
                 LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('MarketplaceController::byEmail error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function afficherParId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT u.*, r.nom_role, r.description AS role_description
                 FROM utilisateurs u
                 INNER JOIN roles r ON r.id_role = u.id_role
                 WHERE u.id_user = :id_user
                 LIMIT 1'
            );
            $stmt->execute([':id_user' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('MarketplaceController::afficherParId error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        try {
            if ($excludeUserId !== null && $excludeUserId > 0) {
                $stmt = $this->pdo()->prepare(
                    'SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id_user != :exclude_id'
                );
                $stmt->execute([':email' => $email, ':exclude_id' => $excludeUserId]);
            } else {
                $stmt = $this->pdo()->prepare(
                    'SELECT COUNT(*) FROM utilisateurs WHERE email = :email'
                );
                $stmt->execute([':email' => $email]);
            }
            return ((int)$stmt->fetchColumn()) > 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::emailExists error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function countByRole(string $role): int
    {
        try {
            $stmt = $this->pdo()->prepare(
                'SELECT COUNT(*)
                 FROM utilisateurs u
                 INNER JOIN roles r ON r.id_role = u.id_role
                 WHERE r.nom_role = :nom_role'
            );
            $stmt->execute([':nom_role' => $role]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('MarketplaceController::countByRole error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function afficher(?string $search = null, ?string $role = null): array
    {
        try {
            $sql = 'SELECT u.id_user, u.nom, u.email, u.telephone, u.photo, u.gouvernorat,
                           u.est_verifie, u.id_role, u.date_creation, r.nom_role,
                           r.description AS role_description
                    FROM utilisateurs u
                    INNER JOIN roles r ON r.id_role = u.id_role';
            $where = [];
            $params = [];

            if (!empty($search)) {
                $where[] = '(u.nom LIKE :search_nom OR u.email LIKE :search_email OR u.telephone LIKE :search_tel)';
                $term = "%{$search}%";
                $params[':search_nom'] = $term;
                $params[':search_email'] = $term;
                $params[':search_tel'] = $term;
            }
            if (!empty($role) && $role !== 'all') {
                $where[] = 'r.nom_role = :nom_role';
                $params[':nom_role'] = $role;
            }
            if ($where) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY u.id_user DESC LIMIT 200';

            $stmt = $this->pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::afficher error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function validateUser(array $data, bool $isNew = true, ?int $userId = null): array
    {
        $errors = [];

        $nom = trim((string)($data['nom'] ?? ''));
        if (strlen($nom) < 2 || strlen($nom) > 100) {
            $errors[] = 'Le nom complet doit comporter entre 2 et 100 caractères.';
        }

        $email = trim((string)($data['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors[] = 'Veuillez fournir une adresse e-mail valide (maximum 150 caractères).';
        } elseif ($this->emailExists($email, $userId)) {
            $errors[] = 'Cette adresse e-mail est déjà attribuée à un autre compte.';
        }

        $role = trim((string)($data['role'] ?? ''));
        if ($role === '' || !array_key_exists($role, $this->roles())) {
            $errors[] = 'Veuillez sélectionner un rôle valide parmi la liste autorisée.';
        }

        $telephone = trim((string)($data['telephone'] ?? ''));
        if (strlen($telephone) > 30) {
            $errors[] = 'Le numéro de téléphone ne doit pas dépasser 30 caractères.';
        }

        $password = (string)($data['password'] ?? '');
        $passwordConfirm = (string)($data['password_confirmation'] ?? $data['confirm_password'] ?? '');
        if ($isNew || $password !== '') {
            if ($pwdErr = $this->passwordError($password)) {
                $errors[] = $pwdErr;
            } elseif ($passwordConfirm !== '' && $password !== $passwordConfirm) {
                $errors[] = 'La confirmation du mot de passe ne correspond pas au mot de passe saisi.';
            }
        }

        return $errors;
    }

    private function resolveRoleId(PDO $pdo, string $role): int
    {
        $stmtRole = $pdo->prepare('SELECT id_role FROM roles WHERE nom_role = :nom_role LIMIT 1');
        $stmtRole->execute([':nom_role' => $role]);
        $roleId = $stmtRole->fetchColumn();
        if (!$roleId) {
            throw new RuntimeException("Le rôle « {$role} » est introuvable en base de données.");
        }
        return (int)$roleId;
    }

    private function syncAgriculteurRecord(PDO $pdo, int $userId, string $role): void
    {
        if (in_array($role, ['agriculteur', 'acheteur', 'administrateur'], true)) {
            $pdo->prepare('INSERT IGNORE INTO agriculteurs (id_user) VALUES (:id_user)')
                ->execute([':id_user' => $userId]);
        }
    }

    private function unlinkAvatar(?string $photo): void
    {
        if (!empty($photo)) {
            $avatarPath = dirname(__DIR__, 2) . '/public/uploads/avatars/' . basename($photo);
            if (is_file($avatarPath)) {
                @unlink($avatarPath);
            }
        }
    }

    public function ajouter(MarketplaceModel $user, string $roleName): int
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $roleId = $this->resolveRoleId($pdo, $roleName);
            $user->setIdRole($roleId);

            $stmt = $pdo->prepare(
                'INSERT INTO utilisateurs (nom, email, mot_de_passe, id_role, date_creation, telephone, photo)
                 VALUES (:nom, :email, :mot_de_passe, :id_role, :date_creation, :telephone, :photo)'
            );
            $stmt->execute([
                ':nom'           => $user->getNom(),
                ':email'         => $user->getEmail(),
                ':mot_de_passe'  => $user->getMotDePasse(),
                ':id_role'       => $roleId,
                ':date_creation' => $user->getDateCreation() ?? date('Y-m-d H:i:s'),
                ':telephone'     => $user->getTelephone(),
                ':photo'         => $user->getPhoto(),
            ]);
            $userId = (int)$pdo->lastInsertId();
            $user->setIdUser($userId);

            $this->syncAgriculteurRecord($pdo, $userId, $roleName);
            $pdo->commit();
            return $userId;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::ajouter error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::ajouter error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function createUser(array $data, ?string $photo = null): int
    {
        $errors = $this->validateUser($data, true);
        if (!empty($errors)) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        $nom = trim((string)$data['nom']);
        $email = trim((string)$data['email']);
        $password = (string)$data['password'];
        $role = trim((string)$data['role']);
        $telephone = !empty($data['telephone']) ? trim((string)$data['telephone']) : null;
        $resolvedPhoto = !empty($photo) ? trim($photo) : (!empty($data['photo']) ? trim((string)$data['photo']) : null);

        $userEntity = MarketplaceModel::User(
            null,
            $nom,
            $email,
            GeneralController::storePassword($password),
            $telephone,
            $resolvedPhoto,
            null,
            null,
            null,
            false,
            0,
            date('Y-m-d H:i:s')
        );

        return $this->userAjouter($userEntity, $role);
    }

    public function modifier(MarketplaceModel $user, ?string $roleName = null, ?string $newPlainPassword = null): bool
    {
        $id = (int)($user->getIdUser() ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Identifiant utilisateur invalide.');
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $roleId = $user->getIdRole();
            if ($roleName !== null && $roleName !== '' && array_key_exists($roleName, $this->roles())) {
                $roleId = $this->resolveRoleId($pdo, $roleName);
            }

            if ($newPlainPassword !== null && $newPlainPassword !== '') {
                $stmt = $pdo->prepare(
                    'UPDATE utilisateurs
                     SET nom = :nom, email = :email, telephone = :telephone, photo = :photo,
                         id_role = :id_role, mot_de_passe = :mot_de_passe
                     WHERE id_user = :id_user'
                );
                $stmt->execute([
                    ':nom'          => $user->getNom(),
                    ':email'        => $user->getEmail(),
                    ':telephone'    => $user->getTelephone(),
                    ':photo'        => $user->getPhoto(),
                    ':id_role'      => $roleId,
                    ':mot_de_passe' => GeneralController::storePassword($newPlainPassword),
                    ':id_user'      => $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE utilisateurs
                     SET nom = :nom, email = :email, telephone = :telephone, photo = :photo, id_role = :id_role
                     WHERE id_user = :id_user'
                );
                $stmt->execute([
                    ':nom'       => $user->getNom(),
                    ':email'     => $user->getEmail(),
                    ':telephone' => $user->getTelephone(),
                    ':photo'     => $user->getPhoto(),
                    ':id_role'   => $roleId,
                    ':id_user'   => $id,
                ]);
            }

            if ($roleName !== null && $roleName !== '') {
                $this->syncAgriculteurRecord($pdo, $id, $roleName);
            }

            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::modifier error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::modifier error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateUser(int $id, array $data, ?int $currentUserId = null, ?string $photo = null): bool
    {
        $errors = $this->validateUser($data, false, $id);
        if (!empty($errors)) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        $nom = trim((string)$data['nom']);
        $email = trim((string)$data['email']);
        $telephone = !empty($data['telephone']) ? trim((string)$data['telephone']) : null;
        $role = trim((string)($data['role'] ?? ''));
        $password = !empty($data['password']) ? (string)$data['password'] : null;

        $currentUser = $this->userAfficherParId($id);
        if (!$currentUser) {
            throw new RuntimeException("Utilisateur #{$id} introuvable.");
        }

        if ($currentUser['nom_role'] === 'administrateur' && $role !== '' && $role !== 'administrateur' && $this->countByRole('administrateur') <= 1) {
            throw new InvalidArgumentException('Impossible de modifier le rôle du seul administrateur de la plateforme.');
        }

        $oldPhoto = $currentUser['photo'] ?? null;
        $activePhoto = $photo !== null ? ($photo === '' ? null : $photo) : $oldPhoto;
        $roleId = (int)$currentUser['id_role'];

        $userEntity = MarketplaceModel::User(
            $id,
            $nom,
            $email,
            '',
            $telephone,
            $activePhoto,
            $currentUser['gouvernorat'] ?? null,
            $currentUser['delegation'] ?? null,
            $currentUser['description_vendeur'] ?? null,
            !empty($currentUser['est_verifie']),
            $roleId,
            $currentUser['date_creation'] ?? null
        );

        $ok = $this->userModifier($userEntity, $role, $password);
        if ($ok) {
            if ($photo !== null && !empty($oldPhoto) && $oldPhoto !== $activePhoto) {
                $this->unlinkAvatar($oldPhoto);
            }
            if (isset($_SESSION['user']) && (int)($_SESSION['user']['id_user'] ?? 0) === $id) {
                $_SESSION['user']['nom'] = $nom;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['telephone'] = $telephone;
                if ($role !== '' && array_key_exists($role, $this->roles())) {
                    $_SESSION['user']['id_role'] = $this->resolveRoleId($this->pdo(), $role);
                    $_SESSION['user']['nom_role'] = $role;
                }
                if ($photo !== null) {
                    $_SESSION['user']['photo'] = $activePhoto;
                }
            }
        }
        return $ok;
    }

    private function collectUploadedFiles(PDO $pdo, string $table, string $ownerCol, int $userId, string $subdir): array
    {
        $allowlist = [
            'produits'  => ['col' => 'id_agriculteur', 'subdir' => 'products'],
            'parcelles' => ['col' => 'id_agriculteur', 'subdir' => 'parcelles'],
        ];
        if (!isset($allowlist[$table]) || $allowlist[$table]['col'] !== $ownerCol || $allowlist[$table]['subdir'] !== $subdir) {
            throw new InvalidArgumentException('Source de fichiers utilisateur non autorisée.');
        }

        $stmt = $pdo->prepare("SELECT image FROM {$table} WHERE {$ownerCol} = :user_id AND image IS NOT NULL AND image != ''");
        $stmt->execute([':user_id' => $userId]);

        $paths = [];
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/' . $subdir;
        while ($img = $stmt->fetchColumn()) {
            $paths[] = $uploadDir . '/' . basename((string)$img);
        }
        return $paths;
    }

    private function hasTables(PDO $pdo, array $tables): bool
    {
        if ($tables === []) {
            return true;
        }

        $placeholders = implode(', ', array_fill(0, count($tables), '?'));
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ({$placeholders})"
        );
        $stmt->execute($tables);

        return (int)$stmt->fetchColumn() === count(array_unique($tables));
    }

    public function supprimer(int $id, int $currentUserId = 0): bool
    {
        if ($id <= 0) {
            return false;
        }
        if ($currentUserId > 0 && $id === $currentUserId) {
            throw new InvalidArgumentException('Vous ne pouvez pas supprimer votre propre compte administrateur.');
        }

        $pdo = $this->pdo();
        $target = $this->userAfficherParId($id);
        if (!$target) {
            throw new RuntimeException('Utilisateur introuvable.');
        }

        if ($target['nom_role'] === 'administrateur' && $this->countByRole('administrateur') <= 1) {
            throw new InvalidArgumentException('Action impossible : vous ne pouvez pas supprimer le seul administrateur de la plateforme.');
        }

        $filesToDelete = $this->collectUploadedFiles($pdo, 'produits', 'id_agriculteur', $id, 'products');
        if ($this->hasTables($pdo, ['parcelles'])) {
            $filesToDelete = array_merge(
                $filesToDelete,
                $this->collectUploadedFiles($pdo, 'parcelles', 'id_agriculteur', $id, 'parcelles')
            );
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM commentaires_produits WHERE id_user = :uid1 OR id_produit IN (SELECT id_produit FROM produits WHERE id_agriculteur = :uid2)')
                ->execute([':uid1' => $id, ':uid2' => $id]);
            $pdo->prepare('DELETE FROM commandes_produits WHERE id_acheteur = :uid1 OR id_vendeur = :uid2 OR id_produit IN (SELECT id_produit FROM produits WHERE id_agriculteur = :uid3)')
                ->execute([':uid1' => $id, ':uid2' => $id, ':uid3' => $id]);
            $pdo->prepare('DELETE FROM commandes WHERE id_acheteur = :uid1 OR id_produit IN (SELECT id_produit FROM produits WHERE id_agriculteur = :uid2)')
                ->execute([':uid1' => $id, ':uid2' => $id]);
            $pdo->prepare('DELETE FROM produits WHERE id_agriculteur = :uid')->execute([':uid' => $id]);
            if ($this->hasTables($pdo, ['publications'])) {
                $pdo->prepare('DELETE FROM publications WHERE id_auteur = :uid')->execute([':uid' => $id]);
            }
            if ($this->hasTables($pdo, ['recoltes', 'parcelles'])) {
                $pdo->prepare('DELETE FROM recoltes WHERE id_agriculteur = :uid1 OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = :uid2)')
                    ->execute([':uid1' => $id, ':uid2' => $id]);
            }
            if ($this->hasTables($pdo, ['taches_agricoles', 'parcelles'])) {
                $pdo->prepare('DELETE FROM taches_agricoles WHERE id_agriculteur = :uid1 OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = :uid2)')
                    ->execute([':uid1' => $id, ':uid2' => $id]);
            }
            if ($this->hasTables($pdo, ['depenses_agricoles', 'parcelles'])) {
                $pdo->prepare('DELETE FROM depenses_agricoles WHERE id_agriculteur = :uid1 OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = :uid2)')
                    ->execute([':uid1' => $id, ':uid2' => $id]);
            }
            if ($this->hasTables($pdo, ['irrigations', 'parcelles', 'exploitations'])) {
                $pdo->prepare('DELETE FROM irrigations WHERE id_agriculteur = :uid1 OR id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = :uid2 OR id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = :uid3))')
                    ->execute([':uid1' => $id, ':uid2' => $id, ':uid3' => $id]);
            }
            if ($this->hasTables($pdo, ['cultures', 'parcelles', 'exploitations'])) {
                $pdo->prepare('DELETE FROM cultures WHERE id_parcelle IN (SELECT id_parcelle FROM parcelles WHERE id_agriculteur = :uid1 OR id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = :uid2))')
                    ->execute([':uid1' => $id, ':uid2' => $id]);
            }
            if ($this->hasTables($pdo, ['parcelles', 'exploitations'])) {
                $pdo->prepare('DELETE FROM parcelles WHERE id_agriculteur = :uid1 OR id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = :uid2)')
                    ->execute([':uid1' => $id, ':uid2' => $id]);
            }
            if ($this->hasTables($pdo, ['offres', 'dechets'])) {
                $pdo->prepare('DELETE FROM offres WHERE id_acheteur = :uid1 OR id_dechet IN (SELECT id_dechet FROM dechets WHERE id_agriculteur = :uid2)')
                    ->execute([':uid1' => $id, ':uid2' => $id]);
            }
            if ($this->hasTables($pdo, ['dechets'])) {
                $pdo->prepare('DELETE FROM dechets WHERE id_agriculteur = :uid')->execute([':uid' => $id]);
            }
            if ($this->hasTables($pdo, ['maintenances', 'equipements'])) {
                $pdo->prepare('DELETE FROM maintenances WHERE id_equipement IN (SELECT id_equipement FROM equipements WHERE id_agriculteur = :uid)')
                    ->execute([':uid' => $id]);
            }
            if ($this->hasTables($pdo, ['equipements'])) {
                $pdo->prepare('DELETE FROM equipements WHERE id_agriculteur = :uid')->execute([':uid' => $id]);
            }
            if ($this->hasTables($pdo, ['adoptions_pratique', 'exploitations'])) {
                $pdo->prepare('DELETE FROM adoptions_pratique WHERE id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = :uid)')
                    ->execute([':uid' => $id]);
            }
            if ($this->hasTables($pdo, ['utilisations_ressource', 'exploitations'])) {
                $pdo->prepare('DELETE FROM utilisations_ressource WHERE id_exploitation IN (SELECT id_exploitation FROM exploitations WHERE id_agriculteur = :uid)')
                    ->execute([':uid' => $id]);
            }
            $pdo->prepare('DELETE FROM exploitations WHERE id_agriculteur = :uid')->execute([':uid' => $id]);

            $pdo->prepare('DELETE FROM agriculteurs WHERE id_user = :uid')->execute([':uid' => $id]);
            $stmt = $pdo->prepare('DELETE FROM utilisateurs WHERE id_user = :uid');
            $stmt->execute([':uid' => $id]);

            $deleted = $stmt->rowCount() > 0;
            $pdo->commit();

            if ($deleted) {
                foreach ($filesToDelete as $path) {
                    if (is_file($path)) {
                        @unlink($path);
                    }
                }
                $this->unlinkAvatar($target['photo'] ?? null);
            }

            return $deleted;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::supprimer error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::supprimer error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function toggleVerification(int $targetUserId, bool $verified): bool
    {
        if ($targetUserId <= 0) {
            return false;
        }

        try {
            $stmt = $this->pdo()->prepare(
                'UPDATE utilisateurs SET est_verifie = :est_verifie WHERE id_user = :id_user'
            );
            $stmt->execute([
                ':est_verifie' => $verified ? 1 : 0,
                ':id_user'     => $targetUserId,
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::toggleVerification error: ' . $e->getMessage());
            return false;
        }
    }

    public function sellerRatingSummary(int $sellerId): array
    {
        if ($sellerId <= 0) {
            return ['avg_rating' => 0.0, 'review_count' => 0];
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT COALESCE(ROUND(AVG(note), 1), 0) AS avg_rating, COUNT(*) AS review_count
                 FROM avis_vendeurs
                 WHERE id_vendeur = :id_vendeur'
            );
            $stmt->execute([':id_vendeur' => $sellerId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'avg_rating'   => (float)($row['avg_rating'] ?? 0.0),
                'review_count' => (int)($row['review_count'] ?? 0),
            ];
        } catch (PDOException $e) {
            error_log('MarketplaceController::sellerRatingSummary error: ' . $e->getMessage());
            return ['avg_rating' => 0.0, 'review_count' => 0];
        }
    }

    public function sellerProfileFind(int $sellerId): ?array
    {
        if ($sellerId <= 0) {
            return null;
        }

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare(
                "SELECT u.id_user, u.nom, u.email, u.telephone, u.photo, u.gouvernorat, u.delegation,
                        u.description_vendeur, u.est_verifie, u.date_creation, r.nom_role,
                        e.nom AS nom_exploitation, e.localisation AS exploitation_localisation
                 FROM utilisateurs u
                 INNER JOIN roles r ON r.id_role = u.id_role
                 LEFT JOIN exploitations e ON e.id_agriculteur = u.id_user
                 WHERE u.id_user = :id_user
                 LIMIT 1"
            );
            $stmt->execute([':id_user' => $sellerId]);
            $seller = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$seller) {
                return null;
            }

            $activeStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM produits
                 WHERE id_agriculteur = :id_agriculteur AND statut = 'valide'
                   AND COALESCE(statut_annonce, 'publiee') IN ('publiee', 'reservee')"
            );
            $activeStmt->execute([':id_agriculteur' => $sellerId]);

            $completedStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM commandes_produits WHERE id_vendeur = :id_vendeur AND statut = 'livree'"
            );
            $completedStmt->execute([':id_vendeur' => $sellerId]);

            $rating = $this->sellerRatingSummary($sellerId);
            $seller['active_listings_count'] = (int)$activeStmt->fetchColumn();
            $seller['completed_transactions_count'] = (int)$completedStmt->fetchColumn();
            $seller['avg_rating'] = $rating['avg_rating'];
            $seller['review_count'] = $rating['review_count'];
            $seller['est_verifie'] = !empty($seller['est_verifie']) ? 1 : 0;

            return $seller;
        } catch (PDOException $e) {
            error_log('MarketplaceController::sellerProfileFind error: ' . $e->getMessage());
            return null;
        }
    }

    public function verifiedSellers(int $limit = 6): array
    {
        try {
            $stmt = $this->pdo()->prepare(
                "SELECT u.id_user, u.nom, u.photo, u.gouvernorat, u.delegation, u.description_vendeur,
                        u.est_verifie, u.date_creation, r.nom_role,
                        (SELECT COUNT(*) FROM produits p WHERE p.id_agriculteur = u.id_user AND p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee','reservee')) AS active_listings_count,
                        (SELECT COUNT(*) FROM commandes_produits c WHERE c.id_vendeur = u.id_user AND c.statut = 'livree') AS completed_transactions_count,
                        COALESCE((SELECT ROUND(AVG(av.note), 1) FROM avis_vendeurs av WHERE av.id_vendeur = u.id_user), 0) AS avg_rating,
                        (SELECT COUNT(*) FROM avis_vendeurs av WHERE av.id_vendeur = u.id_user) AS review_count
                 FROM utilisateurs u
                 INNER JOIN roles r ON r.id_role = u.id_role
                 WHERE u.est_verifie = 1
                 ORDER BY active_listings_count DESC, avg_rating DESC, u.id_user ASC
                 LIMIT :limit_rows"
            );
            $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::verifiedSellers error: ' . $e->getMessage());
            return [];
        }
    }


}

class MarketplaceController extends Controller
{
    use AuthControllerActions, HomeControllerActions, ProductControllerActions, UserControllerActions {
        ProductControllerActions::afficher insteadof UserControllerActions;
        ProductControllerActions::afficher as productAfficher;
        UserControllerActions::afficher as userAfficher;
        ProductControllerActions::afficherParId insteadof UserControllerActions;
        ProductControllerActions::afficherParId as productAfficherParId;
        UserControllerActions::afficherParId as userAfficherParId;
        ProductControllerActions::ajouter insteadof UserControllerActions;
        ProductControllerActions::ajouter as productAjouter;
        UserControllerActions::ajouter as userAjouter;
        ProductControllerActions::modifier insteadof UserControllerActions;
        ProductControllerActions::modifier as productModifier;
        UserControllerActions::modifier as userModifier;
        ProductControllerActions::supprimer insteadof UserControllerActions;
        ProductControllerActions::supprimer as productSupprimer;
        UserControllerActions::supprimer as userSupprimer;

        ProductControllerActions::setPrimaryImage as productSetPrimaryImage;
        ProductControllerActions::deleteImage as productDeleteImage;
        ProductControllerActions::updateListingStatus as productUpdateListingStatus;
    }
    // ---- Notifications CRUD ----

    public function createNotification(int $userId, string $type, string $title, string $message, string $link = '/marketplace'): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $notif = MarketplaceModel::Notification(
            null,
            $userId,
            substr(trim($type), 0, 50),
            substr(trim($title), 0, 150),
            trim($message),
            substr(trim($link) ?: '/marketplace', 0, 255),
            false,
            date('Y-m-d H:i:s')
        );

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare(
                'INSERT INTO notifications (id_user, type, titre, message, lien, est_lu, date_creation)
                 VALUES (:id_user, :type, :titre, :message, :lien, 0, :date_creation)'
            );
            $stmt->execute([
                ':id_user'       => $notif->getIdUser(),
                ':type'          => $notif->getType(),
                ':titre'         => $notif->getTitre(),
                ':message'       => $notif->getMessage(),
                ':lien'          => $notif->getLien(),
                ':date_creation' => $notif->getDateCreation(),
            ]);
            return (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('MarketplaceController::createNotification error: ' . $e->getMessage());
            return 0;
        }
    }

    public function notificationsForUser(int $userId, int $limit = 40): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT * FROM notifications WHERE id_user = :id_user ORDER BY est_lu ASC, id_notification DESC LIMIT :limit_rows'
            );
            $stmt->bindValue(':id_user', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit_rows', max(1, min(100, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::notificationsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    public function unreadNotificationCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT COUNT(*) FROM notifications WHERE id_user = :id_user AND est_lu = 0'
            );
            $stmt->execute([':id_user' => $userId]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('MarketplaceController::unreadNotificationCount error: ' . $e->getMessage());
            return 0;
        }
    }

    public function markNotificationRead(int $notificationId, int $userId): bool
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return false;
        }

        try {
            $stmt = $this->pdo()->prepare(
                'UPDATE notifications SET est_lu = 1 WHERE id_notification = :id_notification AND id_user = :id_user'
            );
            $stmt->execute([':id_notification' => $notificationId, ':id_user' => $userId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::markNotificationRead error: ' . $e->getMessage());
            return false;
        }
    }

    public function markAllNotificationsRead(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        try {
            $stmt = $this->pdo()->prepare(
                'UPDATE notifications SET est_lu = 1 WHERE id_user = :id_user AND est_lu = 0'
            );
            $stmt->execute([':id_user' => $userId]);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log('MarketplaceController::markAllNotificationsRead error: ' . $e->getMessage());
            return 0;
        }
    }

    // ---- Orders & Order History CRUD ----

    public function orderStatuses(): array
    {
        return [
            'en_attente' => [
                'label' => 'En attente de confirmation',
                'badge' => 'badge-reserve',
                'icon'  => '🟡',
                'desc'  => 'Demande transmise au vendeur, en attente de confirmation.',
            ],
            'confirmee' => [
                'label' => 'Confirmée',
                'badge' => 'badge-dispo',
                'icon'  => '🟢',
                'desc'  => 'Commande confirmée. Paiement à la livraison ou lors du retrait.',
            ],
            'en_preparation' => [
                'label' => 'En préparation',
                'badge' => 'badge-reserve',
                'icon'  => '📦',
                'desc'  => 'Le lot est en cours de préparation et de conditionnement.',
            ],
            'prete_retrait' => [
                'label' => 'Prête pour retrait',
                'badge' => 'badge-dispo',
                'icon'  => '🚜',
                'desc'  => 'Commande prête au point de retrait convenu avec le producteur.',
            ],
            'expediee' => [
                'label' => 'Expédiée / En livraison',
                'badge' => 'badge-dispo',
                'icon'  => '🚚',
                'desc'  => 'Commande en cours d’acheminement vers le lieu de livraison.',
            ],
            'livree' => [
                'label' => 'Livrée / Terminée',
                'badge' => 'badge-dispo',
                'icon'  => '✅',
                'desc'  => 'Transaction finalisée avec succès.',
            ],
            'annulee' => [
                'label' => 'Annulée',
                'badge' => 'badge-vendu',
                'icon'  => '⚪',
                'desc'  => 'Commande annulée ou lot indisponible.',
            ],
        ];
    }

    private function recordOrderHistory(PDO $pdo, int $orderId, string $status, string $note, ?int $actorId = null): void
    {
        $hist = MarketplaceModel::OrderHistory(null, $orderId, $status, substr($note, 0, 255), $actorId, date('Y-m-d H:i:s'));
        $stmt = $pdo->prepare(
            'INSERT INTO commandes_historique (id_commande, statut, note, id_acteur, date_evenement)
             VALUES (:id_commande, :statut, :note, :id_acteur, :date_evenement)'
        );
        $stmt->execute([
            ':id_commande'    => $hist->getIdCommande(),
            ':statut'         => $hist->getStatut(),
            ':note'           => $hist->getNote(),
            ':id_acteur'      => $hist->getIdActeur(),
            ':date_evenement' => $hist->getDateEvenement(),
        ]);
    }

    public function findOrder(int $orderId): ?array
    {
        if ($orderId <= 0) {
            return null;
        }

        try {
            $stmt = $this->pdo()->prepare(
                "SELECT c.*, COALESCE(c.prix_total, ROUND(c.quantite * c.prix_unitaire, 2)) AS total_estime,
                        ua.nom AS acheteur_nom, uv.nom AS vendeur_nom
                 FROM commandes_produits c
                 LEFT JOIN utilisateurs ua ON ua.id_user = c.id_acheteur
                 LEFT JOIN utilisateurs uv ON uv.id_user = c.id_vendeur
                 WHERE c.id_commande = :id_commande
                 LIMIT 1"
            );
            $stmt->execute([':id_commande' => $orderId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('MarketplaceController::findOrder error: ' . $e->getMessage());
            return null;
        }
    }

    public function createOrder(array $data): int
    {
        return $this->createOrders([$data])[0];
    }

    public function createOrders(array $ordersData): array
    {
        if ($ordersData === []) {
            throw new InvalidArgumentException('Votre panier est vide.');
        }

        $preparedOrders = [];
        foreach ($ordersData as $data) {
            $preparedOrders[] = $this->prepareOrder($data);
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();
        $createdOrders = [];
        try {
            foreach ($preparedOrders as $prepared) {
                $orderId = $this->insertOrder($pdo, $prepared['order']);
                $this->recordOrderHistory(
                    $pdo,
                    $orderId,
                    'en_attente',
                    'Commande créée — Paiement à la livraison',
                    (int)$prepared['buyer_id']
                );
                $createdOrders[] = [
                    'id' => $orderId,
                    'seller_id' => (int)$prepared['seller_id'],
                    'name' => (string)$prepared['name'],
                    'quantity' => (float)$prepared['quantity'],
                    'unit' => (string)$prepared['unit'],
                    'total' => (float)$prepared['total'],
                ];
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException) {
                error_log('MarketplaceController::createOrders error: ' . $e->getMessage());
            }
            throw $e;
        }

        foreach ($createdOrders as $order) {
            $this->createNotification(
                $order['seller_id'],
                'order_status_changed',
                'Nouvelle commande reçue',
                "Nouvelle demande (#{$order['id']}) de {$order['quantity']} {$order['unit']} pour « {$order['name']} » (" . number_format($order['total'], 2, ',', ' ') . ' DT).',
                '/marketplace'
            );
        }

        return array_column($createdOrders, 'id');
    }

    private function prepareOrder(array $data): array
    {
        $idProduit = (int)($data['id_produit'] ?? 0);
        $idAcheteur = (int)($data['id_acheteur'] ?? 0);
        $quantite = (float)($data['quantite'] ?? 1);
        $telephone = trim((string)($data['telephone'] ?? ''));
        $message = trim((string)($data['message'] ?? ''));
        $modeRetraitCandidate = (string)($data['mode_retrait'] ?? 'retrait_ferme');
        $modeRetrait = in_array($modeRetraitCandidate, ['retrait_ferme', 'livraison'], true)
            ? $modeRetraitCandidate
            : 'retrait_ferme';
        $adresseLivraison = trim((string)($data['adresse_livraison'] ?? ''));

        if ($idProduit <= 0) {
            throw new InvalidArgumentException('Produit introuvable.');
        }
        if ($idAcheteur <= 0) {
            throw new InvalidArgumentException('Vous devez être connecté pour commander un produit.');
        }
        if ($quantite <= 0) {
            throw new InvalidArgumentException('La quantité commandée doit être supérieure à 0.');
        }
        if (strlen($telephone) < 8) {
            throw new InvalidArgumentException('Veuillez renseigner un numéro de téléphone de contact valide.');
        }

        $product = (new MarketplaceController())->afficherParId($idProduit);
        if (!$product || ($product['Statut'] ?? $product['statut'] ?? '') !== 'valide') {
            throw new InvalidArgumentException('Ce produit est introuvable ou indisponible.');
        }
        if (in_array($product['statut_annonce'] ?? 'publiee', ['brouillon', 'archivee', 'vendue'], true)) {
            throw new InvalidArgumentException('Cette annonce n’accepte plus de commandes.');
        }
        $idVendeur = (int)($product['id_agriculteur'] ?? 0);
        if ($idVendeur === $idAcheteur) {
            throw new InvalidArgumentException('Vous ne pouvez pas commander votre propre produit.');
        }
        if (($product['mode_vente'] ?? 'prix_fixe') === 'enchere') {
            throw new InvalidArgumentException('Ce lot est en cours d’enchère : veuillez utiliser l’interface d’enchères.');
        }

        $minOrder = max(0.01, (float)($product['quantite_min'] ?? 0.01));
        if (($product['quantite_min'] ?? 0) > 1 && $quantite < $minOrder) {
            throw new InvalidArgumentException('La quantité minimale de commande pour ce produit est de ' . $minOrder . ' ' . ($product['unite'] ?? 'unités') . '.');
        }
        $stock = (float)($product['stock'] ?? 0);
        if ($stock > 0 && $quantite > $stock) {
            throw new InvalidArgumentException('La quantité demandée dépasse le stock disponible (' . $stock . ').');
        }
        if ($modeRetrait === 'livraison' && $adresseLivraison === '') {
            throw new InvalidArgumentException('Veuillez indiquer l’adresse ou la délégation de livraison.');
        }

        $nomProduit = $product['Produit'] ?? $product['nom'] ?? 'Produit agricole';
        $unite = $product['Unité'] ?? $product['unite'] ?? 'kg';
        $prix = (float)($product['Prix (DT)'] ?? $product['prix'] ?? 0);
        $prixTotal = round($prix * $quantite, 2);

        $order = MarketplaceModel::Order(
            null,
            $idProduit,
            $idAcheteur,
            $idVendeur,
            $nomProduit,
            $quantite,
            $unite,
            $prix,
            $prixTotal,
            $telephone,
            $message !== '' ? $message : null,
            $modeRetrait,
            $adresseLivraison !== '' ? $adresseLivraison : null,
            'paiement_livraison',
            'prix_fixe',
            null,
            'en_attente',
            date('Y-m-d H:i:s')
        );

        return [
            'order' => $order,
            'buyer_id' => $idAcheteur,
            'seller_id' => $idVendeur,
            'name' => $nomProduit,
            'quantity' => $quantite,
            'unit' => $unite,
            'total' => $prixTotal,
        ];
    }

    private function insertOrder(PDO $pdo, MarketplaceModel $order): int
    {
        $stmt = $pdo->prepare(
            "INSERT INTO commandes_produits (
                id_produit, id_acheteur, id_vendeur, nom_produit, quantite, unite, prix_unitaire, prix_total,
                telephone, message, mode_retrait, adresse_livraison, mode_paiement, source_transaction, statut, date_creation
             ) VALUES (
                :id_produit, :id_acheteur, :id_vendeur, :nom_produit, :quantite, :unite, :prix_unitaire, :prix_total,
                :telephone, :message, :mode_retrait, :adresse_livraison, :mode_paiement, :source_transaction, :statut, :date_creation
             )"
        );
        $stmt->execute([
            ':id_produit'         => $order->getIdProduit(),
            ':id_acheteur'        => $order->getIdAcheteur(),
            ':id_vendeur'         => $order->getIdVendeur(),
            ':nom_produit'        => $order->getNomProduit(),
            ':quantite'           => $order->getQuantite(),
            ':unite'              => $order->getUnite(),
            ':prix_unitaire'      => $order->getPrixUnitaire(),
            ':prix_total'         => $order->getPrixTotal(),
            ':telephone'          => $order->getTelephone(),
            ':message'            => $order->getMessage(),
            ':mode_retrait'       => $order->getModeRetrait(),
            ':adresse_livraison'  => $order->getAdresseLivraison(),
            ':mode_paiement'      => $order->getModePaiement(),
            ':source_transaction' => $order->getSourceTransaction(),
            ':statut'             => $order->getStatut(),
            ':date_creation'      => $order->getDateCreation(),
        ]);

        return (int)$pdo->lastInsertId();
    }

    public function ordersForUser(int $idUser, string $role): array
    {
        try {
            $pdo = $this->pdo();
            $sql = 'SELECT c.*, COALESCE(c.prix_total, ROUND(c.quantite * c.prix_unitaire, 2)) AS total_estime,
                           ua.nom AS acheteur_nom, ua.telephone AS acheteur_telephone,
                           uv.nom AS vendeur_nom, uv.telephone AS vendeur_telephone,
                           (SELECT COUNT(*) FROM avis_vendeurs av WHERE av.id_commande = c.id_commande) AS has_review
                    FROM commandes_produits c
                    LEFT JOIN utilisateurs ua ON ua.id_user = c.id_acheteur
                    LEFT JOIN utilisateurs uv ON uv.id_user = c.id_vendeur';

            if (Auth::isAdmin($role)) {
                $stmt = $pdo->prepare($sql . ' ORDER BY c.id_commande DESC LIMIT 100');
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare($sql . ' WHERE c.id_acheteur = :id_acheteur OR c.id_vendeur = :id_vendeur ORDER BY c.id_commande DESC LIMIT 100');
                $stmt->execute([':id_acheteur' => $idUser, ':id_vendeur' => $idUser]);
            }

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::ordersForUser error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function updateOrderStatusById(int $idCommande, string $status, int $idUser, string $role): bool
    {
        $allowedStatuses = array_keys($this->orderStatuses());
        if ($idCommande <= 0 || !in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $pdo = $this->pdo();
        try {
            $existing = $this->findOrder($idCommande);
            if (!$existing) {
                return false;
            }

            $isAdmin = Auth::isAdmin($role);
            $isSeller = (int)$existing['id_vendeur'] === $idUser;
            $isBuyer = (int)$existing['id_acheteur'] === $idUser;

            if (!$isAdmin && !$isSeller && !($isBuyer && $status === 'annulee' && ($existing['statut'] ?? '') === 'en_attente')) {
                return false;
            }

            $pdo->beginTransaction();
            $now = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare(
                'UPDATE commandes_produits SET statut = :statut, date_mise_a_jour = :date_mise_a_jour WHERE id_commande = :id_commande'
            );
            $stmt->execute([':statut' => $status, ':date_mise_a_jour' => $now, ':id_commande' => $idCommande]);
            if ($stmt->rowCount() === 0 && ($existing['statut'] ?? '') !== $status) {
                $pdo->rollBack();
                return false;
            }

            $statusLabels = $this->orderStatuses();
            $label = $statusLabels[$status]['label'] ?? $status;
            $this->recordOrderHistory($pdo, $idCommande, $status, "Statut mis à jour : {$label}", $idUser);

            if ($status === 'livree') {
                $pdo->prepare("UPDATE produits SET disponibilite = 'vendu', statut_annonce = 'vendue' WHERE id_produit = :id_produit AND stock <= :quantite")
                    ->execute([':id_produit' => (int)$existing['id_produit'], ':quantite' => (float)$existing['quantite']]);
            }
            $pdo->commit();

            $notifTarget = ($idUser === (int)$existing['id_acheteur']) ? (int)$existing['id_vendeur'] : (int)$existing['id_acheteur'];
            $notifType = $status === 'confirmee' ? 'order_confirmed' : 'order_status_changed';
            $this->createNotification(
                $notifTarget,
                $notifType,
                $status === 'confirmee' ? "Commande #{$idCommande} confirmée" : "Mise à jour commande #{$idCommande}",
                "La commande #{$idCommande} (« {$existing['nom_produit']} ») est désormais : {$label}.",
                '/marketplace'
            );

            return true;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::updateOrderStatusById error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function orderHistory(int $orderId): array
    {
        if ($orderId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                "SELECT ch.*, COALESCE(u.nom, 'Système') AS acteur_nom
                 FROM commandes_historique ch
                 LEFT JOIN utilisateurs u ON u.id_user = ch.id_acteur
                 WHERE ch.id_commande = :id_commande
                 ORDER BY ch.id_hist ASC"
            );
            $stmt->execute([':id_commande' => $orderId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::orderHistory error: ' . $e->getMessage());
            return [];
        }
    }

    public function orderHistoriesGrouped(array $orderIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $orderIds), static fn(int $id): bool => $id > 0));
        if (empty($ids)) {
            return [];
        }

        try {
            $namedKeys = [];
            $params = [];
            foreach ($ids as $idx => $id) {
                $key = ':oid_' . $idx;
                $namedKeys[] = $key;
                $params[$key] = $id;
            }
            $placeholders = implode(',', $namedKeys);
            $stmt = $this->pdo()->prepare(
                "SELECT ch.*, COALESCE(u.nom, 'Système') AS acteur_nom
                 FROM commandes_historique ch
                 LEFT JOIN utilisateurs u ON u.id_user = ch.id_acteur
                 WHERE ch.id_commande IN ({$placeholders})
                 ORDER BY ch.id_hist ASC"
            );
            $stmt->execute($params);
            $grouped = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $grouped[(int)$row['id_commande']][] = $row;
            }
            return $grouped;
        } catch (PDOException $e) {
            error_log('MarketplaceController::orderHistoriesGrouped error: ' . $e->getMessage());
            return [];
        }
    }

    // ---- Auctions & Bids CRUD ----

    public function auctionStatuses(): array
    {
        return [
            'programmee' => ['label' => 'Programmée', 'badge' => 'badge-reserve', 'icon' => '🗓️'],
            'active'     => ['label' => 'Enchère en cours', 'badge' => 'badge-dispo', 'icon' => '🔨'],
            'terminee'   => ['label' => 'Clôturée', 'badge' => 'badge-vendu', 'icon' => '🏁'],
            'annulee'    => ['label' => 'Annulée', 'badge' => 'badge-vendu', 'icon' => '✕'],
        ];
    }

    public function syncAuctionStatuses(): void
    {
        try {
            $pdo = $this->pdo();
            $now = date('Y-m-d H:i:s');

            $actStmt = $pdo->prepare(
                "UPDATE encheres SET statut = 'active'
                 WHERE statut = 'programmee' AND date_debut <= :now_start AND date_fin > :now_end"
            );
            $actStmt->execute([':now_start' => $now, ':now_end' => $now]);

            $dueStmt = $pdo->prepare(
                "SELECT e.id_enchere, e.id_produit, p.nom AS nom_produit, p.id_agriculteur
                 FROM encheres e
                 INNER JOIN produits p ON p.id_produit = e.id_produit
                 WHERE e.statut IN ('programmee', 'active') AND e.date_fin <= :now_due"
            );
            $dueStmt->execute([':now_due' => $now]);
            $dueAuctions = $dueStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($dueAuctions as $due) {
                $encId = (int)$due['id_enchere'];
                $prodId = (int)$due['id_produit'];
                $sellerId = (int)$due['id_agriculteur'];

                $pdo->beginTransaction();
                try {
                    $lock = $pdo->prepare('SELECT * FROM encheres WHERE id_enchere = :id_enchere FOR UPDATE');
                    $lock->execute([':id_enchere' => $encId]);
                    $locked = $lock->fetch(PDO::FETCH_ASSOC);
                    if (!$locked || !in_array($locked['statut'], ['programmee', 'active'], true) || $locked['date_fin'] > $now) {
                        $pdo->rollBack();
                        continue;
                    }

                    $topStmt = $pdo->prepare(
                        'SELECT id_acheteur, montant FROM encheres_offres
                         WHERE id_enchere = :id_enchere ORDER BY montant DESC, id_offre_enchere ASC LIMIT 1'
                    );
                    $topStmt->execute([':id_enchere' => $encId]);
                    $topBid = $topStmt->fetch(PDO::FETCH_ASSOC);

                    $winnerId = $topBid ? (int)$topBid['id_acheteur'] : null;
                    $finalPrice = $topBid ? (float)$topBid['montant'] : (float)$locked['prix_actuel'];

                    $upd = $pdo->prepare(
                        "UPDATE encheres SET statut = 'terminee', id_gagnant = :id_gagnant, prix_actuel = :prix_actuel
                         WHERE id_enchere = :id_enchere"
                    );
                    $upd->execute([':id_gagnant' => $winnerId, ':prix_actuel' => $finalPrice, ':id_enchere' => $encId]);
                    $pdo->commit();

                    $link = '/marketplace/produit?id=' . $prodId;
                    if ($winnerId) {
                        $this->createNotification(
                            $sellerId,
                            'auction_ended',
                            'Enchère clôturée avec adjudicataire',
                            "Votre enchère sur « {$due['nom_produit']} » s'est terminée à {$finalPrice} DT. Confirmez la transaction avec l'acheteur.",
                            '/marketplace'
                        );
                        $this->createNotification(
                            $winnerId,
                            'auction_ended',
                            'Vous avez remporté l’enchère !',
                            "Félicitations ! Votre offre de {$finalPrice} DT sur « {$due['nom_produit']} » est gagnante. Confirmez le retrait ou la livraison.",
                            $link
                        );
                    } else {
                        $this->createNotification(
                            $sellerId,
                            'auction_ended',
                            'Enchère clôturée sans offre',
                            "Votre enchère sur « {$due['nom_produit']} » est arrivée à échéance sans mise.",
                            '/marketplace'
                        );
                    }
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('MarketplaceController::syncAuctionStatuses close error: ' . $e->getMessage());
                }
            }
        } catch (PDOException $e) {
            error_log('MarketplaceController::syncAuctionStatuses error: ' . $e->getMessage());
        }
    }

    public function createOrUpdateAuction(int $productId, float $startPrice, float $minStep, string $startAt, string $endAt): int
    {
        if ($productId <= 0) {
            throw new InvalidArgumentException('Produit introuvable pour l’enchère.');
        }
        if ($startPrice <= 0) {
            throw new InvalidArgumentException('Le prix de départ doit être supérieur à 0 DT.');
        }
        if ($minStep <= 0) {
            $minStep = 1.00;
        }

        $startTs = strtotime($startAt);
        $endTs = strtotime($endAt);
        if ($startTs === false || $endTs === false || $endTs <= $startTs) {
            throw new InvalidArgumentException('Les dates de début et de fin de l’enchère sont invalides (fin après début requis).');
        }

        $nowTs = time();
        $startFormatted = date('Y-m-d H:i:s', $startTs);
        $endFormatted = date('Y-m-d H:i:s', $endTs);
        $statut = ($startTs > $nowTs) ? 'programmee' : (($endTs <= $nowTs) ? 'terminee' : 'active');

        $auctionEntity = MarketplaceModel::Auction(null, $productId, $startPrice, $minStep, $startPrice, $startFormatted, $endFormatted, $statut);

        try {
            $pdo = $this->pdo();
            $existing = $pdo->prepare('SELECT id_enchere, prix_actuel FROM encheres WHERE id_produit = :id_produit LIMIT 1');
            $existing->execute([':id_produit' => $productId]);
            $row = $existing->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $bidCountStmt = $pdo->prepare('SELECT COUNT(*) FROM encheres_offres WHERE id_enchere = :id_enchere');
                $bidCountStmt->execute([':id_enchere' => (int)$row['id_enchere']]);
                $hasBids = (int)$bidCountStmt->fetchColumn() > 0;

                $newCurrent = $hasBids ? (float)$row['prix_actuel'] : $startPrice;
                $upd = $pdo->prepare(
                    'UPDATE encheres
                     SET prix_depart = :prix_depart, pas_minimum = :pas_minimum, prix_actuel = :prix_actuel,
                         date_debut = :date_debut, date_fin = :date_fin, statut = :statut
                     WHERE id_enchere = :id_enchere'
                );
                $upd->execute([
                    ':prix_depart' => $auctionEntity->getPrixDepart(),
                    ':pas_minimum' => $auctionEntity->getPasMinimum(),
                    ':prix_actuel' => $newCurrent,
                    ':date_debut'  => $auctionEntity->getDateDebut(),
                    ':date_fin'    => $auctionEntity->getDateFin(),
                    ':statut'      => $auctionEntity->getStatut(),
                    ':id_enchere'  => (int)$row['id_enchere'],
                ]);
                return (int)$row['id_enchere'];
            }

            $ins = $pdo->prepare(
                'INSERT INTO encheres (id_produit, prix_depart, pas_minimum, prix_actuel, date_debut, date_fin, statut)
                 VALUES (:id_produit, :prix_depart, :pas_minimum, :prix_actuel, :date_debut, :date_fin, :statut)'
            );
            $ins->execute([
                ':id_produit'  => $auctionEntity->getIdProduit(),
                ':prix_depart' => $auctionEntity->getPrixDepart(),
                ':pas_minimum' => $auctionEntity->getPasMinimum(),
                ':prix_actuel' => $auctionEntity->getPrixActuel(),
                ':date_debut'  => $auctionEntity->getDateDebut(),
                ':date_fin'    => $auctionEntity->getDateFin(),
                ':statut'      => $auctionEntity->getStatut(),
            ]);
            return (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('MarketplaceController::createOrUpdateAuction error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function auctionForProduct(int $productId): ?array
    {
        if ($productId <= 0) {
            return null;
        }

        $this->syncAuctionStatuses();

        try {
            $stmt = $this->pdo()->prepare(
                "SELECT e.*, u.nom AS gagnant_nom,
                        (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = e.id_enchere) AS nb_offres
                 FROM encheres e
                 LEFT JOIN utilisateurs u ON u.id_user = e.id_gagnant
                 WHERE e.id_produit = :id_produit
                 LIMIT 1"
            );
            $stmt->execute([':id_produit' => $productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }

            $nbOffres = (int)$row['nb_offres'];
            $current = (float)$row['prix_actuel'];
            $start = (float)$row['prix_depart'];
            $step = (float)$row['pas_minimum'];
            $row['min_next_bid'] = $nbOffres === 0 ? max($start, $current) : round($current + $step, 2);
            $row['server_now'] = date('Y-m-d H:i:s');
            return $row;
        } catch (PDOException $e) {
            error_log('MarketplaceController::auctionForProduct error: ' . $e->getMessage());
            return null;
        }
    }

    public function bidsForProduct(int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                "SELECT eo.id_offre_enchere, eo.id_enchere, eo.id_produit, eo.id_acheteur, eo.montant, eo.date_enchere,
                        COALESCE(u.nom, 'Membre ECOAGRI') AS acheteur_nom, u.gouvernorat AS acheteur_gouvernorat
                 FROM encheres_offres eo
                 LEFT JOIN utilisateurs u ON u.id_user = eo.id_acheteur
                 WHERE eo.id_produit = :id_produit
                 ORDER BY eo.montant DESC, eo.id_offre_enchere DESC
                 LIMIT 50"
            );
            $stmt->execute([':id_produit' => $productId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::bidsForProduct error: ' . $e->getMessage());
            return [];
        }
    }

    public function placeAuctionBid(int $productId, int $bidderId, float $amount): array
    {
        if ($bidderId <= 0) {
            throw new InvalidArgumentException('Vous devez être connecté pour placer une enchère.');
        }
        if ($productId <= 0) {
            throw new InvalidArgumentException('Annonce introuvable.');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException('Le montant de votre enchère doit être supérieur à 0 DT.');
        }

        $this->syncAuctionStatuses();
        $pdo = $this->pdo();
        $now = date('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare(
                "SELECT e.*, p.nom AS nom_produit, p.id_agriculteur, p.statut AS prod_statut, p.statut_annonce, p.mode_vente, p.unite
                 FROM encheres e
                 INNER JOIN produits p ON p.id_produit = e.id_produit
                 WHERE e.id_produit = :id_produit
                 FOR UPDATE"
            );
            $lock->execute([':id_produit' => $productId]);
            $auction = $lock->fetch(PDO::FETCH_ASSOC);

            if (!$auction) {
                throw new InvalidArgumentException('Aucune enchère active n’est associée à cette annonce.');
            }
            if (($auction['prod_statut'] ?? '') !== 'valide' || ($auction['statut_annonce'] ?? 'publiee') !== 'publiee' || ($auction['mode_vente'] ?? '') !== 'enchere') {
                throw new InvalidArgumentException('Cette annonce n’est actuellement pas ouverte aux enchères.');
            }

            $sellerId = (int)$auction['id_agriculteur'];
            if ($sellerId === $bidderId) {
                throw new InvalidArgumentException('Vous ne pouvez pas enchérir sur votre propre annonce.');
            }

            if (($auction['statut'] ?? '') === 'programmee' || $now < $auction['date_debut']) {
                throw new InvalidArgumentException('Cette enchère n’a pas encore démarré (ouverture prévue le ' . $auction['date_debut'] . ').');
            }
            if (($auction['statut'] ?? '') !== 'active' || $now >= $auction['date_fin']) {
                throw new InvalidArgumentException('Cette enchère est clôturée et n’accepte plus de nouvelles offres.');
            }

            $encId = (int)$auction['id_enchere'];
            $topStmt = $pdo->prepare(
                'SELECT id_acheteur, montant FROM encheres_offres
                 WHERE id_enchere = :id_enchere ORDER BY montant DESC, id_offre_enchere ASC LIMIT 1 FOR UPDATE'
            );
            $topStmt->execute([':id_enchere' => $encId]);
            $topBid = $topStmt->fetch(PDO::FETCH_ASSOC);

            $currentPrice = (float)$auction['prix_actuel'];
            $step = max(0.01, (float)$auction['pas_minimum']);
            $startPrice = (float)$auction['prix_depart'];

            if (!$topBid) {
                $minAllowed = max($startPrice, $currentPrice);
                if ($amount < $minAllowed) {
                    throw new InvalidArgumentException('Votre première offre doit être d’au moins ' . number_format($minAllowed, 2, ',', ' ') . ' DT.');
                }
            } else {
                $highestVal = (float)$topBid['montant'];
                $minAllowed = round($highestVal + $step, 2);
                if ($amount <= $highestVal || $amount < $minAllowed) {
                    throw new InvalidArgumentException('Votre enchère doit être au moins égale à ' . number_format($minAllowed, 2, ',', ' ') . ' DT (offre actuelle : ' . number_format($highestVal, 2, ',', ' ') . ' DT).');
                }
            }

            $bid = MarketplaceModel::AuctionBid(null, $encId, $productId, $bidderId, round($amount, 2), $now);
            $ins = $pdo->prepare(
                'INSERT INTO encheres_offres (id_enchere, id_produit, id_acheteur, montant, date_enchere)
                 VALUES (:id_enchere, :id_produit, :id_acheteur, :montant, :date_enchere)'
            );
            $ins->execute([
                ':id_enchere'   => $bid->getIdEnchere(),
                ':id_produit'   => $bid->getIdProduit(),
                ':id_acheteur'  => $bid->getIdAcheteur(),
                ':montant'      => $bid->getMontant(),
                ':date_enchere' => $bid->getDateEnchere(),
            ]);
            $bidId = (int)$pdo->lastInsertId();

            $upd = $pdo->prepare('UPDATE encheres SET prix_actuel = :prix_actuel, id_gagnant = :id_gagnant WHERE id_enchere = :id_enchere');
            $upd->execute([':prix_actuel' => $bid->getMontant(), ':id_gagnant' => $bidderId, ':id_enchere' => $encId]);

            $pdo->commit();

            $prodLink = '/marketplace/produit?id=' . $productId;
            $this->createNotification(
                $sellerId,
                'new_bid',
                'Nouvelle enchère reçue',
                "Une mise de " . number_format($amount, 2, ',', ' ') . " DT vient d'être placée sur « {$auction['nom_produit']} ».",
                $prodLink
            );

            if ($topBid && (int)$topBid['id_acheteur'] !== $bidderId) {
                $this->createNotification(
                    (int)$topBid['id_acheteur'],
                    'outbid',
                    'Vous avez été surenchéri',
                    "Votre offre sur « {$auction['nom_produit']} » a été dépassée (" . number_format($amount, 2, ',', ' ') . " DT).",
                    $prodLink
                );
            }

            return [
                'bid_id'       => $bidId,
                'amount'       => round($amount, 2),
                'min_next_bid' => round($amount + $step, 2),
            ];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::placeAuctionBid error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function auctionsForUser(int $userId, string $role): array
    {
        if ($userId <= 0) {
            return [];
        }

        $this->syncAuctionStatuses();

        try {
            $pdo = $this->pdo();
            $sql = "SELECT e.*, p.nom AS nom_produit, p.unite, p.stock, p.id_agriculteur, p.statut_annonce, p.image,
                           uv.nom AS vendeur_nom, ug.nom AS gagnant_nom,
                           (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = e.id_enchere) AS nb_offres,
                           (SELECT MAX(eo2.montant) FROM encheres_offres eo2 WHERE eo2.id_enchere = e.id_enchere AND eo2.id_acheteur = :uid_max) AS ma_meilleure_offre
                    FROM encheres e
                    INNER JOIN produits p ON p.id_produit = e.id_produit
                    LEFT JOIN utilisateurs uv ON uv.id_user = p.id_agriculteur
                    LEFT JOIN utilisateurs ug ON ug.id_user = e.id_gagnant";

            if (Auth::isAdmin($role)) {
                $stmt = $pdo->prepare($sql . ' ORDER BY e.date_fin DESC LIMIT 100');
                $stmt->execute([':uid_max' => $userId]);
            } else {
                $stmt = $pdo->prepare(
                    $sql . ' WHERE p.id_agriculteur = :uid_seller
                                OR e.id_gagnant = :uid_winner
                                OR EXISTS (SELECT 1 FROM encheres_offres eo3 WHERE eo3.id_enchere = e.id_enchere AND eo3.id_acheteur = :uid_bidder)
                             ORDER BY e.date_fin DESC LIMIT 100'
                );
                $stmt->execute([
                    ':uid_max'    => $userId,
                    ':uid_seller' => $userId,
                    ':uid_winner' => $userId,
                    ':uid_bidder' => $userId,
                ]);
            }

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::auctionsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    public function confirmAuctionOrder(int $auctionId, int $userId, string $role, array $deliveryData = []): int
    {
        if ($auctionId <= 0 || $userId <= 0) {
            throw new InvalidArgumentException('Paramètres invalides pour confirmer l’enchère.');
        }

        $this->syncAuctionStatuses();
        $pdo = $this->pdo();

        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare(
                "SELECT e.*, p.nom AS nom_produit, p.stock, p.unite, p.id_agriculteur
                 FROM encheres e
                 INNER JOIN produits p ON p.id_produit = e.id_produit
                 WHERE e.id_enchere = :id_enchere
                 FOR UPDATE"
            );
            $lock->execute([':id_enchere' => $auctionId]);
            $auc = $lock->fetch(PDO::FETCH_ASSOC);

            if (!$auc) {
                throw new InvalidArgumentException('Enchère introuvable.');
            }
            if (($auc['statut'] ?? '') !== 'terminee') {
                throw new InvalidArgumentException('La transaction ne peut être confirmée qu’après la clôture de l’enchère.');
            }
            $winnerId = (int)($auc['id_gagnant'] ?? 0);
            $sellerId = (int)($auc['id_agriculteur'] ?? 0);
            if ($winnerId <= 0) {
                throw new InvalidArgumentException('Aucun gagnant identifié pour cette enchère.');
            }
            if (!empty($auc['achat_confirme'])) {
                throw new InvalidArgumentException('L’achat issu de cette enchère a déjà été confirmé.');
            }
            if (!Auth::isAdmin($role) && $userId !== $sellerId && $userId !== $winnerId) {
                throw new RuntimeException('Action non autorisée pour cette enchère.');
            }

            $winner = (new MarketplaceController())->afficherParId($winnerId);
            $phone = trim((string)($deliveryData['telephone'] ?? ($winner['telephone'] ?? '+216 98 000 000')));
            $modeRetraitCandidate = (string)($deliveryData['mode_retrait'] ?? 'retrait_ferme');
            $modeRetrait = in_array($modeRetraitCandidate, ['retrait_ferme', 'livraison'], true)
                ? $modeRetraitCandidate
                : 'retrait_ferme';
            $adresse = trim((string)($deliveryData['adresse_livraison'] ?? ''));
            $qty = max(1.0, (float)($auc['stock'] ?: 1.0));
            $unitPrice = (float)$auc['prix_actuel'];
            $total = round($unitPrice * $qty, 2);
            $now = date('Y-m-d H:i:s');

            $insOrder = $pdo->prepare(
                "INSERT INTO commandes_produits (
                    id_produit, id_acheteur, id_vendeur, nom_produit, quantite, unite, prix_unitaire, prix_total,
                    telephone, message, mode_retrait, adresse_livraison, mode_paiement, source_transaction, id_reference_source, statut, date_creation
                 ) VALUES (
                    :id_produit, :id_acheteur, :id_vendeur, :nom_produit, :quantite, :unite, :prix_unitaire, :prix_total,
                    :telephone, :message, :mode_retrait, :adresse_livraison, 'paiement_livraison', 'enchere', :id_reference_source, 'confirmee', :date_creation
                 )"
            );
            $insOrder->execute([
                ':id_produit'          => (int)$auc['id_produit'],
                ':id_acheteur'         => $winnerId,
                ':id_vendeur'          => $sellerId,
                ':nom_produit'         => $auc['nom_produit'],
                ':quantite'            => $qty,
                ':unite'               => $auc['unite'] ?: 'lot',
                ':prix_unitaire'       => $unitPrice,
                ':prix_total'          => $total,
                ':telephone'           => $phone,
                ':message'             => 'Commande générée suite à l’adjudication de l’enchère #' . $auctionId,
                ':mode_retrait'        => $modeRetrait,
                ':adresse_livraison'   => $adresse !== '' ? $adresse : null,
                ':id_reference_source' => $auctionId,
                ':date_creation'       => $now,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $this->recordOrderHistory($pdo, $orderId, 'confirmee', 'Adjudication confirmée (paiement à la livraison)', $userId);

            $pdo->prepare('UPDATE encheres SET achat_confirme = 1 WHERE id_enchere = :id_enchere')
                ->execute([':id_enchere' => $auctionId]);
            $pdo->prepare("UPDATE produits SET disponibilite = 'reserve', statut_annonce = 'reservee' WHERE id_produit = :id_produit")
                ->execute([':id_produit' => (int)$auc['id_produit']]);

            $pdo->commit();

            $this->createNotification(
                $winnerId,
                'order_confirmed',
                'Commande d’enchère confirmée',
                "La commande #{$orderId} pour « {$auc['nom_produit']} » est confirmée (Paiement à la livraison).",
                '/marketplace'
            );
            $this->createNotification(
                $sellerId,
                'order_confirmed',
                'Vente d’enchère confirmée',
                "La commande #{$orderId} suite à votre enchère sur « {$auc['nom_produit']} » a été enregistrée.",
                '/marketplace'
            );

            return $orderId;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::confirmAuctionOrder error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function cancelAuction(int $auctionId, int $userId, string $role): bool
    {
        if ($auctionId <= 0) {
            return false;
        }

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare(
                "SELECT e.id_enchere, p.id_agriculteur,
                        (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = e.id_enchere) AS nb_offres
                 FROM encheres e
                 INNER JOIN produits p ON p.id_produit = e.id_produit
                 WHERE e.id_enchere = :id_enchere LIMIT 1"
            );
            $stmt->execute([':id_enchere' => $auctionId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || (!Auth::isAdmin($role) && (int)$row['id_agriculteur'] !== $userId)) {
                return false;
            }
            if ((int)$row['nb_offres'] > 0 && !Auth::isAdmin($role)) {
                throw new InvalidArgumentException('Impossible d’annuler une enchère qui comporte déjà des offres.');
            }

            $upd = $pdo->prepare("UPDATE encheres SET statut = 'annulee' WHERE id_enchere = :id_enchere");
            $upd->execute([':id_enchere' => $auctionId]);
            return $upd->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::cancelAuction error: ' . $e->getMessage());
            throw $e;
        }
    }

    // ---- Negotiations & Offers CRUD ----

    public function negotiationStatuses(): array
    {
        return [
            'en_attente' => ['label' => 'En attente', 'badge' => 'badge-reserve', 'icon' => '🟡'],
            'acceptee'   => ['label' => 'Acceptée', 'badge' => 'badge-dispo', 'icon' => '✅'],
            'refusee'    => ['label' => 'Refusée', 'badge' => 'badge-vendu', 'icon' => '✕'],
            'annulee'    => ['label' => 'Annulée', 'badge' => 'badge-vendu', 'icon' => '⚪'],
            'expiree'    => ['label' => 'Expirée', 'badge' => 'badge-vendu', 'icon' => '⌛'],
        ];
    }

    public function submitNegotiation(int $productId, int $buyerId, float $proposedPrice, float $quantity, string $message = ''): int
    {
        if ($buyerId <= 0) {
            throw new InvalidArgumentException('Vous devez être connecté pour soumettre une offre.');
        }
        if ($productId <= 0) {
            throw new InvalidArgumentException('Annonce introuvable.');
        }
        if ($proposedPrice <= 0) {
            throw new InvalidArgumentException('Le prix proposé doit être supérieur à 0 DT.');
        }
        if ($quantity <= 0) {
            throw new InvalidArgumentException('La quantité proposée doit être supérieure à 0.');
        }

        $cleanMsg = trim($message);
        if (strlen($cleanMsg) > 1000) {
            throw new InvalidArgumentException('Le message ne doit pas dépasser 1000 caractères.');
        }

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare(
                "SELECT id_produit, nom, prix, stock, id_agriculteur, statut, statut_annonce, disponibilite, mode_vente
                 FROM produits WHERE id_produit = :id_produit LIMIT 1"
            );
            $stmt->execute([':id_produit' => $productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product || ($product['statut'] ?? '') !== 'valide' || ($product['statut_annonce'] ?? 'publiee') !== 'publiee') {
                throw new InvalidArgumentException('Cette annonce n’est pas disponible pour une négociation.');
            }
            if (($product['mode_vente'] ?? '') === 'enchere') {
                throw new InvalidArgumentException('Ce lot est vendu aux enchères : veuillez placer une enchère.');
            }

            $sellerId = (int)$product['id_agriculteur'];
            if ($sellerId === $buyerId) {
                throw new InvalidArgumentException('Vous ne pouvez pas soumettre une offre sur votre propre annonce.');
            }
            if ((float)$product['stock'] > 0 && $quantity > (float)$product['stock']) {
                throw new InvalidArgumentException('La quantité demandée dépasse le stock disponible.');
            }

            $offer = MarketplaceModel::Negotiation(
                null,
                $productId,
                $buyerId,
                $sellerId,
                round($proposedPrice, 2),
                round($quantity, 2),
                $cleanMsg !== '' ? $cleanMsg : null,
                'en_attente',
                null,
                date('Y-m-d H:i:s')
            );

            $ins = $pdo->prepare(
                "INSERT INTO marketplace_negociations (id_produit, id_acheteur, id_vendeur, prix_propose, quantite, message, statut, date_creation)
                 VALUES (:id_produit, :id_acheteur, :id_vendeur, :prix_propose, :quantite, :message, 'en_attente', :date_creation)"
            );
            $ins->execute([
                ':id_produit'    => $offer->getIdProduit(),
                ':id_acheteur'   => $offer->getIdAcheteur(),
                ':id_vendeur'    => $offer->getIdVendeur(),
                ':prix_propose'  => $offer->getPrixPropose(),
                ':quantite'      => $offer->getQuantite(),
                ':message'       => $offer->getMessage(),
                ':date_creation' => $offer->getDateCreation(),
            ]);
            $offerId = (int)$pdo->lastInsertId();

            $this->createNotification(
                $sellerId,
                'new_offer',
                'Nouvelle offre reçue',
                "Un acheteur propose " . number_format($proposedPrice, 2, ',', ' ') . " DT/u pour « {$product['nom']} » (qté : {$quantity}).",
                '/marketplace'
            );

            return $offerId;
        } catch (PDOException $e) {
            error_log('MarketplaceController::submitNegotiation error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function acceptNegotiation(int $offerId, int $sellerId, string $role, array $orderMeta = []): array
    {
        if ($offerId <= 0 || $sellerId <= 0) {
            throw new InvalidArgumentException('Offre introuvable.');
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();

        try {
            $lock = $pdo->prepare(
                "SELECT mn.*, p.nom AS nom_produit, p.unite, p.stock, p.statut_annonce, p.disponibilite
                 FROM marketplace_negociations mn
                 INNER JOIN produits p ON p.id_produit = mn.id_produit
                 WHERE mn.id_negociation = :id_negociation
                 FOR UPDATE"
            );
            $lock->execute([':id_negociation' => $offerId]);
            $offer = $lock->fetch(PDO::FETCH_ASSOC);

            if (!$offer) {
                throw new InvalidArgumentException('Offre introuvable.');
            }
            if (!Auth::isAdmin($role) && (int)$offer['id_vendeur'] !== $sellerId) {
                throw new RuntimeException('Action non autorisée sur cette offre.');
            }
            if (($offer['statut'] ?? '') !== 'en_attente') {
                throw new InvalidArgumentException('Seule une offre en attente peut être acceptée.');
            }

            $productId = (int)$offer['id_produit'];
            if (in_array($offer['statut_annonce'] ?? 'publiee', ['reservee', 'vendue', 'archivee', 'brouillon'], true)) {
                throw new InvalidArgumentException('Ce produit n’est plus disponible (déjà réservé, vendu ou archivé).');
            }

            $conflictCheck = $pdo->prepare(
                "SELECT COUNT(*) FROM marketplace_negociations
                 WHERE id_produit = :id_produit AND statut = 'acceptee' AND id_negociation != :id_negociation FOR UPDATE"
            );
            $conflictCheck->execute([':id_produit' => $productId, ':id_negociation' => $offerId]);
            if ((int)$conflictCheck->fetchColumn() > 0) {
                throw new InvalidArgumentException('Une autre offre a déjà été acceptée pour cette annonce.');
            }

            $now = date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE marketplace_negociations SET statut = 'acceptee', date_reponse = :date_reponse WHERE id_negociation = :id_negociation")
                ->execute([':date_reponse' => $now, ':id_negociation' => $offerId]);

            $competingStmt = $pdo->prepare(
                "SELECT id_negociation, id_acheteur FROM marketplace_negociations
                 WHERE id_produit = :id_produit AND id_negociation != :id_negociation AND statut = 'en_attente' FOR UPDATE"
            );
            $competingStmt->execute([':id_produit' => $productId, ':id_negociation' => $offerId]);
            $competing = $competingStmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($competing)) {
                $pdo->prepare(
                    "UPDATE marketplace_negociations SET statut = 'expiree', date_reponse = :date_reponse
                     WHERE id_produit = :id_produit AND id_negociation != :id_negociation AND statut = 'en_attente'"
                )->execute([':date_reponse' => $now, ':id_produit' => $productId, ':id_negociation' => $offerId]);
            }

            $remainingStock = max(0.0, (float)$offer['stock'] - (float)$offer['quantite']);
            if ($remainingStock <= 0.001) {
                $pdo->prepare("UPDATE produits SET disponibilite = 'reserve', statut_annonce = 'reservee' WHERE id_produit = :id_produit")
                    ->execute([':id_produit' => $productId]);
            } else {
                $pdo->prepare("UPDATE produits SET stock = :stock, disponibilite = 'reserve', statut_annonce = 'reservee' WHERE id_produit = :id_produit")
                    ->execute([':stock' => $remainingStock, ':id_produit' => $productId]);
            }

            $buyer = (new MarketplaceController())->afficherParId((int)$offer['id_acheteur']);
            $buyerPhone = trim((string)($orderMeta['telephone'] ?? ($buyer['telephone'] ?? '+216 98 000 000')));
            $agreedPrice = (float)$offer['prix_propose'];
            $qty = (float)$offer['quantite'];
            $total = round($agreedPrice * $qty, 2);

            $insOrder = $pdo->prepare(
                "INSERT INTO commandes_produits (
                    id_produit, id_acheteur, id_vendeur, nom_produit, quantite, unite, prix_unitaire, prix_total,
                    telephone, message, mode_retrait, mode_paiement, source_transaction, id_reference_source, statut, date_creation
                 ) VALUES (
                    :id_produit, :id_acheteur, :id_vendeur, :nom_produit, :quantite, :unite, :prix_unitaire, :prix_total,
                    :telephone, :message, 'retrait_ferme', 'paiement_livraison', 'negociation', :id_reference_source, 'confirmee', :date_creation
                 )"
            );
            $insOrder->execute([
                ':id_produit'          => $productId,
                ':id_acheteur'         => (int)$offer['id_acheteur'],
                ':id_vendeur'          => (int)$offer['id_vendeur'],
                ':nom_produit'         => $offer['nom_produit'],
                ':quantite'            => $qty,
                ':unite'               => $offer['unite'] ?: 'kg',
                ':prix_unitaire'       => $agreedPrice,
                ':prix_total'          => $total,
                ':telephone'           => $buyerPhone,
                ':message'             => 'Offre #' . $offerId . ' acceptée par le vendeur : ' . ($offer['message'] ?? ''),
                ':id_reference_source' => $offerId,
                ':date_creation'       => $now,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $this->recordOrderHistory($pdo, $orderId, 'confirmee', 'Commande créée après acceptation de l’offre négociée #' . $offerId, $sellerId);
            $pdo->commit();

            $this->createNotification(
                (int)$offer['id_acheteur'],
                'offer_accepted',
                'Offre acceptée !',
                "Votre offre de " . number_format($agreedPrice, 2, ',', ' ') . " DT/u sur « {$offer['nom_produit']} » a été acceptée. Commande #{$orderId} prête.",
                '/marketplace'
            );

            foreach ($competing as $c) {
                $this->createNotification(
                    (int)$c['id_acheteur'],
                    'offer_rejected',
                    'Offre non retenue',
                    "L'annonce « {$offer['nom_produit']} » a été réservée suite à une autre négociation.",
                    '/marketplace/produit?id=' . $productId
                );
            }

            return ['offer_id' => $offerId, 'order_id' => $orderId];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('MarketplaceController::acceptNegotiation error: ' . $e->getMessage());
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function rejectNegotiation(int $offerId, int $sellerId, string $role): bool
    {
        if ($offerId <= 0 || $sellerId <= 0) {
            return false;
        }

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare(
                "SELECT mn.*, p.nom AS nom_produit
                 FROM marketplace_negociations mn
                 INNER JOIN produits p ON p.id_produit = mn.id_produit
                 WHERE mn.id_negociation = :id_negociation LIMIT 1"
            );
            $stmt->execute([':id_negociation' => $offerId]);
            $offer = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$offer || (!Auth::isAdmin($role) && (int)$offer['id_vendeur'] !== $sellerId) || ($offer['statut'] ?? '') !== 'en_attente') {
                return false;
            }

            $upd = $pdo->prepare(
                "UPDATE marketplace_negociations SET statut = 'refusee', date_reponse = :date_reponse
                 WHERE id_negociation = :id_negociation AND statut = 'en_attente'"
            );
            $upd->execute([':date_reponse' => date('Y-m-d H:i:s'), ':id_negociation' => $offerId]);
            $ok = $upd->rowCount() > 0;

            if ($ok) {
                $this->createNotification(
                    (int)$offer['id_acheteur'],
                    'offer_rejected',
                    'Offre refusée',
                    "Votre proposition sur « {$offer['nom_produit']} » n’a pas été retenue par le vendeur.",
                    '/marketplace/produit?id=' . (int)$offer['id_produit']
                );
            }

            return $ok;
        } catch (PDOException $e) {
            error_log('MarketplaceController::rejectNegotiation error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function cancelNegotiation(int $offerId, int $buyerId): bool
    {
        if ($offerId <= 0 || $buyerId <= 0) {
            return false;
        }

        try {
            $upd = $this->pdo()->prepare(
                "UPDATE marketplace_negociations SET statut = 'annulee', date_reponse = :date_reponse
                 WHERE id_negociation = :id_negociation AND id_acheteur = :id_acheteur AND statut = 'en_attente'"
            );
            $upd->execute([
                ':date_reponse'   => date('Y-m-d H:i:s'),
                ':id_negociation' => $offerId,
                ':id_acheteur'    => $buyerId,
            ]);
            return $upd->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::cancelNegotiation error: ' . $e->getMessage());
            return false;
        }
    }

    public function negotiationsForUser(int $userId, string $role): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $pdo = $this->pdo();
            $sql = "SELECT mn.*, p.nom AS nom_produit, p.prix AS prix_annonce, p.unite, p.image,
                           ua.nom AS acheteur_nom, ua.telephone AS acheteur_tel, ua.gouvernorat AS acheteur_gouvernorat, ua.photo AS acheteur_photo,
                           uv.nom AS vendeur_nom, uv.telephone AS vendeur_tel
                    FROM marketplace_negociations mn
                    INNER JOIN produits p ON p.id_produit = mn.id_produit
                    LEFT JOIN utilisateurs ua ON ua.id_user = mn.id_acheteur
                    LEFT JOIN utilisateurs uv ON uv.id_user = mn.id_vendeur";
            if (Auth::isAdmin($role)) {
                $stmt = $pdo->prepare($sql . ' ORDER BY mn.id_negociation DESC LIMIT 100');
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare($sql . ' WHERE mn.id_acheteur = :id_acheteur OR mn.id_vendeur = :id_vendeur ORDER BY mn.id_negociation DESC LIMIT 100');
                $stmt->execute([':id_acheteur' => $userId, ':id_vendeur' => $userId]);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::negotiationsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    public function negotiationsForProductByBuyer(int $productId, int $buyerId): array
    {
        if ($productId <= 0 || $buyerId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT * FROM marketplace_negociations
                 WHERE id_produit = :id_produit AND id_acheteur = :id_acheteur
                 ORDER BY id_negociation DESC'
            );
            $stmt->execute([':id_produit' => $productId, ':id_acheteur' => $buyerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::negotiationsForProductByBuyer error: ' . $e->getMessage());
            return [];
        }
    }

    // ---- Comments & Reviews CRUD ----

    public function commentsForProduct(int $idProduit): array
    {
        if ($idProduit <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                "SELECT c.id_commentaire, c.id_produit, c.id_user, c.contenu, c.note, c.date_creation,
                        COALESCE(u.nom, 'Utilisateur') AS auteur, COALESCE(r.nom_role, 'acheteur') AS role_auteur, u.photo AS photo_auteur
                 FROM commentaires_produits c
                 LEFT JOIN utilisateurs u ON u.id_user = c.id_user
                 LEFT JOIN roles r ON r.id_role = u.id_role
                 WHERE c.id_produit = :id_produit
                 ORDER BY c.id_commentaire DESC
                 LIMIT 100"
            );
            $stmt->execute([':id_produit' => $idProduit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::commentsForProduct error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function allCommentsGrouped(): array
    {
        try {
            $stmt = $this->pdo()->prepare(
                "SELECT c.id_commentaire, c.id_produit, c.id_user, c.contenu, c.note, c.date_creation,
                        COALESCE(u.nom, 'Utilisateur') AS auteur, COALESCE(r.nom_role, 'acheteur') AS role_auteur, u.photo AS photo_auteur
                 FROM commentaires_produits c
                 LEFT JOIN utilisateurs u ON u.id_user = c.id_user
                 LEFT JOIN roles r ON r.id_role = u.id_role
                 ORDER BY c.id_commentaire DESC"
            );
            $stmt->execute();
            $grouped = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $grouped[(int)$row['id_produit']][] = $row;
            }
            return $grouped;
        } catch (PDOException $e) {
            error_log('MarketplaceController::allCommentsGrouped error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function commentCounts(): array
    {
        try {
            $stmt = $this->pdo()->prepare(
                'SELECT id_produit, COUNT(*) AS total FROM commentaires_produits GROUP BY id_produit'
            );
            $stmt->execute();
            $counts = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $counts[(int)$row['id_produit']] = (int)$row['total'];
            }
            return $counts;
        } catch (PDOException $e) {
            error_log('MarketplaceController::commentCounts error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function createComment(array $data): int
    {
        $idProduit = (int)($data['id_produit'] ?? 0);
        $idUser = (int)($data['id_user'] ?? 0);
        $contenu = trim((string)($data['contenu'] ?? ''));
        $note = isset($data['note']) && $data['note'] !== '' ? max(1, min(5, (int)$data['note'])) : null;

        if ($idProduit <= 0 || !(new MarketplaceController())->afficherParId($idProduit)) {
            throw new InvalidArgumentException('Identifiant de produit invalide.');
        }
        if ($idUser <= 0) {
            throw new InvalidArgumentException('Vous devez être connecté pour publier un commentaire.');
        }
        if (strlen($contenu) < 2) {
            throw new InvalidArgumentException('Le commentaire doit comporter au moins 2 caractères.');
        }
        if (strlen($contenu) > 1000) {
            throw new InvalidArgumentException('Le commentaire ne doit pas dépasser 1000 caractères.');
        }

        $comment = MarketplaceModel::Comment(null, $idProduit, $idUser, $contenu, $note, date('Y-m-d H:i:s'));

        try {
            $pdo = $this->pdo();
            $stmt = $pdo->prepare(
                'INSERT INTO commentaires_produits (id_produit, id_user, contenu, note, date_creation)
                 VALUES (:id_produit, :id_user, :contenu, :note, :date_creation)'
            );
            $stmt->execute([
                ':id_produit'    => $comment->getIdProduit(),
                ':id_user'       => $comment->getIdUser(),
                ':contenu'       => $comment->getContenu(),
                ':note'          => $comment->getNote(),
                ':date_creation' => $comment->getDateCreation(),
            ]);
            return (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('MarketplaceController::createComment error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function deleteCommentById(int $idCommentaire, int $idUser, string $role): bool
    {
        if ($idCommentaire <= 0) {
            return false;
        }

        try {
            $pdo = $this->pdo();
            if (Auth::isAdmin($role)) {
                $stmt = $pdo->prepare('DELETE FROM commentaires_produits WHERE id_commentaire = :id_commentaire');
                $stmt->execute([':id_commentaire' => $idCommentaire]);
            } else {
                $stmt = $pdo->prepare('DELETE FROM commentaires_produits WHERE id_commentaire = :id_commentaire AND id_user = :id_user');
                $stmt->execute([':id_commentaire' => $idCommentaire, ':id_user' => $idUser]);
            }
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::deleteCommentById error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function reviewsForSeller(int $sellerId): array
    {
        if ($sellerId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                "SELECT av.id_avis, av.id_vendeur, av.id_acheteur, av.id_commande, av.note, av.commentaire, av.date_creation,
                        u.nom AS acheteur_nom, u.photo AS acheteur_photo, c.nom_produit
                 FROM avis_vendeurs av
                 INNER JOIN utilisateurs u ON u.id_user = av.id_acheteur
                 LEFT JOIN commandes_produits c ON c.id_commande = av.id_commande
                 WHERE av.id_vendeur = :id_vendeur
                 ORDER BY av.id_avis DESC
                 LIMIT 50"
            );
            $stmt->execute([':id_vendeur' => $sellerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::reviewsForSeller error: ' . $e->getMessage());
            return [];
        }
    }

    public function eligibleOrdersForReview(int $buyerId, ?int $sellerId = null): array
    {
        if ($buyerId <= 0) {
            return [];
        }

        try {
            $sql = "SELECT c.id_commande, c.id_produit, c.id_vendeur, c.nom_produit, c.quantite, c.unite, c.prix_total, c.date_creation,
                           u.nom AS vendeur_nom
                    FROM commandes_produits c
                    INNER JOIN utilisateurs u ON u.id_user = c.id_vendeur
                    LEFT JOIN avis_vendeurs av ON av.id_commande = c.id_commande
                    WHERE c.id_acheteur = :id_acheteur
                      AND c.id_vendeur != :id_vendeur_excl
                      AND c.statut = 'livree'
                      AND av.id_avis IS NULL";
            $params = [':id_acheteur' => $buyerId, ':id_vendeur_excl' => $buyerId];
            if ($sellerId !== null && $sellerId > 0) {
                $sql .= ' AND c.id_vendeur = :id_vendeur';
                $params[':id_vendeur'] = $sellerId;
            }
            $sql .= ' ORDER BY c.id_commande DESC';
            $stmt = $this->pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::eligibleOrdersForReview error: ' . $e->getMessage());
            return [];
        }
    }

    public function createReview(int $buyerId, int $orderId, int $rating, string $comment): int
    {
        if ($buyerId <= 0) {
            throw new InvalidArgumentException('Vous devez être connecté pour publier un avis.');
        }
        if ($orderId <= 0) {
            throw new InvalidArgumentException('Commande invalide.');
        }
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('La note doit être comprise entre 1 et 5 étoiles.');
        }

        $cleanComment = trim($comment);
        if (strlen($cleanComment) > 1000) {
            throw new InvalidArgumentException('Le commentaire ne doit pas dépasser 1000 caractères.');
        }

        try {
            $pdo = $this->pdo();
            $orderStmt = $pdo->prepare(
                'SELECT id_commande, id_acheteur, id_vendeur, statut FROM commandes_produits WHERE id_commande = :id_commande LIMIT 1'
            );
            $orderStmt->execute([':id_commande' => $orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new InvalidArgumentException('Transaction introuvable.');
            }
            if ((int)$order['id_acheteur'] !== $buyerId) {
                throw new RuntimeException('Seul l’acheteur concerné peut évaluer cette transaction.');
            }
            if ((int)$order['id_vendeur'] === $buyerId) {
                throw new InvalidArgumentException('Vous ne pouvez pas vous évaluer vous-même.');
            }
            if (($order['statut'] ?? '') !== 'livree') {
                throw new InvalidArgumentException('Seules les commandes livrées / finalisées peuvent faire l’objet d’un avis.');
            }

            $dupStmt = $pdo->prepare('SELECT id_avis FROM avis_vendeurs WHERE id_commande = :id_commande LIMIT 1');
            $dupStmt->execute([':id_commande' => $orderId]);
            if ($dupStmt->fetchColumn()) {
                throw new InvalidArgumentException('Un avis a déjà été déposé pour cette transaction.');
            }

            $review = MarketplaceModel::SellerReview(null, (int)$order['id_vendeur'], $buyerId, $orderId, $rating, $cleanComment, date('Y-m-d H:i:s'));
            $ins = $pdo->prepare(
                'INSERT INTO avis_vendeurs (id_vendeur, id_acheteur, id_commande, note, commentaire, date_creation)
                 VALUES (:id_vendeur, :id_acheteur, :id_commande, :note, :commentaire, :date_creation)'
            );
            $ins->execute([
                ':id_vendeur'    => $review->getIdVendeur(),
                ':id_acheteur'   => $review->getIdAcheteur(),
                ':id_commande'   => $review->getIdCommande(),
                ':note'          => $review->getNote(),
                ':commentaire'   => $review->getCommentaire(),
                ':date_creation' => $review->getDateCreation(),
            ]);

            return (int)$pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('MarketplaceController::createReview error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function allSellerReviews(int $limit = 60): array
    {
        try {
            $stmt = $this->pdo()->prepare(
                "SELECT av.*, ua.nom AS acheteur_nom, uv.nom AS vendeur_nom, c.nom_produit
                 FROM avis_vendeurs av
                 LEFT JOIN utilisateurs ua ON ua.id_user = av.id_acheteur
                 LEFT JOIN utilisateurs uv ON uv.id_user = av.id_vendeur
                 LEFT JOIN commandes_produits c ON c.id_commande = av.id_commande
                 ORDER BY av.id_avis DESC
                 LIMIT :limit_rows"
            );
            $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::allSellerReviews error: ' . $e->getMessage());
            return [];
        }
    }

    public function deleteSellerReview(int $reviewId): bool
    {
        if ($reviewId <= 0) {
            return false;
        }

        try {
            $stmt = $this->pdo()->prepare('DELETE FROM avis_vendeurs WHERE id_avis = :id_avis');
            $stmt->execute([':id_avis' => $reviewId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log('MarketplaceController::deleteSellerReview error: ' . $e->getMessage());
            return false;
        }
    }

    public function allProductComments(int $limit = 60): array
    {
        try {
            $stmt = $this->pdo()->prepare(
                "SELECT cp.*, u.nom AS auteur, p.nom AS nom_produit
                 FROM commentaires_produits cp
                 LEFT JOIN utilisateurs u ON u.id_user = cp.id_user
                 LEFT JOIN produits p ON p.id_produit = cp.id_produit
                 ORDER BY cp.id_commentaire DESC
                 LIMIT :limit_rows"
            );
            $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::allProductComments error: ' . $e->getMessage());
            return [];
        }
    }

    // ---- Favorites CRUD ----

    public function toggleFavoriteByUser(int $userId, int $productId): bool
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Vous devez être connecté pour gérer vos favoris.');
        }
        if ($productId <= 0 || !(new MarketplaceController())->afficherParId($productId)) {
            throw new InvalidArgumentException('Annonce introuvable.');
        }

        try {
            $pdo = $this->pdo();
            $check = $pdo->prepare('SELECT id_favori FROM favoris_produits WHERE id_user = :id_user AND id_produit = :id_produit');
            $check->execute([':id_user' => $userId, ':id_produit' => $productId]);
            if ($check->fetchColumn()) {
                $pdo->prepare('DELETE FROM favoris_produits WHERE id_user = :id_user AND id_produit = :id_produit')
                    ->execute([':id_user' => $userId, ':id_produit' => $productId]);
                return false;
            }

            $fav = MarketplaceModel::Favorite(null, $userId, $productId, date('Y-m-d H:i:s'));
            $pdo->prepare('INSERT INTO favoris_produits (id_user, id_produit, date_ajout) VALUES (:id_user, :id_produit, :date_ajout)')
                ->execute([
                    ':id_user'    => $fav->getIdUser(),
                    ':id_produit' => $fav->getIdProduit(),
                    ':date_ajout' => $fav->getDateAjout(),
                ]);
            return true;
        } catch (PDOException $e) {
            error_log('MarketplaceController::toggleFavoriteByUser error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function favoriteIdsForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT id_produit FROM favoris_produits WHERE id_user = :id_user ORDER BY date_ajout DESC'
            );
            $stmt->execute([':id_user' => $userId]);
            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (PDOException $e) {
            error_log('MarketplaceController::favoriteIdsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    public function favoriteProductsForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        try {
            $sql = "SELECT p.id_produit, p.nom, p.id_categorie, p.id_sous_categorie,
                           p.categorie, p.famille_categorie, p.sous_categorie, p.type_personnalise,
                           p.description, p.attributs_json, p.prix, p.mode_vente, p.stock, p.quantite_min, p.unite,
                           p.image, p.telephone, p.localisation, p.gouvernorat, p.delegation,
                           p.livraison_disponible, p.retrait_sur_place, p.modalites_livraison, p.vues, p.est_en_vedette,
                           p.date_publication, p.statut, p.disponibilite, p.statut_annonce, p.etat_produit,
                           p.id_agriculteur,
                           COALESCE(u.nom, 'Agriculteur Partenaire') AS vendeur,
                           COALESCE(r.nom_role, 'agriculteur') AS role_vendeur,
                           u.photo AS photo_vendeur,
                           COALESCE(u.est_verifie, 0) AS est_verifie_vendeur,
                           COALESCE(sr.avg_rating, 0) AS note_vendeur,
                           COALESCE(sr.nb_avis, 0) AS nb_avis_vendeur,
                           enc.id_enchere, enc.prix_depart AS enchere_prix_depart, enc.pas_minimum AS enchere_pas_minimum,
                           enc.prix_actuel AS enchere_prix_actuel, enc.date_debut AS enchere_date_debut,
                           enc.date_fin AS enchere_date_fin, enc.statut AS enchere_statut, enc.id_gagnant AS enchere_id_gagnant,
                           enc.achat_confirme AS enchere_achat_confirme,
                           (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = enc.id_enchere) AS enchere_nb_offres
                    FROM produits AS p
                    INNER JOIN favoris_produits fp ON fp.id_produit = p.id_produit
                    LEFT JOIN utilisateurs AS u ON u.id_user = p.id_agriculteur
                    LEFT JOIN roles AS r ON r.id_role = u.id_role
                    LEFT JOIN encheres AS enc ON enc.id_produit = p.id_produit
                    LEFT JOIN (
                        SELECT id_vendeur, ROUND(AVG(note), 1) AS avg_rating, COUNT(*) AS nb_avis
                        FROM avis_vendeurs GROUP BY id_vendeur
                    ) AS sr ON sr.id_vendeur = p.id_agriculteur
                    WHERE fp.id_user = :id_user
                      AND p.statut = 'valide'
                      AND COALESCE(p.statut_annonce, 'publiee') NOT IN ('archivee', 'brouillon')
                    ORDER BY fp.date_ajout DESC";
            $stmt = $this->pdo()->prepare($sql);
            $stmt->execute([':id_user' => $userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $pc = new MarketplaceController();
            return array_map(static function (array $r) use ($pc): array {
                $r['attributs'] = !empty($r['attributs_json']) ? (json_decode((string)$r['attributs_json'], true) ?: []) : [];
                $r['Produit'] = $r['nom'];
                $r['Catégorie'] = $r['categorie'];
                $r['Description'] = $r['description'];
                $r['Prix (DT)'] = $r['prix'];
                $r['Stock'] = $r['stock'];
                $r['Unité'] = $r['unite'];
                $r['Image'] = $r['image'];
                $r['Telephone'] = $r['telephone'];
                $r['Localisation'] = $r['localisation'];
                $r['Date_Publication'] = $r['date_publication'];
                $r['Statut'] = $r['statut'];
                $r['Disponibilite'] = $r['disponibilite'];
                $r['Vendeur'] = $r['vendeur'];
                $r['Role_Vendeur'] = $r['role_vendeur'];
                $r['Photo_Vendeur'] = $r['photo_vendeur'];
                return $r;
            }, $rows);
        } catch (PDOException $e) {
            error_log('MarketplaceController::favoriteProductsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    public function isFavoriteProduct(int $userId, int $productId): bool
    {
        if ($userId <= 0 || $productId <= 0) {
            return false;
        }

        try {
            $stmt = $this->pdo()->prepare(
                'SELECT 1 FROM favoris_produits WHERE id_user = :id_user AND id_produit = :id_produit LIMIT 1'
            );
            $stmt->execute([':id_user' => $userId, ':id_produit' => $productId]);
            return (bool)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('MarketplaceController::isFavoriteProduct error: ' . $e->getMessage());
            return false;
        }
    }

    // ---- Smart Price Assistant ----

    public function estimatePrice(array $input): array
    {
        $categorie = trim((string)($input['categorie'] ?? ''));
        $nom = trim((string)($input['nom'] ?? ''));
        $gouvernorat = trim((string)($input['gouvernorat'] ?? $input['localisation'] ?? ''));
        $quantite = max(0.0, (float)($input['quantite'] ?? 0));
        $qualite = trim((string)($input['qualite'] ?? ''));
        $etat = trim((string)($input['etat'] ?? ''));
        $unite = trim((string)($input['unite'] ?? 'kg'));

        try {
            $pdo = $this->pdo();
            $sql = "SELECT id_produit, nom, categorie, prix, unite, gouvernorat, localisation, etat_produit
                    FROM produits
                    WHERE statut = 'valide'
                      AND COALESCE(statut_annonce, 'publiee') NOT IN ('archivee', 'brouillon')
                      AND prix > 0";
            $params = [];

            if ($categorie !== '') {
                $sql .= ' AND categorie = :categorie';
                $params[':categorie'] = $categorie;
            }

            $stmt = $pdo->prepare($sql . ' ORDER BY date_publication DESC LIMIT 80');
            $stmt->execute($params);
            $allMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('MarketplaceController::estimatePrice error: ' . $e->getMessage());
            $allMatches = [];
        }

        $tokens = array_values(array_filter(
            preg_split('/[\s,\-\/]+/', mb_strtolower($nom, 'UTF-8')) ?: [],
            static fn(string $t): bool => mb_strlen($t, 'UTF-8') >= 3
        ));

        $unitMatches = array_values(array_filter(
            $allMatches,
            static fn(array $r): bool => $unite === '' || strcasecmp((string)($r['unite'] ?? ''), $unite) === 0
        ));

        $comparable = !empty($unitMatches) ? $unitMatches : $allMatches;

        if (!empty($tokens) && !empty($comparable)) {
            $keywordMatches = array_values(array_filter($comparable, static function (array $r) use ($tokens): bool {
                $haystack = mb_strtolower((string)($r['nom'] ?? ''), 'UTF-8');
                foreach ($tokens as $tok) {
                    if (str_contains($haystack, $tok)) {
                        return true;
                    }
                }
                return false;
            }));
            if (count($keywordMatches) >= 2) {
                $comparable = $keywordMatches;
            }
        }

        $regionalCount = 0;
        if ($gouvernorat !== '' && !empty($comparable)) {
            foreach ($comparable as $row) {
                $rGov = (string)($row['gouvernorat'] ?: $row['localisation'] ?? '');
                if (strcasecmp($rGov, $gouvernorat) === 0) {
                    $regionalCount++;
                }
            }
        }

        $sampleCount = count($comparable);
        if ($sampleCount === 0) {
            return [
                'has_data'        => false,
                'is_limited_data' => true,
                'sample_count'    => 0,
                'regional_count'  => 0,
                'min_price'       => null,
                'max_price'       => null,
                'suggested_price' => null,
                'unit'            => $unite ?: 'unité',
                'explanation'     => 'Aucune annonce comparable active dans cette catégorie/unité sur ECOAGRI pour le moment. Cet estimateur ne génère pas de statistiques de marché fictives : définissez votre prix selon vos coûts de production locaux.',
            ];
        }

        $prices = array_map(static fn(array $r): float => (float)$r['prix'], $comparable);
        sort($prices);

        $minPrice = min($prices);
        $maxPrice = max($prices);
        $mid = (int)floor($sampleCount / 2);
        $median = ($sampleCount % 2 === 0)
            ? ($prices[$mid - 1] + $prices[$mid]) / 2
            : $prices[$mid];

        $factor = 1.0;
        $notes = [];
        if (stripos($qualite, 'Extra') !== false || stripos($qualite, 'Premium') !== false || strcasecmp($etat, 'Neuf') === 0 || strcasecmp($etat, 'Excellent') === 0) {
            $factor += 0.08;
            $notes[] = 'majoration +8% (qualité/état supérieur)';
        } elseif (strcasecmp($etat, 'Occasion') === 0 || stripos($qualite, 'Standard') !== false) {
            $factor -= 0.07;
            $notes[] = 'ajustement -7% (état occasion/standard)';
        }

        if ($quantite >= 200) {
            $factor -= 0.04;
            $notes[] = 'remise volume -4% (grand lot)';
        }

        $suggested = round($median * $factor, 2);
        $rangeLow = round($minPrice * ($sampleCount === 1 ? 0.90 : 1.0), 2);
        $rangeHigh = round($maxPrice * ($sampleCount === 1 ? 1.10 : 1.0), 2);
        $isLimited = $sampleCount < 3;

        $explanation = "Estimation indicative calculée à partir de {$sampleCount} annonce(s) ECOAGRI dans « "
            . ($categorie ?: 'la marketplace') . " » (unité : " . ($unite ?: 'toutes') . ')';
        if ($regionalCount > 0) {
            $explanation .= ", dont {$regionalCount} dans le gouvernorat de {$gouvernorat}";
        }
        $explanation .= '. Médiane observée : ' . number_format($median, 2, ',', ' ') . ' DT';
        if (!empty($notes)) {
            $explanation .= ' (' . implode(', ', $notes) . ')';
        }
        $explanation .= '.';
        if ($isLimited) {
            $explanation .= ' Données comparables encore limitées : utilisez ce repère à titre indicatif uniquement.';
        }

        return [
            'has_data'        => true,
            'is_limited_data' => $isLimited,
            'sample_count'    => $sampleCount,
            'regional_count'  => $regionalCount,
            'min_price'       => $rangeLow,
            'max_price'       => $rangeHigh,
            'suggested_price' => $suggested,
            'unit'            => $unite ?: 'unité',
            'explanation'     => $explanation,
        ];
    }

    // ---- HTTP Request Helpers & Route Handlers ----

    private function requirePublisher(string $message): array
    {
        $user = Auth::requireUser();
        if (!in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)) {
            $this->flashRedirect('error', $message, '/marketplace');
        }
        Auth::csrf();
        return $user;
    }

    private function extractProductPayload(array $post, MarketplaceController $pc, string $defaultPhone = ''): array
    {
        $gouvernorat = trim((string)($post['gouvernorat'] ?? $post['localisation'] ?? 'Béja')) ?: 'Béja';
        $statutAnnonce = trim((string)($post['statut_annonce'] ?? 'publiee'));
        if (!in_array($statutAnnonce, array_keys($pc->listingStatuses()), true)) {
            $statutAnnonce = 'publiee';
        }
        $dispo = trim((string)($post['disponibilite'] ?? 'disponible'));
        if ($statutAnnonce === 'reservee') {
            $dispo = 'reserve';
        } elseif ($statutAnnonce === 'vendue') {
            $dispo = 'vendu';
        }

        return [
            'nom'                  => trim((string)($post['nom'] ?? '')),
            'id_categorie'         => !empty($post['id_categorie']) ? (int)$post['id_categorie'] : null,
            'id_sous_categorie'    => !empty($post['id_sous_categorie']) ? (int)$post['id_sous_categorie'] : null,
            'categorie'            => trim((string)($post['categorie'] ?? '')),
            'sous_categorie'       => trim((string)($post['sous_categorie'] ?? '')),
            'type_personnalise'    => trim((string)($post['type_personnalise'] ?? '')),
            'description'          => trim((string)($post['description'] ?? '')),
            'prix'                 => (float)($post['prix'] ?? 0),
            'mode_vente'           => trim((string)($post['mode_vente'] ?? 'prix_fixe')),
            'stock'                => (float)($post['stock'] ?? 0),
            'quantite_min'         => max(0.01, (float)($post['quantite_min'] ?? 1)),
            'unite'                => trim((string)($post['unite'] ?? 'kg')),
            'telephone'            => trim((string)($post['telephone'] ?? $defaultPhone)) ?: '+216 98 000 000',
            'localisation'         => $gouvernorat,
            'gouvernorat'          => $gouvernorat,
            'delegation'           => trim((string)($post['delegation'] ?? '')),
            'livraison_disponible' => !empty($post['livraison_disponible']),
            'retrait_sur_place'    => array_key_exists('retrait_sur_place', $post) ? !empty($post['retrait_sur_place']) : true,
            'modalites_livraison'  => trim((string)($post['modalites_livraison'] ?? '')),
            'disponibilite'        => $dispo,
            'statut_annonce'       => $statutAnnonce,
            'etat_produit'         => trim((string)($post['etat_produit'] ?? '')),
            'est_en_vedette'       => !empty($post['est_en_vedette']),
        ];
    }

    public function orderCart(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $cartItems = json_decode((string)($_POST['items'] ?? ''), true);
        if (!is_array($cartItems) || $cartItems === [] || count($cartItems) > 30) {
            Session::flash('error', 'Votre panier est vide ou contient trop d’articles.');
            redirect('/marketplace/catalogue');
        }

        $quantities = [];
        foreach ($cartItems as $item) {
            if (!is_array($item)) {
                Session::flash('error', 'Le contenu du panier est invalide.');
                redirect('/marketplace/catalogue');
            }
            $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['qty'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($id === false || $id <= 0 || $quantity === false || !is_finite((float)$quantity) || $quantity <= 0) {
                Session::flash('error', 'Le panier contient un produit ou une quantité invalide.');
                redirect('/marketplace/catalogue');
            }
            $quantities[$id] = ($quantities[$id] ?? 0) + (float)$quantity;
        }

        try {
            $orderData = [];
            foreach ($quantities as $id => $quantity) {
                $orderData[] = [
                    'id_produit'        => (int)$id,
                    'id_acheteur'       => (int)$user['id_user'],
                    'quantite'          => $quantity,
                    'telephone'         => trim((string)($_POST['telephone'] ?? $user['telephone'] ?? '')),
                    'message'           => trim((string)($_POST['message'] ?? '')),
                    'mode_retrait'      => (string)($_POST['mode_retrait'] ?? 'retrait_ferme'),
                    'adresse_livraison' => trim((string)($_POST['adresse_livraison'] ?? '')),
                ];
            }

            $orderIds = $this->createOrders($orderData);
            Session::flash('success', 'Votre panier a été commandé. Références : #' . implode(', #', $orderIds) . '.');
            redirect('/marketplace/catalogue', ['commande' => 'success']);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceController::orderCart error: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de l’enregistrement de votre panier.');
        }

        redirect('/marketplace/catalogue');
    }

    public function orderProduct(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $id = (int)($_POST['id_produit'] ?? 0);
        $quantite = (float)($_POST['quantite'] ?? 1);
        $message = trim((string)($_POST['message'] ?? ''));
        $telephone = trim((string)($_POST['telephone'] ?? $user['telephone'] ?? ''));
        $modeRetrait = trim((string)($_POST['mode_retrait'] ?? 'retrait_ferme'));
        $adresseLivraison = trim((string)($_POST['adresse_livraison'] ?? ''));

        if ($id > 0 && $quantite > 0) {
            try {
                $pc = new MarketplaceController();
                $product = $pc->afficherParId($id);
                if ($product && (int)($product['id_agriculteur'] ?? 0) === (int)$user['id_user']) {
                    throw new InvalidArgumentException('Vous ne pouvez pas commander votre propre produit.');
                }
                $orderId = $this->createOrder([
                    'id_produit'        => $id,
                    'id_acheteur'       => (int)$user['id_user'],
                    'quantite'          => $quantite,
                    'telephone'         => $telephone,
                    'message'           => $message,
                    'mode_retrait'      => $modeRetrait,
                    'adresse_livraison' => $adresseLivraison,
                ]);

                $product = $product ?: $pc->afficherParId($id);
                $productName = $product['Produit'] ?? $product['nom'] ?? 'Produit';
                $sellerName = $product['Vendeur'] ?? 'le vendeur';

                Session::flash('success', "Votre commande #{$orderId} (paiement à la livraison) de {$quantite} unité(s) pour « {$productName} » a été enregistrée. {$sellerName} vous contactera pour finaliser le retrait ou la livraison.");
            } catch (InvalidArgumentException $e) {
                Session::flash('error', $e->getMessage());
            } catch (PDOException $e) {
                error_log('MarketplaceController::orderProduct error: ' . $e->getMessage());
                Session::flash('error', "Une erreur est survenue lors de l'enregistrement de votre commande.");
            }
        } else {
            Session::flash('error', 'Veuillez renseigner une quantité valide supérieure à 0.');
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null));
    }

    public function addComment(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $idProduit = (int)($_POST['id_produit'] ?? 0);
        $contenu = trim((string)($_POST['contenu'] ?? ''));
        $note = isset($_POST['note']) && $_POST['note'] !== '' ? (int)$_POST['note'] : null;

        try {
            $this->createComment([
                'id_produit' => $idProduit,
                'id_user'    => (int)$user['id_user'],
                'contenu'    => $contenu,
                'note'       => $note,
            ]);
            Session::flash('success', "Votre commentaire / question a été publié avec succès sur l'annonce !");
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceController::addComment error: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de la publication de votre commentaire.');
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null));
    }

    public function submitOffer(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $productId = (int)($_POST['id_produit'] ?? 0);
        $prixPropose = (float)($_POST['prix_propose'] ?? 0);
        $quantite = (float)($_POST['quantite'] ?? 1);
        $message = trim((string)($_POST['message'] ?? ''));

        try {
            $offerId = $this->submitNegotiation($productId, (int)$user['id_user'], $prixPropose, $quantite, $message);
            Session::flash('success', "Votre offre (#{$offerId}) de " . number_format($prixPropose, 2, ',', ' ') . " DT a été transmise au vendeur.");
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceController::submitOffer error: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de l’envoi de votre offre.');
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/produit?id=' . $productId));
    }

    public function cancelOffer(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $offerId = (int)($_POST['id_negociation'] ?? 0);
        $ok = $this->cancelNegotiation($offerId, (int)$user['id_user']);
        Session::flash($ok ? 'success' : 'error', $ok ? "Votre offre #{$offerId} a été annulée." : 'Impossible d’annuler cette offre.');

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/catalogue'));
    }

    public function placeBid(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $productId = (int)($_POST['id_produit'] ?? 0);
        $montant = (float)($_POST['montant'] ?? 0);

        try {
            $result = $this->placeAuctionBid($productId, (int)$user['id_user'], $montant);
            Session::flash('success', "Enchère enregistrée avec succès à " . number_format($result['amount'], 2, ',', ' ') . " DT !");
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceController::placeBid error: ' . $e->getMessage());
            Session::flash('error', 'Impossible d’enregistrer votre enchère pour le moment.');
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/produit?id=' . $productId));
    }

    public function submitReview(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $orderId = (int)($_POST['id_commande'] ?? 0);
        $note = (int)($_POST['note'] ?? 0);
        $comment = trim((string)($_POST['commentaire'] ?? ''));

        try {
            $this->createReview((int)$user['id_user'], $orderId, $note, $comment);
            Session::flash('success', 'Merci ! Votre avis vérifié sur le vendeur a été publié.');
        } catch (InvalidArgumentException|RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceController::submitReview error: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de la publication de votre avis.');
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/catalogue'));
    }

    public function toggleFavorite(): void
    {
        $user = Auth::user();
        $isFetch = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

        if (!$user) {
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => 'Authentification requise.'], 401);
            }
            Auth::requireUser();
            return;
        }

        $token = $_POST['csrf'] ?? null;
        if (!Session::checkCsrf(is_string($token) ? $token : null)) {
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => 'Session expirée.'], 419);
            }
            http_response_code(419);
            exit('Session expirée.');
        }

        $productId = (int)($_POST['id_produit'] ?? 0);
        try {
            $added = $this->toggleFavoriteByUser((int)$user['id_user'], $productId);
            $ids = $this->favoriteIdsForUser((int)$user['id_user']);
            if ($isFetch) {
                $this->jsonResponse(['ok' => true, 'added' => $added, 'count' => count($ids), 'favorites' => $ids]);
            }
            Session::flash('success', $added ? 'Annonce ajoutée à vos favoris.' : 'Annonce retirée de vos favoris.');
        } catch (InvalidArgumentException $e) {
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => $e->getMessage()], 400);
            }
            Session::flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('MarketplaceController::toggleFavorite error: ' . $e->getMessage());
            if ($isFetch) {
                $this->jsonResponse(['ok' => false, 'error' => 'Erreur serveur.'], 500);
            }
            Session::flash('error', 'Erreur lors de la mise à jour des favoris.');
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/marketplace/catalogue'));
    }

    public function markNotificationsRead(): void
    {
        $user = Auth::requireUser();
        Auth::csrf();

        $notifId = (int)($_POST['id_notification'] ?? 0);
        if ($notifId > 0) {
            $this->markNotificationRead($notifId, (int)$user['id_user']);
        } else {
            $this->markAllNotificationsRead((int)$user['id_user']);
        }

        redirect(sanitize_internal_redirect($_POST['return_to'] ?? null, '/notifications'));
    }

}
