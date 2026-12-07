<?php

/**
 * Requêtes du Back Office : vues globales de toutes les gestions, avec jointures
 * vers les propriétaires et les entités liées. Lecture seule (les modifications
 * passent par les modèles de chaque gestion).
 */
class AdminModel
{
    private static function rows($sql, array $params = array())
    {
        $stmt = config::getConnexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /* ---------- Vue d'ensemble ---------- */

    public static function overview()
    {
        $row = config::getConnexion()->query(
            "SELECT
                (SELECT COUNT(*) FROM utilisateur) AS users,
                (SELECT COUNT(*) FROM parcelle) AS parcelles,
                (SELECT COALESCE(SUM(surface_ha), 0) FROM parcelle) AS surface,
                (SELECT COUNT(*) FROM culture WHERE statut <> 'Récolté') AS cultures_actives,
                (SELECT COUNT(*) FROM irrigation) AS irrigations,
                (SELECT COALESCE(SUM(volume_m3), 0) FROM irrigation) AS volume,
                (SELECT COUNT(*) FROM equipement) AS equipements,
                (SELECT COUNT(*) FROM maintenance) AS maintenances,
                (SELECT COUNT(*) FROM dechet_agricole) AS dechets,
                (SELECT COALESCE(SUM(quantite), 0) FROM dechet_agricole) AS dechets_kg,
                (SELECT COUNT(*) FROM produit) AS produits,
                (SELECT COUNT(*) FROM commande) AS commandes,
                (SELECT COUNT(*) FROM conseil) + (SELECT COUNT(*) FROM alerte) AS publications"
        )->fetch();

        return array_map(function ($value) {
            return $value + 0; // nombres
        }, $row);
    }

    /** Éléments qui demandent une action de l'administrateur. */
    public static function todo()
    {
        $row = config::getConnexion()->query(
            "SELECT
                (SELECT COUNT(*) FROM produit WHERE valide = 0) AS produits_attente,
                (SELECT COUNT(*) FROM culture WHERE statut = 'Prêt à récolter') AS cultures_pretes,
                (SELECT COUNT(*) FROM parcelle WHERE id_user IS NULL) AS parcelles_orphelines,
                (SELECT COUNT(*) FROM dechet_agricole d LEFT JOIN suivi_dechet s ON s.id_dechet = d.id_dechet
                  WHERE s.id_suivi IS NULL) AS dechets_sans_suivi,
                (SELECT COUNT(*) FROM suivi_dechet WHERE statut <> 'Terminé' AND date_limite < CURDATE()) AS plans_en_retard,
                (SELECT COUNT(*) FROM equipement
                  WHERE etat IN ('en maintenance', 'En maintenance', 'hors service', 'En panne')) AS equipements_indisponibles"
        )->fetch();

        return array(
            array('count' => (int)$row['produits_attente'], 'label' => 'produit(s) en attente de validation', 'route' => 'admin-marketplace', 'icon' => 'fa-store', 'tone' => 'warning'),
            array('count' => (int)$row['plans_en_retard'], 'label' => 'plan(s) de traitement de déchets en retard', 'route' => 'admin-dechets', 'icon' => 'fa-clock', 'tone' => 'danger'),
            array('count' => (int)$row['equipements_indisponibles'], 'label' => 'équipement(s) en maintenance ou en panne', 'route' => 'admin-equipements', 'icon' => 'fa-tools', 'tone' => 'warning'),
            array('count' => (int)$row['dechets_sans_suivi'], 'label' => 'déchet(s) sans plan de traitement', 'route' => 'admin-dechets', 'icon' => 'fa-recycle', 'tone' => 'info'),
            array('count' => (int)$row['cultures_pretes'], 'label' => 'culture(s) prête(s) à récolter', 'route' => 'admin-parcelles', 'icon' => 'fa-seedling', 'tone' => 'success'),
            array('count' => (int)$row['parcelles_orphelines'], 'label' => 'parcelle(s) sans propriétaire', 'route' => 'admin-parcelles', 'icon' => 'fa-map', 'tone' => 'info'),
        );
    }

    public static function recentUsers($limit = 5)
    {
        return self::rows(
            'SELECT id_user, nom, email, role, date_creation FROM utilisateur ORDER BY date_creation DESC, id_user DESC LIMIT ' . (int)$limit
        );
    }

    /* ---------- Irrigation ---------- */

    public static function irrigations()
    {
        return self::rows(
            'SELECT i.id_irrigation, i.date, i.volume_m3, i.methode, i.duree_min,
                    COALESCE(p.nom, i.nom_parcelle) AS parcelle,
                    s.nom AS source, s.type AS source_type,
                    u.nom AS proprietaire
             FROM irrigation i
             LEFT JOIN source_eau s ON s.id_source = i.id_source
             LEFT JOIN parcelle p ON p.id_parcelle = i.id_parcelle
             LEFT JOIN utilisateur u ON u.id_user = p.id_user
             ORDER BY i.date DESC, i.id_irrigation DESC'
        );
    }

    public static function sources()
    {
        return self::rows(
            'SELECT s.id_source, s.nom, s.type, s.capacite_m3, s.localisation,
                    COUNT(i.id_irrigation) AS nb_irrigations,
                    COALESCE(SUM(i.volume_m3), 0) AS volume_total
             FROM source_eau s
             LEFT JOIN irrigation i ON i.id_source = s.id_source
             GROUP BY s.id_source, s.nom, s.type, s.capacite_m3, s.localisation
             ORDER BY s.nom'
        );
    }

    /* ---------- Équipements ---------- */

    public static function equipements()
    {
        return self::rows(
            'SELECT e.id_equipement, e.nom, e.type, e.date_achat, e.etat,
                    u.nom AS proprietaire,
                    COUNT(m.id_maintenance) AS nb_maintenances,
                    COALESCE(SUM(m.cout), 0) AS cout_total,
                    MAX(m.date_maintenance) AS derniere_maintenance
             FROM equipement e
             LEFT JOIN utilisateur u ON u.id_user = e.id_user
             LEFT JOIN maintenance m ON m.id_equipement = e.id_equipement
             GROUP BY e.id_equipement, e.nom, e.type, e.date_achat, e.etat, u.nom
             ORDER BY e.nom'
        );
    }

    public static function maintenances()
    {
        return self::rows(
            'SELECT m.id_maintenance, m.date_maintenance, m.type_maintenance, m.description, m.cout,
                    e.nom AS equipement, u.nom AS proprietaire
             FROM maintenance m
             JOIN equipement e ON e.id_equipement = m.id_equipement
             LEFT JOIN utilisateur u ON u.id_user = e.id_user
             ORDER BY m.date_maintenance DESC, m.id_maintenance DESC'
        );
    }

    /* ---------- Déchets ---------- */

    public static function dechets()
    {
        return self::rows(
            'SELECT d.id_dechet, d.type_dechet, d.quantite, d.unite, d.date_enregistrement, d.statut,
                    u.nom AS proprietaire,
                    s.filiere, s.statut AS statut_suivi, s.date_limite,
                    et.nom AS entreprise
             FROM dechet_agricole d
             LEFT JOIN utilisateur u ON u.id_user = d.id_user
             LEFT JOIN suivi_dechet s ON s.id_dechet = d.id_dechet
             LEFT JOIN entreprise_traitement et ON et.id_entreprise = s.id_entreprise
             ORDER BY d.date_enregistrement DESC, d.id_dechet DESC'
        );
    }

    public static function entreprises()
    {
        return self::rows(
            'SELECT e.id_entreprise, e.nom, e.specialites, e.region, e.telephone, e.email, e.actif,
                    COUNT(s.id_suivi) AS nb_plans
             FROM entreprise_traitement e
             LEFT JOIN suivi_dechet s ON s.id_entreprise = e.id_entreprise
             GROUP BY e.id_entreprise, e.nom, e.specialites, e.region, e.telephone, e.email, e.actif
             ORDER BY e.actif DESC, e.nom'
        );
    }

    public static function encheres()
    {
        return self::rows(
            'SELECT e.id_enchere, e.type_dechet, e.quantite, e.prix_depart, e.vendeur, e.end_ms, e.statut,
                    COUNT(o.id_offre) AS nb_offres,
                    MAX(o.montant) AS meilleure_offre
             FROM enchere e
             LEFT JOIN offre o ON o.id_enchere = e.id_enchere
             GROUP BY e.id_enchere, e.type_dechet, e.quantite, e.prix_depart, e.vendeur, e.end_ms, e.statut
             ORDER BY e.end_ms DESC'
        );
    }

    /* ---------- Marketplace ---------- */

    public static function produits()
    {
        return self::rows(
            'SELECT p.id_produit, p.nom, p.categorie, p.prix, p.stock, p.unite, p.nom_agriculteur,
                    p.localisation, p.valide, u.nom AS proprietaire, u.email,
                    COUNT(c.id_commande) AS nb_commandes,
                    COALESCE(SUM(c.quantite), 0) AS quantite_commandee
             FROM produit p
             LEFT JOIN utilisateur u ON u.id_user = p.id_user
             LEFT JOIN commande c ON c.id_produit = p.id_produit
             GROUP BY p.id_produit, p.nom, p.categorie, p.prix, p.stock, p.unite, p.nom_agriculteur,
                      p.localisation, p.valide, u.nom, u.email
             ORDER BY p.valide ASC, p.date_publication_ms DESC, p.id_produit DESC'
        );
    }

    public static function commandes()
    {
        return self::rows(
            'SELECT c.id_commande, c.quantite, c.date_commande, c.statut,
                    COALESCE(u.nom, c.nom_acheteur) AS acheteur,
                    p.nom AS produit, p.prix, p.unite,
                    c.quantite * p.prix AS total
             FROM commande c
             JOIN produit p ON p.id_produit = c.id_produit
             LEFT JOIN utilisateur u ON u.id_user = c.id_user
             ORDER BY c.date_commande DESC, c.id_commande DESC'
        );
    }
}
