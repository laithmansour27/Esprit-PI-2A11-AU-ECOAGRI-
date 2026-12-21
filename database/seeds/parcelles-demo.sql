-- Données de démonstration du module Parcelles & cultures.
-- Le compte agriculteur doit exister (page Inscription). Adapter l'adresse si besoin.
-- Le script peut être relancé sans créer de doublons.
--
--   mysql --default-character-set=utf8mb4 -u root ecoagri < database/seeds/parcelles-demo.sql

SET NAMES utf8mb4;

SET @uid = (SELECT a.id_user FROM agriculteurs a JOIN utilisateurs u ON u.id_user = a.id_user
            WHERE u.email = 'emna.cheikh@ecoagri.com');

INSERT INTO exploitations (nom, id_agriculteur)
SELECT 'Exploitation de démonstration', @uid FROM DUAL
WHERE @uid IS NOT NULL AND NOT EXISTS (SELECT 1 FROM exploitations WHERE id_agriculteur = @uid);

SET @exploitation = (SELECT MIN(id_exploitation) FROM exploitations WHERE id_agriculteur = @uid);

-- ---------- Parcelles ----------
INSERT INTO parcelles (nom, surface_ha, localisation, id_exploitation, id_type_sol)
SELECT s.nom, s.surface, s.loc, @exploitation, t.id_type_sol
FROM (
    SELECT 'Parcelle Nord' AS nom, 2.50 AS surface, 'Argileux' AS sol, 'Bizerte, Route de Mateur' AS loc
    UNION ALL SELECT 'Verger des Oliviers', 6.80, 'Calcaire', 'Sfax, Route de Gabès'
    UNION ALL SELECT 'Champ de l''Oued', 4.20, 'Limoneux', 'Béja, Medjez el-Bab'
    UNION ALL SELECT 'Serre Est', 0.75, 'Humifère', 'Nabeul, Menzel Temime'
    UNION ALL SELECT 'Terrain Sud', 3.10, 'Sableux', 'Kairouan, Route de Sousse'
) AS s
JOIN types_sol t ON t.nom = s.sol
WHERE @exploitation IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM parcelles p WHERE p.id_exploitation = @exploitation AND LOWER(p.nom) = LOWER(s.nom));

-- ---------- Cultures ----------
INSERT INTO cultures (nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle)
SELECT s.culture, s.semis, s.recolte, s.statut, p.id_parcelle
FROM (
    SELECT 'Parcelle Nord' AS parcelle, 'Tomates' AS culture, '2026-03-10' AS semis, '2026-07-15' AS recolte, 'Récolté' AS statut
    UNION ALL SELECT 'Parcelle Nord', 'Blé dur', '2026-11-15', '2027-06-20', 'En croissance'
    UNION ALL SELECT 'Verger des Oliviers', 'Olives', '2026-01-10', '2026-12-20', 'Prêt à récolter'
    UNION ALL SELECT 'Champ de l''Oued', 'Pommes de terre', '2026-09-01', '2026-12-30', 'En croissance'
    UNION ALL SELECT 'Serre Est', 'Fraises', '2025-10-05', '2026-04-30', 'Récolté'
) AS s
JOIN parcelles p ON p.id_exploitation = @exploitation AND p.nom = s.parcelle
WHERE NOT EXISTS (SELECT 1 FROM cultures c WHERE c.id_parcelle = p.id_parcelle AND c.nom_culture = s.culture);
