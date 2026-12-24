-- ECOAGRI - gestion des déchets agricoles
-- Les tables des anciens modules sont supprimées à l'import.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `alerte`;
DROP TABLE IF EXISTS `commande`;
DROP TABLE IF EXISTS `conseil`;
DROP TABLE IF EXISTS `culture`;
DROP TABLE IF EXISTS `maintenance`;
DROP TABLE IF EXISTS `irrigation`;
DROP TABLE IF EXISTS `parcelle`;
DROP TABLE IF EXISTS `produit`;
DROP TABLE IF EXISTS `source_eau`;
DROP TABLE IF EXISTS `equipement`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS `utilisateur` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `role` enum('agriculteur','acheteur','conseiller','administrateur') NOT NULL DEFAULT 'agriculteur',
  `date_creation` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `utilisateur` (`id_user`, `nom`, `email`, `mot_de_passe`, `telephone`, `role`, `date_creation`) VALUES
(1, 'laith mansour', 'laith.mansour@esprit.tn', 'laithlaith123.', '24302232', 'administrateur', '2026-11-25 16:46:12'),
(2, 'Sami Klouz', 'sami.klouz@ecoagri.com', 'sami', '21687654321', 'acheteur', '2026-11-25 16:44:29'),
(3, 'Emna Cheikh', 'emna.cheikh@ecoagri.com', 'pass123', '21655443322', 'conseiller', '2026-11-25 16:44:29'),
(4, 'Med Amine Khlifi', 'amine.khlifi@ecoagri.com', 'pass123', '21699887766', 'agriculteur', '2026-11-25 16:44:29'),
(5, 'Ons Sahli', 'ons.sahli@ecoagri.com', 'ons', '21612345678', 'agriculteur', '2026-11-25 16:44:29'),
(15, 'Mot Clair', 'clair@ecoagri.test', 'bibbib123', '20123456', 'agriculteur', '2026-11-29 11:57:26'),
(18, 'ali ali', 'ali@gmail.tn', 'aliali123.', '25417867', 'agriculteur', '2026-11-30 03:23:31');

CREATE TABLE IF NOT EXISTS `type_dechet` (
  `id_type` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  PRIMARY KEY (`id_type`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `type_dechet` (`nom`) VALUES
('Déchets verts'),
('Résidus de culture'),
('Fumier / lisier'),
('Déchets plastiques'),
('Emballages'),
('Emballages phytosanitaires'),
('Huiles / lubrifiants'),
('Médicaments vétérinaires périmés'),
('Résidus de tomates'),
('Emballages plastiques'),
('Résidus de taille (oliviers)');

CREATE TABLE IF NOT EXISTS `dechet_agricole` (
  `id_dechet` int(11) NOT NULL AUTO_INCREMENT,
  `type_dechet` varchar(100) NOT NULL,
  `quantite` decimal(10,2) DEFAULT NULL,
  `unite` varchar(20) DEFAULT NULL,
  `date_enregistrement` date DEFAULT curdate(),
  `statut` varchar(40) NOT NULL DEFAULT 'En attente',
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_dechet`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `dechet_agricole_fk_user` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `dechet_agricole_fk_type` FOREIGN KEY (`type_dechet`) REFERENCES `type_dechet` (`nom`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `dechet_agricole` (`id_dechet`, `type_dechet`, `quantite`, `unite`, `date_enregistrement`, `statut`, `id_user`) VALUES
(1, 'Résidus de tomates', 50.00, 'kg', '2026-05-21', 'En attente', 5),
(2, 'Emballages plastiques', 10.00, 'kg', '2026-05-22', 'En attente', 5),
(3, 'Résidus de taille (oliviers)', 200.00, 'kg', '2026-05-23', 'En attente', NULL);

CREATE TABLE IF NOT EXISTS `enchere` (
  `id_enchere` int(11) NOT NULL AUTO_INCREMENT,
  `type_dechet` varchar(100) NOT NULL,
  `quantite` decimal(10,2) NOT NULL,
  `prix_depart` decimal(10,2) NOT NULL,
  `vendeur` varchar(100) NOT NULL,
  `start_ms` bigint(20) NOT NULL,
  `end_ms` bigint(20) NOT NULL,
  `statut` enum('active','ended') DEFAULT 'active',
  `id_user` int(11) DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_enchere`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `enchere_fk_user` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `offre` (
  `id_offre` int(11) NOT NULL AUTO_INCREMENT,
  `id_enchere` int(11) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `nom_encherisseur` varchar(100) NOT NULL,
  `time_ms` bigint(20) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_offre`),
  KEY `id_enchere` (`id_enchere`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `offre_fk_enchere` FOREIGN KEY (`id_enchere`) REFERENCES `enchere` (`id_enchere`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `offre_fk_user` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `entreprise_traitement` (
  `id_entreprise` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(150) NOT NULL,
  `specialites` varchar(255) NOT NULL,
  `region` varchar(150) DEFAULT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_entreprise`),
  KEY `idx_entreprise_traitement_actif_nom` (`actif`, `nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `entreprise_traitement`
  (`id_entreprise`, `nom`, `specialites`, `region`, `telephone`, `email`, `adresse`, `actif`) VALUES
(1, 'DEMO - Valorisation organique', 'Compostage, Méthanisation', 'Exemple fictif - à remplacer', NULL, NULL, NULL, 1),
(2, 'DEMO - Recyclage agricole', 'Recyclage, Réutilisation', 'Exemple fictif - à remplacer', NULL, NULL, NULL, 1),
(3, 'DEMO - Collecte spécialisée', 'Collecte spécialisée', 'Exemple fictif - à remplacer', NULL, NULL, NULL, 1),
(4, 'DEMO - Stockage temporaire', 'Stockage temporaire', 'Exemple fictif - à remplacer', NULL, NULL, NULL, 1);

CREATE TABLE IF NOT EXISTS `suivi_dechet` (
  `id_suivi` int(11) NOT NULL AUTO_INCREMENT,
  `id_dechet` int(11) NOT NULL,
  `id_entreprise` int(11) DEFAULT NULL,
  `filiere` varchar(60) NOT NULL,
  `responsable_id_user` int(11) DEFAULT NULL,
  `date_limite` date NOT NULL,
  `lieu_stockage` varchar(255) DEFAULT NULL,
  `organisme_traitement` varchar(150) DEFAULT NULL,
  `date_collecte` date DEFAULT NULL,
  `statut` enum('Planifié','En cours','Terminé') NOT NULL DEFAULT 'Planifié',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_modification` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_suivi`),
  UNIQUE KEY `uq_suivi_dechet` (`id_dechet`),
  KEY `idx_suivi_entreprise` (`id_entreprise`),
  KEY `idx_suivi_responsable` (`responsable_id_user`),
  CONSTRAINT `suivi_dechet_fk_dechet` FOREIGN KEY (`id_dechet`) REFERENCES `dechet_agricole` (`id_dechet`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `suivi_dechet_fk_entreprise` FOREIGN KEY (`id_entreprise`) REFERENCES `entreprise_traitement` (`id_entreprise`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `suivi_dechet_fk_user` FOREIGN KEY (`responsable_id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
