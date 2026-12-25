-- ECOAGRI database schema (MySQL / MariaDB, InnoDB, utf8mb4)
-- Legend: [CONFIRMÉ] = stated in the project's diagrams.
--         [À CONFIRMER] = assumed so the app can work; validate with the tutor.
-- Marketplace roles: seller (agriculteur), buyer (acheteur), administrator.
-- No permissions table yet: the deck defines Rôle(id_role, nom_role, description) only.

CREATE DATABASE IF NOT EXISTS ecoagri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecoagri;

-- ===== Marketplace accounts =====
CREATE TABLE roles (
  id_role     INT AUTO_INCREMENT PRIMARY KEY,
  nom_role    VARCHAR(50)  NOT NULL UNIQUE,
  description VARCHAR(255)
) ENGINE=InnoDB;

-- Role 1-N Utilisateur [CONFIRMÉ by the deck's user-management slide]
CREATE TABLE utilisateurs (
  id_user       INT AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe  VARCHAR(255) NOT NULL,          -- password_hash(), never plain text
  telephone     VARCHAR(30),
  id_role       INT NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_role) REFERENCES roles(id_role)
) ENGINE=InnoDB;

-- Agriculteur as a 1-1 extension of Utilisateur [À CONFIRMER: no attributes defined]
CREATE TABLE agriculteurs (
  id_user INT PRIMARY KEY,
  FOREIGN KEY (id_user) REFERENCES utilisateurs(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Marketplace seller business details.
CREATE TABLE exploitations (
  id_exploitation INT AUTO_INCREMENT PRIMARY KEY,
  nom             VARCHAR(120) NOT NULL,
  localisation    VARCHAR(150),
  id_agriculteur  INT NOT NULL,
  FOREIGN KEY (id_agriculteur) REFERENCES agriculteurs(id_user)
) ENGINE=InnoDB;

-- ===== Marketplace =====
-- 4 General Marketplace Categories + Manageable Product Types (Subcategories)
CREATE TABLE marketplace_categories (
  id_categorie INT AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(50) NOT NULL UNIQUE,
  nom          VARCHAR(100) NOT NULL UNIQUE,
  icon         VARCHAR(16) NOT NULL DEFAULT '🌱',
  description  VARCHAR(255) NULL,
  ordre        INT NOT NULL DEFAULT 0,
  est_active   TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE marketplace_sous_categories (
  id_sous_categorie   INT AUTO_INCREMENT PRIMARY KEY,
  id_categorie        INT NOT NULL,
  nom                 VARCHAR(100) NOT NULL,
  unite_defaut        VARCHAR(20) NULL,
  est_personnalisable TINYINT(1) NOT NULL DEFAULT 0,
  est_active          TINYINT(1) NOT NULL DEFAULT 1,
  ordre               INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_msc_cat_nom (id_categorie, nom),
  FOREIGN KEY (id_categorie) REFERENCES marketplace_categories(id_categorie) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Produit 1-N Commande [deck].
CREATE TABLE produits (
  id_produit           INT AUTO_INCREMENT PRIMARY KEY,
  nom                  VARCHAR(120) NOT NULL,
  categorie            VARCHAR(60),
  id_categorie         INT NULL,
  id_sous_categorie    INT NULL,
  famille_categorie    VARCHAR(40) NOT NULL DEFAULT 'produits_agricoles',
  sous_categorie       VARCHAR(80) NULL,
  type_personnalise    VARCHAR(100) NULL,
  description          TEXT,
  attributs_json       LONGTEXT NULL,
  prix                 DECIMAL(10,2) NOT NULL,
  mode_vente           ENUM('prix_fixe','negociable','enchere','location') NOT NULL DEFAULT 'prix_fixe',
  stock                DECIMAL(10,2) NOT NULL DEFAULT 0,
  quantite_min         DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  unite                VARCHAR(20),
  image                VARCHAR(255) NULL,
  telephone            VARCHAR(30) NULL,
  localisation         VARCHAR(100) NULL,
  gouvernorat          VARCHAR(80) NULL,
  delegation           VARCHAR(100) NULL,
  livraison_disponible TINYINT(1) NOT NULL DEFAULT 0,
  retrait_sur_place    TINYINT(1) NOT NULL DEFAULT 1,
  modalites_livraison  VARCHAR(255) NULL,
  vues                 INT NOT NULL DEFAULT 0,
  est_en_vedette       TINYINT(1) NOT NULL DEFAULT 0,
  date_publication     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut               ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'valide',
  disponibilite        VARCHAR(20) NOT NULL DEFAULT 'disponible',
  statut_annonce       ENUM('brouillon','publiee','reservee','vendue','archivee') NOT NULL DEFAULT 'publiee',
  etat_produit         VARCHAR(30) NULL,
  id_agriculteur       INT NOT NULL,
  FOREIGN KEY (id_agriculteur) REFERENCES agriculteurs(id_user),
  FOREIGN KEY (id_categorie) REFERENCES marketplace_categories(id_categorie) ON DELETE RESTRICT,
  FOREIGN KEY (id_sous_categorie) REFERENCES marketplace_sous_categories(id_sous_categorie) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE produits_images (
  id_image       INT AUTO_INCREMENT PRIMARY KEY,
  id_produit     INT NOT NULL,
  chemin_image   VARCHAR(255) NOT NULL,
  est_principale TINYINT(1) NOT NULL DEFAULT 0,
  ordre          INT NOT NULL DEFAULT 0,
  date_ajout     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pi_prod (id_produit)
) ENGINE=InnoDB;

CREATE TABLE encheres (
  id_enchere     INT AUTO_INCREMENT PRIMARY KEY,
  id_produit     INT NOT NULL UNIQUE,
  prix_depart    DECIMAL(10,2) NOT NULL,
  pas_minimum    DECIMAL(10,2) NOT NULL DEFAULT 5.00,
  prix_actuel    DECIMAL(10,2) NOT NULL,
  date_debut     DATETIME NOT NULL,
  date_fin       DATETIME NOT NULL,
  statut         ENUM('programmee','active','terminee','annulee') NOT NULL DEFAULT 'active',
  id_gagnant     INT NULL,
  achat_confirme TINYINT(1) NOT NULL DEFAULT 0,
  date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE encheres_offres (
  id_offre_enchere INT AUTO_INCREMENT PRIMARY KEY,
  id_enchere       INT NOT NULL,
  id_produit       INT NOT NULL,
  id_acheteur      INT NOT NULL,
  montant          DECIMAL(10,2) NOT NULL,
  date_enchere     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE marketplace_negociations (
  id_negociation INT AUTO_INCREMENT PRIMARY KEY,
  id_produit     INT NOT NULL,
  id_acheteur    INT NOT NULL,
  id_vendeur     INT NOT NULL,
  prix_propose   DECIMAL(10,2) NOT NULL,
  quantite       DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  message        TEXT NULL,
  statut         ENUM('en_attente','acceptee','refusee','annulee','expiree') NOT NULL DEFAULT 'en_attente',
  date_reponse   DATETIME NULL,
  date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE avis_vendeurs (
  id_avis       INT AUTO_INCREMENT PRIMARY KEY,
  id_vendeur    INT NOT NULL,
  id_acheteur   INT NOT NULL,
  id_commande   INT NOT NULL UNIQUE,
  note          TINYINT NOT NULL,
  commentaire   TEXT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE favoris_produits (
  id_favori  INT AUTO_INCREMENT PRIMARY KEY,
  id_user    INT NOT NULL,
  id_produit INT NOT NULL,
  date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fav_user_prod (id_user, id_produit)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id_notification INT AUTO_INCREMENT PRIMARY KEY,
  id_user         INT NOT NULL,
  type            VARCHAR(50) NOT NULL,
  titre           VARCHAR(150) NOT NULL,
  message         TEXT NOT NULL,
  lien            VARCHAR(255) NOT NULL DEFAULT '/marketplace',
  est_lu          TINYINT(1) NOT NULL DEFAULT 0,
  date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE commandes (
  id_commande   INT AUTO_INCREMENT PRIMARY KEY,
  quantite      DECIMAL(10,2) NOT NULL,
  date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut        VARCHAR(30) NOT NULL DEFAULT 'en_attente',
  id_acheteur   INT NOT NULL,                -- the Agriculteur who orders
  id_produit    INT NOT NULL,
  FOREIGN KEY (id_acheteur) REFERENCES agriculteurs(id_user),
  FOREIGN KEY (id_produit)  REFERENCES produits(id_produit)
) ENGINE=InnoDB;

-- ===== Seed data: roles =====
INSERT INTO roles (nom_role, description) VALUES
  ('agriculteur',    'Publie et gère ses annonces sur la Marketplace agricole'),
  ('administrateur', 'Gère les utilisateurs et les rôles, valide les produits, supervise la plateforme'),
  ('acheteur',       'Consulte la marketplace, recherche et commande des produits agricoles');

-- ===== Exemples de produits marketplace (Légumes, Bovins, Ovins, Fruits, Céréales...) =====
-- Note: les produits seront rattachés à un compte agriculteur créé
-- INSERT INTO produits (nom, categorie, description, prix, stock, unite, statut, id_agriculteur) VALUES ...
