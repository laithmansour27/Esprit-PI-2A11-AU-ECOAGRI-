<h1><i class="fas fa-sign-in-alt" aria-hidden="true"></i> Connexion</h1>
<div class="subhead"><i class="fas fa-leaf" aria-hidden="true"></i> Connectez-vous à votre compte ECOAGRI.</div>

<section class="form-card auth-card" aria-labelledby="login-title">
  <h2 class="form-title" id="login-title"><i class="fas fa-user" aria-hidden="true"></i> Accéder à mon compte</h2>
  <?php if ($error !== null): ?>
    <p class="form-error" role="alert"><?= h($error) ?></p>
  <?php endif; ?>
  <form action="<?= h(app_url('login')) ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
      <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" autocomplete="email" value="<?= h(post_string('email')) ?>" required>
      </div>
      <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn-primary" type="submit">Se connecter</button>
      <a class="btn-secondary" href="<?= h(app_url('register')) ?>">Créer un compte</a>
    </div>
  </form>
</section>
