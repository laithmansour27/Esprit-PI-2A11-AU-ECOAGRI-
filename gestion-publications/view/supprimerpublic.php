<?php
include_once '../controller/auth.php';
include_once '../controller/publicationC.php';
include_once '../controller/reponseC.php';

$user = exigerConnexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($type === 'publication') {
        $p = (new PublicationC())->getPublication($id);
        if ($p && (int) $p['id_user'] === $user['id_user']) {
            (new PublicationC())->deletePublication($id);
        }
    } elseif ($type === 'reponse') {
        $r = (new ReponseC())->getReponse($id);
        if ($r && (int) $r['id_user'] === $user['id_user']) {
            (new ReponseC())->deleteReponse($id);
        }
    }
}

header('Location: conseils.php?msg=supprime');
exit;