<?php
include_once '../controller/auth.php';
include_once '../controller/publicationC.php';
include_once '../controller/reponseC.php';
include_once '../controller/aimeC.php';
include_once '_publication.php';

$id = (int) ($_GET['id'] ?? 0);

$pc = new PublicationC();
$p = $pc->getPublication($id);

if (!$p || $p['etat'] !== 'publie' || $p['statut'] !== 'approuve') {
    header('Location: conseils.php');
    exit;
}

$user = utilisateurCourant();
$rc = new ReponseC();
$ac = new AimeC();
$reponses = $rc->listeReponse($id, true);
$msg = $_GET['msg'] ?? '';

$pageTitle = $p['titre'];
include 'header_front.php';
?>

<section class="container section">
    <div class="fb-feed">

        <a class="text-link" href="conseils.php">← Tous les conseils et alertes</a>

        <div style="margin-top:20px">
            <?php if ($msg === 'rattente') { ?>
                <div class="flash flash-attente">Votre réponse contient des termes inappropriés : elle est en attente de validation par l'administrateur.</div>
            <?php } elseif ($msg === 'rerreur') { ?>
                <div class="flash flash-attente">La réponse doit contenir entre 3 et 1000 caractères.</div>
            <?php } ?>

            <?php afficherPublication($p, $reponses, $user, $ac, true); ?>
        </div>

    </div>
</section>

<?php include 'footer_front.php'; ?>