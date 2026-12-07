<?php

class Module
{
    public static function definitions(): array
    {
        return array(
            'parcelles' => array(
                'name' => 'Parcelles & cultures',
                'icon' => '▦',
                'description' => 'Une vision claire de vos terres, de vos sols et de vos cultures.',
                'roles' => array('agriculteur', 'conseiller', 'administrateur')
            ),
            'irrigation' => array(
                'name' => 'Irrigation',
                'icon' => '◉',
                'description' => 'Suivez les apports en eau et les opérations d’irrigation.',
                'roles' => array('agriculteur', 'conseiller', 'administrateur')
            ),
            'marketplace' => array(
                'name' => 'Marketplace',
                'icon' => '▧',
                'description' => 'Découvrez les produits agricoles validés de la communauté.',
                'roles' => array('agriculteur', 'administrateur')
            ),
            'equipements' => array(
                'name' => 'Équipements & maintenances',
                'icon' => '⚙',
                'description' => 'Suivez votre matériel agricole et son historique de maintenance.',
                'roles' => array('agriculteur')
            ),
            'dechets' => array(
                'name' => 'Déchets agricoles',
                'icon' => '♧',
                'description' => 'Donnez une seconde vie aux ressources de votre exploitation.',
                'roles' => array('agriculteur')
            ),
            'conseils' => array(
                'name' => 'Conseils & alertes',
                'icon' => '☀',
                'description' => 'Retrouvez les publications et alertes de vos conseillers.',
                'roles' => array('agriculteur', 'conseiller', 'administrateur')
            ),
            'utilisateurs' => array(
                'name' => 'Utilisateurs',
                'icon' => '♙',
                'description' => 'Centralisez les comptes et consultez les rôles de la plateforme.',
                'roles' => array('administrateur')
            )
        );
    }

    public static function available(array $user): array
    {
        $role = isset($user['role']) && is_string($user['role']) ? $user['role'] : '';

        return array_filter(self::definitions(), function ($module) use ($role) {
            return in_array($role, $module['roles'], true);
        });
    }

    public static function rows(string $key, array $user): array
    {
        $definitions = self::definitions();
        if (!array_key_exists($key, $definitions)) {
            throw new InvalidArgumentException('Clé de module invalide.');
        }

        $role = isset($user['role']) && is_string($user['role']) ? $user['role'] : '';
        if (!in_array($role, $definitions[$key]['roles'], true)) {
            throw new LogicException('Accès interdit.');
        }

        $queries = self::queries();
        if (!isset($queries[$key])) {
            throw new LogicException('Requête du module introuvable.');
        }

        $queryType = $role === 'agriculteur' && isset($queries[$key]['farmer']) ? 'farmer' : 'all';
        if (!isset($queries[$key][$queryType])) {
            throw new LogicException('Requête du module introuvable.');
        }

        $parameters = array();
        if ($queryType === 'farmer') {
            $rawUserId = isset($user['id_user']) ? $user['id_user'] : null;
            if (!is_int($rawUserId) && !is_string($rawUserId)) {
                throw new InvalidArgumentException('Identifiant utilisateur invalide.');
            }

            $userId = filter_var($rawUserId, FILTER_VALIDATE_INT);
            if ($userId === false || $userId <= 0) {
                throw new InvalidArgumentException('Identifiant utilisateur invalide.');
            }
            $parameters[] = $userId;
        }

        $statement = config::getConnexion()->prepare($queries[$key][$queryType]);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function queries(): array
    {
        return array(
            'parcelles' => array(
                'all' => 'SELECT p.nom AS parcelle, p.surface_ha AS surface_ha, p.localisation AS localisation,
                                 p.type_sol AS type_sol, c.nom_culture AS culture
                          FROM parcelle p
                          LEFT JOIN culture c ON c.id_parcelle = p.id_parcelle
                          ORDER BY p.id_parcelle DESC, c.id_culture DESC
                          LIMIT 200',
                'farmer' => 'SELECT p.nom AS parcelle, p.surface_ha AS surface_ha, p.localisation AS localisation,
                                    p.type_sol AS type_sol, c.nom_culture AS culture
                             FROM parcelle p
                             LEFT JOIN culture c ON c.id_parcelle = p.id_parcelle
                             WHERE p.id_user = ?
                             ORDER BY p.id_parcelle DESC, c.id_culture DESC
                             LIMIT 200'
            ),
            'irrigation' => array(
                'all' => 'SELECT i.date AS irrigation_date, COALESCE(p.nom, i.nom_parcelle) AS parcelle,
                                 i.volume_m3 AS volume_m3, i.methode AS methode, s.nom AS source
                          FROM irrigation i
                          LEFT JOIN parcelle p ON p.id_parcelle = i.id_parcelle
                          LEFT JOIN source_eau s ON s.id_source = i.id_source
                          ORDER BY i.date DESC, i.id_irrigation DESC
                          LIMIT 200',
                'farmer' => 'SELECT i.date AS irrigation_date, COALESCE(p.nom, i.nom_parcelle) AS parcelle,
                                    i.volume_m3 AS volume_m3, i.methode AS methode, s.nom AS source
                             FROM irrigation i
                             LEFT JOIN parcelle p ON p.id_parcelle = i.id_parcelle
                             LEFT JOIN source_eau s ON s.id_source = i.id_source
                             WHERE p.id_user = ?
                             ORDER BY i.date DESC, i.id_irrigation DESC
                             LIMIT 200'
            ),
            'marketplace' => array(
                'all' => 'SELECT p.nom AS produit, p.categorie AS categorie, p.prix AS prix,
                                 p.stock AS stock, p.unite AS unite, p.valide AS valide
                          FROM produit p
                          ORDER BY p.date_publication_ms DESC, p.id_produit DESC
                          LIMIT 200',
                'farmer' => 'SELECT p.nom AS produit, p.categorie AS categorie, p.prix AS prix,
                                    p.stock AS stock, p.unite AS unite, p.valide AS valide
                             FROM produit p
                             WHERE (p.valide = 1 OR p.id_user = ?)
                             ORDER BY p.date_publication_ms DESC, p.id_produit DESC
                             LIMIT 200'
            ),
            'equipements' => array(
                'farmer' => 'SELECT e.nom AS equipement, e.type AS type, e.date_achat AS date_achat,
                                    e.etat AS etat, m.date_maintenance AS date_maintenance,
                                    m.type_maintenance AS type_maintenance, m.description AS description_maintenance,
                                    m.cout AS cout_maintenance
                             FROM equipement e
                             LEFT JOIN maintenance m ON m.id_equipement = e.id_equipement
                             WHERE e.id_user = ?
                             ORDER BY e.id_equipement DESC, m.date_maintenance DESC, m.id_maintenance DESC
                             LIMIT 200'
            ),
            'dechets' => array(
                'farmer' => 'SELECT d.type_dechet AS type_dechet, d.quantite AS quantite, d.unite AS unite,
                                    d.date_enregistrement AS date_enregistrement, d.statut AS statut,
                                    s.lieu_stockage AS lieu_stockage, s.statut AS statut_suivi
                             FROM dechet_agricole d
                             LEFT JOIN suivi_dechet s ON s.id_dechet = d.id_dechet
                             WHERE d.id_user = ?
                             ORDER BY d.date_enregistrement DESC, d.id_dechet DESC
                             LIMIT 200'
            ),
            'conseils' => array(
                'all' => 'SELECT publication_id, kind, publication_type, title, level, content, published_at, location
                          FROM (
                              SELECT c.id_conseil AS publication_id, \'conseil\' AS kind,
                                     c.type_publication AS publication_type, c.titre AS title,
                                     c.niveau AS level, c.contenu AS content,
                                     c.date_publication AS published_at, NULL AS location
                              FROM conseil c
                              UNION ALL
                              SELECT a.id_alerte AS publication_id, \'alerte\' AS kind,
                                     a.type_publication AS publication_type, a.titre AS title,
                                     a.niveau AS level, a.message AS content,
                                     a.date_alerte AS published_at, a.localisation AS location
                              FROM alerte a
                          ) AS publications
                          ORDER BY published_at DESC, publication_id DESC, kind ASC
                          LIMIT 200'
            ),
            'utilisateurs' => array(
                'all' => 'SELECT u.id_user AS id_user, u.role AS role, u.date_creation AS date_creation
                          FROM utilisateur u
                          ORDER BY u.date_creation DESC, u.id_user DESC
                          LIMIT 200'
            )
        );
    }
}
