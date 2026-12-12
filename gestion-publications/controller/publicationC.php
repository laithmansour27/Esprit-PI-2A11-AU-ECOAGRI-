<?php
include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/../model/publication.php';

class PublicationC
{
    public function listePublication($search = '', $tri = 'recent', $filtre = 'tous')
{
    $db = config::getConnexion();

   $sql = "SELECT p.*
        FROM publication p
        WHERE 1=1";
    $params = [];

    if ($filtre === 'conseil' || $filtre === 'alerte') {
        $sql .= " AND p.type = :type";
        $params[':type'] = $filtre;
    } elseif ($filtre === 'urgent') {
        $sql .= " AND p.niveau = 'urgent'";
    } elseif ($filtre === 'brouillon') {
        $sql .= " AND p.etat = 'brouillon'";
    }

    if ($search !== '') {
        $sql .= " AND (p.titre LIKE :s OR p.contenu LIKE :s OR p.auteur LIKE :s)";
        $params[':s'] = '%' . $search . '%';
    }

    $ordres = [
        'recent' => 'p.id_publication DESC',
        'date'   => 'p.date_publication DESC',
        'titre'  => 'p.titre ASC',
        'type'   => 'p.type ASC',
        'region' => 'p.region ASC',
        'niveau' => 'p.niveau ASC',
        'etat'   => 'p.etat ASC',
    ];
    $sql .= " ORDER BY " . ($ordres[$tri] ?? $ordres['recent']);

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
    /*
    public function listePublication($search = '', $tri = '', $filtre = '')
    {
        $db = config::getConnexion();
        $orders = [
            'recent' => 'id_publication DESC',
            'titre'  => 'titre ASC',
            'type'   => 'type ASC',
            'region' => 'region ASC',
            'niveau' => 'niveau ASC',
            'date'   => 'date_publication DESC',
            'etat'   => 'etat ASC',
        ];
        $order = $orders[$tri] ?? 'id_publication DESC';

        
        $cond = '';
        if ($filtre === 'conseil') {
            $cond = " AND type = 'conseil'";
        } elseif ($filtre === 'alerte') {
            $cond = " AND type = 'alerte'";
        } elseif ($filtre === 'urgent') {
            $cond = " AND niveau = 'urgent'";
        } elseif ($filtre === 'brouillon') {
            $cond = " AND etat = 'brouillon'";
        }

        try {
            $req = $db->prepare("SELECT * FROM publication
                                 WHERE (titre LIKE :s1 OR type LIKE :s2 OR region LIKE :s3) $cond
                                 ORDER BY $order");
            $like = '%' . $search . '%';
            $req->execute(['s1' => $like, 's2' => $like, 's3' => $like]);
            return $req;
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }*/

    public function getPublication($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('SELECT * FROM publication WHERE id_publication = :id');
            $req->execute(['id' => $id]);
            return $req->fetch();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    public function addPublication($p)
    {
        $db = config::getConnexion();
        try {
      $req = $db->prepare('INSERT INTO publication (type, titre, contenu, niveau, region, date_publication, etat, id_user, auteur, statut, motif_moderation)
                     VALUES (:type, :titre, :contenu, :niveau, :region, :date, :etat, :id_user, :auteur, :statut, :motif)');
$req->execute([
    
    'type'    => $p->getType(),
    'titre'   => $p->getTitre(),
    'contenu' => $p->getContenu(),
    'niveau'  => $p->getNiveau(),
    'region'  => $p->getRegion(),
    'date'    => $p->getDatePublication(),
    'etat'    => $p->getEtat(),
    'id_user' => $p->getIdUser(),
    'auteur'  => $p->getAuteur(),
    'statut'  => $p->getStatut(),
    'motif'   => $p->getMotif(),
]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    public function updatePublication($p, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE publication
                                 SET type=:type, titre=:titre, contenu=:contenu, niveau=:niveau,
                                     region=:region, date_publication=:date, etat=:etat
                                 WHERE id_publication=:id');
            $req->execute([
                'type'    => $p->getType(),
                'titre'   => $p->getTitre(),
                'contenu' => $p->getContenu(),
                'niveau'  => $p->getNiveau(),
                'region'  => $p->getRegion(),
                'date'    => $p->getDatePublication(),
                'etat'    => $p->getEtat(),
                'id'      => $id,
            ]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    public function deletePublication($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM publication WHERE id_publication = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    public function statistiques()
    {
        $db = config::getConnexion();
        try {
            $req = $db->query("SELECT
                COUNT(*) AS total,
                COALESCE(SUM(type = 'conseil'), 0) AS conseils,
                COALESCE(SUM(type = 'alerte'), 0) AS alertes,
                COALESCE(SUM(niveau = 'urgent'), 0) AS urgentes,
                COALESCE(SUM(etat = 'brouillon'), 0) AS brouillons
                FROM publication");
            return $req->fetch();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }
        // ----- Modération -----
    public function listeEnAttente()
    {
        $db = config::getConnexion();
        return $db->query("SELECT * FROM publication WHERE statut = 'en_attente' ORDER BY id_publication DESC")->fetchAll();
    }

    public function compterEnAttente(): int
    {
        $db = config::getConnexion();
        return (int) $db->query("SELECT COUNT(*) FROM publication WHERE statut = 'en_attente'")->fetchColumn();
    }

    public function changerStatut($id, $statut)
    {
        if (!in_array($statut, ['approuve', 'refuse'], true)) {
            return;
        }
        $db = config::getConnexion();
        $req = $db->prepare('UPDATE publication SET statut = :s WHERE id_publication = :id');
        $req->execute(['s' => $statut, 'id' => $id]);
    }
        // Modification par le propriétaire (le statut est recalculé par la modération)
    public function modifierPublic($id, $type, $titre, $contenu, $region, $statut, $motif)
    {
        $db = config::getConnexion();
        $req = $db->prepare('UPDATE publication
                             SET type = :type, titre = :titre, contenu = :contenu, region = :region,
                                 statut = :statut, motif_moderation = :motif
                             WHERE id_publication = :id');
        $req->execute([
            'type'    => $type,
            'titre'   => $titre,
            'contenu' => $contenu,
            'region'  => $region,
            'statut'  => $statut,
            'motif'   => $motif,
            'id'      => $id,
        ]);
    }
}