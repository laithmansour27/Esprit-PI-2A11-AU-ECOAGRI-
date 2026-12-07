<?php

class EnchereModel
{
    public static function winners($includeEmails = false)
    {
        $emailColumn = $includeEmails ? 'u.email' : 'NULL';
        $stmt = config::getConnexion()->prepare(
            'SELECT e.id_enchere AS id, e.type_dechet AS type, e.quantite AS quantity,
                    e.end_ms, e.vendeur LIKE \'DEMO - %\' AS demo, o.montant AS amount,
                    COALESCE(u.nom, o.nom_encherisseur) AS winner,
                    ' . $emailColumn . ' AS email
             FROM enchere e
             JOIN offre o ON o.id_offre = (
                 SELECT selected.id_offre
                 FROM offre selected
                 WHERE selected.id_enchere = e.id_enchere
                 ORDER BY selected.montant DESC, selected.time_ms DESC, selected.id_offre DESC
                 LIMIT 1
             )
             LEFT JOIN utilisateur u ON u.id_user = o.id_user
             WHERE (e.statut = ? OR e.end_ms <= ?)
             ORDER BY e.end_ms DESC'
        );
        $stmt->execute(array('ended', (int)(microtime(true) * 1000)));

        $winners = array();
        foreach ($stmt->fetchAll() as $row) {
            $winners[] = array(
                'id' => (string)$row['id'],
                'type' => $row['type'],
                'quantity' => (float)$row['quantity'],
                'winner' => $row['winner'],
                'email' => $row['email'],
                'amount' => (float)$row['amount'],
                'demo' => (bool)$row['demo'],
                'date' => date('Y-m-d H:i:s', (int)($row['end_ms'] / 1000))
            );
        }
        return $winners;
    }

    public static function all()
    {
        $db = config::getConnexion();
        $offers = array();
        foreach ($db->query('SELECT id_enchere, montant, nom_encherisseur, time_ms FROM offre ORDER BY time_ms ASC, id_offre ASC') as $row) {
            $offers[$row['id_enchere']][] = array(
                'amount' => (float)$row['montant'],
                'bidder' => $row['nom_encherisseur'],
                'time' => (int)$row['time_ms']
            );
        }

        $list = array();
        foreach ($db->query('SELECT id_enchere, type_dechet, quantite, prix_depart, vendeur, start_ms, end_ms, statut FROM enchere ORDER BY id_enchere') as $row) {
            $list[] = array(
                'id' => (string)$row['id_enchere'],
                'type' => $row['type_dechet'],
                'quantity' => (float)$row['quantite'],
                'startPrice' => (float)$row['prix_depart'],
                'seller' => $row['vendeur'],
                'startTime' => (int)$row['start_ms'],
                'endTime' => (int)$row['end_ms'],
                'status' => $row['statut'],
                'bids' => isset($offers[$row['id_enchere']]) ? $offers[$row['id_enchere']] : array()
            );
        }
        return $list;
    }

    public static function create($type, $quantity, $startPrice, $seller, $startTime, $endTime, $userId)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO enchere (type_dechet, quantite, prix_depart, vendeur, start_ms, end_ms, statut, id_user) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute(array($type, $quantity, $startPrice, $seller, $startTime, $endTime, 'active', $userId));
        return (string)$db->lastInsertId();
    }

    public static function updateStatut($id, $statut)
    {
        $stmt = config::getConnexion()->prepare('UPDATE enchere SET statut = ? WHERE id_enchere = ?');
        $stmt->execute(array($statut, (int)$id));
    }

    public static function find($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT statut, end_ms, prix_depart FROM enchere WHERE id_enchere = ?');
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function highestBid($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT MAX(montant) FROM offre WHERE id_enchere = ?');
        $stmt->execute(array((int)$id));
        $last = $stmt->fetchColumn();
        return ($last !== null && $last !== false) ? (float)$last : null;
    }

    public static function addBid($id, $amount, $bidder, $time, $userId)
    {
        $stmt = config::getConnexion()->prepare('INSERT INTO offre (id_enchere, montant, nom_encherisseur, time_ms, id_user) VALUES (?,?,?,?,?)');
        $stmt->execute(array((int)$id, $amount, $bidder, $time, $userId));
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM enchere WHERE id_enchere = ?');
        $stmt->execute(array((int)$id));
    }
}
