<?php
include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/../model/reponse.php';

class ReponseC
{
    // $seulementApprouvees = true pour le site public
    public function listeReponse($idPublication, $seulementApprouvees = false)
    {
        $db = config::getConnexion();
        try {
            $filtre = $seulementApprouvees ? " AND statut = 'approuve'" : '';
            $req = $db->prepare("SELECT * FROM reponse
                                 WHERE id_publication = :id $filtre
                                 ORDER BY date_reponse DESC, id_reponse DESC");
            $req->execute(['id' => $idPublication]);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    public function getReponse($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('SELECT * FROM reponse WHERE id_reponse = :id');
            $req->execute(['id' => $id]);
            return $req->fetch();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // retourne l'id de la nouvelle réponse
    public function addReponse($r)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO reponse (contenu, id_user, id_publication, auteur, statut, motif_moderation, id_parent)
                                 VALUES (:contenu, :id_user, :id_publication, :auteur, :statut, :motif, :parent)');
            $req->execute([
                'contenu'        => $r->getContenu(),
                'id_user'        => $r->getIdUser(),
                'id_publication' => $r->getIdPublication(),
                'auteur'         => $r->getAuteur(),
                'statut'         => $r->getStatut(),
                'motif'          => $r->getMotif(),
                'parent'         => $r->getIdParent(),
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // supprime aussi les réponses de cette réponse
    public function deleteReponse($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM reponse WHERE id_reponse = :id OR id_parent = :id2');
            $req->execute(['id' => $id, 'id2' => $id]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // ----- Modération -----
    public function listeEnAttente()
    {
        $db = config::getConnexion();
        return $db->query("SELECT r.*, p.titre AS titre_publication
                           FROM reponse r JOIN publication p ON p.id_publication = r.id_publication
                           WHERE r.statut = 'en_attente' ORDER BY r.id_reponse DESC")->fetchAll();
    }

    public function compterEnAttente(): int
    {
        $db = config::getConnexion();
        return (int) $db->query("SELECT COUNT(*) FROM reponse WHERE statut = 'en_attente'")->fetchColumn();
    }

    public function changerStatut($id, $statut)
    {
        if (!in_array($statut, ['approuve', 'refuse'], true)) {
            return;
        }
        $db = config::getConnexion();
        $req = $db->prepare('UPDATE reponse SET statut = :s WHERE id_reponse = :id');
        $req->execute(['s' => $statut, 'id' => $id]);
    }
}