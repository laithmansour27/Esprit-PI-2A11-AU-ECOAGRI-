<?php
include_once '../controller/auth.php';
include_once '../controller/publicationC.php';
include_once '../controller/reponseC.php';
include_once '../controller/moderation.php';
include_once '../controller/notificationC.php';

$user = exigerConnexion();

$id = (int) ($_POST['id_publication'] ?? 0);
$idParent = (int) ($_POST['id_parent'] ?? 0);
$contenu = trim($_POST['contenu'] ?? '');
$retourFeed = ($_POST['retour'] ?? '') === 'conseils';

function retourPage(bool $feed, int $id, string $msg = ''): void
{
    if ($feed) {
        header('Location: conseils.php' . ($msg !== '' ? '?msg=' . $msg : '') . '#pub-' . $id);
    } else {
        header('Location: detail.php?id=' . $id . ($msg !== '' ? '&msg=' . $msg : ''));
    }
    exit;
}

$pc = new PublicationC();
$p = $pc->getPublication($id);
if (!$p || $p['etat'] !== 'publie' || $p['statut'] !== 'approuve') {
    header('Location: conseils.php');
    exit;
}

$rc = new ReponseC();

// Réponse à une réponse : le parent doit exister, être approuvé et dans la même publication
if ($idParent > 0) {
    $parent = $rc->getReponse($idParent);
    if (!$parent || (int) $parent['id_publication'] !== $id || $parent['statut'] !== 'approuve') {
        header('Location: conseils.php');
        exit;
    }
    // max 2 niveaux : répondre à une réponse d'une réponse => rattaché à la réponse principale
    if (!empty($parent['id_parent'])) {
        $idParent = (int) $parent['id_parent'];
    }
}

if (mb_strlen($contenu) < 3 || mb_strlen($contenu) > 1000) {
    retourPage($retourFeed, $id, 'rerreur');
}

// Modération automatique
$decision = moderer($contenu, $user['nom']);

$idNouveau = $rc->addReponse(new Reponse(
    $contenu, $id, $user['id_user'], null, $user['nom'],
    $decision['statut'], $decision['motif'], $idParent > 0 ? $idParent : null
));

if ($decision['statut'] === 'approuve') {
    (new NotificationC())->nouvelleReponse($rc->getReponse($idNouveau));
    retourPage($retourFeed, $id);
}

retourPage($retourFeed, $id, 'rattente');