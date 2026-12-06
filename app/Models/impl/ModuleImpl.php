<?php

function module_definitions(): array
{
    return [
        'parcelles'    => ['name' => 'Parcelles & cultures', 'icon' => '▦', 'description' => 'Une vision claire des terres agricoles, des sols et de vos cultures.', 'roles' => ['agriculteur', 'conseiller', 'administrateur', 'acheteur']],
        'irrigation'   => ['name' => 'Irrigation',           'icon' => '◉', 'description' => 'Suivez les apports en eau et les opérations d’irrigation.', 'roles' => ['agriculteur', 'conseiller', 'administrateur']],
        'marketplace'  => ['name' => 'Marketplace',          'icon' => '▧', 'description' => 'Découvrez les produits agricoles validés de la communauté.', 'roles' => ['agriculteur', 'administrateur', 'acheteur']],
        'dechets'      => ['name' => 'Déchets agricoles',    'icon' => '♧', 'description' => 'Donnez une seconde vie aux ressources de votre exploitation.', 'roles' => ['agriculteur']],
        'conseils'     => ['name' => 'Conseils & alertes',   'icon' => '☀', 'description' => 'Retrouvez les publications et alertes de vos conseillers.', 'roles' => ['agriculteur', 'conseiller', 'administrateur', 'acheteur']],
        'utilisateurs' => ['name' => 'Utilisateurs',         'icon' => '♙', 'description' => 'Centralisez les comptes et consultez les rôles de la plateforme.', 'roles' => ['administrateur']],
        'categories'   => ['name' => 'Catégories',           'icon' => '🗂️', 'description' => 'Structurez les filières, sous-catégories et attributs marketplace.', 'roles' => ['administrateur']],
        'avis'         => ['name' => 'Avis & modération',    'icon' => '★', 'description' => 'Modérez les avis vendeurs vérifiés et commentaires produits.', 'roles' => ['administrateur']],
        'rapports'     => ['name' => 'Rapports & stats',     'icon' => '📊', 'description' => 'Analysez les volumes, transactions et vendeurs de la plateforme.', 'roles' => ['administrateur']],
        'parametres'   => ['name' => 'Paramètres',           'icon' => '⚙️', 'description' => 'Approuvez les comptes vérifiés et gérez les réglages globaux.', 'roles' => ['administrateur']],
    ];
}

function module_available(array $user): array
{
    $role = $user['nom_role'] ?? '';
    return array_filter(module_definitions(), static fn(array $module): bool => in_array($role, $module['roles'], true));
}

function module_advice_query_sql(): string
{
    return 'SELECT p.titre AS Titre, p.type AS Type, c.nom AS Catégorie, p.region AS Région, p.niveau AS Niveau, p.contenu AS Contenu
            FROM publications p
            JOIN categories_info c ON c.id_categorie = p.id_categorie
            ORDER BY p.date_publication DESC';
}

function module_counts(array $user): array
{
    $counts = [];
    $available = module_available($user);
    $role = (string)($user['nom_role'] ?? '');
    $globalView = BaseModel::isGlobalRole($role);
    $userId = (int)($user['id_user'] ?? 0);

    try {
        $pdo = Database::connection();
        foreach ($available as $key => $mod) {
            switch ($key) {
                case 'parcelles':
                    $stmt = $globalView
                        ? $pdo->query('SELECT COUNT(*) FROM parcelles')
                        : $pdo->prepare('SELECT COUNT(*) FROM parcelles p LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation WHERE p.id_agriculteur = ? OR e.id_agriculteur = ?');
                    if (!$globalView) {
                        $stmt->execute([$userId, $userId]);
                    }
                    $counts[$key] = (int)$stmt->fetchColumn();
                    break;

                case 'marketplace':
                    $stmt = BaseModel::isAdmin($role)
                        ? $pdo->query('SELECT COUNT(*) FROM produits')
                        : $pdo->prepare("SELECT COUNT(*) FROM produits WHERE statut = 'valide' OR id_agriculteur = ?");
                    if (!BaseModel::isAdmin($role)) {
                        $stmt->execute([$userId]);
                    }
                    $counts[$key] = (int)$stmt->fetchColumn();
                    break;

                case 'irrigation':
                    $stmt = $globalView
                        ? $pdo->query('SELECT COUNT(*) FROM irrigations')
                        : $pdo->prepare('SELECT COUNT(*) FROM irrigations i JOIN parcelles p ON p.id_parcelle = i.id_parcelle LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation WHERE i.id_agriculteur = ? OR p.id_agriculteur = ? OR e.id_agriculteur = ?');
                    if (!$globalView) {
                        $stmt->execute([$userId, $userId, $userId]);
                    }
                    $counts[$key] = (int)$stmt->fetchColumn();
                    break;

                case 'dechets':
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM dechets WHERE id_agriculteur = ?');
                    $stmt->execute([$userId]);
                    $counts[$key] = (int)$stmt->fetchColumn();
                    break;

                case 'conseils':
                    $counts[$key] = (int)$pdo->query('SELECT COUNT(*) FROM publications')->fetchColumn();
                    break;

                case 'utilisateurs':
                    $counts[$key] = (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
                    break;

                case 'categories':
                    $counts[$key] = count(Product::categories());
                    break;

                case 'avis':
                    $counts[$key] = (int)$pdo->query('SELECT COUNT(*) FROM avis_vendeurs')->fetchColumn()
                        + (int)$pdo->query('SELECT COUNT(*) FROM commentaires_produits')->fetchColumn();
                    break;

                case 'rapports':
                    $counts[$key] = (int)$pdo->query('SELECT COUNT(*) FROM commandes_produits')->fetchColumn();
                    break;

                case 'parametres':
                    $counts[$key] = (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs WHERE est_verifie = 1')->fetchColumn();
                    break;

                default:
                    $counts[$key] = 0;
                    break;
            }
        }
        return $counts;
    } catch (PDOException $e) {
        error_log('Module::counts error: ' . $e->getMessage());
        throw $e;
    }
}

function module_rows(string $key, array $user): array
{
    if (!isset(module_available($user)[$key])) {
        throw new LogicException('Accès interdit');
    }

    if ($key === 'marketplace') {
        return Product::all(null, null, $user);
    }

    $role = (string)($user['nom_role'] ?? '');
    $userId = (int)($user['id_user'] ?? 0);
    $globalView = BaseModel::isGlobalRole($role);

    if ($key === 'parcelles') {
        return Plot::asTableRows(Plot::allForUser($userId, $role));
    }

    if (in_array($key, ['categories', 'avis', 'rapports', 'parametres'], true)) {
        return [];
    }

    $queries = [
        'irrigation' => [
            'SELECT i.date_irrigation AS Date, p.nom AS Parcelle, i.volume_m3 AS `Volume (m³)`, i.methode AS Méthode, COALESCE(s.nom, \'Source par défaut\') AS Source
             FROM irrigations i
             JOIN parcelles p ON p.id_parcelle = i.id_parcelle
             LEFT JOIN exploitations e ON e.id_exploitation = p.id_exploitation
             LEFT JOIN sources_eau s ON s.id_source = i.id_source'
            . ($globalView ? '' : ' WHERE i.id_agriculteur = ? OR p.id_agriculteur = ? OR e.id_agriculteur = ?')
            . ' ORDER BY i.date_irrigation DESC',
            $globalView ? [] : [$userId, $userId, $userId],
        ],
        'dechets' => [
            'SELECT type AS Type, quantite_kg AS `Quantité (kg)`, localisation AS Localisation FROM dechets WHERE id_agriculteur = ?',
            [$userId],
        ],
        'conseils' => [
            module_advice_query_sql(),
            [],
        ],
        'utilisateurs' => [
            'SELECT u.nom AS Nom, u.email AS Email, r.nom_role AS Rôle, u.date_creation AS Inscription FROM utilisateurs u JOIN roles r ON r.id_role = u.id_role ORDER BY u.id_user DESC',
            [],
        ],
    ];

    try {
        $pdo = Database::connection();
        [$sql, $params] = $queries[$key];
        $stmt = $pdo->prepare($sql . ' LIMIT 200');
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Module::rows ({$key}) error: " . $e->getMessage());
        throw $e;
    }
}

function module_public_advices(int $limit = 12): array
{
    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(module_advice_query_sql() . ' LIMIT ?');
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Module::publicAdvices error: ' . $e->getMessage());
        return [];
    }
}
