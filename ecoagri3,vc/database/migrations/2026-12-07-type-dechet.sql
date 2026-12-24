CREATE TABLE IF NOT EXISTS `type_dechet` (
  `id_type` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  PRIMARY KEY (`id_type`),
  UNIQUE KEY `uq_type_dechet_nom` (`nom`)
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
SELECT DISTINCT `type_dechet`
FROM `dechet_agricole`
WHERE `type_dechet` IS NOT NULL AND TRIM(`type_dechet`) <> '';

INSERT IGNORE INTO `type_dechet` (`nom`)
SELECT DISTINCT `type_dechet`
FROM `enchere`
WHERE `type_dechet` IS NOT NULL AND TRIM(`type_dechet`) <> '';

ALTER TABLE `dechet_agricole`
  ADD CONSTRAINT `dechet_agricole_fk_type`
    FOREIGN KEY (`type_dechet`) REFERENCES `type_dechet` (`nom`)
    ON UPDATE CASCADE ON DELETE RESTRICT;
