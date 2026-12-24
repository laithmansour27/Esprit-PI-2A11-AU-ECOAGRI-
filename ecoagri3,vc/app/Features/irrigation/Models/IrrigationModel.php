<?php

class IrrigationModel
{
    public static function sources()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_source, nom, type, capacite_m3 FROM source_eau ORDER BY id_source')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_source'],
                'nom' => $row['nom'],
                'type' => $row['type'],
                'capacite' => (float)$row['capacite_m3']
            );
        }
        return $list;
    }

    public static function createSource($nom, $type, $capacite)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO source_eau (nom, type, capacite_m3) VALUES (?,?,?)');
        $stmt->execute(array($nom, $type, $capacite));
        return (string)$db->lastInsertId();
    }

    public static function deleteSource($id)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('UPDATE irrigation SET id_source = NULL WHERE id_source = ?');
        $stmt->execute(array((int)$id));
        $stmt = $db->prepare('DELETE FROM source_eau WHERE id_source = ?');
        $stmt->execute(array((int)$id));
    }

    public static function all()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_irrigation, date, volume_m3, methode, duree_min, nom_parcelle, id_source FROM irrigation ORDER BY date DESC, id_irrigation DESC')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_irrigation'],
                'parcelle' => $row['nom_parcelle'],
                'sourceId' => $row['id_source'] === null ? null : (string)$row['id_source'],
                'volume' => (float)$row['volume_m3'],
                'duree' => (int)$row['duree_min'],
                'date' => $row['date'],
                'methode' => $row['methode']
            );
        }
        return $list;
    }

    public static function create($date, $volume, $methode, $duree, $parcelle, $sourceId)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO irrigation (date, volume_m3, methode, duree_min, nom_parcelle, id_source) VALUES (?,?,?,?,?,?)');
        $stmt->execute(array($date, $volume, $methode, $duree, $parcelle, $sourceId));
        return (string)$db->lastInsertId();
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM irrigation WHERE id_irrigation = ?');
        $stmt->execute(array((int)$id));
    }
}
