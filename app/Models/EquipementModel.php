<?php

class EquipementModel
{
    public static function all()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_equipement, nom, type, date_achat, etat FROM equipement ORDER BY id_equipement')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_equipement'],
                'nom' => $row['nom'],
                'type' => $row['type'],
                'dateAchat' => $row['date_achat'],
                'statut' => $row['etat']
            );
        }
        return $list;
    }

    public static function create($nom, $type, $dateAchat, $statut, $userId)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO equipement (nom, type, date_achat, etat, id_user) VALUES (?,?,?,?,?)');
        $stmt->execute(array($nom, $type, $dateAchat ?: null, $statut, $userId));
        return (string)$db->lastInsertId();
    }

    public static function updateStatut($id, $statut)
    {
        $stmt = config::getConnexion()->prepare('UPDATE equipement SET etat = ? WHERE id_equipement = ?');
        $stmt->execute(array($statut, (int)$id));
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM equipement WHERE id_equipement = ?');
        $stmt->execute(array((int)$id));
    }

    public static function maintenances()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_maintenance, date_maintenance, type_maintenance, description, cout, id_equipement FROM maintenance ORDER BY date_maintenance DESC, id_maintenance DESC')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_maintenance'],
                'equipId' => (string)$row['id_equipement'],
                'type' => $row['type_maintenance'],
                'date' => $row['date_maintenance'],
                'cout' => (float)$row['cout'],
                'description' => $row['description']
            );
        }
        return $list;
    }

    public static function createMaintenance($date, $type, $description, $cout, $equipId)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO maintenance (date_maintenance, type_maintenance, description, cout, id_equipement) VALUES (?,?,?,?,?)');
        $stmt->execute(array($date, $type ?: null, $description ?: null, $cout, $equipId));
        return (string)$db->lastInsertId();
    }
}
