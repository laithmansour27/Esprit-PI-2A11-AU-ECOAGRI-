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
  <link rel="stylesheet" href="assets/users/css/registration.css">
</head>
<body class="registration-page">
  <header class="registration-header">
    <a class="registration-brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI, accueil">
      <img src="assets/shared/logo.svg" width="29" height="36" alt="">
      <span>ecoagri.</span>
    </a>
    <nav aria-label="Navigation principale">
      <a href="<?= h(app_url('home')) ?>">Accueil</a>
      <a class="registration-login" href="<?= h(app_url('login')) ?>">Se connecter</a>
    </nav>
  </header>

  <main id="main" class="registration-main">
    <section class="registration-intro" aria-labelledby="register-title">
      <p class="registration-eyebrow">LA TERRE NOUS RELIE</p>
      <h1 id="register-title">Bienvenue sur <em>ECOAGRI</em></h1>
      <p>Créez votre compte pour rejoindre la communauté agricole et accéder aux outils de la plateforme.</p>
      <img src="assets/shared/landscape.svg" alt="Illustration de champs et de collines">
      <div class="registration-note">
        <strong>Un espace pour chaque acteur</strong>
        <span>Agriculteurs, conseillers et acheteurs construisent ensemble une agriculture plus durable.</span>
      </div>
    </section>

    <section class="registration-card" aria-labelledby="form-title">
      <div class="registration-card-heading">
        <p class="registration-eyebrow">REJOINDRE ECOAGRI</p>
        <h2 id="form-title">Créer un compte</h2>
        <p>Renseignez vos informations pour vous inscrire.</p>
      </div>

      <?php if ($error !== null): ?>
        <p class="registration-error" role="alert"><?= h($error) ?></p>
      <?php endif; ?>

      <form id="registrationForm" action="<?= h(app_url('register')) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <div class="registration-fields">
          <div class="registration-field">
            <label for="prenom">Prénom</label>
            <input id="prenom" name="prenom" type="text" autocomplete="given-name" required minlength="2" maxlength="49" value="<?= h(post_string('prenom')) ?>">
          </div>
          <div class="registration-field">
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" autocomplete="family-name" required minlength="2" maxlength="49" value="<?= h(post_string('nom')) ?>">
          </div>
          <div class="registration-field">
            <label for="email">Adresse e-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" required maxlength="150" value="<?= h(post_string('email')) ?>">
          </div>
          <div class="registration-field">
            <label for="telephone">Téléphone</label>
            <input id="telephone" name="telephone" type="tel" autocomplete="tel" required minlength="8" maxlength="20" placeholder="+216 ..." value="<?= h(post_string('telephone')) ?>">
          </div>
          <div class="registration-field">
            <label for="region">Gouvernorat</label>
            <select id="region" name="region" required>
              <option value="">Choisir un gouvernorat</option>
              <?php foreach ($regions as $region): ?>
                <option value="<?= h($region) ?>"<?= post_string('region') === $region ? ' selected' : '' ?>><?= h($region) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="registration-field">
            <label for="role">Profil</label>
            <select id="role" name="role" required>
              <option value="">Choisir un profil</option>
              <?php foreach (array('agriculteur' => 'Agriculteur', 'conseiller' => 'Conseiller', 'acheteur' => 'Acheteur') as $value => $label): ?>
                <option value="<?= h($value) ?>"<?= post_string('role') === $value ? ' selected' : '' ?>><?= h($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="registration-field">
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" aria-describedby="passwordHelp">
            <small id="passwordHelp">8 caractères minimum.</small>
          </div>
          <div class="registration-field">
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
            <small id="passwordMatch" aria-live="polite"></small>
          </div>
        </div>
        <label class="registration-terms">
          <input type="checkbox" name="terms" value="1" required<?= post_string('terms') === '1' ? ' checked' : '' ?>>
          <span>J’accepte les conditions d’utilisation d’ECOAGRI.</span>
        </label>
        <button class="registration-submit" type="submit">Créer mon compte <span aria-hidden="true">→</span></button>
      </form>

      <p class="registration-existing">Déjà inscrit ? <a href="<?= h(app_url('login')) ?>">Connectez-vous</a></p>
    </section>
  </main>

  <footer class="registration-footer">© 2026 ECOAGRI <span>La terre nous relie.</span></footer>
  <script src="assets/users/js/registration.js" defer></script>
</body>
</html>
