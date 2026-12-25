-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 30 nov. 2026 à 04:04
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
  `titre` varchar(150) NOT NULL DEFAULT 'Alerte agricole',
  `type_publication` varchar(60) NOT NULL DEFAULT 'Alerte Météo',
  `message` text NOT NULL,
  `niveau` enum('info','avertissement','critique') DEFAULT 'info',
  `date_alerte` datetime DEFAULT current_timestamp(),
  `localisation` varchar(255) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- --------------------------------------------------------

--
-- Structure de la table `conseil`
--

CREATE TABLE `conseil` (
  `id_conseil` int(11) NOT NULL,
  `type_publication` varchar(60) NOT NULL DEFAULT 'Conseil Saison',
  `titre` varchar(150) NOT NULL,
  `contenu` text NOT NULL,
  `niveau` enum('info','avertissement','critique') DEFAULT 'info',
  `date_publication` datetime DEFAULT current_timestamp(),
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `culture`
--

CREATE TABLE `culture` (
  `id_culture` int(11) NOT NULL,
  `nom_culture` varchar(100) NOT NULL,
  `date_semis` date DEFAULT NULL,
  `date_recolte_prevue` date DEFAULT NULL,
  `statut` enum('planifi??e','en cours','r??colt??e','En croissance','Pr??t ?? r??colter','R??colt??') DEFAULT 'planifi??e',
  `id_parcelle` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  `statut` enum('collect??','tri??','recycl??','valoris??','En attente','Tri','Recyclage','Valorisation') DEFAULT 'collect??',
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `enchere`
--

CREATE TABLE `enchere` (
  `id_enchere` int(11) NOT NULL,
  `type_dechet` varchar(100) NOT NULL,
  `quantite` decimal(10,2) NOT NULL,
  `prix_depart` decimal(10,2) NOT NULL,
  `vendeur` varchar(100) NOT NULL,
  `start_ms` bigint(20) NOT NULL,
  `end_ms` bigint(20) NOT NULL,
  `statut` enum('active','ended') DEFAULT 'active',
  `id_user` int(11) DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `equipement`
--

CREATE TABLE `equipement` (
  `id_equipement` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `type` varchar(100) DEFAULT NULL,
  `date_achat` date DEFAULT NULL,
  `etat` enum('en service','en maintenance','hors service','Op??rationnel','En maintenance','En panne') DEFAULT 'en service',
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `irrigation`
--

CREATE TABLE `irrigation` (
  `id_irrigation` int(11) NOT NULL,
  `date` date NOT NULL,
  `volume_m3` decimal(10,2) DEFAULT NULL,
  `methode` enum('goutte-??-goutte','aspersion','gravitaire','manuel','Goutte-??-goutte','Aspersion','Gravitaire','Manuel') NOT NULL,
  `duree_min` int(11) DEFAULT NULL,
  `nom_parcelle` varchar(100) DEFAULT NULL,
  `id_parcelle` int(11) DEFAULT NULL,
  `id_source` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `maintenance`
--

CREATE TABLE `maintenance` (
  `id_maintenance` int(11) NOT NULL,
  `date_maintenance` date NOT NULL,
  `type_maintenance` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `cout` decimal(10,2) DEFAULT NULL,
  `id_equipement` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `offre`
--

CREATE TABLE `offre` (
  `id_offre` int(11) NOT NULL,
  `id_enchere` int(11) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `nom_encherisseur` varchar(100) NOT NULL,
  `time_ms` bigint(20) NOT NULL,
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  `localisation` varchar(255) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `valide` tinyint(1) DEFAULT 0,
  `date_publication_ms` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `source_eau`
--

CREATE TABLE `source_eau` (
  `id_source` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `type` enum('puits','forage','rivi??re','barrage','r??seau','Puits','Forage','Barrage','Rivi??re','R??seau public') NOT NULL,
  `capacite_m3` decimal(12,2) DEFAULT NULL,
  `localisation` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `type_dechet`
--

CREATE TABLE `type_dechet` (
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
('Médicaments vétérinaires périmés');

INSERT IGNORE INTO `type_dechet` (`nom`)
SELECT DISTINCT `type_dechet` FROM `dechet_agricole`
WHERE `type_dechet` IS NOT NULL AND TRIM(`type_dechet`) <> '';

INSERT IGNORE INTO `type_dechet` (`nom`)
SELECT DISTINCT `type_dechet` FROM `enchere`
WHERE `type_dechet` IS NOT NULL AND TRIM(`type_dechet`) <> '';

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
-- Index pour la table `enchere`
--
ALTER TABLE `enchere`
  ADD PRIMARY KEY (`id_enchere`),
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
-- Index pour la table `offre`
--
ALTER TABLE `offre`
  ADD PRIMARY KEY (`id_offre`),
  ADD KEY `id_enchere` (`id_enchere`),
  ADD KEY `id_user` (`id_user`);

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
  MODIFY `id_commande` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `conseil`
--
ALTER TABLE `conseil`
  MODIFY `id_conseil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `culture`
--
ALTER TABLE `culture`
  MODIFY `id_culture` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `dechet_agricole`
--
ALTER TABLE `dechet_agricole`
  MODIFY `id_dechet` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `enchere`
--
ALTER TABLE `enchere`
  MODIFY `id_enchere` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `equipement`
--
ALTER TABLE `equipement`
  MODIFY `id_equipement` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `irrigation`
--
ALTER TABLE `irrigation`
  MODIFY `id_irrigation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id_maintenance` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `offre`
--
ALTER TABLE `offre`
  MODIFY `id_offre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `parcelle`
--
ALTER TABLE `parcelle`
  MODIFY `id_parcelle` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `produit`
--
ALTER TABLE `produit`
  MODIFY `id_produit` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `source_eau`
--
ALTER TABLE `source_eau`
  MODIFY `id_source` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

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
  ADD CONSTRAINT `dechet_agricole_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `dechet_agricole_fk_type` FOREIGN KEY (`type_dechet`) REFERENCES `type_dechet` (`nom`) ON UPDATE CASCADE ON DELETE RESTRICT;

--
-- Contraintes pour la table `enchere`
--
ALTER TABLE `enchere`
  ADD CONSTRAINT `enchere_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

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
-- Contraintes pour la table `offre`
--
ALTER TABLE `offre`
  ADD CONSTRAINT `offre_ibfk_1` FOREIGN KEY (`id_enchere`) REFERENCES `enchere` (`id_enchere`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `offre_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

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

--
-- Structure de la table `entreprise_traitement`
--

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

--
-- Structure de la table `suivi_dechet`
--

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

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
