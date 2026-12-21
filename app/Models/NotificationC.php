<?php

class NotificationC
{
    public function ajouter(int $idUser, string $message, string $lien): void
    {
        if ($idUser <= 0) {
            return;
        }
        $db = GeneralController::connection();

     
        $req = $db->prepare('SELECT COUNT(*) FROM notification WHERE id_user = :u AND message = :m AND lien = :l AND lu = 0');
        $req->execute(['u' => $idUser, 'm' => $message, 'l' => $lien]);
        if ((int) $req->fetchColumn() > 0) {
            return;
        }

        $ins = $db->prepare('INSERT INTO notification (id_user, message, lien) VALUES (:u, :m, :l)');
        $ins->execute(['u' => $idUser, 'm' => $message, 'l' => $lien]);
    }

    /** Prévient tous les conseillers et administrateurs (sauf les ids de $exclure). */
    public function notifierGestionnaires(string $message, string $lien, array $exclure = []): void
    {
        $db = GeneralController::connection();
        $ids = $db->query(
            "SELECT u.id_user FROM utilisateurs u
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE r.nom_role IN ('conseiller', 'administrateur')"
        )->fetchAll(PDO::FETCH_COLUMN);

        $exclure = array_map('intval', $exclure);
        foreach ($ids as $id) {
            if (!in_array((int) $id, $exclure, true)) {
                $this->ajouter((int) $id, $message, $lien);
            }
        }
    }

    public function compterNonLues(int $idUser): int
    {
        try {
            $db = GeneralController::connection();
            $req = $db->prepare('SELECT COUNT(*) FROM notification WHERE id_user = :u AND lu = 0');
            $req->execute(['u' => $idUser]);
            return (int) $req->fetchColumn();
        } catch (Throwable $e) {
            return 0; 
        }
    }

    public function liste(int $idUser): array
    {
        $db = GeneralController::connection();
        $req = $db->prepare('SELECT * FROM notification WHERE id_user = :u ORDER BY id_notification DESC LIMIT 50');
        $req->execute(['u' => $idUser]);
        return $req->fetchAll();
    }

   
    public function marquerLue(int $id, int $idUser): ?string
    {
        $db = GeneralController::connection();
        $req = $db->prepare('SELECT lien FROM notification WHERE id_notification = :id AND id_user = :u');
        $req->execute(['id' => $id, 'u' => $idUser]);
        $lien = $req->fetchColumn();
        if ($lien === false) {
            return null;
        }
        $up = $db->prepare('UPDATE notification SET lu = 1 WHERE id_notification = :id');
        $up->execute(['id' => $id]);
        return (string) $lien;
    }

    public function toutMarquerLu(int $idUser): void
    {
        $db = GeneralController::connection();
        $req = $db->prepare('UPDATE notification SET lu = 1 WHERE id_user = :u');
        $req->execute(['u' => $idUser]);
    }

   
    public function nouvelleReponse(array $r): void
    {
        $pub = (new PublicationC())->getPublication((int) $r['id_publication']);
        if (!$pub) {
            return;
        }
        $auteurId = (int) $r['id_user'];
        $lien = '/conseils/detail?id=' . (int) $r['id_publication'] . '#rep-' . (int) $r['id_reponse'];
        $prevenus = [$auteurId];

        if (!empty($r['id_parent'])) {
            $parent = (new ReponseC())->getReponse((int) $r['id_parent']);
            if ($parent && !in_array((int) $parent['id_user'], $prevenus, true)) {
                $this->ajouter((int) $parent['id_user'], $r['auteur'] . ' a répondu à votre réponse.', $lien);
                $prevenus[] = (int) $parent['id_user'];
            }
        }

        if (!in_array((int) $pub['id_user'], $prevenus, true)) {
            $titre = mb_strimwidth($pub['titre'], 0, 40, '…');
            $this->ajouter((int) $pub['id_user'], $r['auteur'] . ' a répondu à votre publication « ' . $titre . ' ».', $lien);
        }
    }
}