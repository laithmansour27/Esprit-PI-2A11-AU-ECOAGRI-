<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Conseils et Alertes | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/conseils/css/conseils.css">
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
        <li><a class="active" aria-current="page" href="<?= h(app_url('conseils')) ?>"><span>Conseils et Alertes</span></a></li>
        <li><a href="<?= h(app_url('users')) ?>"><span>utilisateurs</span></a></li>
        <li><a href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Conseils et Alertes</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= $user ? h($user['nom']) : 'Utilisateur' ?></strong><small><?= $user ? h(ucfirst($user['role'])) : 'Agriculteur' ?></small></div><span class="avatar"><?= $user ? h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) : 'U' ?></span></a>
    </header>

    <main class="dashboard-main conseils-page" id="main">
      <div class="conseils-wrap">
        <header class="conseils-header">
          <h1><i class="fas fa-bullhorn"></i> Conseils &amp; Alertes</h1>
          <p class="subhead">Fournissez des conseils agricoles et envoyez des alertes pour accompagner les agriculteurs dans leurs décisions quotidiennes.</p>
        </header>

        <div class="modules-grid">
          <section class="card form-card">
            <div class="card-title"><i class="fas fa-plus-circle"></i> Publier un conseil ou une alerte</div>
            <form id="publicationForm">
              <div class="field">
                <label for="pubType"><i class="fas fa-tag"></i> Type de publication</label>
                <select id="pubType" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="Alerte Météo">🌤️ Alerte Météo</option>
                  <option value="Alerte Maladie">🐛 Alerte Maladie / Ravageur</option>
                  <option value="Alerte Irrigation">💧 Alerte Irrigation</option>
                  <option value="Conseil Saison">🌱 Conseil de saison</option>
                  <option value="Bonnes Pratiques">♻️ Bonnes Pratiques</option>
                </select>
              </div>
              <div class="field">
                <label for="pubTitre"><i class="fas fa-heading"></i> Titre</label>
                <input type="text" id="pubTitre" maxlength="150" placeholder="ex: Risque de gel cette nuit" required>
              </div>
              <div class="field">
                <label for="pubMessage"><i class="fas fa-align-left"></i> Message</label>
                <textarea id="pubMessage" rows="4" placeholder="Décrivez le conseil ou l'alerte..." required></textarea>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="pubNiveau"><i class="fas fa-exclamation-circle"></i> Niveau d'urgence</label>
                  <select id="pubNiveau">
                    <option value="Info">Information (Bleu)</option>
                    <option value="Important">Important (Orange)</option>
                    <option value="Critique">Critique (Rouge)</option>
                  </select>
                </div>
                <div class="field">
                  <label for="pubAuteur"><i class="fas fa-user-tie"></i> Auteur</label>
                  <input type="text" id="pubAuteur" value="<?= $user ? h($user['nom']) : '' ?>" readonly required>
                </div>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i> Publier</button>
            </form>
          </section>

          <section class="card stats-card">
            <div class="card-title"><i class="fas fa-chart-pie"></i> Aperçu du flux</div>
            <div class="stats-list">
              <div class="stat-item info">
                <i class="fas fa-info-circle"></i>
                <div><span class="stat-number" id="countInfo">0</span><span class="stat-label">Informations</span></div>
              </div>
              <div class="stat-item warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div><span class="stat-number" id="countImportant">0</span><span class="stat-label">Importantes</span></div>
              </div>
              <div class="stat-item danger">
                <i class="fas fa-radiation"></i>
                <div><span class="stat-number" id="countCritique">0</span><span class="stat-label">Critiques</span></div>
              </div>
            </div>
            <div class="filter-box">
              <label for="filterType"><i class="fas fa-filter"></i> Filtrer l'affichage :</label>
              <select id="filterType">
                <option value="Tous">Toutes les publications</option>
                <option value="Alerte Météo">Alertes Météo</option>
                <option value="Alerte Maladie">Alertes Maladies</option>
                <option value="Alerte Irrigation">Alertes Irrigation</option>
                <option value="Conseil Saison">Conseils de saison</option>
                <option value="Bonnes Pratiques">Bonnes pratiques</option>
              </select>
            </div>
          </section>
        </div>

        <section class="flux-section">
          <h2 class="section-title"><i class="fas fa-stream"></i> Fil d'actualité agricole</h2>
          <div id="publicationFeed" class="feed-grid"></div>
          <div id="emptyFeed" class="empty-message" style="display:none;" role="status">
            <i class="fas fa-inbox"></i><br>
            Aucune publication pour le moment.
          </div>
        </section>
      </div>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/conseils/js/conseils.js"></script>
</body>
</html>
