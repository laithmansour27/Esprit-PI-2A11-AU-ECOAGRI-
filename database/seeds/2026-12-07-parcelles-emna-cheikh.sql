-- Données de démonstration : parcelles et cultures de emna.cheikh@ecoagri.com
-- Respecte les règles métier du module Parcelles :
--   R1 noms de parcelles uniques pour l'agricultrice
--   R2 date de récolte > date de semis
--   R3 au plus une culture en cours (non récoltée) par parcelle
--   R5 statut « Récolté » / « Prêt à récolter » seulement si le semis est passé
-- Le script peut être relancé sans créer de doublons.
--
--   mysql --default-character-set=utf8mb4 -u root ecoagri < 2026-12-07-parcelles-emna-cheikh.sql

SET NAMES utf8mb4;

SET @uid = (SELECT id_user FROM utilisateur WHERE email = 'emna.cheikh@ecoagri.com');

-- ---------- Parcelles ----------
INSERT INTO parcelle (nom, surface_ha, type_sol, localisation, nom_agriculteur, id_user)
SELECT s.nom, s.surface, s.sol, s.loc, 'Emna Cheikh', @uid
FROM (
    SELECT 'Parcelle Nord' AS nom, 2.50 AS surface, 'Argileux' AS sol, 'Bizerte, Route de Mateur' AS loc
    UNION ALL SELECT 'Verger des Oliviers', 6.80, 'Calcaire', 'Sfax, Route de Gabès'
    UNION ALL SELECT 'Champ de l''Oued', 4.20, 'Limoneux', 'Béja, Medjez el-Bab'
    UNION ALL SELECT 'Serre Est', 0.75, 'Humifère', 'Nabeul, Menzel Temime'
    UNION ALL SELECT 'Terrain Sud', 3.10, 'Sableux', 'Kairouan, Route de Sousse'
) AS s
WHERE @uid IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM parcelle p WHERE p.id_user = @uid AND LOWER(p.nom) = LOWER(s.nom)
  );

-- ---------- Cultures ----------
INSERT INTO culture (nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle)
SELECT s.culture, s.semis, s.recolte, s.statut, p.id_parcelle
FROM (
    SELECT 'Parcelle Nord' AS parcelle, 'Tomates' AS culture, '2026-03-10' AS semis, '2026-07-15' AS recolte, 'Récolté' AS statut
    UNION ALL SELECT 'Parcelle Nord', 'Blé dur', '2026-11-15', '2027-06-20', 'En croissance'
    UNION ALL SELECT 'Verger des Oliviers', 'Olives', '2026-01-10', '2026-12-20', 'Prêt à récolter'
    UNION ALL SELECT 'Champ de l''Oued', 'Pommes de terre', '2026-09-01', '2026-12-30', 'En croissance'
    UNION ALL SELECT 'Serre Est', 'Fraises', '2025-10-05', '2026-04-30', 'Récolté'
) AS s
JOIN parcelle p ON p.id_user = @uid AND p.nom = s.parcelle
WHERE NOT EXISTS (
    SELECT 1 FROM culture c WHERE c.id_parcelle = p.id_parcelle AND c.nom_culture = s.culture
);
