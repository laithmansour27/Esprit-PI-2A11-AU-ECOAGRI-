<?php
/**
 * Idempotent CLI migration & seed script for ECOAGRI MySQL database.
 * Run once during installation/upgrade: php database/migrate.php
 */

require_once dirname(__DIR__) . '/config.php';

$pdo = config::getConnexion();

echo "Running ECOAGRI database migrations...\n";

// 1. Extension tables used by Farm & Marketplace modules
$tables = [
    'commentaires_produits' => "
        CREATE TABLE IF NOT EXISTS commentaires_produits (
            id_commentaire INT AUTO_INCREMENT PRIMARY KEY,
            id_produit INT NOT NULL,
            id_user INT NOT NULL,
            contenu TEXT NOT NULL,
            note TINYINT NULL,
            date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_prod (id_produit),
            INDEX idx_user (id_user)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'commandes_produits' => "
        CREATE TABLE IF NOT EXISTS commandes_produits (
            id_commande INT AUTO_INCREMENT PRIMARY KEY,
            id_produit INT NOT NULL,
            id_acheteur INT NOT NULL,
            id_vendeur INT NOT NULL,
            nom_produit VARCHAR(150) NOT NULL,
            quantite DECIMAL(10,2) NOT NULL DEFAULT 1,
            unite VARCHAR(20) NOT NULL DEFAULT 'kg',
            prix_unitaire DECIMAL(10,2) NOT NULL DEFAULT 0,
            prix_total DECIMAL(10,2) NULL,
            telephone VARCHAR(40) NOT NULL,
            message TEXT NULL,
            mode_retrait ENUM('retrait_ferme','livraison') NOT NULL DEFAULT 'retrait_ferme',
            adresse_livraison VARCHAR(255) NULL,
            mode_paiement VARCHAR(60) NOT NULL DEFAULT 'paiement_livraison',
            source_transaction ENUM('prix_fixe','negociation','enchere') NOT NULL DEFAULT 'prix_fixe',
            id_reference_source INT NULL,
            statut ENUM('en_attente', 'confirmee', 'en_preparation', 'prete_retrait', 'expediee', 'livree', 'annulee') NOT NULL DEFAULT 'en_attente',
            date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            date_mise_a_jour DATETIME NULL,
            INDEX idx_cp_prod (id_produit),
            INDEX idx_cp_ach (id_acheteur),
            INDEX idx_cp_vend (id_vendeur)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'produits_images' => "
        CREATE TABLE IF NOT EXISTS produits_images (
            id_image INT AUTO_INCREMENT PRIMARY KEY,
            id_produit INT NOT NULL,
            chemin_image VARCHAR(255) NOT NULL,
            est_principale TINYINT(1) NOT NULL DEFAULT 0,
            ordre INT NOT NULL DEFAULT 0,
            date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pi_prod (id_produit)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'encheres' => "
        CREATE TABLE IF NOT EXISTS encheres (
            id_enchere INT AUTO_INCREMENT PRIMARY KEY,
            id_produit INT NOT NULL UNIQUE,
            prix_depart DECIMAL(10,2) NOT NULL,
            pas_minimum DECIMAL(10,2) NOT NULL DEFAULT 5.00,
            prix_actuel DECIMAL(10,2) NOT NULL,
            date_debut DATETIME NOT NULL,
            date_fin DATETIME NOT NULL,
            statut ENUM('programmee','active','terminee','annulee') NOT NULL DEFAULT 'active',
            id_gagnant INT NULL,
            achat_confirme TINYINT(1) NOT NULL DEFAULT 0,
            date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_enc_statut (statut, date_fin)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'encheres_offres' => "
        CREATE TABLE IF NOT EXISTS encheres_offres (
            id_offre_enchere INT AUTO_INCREMENT PRIMARY KEY,
            id_enchere INT NOT NULL,
            id_produit INT NOT NULL,
            id_acheteur INT NOT NULL,
            montant DECIMAL(10,2) NOT NULL,
            date_enchere DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_eo_enchere (id_enchere, montant),
            INDEX idx_eo_acheteur (id_acheteur)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'marketplace_negociations' => "
        CREATE TABLE IF NOT EXISTS marketplace_negociations (
            id_negociation INT AUTO_INCREMENT PRIMARY KEY,
            id_produit INT NOT NULL,
            id_acheteur INT NOT NULL,
            id_vendeur INT NOT NULL,
            prix_propose DECIMAL(10,2) NOT NULL,
            quantite DECIMAL(10,2) NOT NULL DEFAULT 1.00,
            message TEXT NULL,
            statut ENUM('en_attente','acceptee','refusee','annulee','expiree') NOT NULL DEFAULT 'en_attente',
            date_reponse DATETIME NULL,
            date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_mn_prod (id_produit, statut),
            INDEX idx_mn_ach (id_acheteur),
            INDEX idx_mn_vend (id_vendeur)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'commandes_historique' => "
        CREATE TABLE IF NOT EXISTS commandes_historique (
            id_hist INT AUTO_INCREMENT PRIMARY KEY,
            id_commande INT NOT NULL,
            statut VARCHAR(30) NOT NULL,
            note VARCHAR(255) NULL,
            id_acteur INT NULL,
            date_evenement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_ch_cmd (id_commande)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'marketplace_categories' => "
        CREATE TABLE IF NOT EXISTS marketplace_categories (
            id_categorie INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(50) NOT NULL UNIQUE,
            nom VARCHAR(100) NOT NULL UNIQUE,
            icon VARCHAR(16) NOT NULL DEFAULT '🌱',
            description VARCHAR(255) NULL,
            ordre INT NOT NULL DEFAULT 0,
            est_active TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'marketplace_sous_categories' => "
        CREATE TABLE IF NOT EXISTS marketplace_sous_categories (
            id_sous_categorie INT AUTO_INCREMENT PRIMARY KEY,
            id_categorie INT NOT NULL,
            nom VARCHAR(100) NOT NULL,
            unite_defaut VARCHAR(20) NULL,
            est_personnalisable TINYINT(1) NOT NULL DEFAULT 0,
            est_active TINYINT(1) NOT NULL DEFAULT 1,
            ordre INT NOT NULL DEFAULT 0,
            UNIQUE KEY uq_msc_cat_nom (id_categorie, nom),
            INDEX idx_msc_cat (id_categorie, est_active),
            CONSTRAINT fk_msc_category FOREIGN KEY (id_categorie) REFERENCES marketplace_categories(id_categorie) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'avis_vendeurs' => "
        CREATE TABLE IF NOT EXISTS avis_vendeurs (
            id_avis INT AUTO_INCREMENT PRIMARY KEY,
            id_vendeur INT NOT NULL,
            id_acheteur INT NOT NULL,
            id_commande INT NOT NULL UNIQUE,
            note TINYINT NOT NULL,
            commentaire TEXT NULL,
            date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_av_vendeur (id_vendeur),
            INDEX idx_av_acheteur (id_acheteur)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'favoris_produits' => "
        CREATE TABLE IF NOT EXISTS favoris_produits (
            id_favori INT AUTO_INCREMENT PRIMARY KEY,
            id_user INT NOT NULL,
            id_produit INT NOT NULL,
            date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_fav_user_prod (id_user, id_produit),
            INDEX idx_fp_user (id_user),
            INDEX idx_fp_prod (id_produit)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'notifications' => "
        CREATE TABLE IF NOT EXISTS notifications (
            id_notification INT AUTO_INCREMENT PRIMARY KEY,
            id_user INT NOT NULL,
            type VARCHAR(50) NOT NULL,
            titre VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            lien VARCHAR(255) NOT NULL DEFAULT '/marketplace',
            est_lu TINYINT(1) NOT NULL DEFAULT 0,
            date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_notif_user (id_user, est_lu, date_creation)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'taches_agricoles' => "
        CREATE TABLE IF NOT EXISTS taches_agricoles (
            id_tache INT AUTO_INCREMENT PRIMARY KEY,
            titre VARCHAR(150) NOT NULL,
            description TEXT NULL,
            type_activite VARCHAR(50) NOT NULL DEFAULT 'autre',
            date_echeance DATE NOT NULL,
            priorite VARCHAR(20) NOT NULL DEFAULT 'moyenne',
            statut VARCHAR(30) NOT NULL DEFAULT 'a_faire',
            id_parcelle INT NULL,
            id_culture INT NULL,
            id_agriculteur INT NOT NULL,
            date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_taches_parcelle (id_parcelle),
            INDEX idx_taches_agri (id_agriculteur)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'depenses_agricoles' => "
        CREATE TABLE IF NOT EXISTS depenses_agricoles (
            id_depense INT AUTO_INCREMENT PRIMARY KEY,
            date_depense DATE NOT NULL,
            categorie VARCHAR(50) NOT NULL DEFAULT 'autre',
            montant DECIMAL(10,2) NOT NULL,
            description VARCHAR(255) NULL,
            id_parcelle INT NULL,
            id_culture INT NULL,
            id_agriculteur INT NOT NULL,
            date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_dep_parcelle (id_parcelle),
            INDEX idx_dep_agri (id_agriculteur)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
    'recoltes' => "
        CREATE TABLE IF NOT EXISTS recoltes (
            id_recolte INT AUTO_INCREMENT PRIMARY KEY,
            date_recolte DATE NOT NULL,
            quantite DECIMAL(10,2) NOT NULL,
            unite VARCHAR(20) NOT NULL DEFAULT 'kg',
            qualite VARCHAR(30) NOT NULL DEFAULT 'standard',
            notes TEXT NULL,
            valeur_estimee_dt DECIMAL(10,2) NULL,
            id_culture INT NULL,
            id_parcelle INT NOT NULL,
            id_agriculteur INT NOT NULL,
            date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_rec_parcelle (id_parcelle),
            INDEX idx_rec_agri (id_agriculteur)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ",
];

foreach ($tables as $name => $ddl) {
    $pdo->exec($ddl);
    echo " - Table {$name} OK\n";
}

// 2. Additive columns for base schema compatibility
$columnMigrations = [
    'utilisateurs' => [
        'telephone'           => 'ALTER TABLE utilisateurs ADD COLUMN telephone VARCHAR(30) NULL AFTER mot_de_passe',
        'photo'               => 'ALTER TABLE utilisateurs ADD COLUMN photo VARCHAR(255) NULL AFTER telephone',
        'gouvernorat'         => 'ALTER TABLE utilisateurs ADD COLUMN gouvernorat VARCHAR(80) NULL AFTER photo',
        'delegation'          => 'ALTER TABLE utilisateurs ADD COLUMN delegation VARCHAR(100) NULL AFTER gouvernorat',
        'description_vendeur' => 'ALTER TABLE utilisateurs ADD COLUMN description_vendeur TEXT NULL AFTER delegation',
        'est_verifie'         => 'ALTER TABLE utilisateurs ADD COLUMN est_verifie TINYINT(1) NOT NULL DEFAULT 0 AFTER description_vendeur',
    ],
    'produits' => [
        'description'         => 'ALTER TABLE produits ADD COLUMN description TEXT NULL AFTER categorie',
        'image'               => 'ALTER TABLE produits ADD COLUMN image VARCHAR(255) NULL AFTER unite',
        'telephone'           => 'ALTER TABLE produits ADD COLUMN telephone VARCHAR(30) NULL AFTER image',
        'localisation'        => 'ALTER TABLE produits ADD COLUMN localisation VARCHAR(100) NULL AFTER telephone',
        'disponibilite'       => "ALTER TABLE produits ADD COLUMN disponibilite VARCHAR(20) NOT NULL DEFAULT 'disponible' AFTER statut",
        'famille_categorie'   => "ALTER TABLE produits ADD COLUMN famille_categorie VARCHAR(40) NOT NULL DEFAULT 'produits_agricoles' AFTER categorie",
        'id_categorie'        => 'ALTER TABLE produits ADD COLUMN id_categorie INT NULL AFTER categorie',
        'id_sous_categorie'   => 'ALTER TABLE produits ADD COLUMN id_sous_categorie INT NULL AFTER id_categorie',
        'sous_categorie'      => 'ALTER TABLE produits ADD COLUMN sous_categorie VARCHAR(80) NULL AFTER famille_categorie',
        'type_personnalise'   => 'ALTER TABLE produits ADD COLUMN type_personnalise VARCHAR(100) NULL AFTER sous_categorie',
        'attributs_json'      => 'ALTER TABLE produits ADD COLUMN attributs_json LONGTEXT NULL AFTER description',
        'gouvernorat'         => 'ALTER TABLE produits ADD COLUMN gouvernorat VARCHAR(80) NULL AFTER localisation',
        'delegation'          => 'ALTER TABLE produits ADD COLUMN delegation VARCHAR(100) NULL AFTER gouvernorat',
        'mode_vente'          => "ALTER TABLE produits ADD COLUMN mode_vente ENUM('prix_fixe','negociable','enchere','location') NOT NULL DEFAULT 'prix_fixe' AFTER prix",
        'statut_annonce'      => "ALTER TABLE produits ADD COLUMN statut_annonce ENUM('brouillon','publiee','reservee','vendue','archivee') NOT NULL DEFAULT 'publiee' AFTER disponibilite",
        'etat_produit'        => 'ALTER TABLE produits ADD COLUMN etat_produit VARCHAR(30) NULL AFTER statut_annonce',
        'quantite_min'        => 'ALTER TABLE produits ADD COLUMN quantite_min DECIMAL(10,2) NOT NULL DEFAULT 1.00 AFTER stock',
        'livraison_disponible'=> 'ALTER TABLE produits ADD COLUMN livraison_disponible TINYINT(1) NOT NULL DEFAULT 0 AFTER delegation',
        'retrait_sur_place'   => 'ALTER TABLE produits ADD COLUMN retrait_sur_place TINYINT(1) NOT NULL DEFAULT 1 AFTER livraison_disponible',
        'modalites_livraison' => 'ALTER TABLE produits ADD COLUMN modalites_livraison VARCHAR(255) NULL AFTER retrait_sur_place',
        'vues'                => 'ALTER TABLE produits ADD COLUMN vues INT NOT NULL DEFAULT 0 AFTER modalites_livraison',
        'est_en_vedette'      => 'ALTER TABLE produits ADD COLUMN est_en_vedette TINYINT(1) NOT NULL DEFAULT 0 AFTER vues',
    ],
    'commandes_produits' => [
        'prix_total'          => 'ALTER TABLE commandes_produits ADD COLUMN prix_total DECIMAL(10,2) NULL AFTER prix_unitaire',
        'mode_retrait'        => "ALTER TABLE commandes_produits ADD COLUMN mode_retrait ENUM('retrait_ferme','livraison') NOT NULL DEFAULT 'retrait_ferme' AFTER message",
        'adresse_livraison'   => 'ALTER TABLE commandes_produits ADD COLUMN adresse_livraison VARCHAR(255) NULL AFTER mode_retrait',
        'mode_paiement'       => "ALTER TABLE commandes_produits ADD COLUMN mode_paiement VARCHAR(60) NOT NULL DEFAULT 'paiement_livraison' AFTER adresse_livraison",
        'source_transaction'  => "ALTER TABLE commandes_produits ADD COLUMN source_transaction ENUM('prix_fixe','negociation','enchere') NOT NULL DEFAULT 'prix_fixe' AFTER mode_paiement",
        'id_reference_source' => 'ALTER TABLE commandes_produits ADD COLUMN id_reference_source INT NULL AFTER source_transaction',
        'date_mise_a_jour'    => 'ALTER TABLE commandes_produits ADD COLUMN date_mise_a_jour DATETIME NULL AFTER date_creation',
    ],
    'parcelles' => [
        'surface_valeur'       => 'ALTER TABLE parcelles ADD COLUMN surface_valeur DECIMAL(10,2) NULL AFTER surface_ha',
        'unite_surface'        => "ALTER TABLE parcelles ADD COLUMN unite_surface VARCHAR(20) DEFAULT 'ha' AFTER surface_valeur",
        'id_agriculteur'       => 'ALTER TABLE parcelles ADD COLUMN id_agriculteur INT NULL AFTER id_exploitation',
        'type_sol_nom'         => 'ALTER TABLE parcelles ADD COLUMN type_sol_nom VARCHAR(100) NULL AFTER id_type_sol',
        'caracteristiques_sol' => 'ALTER TABLE parcelles ADD COLUMN caracteristiques_sol TEXT NULL AFTER type_sol_nom',
        'description'          => 'ALTER TABLE parcelles ADD COLUMN description TEXT NULL AFTER caracteristiques_sol',
        'statut_irrigation'    => "ALTER TABLE parcelles ADD COLUMN statut_irrigation VARCHAR(60) DEFAULT 'pluviale' AFTER description",
        'culture_actuelle'     => 'ALTER TABLE parcelles ADD COLUMN culture_actuelle VARCHAR(100) NULL AFTER statut_irrigation',
        'image'                => 'ALTER TABLE parcelles ADD COLUMN image VARCHAR(255) NULL AFTER culture_actuelle',
        'date_creation'        => 'ALTER TABLE parcelles ADD COLUMN date_creation DATETIME DEFAULT CURRENT_TIMESTAMP AFTER image',
    ],
    'cultures' => [
        'variete'               => 'ALTER TABLE cultures ADD COLUMN variete VARCHAR(100) NULL',
        'superficie_occupee_ha' => 'ALTER TABLE cultures ADD COLUMN superficie_occupee_ha DECIMAL(8,2) NULL',
    ],
    'irrigations' => [
        'notes'          => 'ALTER TABLE irrigations ADD COLUMN notes TEXT NULL',
        'id_agriculteur' => 'ALTER TABLE irrigations ADD COLUMN id_agriculteur INT NULL',
    ],
];

$colCheckStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
);

foreach ($columnMigrations as $table => $columns) {
    foreach ($columns as $col => $alterSql) {
        $colCheckStmt->execute([$table, $col]);
        if ((int)$colCheckStmt->fetchColumn() === 0) {
            $pdo->exec($alterSql);
            echo " - Added column {$table}.{$col}\n";
        }
    }
}

// 3. Seed roles
$pdo->exec(
    "INSERT IGNORE INTO roles (nom_role, description) VALUES
    ('agriculteur', 'Gère son exploitation, parcelles, cultures, irrigation, équipements, produits et déchets'),
    ('conseiller', 'Consulte et analyse les données agricoles, publie conseils et alertes'),
    ('administrateur', 'Gère les utilisateurs et les rôles, valide les produits, supervise la plateforme'),
    ('acheteur', 'Consulte la marketplace, recherche et commande des produits agricoles')"
);

// 4. Seed soil types
$soilSeeds = [
    ['Argileux', 'Forte rétention hydrique et minérale, compact, excellent pour céréales et oliviers.'],
    ['Limoneux', 'Très fertile, texture équilibrée et aérée, facile à travailler.'],
    ['Sableux', 'Léger, meuble, très drainant, nécessite arrosage régulier et matière organique.'],
    ['Calcaire', 'Alcalin, chaud et perméable, adapté à l’olivier et à la vigne.'],
    ['Humifère', 'Riche en humus et matière organique, excellente rétention en eau.'],
    ['Alluvial', 'Sédiments fertiles de plaines fluviales, profond et productif.'],
    ['Autre', 'Type de sol particulier ou mixte.'],
];
$soilStmt = $pdo->prepare('INSERT IGNORE INTO types_sol (nom, description) VALUES (?, ?)');
foreach ($soilSeeds as $seed) {
    $soilStmt->execute($seed);
}

// 5. Seed default water sources so irrigations FK (id_source -> sources_eau.id_source) always resolves
if ((int)$pdo->query('SELECT COUNT(*) FROM sources_eau')->fetchColumn() === 0) {
    $waterStmt = $pdo->prepare('INSERT INTO sources_eau (nom, type, capacite_m3, localisation) VALUES (?, ?, ?, ?)');
    $waterStmt->execute(['Forage / Puits principal', 'Forage', 5000.00, 'Exploitation']);
    $waterStmt->execute(['Périmètre irrigué public (GDA)', 'Canal GDA', 25000.00, 'Régional']);
    $waterStmt->execute(['Bassin de rétention pluvial', 'Bassin', 1200.00, 'Exploitation']);
    echo " - Seeded default sources_eau rows\n";
}

// 6. Seed demo accounts if missing and sync agriculteurs FK extension table
$roleIds = [];
foreach ($pdo->query('SELECT id_role, nom_role FROM roles')->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $roleIds[$r['nom_role']] = (int)$r['id_role'];
}

$demoAccounts = [
    ['Mohamed Ben Ali', 'agriculteur@ecoagri.tn', '+216 98 450 120', $roleIds['agriculteur'] ?? 1],
    ['Sonia Trabelsi', 'acheteur@ecoagri.tn', '+216 20 889 110', $roleIds['acheteur'] ?? 4],
    ['Karim Mansour', 'admin@ecoagri.tn', '+216 71 200 300', $roleIds['administrateur'] ?? 3],
    ['Dr. Fatma Chaabane', 'conseiller@ecoagri.tn', '+216 97 112 334', $roleIds['conseiller'] ?? 2],
];

$checkUser = $pdo->prepare('SELECT id_user FROM utilisateurs WHERE email = ?');
$insertUser = $pdo->prepare('INSERT INTO utilisateurs (nom, email, mot_de_passe, telephone, id_role) VALUES (?, ?, ?, ?, ?)');
foreach ($demoAccounts as [$nom, $email, $tel, $roleId]) {
    $checkUser->execute([$email]);
    if (!$checkUser->fetchColumn()) {
        $insertUser->execute([$nom, $email, password_hash('Passer123!', PASSWORD_DEFAULT), $tel, $roleId]);
        echo " - Seeded demo user {$email}\n";
    }
}

$pdo->exec('INSERT IGNORE INTO agriculteurs (id_user) SELECT id_user FROM utilisateurs');

// 7. Upgrade commandes_produits.statut ENUM & sync product/seller metadata
$stmtEnum = $pdo->query("SHOW COLUMNS FROM commandes_produits LIKE 'statut'");
$enumCol = $stmtEnum->fetch(PDO::FETCH_ASSOC);
if ($enumCol && !str_contains((string)($enumCol['Type'] ?? ''), 'livree')) {
    $pdo->exec("ALTER TABLE commandes_produits MODIFY COLUMN statut ENUM('en_attente','confirmee','en_preparation','prete_retrait','expediee','livree','annulee') NOT NULL DEFAULT 'en_attente'");
    echo " - Expanded commandes_produits.statut ENUM\n";
}

$pdo->exec("UPDATE commandes_produits SET prix_total = ROUND(quantite * prix_unitaire, 2) WHERE prix_total IS NULL");
$pdo->exec("UPDATE produits SET gouvernorat = localisation WHERE (gouvernorat IS NULL OR gouvernorat = '') AND localisation IS NOT NULL AND localisation != ''");
$pdo->exec("UPDATE produits SET statut_annonce = CASE WHEN disponibilite = 'vendu' THEN 'vendue' WHEN disponibilite = 'reserve' THEN 'reservee' ELSE 'publiee' END WHERE statut_annonce = 'publiee' AND disponibilite IN ('reserve','vendu')");
$pdo->exec("INSERT IGNORE INTO produits_images (id_produit, chemin_image, est_principale, ordre) SELECT p.id_produit, p.image, 1, 0 FROM produits p LEFT JOIN produits_images pi ON pi.id_produit = p.id_produit AND pi.chemin_image = p.image WHERE p.image IS NOT NULL AND p.image != '' AND pi.id_image IS NULL");

// Mark primary demo farmer & admin as verified accounts; leave others unverified until reviewed
$pdo->exec("UPDATE utilisateurs SET est_verifie = 1, gouvernorat = COALESCE(NULLIF(gouvernorat,''), 'Béja'), delegation = COALESCE(NULLIF(delegation,''), 'Béja Nord'), description_vendeur = COALESCE(NULLIF(description_vendeur,''), 'Exploitation agricole familiale spécialisée dans les cultures maraîchères et oléicoles du Nord-Ouest.') WHERE email = 'agriculteur@ecoagri.tn'");
$pdo->exec("UPDATE utilisateurs SET est_verifie = 1, gouvernorat = COALESCE(NULLIF(gouvernorat,''), 'Tunis') WHERE email = 'admin@ecoagri.tn'");
$pdo->exec("UPDATE notifications SET lien = REPLACE(REPLACE(lien, '&id=', '?id='), '&key=', '?key=') WHERE lien LIKE '%&id=%' OR lien LIKE '%&key=%'");

// 7B. Seed the 4 general Marketplace Categories & structured Product Types
$mainCatsSeed = [
    ['produits_agricoles', 'Produits agricoles', '🌱', 'Cultures maraîchères, fruits, céréales, olives, dattes, semences et récoltes de ferme.', 1],
    ['animaux_elevage', 'Animaux & Élevage', '🐄', 'Bovins, ovins, caprins, volaille, camélidés et élevages fermiers.', 2],
    ['equipements_agricoles', 'Équipements agricoles', '🚜', 'Tracteurs, moissonneuses, systèmes d’irrigation et matériel en vente ou location.', 3],
    ['dechets_sous_produits', 'Déchets & Sous-produits agricoles', '♻️', 'Grignons d’olive, paille, fumier, résidus de taille et biomasse valorisable.', 4],
];
$insMainCat = $pdo->prepare('INSERT IGNORE INTO marketplace_categories (code, nom, icon, description, ordre, est_active) VALUES (?, ?, ?, ?, ?, 1)');
foreach ($mainCatsSeed as $mc) {
    $insMainCat->execute($mc);
}

$catIdByCode = [];
foreach ($pdo->query('SELECT id_categorie, code FROM marketplace_categories')->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $catIdByCode[$row['code']] = (int)$row['id_categorie'];
}

$productTypesSeed = [
    'produits_agricoles' => [
        ['Fruits', 'kg', 0, 1],
        ['Légumes', 'kg', 0, 2],
        ['Tomates', 'kg', 0, 3],
        ['Pommes de terre', 'kg', 0, 4],
        ['Céréales & Grains', 'tonne', 0, 5],
        ['Olives & Produits oléicoles', 'litre', 0, 6],
        ['Dattes', 'kg', 0, 7],
        ['Oranges & Agrumes', 'kg', 0, 8],
        ['Semences', 'kg', 0, 9],
        ['Fourrage', 'botte', 0, 10],
        ['Produits laitiers & Miel', 'pièce', 0, 11],
        ['Autres produits', 'kg', 1, 99],
    ],
    'animaux_elevage' => [
        ['Bovins (Vaches & Veaux)', 'tête', 0, 1],
        ['Ovins (Moutons & Agneaux)', 'tête', 0, 2],
        ['Caprins (Chèvres)', 'tête', 0, 3],
        ['Volaille', 'pièce', 0, 4],
        ['Camélidés', 'tête', 0, 5],
        ['Autres animaux', 'tête', 1, 99],
    ],
    'equipements_agricoles' => [
        ['Tracteurs', 'pièce', 0, 1],
        ['Moissonneuses', 'pièce', 0, 2],
        ['Systèmes d’irrigation', 'pièce', 0, 3],
        ['Outillage agricole', 'pièce', 0, 4],
        ['Autres équipements', 'pièce', 1, 99],
    ],
    'dechets_sous_produits' => [
        ['Grignons d’olive', 'tonne', 0, 1],
        ['Paille', 'botte', 0, 2],
        ['Fumier', 'tonne', 0, 3],
        ['Résidus de taille', 'tonne', 0, 4],
        ['Biomasse', 'tonne', 0, 5],
        ['Autres sous-produits', 'tonne', 1, 99],
    ],
];

$insType = $pdo->prepare('INSERT IGNORE INTO marketplace_sous_categories (id_categorie, nom, unite_defaut, est_personnalisable, est_active, ordre) VALUES (?, ?, ?, ?, 1, ?)');
foreach ($productTypesSeed as $code => $types) {
    $cid = $catIdByCode[$code] ?? 0;
    if ($cid <= 0) continue;
    foreach ($types as [$tNom, $tUnit, $isCustom, $ord]) {
        $insType->execute([$cid, $tNom, $tUnit, $isCustom, $ord]);
    }
}

$typeLookup = [];
foreach ($pdo->query('SELECT id_sous_categorie, id_categorie, nom FROM marketplace_sous_categories')->fetchAll(PDO::FETCH_ASSOC) as $t) {
    $typeLookup[(int)$t['id_categorie']][$t['nom']] = (int)$t['id_sous_categorie'];
}

// 7C. Add FKs on produits if not yet created & backfill existing listings cleanly without losing data
$fkCheck = $pdo->query("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produits' AND CONSTRAINT_TYPE = 'FOREIGN KEY'")->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('fk_prod_mkt_cat', $fkCheck, true)) {
    $pdo->exec('ALTER TABLE produits ADD CONSTRAINT fk_prod_mkt_cat FOREIGN KEY (id_categorie) REFERENCES marketplace_categories(id_categorie) ON DELETE RESTRICT');
}
if (!in_array('fk_prod_mkt_subcat', $fkCheck, true)) {
    $pdo->exec('ALTER TABLE produits ADD CONSTRAINT fk_prod_mkt_subcat FOREIGN KEY (id_sous_categorie) REFERENCES marketplace_sous_categories(id_sous_categorie) ON DELETE SET NULL');
}

$existingProducts = $pdo->query('SELECT id_produit, nom, categorie, sous_categorie, id_categorie, id_sous_categorie FROM produits')->fetchAll(PDO::FETCH_ASSOC);
$updProdCat = $pdo->prepare('UPDATE produits SET id_categorie = ?, id_sous_categorie = ?, categorie = ?, famille_categorie = ?, sous_categorie = ? WHERE id_produit = ?');

$catNameByCode = [
    'produits_agricoles'    => 'Produits agricoles',
    'animaux_elevage'       => 'Animaux & Élevage',
    'equipements_agricoles' => 'Équipements agricoles',
    'dechets_sous_produits' => 'Déchets & Sous-produits agricoles',
];

foreach ($existingProducts as $ep) {
    $oldCat = trim((string)($ep['categorie'] ?? ''));
    $oldSub = trim((string)($ep['sous_categorie'] ?? ''));
    $lowNom = function_exists('mb_strtolower')
        ? mb_strtolower((string)($ep['nom'] ?? ''), 'UTF-8')
        : strtolower((string)($ep['nom'] ?? ''));

    if (in_array($oldCat, $catNameByCode, true) && !empty($ep['id_categorie']) && !empty($ep['id_sous_categorie'])) {
        continue;
    }

    $targetCode = 'produits_agricoles';
    $targetType = 'Légumes';

    if ($oldCat === 'Animaux & Élevage' || str_contains($oldCat, 'Bovin') || str_contains($oldCat, 'Ovin') || str_contains($oldCat, 'Caprin') || str_contains($oldCat, 'Volaille')) {
        $targetCode = 'animaux_elevage';
        if (str_contains($oldCat, 'Bovin')) $targetType = 'Bovins (Vaches & Veaux)';
        elseif (str_contains($oldCat, 'Caprin')) $targetType = 'Caprins (Chèvres)';
        elseif (str_contains($oldCat, 'Volaille')) $targetType = 'Volaille';
        else $targetType = 'Ovins (Moutons & Agneaux)';
    } elseif ($oldCat === 'Équipements agricoles' || str_contains($oldCat, 'Équipements')) {
        $targetCode = 'equipements_agricoles';
        $targetType = isset($typeLookup[$catIdByCode[$targetCode]][$oldSub]) ? $oldSub : 'Tracteurs';
    } elseif ($oldCat === 'Déchets & Sous-produits agricoles' || str_contains($oldCat, 'Déchets')) {
        $targetCode = 'dechets_sous_produits';
        $targetType = isset($typeLookup[$catIdByCode[$targetCode]][$oldSub]) ? $oldSub : 'Grignons d’olive';
    } else {
        $targetCode = 'produits_agricoles';
        if ($oldSub !== '' && isset($typeLookup[$catIdByCode[$targetCode]][$oldSub])) {
            $targetType = $oldSub;
        } elseif ($oldCat === 'Fruits') {
            $targetType = str_contains($lowNom, 'orange') ? 'Oranges & Agrumes' : (str_contains($lowNom, 'datte') ? 'Dattes' : 'Fruits');
        } elseif ($oldCat === 'Légumes') {
            $targetType = str_contains($lowNom, 'tomate') ? 'Tomates' : ((str_contains($lowNom, 'pomme de terre') || str_contains($lowNom, 'batat')) ? 'Pommes de terre' : 'Légumes');
        } elseif (str_contains($oldCat, 'Céréales')) {
            $targetType = 'Céréales & Grains';
        } elseif (str_contains($oldCat, 'Fourrage')) {
            $targetType = 'Fourrage';
        } elseif (str_contains($oldCat, 'laitier') || str_contains($lowNom, 'miel')) {
            $targetType = 'Produits laitiers & Miel';
        } elseif (str_contains($oldCat, 'Huiles') || str_contains($lowNom, 'huile') || str_contains($lowNom, 'olive')) {
            $targetType = 'Olives & Produits oléicoles';
        }
    }

    $cid = $catIdByCode[$targetCode];
    $sid = $typeLookup[$cid][$targetType] ?? null;
    $updProdCat->execute([$cid, $sid, $catNameByCode[$targetCode], $targetCode, $targetType, (int)$ep['id_produit']]);
}
echo " - Migrated marketplace categories (4 main categories) & existing product types OK\n";

// 8. Seed showcase marketplace listings across all 4 families when fewer than 4 products exist
$productCount = (int)$pdo->query('SELECT COUNT(*) FROM produits')->fetchColumn();
if ($productCount < 4) {
    $farmerId = (int)($pdo->query("SELECT id_user FROM utilisateurs WHERE email = 'agriculteur@ecoagri.tn' LIMIT 1")->fetchColumn() ?: 1);
    $buyerId  = (int)($pdo->query("SELECT id_user FROM utilisateurs WHERE email = 'acheteur@ecoagri.tn' LIMIT 1")->fetchColumn() ?: $farmerId);

    $seedProducts = [
        [
            'nom' => 'Tomates cerises de serre — Récolte du jour',
            'categorie' => 'Produits agricoles',
            'famille' => 'produits_agricoles',
            'sous_cat' => 'Tomates',
            'desc' => 'Tomates cerises cultivées sous serre multichapelle dans le Cap Bon, cueillette matinale et tri rigoureux.',
            'prix' => 3.40,
            'mode_vente' => 'prix_fixe',
            'stock' => 450,
            'qmin' => 10,
            'unite' => 'kg',
            'gov' => 'Nabeul',
            'del' => 'Korba',
            'tel' => '+216 98 450 120',
            'etat' => 'Frais',
            'livraison' => 1,
            'vedette' => 1,
            'attrs' => json_encode([
                'harvest_date' => date('Y-m-d', strtotime('-1 day')),
                'production_method' => 'Conventionnel',
                'quality_grade' => 'Extra / Premium',
                'estimated_quantity' => '450',
                'storage_conditions' => 'Endroit frais ventilé (10–14°C)',
                'expected_freshness' => '7 jours après récolte',
                'min_order_quantity' => '10 kg',
            ], JSON_UNESCAPED_UNICODE),
        ],
        [
            'nom' => 'Huile d’olive extra vierge Bio Chétoui (Pressée à froid)',
            'categorie' => 'Produits agricoles',
            'famille' => 'produits_agricoles',
            'sous_cat' => 'Olives & Produits oléicoles',
            'desc' => 'Première pression à froid en coopérative locale de Téboursouk. Acidité < 0.35%, lot analysé.',
            'prix' => 23.50,
            'mode_vente' => 'negociable',
            'stock' => 320,
            'qmin' => 5,
            'unite' => 'litre',
            'gov' => 'Béja',
            'del' => 'Téboursouk',
            'tel' => '+216 98 450 120',
            'etat' => 'Neuf',
            'livraison' => 1,
            'vedette' => 1,
            'attrs' => json_encode([
                'harvest_date' => date('Y-m-d', strtotime('-10 days')),
                'production_method' => 'Biologique',
                'quality_grade' => 'Extra / Premium',
                'estimated_quantity' => '320',
                'storage_conditions' => 'Cuves inox à l’abri de la lumière',
                'expected_freshness' => '18 mois',
                'min_order_quantity' => '5 litres',
            ], JSON_UNESCAPED_UNICODE),
        ],
        [
            'nom' => 'Lot de 8 Agneaux Barbarins — Élevage pâturage',
            'categorie' => 'Animaux & Élevage',
            'famille' => 'animaux_elevage',
            'sous_cat' => 'Ovins (Moutons & Agneaux)',
            'desc' => 'Agneaux race Barbarine bien suivis, alimentation mixte foin de luzerne et parcours naturels à Kairouan.',
            'prix' => 680.00,
            'mode_vente' => 'enchere',
            'stock' => 8,
            'qmin' => 1,
            'unite' => 'tête',
            'gov' => 'Kairouan',
            'del' => 'Sbikha',
            'tel' => '+216 98 450 120',
            'etat' => 'Excellent',
            'livraison' => 0,
            'vedette' => 1,
            'attrs' => json_encode([
                'animal_type' => 'Ovin (Agneau)',
                'breed' => 'Barbarine',
                'age' => '9 mois',
                'gender' => 'Mâle',
                'average_weight' => '38 kg',
                'health_info' => 'Contrôle vétérinaire complet récent',
                'number_available' => '8',
                'vaccination_info' => 'Vaccinés clavelée et entérotoxémie',
            ], JSON_UNESCAPED_UNICODE),
            'auction' => [
                'prix_depart' => 650.00,
                'pas_minimum' => 20.00,
                'date_debut' => date('Y-m-d H:i:s', strtotime('-1 day')),
                'date_fin' => date('Y-m-d H:i:s', strtotime('+2 days')),
            ],
        ],
        [
            'nom' => 'Tracteur agricole New Holland TD5.95 (Location / Vente)',
            'categorie' => 'Équipements agricoles',
            'famille' => 'equipements_agricoles',
            'sous_cat' => 'Tracteurs',
            'desc' => 'Tracteur 95 CV 4RM très bien entretenu, carnet complet. Disponible pour location à la semaine ou vente directe.',
            'prix' => 240.00,
            'mode_vente' => 'location',
            'stock' => 1,
            'qmin' => 1,
            'unite' => 'pièce',
            'gov' => 'Bizerte',
            'del' => 'Mateur',
            'tel' => '+216 98 450 120',
            'etat' => 'Excellent',
            'livraison' => 0,
            'vedette' => 1,
            'attrs' => json_encode([
                'equipment_name' => 'Tracteur 4RM 95 CV',
                'brand' => 'New Holland',
                'model' => 'TD5.95',
                'manufacturing_year' => '2021',
                'condition' => 'Excellent',
                'transaction_type' => 'Location',
                'rental_rate_day' => '240',
                'rental_rate_week' => '1450',
                'rental_rate_month' => '4900',
                'availability_schedule' => 'Disponible dès cette semaine',
            ], JSON_UNESCAPED_UNICODE),
        ],
        [
            'nom' => 'Grignons d’olive séchés — Biomasse & Compost (Sfax)',
            'categorie' => 'Déchets & Sous-produits agricoles',
            'famille' => 'dechets_sous_produits',
            'sous_cat' => 'Grignons d’olive',
            'desc' => 'Sous-produit issu d’huilerie moderne à Sfax, idéal pour chaudières biomasse ou compost organique.',
            'prix' => 160.00,
            'mode_vente' => 'negociable',
            'stock' => 25,
            'qmin' => 1,
            'unite' => 'tonne',
            'gov' => 'Sfax',
            'del' => 'El Amra',
            'tel' => '+216 98 450 120',
            'etat' => 'Bon',
            'livraison' => 1,
            'vedette' => 0,
            'attrs' => json_encode([
                'waste_type' => 'Grignons d’olive épuisés',
                'available_quantity' => '25 tonnes',
                'intended_use' => 'Biomasse / Énergie',
                'processing_condition' => 'Séché',
                'logistics_option' => 'Collecte ou livraison',
            ], JSON_UNESCAPED_UNICODE),
        ],
    ];

    $insProd = $pdo->prepare("
        INSERT INTO produits (
            nom, categorie, famille_categorie, sous_categorie, description, attributs_json,
            prix, mode_vente, stock, quantite_min, unite, telephone, localisation, gouvernorat, delegation,
            livraison_disponible, retrait_sur_place, modalites_livraison, date_publication,
            statut, disponibilite, statut_annonce, etat_produit, vues, est_en_vedette, id_agriculteur
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'Retrait à l’exploitation ou transport régional selon volume.', ?, 'valide', 'disponible', 'publiee', ?, ?, ?, ?)
    ");
    $insAuction = $pdo->prepare("
        INSERT INTO encheres (id_produit, prix_depart, pas_minimum, prix_actuel, date_debut, date_fin, statut)
        VALUES (?, ?, ?, ?, ?, ?, 'active')
    ");

    foreach ($seedProducts as $idx => $sp) {
        $insProd->execute([
            $sp['nom'], $sp['categorie'], $sp['famille'], $sp['sous_cat'], $sp['desc'], $sp['attrs'],
            $sp['prix'], $sp['mode_vente'], $sp['stock'], $sp['qmin'], $sp['unite'],
            $sp['tel'], $sp['gov'], $sp['gov'], $sp['del'], $sp['livraison'],
            date('Y-m-d H:i:s', strtotime('-' . ($idx + 1) . ' hours')),
            $sp['etat'], 15 + ($idx * 7), $sp['vedette'], $farmerId,
        ]);
        $newPid = (int)$pdo->lastInsertId();
        if (!empty($sp['auction'])) {
            $a = $sp['auction'];
            $insAuction->execute([$newPid, $a['prix_depart'], $a['pas_minimum'], $a['prix_depart'], $a['date_debut'], $a['date_fin']]);
        }
    }
    echo " - Seeded multi-category marketplace showcase products\n";
}

echo "ECOAGRI migration completed.\n";
