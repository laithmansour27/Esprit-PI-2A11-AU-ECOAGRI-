<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand" href="<?= e(url('/')) ?>">
        <img src="<?= e(asset('images/logo.svg')) ?>" width="24" height="30" alt="Logo ECOAGRI">
        <span>ecoagri.</span>
      </a>
      <p>La plateforme tunisienne de mise en relation directe et de pilotage agricole durable.</p>
    </div>

    <div>
      <strong>Plateforme</strong>
      <a href="<?= e(url('/marketplace')) ?>">Marketplace agricole</a>
      <a href="<?= e(url('/encheres')) ?>">Enchères en direct</a>
      <a href="<?= e(url('/parcelles')) ?>">Gestion des parcelles</a>
      <a href="<?= e(url('/services')) ?>">Nos solutions</a>
      <a href="<?= e(url('/projet')) ?>">Notre vision</a>
    </div>

    <div>
      <strong>Espace membre</strong>
      <?php if (Auth::user()): ?>
        <a href="<?= e(url('/dashboard')) ?>">Tableau de bord</a>
        <a href="<?= e(url('/favoris')) ?>">Mes favoris</a>
        <a href="<?= e(url('/commandes')) ?>">Mes commandes</a>
        <a href="<?= e(url('/profil')) ?>">Mon profil</a>
      <?php else: ?>
        <a href="<?= e(url('/connexion')) ?>">Connexion</a>
        <a href="<?= e(url('/inscription')) ?>">Créer un compte</a>
        <a href="<?= e(url('/dashboard')) ?>">Tableau de bord</a>
      <?php endif; ?>
    </div>

    <div>
      <strong>Contact & Réseau</strong>
      <p class="footer-contact-line">📧 contact@ecoagri.tn</p>
      <p class="footer-contact-line">📞 +216 71 200 300</p>
      <p class="footer-contact-line">📍 24 Gouvernorats · Tunisie</p>
      <a href="<?= e(url('/contact')) ?>">Formulaire de contact ↗</a>
    </div>
  </div>

  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> ECOAGRI · Agriculture durable & circuits courts</span>
    <a href="#">Retour en haut ↑</a>
  </div>
</footer>
