<?php

class ConseilModel
{
    public static function all()
    {
        $db = config::getConnexion();
        $publications = array();

        $conseils = $db->query(
            'SELECT c.id_conseil AS id, c.type_publication AS type, c.titre AS title,
                    c.contenu AS message, c.niveau AS niveau, c.date_publication AS date,
                    u.nom AS author
             FROM conseil c
             LEFT JOIN utilisateur u ON u.id_user = c.id_user'
        )->fetchAll();
        foreach ($conseils as $row) {
            $publications[] = self::payload($row, 'conseil');
        }

        $alertes = $db->query(
            'SELECT a.id_alerte AS id, a.type_publication AS type, a.titre AS title,
                    a.message AS message, a.niveau AS niveau, a.date_alerte AS date,
                    u.nom AS author
             FROM alerte a
             LEFT JOIN utilisateur u ON u.id_user = a.id_user'
        )->fetchAll();
        foreach ($alertes as $row) {
            $publications[] = self::payload($row, 'alerte');
        }

        usort($publications, function ($first, $second) {
            return strcmp($second['date'], $first['date']);
        });

        return $publications;
    }

    public static function create($type, $title, $message, $level, $userId)
    {
        $db = config::getConnexion();
        $niveau = self::levelToDatabase($level);

        if (strpos($type, 'Alerte ') === 0) {
            $stmt = $db->prepare(
                'INSERT INTO alerte (titre, type_publication, message, niveau, id_user)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute(array($title, $type, $message, $niveau, $userId));
        } else {
            $stmt = $db->prepare(
                'INSERT INTO conseil (titre, type_publication, contenu, niveau, id_user)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute(array($title, $type, $message, $niveau, $userId));
        }

        return (string)$db->lastInsertId();
    }

    public static function delete($id, $kind)
    {
        if ($kind === 'conseil') {
            $table = 'conseil';
            $column = 'id_conseil';
        } elseif ($kind === 'alerte') {
            $table = 'alerte';
            $column = 'id_alerte';
        } else {
            throw new InvalidArgumentException('Type de publication invalide.');
        }

        $stmt = config::getConnexion()->prepare('DELETE FROM ' . $table . ' WHERE ' . $column . ' = ?');
        $stmt->execute(array((int)$id));
    }

    private static function payload($row, $kind)
    {
        return array(
            'id' => (string)$row['id'],
            'kind' => $kind,
            'type' => $row['type'],
            'title' => $row['title'],
            'message' => $row['message'],
            'level' => self::levelToLabel($row['niveau']),
            'author' => $row['author'] ?: 'ECOAGRI',
            'date' => $row['date']
        );
    }

    private static function levelToDatabase($level)
    {
        $levels = array(
            'Info' => 'info',
            'Important' => 'avertissement',
            'Critique' => 'critique'
        );
        if (!isset($levels[$level])) {
            throw new InvalidArgumentException('Niveau de publication invalide.');
        }
        return $levels[$level];
    }

    private static function levelToLabel($level)
    {
        $levels = array(
            'info' => 'Info',
            'avertissement' => 'Important',
            'critique' => 'Critique'
        );
        return isset($levels[$level]) ? $levels[$level] : 'Info';
    }
}
