CREATE TABLE IF NOT EXISTS `suivi_dechet` (
  `id_suivi` int(11) NOT NULL AUTO_INCREMENT,
  `id_dechet` int(11) NOT NULL,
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
  KEY `idx_suivi_responsable` (`responsable_id_user`),
  CONSTRAINT `suivi_dechet_fk_dechet` FOREIGN KEY (`id_dechet`) REFERENCES `dechet_agricole` (`id_dechet`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `suivi_dechet_fk_user` FOREIGN KEY (`responsable_id_user`) REFERENCES `utilisateur` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
