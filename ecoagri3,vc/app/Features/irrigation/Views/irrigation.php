<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Irrigation | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/irrigation/css/irrigation.css">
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
        <li><a class="active" aria-current="page" href="<?= h(app_url('irrigation')) ?>"><span>Irrigation</span></a></li>
        <li><a href="<?= h(app_url('marketplace')) ?>"><span>Marketplace</span></a></li>
        <li><a href="<?= h(app_url('dechets')) ?>"><span>Dechets Agricoles</span></a></li>
        <li><a href="<?= h(app_url('conseils')) ?>"><span>Conseils et Alertes</span></a></li>
        <li><a href="<?= h(app_url('users')) ?>"><span>utilisateurs</span></a></li>
        <li><a href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Gestion de l’irrigation</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= $user ? h($user['nom']) : 'Utilisateur' ?></strong><small><?= $user ? h(ucfirst($user['role'])) : 'Agriculteur' ?></small></div><span class="avatar"><?= $user ? h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) : 'U' ?></span></a>
    </header>

    <main class="dashboard-main irrigation-page" id="main">
      <div class="irrigation-wrap">
        <header class="irr-header">
          <h1><i class="fas fa-tint"></i> Gestion de l'irrigation</h1>
          <p class="subhead">Planifiez les opérations d'irrigation et suivez la consommation d'eau pour optimiser les ressources.</p>
        </header>

        <div class="stats-grid">
          <div class="stat-card">
            <div class="number" id="totalVolume">0</div>
            <div class="label"><i class="fas fa-water"></i> Volume total (m³)</div>
          </div>
          <div class="stat-card">
            <div class="number" id="totalOperations">0</div>
            <div class="label"><i class="fas fa-list"></i> Opérations</div>
          </div>
          <div class="stat-card">
            <div class="number" id="totalSources">0</div>
            <div class="label"><i class="fas fa-map-marker-alt"></i> Sources d'eau</div>
          </div>
        </div>

        <div class="modules-grid">
          <section class="card">
            <div class="card-title"><i class="fas fa-map-pin"></i> Sources d'eau</div>
            <form id="sourceForm">
              <div class="field">
                <label for="sourceNom">Nom de la source</label>
                <input type="text" id="sourceNom" placeholder="ex: Puits Nord" required>
              </div>
              <div class="field">
                <label for="sourceType">Type</label>
                <select id="sourceType" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="Puits">Puits</option>
                  <option value="Forage">Forage</option>
                  <option value="Barrage">Barrage</option>
                  <option value="Rivière">Rivière</option>
                  <option value="Réseau public">Réseau public</option>
                </select>
              </div>
              <div class="field">
                <label for="sourceCapacite">Capacité (m³)</label>
                <input type="number" id="sourceCapacite" min="1" placeholder="ex: 500" required>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Ajouter la source</button>
            </form>
            <ul class="item-list" id="sourceList"></ul>
          </section>

          <section class="card">
            <div class="card-title"><i class="fas fa-calendar-alt"></i> Planifier une irrigation</div>
            <form id="irrigationForm">
              <div class="field">
                <label for="irrigParcelle">Nom de la parcelle</label>
                <input type="text" id="irrigParcelle" placeholder="ex: Parcelle A" required>
              </div>
              <div class="field">
                <label for="irrigSource">Source d'eau</label>
                <select id="irrigSource" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                </select>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="irrigVolume">Volume (m³)</label>
                  <input type="number" id="irrigVolume" min="0.1" step="0.1" placeholder="ex: 50" required>
                </div>
                <div class="field">
                  <label for="irrigDuree">Durée (min)</label>
                  <input type="number" id="irrigDuree" min="1" placeholder="ex: 120" required>
                </div>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="irrigDate">Date</label>
                  <input type="date" id="irrigDate" required>
                </div>
                <div class="field">
                  <label for="irrigMethode">Méthode</label>
                  <select id="irrigMethode" required>
                    <option value="Goutte-à-goutte">Goutte-à-goutte</option>
                    <option value="Aspersion">Aspersion</option>
                    <option value="Gravitaire">Gravitaire</option>
                  </select>
                </div>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer l'irrigation</button>
            </form>
          </section>
        </div>

        <section class="card table-card">
          <div class="card-title"><i class="fas fa-history"></i> Historique des irrigations</div>
          <div class="table-responsive">
            <table>
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Parcelle</th>
                  <th>Source</th>
                  <th>Méthode</th>
                  <th>Volume</th>
                  <th>Durée</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="irrigationTableBody"></tbody>
            </table>
          </div>
        </section>
      </div>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/irrigation/js/irrigation.js"></script>
</body>
</html>
