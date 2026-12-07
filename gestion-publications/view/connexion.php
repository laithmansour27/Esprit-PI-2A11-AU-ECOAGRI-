<?php
include_once '../controller/auth.php';
include_once '../controller/utilisateurC.php';

if (utilisateurCourant()) {
    header('Location: conseils.php');
    exit;
}

$erreur = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mdp = $_POST['mot_de_passe'] ?? '';
    $u = (new UtilisateurC())->parEmail($email);

    if ($u && password_verify($mdp, $u['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id_user' => (int) $u['id_user'], 'nom' => $u['nom'], 'nom_role' => 'membre'];
        header('Location: conseils.php');
        exit;
    }
    $erreur = 'Email ou mot de passe incorrect.';
}

$pageTitle = 'Connexion';
include 'header_front.php';
?>

<section class="auth auth--login">
    <div class="auth-form">
        <h1>Connexion</h1>
        <p class="muted">Content de vous revoir.</p>

        <form method="post" class="crud-form">
            <label class="full">
                Email
                <input type="email" name="email" maxlength="100" autocomplete="email" value="<?= htmlspecialchars($email); ?>">
            </label>
            <label class="full">
                Mot de passe
                <span class="pwd">
                    <input type="password" id="mdp" name="mot_de_passe" autocomplete="current-password">
                    <button type="button" id="voir-mdp" aria-label="Afficher le mot de passe">👁️</button>
                </span>
            </label>

            <p class="form-error full"><?= htmlspecialchars($erreur); ?></p>

            <div class="full">
                <button class="button" type="submit">Se connecter</button>
                <a class="text-link" href="inscription.php" style="margin-left:14px">Créer un compte</a>
            </div>
        </form>
    </div>

    <aside class="auth-art" aria-hidden="true">
        <div class="auth-sun"></div>
        <h2>Vos champs vous attendent.</h2>
        <p>Retrouvez les conseils et les alertes de la communauté.</p>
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
</section>

<script>
document.getElementById('voir-mdp').addEventListener('click', function () {
    var champ = document.getElementById('mdp'), visible = champ.type === 'text';
    champ.type = visible ? 'password' : 'text';
    this.textContent = visible ? '👁️' : '🙈';
    this.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
});
</script>