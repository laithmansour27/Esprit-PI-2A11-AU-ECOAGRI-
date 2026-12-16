<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Parcelles et Cultures | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="<?= h(asset('assets/shared/style.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset('assets/parcelles/css/parcelles.css')) ?>">
</head>
<body class="dashboard-body parcelles-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <?php if (!is_admin()): ?><li><a href="<?= h(app_url('home')) ?>"><span>Accueil</span></a></li><?php endif; ?>
        <li><a href="<?= h(app_url('dashboard')) ?>"><span>Vue D'ensemble</span></a></li>
        <li><a class="active" aria-current="page" href="<?= h(app_url('parcelles')) ?>"><span>Parcelles et Cultures</span></a></li>
        <li><a href="<?= h(app_url('irrigation')) ?>"><span>Irrigation</span></a></li>
        <li><a href="<?= h(app_url('marketplace')) ?>"><span>Marketplace</span></a></li>
        <li><a href="<?= h(app_url('dechets')) ?>"><span>Dechets Agricoles</span></a></li>
        <li><a href="<?= h(app_url('conseils')) ?>"><span>Conseils et Alertes</span></a></li>
        <li><a href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Gestion des parcelles</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= h($user['nom']) ?></strong><small><?= h(ucfirst($user['role'])) ?></small></div><span class="avatar"><?= h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span></a>
    </header>

    <main class="dashboard-main parcelles-page" id="main">
      <div class="parcelles-wrap">
        <header class="parcelles-header">
          <div>
            <h1><i class="fas fa-map-marked-alt"></i> Mes parcelles</h1>
            <p class="subhead">Créez, consultez et modifiez vos parcelles, et suivez leurs cultures.</p>
          </div>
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
            <form id="parcelleForm" novalidate>
              <div class="field">
                <label for="pNom">Nom de la parcelle</label>
                <input type="text" id="pNom" name="nom" maxlength="100" placeholder="ex: Parcelle Nord">
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="pSurface">Surface (ha)</label>
                  <input type="number" id="pSurface" name="surface" step="0.01" placeholder="ex: 2.5">
                </div>
                <div class="field">
                  <label for="pSol">Type de sol</label>
                  <select id="pSol" name="sol">
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($typesSol as $sol): ?>
                      <option value="<?= h($sol) ?>"><?= h($sol) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="field">
                <label for="pLoc">Localisation / GPS</label>
                <input type="text" id="pLoc" name="localisation" maxlength="255" placeholder="ex: Secteur A, Route de Sfax">
              </div>
              <div class="field">
                <label for="pAgri">Nom de l'agriculteur</label>
                <input type="text" id="pAgri" name="agriculteur" maxlength="100" placeholder="ex: Ahmed Ben Ali" value="<?= h($user['nom']) ?>">
              </div>
              <div class="field">
                <label for="pPhoto">Photo du terrain <span class="optional">(facultatif)</span></label>
                <label class="photo-drop" for="pPhoto">
                  <img class="photo-preview" alt="" hidden>
                  <span class="photo-drop-text"><i class="fas fa-camera"></i> Choisir une photo<small>JPG, PNG ou WebP · 2 Mo max</small></span>
                </label>
                <input type="file" id="pPhoto" name="photo" class="photo-input" accept="image/jpeg,image/png,image/webp">
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Enregistrer la parcelle</button>
            </form>
          </section>

          <section class="card">
            <div class="card-title"><i class="fas fa-seedling"></i> Ajouter une culture</div>
            <form id="cultureForm" novalidate>
              <div class="field">
                <label for="cParcelle">Parcelle concernée</label>
                <select id="cParcelle" name="parcelleId">
                  <option value="">— Sélectionner une parcelle —</option>
                </select>
              </div>
              <div class="field">
                <label for="cNom">Nom de la culture</label>
                <input type="text" id="cNom" name="nom" maxlength="100" placeholder="ex: Blé dur, Tomates">
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="cDateSemis">Date de semis</label>
                  <input type="date" id="cDateSemis" name="dateSemis">
                </div>
                <div class="field">
                  <label for="cDateRecolte">Récolte prévue</label>
                  <input type="date" id="cDateRecolte" name="dateRecolte">
                </div>
              </div>
              <div class="field">
                <label for="cStatut">Statut de la culture</label>
                <select id="cStatut" name="statut">
                  <?php foreach ($statuts as $statut): ?>
                    <option value="<?= h($statut) ?>"><?= h($statut) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Ajouter la culture</button>
            </form>
          </section>
        </div>

        <section class="card table-card">
          <div class="card-title"><i class="fas fa-list"></i> Registre de mes parcelles et cultures</div>
          <div id="parcellesContainer" class="parcelles-container" aria-live="polite"></div>
          <div id="emptyState" class="empty-message" hidden>
            <i class="fas fa-map"></i><br>
            Aucune parcelle enregistrée. Commencez par en créer une.
          </div>
        </section>

        <section class="card table-card bo-table-card">
          <div class="card-title"><i class="fas fa-table"></i> Gestion des parcelles et cultures</div>
          <div class="table-responsive">
            <table class="bo-table">
              <thead>
                <tr>
                  <th>Parcelle</th>
                  <th>Surface</th>
                  <th>Type de sol</th>
                  <th>Localisation</th>
                  <th>Cultures</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="parcellesTableBody"></tbody>
            </table>
          </div>
        </section>
      </div>

      <?php require __DIR__ . '/_edit_dialogs.php'; ?>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <script src="<?= h(asset('assets/shared/ecoagri-api.js')) ?>"></script>
  <script src="<?= h(asset('assets/parcelles/js/parcelles-common.js')) ?>"></script>
  <script src="<?= h(asset('assets/parcelles/js/land-viewer.js')) ?>"></script>
  <script src="<?= h(asset('assets/parcelles/js/parcelles.js')) ?>"></script>
</body>
</html>
