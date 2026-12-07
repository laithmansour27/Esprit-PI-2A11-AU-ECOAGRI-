<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Newsreader:ital,opsz,wght@1,6..72,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/shared/style.css">
</head>
<body class="dashboard-body">
    <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="<?= h(app_url('home')) ?>"><span>Accueil</span></a></li>
        <li><a href="<?= h(app_url('dashboard')) ?>"><span>Vue D'ensemble</span></a></li>
        <li><a href="<?= h(app_url('parcelles')) ?>"><span>Parcelles et Cultures</span></a></li>
        <li><a href="<?= h(app_url('irrigation')) ?>"><span>Irrigation</span></a></li>
        <li><a href="<?= h(app_url('marketplace')) ?>"><span>Marketplace</span></a></li>
        <li><a href="<?= h(app_url('dechets')) ?>"><span>Dechets Agricoles</span></a></li>
        <li><a href="<?= h(app_url('conseils')) ?>"><span>Conseils et Alertes</span></a></li>
        <li><a href="<?= h(app_url('users')) ?>"><span>utilisateurs</span></a></li>
        <li><a href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>
  <div class="dashboard-shell">
    <header class="dashboard-header"><span>Connexion</span><a class="button small" href="<?= h(app_url('register')) ?>">Créer un compte</a></header>
    <main id="main" class="dashboard-main">
    <section class="container auth-section" aria-labelledby="login-title">
      <div class="auth-story">
        <p class="eyebrow">BIENVENUE CHEZ ECOAGRI</p>
        <h1 id="login-title">Votre terre.<br><em>Votre espace.</em></h1>
        <p>Accédez à votre espace ECOAGRI.</p>
        <img src="assets/shared/landscape.svg" alt="Illustration paysage agricole">
      </div>
      <article class="auth-card panel">
        <span class="module-icon" aria-hidden="true">♧</span>
        <h2>Heureux de vous retrouver.</h2>
        <?php render_flash(); ?>
        <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form action="<?= h(app_url('login')) ?>" method="post">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required value="<?= h(post_string('email')) ?>"></div>
          <div class="field"><label for="password">Mot de passe</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
          <button class="button" type="submit">Se connecter ↗</button>
        </form>
        <p class="auth-switch">Pas encore de compte ? <a href="<?= h(app_url('register')) ?>">Nous rejoindre</a></p>
      </article>
    </section>
  </main>
    <footer class="dashboard-footer">© 2026 ECOAGRI</footer>
  </div>
</body>
</html>

