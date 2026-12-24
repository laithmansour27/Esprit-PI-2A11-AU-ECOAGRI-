<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription | ECOAGRI</title>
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
    <header class="dashboard-header"><span>Inscription</span><a class="button small" href="<?= h(app_url('login')) ?>">Se connecter</a></header>
    <main id="main" class="dashboard-main">
    <section class="container auth-section" aria-labelledby="register-title">
      <div class="auth-story">
        <p class="eyebrow">REJOINDRE ECOAGRI</p>
        <h1 id="register-title">Créez votre <em>compte.</em></h1>
        <p>Agriculteur, conseiller ou acheteur.</p>
        <img src="assets/shared/landscape.svg" alt="Illustration paysage agricole">
      </div>
      <article class="auth-card panel">
        <h2>Inscription</h2>
        <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form action="<?= h(app_url('register')) ?>" method="post">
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

