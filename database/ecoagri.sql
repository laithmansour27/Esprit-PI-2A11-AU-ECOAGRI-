-- ECOAGRI clean-install export: complete migrated schema and non-personal lookup data.
-- Import once via phpMyAdmin; the database name ecoagri is created automatically.
-- User accounts, listings, orders, and other personal/business records are intentionally excluded.

/*M!999999\- enable the sandbox mode */
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: ecoagri
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `ecoagri`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `ecoagri` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `ecoagri`;

--
-- Table structure for table `adoptions_pratique`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `adoptions_pratique` (
  `id_adoption` int(11) NOT NULL AUTO_INCREMENT,
  `id_pratique` int(11) NOT NULL,
  `id_exploitation` int(11) NOT NULL,
  `date_adoption` date NOT NULL,
  PRIMARY KEY (`id_adoption`),
  KEY `id_pratique` (`id_pratique`),
  KEY `id_exploitation` (`id_exploitation`),
  CONSTRAINT `adoptions_pratique_ibfk_1` FOREIGN KEY (`id_pratique`) REFERENCES `pratiques_ecologiques` (`id_pratique`),
  CONSTRAINT `adoptions_pratique_ibfk_2` FOREIGN KEY (`id_exploitation`) REFERENCES `exploitations` (`id_exploitation`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `agriculteurs`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `agriculteurs` (
  `id_user` int(11) NOT NULL,
  PRIMARY KEY (`id_user`),
  CONSTRAINT `agriculteurs_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `aime`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `aime` (
  `id_aime` int(11) NOT NULL AUTO_INCREMENT,
  `cible` enum('publication','reponse') NOT NULL,
  `id_cible` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `date_aime` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_aime`),
  UNIQUE KEY `uniq_aime` (`cible`,`id_cible`,`id_user`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `aime_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `avis_vendeurs`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `avis_vendeurs` (
  `id_avis` int(11) NOT NULL AUTO_INCREMENT,
  `id_vendeur` int(11) NOT NULL,
  `id_acheteur` int(11) NOT NULL,
  `id_commande` int(11) NOT NULL,
  `note` tinyint(4) NOT NULL,
  `commentaire` text DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_avis`),
  UNIQUE KEY `id_commande` (`id_commande`),
  KEY `idx_av_vendeur` (`id_vendeur`),
  KEY `idx_av_acheteur` (`id_acheteur`),
  CONSTRAINT `fk_av_buyer` FOREIGN KEY (`id_acheteur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `fk_av_order` FOREIGN KEY (`id_commande`) REFERENCES `commandes_produits` (`id_commande`) ON DELETE CASCADE,
  CONSTRAINT `fk_av_seller` FOREIGN KEY (`id_vendeur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `commandes`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `commandes` (
  `id_commande` int(11) NOT NULL AUTO_INCREMENT,
  `quantite` decimal(10,2) NOT NULL,
  `date_commande` datetime NOT NULL DEFAULT current_timestamp(),
  `statut` varchar(30) NOT NULL DEFAULT 'en_attente',
  `id_acheteur` int(11) NOT NULL,
  `id_produit` int(11) NOT NULL,
  PRIMARY KEY (`id_commande`),
  KEY `id_acheteur` (`id_acheteur`),
  KEY `id_produit` (`id_produit`),
  CONSTRAINT `commandes_ibfk_1` FOREIGN KEY (`id_acheteur`) REFERENCES `agriculteurs` (`id_user`),
  CONSTRAINT `commandes_ibfk_2` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `commandes_historique`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `commandes_historique` (
  `id_hist` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `statut` varchar(30) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `id_acteur` int(11) DEFAULT NULL,
  `date_evenement` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_hist`),
  KEY `idx_ch_cmd` (`id_commande`),
  KEY `fk_ch_actor` (`id_acteur`),
  CONSTRAINT `fk_ch_actor` FOREIGN KEY (`id_acteur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `fk_ch_order` FOREIGN KEY (`id_commande`) REFERENCES `commandes_produits` (`id_commande`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `commandes_produits`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `commandes_produits` (
  `id_commande` int(11) NOT NULL AUTO_INCREMENT,
  `id_produit` int(11) NOT NULL,
  `id_acheteur` int(11) NOT NULL,
  `id_vendeur` int(11) NOT NULL,
  `nom_produit` varchar(150) NOT NULL,
  `quantite` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unite` varchar(20) NOT NULL DEFAULT 'kg',
  `prix_unitaire` decimal(10,2) NOT NULL DEFAULT 0.00,
  `prix_total` decimal(10,2) DEFAULT NULL,
  `telephone` varchar(40) NOT NULL,
  `message` text DEFAULT NULL,
  `mode_retrait` enum('retrait_ferme','livraison') NOT NULL DEFAULT 'retrait_ferme',
  `adresse_livraison` varchar(255) DEFAULT NULL,
  `mode_paiement` varchar(60) NOT NULL DEFAULT 'paiement_livraison',
  `source_transaction` enum('prix_fixe','negociation','enchere') NOT NULL DEFAULT 'prix_fixe',
  `id_reference_source` int(11) DEFAULT NULL,
  `statut` enum('en_attente','confirmee','en_preparation','prete_retrait','expediee','livree','annulee') NOT NULL DEFAULT 'en_attente',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_mise_a_jour` datetime DEFAULT NULL,
  PRIMARY KEY (`id_commande`),
  KEY `idx_cp_prod` (`id_produit`),
  KEY `idx_cp_ach` (`id_acheteur`),
  KEY `idx_cp_vend` (`id_vendeur`),
  CONSTRAINT `fk_cp_order_buyer` FOREIGN KEY (`id_acheteur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_order_product` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`),
  CONSTRAINT `fk_cp_order_seller` FOREIGN KEY (`id_vendeur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `commentaires_produits`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `commentaires_produits` (
  `id_commentaire` int(11) NOT NULL AUTO_INCREMENT,
  `id_produit` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `contenu` text NOT NULL,
  `note` tinyint(4) DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_commentaire`),
  KEY `idx_prod` (`id_produit`),
  KEY `idx_user` (`id_user`),
  CONSTRAINT `fk_cp_product` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_user` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cultures`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cultures` (
  `id_culture` int(11) NOT NULL AUTO_INCREMENT,
  `nom_culture` varchar(100) NOT NULL,
  `date_semis` date DEFAULT NULL,
  `date_recolte_prevue` date DEFAULT NULL,
  `statut` varchar(40) DEFAULT NULL,
  `id_parcelle` int(11) NOT NULL,
  PRIMARY KEY (`id_culture`),
  KEY `id_parcelle` (`id_parcelle`),
  CONSTRAINT `cultures_ibfk_1` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelles` (`id_parcelle`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `dechets`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dechets` (
  `id_dechet` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(60) NOT NULL,
  `quantite_kg` decimal(10,2) NOT NULL,
  `localisation` varchar(150) DEFAULT NULL,
  `date_enregistrement` date DEFAULT NULL,
  `statut` varchar(40) NOT NULL DEFAULT 'En attente',
  `id_agriculteur` int(11) NOT NULL,
  PRIMARY KEY (`id_dechet`),
  KEY `idx_dechets_agriculteur` (`id_agriculteur`),
  CONSTRAINT `dechets_ibfk_1` FOREIGN KEY (`id_agriculteur`) REFERENCES `agriculteurs` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `encheres`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `encheres` (
  `id_enchere` int(11) NOT NULL AUTO_INCREMENT,
  `id_produit` int(11) NOT NULL,
  `prix_depart` decimal(10,2) NOT NULL,
  `pas_minimum` decimal(10,2) NOT NULL DEFAULT 5.00,
  `prix_actuel` decimal(10,2) NOT NULL,
  `date_debut` datetime NOT NULL,
  `date_fin` datetime NOT NULL,
  `statut` enum('programmee','active','terminee','annulee') NOT NULL DEFAULT 'active',
  `id_gagnant` int(11) DEFAULT NULL,
  `achat_confirme` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_enchere`),
  UNIQUE KEY `id_produit` (`id_produit`),
  KEY `idx_enc_statut` (`statut`,`date_fin`),
  KEY `fk_enc_winner` (`id_gagnant`),
  CONSTRAINT `fk_enc_product` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`) ON DELETE CASCADE,
  CONSTRAINT `fk_enc_winner` FOREIGN KEY (`id_gagnant`) REFERENCES `utilisateurs` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `encheres_dechets`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `encheres_dechets` (
  `id_enchere` int(11) NOT NULL AUTO_INCREMENT,
  `id_dechet` int(11) NOT NULL,
  `prix_depart` decimal(10,2) NOT NULL,
  `vendeur` varchar(100) NOT NULL,
  `start_ms` bigint(20) unsigned NOT NULL,
  `end_ms` bigint(20) unsigned NOT NULL,
  `statut` enum('active','ended') NOT NULL DEFAULT 'active',
  `id_agriculteur` int(11) NOT NULL,
  PRIMARY KEY (`id_enchere`),
  UNIQUE KEY `id_dechet` (`id_dechet`),
  KEY `idx_encheres_dechets_fin` (`end_ms`),
  KEY `id_agriculteur` (`id_agriculteur`),
  CONSTRAINT `encheres_dechets_ibfk_1` FOREIGN KEY (`id_dechet`) REFERENCES `dechets` (`id_dechet`) ON DELETE CASCADE,
  CONSTRAINT `encheres_dechets_ibfk_2` FOREIGN KEY (`id_agriculteur`) REFERENCES `agriculteurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `encheres_offres`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `encheres_offres` (
  `id_offre_enchere` int(11) NOT NULL AUTO_INCREMENT,
  `id_enchere` int(11) NOT NULL,
  `id_produit` int(11) NOT NULL,
  `id_acheteur` int(11) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `date_enchere` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_offre_enchere`),
  KEY `idx_eo_enchere` (`id_enchere`,`montant`),
  KEY `idx_eo_acheteur` (`id_acheteur`),
  KEY `fk_eo_product` (`id_produit`),
  CONSTRAINT `fk_eo_auction` FOREIGN KEY (`id_enchere`) REFERENCES `encheres` (`id_enchere`) ON DELETE CASCADE,
  CONSTRAINT `fk_eo_buyer` FOREIGN KEY (`id_acheteur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `fk_eo_product` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `entreprises_traitement`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `entreprises_traitement` (
  `id_entreprise` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(150) NOT NULL,
  `specialites` varchar(255) NOT NULL,
  `region` varchar(150) DEFAULT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_entreprise`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `equipements`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `equipements` (
  `id_equipement` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `type` varchar(60) DEFAULT NULL,
  `date_achat` date DEFAULT NULL,
  `etat` varchar(40) DEFAULT NULL,
  `id_agriculteur` int(11) NOT NULL,
  PRIMARY KEY (`id_equipement`),
  KEY `id_agriculteur` (`id_agriculteur`),
  CONSTRAINT `equipements_ibfk_1` FOREIGN KEY (`id_agriculteur`) REFERENCES `agriculteurs` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exploitations`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `exploitations` (
  `id_exploitation` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(120) NOT NULL,
  `localisation` varchar(150) DEFAULT NULL,
  `id_agriculteur` int(11) NOT NULL,
  PRIMARY KEY (`id_exploitation`),
  KEY `id_agriculteur` (`id_agriculteur`),
  CONSTRAINT `exploitations_ibfk_1` FOREIGN KEY (`id_agriculteur`) REFERENCES `agriculteurs` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `favoris_produits`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `favoris_produits` (
  `id_favori` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `id_produit` int(11) NOT NULL,
  `date_ajout` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_favori`),
  UNIQUE KEY `uq_fav_user_prod` (`id_user`,`id_produit`),
  KEY `idx_fp_user` (`id_user`),
  KEY `idx_fp_prod` (`id_produit`),
  CONSTRAINT `fk_fp_product` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`) ON DELETE CASCADE,
  CONSTRAINT `fk_fp_user` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `irrigations`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `irrigations` (
  `id_irrigation` int(11) NOT NULL AUTO_INCREMENT,
  `date_irrigation` date NOT NULL,
  `volume_m3` decimal(10,2) NOT NULL,
  `methode` varchar(60) DEFAULT NULL,
  `duree_min` int(11) DEFAULT NULL,
  `id_source` int(11) NOT NULL,
  `id_parcelle` int(11) NOT NULL,
  PRIMARY KEY (`id_irrigation`),
  KEY `id_source` (`id_source`),
  KEY `id_parcelle` (`id_parcelle`),
  CONSTRAINT `irrigations_ibfk_1` FOREIGN KEY (`id_source`) REFERENCES `sources_eau` (`id_source`),
  CONSTRAINT `irrigations_ibfk_2` FOREIGN KEY (`id_parcelle`) REFERENCES `parcelles` (`id_parcelle`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `maintenances`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenances` (
  `id_maintenance` int(11) NOT NULL AUTO_INCREMENT,
  `date_maintenance` date NOT NULL,
  `description` text DEFAULT NULL,
  `cout` decimal(10,2) DEFAULT NULL,
  `nom_technicien` varchar(100) DEFAULT NULL,
  `id_equipement` int(11) NOT NULL,
  PRIMARY KEY (`id_maintenance`),
  KEY `id_equipement` (`id_equipement`),
  CONSTRAINT `maintenances_ibfk_1` FOREIGN KEY (`id_equipement`) REFERENCES `equipements` (`id_equipement`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `marketplace_categories`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `marketplace_categories` (
  `id_categorie` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `icon` varchar(16) NOT NULL DEFAULT '?',
  `description` varchar(255) DEFAULT NULL,
  `ordre` int(11) NOT NULL DEFAULT 0,
  `est_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_categorie`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `marketplace_negociations`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `marketplace_negociations` (
  `id_negociation` int(11) NOT NULL AUTO_INCREMENT,
  `id_produit` int(11) NOT NULL,
  `id_acheteur` int(11) NOT NULL,
  `id_vendeur` int(11) NOT NULL,
  `prix_propose` decimal(10,2) NOT NULL,
  `quantite` decimal(10,2) NOT NULL DEFAULT 1.00,
  `message` text DEFAULT NULL,
  `statut` enum('en_attente','acceptee','refusee','annulee','expiree') NOT NULL DEFAULT 'en_attente',
  `date_reponse` datetime DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_negociation`),
  KEY `idx_mn_prod` (`id_produit`,`statut`),
  KEY `idx_mn_ach` (`id_acheteur`),
  KEY `idx_mn_vend` (`id_vendeur`),
  CONSTRAINT `fk_mn_buyer` FOREIGN KEY (`id_acheteur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `fk_mn_product` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`) ON DELETE CASCADE,
  CONSTRAINT `fk_mn_seller` FOREIGN KEY (`id_vendeur`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `marketplace_sous_categories`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `marketplace_sous_categories` (
  `id_sous_categorie` int(11) NOT NULL AUTO_INCREMENT,
  `id_categorie` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `unite_defaut` varchar(20) DEFAULT NULL,
  `est_personnalisable` tinyint(1) NOT NULL DEFAULT 0,
  `est_active` tinyint(1) NOT NULL DEFAULT 1,
  `ordre` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_sous_categorie`),
  UNIQUE KEY `uq_msc_cat_nom` (`id_categorie`,`nom`),
  KEY `idx_msc_cat` (`id_categorie`,`est_active`),
  CONSTRAINT `fk_msc_category` FOREIGN KEY (`id_categorie`) REFERENCES `marketplace_categories` (`id_categorie`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notification`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notification` (
  `id_notification` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `lien` varchar(255) NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `date_notification` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notification`),
  KEY `idx_user_lu` (`id_user`,`lu`),
  CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notifications`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id_notification` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `titre` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `lien` varchar(255) NOT NULL DEFAULT '/marketplace',
  `est_lu` tinyint(1) NOT NULL DEFAULT 0,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notification`),
  KEY `idx_notif_user` (`id_user`,`est_lu`,`date_creation`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `offres`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `offres` (
  `id_offre` int(11) NOT NULL AUTO_INCREMENT,
  `prix` decimal(10,2) NOT NULL,
  `date_publication` datetime NOT NULL DEFAULT current_timestamp(),
  `statut` varchar(30) NOT NULL DEFAULT 'disponible',
  `id_acheteur` int(11) DEFAULT NULL,
  `id_dechet` int(11) NOT NULL,
  PRIMARY KEY (`id_offre`),
  KEY `id_acheteur` (`id_acheteur`),
  KEY `id_dechet` (`id_dechet`),
  CONSTRAINT `offres_ibfk_1` FOREIGN KEY (`id_acheteur`) REFERENCES `agriculteurs` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `offres_ibfk_2` FOREIGN KEY (`id_dechet`) REFERENCES `dechets` (`id_dechet`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `offres_encheres_dechets`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `offres_encheres_dechets` (
  `id_offre` int(11) NOT NULL AUTO_INCREMENT,
  `id_enchere` int(11) NOT NULL,
  `montant` decimal(10,2) NOT NULL,
  `time_ms` bigint(20) unsigned NOT NULL,
  `id_agriculteur` int(11) NOT NULL,
  PRIMARY KEY (`id_offre`),
  KEY `idx_offres_encheres_dechets_montant` (`id_enchere`,`montant`),
  KEY `id_agriculteur` (`id_agriculteur`),
  CONSTRAINT `offres_encheres_dechets_ibfk_1` FOREIGN KEY (`id_enchere`) REFERENCES `encheres_dechets` (`id_enchere`) ON DELETE CASCADE,
  CONSTRAINT `offres_encheres_dechets_ibfk_2` FOREIGN KEY (`id_agriculteur`) REFERENCES `agriculteurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `parcelles`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parcelles` (
  `id_parcelle` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `surface_ha` decimal(8,2) NOT NULL,
  `localisation` varchar(150) DEFAULT NULL,
  `id_exploitation` int(11) NOT NULL,
  `id_type_sol` int(11) DEFAULT NULL,
  `nom_agriculteur` varchar(100) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `date_suppression` datetime DEFAULT NULL,
  PRIMARY KEY (`id_parcelle`),
  KEY `idx_parcelles_suppression` (`date_suppression`),
  KEY `id_exploitation` (`id_exploitation`),
  KEY `id_type_sol` (`id_type_sol`),
  CONSTRAINT `parcelles_ibfk_1` FOREIGN KEY (`id_exploitation`) REFERENCES `exploitations` (`id_exploitation`) ON DELETE CASCADE,
  CONSTRAINT `parcelles_ibfk_2` FOREIGN KEY (`id_type_sol`) REFERENCES `types_sol` (`id_type_sol`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pratiques_ecologiques`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pratiques_ecologiques` (
  `id_pratique` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id_pratique`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `produits`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `produits` (
  `id_produit` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(120) NOT NULL,
  `categorie` varchar(60) DEFAULT NULL,
  `id_categorie` int(11) DEFAULT NULL,
  `id_sous_categorie` int(11) DEFAULT NULL,
  `famille_categorie` varchar(40) NOT NULL DEFAULT 'produits_agricoles',
  `sous_categorie` varchar(80) DEFAULT NULL,
  `type_personnalise` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `attributs_json` longtext DEFAULT NULL,
  `prix` decimal(10,2) NOT NULL,
  `mode_vente` enum('prix_fixe','negociable','enchere','location') NOT NULL DEFAULT 'prix_fixe',
  `stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantite_min` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unite` varchar(20) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `localisation` varchar(100) DEFAULT NULL,
  `gouvernorat` varchar(80) DEFAULT NULL,
  `delegation` varchar(100) DEFAULT NULL,
  `livraison_disponible` tinyint(1) NOT NULL DEFAULT 0,
  `retrait_sur_place` tinyint(1) NOT NULL DEFAULT 1,
  `modalites_livraison` varchar(255) DEFAULT NULL,
  `vues` int(11) NOT NULL DEFAULT 0,
  `est_en_vedette` tinyint(1) NOT NULL DEFAULT 0,
  `date_publication` datetime NOT NULL DEFAULT current_timestamp(),
  `statut` enum('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
  `disponibilite` varchar(20) NOT NULL DEFAULT 'disponible',
  `statut_annonce` enum('brouillon','publiee','reservee','vendue','archivee') NOT NULL DEFAULT 'publiee',
  `etat_produit` varchar(30) DEFAULT NULL,
  `id_agriculteur` int(11) NOT NULL,
  PRIMARY KEY (`id_produit`),
  KEY `id_agriculteur` (`id_agriculteur`),
  KEY `fk_prod_mkt_cat` (`id_categorie`),
  KEY `fk_prod_mkt_subcat` (`id_sous_categorie`),
  CONSTRAINT `fk_prod_mkt_cat` FOREIGN KEY (`id_categorie`) REFERENCES `marketplace_categories` (`id_categorie`),
  CONSTRAINT `fk_prod_mkt_subcat` FOREIGN KEY (`id_sous_categorie`) REFERENCES `marketplace_sous_categories` (`id_sous_categorie`) ON DELETE SET NULL,
  CONSTRAINT `produits_ibfk_1` FOREIGN KEY (`id_agriculteur`) REFERENCES `agriculteurs` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `produits_images`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `produits_images` (
  `id_image` int(11) NOT NULL AUTO_INCREMENT,
  `id_produit` int(11) NOT NULL,
  `chemin_image` varchar(255) NOT NULL,
  `est_principale` tinyint(1) NOT NULL DEFAULT 0,
  `ordre` int(11) NOT NULL DEFAULT 0,
  `date_ajout` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_image`),
  KEY `idx_pi_prod` (`id_produit`),
  CONSTRAINT `fk_pi_product` FOREIGN KEY (`id_produit`) REFERENCES `produits` (`id_produit`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `publication`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `publication` (
  `id_publication` int(11) NOT NULL AUTO_INCREMENT,
  `type` enum('conseil','alerte') NOT NULL,
  `titre` varchar(100) NOT NULL,
  `contenu` text NOT NULL,
  `niveau` enum('info','moyen','urgent') NOT NULL DEFAULT 'info',
  `region` varchar(50) NOT NULL,
  `id_user` int(11) NOT NULL,
  `date_publication` date NOT NULL,
  `etat` enum('publie','brouillon') NOT NULL DEFAULT 'publie',
  `auteur` varchar(60) NOT NULL DEFAULT 'Conseiller',
  `statut` enum('approuve','en_attente','refuse') NOT NULL DEFAULT 'approuve',
  `motif_moderation` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_publication`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `publication_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `region_tn`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `region_tn` (
  `id_region` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  PRIMARY KEY (`id_region`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reponse`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reponse` (
  `id_reponse` int(11) NOT NULL AUTO_INCREMENT,
  `contenu` text NOT NULL,
  `date_reponse` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL,
  `id_publication` int(11) NOT NULL,
  `auteur` varchar(60) NOT NULL DEFAULT 'Visiteur',
  `statut` enum('approuve','en_attente','refuse') NOT NULL DEFAULT 'approuve',
  `motif_moderation` varchar(255) DEFAULT NULL,
  `id_parent` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_reponse`),
  KEY `id_user` (`id_user`),
  KEY `id_publication` (`id_publication`),
  KEY `id_parent` (`id_parent`),
  CONSTRAINT `reponse_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `reponse_ibfk_2` FOREIGN KEY (`id_publication`) REFERENCES `publication` (`id_publication`) ON DELETE CASCADE,
  CONSTRAINT `reponse_ibfk_3` FOREIGN KEY (`id_parent`) REFERENCES `reponse` (`id_reponse`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ressources`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ressources` (
  `id_ressource` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `type` varchar(60) DEFAULT NULL,
  `unite` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_ressource`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `roles`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id_role` int(11) NOT NULL AUTO_INCREMENT,
  `nom_role` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_role`),
  UNIQUE KEY `nom_role` (`nom_role`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sources_eau`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sources_eau` (
  `id_source` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `capacite_m3` decimal(10,2) DEFAULT NULL,
  `localisation` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id_source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `suivis_dechets`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `suivis_dechets` (
  `id_suivi` int(11) NOT NULL AUTO_INCREMENT,
  `id_dechet` int(11) NOT NULL,
  `id_entreprise` int(11) DEFAULT NULL,
  `filiere` varchar(60) NOT NULL,
  `responsable_id_user` int(11) DEFAULT NULL,
  `date_limite` date NOT NULL,
  `lieu_stockage` varchar(255) DEFAULT NULL,
  `organisme_traitement` varchar(150) DEFAULT NULL,
  `statut` varchar(30) NOT NULL DEFAULT 'Planifi????',
  `date_collecte` date DEFAULT NULL,
  PRIMARY KEY (`id_suivi`),
  UNIQUE KEY `id_dechet` (`id_dechet`),
  KEY `id_entreprise` (`id_entreprise`),
  KEY `responsable_id_user` (`responsable_id_user`),
  CONSTRAINT `suivis_dechets_ibfk_1` FOREIGN KEY (`id_dechet`) REFERENCES `dechets` (`id_dechet`) ON DELETE CASCADE,
  CONSTRAINT `suivis_dechets_ibfk_2` FOREIGN KEY (`id_entreprise`) REFERENCES `entreprises_traitement` (`id_entreprise`) ON DELETE SET NULL,
  CONSTRAINT `suivis_dechets_ibfk_3` FOREIGN KEY (`responsable_id_user`) REFERENCES `utilisateurs` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `types_dechets`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `types_dechets` (
  `id_type_dechet` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(60) NOT NULL,
  PRIMARY KEY (`id_type_dechet`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `types_sol`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `types_sol` (
  `id_type_sol` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_type_sol`),
  UNIQUE KEY `nom` (`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `utilisateurs`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `utilisateurs` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `gouvernorat` varchar(80) DEFAULT NULL,
  `delegation` varchar(100) DEFAULT NULL,
  `description_vendeur` text DEFAULT NULL,
  `est_verifie` tinyint(1) NOT NULL DEFAULT 0,
  `id_role` int(11) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`),
  KEY `id_role` (`id_role`),
  CONSTRAINT `utilisateurs_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `utilisations_ressource`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `utilisations_ressource` (
  `id_utilisation` int(11) NOT NULL AUTO_INCREMENT,
  `id_ressource` int(11) NOT NULL,
  `id_exploitation` int(11) NOT NULL,
  `quantite` decimal(10,2) NOT NULL,
  `date_utilisation` date NOT NULL,
  PRIMARY KEY (`id_utilisation`),
  KEY `id_ressource` (`id_ressource`),
  KEY `id_exploitation` (`id_exploitation`),
  CONSTRAINT `utilisations_ressource_ibfk_1` FOREIGN KEY (`id_ressource`) REFERENCES `ressources` (`id_ressource`),
  CONSTRAINT `utilisations_ressource_ibfk_2` FOREIGN KEY (`id_exploitation`) REFERENCES `exploitations` (`id_exploitation`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-28  4:53:34

-- Reference data required by the application.
/*M!999999\- enable the sandbox mode */
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: ecoagri
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES
(1,'agriculteur','G????re son exploitation, parcelles, cultures, irrigation, ????quipements, produits et d????chets'),
(2,'conseiller','Consulte et analyse les donn????es agricoles, publie conseils et alertes'),
(3,'administrateur','G????re les utilisateurs et les r????les, valide les produits, supervise la plateforme'),
(4,'acheteur','Consulte la marketplace, recherche et commande des produits agricoles');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `types_sol`
--

LOCK TABLES `types_sol` WRITE;
/*!40000 ALTER TABLE `types_sol` DISABLE KEYS */;
INSERT INTO `types_sol` VALUES
(1,'Argileux',NULL),
(2,'Argilo-calcaire',NULL),
(3,'Argilo-limoneux',NULL),
(4,'Argilo-sableux',NULL),
(5,'Caillouteux',NULL),
(6,'Calcaire',NULL),
(7,'Humif????re',NULL),
(8,'Limoneux',NULL),
(9,'Limono-sableux',NULL),
(10,'Sableux',NULL),
(11,'Sablo-limoneux',NULL),
(12,'Salin',NULL),
(13,'Tourbeux',NULL);
/*!40000 ALTER TABLE `types_sol` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `region_tn`
--

LOCK TABLES `region_tn` WRITE;
/*!40000 ALTER TABLE `region_tn` DISABLE KEYS */;
INSERT INTO `region_tn` VALUES
(1,'Ariana'),
(2,'B????ja'),
(3,'Ben Arous'),
(4,'Bizerte'),
(5,'Gab????s'),
(6,'Gafsa'),
(7,'Jendouba'),
(10,'K????bili'),
(8,'Kairouan'),
(9,'Kasserine'),
(13,'La Manouba'),
(11,'Le Kef'),
(14,'M????denine'),
(12,'Mahdia'),
(15,'Monastir'),
(16,'Nabeul'),
(17,'Sfax'),
(18,'Sidi Bouzid'),
(19,'Siliana'),
(20,'Sousse'),
(21,'Tataouine'),
(22,'Tozeur'),
(23,'Tunis'),
(24,'Zaghouan');
/*!40000 ALTER TABLE `region_tn` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `marketplace_categories`
--

LOCK TABLES `marketplace_categories` WRITE;
/*!40000 ALTER TABLE `marketplace_categories` DISABLE KEYS */;
INSERT INTO `marketplace_categories` VALUES
(1,'produits_agricoles','Produits agricoles','????????','Cultures mara????ch????res, fruits, c????r????ales, olives, dattes, semences et r????coltes de ferme.',1,1),
(2,'animaux_elevage','Animaux & ?????levage','?????????','Bovins, ovins, caprins, volaille, cam????lid????s et ????levages fermiers.',2,1),
(3,'equipements_agricoles','?????quipements agricoles','????????','Tracteurs, moissonneuses, syst????mes d????????irrigation et mat????riel en vente ou location.',3,1),
(4,'dechets_sous_produits','D????chets & Sous-produits agricoles','?????????????','Grignons d????????olive, paille, fumier, r????sidus de taille et biomasse valorisable.',4,1);
/*!40000 ALTER TABLE `marketplace_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `marketplace_sous_categories`
--

LOCK TABLES `marketplace_sous_categories` WRITE;
/*!40000 ALTER TABLE `marketplace_sous_categories` DISABLE KEYS */;
INSERT INTO `marketplace_sous_categories` VALUES
(1,1,'Fruits','kg',0,1,1),
(2,1,'L????gumes','kg',0,1,2),
(3,1,'Tomates','kg',0,1,3),
(4,1,'Pommes de terre','kg',0,1,4),
(5,1,'C????r????ales & Grains','tonne',0,1,5),
(6,1,'Olives & Produits ol????icoles','litre',0,1,6),
(7,1,'Dattes','kg',0,1,7),
(8,1,'Oranges & Agrumes','kg',0,1,8),
(9,1,'Semences','kg',0,1,9),
(10,1,'Fourrage','botte',0,1,10),
(11,1,'Produits laitiers & Miel','pi????ce',0,1,11),
(12,1,'Autres produits','kg',1,1,99),
(13,2,'Bovins (Vaches & Veaux)','t????te',0,1,1),
(14,2,'Ovins (Moutons & Agneaux)','t????te',0,1,2),
(15,2,'Caprins (Ch????vres)','t????te',0,1,3),
(16,2,'Volaille','pi????ce',0,1,4),
(17,2,'Cam????lid????s','t????te',0,1,5),
(18,2,'Autres animaux','t????te',1,1,99),
(19,3,'Tracteurs','pi????ce',0,1,1),
(20,3,'Moissonneuses','pi????ce',0,1,2),
(21,3,'Syst????mes d????????irrigation','pi????ce',0,1,3),
(22,3,'Outillage agricole','pi????ce',0,1,4),
(23,3,'Autres ????quipements','pi????ce',1,1,99),
(24,4,'Grignons d????????olive','tonne',0,1,1),
(25,4,'Paille','botte',0,1,2),
(26,4,'Fumier','tonne',0,1,3),
(27,4,'R????sidus de taille','tonne',0,1,4),
(28,4,'Biomasse','tonne',0,1,5),
(29,4,'Autres sous-produits','tonne',1,1,99),
(31,1,'Légumes','kg',0,1,2),
(34,1,'Céréales & Grains','tonne',0,1,5),
(35,1,'Olives & Produits oléicoles','litre',0,1,6),
(44,2,'Caprins (Chèvres)','tête',0,1,3),
(46,2,'Camélidés','tête',0,1,5),
(50,3,'Systèmes d’irrigation','pièce',0,1,3),
(52,3,'Autres équipements','pièce',1,1,99),
(53,4,'Grignons d’olive','tonne',0,1,1),
(56,4,'Résidus de taille','tonne',0,1,4);
/*!40000 ALTER TABLE `marketplace_sous_categories` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-28  4:53:34
