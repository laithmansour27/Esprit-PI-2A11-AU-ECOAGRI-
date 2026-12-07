<?php
/* Back Office — gestion des utilisateurs. Variables : $user, $error, $usersJson */
$pageTitle = 'Utilisateurs';
$active = 'users';
$mainClass = 'users-page';
$extraStyles = array('assets/users/css/users.css');
$extraScripts = array('assets/users/js/users.js');
$outsideMain = __DIR__ . '/_edit_modal.php';
require __DIR__ . '/../admin/_layout_top.php';
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · UTILISATEURS</p>
    <h1>Gestion des utilisateurs</h1>
    <p class="intro">Gérez les comptes, les rôles et les permissions de la plateforme.</p>
  </div>
</section>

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

<script>window.ECOAGRI_USERS = <?= $usersJson ?>;</script>
<?php require __DIR__ . '/../admin/_layout_bottom.php'; ?>
