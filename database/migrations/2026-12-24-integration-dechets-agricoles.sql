-- Intégration du module Déchets agricoles au schéma partagé ECOAGRI.
-- À exécuter UNE fois sur une base ecoagri existante.
-- Les tables dechets et offres restent les tables communes existantes.
-- Le script est relançable sous MariaDB / XAMPP.

SET NAMES utf8mb4;

ALTER TABLE dechets
  ADD COLUMN IF NOT EXISTS date_enregistrement DATE NULL,
  ADD COLUMN IF NOT EXISTS statut VARCHAR(40) NOT NULL DEFAULT 'En attente',
  ADD INDEX IF NOT EXISTS idx_dechets_agriculteur (id_agriculteur);

CREATE TABLE IF NOT EXISTS types_dechets (
  id_type_dechet INT AUTO_INCREMENT PRIMARY KEY,
  nom            VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entreprises_traitement (
  id_entreprise INT AUTO_INCREMENT PRIMARY KEY,
  nom           VARCHAR(150) NOT NULL,
  specialites   VARCHAR(255) NOT NULL,
  region        VARCHAR(150),
  telephone     VARCHAR(30),
  email         VARCHAR(150),
  adresse       VARCHAR(255),
  actif         TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS suivis_dechets (
  id_suivi             INT AUTO_INCREMENT PRIMARY KEY,
  id_dechet            INT NOT NULL UNIQUE,
  id_entreprise        INT NULL,
  filiere              VARCHAR(60) NOT NULL,
  responsable_id_user  INT NULL,
  date_limite          DATE NOT NULL,
  lieu_stockage        VARCHAR(255),
  organisme_traitement VARCHAR(150),
  statut               VARCHAR(30) NOT NULL DEFAULT 'Planifié',
  date_collecte        DATE NULL,
  FOREIGN KEY (id_dechet)           REFERENCES dechets(id_dechet) ON DELETE CASCADE,
  FOREIGN KEY (id_entreprise)       REFERENCES entreprises_traitement(id_entreprise) ON DELETE SET NULL,
  FOREIGN KEY (responsable_id_user) REFERENCES utilisateurs(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS encheres_dechets (
  id_enchere      INT AUTO_INCREMENT PRIMARY KEY,
  id_dechet       INT NOT NULL UNIQUE,
  prix_depart     DECIMAL(10,2) NOT NULL,
  vendeur         VARCHAR(100) NOT NULL,
  start_ms        BIGINT UNSIGNED NOT NULL,
  end_ms          BIGINT UNSIGNED NOT NULL,
  statut          ENUM('active','ended') NOT NULL DEFAULT 'active',
  id_agriculteur  INT NOT NULL,
  INDEX idx_encheres_dechets_fin (end_ms),
  FOREIGN KEY (id_dechet) REFERENCES dechets(id_dechet) ON DELETE CASCADE,
  FOREIGN KEY (id_agriculteur) REFERENCES agriculteurs(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS offres_encheres_dechets (
  id_offre       INT AUTO_INCREMENT PRIMARY KEY,
  id_enchere     INT NOT NULL,
  montant        DECIMAL(10,2) NOT NULL,
  time_ms        BIGINT UNSIGNED NOT NULL,
  id_agriculteur INT NOT NULL,
  INDEX idx_offres_encheres_dechets_montant (id_enchere, montant),
  FOREIGN KEY (id_enchere) REFERENCES encheres_dechets(id_enchere) ON DELETE CASCADE,
  FOREIGN KEY (id_agriculteur) REFERENCES agriculteurs(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;
