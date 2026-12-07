<?php

class CultureModel
{
    public static function all()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_culture, nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle FROM culture ORDER BY id_culture')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_culture'],
                'parcelleId' => (string)$row['id_parcelle'],
                'nom' => $row['nom_culture'],
                'dateSemis' => $row['date_semis'],
                'dateRecolte' => $row['date_recolte_prevue'],
                'statut' => $row['statut']
            );
        }
        return $list;
    }

    public static function create($parcelleId, $nom, $dateSemis, $dateRecolte, $statut)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO culture (nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle) VALUES (?,?,?,?,?)');
        $stmt->execute(array($nom, $dateSemis ?: null, $dateRecolte ?: null, $statut, $parcelleId));
        return (string)$db->lastInsertId();
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM culture WHERE id_culture = ?');
        $stmt->execute(array((int)$id));
    }
}
