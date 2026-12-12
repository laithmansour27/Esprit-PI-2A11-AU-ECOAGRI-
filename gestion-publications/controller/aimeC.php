<?php
include_once __DIR__ . '/../config.php';

class AimeC
{
    // total des J'aime + est-ce que cet utilisateur a aimé
    public function infos(string $cible, int $id, int $idUser): array
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(id_user = :u), 0) AS moi
                                 FROM aime WHERE cible = :c AND id_cible = :i');
            $req->execute(['u' => $idUser, 'c' => $cible, 'i' => $id]);
            $r = $req->fetch();
            return ['total' => (int) $r['total'], 'moi' => ((int) $r['moi']) > 0];
        } catch (Exception $e) {
            return ['total' => 0, 'moi' => false];
        }
    }

    // aime / retire le J'aime
    public function basculer(string $cible, int $id, int $idUser): array
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT id_aime FROM aime WHERE cible = :c AND id_cible = :i AND id_user = :u');
        $req->execute(['c' => $cible, 'i' => $id, 'u' => $idUser]);

        if ($req->fetch()) {
            $del = $db->prepare('DELETE FROM aime WHERE cible = :c AND id_cible = :i AND id_user = :u');
            $del->execute(['c' => $cible, 'i' => $id, 'u' => $idUser]);
        } else {
            $ins = $db->prepare('INSERT INTO aime (cible, id_cible, id_user) VALUES (:c, :i, :u)');
            $ins->execute(['c' => $cible, 'i' => $id, 'u' => $idUser]);
        }
        return $this->infos($cible, $id, $idUser);
    }
}