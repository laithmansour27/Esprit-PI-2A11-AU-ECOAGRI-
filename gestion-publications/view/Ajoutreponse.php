<?php
include '../controller/reponseC.php';

$idp = (int) ($_POST['id_publication'] ?? 0);
$contenu = trim($_POST['contenu'] ?? '');

if ($idp <= 0 || mb_strlen($contenu) < 3 || mb_strlen($contenu) > 1000) {
    header('Location: listereponse.php?id=' . $idp . '&erreur=' . urlencode('La réponse doit contenir entre 3 et 1000 caractères.'));
    exit;
}

$rc = new ReponseC();
$r = new Reponse($contenu, $idp, 1, null, 'Conseiller');
$rc->addReponse($r);

header('Location: listereponse.php?id=' . $idp);
exit;<?php
include '../controller/reponseC.php';

$idp = (int) ($_POST['id_publication'] ?? 0);
$contenu = trim($_POST['contenu'] ?? '');

if ($idp <= 0 || mb_strlen($contenu) < 3 || mb_strlen($contenu) > 1000) {
    header('Location: listereponse.php?id=' . $idp . '&erreur=' . urlencode('La réponse doit contenir entre 3 et 1000 caractères.'));
    exit;
}

$rc = new ReponseC();
$r = new Reponse($contenu, $idp, 1, null, 'Conseiller');
$rc->addReponse($r);

header('Location: listereponse.php?id=' . $idp);
exit;