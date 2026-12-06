<section class="container auth-section">
  <div class="auth-story">
    <div class="eyebrow">BIENVENUE CHEZ ECOAGRI</div>
    <h1>Votre terre.<br>Votre espace.<br><em>Votre avenir.</em></h1>
    <p>Accédez à votre espace de gestion parcellaire et connectez-vous directement au marché agricole tunisien.</p>
    <img src="<?= e(asset('images/landscape.svg')) ?>" alt="Paysage agricole illustré">
  </div>

  <div class="auth-card panel">
    <span class="module-icon" aria-hidden="true">♧</span>
    <h2><?= $register ? 'Créons votre compte.' : 'Heureux de vous retrouver.' ?></h2>
    <p><?= $register ? 'Rejoignez la communauté en tant qu’agriculteur, conseiller ou acheteur.' : 'Connectez-vous à votre espace de gestion.' ?></p>

    <?php if ($error): ?>
      <p class="flash flash-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(url($register ? '/inscription' : '/connexion')) ?>">
      <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

      <?php if ($register): ?>
        <label for="nom">Nom complet</label>
        <input id="nom" name="nom" required minlength="2" maxlength="100" autocomplete="name" placeholder="Ex: Mohamed Ben Ali" value="<?= e($_POST['nom'] ?? '') ?>">

        <label for="telephone">Numéro de téléphone (optionnel)</label>
        <input id="telephone" name="telephone" maxlength="30" autocomplete="tel" placeholder="Ex: +216 98 450 120" value="<?= e($_POST['telephone'] ?? '') ?>">

        <label for="role">Profil</label>
        <select id="role" name="role" required>
          <option value="" disabled <?= empty($_POST['role']) ? 'selected' : '' ?>>Sélectionnez votre profil (Agriculteur, Conseiller ou Acheteur)</option>
          <option value="agriculteur" <?= (($_POST['role'] ?? '') === 'agriculteur') ? 'selected' : '' ?>>🌱 Agriculteur (Exploitations, cultures, vente)</option>
          <option value="conseiller" <?= (($_POST['role'] ?? '') === 'conseiller') ? 'selected' : '' ?>>🔍 Conseiller (Analyses & recommandations)</option>
          <option value="acheteur" <?= (($_POST['role'] ?? '') === 'acheteur') ? 'selected' : '' ?>>🛒 Acheteur / Simple utilisateur (Marketplace & commandes)</option>
        </select>
      <?php endif; ?>

      <label for="email">Adresse e-mail</label>
      <input id="email" name="email" type="email" required maxlength="150" autocomplete="email" placeholder="vous@exemple.tn" value="<?= e($_POST['email'] ?? '') ?>">

      <label for="password">Mot de passe</label>
      <input id="password" name="password" type="password" required <?= $register ? 'minlength="8" maxlength="72" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,72}" title="Au moins 8 caractères, une majuscule, une minuscule, un chiffre et un symbole"' : '' ?> autocomplete="<?= $register ? 'new-password' : 'current-password' ?>">

      <?php if ($register): ?>
        <ul class="password-rules" id="password-rules" aria-label="Exigences du mot de passe">
          <li data-rule="length">8+ caractères</li>
          <li data-rule="upper">1 majuscule</li>
          <li data-rule="lower">1 minuscule</li>
          <li data-rule="number">1 chiffre</li>
          <li data-rule="symbol">1 symbole</li>
        </ul>

        <label for="password_confirmation">Confirmer le mot de passe</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
        <small class="muted">Obligatoire : majuscule, minuscule, chiffre et symbole. Le rôle administrateur est attribué par un administrateur.</small>
      <?php endif; ?>

      <button class="button" type="submit"><?= $register ? 'Créer mon compte' : 'Se connecter' ?> ↗</button>
    </form>

    <p class="auth-switch">
      <?= $register ? 'Déjà membre ?' : 'Pas encore de compte ?' ?>
      <a href="<?= e(url($register ? '/connexion' : '/inscription')) ?>"><?= $register ? 'Se connecter' : 'Nous rejoindre' ?></a>
    </p>

    <?php if (!$register): ?>
      <div class="auth-demo-box">
        <span class="auth-demo-title">Accès démonstration rapide :</span>
        <div class="auth-demo-pills">
          <a class="button small" href="<?= e(url('/connexion?demo=agriculteur')) ?>">🌱 Agriculteur</a>
          <a class="button small" href="<?= e(url('/connexion?demo=acheteur')) ?>">🛒 Acheteur</a>
          <a class="button small demo-btn-admin" href="<?= e(url('/connexion?demo=admin')) ?>">🛡️ Administrateur</a>
          <a class="button small demo-btn-advisor" href="<?= e(url('/connexion?demo=conseiller')) ?>">🔍 Conseiller</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
