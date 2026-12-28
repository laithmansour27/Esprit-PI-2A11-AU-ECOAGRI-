<?php
// Smoke tests sans écriture en base : php tests/smoke.php
if (isset($argv[1])) {
    $case = $argv[1];
    $_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTPS'] = '';
    session_save_path(sys_get_temp_dir());
    $route = $case;
    if ($case === 'conseils-backoffice') {
        $route = '/espace/conseils/fil';
    } elseif ($case === 'marketplace-backoffice') {
        $route = '/marketplace/catalogue';
    } elseif ($case === 'marketplace-detail-backoffice') {
        $route = '/marketplace/produit';
    } elseif ($case === 'equipements-backoffice') {
        $route = '/espace/equipements';
    } elseif ($case === 'users-backoffice') {
        $route = '/admin/utilisateurs';
    } elseif ($case === 'dashboard-backoffice') {
        $route = '/espace/dashboard';
    } elseif ($case === 'dechets-backoffice') {
        $route = '/espace/dechets';
    } elseif ($case === 'irrigation-backoffice') {
        $route = '/espace/irrigation';
    }
    if (in_array($case, ['conseils-backoffice', 'marketplace-backoffice', 'marketplace-detail-backoffice', 'equipements-backoffice', 'users-backoffice', 'dashboard-backoffice', 'dechets-backoffice', 'irrigation-backoffice'], true)) {
        session_id('smk' . bin2hex(random_bytes(6)));
        session_start();
        $_SESSION['user'] = [
            'id_user' => 1,
            'id_role' => 1,
            'nom' => 'Smoke test',
            'nom_role' => in_array($case, ['users-backoffice', 'dashboard-backoffice', 'dechets-backoffice', 'irrigation-backoffice'], true) ? 'administrateur' : 'agriculteur',
        ];
        $_SESSION['last_activity'] = time();
        session_write_close();
    }
    if ($case === 'marketplace-detail-backoffice') {
        $_GET['id'] = 4;
    }

    if ($case === 'permissions') {
        require dirname(__DIR__) . '/app/bootstrap.php';
        $demoPassword = 'ClassroomDemo123!';
        $GLOBALS['config']['password_storage'] = 'plaintext';
        $plainStoredPassword = GeneralController::storePassword($demoPassword);
        if ($plainStoredPassword !== $demoPassword
            || !GeneralController::verifyPassword($demoPassword, $plainStoredPassword)) {
            throw new RuntimeException('Le mode de démonstration en clair ne fonctionne pas.');
        }
        $GLOBALS['config']['password_storage'] = 'hash';
        $hashedPassword = GeneralController::storePassword($demoPassword);
        if ($hashedPassword === $demoPassword
            || !GeneralController::verifyPassword($demoPassword, $hashedPassword)
            || GeneralController::verifyPassword($demoPassword, $demoPassword)) {
            throw new RuntimeException('Le mode sécurisé de stockage des mots de passe est incorrect.');
        }
        $farmer = GeneralController::availableModules(['nom_role' => 'agriculteur']);
        $advisor = GeneralController::availableModules(['nom_role' => 'conseiller']);
        $admin = GeneralController::availableModules(['nom_role' => 'administrateur']);
        if (isset($farmer['utilisateurs']) || !isset($farmer['equipements'])
            || isset($farmer['marketplace']) || isset($advisor['marketplace'])
            || isset($admin['marketplace']) || !isset($advisor['conseils'])
            || !isset($admin['utilisateurs']) || !isset($admin['equipements'])
            || !isset($farmer['dechets']) || !isset($admin['dechets'])
            || isset($advisor['dechets'])) {
            throw new RuntimeException('Permissions des modules incorrectes.');
        }
        $sidebar = file_get_contents(dirname(__DIR__) . '/app/Views/partials/sidebar.php');
        $sidebarCss = file_get_contents(dirname(__DIR__) . '/public/assets/css/back-office.css');
        if (!str_contains($sidebar, 'backoffice-nav-list')
            || !str_contains($sidebar, 'backoffice-menu-toggle')
            || !str_contains($sidebar, 'commitment-card')
            || !str_contains($sidebarCss, '.backoffice-nav-item a.active')
            || !str_contains($sidebarCss, '.sidebar.open')
            || str_contains($sidebar, 'Base de données')
            || str_contains($sidebar, 'Modération')) {
            throw new RuntimeException('La navigation back-office partagée ou son style est absent.');
        }
        $routes = require dirname(__DIR__) . '/app/routes.php';
        if (!isset($routes['GET /admin/utilisateurs'], $routes['GET /espace/dashboard'])
            || isset($routes['GET /utilisateurs'], $routes['GET /dashboard'])) {
            throw new RuntimeException('Préfixes de routes incohérents.');
        }
        if (!isset($routes['GET /admin/base-de-donnees'])) {
            throw new RuntimeException('Route de consultation de la base absente.');
        }
        echo "PASS permissions et routes\n";
        exit;
    }
    $_GET['route'] = $route;

    ob_start();
    require dirname(__DIR__) . '/public/index.php';
    $html = (string) ob_get_clean();

    if (str_contains($html, 'Warning:') || str_contains($html, 'Fatal error:')) {
        throw new RuntimeException('Erreur PHP détectée pour ' . $case);
    }
    if ($case === 'irrigation-backoffice') {
        foreach ([
            'id="irrigationApp"',
            'data-user-id="1"',
            'data-is-admin="1"',
            '<th scope="col">Agriculteur</th>',
            '<th scope="col">Action</th>',
            'Historique des irrigations',
        ] as $irrigationFeature) {
            if (!str_contains($html, $irrigationFeature)) {
                throw new RuntimeException('La page Irrigation ne présente pas toutes les opérations : ' . $irrigationFeature);
            }
        }
        exit;
    }
    if (in_array($case, ['/', '/projet', '/services', '/marketplace', '/parcelles', '/conseils', '/equipements', '/irrigation', '/dechets', '/connexion', '/inscription'], true)
        && substr_count($html, '<!DOCTYPE html>') !== 1) {
        throw new RuntimeException('Layout public incorrect pour ' . $case);
    }
    if (in_array($case, ['/', '/projet', '/services', '/marketplace', '/parcelles', '/conseils', '/equipements', '/irrigation', '/dechets', '/connexion', '/inscription'], true)
        && !str_contains($html, asset('css/site-navigation.css'))) {
        throw new RuntimeException('Le style partagé du menu de navigation est absent pour ' . $case);
    }
    if ($case === '/parcelles') {
        foreach ([
            'id="parcelles"',
            'class="pf-table"',
            '<th scope="col">Agriculteur</th>',
            'id="cultures">Cultures</th>',
            'Surface totale',
        ] as $tableFeature) {
            if (!str_contains($html, $tableFeature)) {
                throw new RuntimeException('La vue générale des parcelles est incomplète : ' . $tableFeature);
            }
        }
        if (str_contains($html, 'class="pf-grid"') || str_contains($html, 'id="pfZoom"')) {
            throw new RuntimeException('La vue générale ne doit plus utiliser les cartes illustrées.');
        }
    }
    if ($case === '/') {
        foreach ([
            asset('css/home-redesign.css?v=4'),
            asset('js/home-redesign.js'),
            'id="solutions"',
            'id="manifeste"',
            'class="stats-section"',
            'Préservons <em>demain.</em>',
            'Une plateforme.',
            'class="card reveal d6 tilt-card marketplace-solution-card"',
            '<h3>Marketplace agricole</h3>',
            'aria-label="Ouvrir la Marketplace agricole"',
            'href="' . url('/marketplace') . '"',
            'href="' . url('/dechets') . '"',
            'href="' . url('/irrigation') . '"',
            'href="' . url('/equipements') . '"',
        ] as $homepageFeature) {
            if (!str_contains($html, $homepageFeature)) {
                throw new RuntimeException('Élément de la nouvelle page d’accueil absent : ' . $homepageFeature);
            }
        }
        if ($case === 'equipements-backoffice') {
            foreach ([
                'equipment-redesign-page',
                'Équipements &amp; maintenances',
                'equipment-add-panel',
                'equipment-list-panel',
                'equipment-maintenance-panel',
                'equipment-history-panel',
                asset('css/equipements-redesign.css'),
                'action="' . url('/espace/equipements/creer') . '"',
                'action="' . url('/espace/maintenances/creer') . '"',
                'backoffice-nav-list',
            ] as $equipmentPageFeature) {
                if (!str_contains($html, $equipmentPageFeature)) {
                    throw new RuntimeException('La page Équipements & maintenances intégrée est incomplète : ' . $equipmentPageFeature);
                }
            }
            if (str_contains($html, 'site-header')) {
                throw new RuntimeException('La page Équipements ne doit pas quitter le back-office.');
            }
        }
    }
    if ($case === '/projet') {
        foreach ([
            asset('css/project-page.css'),
            asset('js/project-page.js'),
            'class="project-hero"',
            'class="profiles-section"',
            'class="cap-section"',
        ] as $projectFeature) {
            if (!str_contains($html, $projectFeature)) {
                throw new RuntimeException('Élément de la nouvelle page projet absent : ' . $projectFeature);
            }
        }
    }
    if ($case === '/services') {
        foreach ([
            asset('css/solutions-redesign.css'),
            asset('js/solutions-redesign.js'),
            'class="solutions-title"',
            'class="solutions-module-card solutions-reveal solutions-d6 solutions-tilt"',
            'href="' . url('/marketplace') . '"',
            'Marketplace agricole',
            'Achetez et vendez des produits agricoles en circuit court.',
            'class="solutions-card-number">06</span>',
        ] as $marketplaceSolutionFeature) {
            if (!str_contains($html, $marketplaceSolutionFeature)) {
                throw new RuntimeException('La page Nos solutions intégrée est incomplète : ' . $marketplaceSolutionFeature);
            }
        }
        if (substr_count($html, 'class="solutions-module-card solutions-reveal') !== 6) {
            throw new RuntimeException('La page Nos solutions doit afficher exactement six cartes.');
        }
    }
    if ($case === '/marketplace') {
        foreach ([
            'css/site-navigation.css',
            'css/module-overview.css',
            'id="public-module-title"',
            'Marketplace agricole',
            'Explorer le catalogue',
            'Catalogue des produits',
            'Catégories de produits',
            'Choisir une catégorie',
            'href="' . url('/marketplace/catalogue') . '"',
        ] as $marketplaceOverviewFeature) {
            if (!str_contains($html, $marketplaceOverviewFeature)) {
                throw new RuntimeException('La page de présentation publique Marketplace est incomplète : ' . $marketplaceOverviewFeature);
            }
        }
        if (str_contains($html, 'backoffice-nav-list') || str_contains($html, 'id="cartModal"')) {
            throw new RuntimeException('La présentation Marketplace ne doit afficher ni back-office ni catalogue.');
        }
    }
    if ($case === 'dechets-backoffice') {
        foreach ([
            'id="wasteForm"',
            'id="wasteFarmerId"',
            'Agriculteur responsable',
            'id="wastePlanForm"',
            'id="companyName"',
            'id="auctionForm"',
            'Tous les agriculteurs peuvent consulter la liste',
            '"isAdmin":true',
            'class="page-wrap"',
            'class="main-card"',
            'class="info-banner"',
            'class="planning-section"',
            'id="scrollProgress"',
            asset('dechets/css/dechets-redesign.css'),
        ] as $wasteFeature) {
            if (!str_contains($html, $wasteFeature)) {
                throw new RuntimeException('La gestion administrateur des déchets est incomplète : ' . $wasteFeature);
            }
        }
        $projectRoot = dirname(__DIR__);
        $wasteApi = file_get_contents($projectRoot . '/app/Controllers/DechetsApiController.php');
        $wasteScript = file_get_contents($projectRoot . '/public/assets/dechets/js/dechets.js');
        if ($wasteApi === false || !str_contains($wasteApi, "'waste' => \$this->model->allWaste(null)")) {
            throw new RuntimeException('La liste des déchets doit être visible sans filtre de propriétaire.');
        }
        if ($wasteScript === false
            || !str_contains($wasteScript, "isAdmin || String(item.farmerId) === String(config.userId || '')")
            || !str_contains($wasteScript, 'Consultation seule')) {
            throw new RuntimeException('Les actions des déchets doivent rester limitées à leur propriétaire.');
        }
        if (str_contains($html, 'site-header')) {
            throw new RuntimeException('Les déchets agricoles ne doivent pas quitter le back-office.');
        }
        $dom = new DOMDocument();
        $previousLibxmlState = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);
        if (!$loaded) {
            throw new RuntimeException('La page Déchets agricoles doit produire un document HTML valide.');
        }
        $xpath = new DOMXPath($dom);
        foreach ([
            ['sec-gestion', 'wasteForm'],
            ['sec-gestion', 'tableBody'],
            ['wasteTracking', 'wastePlanForm'],
            ['wasteTracking', 'wastePlanTableBody'],
            ['sec-encheres', 'auctionForm'],
            ['sec-encheres', 'auctionList'],
        ] as [$sectionId, $elementId]) {
            if ($xpath->query("//*[@id='{$sectionId}']//*[@id='{$elementId}']")->length !== 1) {
                throw new RuntimeException("L’élément {$elementId} doit rester dans la section {$sectionId}.");
            }
        }
    }
    if ($case === 'marketplace-backoffice') {
        foreach ([
            'css/marketplace.css',
            'css/marketplace-redesign.css',
            'marketplace-catalog-redesign',
            'class="page-title"',
            'filter-panel',
            'Marketplace ECOAGRI',
            'id="cartModal"',
            'class="main-layout"',
        ] as $marketplaceFeature) {
            if (!str_contains($html, $marketplaceFeature)) {
                throw new RuntimeException('Le catalogue public Marketplace est incomplet : ' . $marketplaceFeature);
            }
        }
        if ($case === 'marketplace-detail-backoffice') {
            foreach (['class="sidebar"', 'D&eacute;mo', 'backoffice-nav-list', 'Retour au catalogue'] as $feature) {
                if (!str_contains($html, $feature)) {
                    throw new RuntimeException('La fiche Marketplace doit rester dans le back-office : ' . $feature);
                }
            }
            if (str_contains($html, 'site-header')) {
                throw new RuntimeException('La fiche Marketplace ne doit pas revenir à la navigation publique.');
            }
        }
        if (!str_contains($html, 'value="/marketplace/catalogue"')
            || !str_contains($html, 'backoffice-nav-list')
            || str_contains($html, 'site-header')) {
            throw new RuntimeException('Le catalogue Marketplace doit s’afficher dans le back-office avec sa barre latérale.');
        }
    }
    if ($case === '/conseils') {
        foreach ([
            'Conseils &amp; alertes',
            'css/site-navigation.css',
            'css/module-overview.css',
            'Se connecter pour consulter le fil',
            'Des informations utiles, partagées sur le terrain.',
            'Conseils de terrain',
        ] as $adviceFeature) {
            if (!str_contains($html, $adviceFeature)) {
                throw new RuntimeException('Le fil public Conseils & alertes est incomplet : ' . $adviceFeature);
            }
        }
        if (str_contains($html, 'backoffice-nav-list')) {
            throw new RuntimeException('Le fil public Conseils ne doit pas afficher le back-office.');
        }
        if (str_contains($html, 'Le fil de la communauté') || str_contains($html, 'fb-composer')) {
            throw new RuntimeException('La page publique Conseils doit rester une présentation générale.');
        }
        $publicModulePages = [
            '/equipements' => ['Équipements & maintenances', 'Retrouver son matériel'],
            '/irrigation' => ['Irrigation', 'Planifier les apports'],
            '/dechets' => ['Déchets agricoles', 'Tracer leur traitement'],
        ];
        if (isset($publicModulePages[$case])) {
            foreach ($publicModulePages[$case] as $feature) {
                if (!str_contains($html, $feature)) {
                    throw new RuntimeException('Contenu public du module absent : ' . $feature);
                }
            }
            if ($case === 'conseils-backoffice') {
                foreach (['class="sidebar"', 'id="conseils-fil"', 'Le fil de la communauté', 'Conseils &amp; alertes'] as $feature) {
                    if (!str_contains($html, $feature)) {
                        throw new RuntimeException('Le fil Conseils & alertes doit s’afficher dans le back-office : ' . $feature);
                    }
                }
                if (str_contains($html, 'site-header')) {
                    throw new RuntimeException('Le fil back-office Conseils ne doit pas afficher l’en-tête du front office.');
                }
            }
            if (str_contains($html, 'backoffice-nav-list')) {
                throw new RuntimeException('La page publique du module ne doit pas afficher le back-office.');
            }
        }
    }
    if ($case === '/inscription') {
        foreach (['name="csrf"', 'name="telephone"', 'name="gouvernorat"', 'name="password_confirmation"'] as $field) {
            if (!str_contains($html, $field)) {
                throw new RuntimeException('Champ absent du formulaire d’inscription : ' . $field);
            }
            if ($case === 'users-backoffice') {
                foreach ([
                    'class="admin-users-page"',
                    'data-open-add-user',
                    'data-edit-user',
                    'id="addUserDialog"',
                    'id="editUserDialog"',
                    'name="csrf"',
                    'name="id_user"',
                    'action="' . url('/admin/utilisateurs/ajouter') . '"',
                    'action="' . url('/admin/utilisateurs/modifier') . '"',
                    asset('css/admin-users-redesign.css'),
                    asset('js/admin-users-redesign.js'),
                    'backoffice-nav-list',
                ] as $usersFeature) {
                    if (!str_contains($html, $usersFeature)) {
                        throw new RuntimeException('La gestion des utilisateurs intégrée est incomplète : ' . $usersFeature);
                    }
                }
                if ($case === 'dashboard-backoffice') {
                    foreach ([
                        'class="dashboard-redesign"',
                        'Des décisions éclairées.',
                        'dashboard-kpi-grid',
                        'dashboard-modules-grid',
                        'dashboard-overview',
                        'dashboard-tab-summary',
                        'dashboard-tab-panel',
                        'data-dashboard-tab',
                        asset('css/dashboard-redesign.css'),
                        asset('js/dashboard-redesign.js'),
                        'backoffice-nav-list',
                    ] as $dashboardFeature) {
                        if (!str_contains($html, $dashboardFeature)) {
                            throw new RuntimeException('Le tableau de bord intégré est incomplet : ' . $dashboardFeature);
                        }
                    }
                    if (str_contains($html, 'site-header')) {
                        throw new RuntimeException('Le tableau de bord ne doit pas quitter le back-office.');
                    }
                }
                if (str_contains($html, 'site-header')) {
                    throw new RuntimeException('La gestion des utilisateurs ne doit pas quitter le back-office.');
                }
                if (preg_match('~<a[^>]+/admin/utilisateurs/modifier~', $html)) {
                    throw new RuntimeException('La modification d’un utilisateur doit rester dans la page.');
                }
            }
        }
        if (str_contains($html, 'name="id_role"')) {
            throw new RuntimeException('Le formulaire public ne doit pas permettre le choix d’un rôle.');
        }
    }
    if (in_array($case, ['/connexion', '/inscription'], true)
        && !str_contains($html, '/public/assets/css/auth.css')) {
        throw new RuntimeException('La feuille de style des pages d’authentification est absente.');
    }
    echo "PASS {$case}\n";
    exit;
}

$cases = [
    '/', '/projet', '/services', '/marketplace', '/parcelles', 'marketplace-backoffice', 'marketplace-detail-backoffice', '/conseils', 'conseils-backoffice', 'equipements-backoffice', 'users-backoffice', 'dashboard-backoffice', 'dechets-backoffice', '/equipements', '/irrigation', '/dechets', '/connexion', '/inscription',
    'permissions',
];
foreach ($cases as $case) {
    passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($case), $status);
    if ($status !== 0) {
        exit($status);
    }
}
