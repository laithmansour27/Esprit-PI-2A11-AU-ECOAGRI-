<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Equipements | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/equipements/css/equipements.css">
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
        <li><a class="active" aria-current="page" href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Gestion des équipements</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= $user ? h($user['nom']) : 'Utilisateur' ?></strong><small><?= $user ? h(ucfirst($user['role'])) : 'Agriculteur' ?></small></div><span class="avatar"><?= $user ? h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) : 'U' ?></span></a>
    </header>

    <main class="dashboard-main equipements-page" id="main">
      <div class="equipements-wrap">
        <header class="eq-header">
          <h1><i class="fas fa-tractor"></i> Gestion des équipements</h1>
          <p class="subhead">Suivi centralisé des équipements agricoles et de leurs opérations de maintenance pour réduire les pannes et améliorer leur durée de vie.</p>
        </header>

        <div class="stats-grid">
          <div class="stat-card">
            <div class="number" id="totalEquipements">0</div>
            <div class="label"><i class="fas fa-boxes"></i> Total Équipements</div>
          </div>
          <div class="stat-card warning">
            <div class="number" id="equipMaintenance">0</div>
            <div class="label"><i class="fas fa-tools"></i> En Maintenance</div>
          </div>
          <div class="stat-card danger">
            <div class="number" id="equipEnPanne">0</div>
            <div class="label"><i class="fas fa-exclamation-triangle"></i> En Panne</div>
          </div>
        </div>

        <div class="modules-grid">
          <section class="card">
            <div class="card-title"><i class="fas fa-plus-circle"></i> Nouvel équipement</div>
            <form id="equipementForm">
              <div class="field">
                <label for="eqNom">Nom de l'équipement</label>
                <input type="text" id="eqNom" placeholder="ex: Tracteur John Deere" required>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="eqType">Type</label>
                  <select id="eqType" required>
                    <option value="" disabled selected>— Sélectionner —</option>
                    <option value="Tracteur">Tracteur</option>
                    <option value="Moissonneuse">Moissonneuse</option>
                    <option value="Système d'irrigation">Système d'irrigation</option>
                    <option value="Drone">Drone</option>
                    <option value="Pompe à eau">Pompe à eau</option>
                    <option value="Autre">Autre</option>
                  </select>
                </div>
                <div class="field">
                  <label for="eqDateAchat">Date d'achat</label>
                  <input type="date" id="eqDateAchat" required>
                </div>
              </div>
              <div class="field">
                <label for="eqStatut">État actuel</label>
                <select id="eqStatut" required>
                  <option value="Opérationnel">Opérationnel</option>
                  <option value="En maintenance">En maintenance</option>
                  <option value="En panne">En panne</option>
                </select>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Ajouter l'équipement</button>
            </form>
          </section>

          <section class="card">
            <div class="card-title"><i class="fas fa-wrench"></i> Planifier une maintenance</div>
            <form id="maintenanceForm">
              <div class="field">
                <label for="maintEquip">Équipement concerné</label>
                <select id="maintEquip" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                </select>
              </div>
              <div class="field">
                <label for="maintType">Type d'intervention</label>
                <select id="maintType" required>
                  <option value="Préventive">Préventive (Vidange, graissage...)</option>
                  <option value="Curative">Curative (Réparation, pièce cassée...)</option>
                  <option value="Contrôle">Contrôle technique</option>
                </select>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="maintDate">Date</label>
                  <input type="date" id="maintDate" required>
                </div>
                <div class="field">
                  <label for="maintCout">Coût estimé (DT)</label>
                  <input type="number" id="maintCout" min="0" step="1" placeholder="ex: 150" required>
                </div>
              </div>
              <div class="field">
                <label for="maintDesc">Description / Notes</label>
                <input type="text" id="maintDesc" placeholder="ex: Changement filtre à huile" required>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-calendar-plus"></i> Enregistrer l'intervention</button>
            </form>
          </section>
        </div>

        <div class="modules-grid">
          <section class="card">
            <div class="card-title"><i class="fas fa-list"></i> Parc matériel</div>
            <div class="table-responsive">
              <table>
                <thead><tr><th>Équipement</th><th>Statut</th><th>Action</th></tr></thead>
                <tbody id="equipementsTableBody"></tbody>
              </table>
            </div>
          </section>

          <section class="card">
            <div class="card-title"><i class="fas fa-history"></i> Historique des maintenances</div>
            <div class="table-responsive maint-scroll">
              <table>
                <thead><tr><th>Date</th><th>Équipement</th><th>Type / Description</th><th>Coût</th></tr></thead>
                <tbody id="maintenanceTableBody"></tbody>
              </table>
            </div>
          </section>
        </div>
      </div>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/equipements/js/equipements.js"></script>
</body>
</html>
