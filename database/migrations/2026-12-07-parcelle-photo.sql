-- Photo de la parcelle (facultative) : chemin relatif du fichier image, ex. uploads/parcelles/parcelle-ab12cd34.jpg
-- Les fichiers sont enregistrés dans public/uploads/parcelles/.
ALTER TABLE `parcelle`
  ADD COLUMN `photo` varchar(255) DEFAULT NULL AFTER `nom_agriculteur`;
