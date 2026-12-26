<h1><i class="fas fa-user-plus" aria-hidden="true"></i> Créer un compte</h1>
<div class="subhead"><i class="fas fa-leaf" aria-hidden="true"></i> Inscrivez-vous pour gérer vos déchets et participer aux enchères.</div>

<div class="inscription-wrapper">
  <section class="form-card" aria-labelledby="registration-title">
    <h2 class="form-title" id="registration-title"><i class="fas fa-id-card" aria-hidden="true"></i> Informations personnelles</h2>
    <?php if ($error !== null): ?>
      <p class="form-error" role="alert"><?= h($error) ?></p>
    <?php endif; ?>

    <form id="registerForm" action="<?= h(app_url('register')) ?>" method="post">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <div class="form-grid">
        <div class="field">
          <label for="prenom"><i class="fas fa-user" aria-hidden="true"></i> Prénom</label>
          <input type="text" id="prenom" name="prenom" autocomplete="given-name" minlength="2" maxlength="49" value="<?= h(post_string('prenom')) ?>" required>
        </div>
        <div class="field">
          <label for="nom"><i class="fas fa-user" aria-hidden="true"></i> Nom</label>
          <input type="text" id="nom" name="nom" autocomplete="family-name" minlength="2" maxlength="49" value="<?= h(post_string('nom')) ?>" required>
        </div>
        <div class="field">
          <label for="email"><i class="fas fa-envelope" aria-hidden="true"></i> E-mail</label>
          <input type="email" id="email" name="email" autocomplete="email" maxlength="150" value="<?= h(post_string('email')) ?>" required>
        </div>
        <div class="field">
          <label for="telephone"><i class="fas fa-phone" aria-hidden="true"></i> Téléphone</label>
          <input type="tel" id="telephone" name="telephone" autocomplete="tel" maxlength="20" placeholder="20 123 456" value="<?= h(post_string('telephone')) ?>" required>
        </div>
        <div class="field">
          <label for="role"><i class="fas fa-user-tag" aria-hidden="true"></i> Profil</label>
          <select id="role" name="role" required>
            <option value="">Sélectionner un profil</option>
            <?php foreach ($roles as $value => $label): ?>
              <option value="<?= h($value) ?>"<?= post_string('role') === $value ? ' selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="region"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Région</label>
          <select id="region" name="region" required>
            <option value="">Sélectionner une région</option>
            <?php foreach ($regions as $region): ?>
              <option value="<?= h($region) ?>"<?= post_string('region') === $region ? ' selected' : '' ?>><?= h($region) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <h2 class="form-title security-title"><i class="fas fa-lock" aria-hidden="true"></i> Sécurité du compte</h2>
      <div class="form-grid">
        <div class="field">
          <label for="password"><i class="fas fa-key" aria-hidden="true"></i> Mot de passe</label>
          <div class="password-wrapper">
            <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
            <button type="button" class="toggle-pass" data-target="password" aria-label="Afficher le mot de passe" title="Afficher/Masquer">
              <i class="fas fa-eye" aria-hidden="true"></i>
            </button>
          </div>
          <div class="password-strength" aria-hidden="true"><div class="strength-fill" id="strengthFill"></div></div>
          <small id="strengthText" class="hint">Force du mot de passe (8 caractères minimum)</small>
        </div>
        <div class="field">
          <label for="password2"><i class="fas fa-key" aria-hidden="true"></i> Confirmer le mot de passe</label>
          <div class="password-wrapper">
            <input type="password" id="password2" name="password2" autocomplete="new-password" minlength="8" required>
            <button type="button" class="toggle-pass" data-target="password2" aria-label="Afficher la confirmation" title="Afficher/Masquer">
              <i class="fas fa-eye" aria-hidden="true"></i>
            </button>
          </div>
          <small id="matchText" class="hint" aria-live="polite">Les mots de passe doivent correspondre.</small>
        </div>
      </div>

      <div class="checkbox-field">
        <label for="cgu">
          <input type="checkbox" id="cgu" name="cgu" value="1"<?= post_string('cgu') === '1' ? ' checked' : '' ?> required>
          <span>J’accepte les conditions d’utilisation et la politique de confidentialité.</span>
        </label>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-primary"><i class="fas fa-check-circle" aria-hidden="true"></i> S’inscrire</button>
        <button type="reset" class="btn-secondary" id="resetBtn"><i class="fas fa-times" aria-hidden="true"></i> Réinitialiser</button>
      </div>
    </form>
    <p class="login-prompt">Déjà inscrit ? <a href="<?= h(app_url('login')) ?>">Connectez-vous.</a></p>
  </section>
</div>
