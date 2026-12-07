-- Correction des colonnes ENUM dont les accents ont été corrompus en "??" lors d'un import
-- (ex. 'R??colt??' au lieu de 'Récolté'). Avec ces définitions, MySQL refusait toute valeur
-- accentuée et enregistrait une chaîne vide à la place.
--
-- À exécuter avec le jeu de caractères utf8mb4 :
--   mysql --default-character-set=utf8mb4 -u root ecoagri < 2026-12-07-fix-enum-accents.sql

SET NAMES utf8mb4;

-- 1) culture.statut (module Parcelles) : valeurs utilisées par l'application uniquement
ALTER TABLE `culture` MODIFY `statut` VARCHAR(30) NULL;
UPDATE `culture` SET `statut` = CASE
    WHEN `statut` IN ('en cours', 'En croissance') THEN 'En croissance'
    WHEN `statut` LIKE 'Pr%t%colter' THEN 'Prêt à récolter'
    WHEN `statut` LIKE 'r%colt%' THEN 'Récolté'
    -- valeur perdue (vide) : déduite des dates
    WHEN `date_recolte_prevue` IS NOT NULL AND `date_recolte_prevue` < CURDATE() THEN 'Récolté'
    ELSE 'En croissance'
END;
ALTER TABLE `culture`
  MODIFY `statut` ENUM('En croissance','Prêt à récolter','Récolté') NOT NULL DEFAULT 'En croissance';

-- 2) dechet_agricole.statut
ALTER TABLE `dechet_agricole` MODIFY `statut` VARCHAR(30) NULL;
UPDATE `dechet_agricole` SET `statut` = 'collecté' WHERE `statut` IS NULL OR `statut` = '' OR `statut` LIKE 'collect%';
UPDATE `dechet_agricole` SET `statut` = 'trié' WHERE `statut` LIKE 'tri?%';
UPDATE `dechet_agricole` SET `statut` = 'recyclé' WHERE `statut` LIKE 'recycl?%';
UPDATE `dechet_agricole` SET `statut` = 'valorisé' WHERE `statut` LIKE 'valoris?%';
ALTER TABLE `dechet_agricole`
  MODIFY `statut` ENUM('collecté','trié','recyclé','valorisé','En attente','Tri','Recyclage','Valorisation') DEFAULT 'collecté';

-- 3) equipement.etat
ALTER TABLE `equipement` MODIFY `etat` VARCHAR(30) NULL;
UPDATE `equipement` SET `etat` = 'Opérationnel' WHERE `etat` LIKE 'Op%rationnel';
UPDATE `equipement` SET `etat` = 'en service' WHERE `etat` IS NULL OR `etat` = '';
ALTER TABLE `equipement`
  MODIFY `etat` ENUM('en service','en maintenance','hors service','Opérationnel','En maintenance','En panne') DEFAULT 'en service';

-- 4) irrigation.methode (la seule méthode accentuée est goutte-à-goutte)
ALTER TABLE `irrigation` MODIFY `methode` VARCHAR(30) NOT NULL;
UPDATE `irrigation` SET `methode` = 'goutte-à-goutte' WHERE `methode` = '' OR `methode` LIKE 'goutte-%-goutte' COLLATE utf8mb4_bin;
UPDATE `irrigation` SET `methode` = 'Goutte-à-goutte' WHERE `methode` LIKE 'Goutte-%-goutte' COLLATE utf8mb4_bin;
ALTER TABLE `irrigation`
  MODIFY `methode` ENUM('goutte-à-goutte','aspersion','gravitaire','manuel','Goutte-à-goutte','Aspersion','Gravitaire','Manuel') NOT NULL;

-- 5) source_eau.type
ALTER TABLE `source_eau` MODIFY `type` VARCHAR(30) NOT NULL;
UPDATE `source_eau` SET `type` = 'rivière' WHERE `type` LIKE 'rivi%re' COLLATE utf8mb4_bin;
UPDATE `source_eau` SET `type` = 'Rivière' WHERE `type` LIKE 'Rivi%re' COLLATE utf8mb4_bin;
UPDATE `source_eau` SET `type` = 'réseau' WHERE `type` LIKE 'r%seau' COLLATE utf8mb4_bin;
UPDATE `source_eau` SET `type` = 'Réseau public' WHERE `type` LIKE 'R%seau%' COLLATE utf8mb4_bin;
ALTER TABLE `source_eau`
  MODIFY `type` ENUM('puits','forage','rivière','barrage','réseau','Puits','Forage','Barrage','Rivière','Réseau public') NOT NULL;
