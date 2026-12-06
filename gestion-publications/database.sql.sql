-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : ven. 04 déc. 2026 à 11:55
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_conseils`
--

-- --------------------------------------------------------

--
-- Structure de la table `aime`
--

CREATE TABLE `aime` (
  `id_aime` int(11) NOT NULL,
  `cible` enum('publication','reponse') NOT NULL,
  `id_cible` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `date_aime` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `aime`
--

INSERT INTO `aime` (`id_aime`, `cible`, `id_cible`, `id_user`, `date_aime`) VALUES
(1, 'publication', 21, 2, '2026-12-02 13:42:30'),
(3, 'publication', 24, 2, '2026-12-02 13:46:14'),
(5, 'publication', 24, 3, '2026-12-02 13:47:10'),
(6, 'publication', 18, 3, '2026-12-02 13:47:18'),
(7, 'publication', 21, 3, '2026-12-04 10:41:31');

-- --------------------------------------------------------

--
-- Structure de la table `notification`
--

CREATE TABLE `notification` (
  `id_notification` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `lien` varchar(255) NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `date_notification` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `notification`
--

INSERT INTO `notification` (`id_notification`, `id_user`, `message`, `lien`, `lu`, `date_notification`) VALUES
(1, 1, 'ons sahli a répondu à votre publication « produit de l\'agricole ».', 'detail.php?id=21#rep-16', 0, '2026-12-01 22:21:22'),
(2, 1, 'saleh a aimé votre publication.', 'detail.php?id=21', 0, '2026-12-02 13:42:30'),
(3, 1, 'saleh a répondu à votre réponse.', 'detail.php?id=21#rep-17', 0, '2026-12-02 13:43:18'),
(4, 1, 'saleh a aimé votre publication.', 'detail.php?id=24', 0, '2026-12-02 13:46:13'),
(5, 1, 'ahmed a aimé votre publication.', 'detail.php?id=21', 0, '2026-12-02 13:47:07'),
(6, 1, 'ahmed a aimé votre publication.', 'detail.php?id=24', 0, '2026-12-02 13:47:10'),
(7, 1, 'ahmed a aimé votre publication.', 'detail.php?id=18', 0, '2026-12-02 13:47:18');

-- --------------------------------------------------------

--
-- Structure de la table `publication`
--

CREATE TABLE `publication` (
  `id_publication` int(11) NOT NULL,
  `type` enum('conseil','alerte') NOT NULL,
  `titre` varchar(100) NOT NULL,
  `contenu` text NOT NULL,
  `niveau` enum('info','moyen','urgent') NOT NULL,
  `region` varchar(50) NOT NULL,
  `id_user` int(11) NOT NULL DEFAULT 1,
  `date_publication` date NOT NULL,
  `etat` enum('publie','brouillon') NOT NULL DEFAULT 'publie',
  `auteur` varchar(60) NOT NULL DEFAULT 'Conseiller',
  `statut` enum('approuve','en_attente','refuse') NOT NULL DEFAULT 'approuve',
  `motif_moderation` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `publication`
--

INSERT INTO `publication` (`id_publication`, `type`, `titre`, `contenu`, `niveau`, `region`, `id_user`, `date_publication`, `etat`, `auteur`, `statut`, `motif_moderation`) VALUES
(1, 'conseil', 'Économiser l\'eau', 'Arroser tôt le matin pour limiter l\'évaporation.', 'info', 'Tous secteurs', 1, '2026-11-25', 'publie', 'Conseiller', 'approuve', NULL),
(8, 'alerte', 'Gel nocturne', 'Risque de gel cette nuit, couvrir les plants.', 'urgent', 'Centre', 1, '2026-11-25', 'publie', 'Conseiller', 'approuve', NULL),
(9, 'conseil', 'Irrigation goutte à goutte', 'Économise jusqu\'à 50% d\'eau.', 'moyen', 'Sud', 1, '2026-07-25', 'brouillon', 'Conseiller', 'approuve', NULL),
(10, 'alerte', 'Sécheresse', 'Limiter l\'arrosage aux heures fraîches.', 'moyen', 'Tous secteurs', 1, '2026-11-25', 'publie', 'Conseiller', 'approuve', NULL),
(11, 'alerte', 'Météo & prévention', 'forte pluie', 'moyen', 'bizerte', 1, '2026-11-25', 'publie', 'Conseiller', 'approuve', NULL),
(13, 'conseil', 'Préparer le sol', 'preparer le sol', 'moyen', 'Toutes régions', 1, '2026-11-12', 'brouillon', 'Conseiller', 'approuve', NULL),
(14, 'conseil', 'Optimiser l’irrigation', 'Optimiser l’irrigation', 'moyen', 'bizerte', 1, '2026-11-29', 'publie', 'Conseiller', 'approuve', NULL),
(18, 'conseil', 'Météo & prévention', 'dbsrh juy;èky', 'info', 'Centre', 1, '2026-11-29', 'publie', 'Conseiller', 'approuve', NULL),
(19, 'conseil', 'produit de l\'agricole', 'les produits de l\'agricole disponible dans ecoagri', 'info', 'Toutes régions', 1, '2026-11-30', 'publie', 'Conseiller', 'approuve', NULL),
(20, 'alerte', 'mariem kouki test', 'bonjour  a tous je veut faire presenter un cour de sgbd specilisee dans le Machine lerning', 'info', 'Nord', 1, '2026-11-15', 'publie', 'Conseiller', 'approuve', NULL),
(21, 'conseil', 'produit de l\'agricole', 'estce que il ya produit organique dans marketplace', 'info', 'Toutes régions', 1, '2026-12-01', 'publie', 'ahmed', 'approuve', NULL),
(22, 'alerte', 'test mauvais mots', 'sh1t brtbjby-kuj', 'info', 'Tous secteurs', 1, '2026-12-01', 'publie', 'ali', 'refuse', 'Mots interdits détectés : shit'),
(23, 'conseil', 'Optimiser l’irrigation', 'shit les agriculteurs', 'info', 'Centre', 1, '2026-12-01', 'publie', 'sara', 'en_attente', 'Mots interdits détectés : shit'),
(24, 'conseil', 'question', 'est ce que ily a la plante menthe dans marketplace ecoagri', 'info', 'bizerte', 1, '2026-12-01', 'publie', 'ahmed', 'approuve', NULL),
(25, 'alerte', 'mes plantes', 'shit mes plantes que j\'avais acheté dans centre sont tous mortes', 'info', 'bizerte', 1, '2026-12-01', 'publie', 'ahlem', 'en_attente', 'Mots interdits détectés : shit'),
(26, 'conseil', 'test', 'test test ons conseils', 'info', 'sousse', 1, '2026-12-01', 'publie', 'ons', 'approuve', NULL),
(27, 'alerte', 'Optimiser l’irrigation', 'Optimiser l’irrigation', 'info', 'Nord', 1, '2026-12-01', 'publie', 'Visiteur', 'approuve', NULL),
(28, 'alerte', 'Météo & prévention', 'TEST TEST SALEH COMPTE', 'info', 'Toutes régions', 1, '2026-12-01', 'publie', 'Visiteur', 'approuve', NULL),
(29, 'conseil', 'DGT4', 'TEST \r\nTEST', 'info', 'Toutes régions', 2, '2026-12-01', 'publie', 'ons sahli', 'approuve', NULL),
(30, 'conseil', 'Météo & prévention', 'SHIT TEST TEST', 'info', 'Nord', 2, '2026-12-01', 'publie', 'ons sahli', 'en_attente', 'Mots interdits détectés : shit'),
(31, 'alerte', 'Météo & prévention', 'IL YA PERCIPATION', 'urgent', 'Toutes régions', 1, '2026-12-01', 'publie', 'Conseiller', 'approuve', NULL),
(32, 'alerte', 'Test modération', 'Ce message est de la merde, test de moderation.', 'info', 'Nabeul', 3, '2026-12-02', 'publie', 'ahmed', 'en_attente', 'Mots interdits détectés : merde');

-- --------------------------------------------------------

--
-- Structure de la table `reponse`
--

CREATE TABLE `reponse` (
  `id_reponse` int(11) NOT NULL,
  `contenu` text NOT NULL,
  `date_reponse` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL DEFAULT 1,
  `id_publication` int(11) NOT NULL,
  `auteur` varchar(60) NOT NULL DEFAULT 'Visiteur',
  `statut` enum('approuve','en_attente','refuse') NOT NULL DEFAULT 'approuve',
  `motif_moderation` varchar(255) DEFAULT NULL,
  `id_parent` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `reponse`
--

INSERT INTO `reponse` (`id_reponse`, `contenu`, `date_reponse`, `id_user`, `id_publication`, `auteur`, `statut`, `motif_moderation`, `id_parent`) VALUES
(6, 'oui', '2026-11-29 16:40:30', 1, 1, 'Visiteur', 'approuve', NULL, NULL),
(9, 'vdfhjht86', '2026-11-30 09:52:06', 1, 19, 'Visiteur', 'approuve', NULL, NULL),
(10, 'ygmg', '2026-11-30 11:09:24', 1, 18, 'Visiteur', 'approuve', NULL, NULL),
(11, 'hello everyone welcome tp 3IA6', '2026-11-30 12:43:22', 1, 20, 'Visiteur', 'approuve', NULL, NULL),
(12, 'dfng,tyylèibtdcz', '2026-12-01 20:13:19', 1, 20, 'Visiteur', 'approuve', NULL, NULL),
(13, 'oui bonne idee', '2026-12-01 21:07:45', 1, 14, 'Visiteur', 'approuve', NULL, NULL),
(14, 'oui C EST VRAI', '2026-12-01 21:51:58', 1, 21, 'Visiteur', 'approuve', NULL, NULL),
(16, 'TEST', '2026-12-01 22:21:22', 2, 21, 'ons sahli', 'approuve', NULL, NULL),
(17, 'dispo dans marketplacee', '2026-12-02 13:43:18', 2, 21, 'saleh', 'approuve', NULL, 14);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_user` int(11) NOT NULL,
  `nom` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_user`, `nom`, `email`, `mot_de_passe`, `date_creation`) VALUES
(1, 'saleh', 'Ons.Sahli@esprit.tn', '$2y$10$Y5X1ahnOJLIUGYbK60HDsuDoiu0NbzQnAPrRdfje/o.65eQLJ0cn6', '2026-12-01 21:47:21'),
(2, 'saleh', 'saleh2006@ecroagri.tn', '$2y$10$FxJTShAJKr3D2ALIwgBhIOW5KxwVhK5FEeDA6uXCHGUz5dsoa7lZ6', '2026-12-02 13:42:10'),
(3, 'ahmed', 'ahmed2006@ecroagri.tn', '$2y$10$9yVmbPZ2zIpIVNB7bWHWseDLpLTjWgasdVcHCVb07YaezI7B8VJlS', '2026-12-02 13:47:02'),
(4, 'samer', 'samer2006@ecroagri.tn', '$2y$10$JJUh4ijEl1ey7kiVC.82R.hC//qLcw3GQkXwjb9eT9X4MGx8fJjyq', '2026-12-04 10:14:26');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `aime`
--
ALTER TABLE `aime`
  ADD PRIMARY KEY (`id_aime`),
  ADD UNIQUE KEY `uniq_aime` (`cible`,`id_cible`,`id_user`);

--
-- Index pour la table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id_notification`),
  ADD KEY `idx_user_lu` (`id_user`,`lu`);

--
-- Index pour la table `publication`
--
ALTER TABLE `publication`
  ADD PRIMARY KEY (`id_publication`);

--
-- Index pour la table `reponse`
--
ALTER TABLE `reponse`
  ADD PRIMARY KEY (`id_reponse`),
  ADD KEY `id_publication` (`id_publication`);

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
-- AUTO_INCREMENT pour la table `aime`
--
ALTER TABLE `aime`
  MODIFY `id_aime` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `notification`
--
ALTER TABLE `notification`
  MODIFY `id_notification` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `publication`
--
ALTER TABLE `publication`
  MODIFY `id_publication` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT pour la table `reponse`
--
ALTER TABLE `reponse`
  MODIFY `id_reponse` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `reponse`
--
ALTER TABLE `reponse`
  ADD CONSTRAINT `reponse_ibfk_1` FOREIGN KEY (`id_publication`) REFERENCES `publication` (`id_publication`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
