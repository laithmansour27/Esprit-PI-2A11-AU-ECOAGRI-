<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestion des utilisateurs | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/users/css/users.css">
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
        <li><a class="active" aria-current="page" href="<?= h(app_url('users')) ?>"><span>utilisateurs</span></a></li>
        <li><a href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Gestion des utilisateurs</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= h($user['nom']) ?></strong><small><?= h($roleLabel) ?></small></div><span class="avatar"><?= h($initial) ?></span></a>
    </header>

    <main class="dashboard-main users-page" id="main">
      <header class="page-header">
        <p class="eyebrow">ADMINISTRATION</p>
        <h1>Gestion des utilisateurs</h1>
        <p class="intro">Gérez les comptes, les rôles et les permissions de la plateforme.</p>
      </header>

      <?php if ($error !== null): ?>
        <p class="notice notice-error" role="alert"><?= h($error) ?></p>
      <?php endif; ?>
      <p id="usersNotice" class="notice notice-error" role="alert" hidden></p>

      <div class="content-grid">
        <section class="card form-card" aria-labelledby="addUserTitle">
          <h2 class="card-title" id="addUserTitle"><i class="fas fa-user-plus"></i> Ajouter un utilisateur</h2>
          <form id="userForm">
            <div class="field-row">
              <div class="field"><label for="uPrenom">Prénom</label><input type="text" id="uPrenom" placeholder="ex: Amine" required></div>
              <div class="field"><label for="uNom">Nom</label><input type="text" id="uNom" placeholder="ex: Ben Ali" required></div>
            </div>
            <div class="field"><label for="uEmail">Email</label><input type="email" id="uEmail" placeholder="ex: amine@ecoagri.tn" required></div>
            <div class="field"><label for="uTelephone">Téléphone</label><input type="tel" id="uTelephone" placeholder="ex: +216 20 000 001" required></div>
            <div class="field">
              <label for="uRole">Rôle</label>
              <select id="uRole" required>
                <option value="" disabled selected>— Sélectionner un rôle —</option>
                <option value="Agriculteur">🌱 Agriculteur</option>
                <option value="Conseiller">📋 Conseiller</option>
                <option value="Acheteur">🛒 Acheteur</option>
                <option value="Administrateur">🛡️ Administrateur</option>
              </select>
            </div>
            <div class="field"><label for="uPassword">Mot de passe (provisoire)</label><input type="password" id="uPassword" placeholder="Min. 6 caractères" required minlength="6"></div>
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer l'utilisateur</button>
          </form>
        </section>

        <section class="card table-card" aria-labelledby="usersListTitle">
          <h2 class="card-title" id="usersListTitle"><i class="fas fa-list"></i> Liste des utilisateurs <span class="count-badge" id="userCount">0</span></h2>
          <div class="table-responsive">
            <table>
              <thead><tr><th>Utilisateur</th><th>Contact</th><th>Rôle</th><th>Inscription</th><th>Actions</th></tr></thead>
              <tbody id="usersTableBody"></tbody>
            </table>
          </div>
          <div id="emptyState" class="empty-message" style="display:none;">
            <i class="fas fa-user-slash"></i><br>Aucun utilisateur enregistré pour le moment.
          </div>
        </section>
      </div>
    </main>
  </div>

  <div id="editUserModal" class="modal">
    <div class="modal-content">
      <div class="modal-header">
        <h2><i class="fas fa-user-edit"></i> Modifier l'utilisateur</h2>
        <button type="button" class="close-btn" id="closeModalBtn" aria-label="Fermer">&times;</button>
      </div>
      <div class="modal-body">
        <form id="editUserForm">
          <input type="hidden" id="editUserId">
          <div class="field-row">
            <div class="field"><label for="editPrenom">Prénom</label><input type="text" id="editPrenom" required></div>
            <div class="field"><label for="editNom">Nom</label><input type="text" id="editNom" required></div>
          </div>
          <div class="field"><label for="editEmail">Email</label><input type="email" id="editEmail" required></div>
          <div class="field"><label for="editTelephone">Téléphone</label><input type="tel" id="editTelephone" required></div>
          <div class="field">
            <label for="editRole">Rôle</label>
            <select id="editRole" required>
              <option value="Agriculteur">🌱 Agriculteur</option>
              <option value="Conseiller">📋 Conseiller</option>
              <option value="Acheteur">🛒 Acheteur</option>
              <option value="Administrateur">🛡️ Administrateur</option>
            </select>
          </div>
          <div class="field"><label for="editPassword">Nouveau mot de passe <small>(laisser vide pour ne pas changer)</small></label><input type="password" id="editPassword" placeholder="••••••••"></div>
          <div class="modal-actions">
            <button type="button" class="btn-secondary" id="cancelEditBtn">Annuler</button>
            <button type="submit" class="btn-primary" style="width:auto;"><i class="fas fa-check"></i> Enregistrer</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>window.ECOAGRI_USERS = <?= $usersJson ?>;</script>
  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/users/js/users.js"></script>
</body>
</html>
