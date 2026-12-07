<?php

/**
 * Accès aux données des cultures (PDO) + règles métier des cultures.
 */
class CultureModel
{
    /**
     * Liste des cultures (jointure avec parcelle pour filtrer par propriétaire).
     * @param int|null $userId null = toutes les cultures
     */
    public static function all($userId = null)
    {
        $sql = 'SELECT c.id_culture, c.nom_culture, c.date_semis, c.date_recolte_prevue, c.statut, c.id_parcelle
                FROM culture c
                JOIN parcelle p ON p.id_parcelle = c.id_parcelle';
        $params = array();
        if ($userId !== null) {
            $sql .= ' WHERE p.id_user = ?';
            $params[] = (int)$userId;
        }
        $stmt = config::getConnexion()->prepare($sql . ' ORDER BY c.id_culture');
        $stmt->execute($params);

        $list = array();
        foreach ($stmt->fetchAll() as $row) {
            $list[] = Culture::fromRow($row)->toArray();
        }
        return $list;
    }

    /** @return Culture|null */
    public static function find($id)
    {
        $stmt = config::getConnexion()->prepare(
            'SELECT id_culture, nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle FROM culture WHERE id_culture = ?'
        );
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ? Culture::fromRow($row) : null;
    }

    public static function create(Culture $culture)
    {
        self::checkBusinessRules($culture);

        $db = config::getConnexion();
        $stmt = $db->prepare(
            'INSERT INTO culture (nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute(array(
            $culture->getNom(),
            $culture->getDateSemis(),
            $culture->getDateRecolte(),
            $culture->getStatut(),
            $culture->getIdParcelle()
        ));
        $culture->setId($db->lastInsertId());
        return $culture;
    }

    public static function update(Culture $culture)
    {
        self::checkBusinessRules($culture);

        $stmt = config::getConnexion()->prepare(
            'UPDATE culture SET nom_culture = ?, date_semis = ?, date_recolte_prevue = ?, statut = ? WHERE id_culture = ?'
        );
        $stmt->execute(array(
            $culture->getNom(),
            $culture->getDateSemis(),
            $culture->getDateRecolte(),
            $culture->getStatut(),
            $culture->getId()
        ));
        return $culture;
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM culture WHERE id_culture = ?');
        $stmt->execute(array((int)$id));
    }

    /** Nombre de cultures non récoltées sur une parcelle. */
    public static function countActive($parcelleId, $exceptCultureId = null)
    {
        $sql = 'SELECT COUNT(*) FROM culture WHERE id_parcelle = ? AND statut <> ?';
        $params = array((int)$parcelleId, Culture::STATUT_RECOLTE);
        if ($exceptCultureId !== null) {
            $sql .= ' AND id_culture <> ?';
            $params[] = (int)$exceptCultureId;
        }
        $stmt = config::getConnexion()->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /* ---------- Règles métier ---------- */

    private static function checkBusinessRules(Culture $culture)
    {
        $errors = array();

        // Règle métier : une seule culture en cours à la fois sur une parcelle
        if ($culture->isActive() && self::countActive($culture->getIdParcelle(), $culture->getId()) > 0) {
            $errors['parcelleId'] = 'Cette parcelle a déjà une culture en cours. Récoltez-la avant d’en planter une nouvelle.';
        }

        // Règle métier : on ne peut pas récolter (ou être prêt à récolter) une culture pas encore semée
        if ($culture->getStatut() !== Culture::STATUT_CROISSANCE && $culture->getDateSemis() > date('Y-m-d')) {
            $errors['statut'] = 'Une culture dont le semis est dans le futur doit rester « En croissance ».';
        }

        ValidationException::throwIf($errors);
    }
}
