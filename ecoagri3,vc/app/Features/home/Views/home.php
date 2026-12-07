<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ECOAGRI | Accueil</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Newsreader:ital,opsz,wght@1,6..72,400;1,6..72,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/shared/style.css">
</head>
<body>
  <a class="skip" href="#main">Aller au contenu</a>
  <div class="app-shell">
    <header class="site-header container home-header">
      <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
      <nav aria-label="Navigation principale">
        <ul class="nav-list">
          <li><a class="active" aria-current="page" href="<?= h(app_url('home')) ?>">Accueil</a></li>
          <li><a href="<?= h(app_url('dashboard')) ?>">Vue d'ensemble</a></li>
          <li><a href="<?= h(app_url('irrigation')) ?>">Irrigation</a></li>
          <li><a href="<?= h(app_url('marketplace')) ?>">Marketplace</a></li>
          <li><a href="<?= h(app_url('dechets')) ?>">Déchets agricoles</a></li>
          <li><a href="<?= h(app_url('conseils')) ?>">Conseils et alertes</a></li>
          <li><a href="<?= h(app_url('equipements')) ?>">Équipements</a></li>
        </ul>
      </nav>
      <?php if ($user): ?>
        <div class="user-dropdown" aria-label="Compte utilisateur">
          <button class="profile-trigger" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Menu utilisateur de <?= h($user['nom']) ?>">
            <span class="avatar"><?= h($initial) ?></span>
          </button>
          <div class="dropdown-menu" id="userDropdownMenu">
            <a class="dropdown-item" href="<?= h(app_url('profile')) ?>">Mon profil</a>
            <form class="dropdown-item" action="<?= h(app_url('logout')) ?>" method="post">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <button class="dropdown-logout" type="submit">Déconnexion</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </header>

    <main id="main" class="main-content">
      <section class="hero container">
        <div class="hero-copy">
          <div class="eyebrow"><span class="status-dot"></span> LA TERRE NOUS RELIE</div>
          <h1>Cultivons mieux.<br>Preservons <em>demain.</em></h1>
          <p>Une plateforme simple et moderne pour explorer la marketplace, suivre les parcelles et gerer l'activite agricole.</p>
          <div class="actions">
            <a class="button" href="<?= h(app_url('register')) ?>">Créer un compte</a>
            <a class="button button-outline" href="<?= h(app_url('login')) ?>">Se connecter</a>
          </div>
        </div>
        <div class="hero-art"><img class="landscape" src="assets/shared/landscape.svg" alt="Paysage agricole illustre"></div>
      </section>
      <section class="section container">
        <div class="section-heading"><div><div class="eyebrow">FONCTIONNALITES</div><h2>Une plateforme agricole claire et moderne.</h2></div><p>Decouvrez les espaces principaux d'ECOAGRI.</p></div>
        <div class="module-grid">
          <article class="panel" style="padding:24px;"><h3>Marketplace</h3><p class="muted">Achetez et vendez des produits agricoles en toute simplicite.</p><a class="text-link" href="<?= h(app_url('marketplace')) ?>">Explorer &rarr;</a></article>
          <article class="panel" style="padding:24px;"><h3>Parcelles &amp; cultures</h3><p class="muted">Visualisez vos parcelles, cultures et informations d'exploitation.</p><a class="text-link" href="<?= h(app_url('parcelles')) ?>">Voir &rarr;</a></article>
          <article class="panel" style="padding:24px;"><h3>Tableau de bord</h3><p class="muted">Consultez une vue d'ensemble claire de votre activite agricole.</p><a class="text-link" href="<?= h(app_url('dashboard')) ?>">Ouvrir &rarr;</a></article>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <div class="container footer-bottom"><span>&copy; 2026 ECOAGRI</span><span>La terre nous relie.</span></div>
    </footer>
  </div>

  <script>
    (function () {
      var trigger = document.querySelector('.profile-trigger');
      var menu = document.getElementById('userDropdownMenu');
      if (!trigger || !menu) return;

      trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        var isOpen = menu.classList.toggle('open');
        trigger.setAttribute('aria-expanded', isOpen);
      });

      document.addEventListener('click', function () {
        if (menu.classList.contains('open')) {
          menu.classList.remove('open');
          trigger.setAttribute('aria-expanded', 'false');
        }
      });

      menu.addEventListener('click', function (e) {
        e.stopPropagation();
      });
    })();
  </script>

</body>
</html>