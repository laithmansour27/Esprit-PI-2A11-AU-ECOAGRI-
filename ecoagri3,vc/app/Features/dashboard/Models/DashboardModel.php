<?php

class DashboardModel
{
    public static function stats(array $user)
    {
        $db = config::getConnexion();
        $isAdmin = $user['role'] === 'administrateur';
        $userId = (int)$user['id_user'];

        $parcelQuery = $isAdmin
            ? 'SELECT COUNT(*) AS total, COALESCE(SUM(surface_ha), 0) AS surface FROM parcelle'
            : 'SELECT COUNT(*) AS total, COALESCE(SUM(surface_ha), 0) AS surface FROM parcelle WHERE id_user = ?';
        $parcelStatement = $db->prepare($parcelQuery);
        $parcelStatement->execute($isAdmin ? array() : array($userId));
        $parcels = $parcelStatement->fetch();

        $activeCultures = "statut NOT IN ('Récolté', 'récoltée', 'Récoltée')";
        $cultureQuery = $isAdmin
            ? "SELECT COUNT(*) FROM culture WHERE $activeCultures"
            : "SELECT COUNT(*) FROM culture c JOIN parcelle p ON p.id_parcelle = c.id_parcelle WHERE p.id_user = ? AND c.$activeCultures";
        $cultureStatement = $db->prepare($cultureQuery);
        $cultureStatement->execute($isAdmin ? array() : array($userId));

        if ($isAdmin) {
            $productQuery = 'SELECT COUNT(*) FROM produit';
            $productParameters = array();
            $productLabel = 'Produits en vente';
        } elseif ($user['role'] === 'acheteur') {
            $productQuery = 'SELECT COUNT(*) FROM produit WHERE valide = 1 AND stock > 0';
            $productParameters = array();
            $productLabel = 'Produits disponibles';
        } else {
            $productQuery = 'SELECT COUNT(*) FROM produit WHERE id_user = ?';
            $productParameters = array($userId);
            $productLabel = 'Mes produits';
        }

        $productStatement = $db->prepare($productQuery);
        $productStatement->execute($productParameters);

        $irrigationStatement = $db->prepare('SELECT COUNT(*) FROM irrigation WHERE YEAR(date) = ? AND MONTH(date) = ?');
        $irrigationStatement->execute(array((int)date('Y'), (int)date('m')));

        return array(
            'parcels' => (int)$parcels['total'],
            'surface' => (float)$parcels['surface'],
            'cultures' => (int)$cultureStatement->fetchColumn(),
            'products' => (int)$productStatement->fetchColumn(),
            'productLabel' => $productLabel,
            'irrigations' => (int)$irrigationStatement->fetchColumn(),
        );
    }
}
