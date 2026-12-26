<?php

class ReponseC
{
   
    public function listeReponse($idPublication, $seulementApprouvees = false)
    {
        $db = GeneralController::connection();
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
        $db = GeneralController::connection();
        try {
            $req = $db->prepare('SELECT * FROM reponse WHERE id_reponse = :id');
            $req->execute(['id' => $id]);
            return $req->fetch();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

   
    public function addReponse($r)
    {
        $db = GeneralController::connection();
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

    
    public function deleteReponse($id)
    {
        $db = GeneralController::connection();
        try {
            $req = $db->prepare('DELETE FROM reponse WHERE id_reponse = :id OR id_parent = :id2');
            $req->execute(['id' => $id, 'id2' => $id]);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

   
    public function listeEnAttente()
    {
        $db = GeneralController::connection();
        return $db->query("SELECT r.*, p.titre AS titre_publication
                           FROM reponse r JOIN publication p ON p.id_publication = r.id_publication
                           WHERE r.statut = 'en_attente' ORDER BY r.id_reponse DESC")->fetchAll();
    }

    public function compterEnAttente(): int
    {
        $db = GeneralController::connection();
        return (int) $db->query("SELECT COUNT(*) FROM reponse WHERE statut = 'en_attente'")->fetchColumn();
    }

    public function changerStatut($id, $statut)
    {
        if (!in_array($statut, ['approuve', 'refuse'], true)) {
            return;
        }
        $db = GeneralController::connection();
        $req = $db->prepare('UPDATE reponse SET statut = :s WHERE id_reponse = :id');
        $req->execute(['s' => $statut, 'id' => $id]);
    }
}