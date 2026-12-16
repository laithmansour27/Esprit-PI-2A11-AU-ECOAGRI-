-- ECOAGRI : suppression logique (soft delete) des parcelles.
-- Une parcelle supprimée garde toutes ses données et ses cultures ;
-- seule sa date de suppression est renseignée. NULL = parcelle active.
-- L'administrateur peut la restaurer (date_suppression remise à NULL).

ALTER TABLE `parcelle`
  ADD COLUMN `date_suppression` DATETIME NULL DEFAULT NULL AFTER `id_user`,
  ADD INDEX `idx_parcelle_suppression` (`date_suppression`);
