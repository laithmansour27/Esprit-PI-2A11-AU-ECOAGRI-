<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$error = null;
$user = null;
try {
    $user = current_user();
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
}

if ($user !== null) {
    redirect_to('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
    verify_csrf();
    $email = strtolower(post_string('email'));
    $password = post_string('password', false);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Vérifiez votre adresse e-mail et votre mot de passe.';
    } else {
        try {
            $account = db_call(function (PDO $db) use ($email): ?array {
                $statement = $db->prepare('SELECT id_user, nom, mot_de_passe FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1');
                $statement->execute([$email]);
                $account = $statement->fetch();

                return $account ?: null;
            });

            $storedPassword = $account['mot_de_passe'] ?? '';
            $passwordMatches = $account !== null && password_verify($password, $storedPassword);
            $legacyPasswordMatches = $account !== null && !$passwordMatches && hash_equals($storedPassword, $password);

            if (!$passwordMatches && !$legacyPasswordMatches) {
                $error = 'Adresse e-mail ou mot de passe incorrect.';
            } else {
                // Pas de re-hachage : le mot de passe doit rester identique dans la BD.
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $account['id_user'];
                unset($_SESSION['csrf_token']);
                redirect_to('dashboard.php');
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion | ECOAGRI</title>
  <link rel="icon" href="./logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Newsreader:ital,opsz,wght@1,6..72,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">
    <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="./index.html" aria-label="ECOAGRI accueil"><img src="./logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="./index.html"><span>Accueil</span></a></li>
        <li><a href="./dashboard.php"><span>Vue D'ensemble</span></a></li>
        <li><a href="./parcelles.php"><span>Parcelles et Cultures</span></a></li>
        <li><a href="./irrigation.php"><span>Irrigation</span></a></li>
        <li><a href="./marketplace.php"><span>Marketplace</span></a></li>
        <li><a href="./dechets.php"><span>Dechets Agricoles</span></a></li>
        <li><a href="./conseils.php"><span>Conseils et Alertes</span></a></li>
        <li><a href="./users.php"><span>utilisateurs</span></a></li>
        <li><a href="./equipements.php"><span>Equipements</span></a></li>
        <li><a href="./profile.php"><span>Profil</span></a></li>
        <li><a href="./index.html" class="logout"><span>Se deconnecter</span></a></li>
      </ul>
    </nav>
  </aside>
  <div class="dashboard-shell">
    <header class="dashboard-header"><span>Connexion</span><a class="button small" href="./register.php">Créer un compte</a></header>
    <main id="main" class="dashboard-main">
    <section class="container auth-section" aria-labelledby="login-title">
      <div class="auth-story">
        <p class="eyebrow">BIENVENUE CHEZ ECOAGRI</p>
        <h1 id="login-title">Votre terre.<br><em>Votre espace.</em></h1>
        <p>Accédez à votre espace ECOAGRI.</p>
        <img src="./landscape.svg" alt="Illustration paysage agricole">
      </div>
      <article class="auth-card panel">
        <span class="module-icon" aria-hidden="true">♧</span>
        <h2>Heureux de vous retrouver.</h2>
        <?php render_flash(); ?>
        <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form action="./login.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= h(post_string('email')) ?>"></div>
          <div class="field"><label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
          <button class="button" type="submit">Se connecter ↗</button>
        </form>
        <p class="auth-switch">Pas encore de compte ? <a href="./register.php">Nous rejoindre</a></p>
      </article>
    </section>
  </main>
    <footer class="dashboard-footer">© 2026 ECOAGRI</footer>
  </div>
</body>
</html>

