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
  <link rel="stylesheet" href="<?= h(asset('assets/shared/style.css')) ?>">
</head>
<body class="dashboard-body auth-body">
  <div class="dashboard-shell">
    <header class="dashboard-header"><a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a></header>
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
          <div class="auth-actions">
            <button class="button" type="submit">Se connecter ↗</button>
            <a class="button button-outline" href="<?= h(app_url('register')) ?>">Créer un compte</a>
          </div>
        </form>
        <p class="auth-switch">Pas encore de compte ? <a href="<?= h(app_url('register')) ?>">Nous rejoindre</a></p>
      </article>
    </section>
  </main>
    <footer class="dashboard-footer">© 2026 ECOAGRI</footer>
  </div>
</body>
</html>

