<?php
include_once __DIR__ . '/../config.php';
include_once __DIR__ . '/publicationC.php';
include_once __DIR__ . '/reponseC.php';

class NotificationC
{
    public function ajouter(int $idUser, string $message, string $lien): void
    {
        if ($idUser <= 0) {
            return;
        }
        $db = config::getConnexion();

        // pas de doublon non lu (évite le spam si on aime / désaime)
        $req = $db->prepare('SELECT COUNT(*) FROM notification WHERE id_user = :u AND message = :m AND lien = :l AND lu = 0');
        $req->execute(['u' => $idUser, 'm' => $message, 'l' => $lien]);
        if ((int) $req->fetchColumn() > 0) {
            return;
        }

        $ins = $db->prepare('INSERT INTO notification (id_user, message, lien) VALUES (:u, :m, :l)');
        $ins->execute(['u' => $idUser, 'm' => $message, 'l' => $lien]);
    }

    public function compterNonLues(int $idUser): int
    {
        try {
            $db = config::getConnexion();
            $req = $db->prepare('SELECT COUNT(*) FROM notification WHERE id_user = :u AND lu = 0');
            $req->execute(['u' => $idUser]);
            return (int) $req->fetchColumn();
        } catch (Throwable $e) {
            return 0; // table pas encore créée : ne pas casser le site
        }
    }

    public function liste(int $idUser): array
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM notification WHERE id_user = :u ORDER BY id_notification DESC LIMIT 50');
        $req->execute(['u' => $idUser]);
        return $req->fetchAll();
    }

    // marque comme lue et retourne le lien (ou null si ce n'est pas la sienne)
    public function marquerLue(int $id, int $idUser): ?string
    {
        $db = config::getConnexion();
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
        $db = config::getConnexion();
        $req = $db->prepare('UPDATE notification SET lu = 1 WHERE id_user = :u');
        $req->execute(['u' => $idUser]);
    }

    // Prévient le propriétaire de la publication (et de la réponse parente)
    public function nouvelleReponse(array $r): void
    {
        $pub = (new PublicationC())->getPublication((int) $r['id_publication']);
        if (!$pub) {
            return;
        }
        $auteurId = (int) $r['id_user'];
        $lien = 'detail.php?id=' . (int) $r['id_publication'] . '#rep-' . (int) $r['id_reponse'];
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