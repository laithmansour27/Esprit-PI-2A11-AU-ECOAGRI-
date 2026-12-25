<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand" href="<?= e(url('/')) ?>">
        <img src="<?= e(asset('images/logo.svg')) ?>" width="24" height="30" alt="Logo ECOAGRI">
        <span>ecoagri.</span>
      </a>
      <p>La marketplace agricole tunisienne.</p>
    </div>

    <div>
      <strong>Plateforme</strong>
      <a href="<?= e(url('/marketplace')) ?>">Marketplace agricole</a>
      <a href="<?= e(url('/encheres')) ?>">Enchères en direct</a>
    </div>

    <div>
      <strong>Espace membre</strong>
      <?php if (Auth::user()): ?>
        <a href="<?= e(url('/favoris')) ?>">Mes favoris</a>
        <a href="<?= e(url('/notifications')) ?>">Notifications</a>
      <?php else: ?>
        <a href="<?= e(url('/connexion')) ?>">Connexion</a>
        <a href="<?= e(url('/inscription')) ?>">Créer un compte</a>
      <?php endif; ?>
    </div>

  </div>

  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> ECOAGRI · Agriculture durable & circuits courts</span>
    <a href="#">Retour en haut ↑</a>
  </div>
</footer>
