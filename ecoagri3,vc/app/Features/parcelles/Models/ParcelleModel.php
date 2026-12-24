<?php

class ParcelleModel
{
    public static function all()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_parcelle, nom, surface_ha, type_sol, localisation, nom_agriculteur FROM parcelle ORDER BY id_parcelle')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_parcelle'],
                'nom' => $row['nom'],
                'surface' => (float)$row['surface_ha'],
                'sol' => $row['type_sol'],
                'localisation' => $row['localisation'],
                'agriculteur' => $row['nom_agriculteur']
            );
        }
        return $list;
    }

    public static function create($nom, $surface, $sol, $localisation, $agriculteur, $userId)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO parcelle (nom, surface_ha, type_sol, localisation, nom_agriculteur, id_user) VALUES (?,?,?,?,?,?)');
        $stmt->execute(array($nom, $surface, $sol, $localisation, $agriculteur, $userId));
        return (string)$db->lastInsertId();
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM parcelle WHERE id_parcelle = ?');
        $stmt->execute(array((int)$id));
    }
}
