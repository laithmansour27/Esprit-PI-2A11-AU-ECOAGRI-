<?php

class ProduitModel
{
    public static function published()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_produit, nom, categorie, prix, stock, unite, nom_agriculteur, localisation, date_publication_ms FROM produit WHERE valide = 1 ORDER BY date_publication_ms DESC, id_produit DESC')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $list[] = array(
                'id' => (string)$row['id_produit'],
                'title' => $row['nom'],
                'category' => $row['categorie'],
                'price' => (float)$row['prix'],
                'unit' => $row['unite'],
                'quantity' => (int)$row['stock'],
                'seller' => $row['nom_agriculteur'],
                'location' => $row['localisation'],
                'date' => (int)$row['date_publication_ms']
            );
        }
        return $list;
    }

    public static function create($title, $category, $price, $quantity, $unit, $seller, $location, $userId, $date)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO produit (nom, categorie, prix, stock, unite, nom_agriculteur, localisation, id_user, valide, date_publication_ms) VALUES (?,?,?,?,?,?,?,?,1,?)');
        $stmt->execute(array($title, $category, $price, $quantity, $unit, $seller, $location, $userId, $date));
        return (string)$db->lastInsertId();
    }

    /** Back Office : publier (1) ou masquer (0) une annonce. */
    public static function setValide($id, $valide)
    {
        $stmt = config::getConnexion()->prepare('UPDATE produit SET valide = ? WHERE id_produit = ?');
        $stmt->execute(array($valide ? 1 : 0, (int)$id));
        return $stmt->rowCount() > 0 || self::priceOf($id) !== null;
    }

    /** Back Office : suppression (les commandes liées sont supprimées en cascade). */
    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM produit WHERE id_produit = ?');
        $stmt->execute(array((int)$id));
    }

    public static function priceOf($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT prix FROM produit WHERE id_produit = ?');
        $stmt->execute(array((int)$id));
        $price = $stmt->fetchColumn();
        return $price === false ? null : (float)$price;
    }

    public static function createOrder($qty, $buyer, $productId, $userId)
    {
        $stmt = config::getConnexion()->prepare('INSERT INTO commande (quantite, date_commande, statut, nom_acheteur, id_produit, id_user) VALUES (?, NOW(), ?, ?, ?, ?)');
        $stmt->execute(array($qty, 'en attente', $buyer, (int)$productId, $userId));
    }
}
