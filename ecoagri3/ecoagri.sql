-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : jeu. 26 nov. 2026 à 09:50
-- Version du serveur : 10.11.16-MariaDB
-- Version de PHP : 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `ecoagri`
--

-- --------------------------------------------------------

--
-- Structure de la table `alerte`
--

CREATE TABLE `alerte` (
  `id_alerte` int(11) NOT NULL,
  `message` text NOT NULL,
  `niveau` enum('info','avertissement','critique') DEFAULT 'info',
  `date_alerte` datetime DEFAULT current_timestamp(),
  `localisation` varchar(255) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `alerte`
--

INSERT INTO `alerte` (`id_alerte`, `message`, `niveau`, `date_alerte`, `localisation`, `id_user`) VALUES
(1, 'Risque élevé de mildiou dû à l\'humidité.', 'critique', '2026-11-25 16:44:29', 'Bizerte', 4),
(2, 'Vague de chaleur prévue. Augmentez l\'irrigation.', 'avertissement', '2026-11-25 16:44:29', 'Nabeul', 4),
(3, 'Nouveau conseil disponible sur la plateforme.', 'info', '2026-11-25 16:44:29', NULL, 3);

-- --------------------------------------------------------

--
-- Structure de la table `commande`
--

CREATE TABLE `commande` (
  `id_commande` int(11) NOT NULL,
  `quantite` int(11) NOT NULL,
  `date_commande` datetime DEFAULT current_timestamp(),
  `statut` enum('en attente','confirmée','livrée','annulée') DEFAULT 'en attente',
  `nom_acheteur` varchar(100) DEFAULT NULL,
  `id_produit` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `commande`
--

INSERT INTO `commande` (`id_commande`, `quantite`, `date_commande`, `statut`, `nom_acheteur`, `id_produit`, `id_user`) VALUES
(1, 10, '2026-05-18 10:30:00', 'livrée', 'Sami Klouz', 1, 2),
(2, 50, '2026-05-19 14:15:00', 'confirmée', 'Sami Klouz', 2, 2),
(3, 5, '2026-05-22 09:00:00', 'en attente', 'Restauration Locale', 3, 2);

-- --------------------------------------------------------

--
-- Structure de la table `conseil`
--

CREATE TABLE `conseil` (
  `id_conseil` int(11) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `contenu` text NOT NULL,
  `date_publication` datetime DEFAULT current_timestamp(),
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `conseil`
--

INSERT INTO `conseil` (`id_conseil`, `titre`, `contenu`, `date_publication`, `id_user`) VALUES
(1, 'Optimiser le goutte-à-goutte', 'Arroser tôt le matin ou tard le soir pour éviter l\'évaporation.', '2026-11-25 16:44:29', 3),
(2, 'Rotation des cultures', 'Ne plantez pas des solanacées (tomates, piments) au même endroit deux années de suite.', '2026-11-25 16:44:29', 3),
(3, 'Compostage des déchets verts', 'Mélangez les déchets verts et bruns pour obtenir un compost riche en nutriments.', '2026-11-25 16:44:29', 4);

-- --------------------------------------------------------

--
-- Structure de la table `culture`
--

CREATE TABLE `culture` (
  `id_culture` int(11) NOT NULL,
  `nom_culture` varchar(100) NOT NULL,
  `date_semis` date DEFAULT NULL,
  `date_recolte_prevue` date DEFAULT NULL,
  `statut` enum('planifiée','en cours','récoltée') DEFAULT 'planifiée',
  `id_parcelle` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `culture`
--

INSERT INTO `culture` (`id_culture`, `nom_culture`, `date_semis`, `date_recolte_prevue`, `statut`, `id_parcelle`) VALUES
(1, 'Tomates', '2026-03-15', '2026-07-20', 'en cours', 1),
(2, 'Pommes de terre', '2026-02-10', '2026-06-01', 'récoltée', 1),
(3, 'Fraises', '2025-10-05', '2026-04-15', 'en cours', 2),
(4, 'Blé dur', '2026-11-01', '2027-06-30', 'planifiée', 3);

-- --------------------------------------------------------

--
-- Structure de la table `dechet_agricole`
--

CREATE TABLE `dechet_agricole` (
  `id_dechet` int(11) NOT NULL,
  `type_dechet` varchar(100) NOT NULL,
  `quantite` decimal(10,2) DEFAULT NULL,
  `unite` varchar(20) DEFAULT NULL,
  `date_enregistrement` date DEFAULT curdate(),
  `statut` enum('collecté','trié','recyclé','valorisé') DEFAULT 'collecté',
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `dechet_agricole`
--

INSERT INTO `dechet_agricole` (`id_dechet`, `type_dechet`, `quantite`, `unite`, `date_enregistrement`, `statut`, `id_user`) VALUES
(1, 'Résidus de tomates', 50.00, 'kg', '2026-05-21', 'trié', 5),
(2, 'Emballages plastiques', 10.00, 'kg', '2026-05-22', 'collecté', 5),
(3, 'Résidus de taille (oliviers)', 200.00, 'kg', '2026-05-23', 'valorisé', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `equipement`
--

CREATE TABLE `equipement` (
  `id_equipement` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `type` varchar(100) DEFAULT NULL,
  `date_achat` date DEFAULT NULL,
  `etat` enum('en service','en maintenance','hors service') DEFAULT 'en service',
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `equipement`
--

INSERT INTO `equipement` (`id_equipement`, `nom`, `type`, `date_achat`, `etat`, `id_user`) VALUES
(1, 'Tracteur John Deere', 'Véhicule', '2020-04-15', 'en service', 5),
(2, 'Système d\'irrigation GAG', 'Irrigation', '2023-02-10', 'en maintenance', 5),
(3, 'Drone de surveillance', 'Technologie', '2025-01-20', 'en service', 3);

-- --------------------------------------------------------

--
-- Structure de la table `irrigation`
--

CREATE TABLE `irrigation` (
  `id_irrigation` int(11) NOT NULL,
  `date` date NOT NULL,
  `volume_m3` decimal(10,2) DEFAULT NULL,
  `methode` enum('goutte-à-goutte','aspersion','gravitaire','manuel') NOT NULL,
  `duree_min` int(11) DEFAULT NULL,
  `nom_parcelle` varchar(100) DEFAULT NULL,
  `id_parcelle` int(11) DEFAULT NULL,
  `id_source` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `irrigation`
--

INSERT INTO `irrigation` (`id_irrigation`, `date`, `volume_m3`, `methode`, `duree_min`, `nom_parcelle`, `id_parcelle`, `id_source`) VALUES
(1, '2026-05-10', 45.50, 'goutte-à-goutte', 120, 'Parcelle Nord', 1, 1),
(2, '2026-05-12', 30.00, 'aspersion', 60, 'Parcelle Sud', 2, 2),
(3, '2026-05-15', 150.00, 'gravitaire', 240, 'Champ Ouest', 3, 3),
(4, '2026-05-20', 25.00, 'goutte-à-goutte', 90, 'Parcelle Nord', 1, 1);

-- --------------------------------------------------------

--
-- Structure de la table `maintenance`
--

CREATE TABLE `maintenance` (
  `id_maintenance` int(11) NOT NULL,
  `date_maintenance` date NOT NULL,
  `description` text DEFAULT NULL,
  `cout` decimal(10,2) DEFAULT NULL,
  `id_equipement` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `maintenance`
--

INSERT INTO `maintenance` (`id_maintenance`, `date_maintenance`, `description`, `cout`, `id_equipement`) VALUES
(1, '2026-04-10', 'Vidange et changement des filtres', 250.00, 1),
(2, '2026-05-15', 'Remplacement d\'une vanne défectueuse', 85.50, 2);

-- --------------------------------------------------------

--
-- Structure de la table `parcelle`
--

CREATE TABLE `parcelle` (
  `id_parcelle` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `surface_ha` decimal(10,2) NOT NULL,
  `localisation` varchar(255) DEFAULT NULL,
  `type_sol` varchar(100) DEFAULT NULL,
  `nom_agriculteur` varchar(100) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `parcelle`
--

INSERT INTO `parcelle` (`id_parcelle`, `nom`, `surface_ha`, `localisation`, `type_sol`, `nom_agriculteur`, `id_user`) VALUES
(1, 'Parcelle Nord', 5.50, 'Bizerte', 'Argileux', 'Ons Sahli', 5),
(2, 'Parcelle Sud', 3.20, 'Nabeul', 'Sableux', 'Ons Sahli', 5),
(3, 'Champ Ouest', 10.00, 'Béja', 'Limoneux', 'Yassine Tijeni', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `produit`
--

CREATE TABLE `produit` (
  `id_produit` int(11) NOT NULL,
  `nom` varchar(150) NOT NULL,
  `categorie` varchar(100) DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `unite` varchar(20) DEFAULT NULL,
  `nom_agriculteur` varchar(100) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `valide` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `produit`
--

INSERT INTO `produit` (`id_produit`, `nom`, `categorie`, `prix`, `stock`, `unite`, `nom_agriculteur`, `id_user`, `valide`) VALUES
(1, 'Tomates Bio', 'Légumes', 2.50, 100, 'kg', 'Ons Sahli', 5, 1),
(2, 'Pommes de terre', 'Légumes', 1.20, 500, 'kg', 'Ons Sahli', 5, 1),
(3, 'Fraises fraîches', 'Fruits', 6.00, 50, 'kg', 'Ons Sahli', 5, 1),
(4, 'Miel de thym', 'Produits transformés', 25.00, 20, 'litre', 'Yassine Tijeni', NULL, 0);

-- --------------------------------------------------------

--
-- Structure de la table `source_eau`
--

CREATE TABLE `source_eau` (
  `id_source` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `type` enum('puits','forage','rivière','barrage','réseau') NOT NULL,
  `capacite_m3` decimal(12,2) DEFAULT NULL,
  `localisation` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `source_eau`
--

INSERT INTO `source_eau` (`id_source`, `nom`, `type`, `capacite_m3`, `localisation`) VALUES
(1, 'Puits Principal', 'puits', 500.00, 'Bizerte'),
(2, 'Forage Profond', 'forage', 1500.00, 'Nabeul'),
(3, 'Barrage Local', 'barrage', 10000.00, 'Béja');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_user` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `role` enum('agriculteur','acheteur','conseiller','administrateur') NOT NULL DEFAULT 'agriculteur',
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_user`, `nom`, `email`, `mot_de_passe`, `telephone`, `role`, `date_creation`) VALUES
(1, 'laih mansour', 'laith.mansour@esprit.tn ', 'laith ', '24302232', 'administrateur', '2026-11-25 16:46:12'),
(2, 'Sami Klouz', 'sami.klouz@ecoagri.com', 'pass123', '21687654321', 'acheteur', '2026-11-25 16:44:29'),
(3, 'Emna Cheikh', 'emna.cheikh@ecoagri.com', 'pass123', '21655443322', 'conseiller', '2026-11-25 16:44:29'),
(4, 'Med Amine Khlifi', 'amine.khlifi@ecoagri.com', 'pass123', '21699887766', 'agriculteur', '2026-11-25 16:44:29'),
(5, 'Ons Sahli', 'ons.sahli@ecoagri.com', 'pass123', '21612345678', 'agriculteur', '2026-11-25 16:44:29');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `alerte`
--
ALTER TABLE `alerte`
  ADD PRIMARY KEY (`id_alerte`),
  ADD KEY `id_user` (`id_user`);

--
-- Index pour la table `commande`
--
ALTER TABLE `commande`
  ADD PRIMARY KEY (`id_commande`),
  ADD KEY `id_produit` (`id_produit`),
  ADD KEY `id_user` (`id_user`);

--
-- Index pour la table `conseil`
--
ALTER TABLE `conseil`
  ADD PRIMARY KEY (`id_conseil`),
  ADD KEY `id_user` (`id_user`);

--
-- Index pour la table `culture`
--
ALTER TABLE `culture`
  ADD PRIMARY KEY (`id_culture`),
  ADD KEY `id_parcelle` (`id_parcelle`);

--
-- Index pour la table `dechet_agricole`
--
ALTER TABLE `dechet_agricole`
  ADD PRIMARY KEY (`id_dechet`),
  ADD KEY `id_user` (`id_user`);

--
-- Index pour la table `equipement`
--
ALTER TABLE `equipement`
  ADD PRIMARY KEY (`id_equipement`),
  ADD KEY `id_user` (`id_user`);

--
-- Index pour la table `irrigation`
--
ALTER TABLE `irrigation`
  ADD PRIMARY KEY (`id_irrigation`),
  ADD KEY `id_source` (`id_source`),
  ADD KEY `id_parcelle` (`id_parcelle`);

--
-- Index pour la table `maintenance`
--
ALTER TABLE `maintenance`
  ADD PRIMARY KEY (`id_maintenance`),
  ADD KEY `id_equipement` (`id_equipement`);

--
-- Index pour la table `parcelle`
--
ALTER TABLE `parcelle`
  ADD PRIMARY KEY (`id_parcelle`),
  ADD KEY `id_user` (`id_user`);

--
-- Index pour la table `produit`
--
ALTER TABLE `produit`
  ADD PRIMARY KEY (`id_produit`),
  ADD KEY `id_user` (`id_user`);

--
-- Index pour la table `source_eau`
--
ALTER TABLE `source_eau`
  ADD PRIMARY KEY (`id_source`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `alerte`
--
ALTER TABLE `alerte`
  MODIFY `id_alerte` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `commande`
--
ALTER TABLE `commande`
  MODIFY `id_commande` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `conseil`
--
ALTER TABLE `conseil`
  MODIFY `id_conseil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `culture`
--
ALTER TABLE `culture`
  MODIFY `id_culture` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `dechet_agricole`
--
ALTER TABLE `dechet_agricole`
  MODIFY `id_dechet` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `equipement`
--
ALTER TABLE `equipement`
  MODIFY `id_equipement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `irrigation`
--
ALTER TABLE `irrigation`
  MODIFY `id_irrigation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id_maintenance` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `parcelle`
--
ALTER TABLE `parcelle`
  MODIFY `id_parcelle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `produit`
--
ALTER TABLE `produit`
  MODIFY `id_produit` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `source_eau`
--
ALTER TABLE `source_eau`
  MODIFY `id_source` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `alerte`
--
ALTER TABLE `alerte`
  ADD CONSTRAINT `alerte_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `commande`
--
ALTER TABLE `commande`
  ADD CONSTRAINT `commande_ibfk_1` FOREIGN KEY (`id_produit`) REFERENCES `produit` (`id_produit`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `commande_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `conseil`
--
ALTER TABLE `conseil`
  ADD CONSTRAINT `conseil_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `culture`
--
ALTER TABLE `culture`
  ADD CONSTRAINT `culture_ibfk_1` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelle` (`id_parcelle`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `dechet_agricole`
--
ALTER TABLE `dechet_agricole`
  ADD CONSTRAINT `dechet_agricole_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `equipement`
--
ALTER TABLE `equipement`
  ADD CONSTRAINT `equipement_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `irrigation`
--
ALTER TABLE `irrigation`
  ADD CONSTRAINT `irrigation_ibfk_1` FOREIGN KEY (`id_source`) REFERENCES `source_eau` (`id_source`) ON UPDATE CASCADE,
  ADD CONSTRAINT `irrigation_ibfk_2` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelle` (`id_parcelle`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `maintenance`
--
ALTER TABLE `maintenance`
  ADD CONSTRAINT `maintenance_ibfk_1` FOREIGN KEY (`id_equipement`) REFERENCES `equipement` (`id_equipement`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `parcelle`
--
ALTER TABLE `parcelle`
  ADD CONSTRAINT `parcelle_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `produit`
--
ALTER TABLE `produit`
  ADD CONSTRAINT `produit_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;
-- ============================================================
-- ECOAGRI - Migration : liaison BD <-> modules
-- Compatible MariaDB 10.x / MySQL 8 - exécutable plusieurs fois
-- ============================================================

-- 1. Parcelles et cultures : valeurs utilisées par l'interface
ALTER TABLE `culture`
  MODIFY `statut` ENUM('planifiée','en cours','récoltée','En croissance','Prêt à récolter','Récolté') DEFAULT 'planifiée';

-- 2. Équipements : ajout des libellés de l'interface
ALTER TABLE `equipement`
  MODIFY `etat` ENUM('en service','en maintenance','hors service','Opérationnel','En maintenance','En panne') DEFAULT 'en service';

-- 3. Déchets agricoles : ajout des statuts de l'interface
ALTER TABLE `dechet_agricole`
  MODIFY `statut` ENUM('collecté','trié','recyclé','valorisé','En attente','Tri','Recyclage','Valorisation') DEFAULT 'collecté';

-- 4. Irrigation : types de source et méthodes de l'interface
ALTER TABLE `source_eau`
  MODIFY `type` ENUM('puits','forage','rivière','barrage','réseau','Puits','Forage','Barrage','Rivière','Réseau public') NOT NULL;

ALTER TABLE `irrigation`
  MODIFY `methode` ENUM('goutte-à-goutte','aspersion','gravitaire','manuel','Goutte-à-goutte','Aspersion','Gravitaire','Manuel') NOT NULL;

-- Une irrigation peut survivre à la suppression de sa source d'eau
ALTER TABLE `irrigation`
  MODIFY `id_source` INT(11) DEFAULT NULL;

-- 5. Maintenance : type de maintenance (Préventive / Curative / Contrôle)
ALTER TABLE `maintenance`
  ADD COLUMN IF NOT EXISTS `type_maintenance` VARCHAR(50) DEFAULT NULL AFTER `date_maintenance`;

-- 6. Marketplace : localisation + date de publication pour les annonces
ALTER TABLE `produit`
  ADD COLUMN IF NOT EXISTS `localisation` VARCHAR(255) DEFAULT NULL AFTER `nom_agriculteur`,
  ADD COLUMN IF NOT EXISTS `date_publication_ms` BIGINT(20) DEFAULT NULL AFTER `valide`;

-- 7. Types de déchets personnalisés
CREATE TABLE IF NOT EXISTS `type_dechet` (
  `id_type` INT(11) NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_type`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Enchères de déchets (les timestamps sont stockés en ms pour éviter
--    tout décalage de fuseau horaire entre PHP et le navigateur)
CREATE TABLE IF NOT EXISTS `enchere` (
  `id_enchere` INT(11) NOT NULL AUTO_INCREMENT,
  `type_dechet` VARCHAR(100) NOT NULL,
  `quantite` DECIMAL(10,2) NOT NULL,
  `prix_depart` DECIMAL(10,2) NOT NULL,
  `vendeur` VARCHAR(100) NOT NULL,
  `start_ms` BIGINT(20) NOT NULL,
  `end_ms` BIGINT(20) NOT NULL,
  `statut` ENUM('active','ended') DEFAULT 'active',
  `id_user` INT(11) DEFAULT NULL,
  `date_creation` DATETIME DEFAULT CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id_enchere`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `enchere_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Offres faites sur les enchères
CREATE TABLE IF NOT EXISTS `offre` (
  `id_offre` INT(11) NOT NULL AUTO_INCREMENT,
  `id_enchere` INT(11) NOT NULL,
  `montant` DECIMAL(10,2) NOT NULL,
  `nom_encherisseur` VARCHAR(100) NOT NULL,
  `time_ms` BIGINT(20) NOT NULL,
  `id_user` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id_offre`),
  KEY `id_enchere` (`id_enchere`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `offre_ibfk_1` FOREIGN KEY (`id_enchere`) REFERENCES `enchere` (`id_enchere`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `offre_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
