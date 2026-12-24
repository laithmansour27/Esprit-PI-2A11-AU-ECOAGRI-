<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$error = null;
try {
    if (current_user() !== null) {
        redirect_to('dashboard.php');
    }
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
    verify_csrf();
    $name = post_string('nom');
    $phone = post_string('telephone');
    $role = post_string('role');
    $email = strtolower(post_string('email'));
    $password = post_string('password', false);
    $confirmation = post_string('password_confirmation', false);
    $allowedRoles = ['agriculteur', 'conseiller', 'acheteur'];

    if (mb_strlen($name, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, $allowedRoles, true)) {
        $error = 'Vérifiez les informations saisies.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (!hash_equals($password, $confirmation)) {
        $error = 'Les deux mots de passe ne correspondent pas.';
    } else {
        try {
            $emailExists = db_call(function (PDO $db) use ($email): bool {
                $statement = $db->prepare('SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1');
                $statement->execute([$email]);

                return (bool) $statement->fetchColumn();
            });

            if ($emailExists) {
                $error = 'Cette adresse e-mail est déjà associée à un compte.';
            } else {
                db_call(function (PDO $db) use ($name, $email, $password, $phone, $role): void {
                    $statement = $db->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, telephone, role) VALUES (?, ?, ?, ?, ?)');
                    // Projet universitaire : mot de passe stocke exactement tel que saisi.
                    $statement->execute([$name, $email, $password, $phone !== '' ? $phone : null, $role]);
                });
                set_flash('success', 'Votre compte est créé. Vous pouvez maintenant vous connecter.');
                redirect_to('login.php');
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
  <title>Inscription | ECOAGRI</title>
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
    <header class="dashboard-header"><span>Inscription</span><a class="button small" href="./login.php">Se connecter</a></header>
    <main id="main" class="dashboard-main">
    <section class="container auth-section" aria-labelledby="register-title">
      <div class="auth-story">
        <p class="eyebrow">REJOINDRE ECOAGRI</p>
        <h1 id="register-title">Créez votre <em>compte.</em></h1>
        <p>Agriculteur, conseiller ou acheteur.</p>
        <img src="./landscape.svg" alt="Illustration paysage agricole">
      </div>
      <article class="auth-card panel">
        <h2>Inscription</h2>
        <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form action="./register.php" method="post">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <div class="field"><label for="nom">Nom complet</label><input id="nom" name="nom" type="text" autocomplete="name" required minlength="2" value="<?= h(post_string('nom')) ?>"></div>
          <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" type="tel" autocomplete="tel" placeholder="+216 ..." value="<?= h(post_string('telephone')) ?>"></div>
          <div class="field"><label for="role">Profil</label><select id="role" name="role" required><option value="">Choisir un profil</option><?php foreach (['agriculteur' => 'Agriculteur', 'conseiller' => 'Conseiller', 'acheteur' => 'Acheteur'] as $value => $label): ?><option value="<?= h($value) ?>"<?= post_string('role') === $value ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= h(post_string('email')) ?>"></div>
          <div class="field"><label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8"></div>
          <div class="field"><label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8"></div>
          <button class="button" type="submit">Créer mon compte ↗</button>
        </form>
      </article>
    </section>
  </main>
    <footer class="dashboard-footer">© 2026 ECOAGRI</footer>
  </div>
</body>
</html>

