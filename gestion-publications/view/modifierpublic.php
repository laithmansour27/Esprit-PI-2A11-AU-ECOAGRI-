<?php
include_once '../controller/auth.php';
include_once '../controller/publicationC.php';
include_once '../controller/validation.php';
include_once '../controller/moderation.php';

$user = exigerConnexion();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$pc = new PublicationC();
$p = $pc->getPublication($id);

// seul le propriétaire peut modifier
if (!$p || (int) $p['id_user'] !== $user['id_user']) {
    header('Location: conseils.php');
    exit;
}

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_POST['niveau'] = $p['niveau'];
    $_POST['etat'] = 'publie';
    $_POST['date_publication'] = date('Y-m-d'); // seulement pour la validation

    $erreur = validerPublicationPHP($_POST);
    if ($erreur === '') {
        $titre = trim($_POST['titre']);
        $contenu = trim($_POST['contenu']);
        $region = trim($_POST['region']);

        // nouvelle modération après modification
        $decision = moderer($titre, $contenu, $region);
        $pc->modifierPublic($id, $_POST['type'], $titre, $contenu, $region, $decision['statut'], $decision['motif']);

        header('Location: conseils.php?msg=' . ($decision['statut'] === 'en_attente' ? 'attente' : 'modifie'));
        exit;
    }

    // garder ce que l'utilisateur a tapé
    $p['titre'] = $_POST['titre'] ?? $p['titre'];
    $p['type'] = $_POST['type'] ?? $p['type'];
    $p['region'] = $_POST['region'] ?? $p['region'];
    $p['contenu'] = $_POST['contenu'] ?? $p['contenu'];
}

$pageTitle = 'Modifier ma publication';
include 'header_front.php';
?>

<section class="container section">
    <div class="fb-feed">

        <a class="text-link" href="conseils.php">← Retour</a>
        <h1 style="margin-top:22px">Modifier ma publication</h1>

        <div class="panel">
            <form method="post" action="modifierpublic.php" class="crud-form" onsubmit="return validerPublication()">

                <input type="hidden" name="id" value="<?= (int) $p['id_publication']; ?>">
                <input type="hidden" id="date_publication" name="date_publication" value="<?= date('Y-m-d'); ?>">

                <label>
                    Titre
                    <input type="text" id="titre" name="titre" maxlength="100" value="<?= htmlspecialchars($p['titre']); ?>">
                </label>

                <label>
                    Catégorie
                    <select id="type" name="type">
                        <option value="conseil" <?= $p['type'] === 'conseil' ? 'selected' : ''; ?>>Conseil</option>
                        <option value="alerte" <?= $p['type'] === 'alerte' ? 'selected' : ''; ?>>Alerte</option>
                    </select>
                </label>

                <label>
                    Région
                    <input type="text" id="region" name="region" maxlength="50" value="<?= htmlspecialchars($p['region']); ?>">
                </label>

                <label class="full">
                    Contenu
                    <textarea id="contenu" name="contenu"><?= htmlspecialchars($p['contenu']); ?></textarea>
                </label>

                <p id="erreur" class="form-error full"><?= htmlspecialchars($erreur); ?></p>

                <div class="full">
                    <button class="button" type="submit">Enregistrer</button>
                </div>

            </form>
        </div>

    </div>
</section>

<?php include 'footer_front.php'; ?>