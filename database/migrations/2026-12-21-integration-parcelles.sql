-- Intégration du module Parcelles & cultures (Emna) dans la base commune.
-- À exécuter UNE fois sur une base ecoagri déjà installée avec l'ancien schema.sql.
-- Inutile pour une nouvelle installation : schema.sql contient déjà ces éléments.
-- Aucune donnée existante n'est modifiée ; le script peut être relancé (MariaDB / XAMPP).
--
--   mysql --default-character-set=utf8mb4 -u root ecoagri < database/migrations/2026-12-21-integration-parcelles.sql

SET NAMES utf8mb4;

ALTER TABLE parcelles
  ADD COLUMN IF NOT EXISTS nom_agriculteur  VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS photo            VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS date_suppression DATETIME NULL,
  ADD INDEX IF NOT EXISTS idx_parcelles_suppression (date_suppression);

INSERT IGNORE INTO types_sol (nom) VALUES
  ('Argileux'), ('Argilo-calcaire'), ('Argilo-limoneux'), ('Argilo-sableux'), ('Caillouteux'),
  ('Calcaire'), ('Humifère'), ('Limoneux'), ('Limono-sableux'), ('Sableux'), ('Sablo-limoneux'),
  ('Salin'), ('Tourbeux');
