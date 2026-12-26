<section class="home-card">
  <p class="home-eyebrow">LA TERRE NOUS RELIE</p>
  <h1><i class="fas fa-leaf" aria-hidden="true"></i> Bienvenue sur ECOAGRI</h1>
  <p class="home-description">Inscrivez-vous pour gérer vos déchets agricoles et participer aux enchères.</p>
  <div class="home-actions">
    <?php if ($user === null): ?>
      <a class="btn-primary" href="<?= h(app_url('register')) ?>">Créer un compte</a>
      <a class="btn-secondary" href="<?= h(app_url('login')) ?>">Se connecter</a>
    <?php else: ?>
      <p>Vous êtes connecté en tant que <strong><?= h(UserModel::roleLabel($user['role'])) ?></strong>.</p>
      <?php if ($user['role'] === 'administrateur'): ?>
        <a class="btn-primary" href="<?= h(app_url('users')) ?>">Gérer les utilisateurs</a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
