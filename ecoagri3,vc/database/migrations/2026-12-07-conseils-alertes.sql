ALTER TABLE `conseil`
  ADD COLUMN IF NOT EXISTS `type_publication` varchar(60) NOT NULL DEFAULT 'Conseil Saison',
  ADD COLUMN IF NOT EXISTS `niveau` enum('info','avertissement','critique') DEFAULT 'info';

ALTER TABLE `alerte`
  ADD COLUMN IF NOT EXISTS `titre` varchar(150) NOT NULL DEFAULT 'Alerte agricole',
  ADD COLUMN IF NOT EXISTS `type_publication` varchar(60) NOT NULL DEFAULT 'Alerte Météo';
