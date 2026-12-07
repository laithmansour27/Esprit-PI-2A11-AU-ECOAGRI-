<?php

class DechetModel
{
    public static function all()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_dechet, type_dechet, quantite, date_enregistrement, statut FROM dechet_agricole ORDER BY id_dechet')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_dechet'],
                'type' => $row['type_dechet'],
                'quantite' => (float)$row['quantite'],
                'date' => $row['date_enregistrement'],
                'statut' => $row['statut']
            );
        }
        return $list;
    }

    public static function types()
    {
        $rows = config::getConnexion()->query('SELECT nom FROM type_dechet ORDER BY nom')->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = $row['nom'];
        }
        return $list;
    }

    public static function create($type, $quantite, $date, $statut, $userId)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO dechet_agricole (type_dechet, quantite, unite, date_enregistrement, statut, id_user) VALUES (?,?,?,?,?,?)');
        $stmt->execute(array($type, $quantite, 'kg', $date, $statut, $userId));
        return (string)$db->lastInsertId();
    }

    public static function updateStatut($id, $statut)
    {
        $stmt = config::getConnexion()->prepare('UPDATE dechet_agricole SET statut = ? WHERE id_dechet = ?');
        $stmt->execute(array($statut, (int)$id));
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM dechet_agricole WHERE id_dechet = ?');
        $stmt->execute(array((int)$id));
    }

    public static function addType($nom)
    {
        $stmt = config::getConnexion()->prepare('INSERT IGNORE INTO type_dechet (nom) VALUES (?)');
        $stmt->execute(array($nom));
    }
}
