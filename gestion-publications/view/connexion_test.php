<?php
include_once '../controller/auth.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['user']);
    header('Location: conseils.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $id = (int) ($_POST['id_user'] ?? 0);
    if ($nom !== '' && $id > 0) {
        $_SESSION['user'] = ['id_user' => $id, 'nom' => mb_substr($nom, 0, 60), 'nom_role' => 'agriculteur'];
        header('Location: conseils.php');
        exit;
    }
}

$pageTitle = 'Connexion (test)';
include 'header_front.php';
?>
<section class="container section">
    <div class="fb-feed">
        <h1>Connexion (test)</h1>
        <p class="muted">Page temporaire : choisissez un nom et un numéro d'utilisateur (ex : 2, puis 3 dans un autre test).</p>
        <div class="panel">
            <form method="post" class="crud-form">
                <label>Nom <input type="text" name="nom" placeholder="Ahmed"></label>
                <label>Numéro utilisateur <input type="number" name="id_user" min="1" value="2"></label>
                <div class="full"><button class="button" type="submit">Se connecter</button></div>
            </form>
        </div>
    </div>
</section>
<?php include 'footer_front.php'; ?>