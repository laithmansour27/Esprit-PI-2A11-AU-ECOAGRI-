<?php

function admin_catalog_categories_overview(): array
{
    $categories = Category::allWithTypes(false);
    $schemas = Product::familySchemas();
    $result = [];

    foreach ($categories as $cat) {
        $famKey = (string)$cat['code'];
        $subNames = array_map(static fn(array $s): string => $s['nom'], $cat['subcategories_detailed']);
        $result[] = [
            'id_categorie'           => $cat['id_categorie'],
            'code'                   => $famKey,
            'name'                   => $cat['nom'],
            'icon'                   => $cat['icon'] ?: '▧',
            'description'            => $cat['description'] ?? '',
            'family_key'             => $famKey,
            'family_label'           => $cat['nom'],
            'subcategories'          => $subNames,
            'subcategories_detailed' => $cat['subcategories_detailed'],
            'attributes'             => array_map(static fn(array $f): string => $f['label'], $schemas[$famKey] ?? []),
            'total_count'            => $cat['total_products'] ?? 0,
            'active_count'           => $cat['active_products'] ?? 0,
            'total_stock'            => $cat['total_stock'] ?? 0,
        ];
    }
    return $result;
}

function admin_catalog_all_seller_reviews(int $limit = 60): array
{
    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT av.*, ua.nom AS acheteur_nom, uv.nom AS vendeur_nom, c.nom_produit
             FROM avis_vendeurs av
             LEFT JOIN utilisateurs ua ON ua.id_user = av.id_acheteur
             LEFT JOIN utilisateurs uv ON uv.id_user = av.id_vendeur
             LEFT JOIN commandes_produits c ON c.id_commande = av.id_commande
             ORDER BY av.id_avis DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('AdminCatalog::allSellerReviews error: ' . $e->getMessage());
        return [];
    }
}

function admin_catalog_delete_seller_review(int $reviewId): bool
{
    if ($reviewId <= 0) {
        return false;
    }

    $pdo = Database::connection();
    $stmt = $pdo->prepare('DELETE FROM avis_vendeurs WHERE id_avis = ?');
    $stmt->execute([$reviewId]);
    return $stmt->rowCount() > 0;
}

function admin_catalog_all_product_comments(int $limit = 60): array
{
    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT cp.*, u.nom AS auteur, p.nom AS nom_produit
             FROM commentaires_produits cp
             LEFT JOIN utilisateurs u ON u.id_user = cp.id_user
             LEFT JOIN produits p ON p.id_produit = cp.id_produit
             ORDER BY cp.id_commentaire DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('AdminCatalog::allProductComments error: ' . $e->getMessage());
        return [];
    }
}

function admin_catalog_reports_summary(): array
{
    $pdo = Database::connection();
    $summary = [
        'users_total'     => 0,
        'verified_users'  => 0,
        'products_total'  => 0,
        'products_active' => 0,
        'orders_total'    => 0,
        'orders_gmv'      => 0.0,
        'auctions_active' => 0,
        'offers_pending'  => 0,
        'reviews_count'   => 0,
        'by_family'       => [],
        'by_order_status' => [],
        'top_sellers'     => [],
    ];

    try {
        $summary['users_total'] = (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
        $summary['verified_users'] = (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs WHERE est_verifie = 1')->fetchColumn();
        $summary['products_total'] = (int)$pdo->query('SELECT COUNT(*) FROM produits')->fetchColumn();
        $summary['products_active'] = (int)$pdo->query("SELECT COUNT(*) FROM produits WHERE statut = 'valide' AND COALESCE(statut_annonce,'publiee') IN ('publiee','reservee')")->fetchColumn();

        $ordRow = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN statut != 'annulee' THEN COALESCE(prix_total, quantite * prix_unitaire) ELSE 0 END), 0) AS gmv FROM commandes_produits")->fetch(PDO::FETCH_ASSOC);
        $summary['orders_total'] = (int)($ordRow['total'] ?? 0);
        $summary['orders_gmv'] = (float)($ordRow['gmv'] ?? 0);

        $summary['auctions_active'] = (int)$pdo->query("SELECT COUNT(*) FROM encheres WHERE statut = 'active'")->fetchColumn();
        $summary['offers_pending'] = (int)$pdo->query("SELECT COUNT(*) FROM marketplace_negociations WHERE statut = 'en_attente'")->fetchColumn();
        $summary['reviews_count'] = (int)$pdo->query('SELECT COUNT(*) FROM avis_vendeurs')->fetchColumn();

        $summary['by_family'] = $pdo->query(
            'SELECT famille_categorie, COUNT(*) AS nb, COALESCE(SUM(vues), 0) AS total_vues FROM produits GROUP BY famille_categorie ORDER BY nb DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $summary['by_order_status'] = $pdo->query(
            'SELECT statut, COUNT(*) AS nb, COALESCE(SUM(COALESCE(prix_total, quantite * prix_unitaire)), 0) AS montant FROM commandes_produits GROUP BY statut ORDER BY nb DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $summary['top_sellers'] = $pdo->query(
            "SELECT u.id_user, u.nom, u.gouvernorat, u.est_verifie,
                    (SELECT COUNT(*) FROM produits p WHERE p.id_agriculteur = u.id_user) AS nb_annonces,
                    (SELECT COUNT(*) FROM commandes_produits c WHERE c.id_vendeur = u.id_user AND c.statut = 'livree') AS nb_livrees,
                    COALESCE((SELECT ROUND(AVG(av.note), 1) FROM avis_vendeurs av WHERE av.id_vendeur = u.id_user), 0) AS note_moy
             FROM utilisateurs u
             JOIN roles r ON r.id_role = u.id_role
             WHERE r.nom_role IN ('agriculteur', 'acheteur', 'administrateur')
             ORDER BY nb_livrees DESC, nb_annonces DESC
             LIMIT 10"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('AdminCatalog::reportsSummary error: ' . $e->getMessage());
    }

    return $summary;
}

function admin_catalog_toggle_user_verification(int $targetUserId, bool $verified): bool
{
    if ($targetUserId <= 0) {
        return false;
    }

    $pdo = Database::connection();
    $stmt = $pdo->prepare('UPDATE utilisateurs SET est_verifie = ? WHERE id_user = ?');
    $stmt->execute([$verified ? 1 : 0, $targetUserId]);
    return $stmt->rowCount() > 0;
}
