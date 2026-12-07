<?php
include_once '../controller/publicationC.php';
include_once '../controller/reponseC.php';
include_once '../controller/notificationC.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $accepte = ($_POST['action'] ?? '') === 'accepter';
    $statut = $accepte ? 'approuve' : 'refuse';
    $nc = new NotificationC();

    if ($id > 0 && $type === 'publication') {
        $pc = new PublicationC();
        $p = $pc->getPublication($id);
        if ($p && $p['statut'] === 'en_attente') {
            $pc->changerStatut($id, $statut);
            $titre = mb_strimwidth($p['titre'], 0, 40, '…');
            $nc->ajouter(
                (int) $p['id_user'],
                $accepte
                    ? 'Votre publication « ' . $titre . ' » a été acceptée.'
                    : 'Votre publication « ' . $titre . ' » a été refusée par l\'administrateur.',
                $accepte ? 'detail.php?id=' . $id : 'conseils.php'
            );
        }
    } elseif ($id > 0 && $type === 'reponse') {
        $rc = new ReponseC();
        $r = $rc->getReponse($id);
        if ($r && $r['statut'] === 'en_attente') {
            $rc->changerStatut($id, $statut);
            $lien = 'detail.php?id=' . (int) $r['id_publication'] . '#rep-' . $id;
            $nc->ajouter(
                (int) $r['id_user'],
                $accepte ? 'Votre réponse a été acceptée.' : 'Votre réponse a été refusée par l\'administrateur.',
                $accepte ? $lien : 'conseils.php'
            );
            // une fois acceptée, on prévient le propriétaire de la publication
            if ($accepte) {
                $nc->nouvelleReponse($r);
            }
        }
    }
}

$retour = ($_POST['retour'] ?? '') === 'listepublication.php' ? 'listepublication.php' : 'moderation.php';
header('Location: ' . $retour);
exit;