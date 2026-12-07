<?php
include_once '../controller/auth.php';
include_once '../controller/utilisateurC.php';

if (utilisateurCourant()) {
    header('Location: conseils.php');
    exit;
}

$erreur = '';
$nom = trim($_POST['nom'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mdp = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['mot_de_passe2'] ?? '';
    $uc = new UtilisateurC();

    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 60) {
        $erreur = 'Le nom doit contenir entre 2 et 60 caractères.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $erreur = 'Adresse email invalide.';
    } elseif (strlen($mdp) < 6) {
        $erreur = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($mdp !== $mdp2) {
        $erreur = 'Les deux mots de passe ne sont pas identiques.';
    } elseif ($uc->parEmail($email)) {
        $erreur = 'Un compte existe déjà avec cet email.';
    } else {
        $id = $uc->inscrire($nom, $email, $mdp);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id_user' => $id, 'nom' => $nom, 'nom_role' => 'membre'];
        header('Location: conseils.php');
        exit;
    }
}

$pageTitle = 'Créer un compte';
include 'header_front.php';
?>

<section class="auth">
    <aside class="auth-art" aria-hidden="true">
        <div class="auth-sun"></div>
        <h2>Semez une idée, récoltez des réponses.</h2>
        <p>Rejoignez les agriculteurs qui partagent conseils et alertes en Tunisie.</p>
        <div class="auth-rows">
            <?php foreach ([4, 12, 20, 28, 36, 44, 52, 60, 68, 76, 84, 92] as $k => $x) {
                $h = 34 + (($k * 17) % 36); ?>
                <svg class="sprout" style="left:<?= $x; ?>%;animation-delay:<?= ($k % 6) / 10; ?>s" width="26" height="<?= $h; ?>" viewBox="0 0 26 <?= $h; ?>">
                    <path d="M13 <?= $h; ?>V10" stroke="#9bd18a" stroke-width="3" stroke-linecap="round" fill="none"/>
                    <path d="M13 14C2 14 2 2 2 2c11 0 11 12 11 12ZM13 10C24 10 24 0 24 0c-11 0-11 10-11 10Z" fill="#9bd18a"/>
                </svg>
            <?php } ?>
        </div>
    </aside>

    <div class="auth-form">
        <h1>Créer un compte</h1>
        <p class="muted">Pour publier, aimer et répondre.</p>

        <form method="post" class="crud-form">
            <label class="full">
                Nom
                <input type="text" name="nom" maxlength="60" autocomplete="name" value="<?= htmlspecialchars($nom); ?>">
            </label>
            <label class="full">
                Email
                <input type="email" name="email" maxlength="100" autocomplete="email" value="<?= htmlspecialchars($email); ?>">
            </label>
            <label>
                Mot de passe
                <input type="password" id="mdp" name="mot_de_passe" autocomplete="new-password">
            </label>
            <label>
                Confirmer le mot de passe
                <input type="password" name="mot_de_passe2" autocomplete="new-password">
            </label>

            <div class="grow-meter full" aria-live="polite"><i></i><i></i><i></i><i></i><span id="niveau">Graine</span></div>

            <p class="form-error full"><?= htmlspecialchars($erreur); ?></p>

            <div class="full">
                <button class="button" type="submit">Créer mon compte</button>
                <a class="text-link" href="connexion.php" style="margin-left:14px">J'ai déjà un compte</a>
            </div>
        </form>
    </div>
</section>

<script>
(function () {
    var mdp = document.getElementById('mdp'), barres = document.querySelectorAll('.grow-meter i'),
        niveau = document.getElementById('niveau'), noms = ['Graine', 'Pousse', 'Tige', 'Arbre solide'];
    mdp.addEventListener('input', function () {
        var v = mdp.value, s = 0;
        if (v) {
            s = (v.length >= 6) + (/[A-Z]/.test(v) && /[a-z]/.test(v)) + /\d/.test(v) + /[^A-Za-z0-9]/.test(v);
        }
        barres.forEach(function (b, i) { b.classList.toggle('on', i < s); });
        niveau.textContent = noms[Math.max(0, s - 1)];
    });
})();
</script>