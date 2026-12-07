<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mon profil | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/users/css/profile.css">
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
        <li><a class="active" aria-current="page" href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Mon profil</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>">
        <div><strong id="headerProfileName"><?= h(trim($profileData['prenom'] . ' ' . $profileData['nom'])) ?></strong><small id="headerProfileRole"><?= h($roleLabel) ?></small></div>
        <span class="avatar" id="headerProfileInitial"><?= h($initial) ?></span>
      </a>
    </header>

    <main class="dashboard-main profile-page" id="main">
      <header class="page-header">
        <p class="eyebrow">COMPTE</p>
        <h1>Mon profil</h1>
        <p class="intro">Gérez vos informations personnelles et votre mot de passe.</p>
      </header>

      <?php render_flash(); ?>
      <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
      <p id="profileNotice" class="notice notice-error" role="alert" hidden></p>

      <div class="profile-layout">
        <section class="card profile-summary" aria-label="Résumé du profil">
          <div class="profile-avatar-large" id="profileInitials"><?= h($initial) ?></div>
          <p class="profile-name" id="profileNameDisplay"><?= h(trim($profileData['prenom'] . ' ' . $profileData['nom'])) ?></p>
          <p class="profile-role"><i class="fas fa-user-tag"></i> <span id="profileRoleDisplay"><?= h($roleLabel) ?></span></p>

          <div class="profile-info-list">
            <div class="profile-info-item"><i class="fas fa-envelope"></i> <span id="profileEmailDisplay"><?= h($profileData['email']) ?></span></div>
            <div class="profile-info-item"><i class="fas fa-phone"></i> <span id="profilePhoneDisplay"><?= h($profileData['telephone'] ?: '—') ?></span></div>
            <div class="profile-info-item"><i class="fas fa-calendar-alt"></i> <span>Membre depuis <strong id="profileDateDisplay"><?= h($profileData['date'] !== '' ? $profileData['date'] : '—') ?></strong></span></div>
          </div>
        </section>

        <section class="card form-card" aria-labelledby="editProfileTitle">
          <div class="card-title" id="editProfileTitle"><i class="fas fa-user-edit"></i> Modifier mes informations</div>
          <form id="profileForm" action="<?= h(app_url('profile')) ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <div class="field-row">
              <div class="field"><label for="pPrenom">Prénom</label><input type="text" id="pPrenom" name="prenom" value="<?= h($formData['prenom']) ?>" placeholder="Votre prénom" required></div>
              <div class="field"><label for="pNom">Nom</label><input type="text" id="pNom" name="nom" value="<?= h($formData['nom']) ?>" placeholder="Votre nom" required></div>
            </div>
            <div class="field"><label for="pEmail">Email</label><input type="email" id="pEmail" name="email" value="<?= h($formData['email']) ?>" placeholder="votre@email.tn" required></div>
            <div class="field"><label for="pTelephone">Téléphone</label><input type="tel" id="pTelephone" name="telephone" value="<?= h($formData['telephone']) ?>" placeholder="+216 XX XXX XXX"></div>

            <hr class="divider">
            <div class="card-title no-border"><i class="fas fa-lock"></i> Changer de mot de passe</div>
            <p class="helper-text">Laissez vide si vous ne voulez pas changer votre mot de passe.</p>
            <div class="field"><label for="pPassword">Nouveau mot de passe</label><input type="password" id="pPassword" name="password" placeholder="Min. 6 caractères" autocomplete="new-password"></div>
            <div class="field"><label for="pPasswordConfirm">Confirmer le nouveau mot de passe</label><input type="password" id="pPasswordConfirm" name="password_confirm" placeholder="Répétez le mot de passe" autocomplete="new-password"></div>

            <button type="submit" class="btn-primary" id="saveBtn"><i class="fas fa-save"></i> Enregistrer les modifications</button>
          </form>
        </section>
      </div>
    </main>
  </div>

  <script>window.ECOAGRI_PROFILE = <?= $profileJson ?>;</script>
  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/users/js/profile.js"></script>
</body>
</html>
