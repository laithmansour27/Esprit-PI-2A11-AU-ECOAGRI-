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

ALTER TABLE `suivi_dechet`
  ADD COLUMN `id_entreprise` int(11) DEFAULT NULL AFTER `id_dechet`,
  ADD KEY `idx_suivi_entreprise` (`id_entreprise`),
  ADD CONSTRAINT `suivi_dechet_fk_entreprise`
    FOREIGN KEY (`id_entreprise`) REFERENCES `entreprise_traitement` (`id_entreprise`)
    ON DELETE RESTRICT ON UPDATE CASCADE;
