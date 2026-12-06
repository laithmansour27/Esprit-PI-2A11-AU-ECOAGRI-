    <section id="parcellesRoot" class="plots-section">
      <?php
        $oldPlotForm = $_SESSION['old_plot_form'] ?? [];
        unset($_SESSION['old_plot_form']);
        $hasOldPlotForm = !empty($oldPlotForm);
        $activeTab = $_GET['tab'] ?? 'parcelles';
      ?>

      <!-- Action & Header Bar with Weather Context -->
      <div class="market-header-bar farm-top-banner">
        <div>
          <h2>🌿 Gestion Intelligente de l'Exploitation Agricole</h2>
          <span class="muted">Cartographie & Gestion des Parcelles · <?= count($plots) ?> parcelle(s) · <?= count($crops) ?> culture(s) · <?= count($farmTasks) ?> tâche(s) planifiée(s)</span>
        </div>
        <div class="toolbar-actions-row">
          <?php if (!empty($farmWeather)): ?>
            <div class="farm-weather-widget" title="<?= e($farmWeather['advice']['traitement']['text'] ?? '') ?>">
              <span class="weather-emoji"><?= $farmWeather['icon'] ?? '☀️' ?></span>
              <div class="farm-weather-main">
                <span class="farm-weather-temp"><?= $farmWeather['temp'] ?>°C</span>
                <small class="muted"><?= e($farmWeather['region']) ?></small>
              </div>
              <div class="farm-weather-advice">
                <?= ($farmWeather['advice']['traitement']['status'] ?? '') === 'favorable' ? '🛡️ Pulvérisation : Favorable ✓' : '🛡️ Pulvérisation : Vigilance ⚠️' ?>
              </div>
            </div>
          <?php endif; ?>

          <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
            <button id="togglePlotFormBtn" class="button" type="button" data-toggle-target="plotFormPanel" data-focus-target="plot_nom">
              + Enregistrer une parcelle ↗
            </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Smart Notifications Alert Ribbon -->
      <?php if (!empty($farmNotifications)): ?>
        <div class="farm-alert-bar">
          <div class="farm-alert-title">
            <span>🔔</span>
            <strong>Alertes & Échéances prioritaires (<?= count($farmNotifications) ?>) :</strong>
          </div>
          <div class="farm-alert-bar-items">
            <?php foreach (array_slice($farmNotifications, 0, 3) as $notif): ?>
              <button type="button" class="farm-alert-pill <?= e($notif['level']) ?>" data-farm-tab="<?= e($notif['tab']) ?>">
                <span><?= $notif['icon'] ?></span>
                <span><?= e($notif['title']) ?></span>
                <small>(<?= date('d/m', strtotime($notif['date'])) ?>)</small>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Advanced Farm Management Tabs Navigation -->
      <nav class="farm-tabs-nav" aria-label="Sous-navigation exploitation agricole">
        <button type="button" class="farm-tab-btn <?= $activeTab === 'parcelles' ? 'active' : '' ?>" data-farm-tab="parcelles">🌿 Parcelles (<?= count($plots) ?>)</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'cultures' ? 'active' : '' ?>" data-farm-tab="cultures">🌾 Cultures (<?= count($crops) ?>)</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'calendrier' ? 'active' : '' ?>" data-farm-tab="calendrier">📅 Calendrier & Planning</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'taches' ? 'active' : '' ?>" data-farm-tab="taches">✅ Tâches (<?= count($farmTasks) ?>)</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'irrigation' ? 'active' : '' ?>" data-farm-tab="irrigation">💧 Irrigation (<?= count($farmIrrigations) ?>)</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'recoltes' ? 'active' : '' ?>" data-farm-tab="recoltes">🧺 Récoltes & Vente (<?= count($farmHarvests) ?>)</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'finances' ? 'active' : '' ?>" data-farm-tab="finances">💰 Dépenses & Marge</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'journal' ? 'active' : '' ?>" data-farm-tab="journal">⏳ Journal & Traçabilité</button>
        <button type="button" class="farm-tab-btn <?= $activeTab === 'rapports' ? 'active' : '' ?>" data-farm-tab="rapports">📊 Rapports & CSV</button>
      </nav>

      <!-- ==================== PANE 1 : PARCELLES ==================== -->
      <div id="pane-parcelles" class="farm-tab-pane <?= $activeTab === 'parcelles' ? 'active' : '' ?>">

      <!-- Agronomic KPI Ribbon -->
      <div class="plot-kpi-ribbon">
        <div class="plot-kpi-card">
          <div class="kpi-icon">📍</div>
          <div class="plot-kpi-content">
            <span class="kpi-label">Parcelles enregistrées</span>
            <strong class="kpi-value"><?= $plotStats['total_parcelles'] ?></strong>
            <small class="muted"><?= in_array($user['nom_role'], ['administrateur', 'acheteur', 'conseiller'], true) ? 'Total plateforme' : 'Exploitation active' ?></small>
          </div>
        </div>

        <div class="plot-kpi-card">
          <div class="kpi-icon">📐</div>
          <div class="plot-kpi-content">
            <span class="kpi-label">Superficie totale</span>
            <strong class="kpi-value"><?= number_format($plotStats['total_surface_ha'], 2, '.', ' ') ?> <span style="font-size: 14px; font-weight: normal;">ha</span></strong>
            <small class="muted">~ <?= number_format($plotStats['total_surface_ha'] * 10000, 0, '.', ' ') ?> m² exploités</small>
          </div>
        </div>

        <div class="plot-kpi-card">
          <div class="kpi-icon">🪨</div>
          <div class="plot-kpi-content">
            <span class="kpi-label">Sol dominant</span>
            <strong class="kpi-value" style="font-size: 16px;"><?= e($plotStats['dominant_soil']) ?></strong>
            <small class="muted"><?= e($soilTypes[$plotStats['dominant_soil']]['label'] ?? 'Terre arable') ?></small>
          </div>
        </div>

        <div class="plot-kpi-card">
          <div class="kpi-icon">💧</div>
          <div class="plot-kpi-content">
            <span class="kpi-label">Taux d'irrigation</span>
            <strong class="kpi-value"><?= $plotStats['irrigation_pct'] ?>%</strong>
            <small class="muted"><?= $plotStats['irrigated_count'] ?> / <?= $plotStats['total_parcelles'] ?> parcelle(s) irriguée(s)</small>
          </div>
        </div>
      </div>

      <!-- Registration Form Panel -->
      <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
        <div id="plotFormPanel" class="panel product-form-panel <?= $hasOldPlotForm ? '' : 'hidden' ?>" style="margin-top: 20px;">
          <div class="form-header">
            <span class="module-icon">▦</span>
            <div>
              <h3>Enregistrer une nouvelle parcelle agricole</h3>
              <p class="muted">Renseignez la surface, la nature du sol, les coordonnées et les caractéristiques agronomiques de vos terres.</p>
            </div>
          </div>

          <form method="post" action="<?= e(url('/parcelles/ajouter')) ?>" enctype="multipart/form-data" class="product-publish-form" id="plotCreateForm">
            <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

            <div class="form-grid-2">
              <div>
                <label for="plot_nom">Nom de la parcelle <span class="badge-required">* Requis</span></label>
                <input id="plot_nom" name="nom" required minlength="2" maxlength="120" placeholder="Ex: Parcelle El Houaria, Bled Sidi Amor, Verger Sud..." value="<?= e($oldPlotForm['nom'] ?? '') ?>">
              </div>

              <div>
                <label for="plot_localisation">Localisation ou Coordonnées <span class="badge-required">* Requis</span></label>
                <input id="plot_localisation" name="localisation" required maxlength="150" placeholder="Ex: Testour (Béja), ou coordonnées GPS : 36.55 N, 9.44 E" value="<?= e($oldPlotForm['localisation'] ?? '') ?>">
              </div>
            </div>

            <div class="form-grid-3">
              <div>
                <label for="plot_surface">Superficie <span class="badge-required">* Requis</span></label>
                <input id="plot_surface" name="surface" type="number" step="0.01" min="0.01" max="50000" required placeholder="Ex: 12.50" value="<?= e($oldPlotForm['surface'] ?? '') ?>">
              </div>

              <div>
                <label for="plot_unite">Unité de mesure <span class="badge-required">* Requis</span></label>
                <select id="plot_unite" name="unite_surface" required>
                  <?php foreach ($surfaceUnits as $uVal => $uLabel): ?>
                    <option value="<?= e($uVal) ?>" <?= ($oldPlotForm['unite_surface'] ?? 'ha') === $uVal ? 'selected' : '' ?>>
                      <?= e($uLabel) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div>
                <label for="plot_type_sol">Type de sol dominant <span class="badge-required">* Requis</span></label>
                <select id="plot_type_sol" name="type_sol" required data-soil-toggle-target="plot_soil_autre_wrap">
                  <?php foreach ($soilTypes as $sKey => $sInfo): ?>
                    <option value="<?= e($sKey) ?>" <?= ($oldPlotForm['type_sol'] ?? 'Limoneux') === $sKey ? 'selected' : '' ?>>
                      <?= $sInfo['icon'] ?> <?= e($sInfo['label']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div id="plot_soil_autre_wrap" class="hidden" style="margin-bottom: 16px;">
              <label for="plot_type_sol_autre">Précisez le type de sol spécifique :</label>
              <input id="plot_type_sol_autre" name="type_sol_autre" placeholder="Ex: Sol volcanique, sol sablo-limoneux lourd..." value="<?= e($oldPlotForm['type_sol_autre'] ?? '') ?>">
            </div>

            <div class="form-grid-2">
              <div>
                <label for="plot_statut_irrigation">Dispositif & Statut d'irrigation</label>
                <select id="plot_statut_irrigation" name="statut_irrigation">
                  <?php foreach ($irrigationStatuses as $iKey => $iInfo): ?>
                    <option value="<?= e($iKey) ?>" <?= ($oldPlotForm['statut_irrigation'] ?? 'pluviale') === $iKey ? 'selected' : '' ?>>
                      <?= $iInfo['icon'] ?> <?= e($iInfo['label']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div>
                <label for="plot_culture">Culture actuelle ou précédent cultural</label>
                <input id="plot_culture" name="culture_actuelle" placeholder="Ex: Oliviers (Chétoui), Blé dur (Karim), Tomates..." value="<?= e($oldPlotForm['culture_actuelle'] ?? '') ?>">
              </div>
            </div>

            <div>
              <label for="plot_caracteristiques">Caractéristiques pédologiques & agronomiques</label>
              <textarea id="plot_caracteristiques" name="caracteristiques_sol" rows="2" placeholder="Ex: pH: 7.6, texture fine, bonne réserve utile en eau, pierrosité faible, bon drainage naturel..."><?= e($oldPlotForm['caracteristiques_sol'] ?? '') ?></textarea>
              <span class="field-hint">Indiquez le pH, la texture, la pierrosité ou tout élément agronomique utile.</span>
            </div>

            <div>
              <label for="plot_description">Description complémentaire & observations d'exploitation</label>
              <textarea id="plot_description" name="description" rows="2" placeholder="Ex: Historique cultural, accès facile aux engins agricoles, pente orientée sud..."><?= e($oldPlotForm['description'] ?? '') ?></textarea>
            </div>

            <div>
              <label for="plot_photo">Photographie de la parcelle (optionnelle)</label>
              <div class="file-upload-wrapper">
                <input type="file" id="plot_photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-img="plotPhotoPreviewImg" data-preview-box="plotPhotoPreviewBox">
                <span class="field-hint">Formats acceptés : JPG, PNG, WEBP (taille max : 5 Mo).</span>
                <div id="plotPhotoPreviewBox" class="img-preview-box hidden upload-preview-wrap">
                  <img id="plotPhotoPreviewImg" src="" alt="Aperçu photo parcelle" class="upload-preview-img">
                </div>
              </div>
            </div>

            <div class="form-actions">
              <button class="button" type="submit">
                Enregistrer la parcelle dans mon exploitation ↗
              </button>
              <button class="button secondary" type="button" data-hide-target="plotFormPanel">
                Annuler
              </button>
            </div>
          </form>
        </div>
      <?php endif; ?>

      <!-- Filter Toolbar -->
      <div class="market-toolbar toolbar-spaced">
        <div class="toolbar-search-wrap flex-grow">
          <input type="search" id="plotSearchInput" placeholder="Rechercher une parcelle par nom, sol, région ou culture..." aria-label="Rechercher une parcelle">
        </div>

        <div class="view-switch-group">
          <button id="plotViewGridBtn" type="button" class="button small active" data-plot-view="grid" title="Vue en grille de cartes">
            ▦ Grille
          </button>
          <button id="plotViewTableBtn" type="button" class="button small light" data-plot-view="table" title="Vue en tableau d'exploitation">
            ▤ Tableau
          </button>
        </div>
      </div>

      <!-- Soil Types Filter Pills -->
      <div class="soil-filter-ribbon filter-pills-row">
        <button type="button" class="soil-pill active" data-soil-filter="all">
          Tous les sols (<?= count($plots) ?>)
        </button>
        <?php foreach ($soilTypes as $sKey => $sInfo): ?>
          <button type="button" class="soil-pill" data-soil-filter="<?= e(strtolower($sKey)) ?>">
            <?= $sInfo['icon'] ?> <?= e($sKey) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <!-- PLOTS GRID VIEW -->
      <div id="plotCardsGrid" class="plots-grid-container">
        <?php if (empty($plots)): ?>
          <div class="empty-state panel full-width">
            <span class="module-icon">🌿</span>
            <h3>Aucune parcelle enregistrée pour le moment</h3>
            <p class="muted">
              Enregistrez vos premières terres agricoles pour suivre la santé de vos sols, planifier vos assolements et optimiser vos apports en eau.
            </p>
            <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
              <button class="button" type="button" data-show-target="plotFormPanel" data-focus-target="plot_nom">
                + Enregistrer ma première parcelle ↗
              </button>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <?php foreach ($plots as $p): ?>
            <?php
              $pId = (int)$p['id_parcelle'];
              $pNom = $p['nom'];
              $pSurface = (float)$p['surface_valeur'];
              $pUnite = $p['unite_surface'] ?? 'ha';
              $pSurfaceHa = (float)$p['surface_ha'];
              $pLoc = $p['localisation'];
              $pSol = $p['type_sol'];
              $pSolInfo = $soilTypes[$pSol] ?? ['label' => $pSol, 'icon' => '🪨', 'badge' => 'badge-autre'];
              $pIrrKey = $p['statut_irrigation'] ?? 'pluviale';
              $pIrrInfo = $irrigationStatuses[$pIrrKey] ?? ['label' => $pIrrKey, 'badge' => 'badge-vendu', 'icon' => '⛅'];
              $pCulture = $p['culture_actuelle'] ?? '';
              $pCarac = $p['caracteristiques_sol'] ?? '';
              $pDesc = $p['description'] ?? '';
              $pImg = $p['image'] ?? null;
              $pImgUrl = plot_image_url($pImg);
              $isOwner = ($user['nom_role'] === 'administrateur' || (int)$p['id_agriculteur'] === (int)$user['id_user']);

              $plotJson = htmlspecialchars(json_encode([
                'id' => $pId,
                'nom' => $pNom,
                'surface' => $pSurface,
                'unite' => $pUnite,
                'surface_ha' => $pSurfaceHa,
                'localisation' => $pLoc,
                'type_sol' => $pSol,
                'type_sol_label' => $pSolInfo['label'],
                'caracteristiques_sol' => $pCarac,
                'statut_irrigation' => $pIrrKey,
                'statut_irrigation_label' => $pIrrInfo['label'],
                'culture_actuelle' => $pCulture,
                'description' => $pDesc,
                'image_url' => $pImgUrl,
                'agriculteur' => $p['agriculteur_nom'] ?? 'Exploitant',
                'date_creation' => $p['date_creation'] ?? date('d/m/Y'),
                'is_owner' => $isOwner
              ]), ENT_QUOTES, 'UTF-8');
            ?>
            <article class="plot-card" data-soil="<?= e(strtolower($pSol)) ?>" data-search-text="<?= e(strtolower($pNom . ' ' . $pLoc . ' ' . $pSol . ' ' . $pCulture)) ?>">
              <!-- Card Visual Header -->
              <div class="plot-card-media cursor-pointer" data-plot-json="<?= $plotJson ?>" data-plot-action="detail">
                <?php if ($pImgUrl): ?>
                  <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="plot-card-img">
                <?php else: ?>
                  <div class="plot-placeholder-box">
                    <span class="plot-placeholder-icon"><?= $pSolInfo['icon'] ?></span>
                    <span class="plot-placeholder-label"><?= e($pSol) ?></span>
                  </div>
                <?php endif; ?>
                <div class="plot-card-overlay-badges">
                  <span class="plot-surface-badge">
                    📐 <?= number_format($pSurface, 2, '.', ' ') ?> <?= e($pUnite) ?>
                  </span>
                  <span class="plot-irrigation-badge <?= e($pIrrInfo['badge']) ?>">
                    <?= $pIrrInfo['icon'] ?> <?= e($pIrrInfo['label']) ?>
                  </span>
                </div>
              </div>

              <!-- Card Content -->
              <div class="plot-card-body">
                <div class="plot-meta-row">
                  <span class="badge-soil-pill <?= e($pSolInfo['badge'] ?? '') ?>">
                    <?= $pSolInfo['icon'] ?> <?= e($pSol) ?>
                  </span>
                  <?php if (!empty($p['agriculteur_nom']) && ($user['nom_role'] === 'administrateur' || $user['nom_role'] === 'acheteur' || $user['nom_role'] === 'conseiller')): ?>
                    <small class="muted truncate" title="<?= e($p['agriculteur_nom']) ?>">👤 <?= e($p['agriculteur_nom']) ?></small>
                  <?php endif; ?>
                </div>

                <h3 class="plot-card-title cursor-pointer" data-plot-json="<?= $plotJson ?>" data-plot-action="detail">
                  <?= e($pNom) ?>
                </h3>

                <div class="plot-card-location">
                  📍 <span><?= e($pLoc) ?></span>
                </div>

                <?php if (!empty($pCulture)): ?>
                  <div class="plot-crop-pill">
                    🌾 <strong>Culture :</strong> <?= e($pCulture) ?>
                  </div>
                <?php else: ?>
                  <div class="plot-crop-pill muted">
                    🌾 En jachère / Préparation
                  </div>
                <?php endif; ?>

                <?php if (!empty($pCarac)): ?>
                  <p class="plot-card-carac">
                    <strong>Pédologie :</strong> <?= e(safe_truncate($pCarac, 95)) ?>
                  </p>
                <?php elseif (!empty($pDesc)): ?>
                  <p class="plot-card-carac">
                    <?= e(safe_truncate($pDesc, 95)) ?>
                  </p>
                <?php endif; ?>
              </div>

              <!-- Card Actions -->
              <div class="plot-card-footer">
                <button type="button" class="button small secondary btn-plot-detail flex-1" data-plot-json="<?= $plotJson ?>" data-plot-action="detail">
                  👁️ Fiche
                </button>
                <?php if ($isOwner): ?>
                  <button type="button" class="button small light btn-plot-edit flex-1" data-plot-json="<?= $plotJson ?>" data-plot-action="edit">
                    ✏️ Modifier
                  </button>
                  <form method="post" action="<?= e(url('/parcelles/supprimer')) ?>" data-confirm="Confirmez-vous le retrait définitif de cette parcelle de votre exploitation ?" class="delete-form-inline">
                    <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
                    <input type="hidden" name="id_parcelle" value="<?= $pId ?>">
                    <button type="submit" class="button small danger" title="Supprimer la parcelle" aria-label="Supprimer">🗑️</button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- PLOTS TABLE VIEW -->
      <div id="plotTableView" class="panel data-panel hidden" style="margin-top: 20px;">
        <div class="table-scroll">
          <table class="responsive-orders-table">
            <thead>
              <tr>
                <th scope="col">Parcelle</th>
                <th scope="col">Superficie</th>
                <th scope="col">Localisation</th>
                <th scope="col">Type de Sol</th>
                <th scope="col">Irrigation</th>
                <th scope="col">Culture</th>
                <th scope="col" style="text-align: right;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($plots as $p): ?>
                <?php
                  $pId = (int)$p['id_parcelle'];
                  $isOwner = ($user['nom_role'] === 'administrateur' || (int)$p['id_agriculteur'] === (int)$user['id_user']);
                  $pIrrInfo = $irrigationStatuses[$p['statut_irrigation'] ?? 'pluviale'] ?? ['label' => 'Pluviale', 'icon' => '⛅'];
                  $plotJson = htmlspecialchars(json_encode([
                    'id' => $pId,
                    'nom' => $p['nom'],
                    'surface' => (float)$p['surface_valeur'],
                    'unite' => $p['unite_surface'] ?? 'ha',
                    'surface_ha' => (float)$p['surface_ha'],
                    'localisation' => $p['localisation'],
                    'type_sol' => $p['type_sol'],
                    'type_sol_label' => $soilTypes[$p['type_sol']]['label'] ?? $p['type_sol'],
                    'caracteristiques_sol' => $p['caracteristiques_sol'] ?? '',
                    'statut_irrigation' => $p['statut_irrigation'] ?? 'pluviale',
                    'statut_irrigation_label' => $pIrrInfo['label'],
                    'culture_actuelle' => $p['culture_actuelle'] ?? '',
                    'description' => $p['description'] ?? '',
                    'image_url' => plot_image_url($p['image'] ?? null),
                    'agriculteur' => $p['agriculteur_nom'] ?? 'Exploitant',
                    'date_creation' => $p['date_creation'] ?? date('d/m/Y'),
                    'is_owner' => $isOwner
                  ]), ENT_QUOTES, 'UTF-8');
                ?>
                <tr>
                  <td>
                    <strong><?= e($p['nom']) ?></strong>
                  </td>
                  <td>
                    <?= number_format((float)$p['surface_valeur'], 2, '.', ' ') ?> <?= e($p['unite_surface'] ?? 'ha') ?>
                    <?php if (($p['unite_surface'] ?? 'ha') !== 'ha'): ?>
                      <small class="muted">(<?= number_format((float)$p['surface_ha'], 2, '.', ' ') ?> ha)</small>
                    <?php endif; ?>
                  </td>
                  <td><?= e($p['localisation']) ?></td>
                  <td>
                    <span class="badge-role-pill"><?= e($p['type_sol']) ?></span>
                  </td>
                  <td>
                    <span><?= $pIrrInfo['icon'] ?> <?= e($pIrrInfo['label']) ?></span>
                  </td>
                  <td>
                    <?= !empty($p['culture_actuelle']) ? e($p['culture_actuelle']) : '<span class="muted">—</span>' ?>
                  </td>
                  <td class="col-actions-right">
                    <div class="user-actions user-actions-right">
                      <button type="button" class="button small secondary" data-plot-json="<?= $plotJson ?>" data-plot-action="detail" aria-label="Voir fiche">👁️</button>
                      <?php if ($isOwner): ?>
                        <button type="button" class="button small light" data-plot-json="<?= $plotJson ?>" data-plot-action="edit" aria-label="Modifier">✏️</button>
                        <form method="post" action="<?= e(url('/parcelles/supprimer')) ?>" data-confirm="Confirmez-vous le retrait de cette parcelle ?" class="delete-form-inline">
                          <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
                          <input type="hidden" name="id_parcelle" value="<?= $pId ?>">
                          <button type="submit" class="button small danger" aria-label="Supprimer">🗑️</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      </div> <!-- /#pane-parcelles -->

      <?php
        require dirname(__DIR__) . '/parcelles/pane_cultures.php';
        require dirname(__DIR__) . '/parcelles/pane_calendrier.php';
        require dirname(__DIR__) . '/parcelles/pane_taches.php';
        require dirname(__DIR__) . '/parcelles/pane_irrigation.php';
        require dirname(__DIR__) . '/parcelles/pane_recoltes.php';
        require dirname(__DIR__) . '/parcelles/pane_finances.php';
        require dirname(__DIR__) . '/parcelles/pane_journal.php';
        require dirname(__DIR__) . '/parcelles/pane_rapports.php';
      ?>
    </section>

    <!-- ==================== MODAL : FICHE DÉTAILLÉE PARCELLE ==================== -->
    <div id="plotDetailModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="detailPlotTitle">
      <div class="modal-backdrop" data-close-modal="plotDetailModal"></div>
      <div class="modal-dialog modal-large">
        <div class="modal-header">
          <div class="modal-title-group">
            <span>🌿</span>
            <h3 id="detailPlotTitle">Fiche Agronomique de la Parcelle</h3>
          </div>
          <button type="button" class="modal-close-btn" data-close-modal="plotDetailModal" aria-label="Fermer">✕</button>
        </div>

        <div class="modal-body modal-body-padded">
          <div id="detailPlotMediaBox" class="plot-detail-banner-media">
            <img id="detailPlotImg" src="" alt="" class="avatar-cover" hidden>
            <div id="detailPlotIconPlaceholder" class="detail-placeholder-icon">▦</div>
          </div>

          <table class="specs-table plot-specs-table">
            <tbody>
              <tr><td>Superficie déclarée :</td><td id="detailPlotSurface">—</td></tr>
              <tr><td>Localisation :</td><td id="detailPlotLocation">—</td></tr>
              <tr><td>Type de sol :</td><td id="detailPlotSoil">—</td></tr>
              <tr><td>Statut hydrique & Irrigation :</td><td id="detailPlotIrrigation">—</td></tr>
              <tr><td>Culture actuelle :</td><td id="detailPlotCrop">—</td></tr>
              <tr><td>Exploitation / Agriculteur :</td><td id="detailPlotOwner">—</td></tr>
              <tr><td>Date d'enregistrement :</td><td id="detailPlotDate">—</td></tr>
            </tbody>
          </table>

          <div class="form-field-block">
            <h4 class="detail-micro-label">Propriétés agronomiques & sol</h4>
            <p id="detailPlotCarac" class="detail-desc-box">—</p>
          </div>

          <div class="form-field-block-lg">
            <h4 class="detail-micro-label">Notes de conduite & historique cultural</h4>
            <p id="detailPlotDesc" class="detail-desc-box muted">—</p>
          </div>

          <div class="modal-footer">
            <button id="detailPlotEditBtn" type="button" class="button">✏️ Modifier cette parcelle</button>
            <button type="button" class="button secondary" data-close-modal="plotDetailModal">Fermer</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ==================== MODAL : MODIFIER UNE PARCELLE ==================== -->
    <div id="plotEditModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="editPlotTitle">
      <div class="modal-backdrop" data-close-modal="plotEditModal"></div>
      <div class="modal-dialog modal-large">
        <div class="modal-header">
          <div class="modal-title-group">
            <span>✏️</span>
            <h3 id="editPlotTitle">Modifier les Informations de la Parcelle</h3>
          </div>
          <button type="button" class="modal-close-btn" data-close-modal="plotEditModal" aria-label="Fermer">✕</button>
        </div>

        <div class="modal-body modal-body-padded">
          <form method="post" action="<?= e(url('/parcelles/modifier')) ?>" enctype="multipart/form-data" id="plotEditForm">
            <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
            <input type="hidden" name="id_parcelle" id="edit_plot_id" value="">

            <div class="form-grid-2">
              <div>
                <label for="edit_plot_nom">Nom de la parcelle <span class="badge-required">* Requis</span></label>
                <input id="edit_plot_nom" name="nom" required minlength="2" maxlength="120">
              </div>

              <div>
                <label for="edit_plot_localisation">Localisation <span class="badge-required">* Requis</span></label>
                <input id="edit_plot_localisation" name="localisation" required maxlength="150">
              </div>
            </div>

            <div class="form-grid-3">
              <div>
                <label for="edit_plot_surface">Superficie <span class="badge-required">* Requis</span></label>
                <input id="edit_plot_surface" name="surface" type="number" step="0.01" min="0.01" max="50000" required>
              </div>

              <div>
                <label for="edit_plot_unite">Unité</label>
                <select id="edit_plot_unite" name="unite_surface" required>
                  <option value="ha">Hectares (ha)</option>
                  <option value="m²">Mètres carrés (m²)</option>
                </select>
              </div>

              <div>
                <label for="edit_plot_type_sol">Type de sol</label>
                <select id="edit_plot_type_sol" name="type_sol" required data-soil-toggle-target="edit_plot_soil_autre_wrap">
                  <?php foreach ($soilTypes as $sKey => $sInfo): ?>
                    <option value="<?= e($sKey) ?>"><?= $sInfo['icon'] ?> <?= e($sInfo['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div id="edit_plot_soil_autre_wrap" class="hidden form-field-block">
              <label for="edit_plot_type_sol_autre">Précisez le type de sol spécifique :</label>
              <input id="edit_plot_type_sol_autre" name="type_sol_autre">
            </div>

            <div class="form-grid-2">
              <div>
                <label for="edit_plot_statut_irrigation">Dispositif & Statut d'irrigation</label>
                <select id="edit_plot_statut_irrigation" name="statut_irrigation">
                  <?php foreach ($irrigationStatuses as $iKey => $iInfo): ?>
                    <option value="<?= e($iKey) ?>"><?= $iInfo['icon'] ?> <?= e($iInfo['label']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div>
                <label for="edit_plot_culture">Culture actuelle</label>
                <input id="edit_plot_culture" name="culture_actuelle">
              </div>
            </div>

            <div>
              <label for="edit_plot_caracteristiques">Caractéristiques agronomiques & sol</label>
              <textarea id="edit_plot_caracteristiques" name="caracteristiques_sol" rows="2"></textarea>
            </div>

            <div>
              <label for="edit_plot_description">Description & notes</label>
              <textarea id="edit_plot_description" name="description" rows="2"></textarea>
            </div>

            <div>
              <label for="edit_plot_photo">Remplacer la photo de la parcelle (optionnel)</label>
              <input type="file" id="edit_plot_photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
            </div>

            <div class="form-actions">
              <button class="button" type="submit">Enregistrer les modifications ↗</button>
              <button class="button secondary" type="button" data-close-modal="plotEditModal">Annuler</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modals Cultures & Passerelle Récolte/Marketplace -->
    <?php require dirname(__DIR__) . '/parcelles/modals.php'; ?>
  </section>
