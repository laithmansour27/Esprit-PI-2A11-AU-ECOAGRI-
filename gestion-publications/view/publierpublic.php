<?php
include_once '../controller/auth.php';
include_once '../controller/publicationC.php';
include_once '../controller/validation.php';
include_once '../controller/moderation.php';

$user = exigerConnexion();

// Valeurs imposées par le serveur
$_POST['niveau'] = 'info';
$_POST['etat'] = 'publie';
$_POST['date_publication'] = date('Y-m-d');

$erreur = validerPublicationPHP($_POST);
if ($erreur !== '') {
    header('Location: conseils.php?erreur=' . urlencode($erreur) . '#composer');
    exit;
}

$auteur = $user['nom'];
$titre = trim($_POST['titre']);
$contenu = trim($_POST['contenu']);
$region = trim($_POST['region']);

// Modération automatique
$decision = moderer($titre, $contenu, $region, $auteur);

$pc = new PublicationC();
$p = new Publication(
    $_POST['type'], $titre, $contenu, 'info', $region, date('Y-m-d'), 'publie',
    $user['id_user'], null, $auteur, $decision['statut'], $decision['motif']
);
$pc->addPublication($p);

header('Location: conseils.php?msg=' . ($decision['statut'] === 'en_attente' ? 'attente' : 'ok'));
exit;