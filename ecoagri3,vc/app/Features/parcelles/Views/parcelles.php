<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Parcelles et Cultures | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/parcelles/css/parcelles.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="<?= h(app_url('home')) ?>"><span>Accueil</span></a></li>
        <li><a href="<?= h(app_url('dashboard')) ?>"><span>Vue D'ensemble</span></a></li>
        <li><a class="active" aria-current="page" href="<?= h(app_url('parcelles')) ?>"><span>Parcelles et Cultures</span></a></li>
        <li><a href="<?= h(app_url('irrigation')) ?>"><span>Irrigation</span></a></li>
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
      <span>Gestion des parcelles</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= $user ? h($user['nom']) : 'Utilisateur' ?></strong><small><?= $user ? h(ucfirst($user['role'])) : 'Agriculteur' ?></small></div><span class="avatar"><?= $user ? h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) : 'U' ?></span></a>
    </header>

    <main class="dashboard-main parcelles-page" id="main">
      <div class="parcelles-wrap">
        <header class="parcelles-header">
          <h1><i class="fas fa-map-marked-alt"></i> Gestion des parcelles</h1>
          <p class="subhead">Créer, consulter et modifier les parcelles, et suivre leurs caractéristiques et leurs cultures.</p>
        </header>

        <div class="stats-grid">
          <div class="stat-card">
            <div class="number" id="totalParcelles">0</div>
            <div class="label"><i class="fas fa-layer-group"></i> Parcelles</div>
          </div>
          <div class="stat-card">
            <div class="number" id="totalSurface">0</div>
            <div class="label"><i class="fas fa-ruler-combined"></i> Hectares (ha)</div>
          </div>
          <div class="stat-card">
            <div class="number" id="totalCultures">0</div>
            <div class="label"><i class="fas fa-seedling"></i> Cultures en cours</div>
          </div>
        </div>

        <div class="modules-grid">
          <section class="card">
            <div class="card-title"><i class="fas fa-plus-circle"></i> Nouvelle parcelle</div>
            <form id="parcelleForm">
              <div class="field">
                <label for="pNom">Nom de la parcelle</label>
                <input type="text" id="pNom" placeholder="ex: Parcelle Nord" required>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="pSurface">Surface (ha)</label>
                  <input type="number" id="pSurface" min="0.1" step="0.1" placeholder="ex: 2.5" required>
                </div>
                <div class="field">
                  <label for="pSol">Type de sol</label>
                  <select id="pSol" required>
                    <option value="" disabled selected>— Sélectionner —</option>
                    <option value="Argileux">Argileux</option>
                    <option value="Sableux">Sableux</option>
                    <option value="Limoneux">Limoneux</option>
                    <option value="Calcaire">Calcaire</option>
                    <option value="Humifère">Humifère</option>
                  </select>
                </div>
              </div>
              <div class="field">
                <label for="pLoc">Localisation / GPS</label>
                <input type="text" id="pLoc" placeholder="ex: Secteur A, Route de Sfax" required>
              </div>
              <div class="field">
                <label for="pAgri">Nom de l'agriculteur</label>
                <input type="text" id="pAgri" placeholder="ex: Ahmed Ben Ali" required>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer la parcelle</button>
            </form>
          </section>

          <section class="card">
            <div class="card-title"><i class="fas fa-seedling"></i> Ajouter une culture</div>
            <form id="cultureForm">
              <div class="field">
                <label for="cParcelle">Parcelle concernée</label>
                <select id="cParcelle" required>
                  <option value="" disabled selected>— Sélectionner une parcelle —</option>
                </select>
              </div>
              <div class="field">
                <label for="cNom">Nom de la culture</label>
                <input type="text" id="cNom" placeholder="ex: Blé dur, Tomates" required>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="cDateSemis">Date de semis</label>
                  <input type="date" id="cDateSemis" required>
                </div>
                <div class="field">
                  <label for="cDateRecolte">Récolte prévue</label>
                  <input type="date" id="cDateRecolte" required>
                </div>
              </div>
              <div class="field">
                <label for="cStatut">Statut de la culture</label>
                <select id="cStatut" required>
                  <option value="En croissance">En croissance</option>
                  <option value="Prêt à récolter">Prêt à récolter</option>
                  <option value="Récolté">Récolté</option>
                </select>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Ajouter la culture</button>
            </form>
          </section>
        </div>

        <section class="card table-card">
          <div class="card-title"><i class="fas fa-list"></i> Registre des parcelles et cultures</div>
          <div id="parcellesContainer" class="parcelles-container"></div>
          <div id="emptyState" class="empty-message" style="display:none;">
            <i class="fas fa-map"></i><br>
            Aucune parcelle enregistrée. Commencez par en créer une.
          </div>
        </section>
      </div>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/parcelles/js/parcelles.js"></script>
</body>
</html>
