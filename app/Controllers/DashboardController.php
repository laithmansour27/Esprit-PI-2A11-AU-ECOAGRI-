<?php
declare(strict_types=1);

class DashboardController extends GeneralController
{
    public function index(): void
    {
        $user = GeneralController::requireUser();
        $modules = GeneralController::availableModules($user);
        $counts = [];
        $rowsByModule = [];
        $error = null;

        try {
            foreach ($modules as $key => $module) {
                $rowsByModule[$key] = $this->moduleRows($key, $user);
                $counts[$key] = count($rowsByModule[$key]);
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Les données sont temporairement indisponibles. Vérifiez MySQL et la configuration.';
        }

        $metricKeys = ['utilisateurs', 'equipements', 'conseils'];
        foreach (array_keys($modules) as $key) {
            if (!in_array($key, $metricKeys, true)) {
                $metricKeys[] = $key;
            }
        }

        $dashboardMetrics = [];
        foreach ($metricKeys as $key) {
            if (!isset($modules[$key]) || !array_key_exists($key, $counts)) {
                continue;
            }

            $count = $counts[$key];
            $dashboardMetrics[] = [
                'key' => $key,
                'name' => $modules[$key]['name'],
                'count' => $count,
                'displayCount' => $count >= 200 ? $count . '+' : (string) $count,
                'percent' => min(100, (int) round($count / 200 * 100)),
            ];

            if (count($dashboardMetrics) === 3) {
                break;
            }
        }

        $visibleRows = array_sum($counts);
        $hasCappedModule = in_array(200, $counts, true);

        $this->render(
            'dashboard/index',
            compact(
                'user',
                'modules',
                'counts',
                'rowsByModule',
                'dashboardMetrics',
                'visibleRows',
                'hasCappedModule',
                'error'
            ) + [
                'title' => 'Vue d’ensemble',
                'currentPage' => 'dashboard',
                'extraCss' => ['css/dashboard-redesign.css'],
                'extraJs' => ['js/dashboard-redesign.js'],
            ],
            'private'
        );
    }

    public function module(): void
    {
        $key = is_string($_GET['key'] ?? null) ? $_GET['key'] : '';

        // Marketplace is a public storefront, not a private dashboard module.
        if ($key === 'marketplace') {
            redirect('/marketplace/catalogue');
        }

        $user = GeneralController::requireUser();
        $modules = GeneralController::availableModules($user);

        if ($key === 'irrigation' && isset($modules['irrigation'])) {
            redirect('/espace/irrigation');
        }

        // Toute consultation depuis le back-office reste dans son layout ; la gestion dédiée reste séparée.
        if ($key === 'conseils' && isset($modules['conseils'])) {
            redirect('/espace/conseils/fil');
        }

        // Le module Parcelles & cultures a ses propres pages ; le conseiller garde la consultation.
        if ($key === 'parcelles' && in_array($user['nom_role'] ?? '', ['agriculteur', 'administrateur'], true)) {
            redirect('/espace/parcelles');
        }

        if ($key === 'dechets' && isset($modules['dechets'])) {
            redirect('/espace/dechets');
        }

        if (!isset($modules[$key])) {
            http_response_code(403);

            $this->render(
                'dashboard/forbidden',
                compact('user', 'modules') + [
                    'title' => 'Accès limité',
                    'currentPage' => '',
                ],
                'private'
            );

            return;
        }

        $module = $modules[$key];
        $rows = [];
        $error = null;

        try {
            $rows = $this->moduleRows($key, $user);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Impossible de charger les données. Vérifiez MySQL et le schéma ECOAGRI.';
        }

        $this->render(
            'dashboard/module',
            compact('user', 'modules', 'key', 'module', 'rows', 'error') + [
                'title' => $module['name'],
                'currentPage' => $key,
            ],
            'private'
        );
    }

    /**
     * Récupère les données du module demandé.
     * Les requêtes SQL du tableau de bord restent dans le contrôleur.
     */
    private function moduleRows(string $key, array $user): array
    {
        $role = $user['nom_role'] ?? '';
        $isFarmer = $role === 'agriculteur';
        // Vérification des permissions.
        if (!isset(GeneralController::availableModules($user)[$key])) {
            throw new LogicException('Accès interdit au module.');
        }

        $queries = [
            'parcelles' => [
                'SELECT
                    p.nom AS Parcelle,
                    p.surface_ha AS `Surface (ha)`,
                    p.localisation AS Localisation,
                    e.nom AS Exploitation,
                    t.nom AS Sol
                 FROM parcelles p
                 JOIN exploitations e
                    ON e.id_exploitation = p.id_exploitation
                 LEFT JOIN types_sol t
                    ON t.id_type_sol = p.id_type_sol
                 WHERE p.date_suppression IS NULL'
                    . ($isFarmer ? ' AND e.id_agriculteur = ?' : ''),
                $isFarmer ? [$user['id_user']] : [],
            ],

            'irrigation' => [
                'SELECT
                    i.date_irrigation AS Date,
                    p.nom AS Parcelle,
                    i.volume_m3 AS `Volume (m³)`,
                    i.methode AS Méthode,
                    s.nom AS Source
                 FROM irrigations i
                 JOIN parcelles p
                    ON p.id_parcelle = i.id_parcelle
                 JOIN exploitations e
                    ON e.id_exploitation = p.id_exploitation
                 JOIN sources_eau s
                    ON s.id_source = i.id_source'
                    . ($isFarmer ? ' WHERE e.id_agriculteur = ?' : '')
                    . ' ORDER BY i.date_irrigation DESC',
                $isFarmer ? [$user['id_user']] : [],
            ],

            'equipements' => $isFarmer
                ? [
                    'SELECT
                        nom AS Équipement,
                        type AS Type,
                        date_achat AS `Date d’achat`,
                        etat AS État
                     FROM equipements
                     WHERE id_agriculteur = ?
                     ORDER BY id_equipement DESC',
                    [$user['id_user']],
                ]
                : [
                    'SELECT
                        e.nom AS Équipement,
                        e.type AS Type,
                        e.date_achat AS `Date d’achat`,
                        e.etat AS État,
                        u.nom AS Agriculteur
                     FROM equipements e
                     INNER JOIN agriculteurs a
                        ON a.id_user = e.id_agriculteur
                     INNER JOIN utilisateurs u
                        ON u.id_user = a.id_user
                     INNER JOIN roles r
                        ON r.id_role = u.id_role
                     WHERE r.nom_role = ?
                     ORDER BY e.id_equipement DESC',
                    ['agriculteur'],
                ],

            'dechets' => [
                'SELECT
                    type AS Type,
                    quantite_kg AS `Quantité (kg)`,
                    localisation AS Localisation,
                    date_enregistrement AS Date,
                    statut AS Statut
                 FROM dechets
                 WHERE id_agriculteur = ?
                 ORDER BY id_dechet DESC',
                [$user['id_user']],
            ],

            'conseils' => [
                'SELECT
                    titre AS Titre,
                    type AS Type,
                    region AS Région,
                    niveau AS Niveau,
                    auteur AS Auteur,
                    contenu AS Contenu
                 FROM publication
                 WHERE etat = \'publie\' AND statut = \'approuve\'
                 ORDER BY date_publication DESC, id_publication DESC',
                [],
            ],

            'utilisateurs' => [
                'SELECT
                    u.nom AS Nom,
                    u.email AS Email,
                    r.nom_role AS Rôle,
                    u.date_creation AS Inscription
                 FROM utilisateurs u
                 JOIN roles r
                    ON r.id_role = u.id_role',
                [],
            ],
        ];

        if (!isset($queries[$key])) {
            throw new InvalidArgumentException('Module inconnu : ' . $key);
        }

        [$sql, $params] = $queries[$key];

        $stmt = GeneralController::connection()->prepare($sql . ' LIMIT 200');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
