<?php
declare(strict_types=1);

class HomeController extends GeneralController
{
    public function index(): void
    {
        $this->render('home/index', [
            'title' => 'Cultivons demain',
            'currentPage' => 'accueil',
            'modules' => GeneralController::publicModuleDefinitions(),
            'extraCss' => [
                'https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=Playfair+Display:ital,wght@0,500;0,600;1,400;1,500;1,600&display=swap',
                'css/home-redesign.css?v=4',
            ],
            'extraJs' => ['js/home-redesign.js'],
        ]);
    }

    public function services(): void
    {
        $this->render('home/services', [
            'title' => 'Nos solutions',
            'currentPage' => 'services',
            'modules' => GeneralController::publicModuleDefinitions(),
            'extraCss' => [
                'https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=Playfair+Display:ital,wght@0,500;1,400&display=swap',
                'css/solutions-redesign.css',
            ],
            'extraJs' => ['js/solutions-redesign.js'],
        ]);
    }

    public function project(): void
    {
        $this->render('home/project', [
            'title' => 'Notre projet',
            'currentPage' => 'projet',
            'extraCss' => [
                'https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=Playfair+Display:ital,wght@0,500;0,600;1,400;1,500;1,600&display=swap',
                'css/project-page.css',
            ],
            'extraJs' => ['js/project-page.js'],
        ]);
    }

    public function equipments(): void
    {
        $this->showModuleOverview('equipements');
    }

    public function irrigation(): void
    {
        $this->showModuleOverview('irrigation');
    }

    public function waste(): void
    {
        $this->showModuleOverview('dechets');
    }

    private function showModuleOverview(string $moduleKey): void
    {
        $content = [
            'equipements' => [
                'eyebrow' => 'Un matériel prêt pour chaque saison',
                'lead' => 'Organisez vos équipements agricoles et gardez les informations de maintenance à portée de main.',
                'features' => [
                    ['title' => 'Retrouver son matériel', 'text' => 'Centralisez les équipements utilisés dans votre exploitation.'],
                    ['title' => 'Suivre la maintenance', 'text' => 'Consignez les interventions et retrouvez leur historique.'],
                    ['title' => 'Mieux planifier', 'text' => 'Repérez les besoins d’entretien pour préparer les prochaines opérations.'],
                ],
                'privatePath' => '/espace/equipements',
            ],
            'irrigation' => [
                'eyebrow' => 'Préserver chaque goutte',
                'lead' => 'Suivez les apports en eau et planifiez les opérations d’irrigation de votre exploitation.',
                'features' => [
                    ['title' => 'Gérer les sources d’eau', 'text' => 'Retrouvez les ressources d’eau disponibles pour les opérations.'],
                    ['title' => 'Planifier les apports', 'text' => 'Associez une parcelle, une source, une méthode et un volume à chaque irrigation.'],
                    ['title' => 'Consulter l’historique', 'text' => 'Gardez une vue sur les opérations, leurs dates, volumes et durées.'],
                ],
                'privatePath' => '/espace/irrigation',
            ],
            'dechets' => [
                'eyebrow' => 'Transformer les déchets en ressources',
                'lead' => 'Répertoriez les déchets agricoles et suivez leur traitement, leur collecte et leur valorisation.',
                'features' => [
                    ['title' => 'Recenser les déchets', 'text' => 'Enregistrez les types de déchets et les quantités de votre exploitation.'],
                    ['title' => 'Tracer leur traitement', 'text' => 'Suivez les filières, les échéances, le stockage et les opérations de collecte.'],
                    ['title' => 'Explorer la valorisation', 'text' => 'Consultez les possibilités de traitement ou de vente par enchères.'],
                ],
                'privatePath' => '/espace/dechets',
            ],
        ];

        if (!isset($content[$moduleKey])) {
            throw new InvalidArgumentException('Module public inconnu.');
        }

        $module = GeneralController::moduleDefinitions()[$moduleKey];
        $user = self::authUser();
        $availableModules = $user ? GeneralController::availableModules($user) : [];

        $this->render('home/module-overview', [
            'title' => $module['name'],
            'currentPage' => $moduleKey,
            'module' => $module,
            'overview' => $content[$moduleKey],
            'canAccessModule' => isset($availableModules[$moduleKey]),
            'extraCss' => ['css/module-overview.css'],
        ]);
    }

    public function notFound(): void
    {
        http_response_code(404);

        $this->render('errors/404', [
            'title' => 'Page introuvable',
            'currentPage' => '',
        ]);
    }
}
