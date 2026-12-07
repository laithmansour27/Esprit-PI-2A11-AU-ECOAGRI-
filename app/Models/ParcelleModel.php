<?php

/**
 * Accès aux données des parcelles (PDO) + règles métier des parcelles.
 */
class ParcelleModel
{
    /**
     * Parcelles avec leurs cultures et leur propriétaire (jointure parcelle ⟷ culture ⟷ utilisateur).
     * @param int|null $userId  null = toutes les parcelles (Back Office), sinon celles de l'utilisateur (Front Office)
     */
    public static function findAllWithCultures($userId = null)
    {
        $sql = 'SELECT p.id_parcelle, p.nom, p.surface_ha, p.type_sol, p.localisation, p.nom_agriculteur, p.photo, p.id_user,
                       u.nom AS proprietaire, u.email AS proprietaire_email,
                       c.id_culture, c.nom_culture, c.date_semis, c.date_recolte_prevue, c.statut
                FROM parcelle p
                LEFT JOIN utilisateur u ON u.id_user = p.id_user
                LEFT JOIN culture c ON c.id_parcelle = p.id_parcelle';
        $params = array();
        if ($userId !== null) {
            $sql .= ' WHERE p.id_user = ?';
            $params[] = (int)$userId;
        }
        $sql .= ' ORDER BY p.id_parcelle DESC, c.date_semis DESC, c.id_culture DESC';

        $stmt = config::getConnexion()->prepare($sql);
        $stmt->execute($params);

        $parcelles = array();
        foreach ($stmt->fetchAll() as $row) {
            $id = (int)$row['id_parcelle'];
            if (!isset($parcelles[$id])) {
                $parcelles[$id] = Parcelle::fromRow($row)->toArray() + array(
                    'owner' => $row['proprietaire'],
                    'ownerEmail' => $row['proprietaire_email'],
                    'cultures' => array()
                );
            }
            if ($row['id_culture'] !== null) {
                $parcelles[$id]['cultures'][] = Culture::fromRow($row)->toArray();
            }
        }
        return array_values($parcelles);
    }

    /** Liste simple (sans cultures) pour l'état global de l'application. */
    public static function all($userId = null)
    {
        $sql = 'SELECT id_parcelle, nom, surface_ha, type_sol, localisation, nom_agriculteur, photo, id_user FROM parcelle';
        $params = array();
        if ($userId !== null) {
            $sql .= ' WHERE id_user = ?';
            $params[] = (int)$userId;
        }
        $stmt = config::getConnexion()->prepare($sql . ' ORDER BY id_parcelle');
        $stmt->execute($params);

        $list = array();
        foreach ($stmt->fetchAll() as $row) {
            $list[] = Parcelle::fromRow($row)->toArray();
        }
        return $list;
    }

    /** @return Parcelle|null */
    public static function find($id)
    {
        $stmt = config::getConnexion()->prepare(
            'SELECT id_parcelle, nom, surface_ha, type_sol, localisation, nom_agriculteur, photo, id_user FROM parcelle WHERE id_parcelle = ?'
        );
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ? Parcelle::fromRow($row) : null;
    }

    public static function create(Parcelle $parcelle)
    {
        self::checkBusinessRules($parcelle);

        $db = config::getConnexion();
        $stmt = $db->prepare(
            'INSERT INTO parcelle (nom, surface_ha, type_sol, localisation, nom_agriculteur, photo, id_user) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(array(
            $parcelle->getNom(),
            $parcelle->getSurface(),
            $parcelle->getTypeSol(),
            $parcelle->getLocalisation(),
            $parcelle->getNomAgriculteur(),
            $parcelle->getPhoto(),
            $parcelle->getIdUser()
        ));
        $parcelle->setId($db->lastInsertId());
        return $parcelle;
    }

    public static function update(Parcelle $parcelle)
    {
        self::checkBusinessRules($parcelle);

        $stmt = config::getConnexion()->prepare(
            'UPDATE parcelle SET nom = ?, surface_ha = ?, type_sol = ?, localisation = ?, nom_agriculteur = ?, photo = ? WHERE id_parcelle = ?'
        );
        $stmt->execute(array(
            $parcelle->getNom(),
            $parcelle->getSurface(),
            $parcelle->getTypeSol(),
            $parcelle->getLocalisation(),
            $parcelle->getNomAgriculteur(),
            $parcelle->getPhoto(),
            $parcelle->getId()
        ));
        return $parcelle;
    }

    public static function delete($id)
    {
        // Règle métier : une parcelle cultivée ne peut pas être supprimée
        $actives = CultureModel::countActive($id);
        if ($actives > 0) {
            throw new ValidationException(
                array('parcelle' => 'Suppression impossible'),
                'Cette parcelle a encore ' . $actives . ' culture(s) en cours. Récoltez-la ou supprimez la culture avant de supprimer la parcelle.'
            );
        }
        $stmt = config::getConnexion()->prepare('DELETE FROM parcelle WHERE id_parcelle = ?');
        $stmt->execute(array((int)$id));
    }

    /* ---------- Règles métier ---------- */

    private static function checkBusinessRules(Parcelle $parcelle)
    {
        // Règle métier : un agriculteur ne peut pas avoir deux parcelles portant le même nom
        if (self::nameExists($parcelle->getNom(), $parcelle->getIdUser(), $parcelle->getId())) {
            throw new ValidationException(array(
                'nom' => 'Vous avez déjà une parcelle nommée « ' . $parcelle->getNom() . ' ».'
            ));
        }
    }

    public static function nameExists($nom, $userId, $exceptId = null)
    {
        $sql = 'SELECT 1 FROM parcelle WHERE LOWER(TRIM(nom)) = LOWER(TRIM(?))';
        $params = array($nom);
        if ($userId === null) {
            $sql .= ' AND id_user IS NULL';
        } else {
            $sql .= ' AND id_user = ?';
            $params[] = (int)$userId;
        }
        if ($exceptId !== null) {
            $sql .= ' AND id_parcelle <> ?';
            $params[] = (int)$exceptId;
        }
        $stmt = config::getConnexion()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    /** Statistiques du Back Office. */
    public static function stats()
    {
        $row = config::getConnexion()->query(
            "SELECT (SELECT COUNT(*) FROM parcelle) AS parcelles,
                    (SELECT COALESCE(SUM(surface_ha), 0) FROM parcelle) AS surface,
                    (SELECT COUNT(DISTINCT id_user) FROM parcelle WHERE id_user IS NOT NULL) AS agriculteurs,
                    (SELECT COUNT(*) FROM culture WHERE statut <> 'Récolté') AS cultures_actives"
        )->fetch();
        return array(
            'parcelles' => (int)$row['parcelles'],
            'surface' => (float)$row['surface'],
            'agriculteurs' => (int)$row['agriculteurs'],
            'culturesActives' => (int)$row['cultures_actives']
        );
    }
}
