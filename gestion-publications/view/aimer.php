<?php
header('Content-Type: application/json; charset=utf-8');
include_once '../controller/auth.php';
include_once '../controller/publicationC.php';
include_once '../controller/reponseC.php';
include_once '../controller/aimeC.php';
include_once '../controller/notificationC.php';

$user = utilisateurCourant();
if (!$user) {
    http_response_code(401);
    echo json_encode(['erreur' => 'connexion']);
    exit;
}

$cible = $_POST['cible'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
if (!in_array($cible, ['publication', 'reponse'], true) || $id <= 0) {
    http_response_code(400);
    echo json_encode(['erreur' => 'invalide']);
    exit;
}

if ($cible === 'publication') {
    $row = (new PublicationC())->getPublication($id);
    $idPub = $id;
} else {
    $row = (new ReponseC())->getReponse($id);
    $idPub = $row ? (int) $row['id_publication'] : 0;
}

// on n'aime que du contenu approuvé
if (!$row || $row['statut'] !== 'approuve') {
    http_response_code(404);
    echo json_encode(['erreur' => 'introuvable']);
    exit;
}

$res = (new AimeC())->basculer($cible, $id, $user['id_user']);

// notification au propriétaire (pas à soi-même)
if ($res['moi'] && (int) $row['id_user'] !== $user['id_user']) {
    $texte = $cible === 'publication' ? ' a aimé votre publication.' : ' a aimé votre réponse.';
    $lien = 'detail.php?id=' . $idPub . ($cible === 'reponse' ? '#rep-' . $id : '');
    (new NotificationC())->ajouter((int) $row['id_user'], $user['nom'] . $texte, $lien);
}

echo json_encode($res);