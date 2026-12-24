<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dechets Agricoles | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/dechets/css/dechets.css">
  <link rel="stylesheet" href="assets/dechets/css/encheres.css">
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
        <li><a class="active" aria-current="page" href="<?= h(app_url('dechets')) ?>"><span>Dechets Agricoles</span></a></li>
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
      <span>Déchets agricoles &amp; enchères</span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= $user ? h($user['nom']) : 'Utilisateur' ?></strong><small><?= $user ? h(ucfirst($user['role'])) : 'Agriculteur' ?></small></div><span class="avatar"><?= $user ? h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) : 'U' ?></span></a>
    </header>
    <nav class="mp-top-tabs" aria-label="Déchets agricoles">
      <a class="mp-top-tab active" aria-current="page" href="<?= h(app_url('dechets', 'wasteForm')) ?>">Gestion déchets</a>
      <a class="mp-top-tab" href="<?= h(app_url('dechets', 'wasteTracking')) ?>">Suivi &amp; valorisation</a>
      <a class="mp-top-tab" href="<?= h(app_url('dechets', 'auctionList')) ?>">Enchères</a>
    </nav>

    <main class="dashboard-main">
      <div class="container marketplace-container">
        <h1><i class="fas fa-seedling"></i> Gestion des déchets agricoles</h1>
        <div class="subhead">
          <i class="fas fa-recycle" style="margin-right: 8px;"></i>
          Enregistrez, triez, recyclez et valorisez vos déchets agricoles.
          <a href="#auctionList" class="nav-link"><i class="fas fa-gavel"></i> Voir les enchères</a>
        </div>

        <div class="form-card">
          <div class="form-title"><i class="fas fa-plus-circle"></i> Nouveau déchet agricole</div>
          <form id="wasteForm">
            <div class="form-grid">
              <div class="field">
                <label for="type"><i class="fas fa-tractor"></i> Type de déchet</label>
                <select id="type" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="Déchets verts">Déchets verts</option>
                  <option value="Résidus de culture">Résidus de culture</option>
                  <option value="Fumier / lisier">Fumier / lisier</option>
                  <option value="Déchets plastiques">Déchets plastiques</option>
                  <option value="Emballages">Emballages</option>
                  <option value="Emballages phytosanitaires">Emballages phytosanitaires</option>
                  <option value="Huiles / lubrifiants">Huiles / lubrifiants</option>
                  <option value="Médicaments vétérinaires périmés">Médicaments vétérinaires périmés</option>
                  <option value="Autre">Autre</option>
                </select>
                <div class="custom-type-field" id="customTypeField" aria-hidden="true" hidden>
                  <div class="custom-type-field-content">
                    <label for="customTypeInput">Nom du nouveau déchet</label>
                    <input type="text" id="customTypeInput" maxlength="80" placeholder="ex: Filets agricoles">
                  </div>
                </div>
              </div>
              <div class="field">
                <label for="quantite"><i class="fas fa-weight-hanging"></i> Quantité (kg)</label>
                <input type="number" id="quantite" min="0.1" step="0.1" placeholder="ex: 125" required>
              </div>
              <div class="field">
                <label for="statut"><i class="fas fa-tag"></i> Statut</label>
                <select id="statut" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="En attente">En attente</option>
                  <option value="Tri">Tri</option>
                  <option value="Recyclage">Recyclage</option>
                  <option value="Valorisation">Valorisation</option>
                </select>
              </div>
              <div class="field">
                <button type="submit" class="btn-primary" id="submitBtn"><i class="fas fa-save"></i> Enregistrer</button>
              </div>
            </div>
            <details class="status-definitions">
              <summary>Que signifie chaque statut ?</summary>
              <dl>
                <div><dt>En attente</dt><dd>Le déchet est enregistré, mais n’a pas encore été pris en charge.</dd></div>
                <div><dt>Tri</dt><dd>Le déchet est séparé et classé selon sa nature et son mode de traitement.</dd></div>
                <div><dt>Recyclage</dt><dd>Le déchet est destiné à une filière qui le transforme en matière réutilisable.</dd></div>
                <div><dt>Valorisation</dt><dd>Le déchet est réutilisé ou transformé en ressource, par exemple en compost ou en énergie.</dd></div>
              </dl>
            </details>
          </form>
        </div>

        <div class="stats-grid" id="statsContainer">
          <div class="stat-card"><div class="number" id="totalCount">0</div><div class="label"><i class="fas fa-boxes"></i> Total</div></div>
          <div class="stat-card"><div class="number" id="totalWeight">0</div><div class="label"><i class="fas fa-weight"></i> kg</div></div>
          <div class="stat-card"><div class="number" id="triCount">0</div><div class="label"><i class="fas fa-filter"></i> Tri</div></div>
          <div class="stat-card"><div class="number" id="recyclageCount">0</div><div class="label"><i class="fas fa-recycle"></i> Recyclage</div></div>
          <div class="stat-card"><div class="number" id="valorisationCount">0</div><div class="label"><i class="fas fa-fire"></i> Valorisation</div></div>
        </div>

        <div class="table-responsive">
          <table id="wasteTable">
            <thead>
              <tr>
                <th><i class="fas fa-tractor"></i> Type</th>
                <th><i class="fas fa-weight-hanging"></i> Quantité</th>
                <th><i class="fas fa-calendar-alt"></i> Date</th>
                <th><i class="fas fa-circle"></i> Statut</th>
                <th><i class="fas fa-cog"></i> Actions</th>
              </tr>
            </thead>
            <tbody id="tableBody"></tbody>
          </table>
        </div>
        <div id="emptyState" class="empty-message" style="display: none;">
          <i class="fas fa-leaf"></i><br>
          Aucun déchet enregistré. Ajoutez votre premier déchet agricole.
        </div>

        <section class="waste-tracking-section" id="wasteTracking" aria-labelledby="wasteTrackingTitle">
          <div class="waste-tracking-heading">
            <div>
              <p class="waste-section-eyebrow">TRAÇABILITÉ ET VALORISATION</p>
              <h2 id="wasteTrackingTitle"><i class="fas fa-route"></i> Planifier le traitement des déchets</h2>
              <p>Associez une filière et une entreprise à chaque déchet. L’échéance est définie automatiquement.</p>
            </div>
          </div>

          <div class="waste-tracking-grid">
            <form class="form-card waste-plan-form" id="wastePlanForm">
              <div class="form-title"><i class="fas fa-clipboard-check"></i> Nouveau plan de traitement</div>
              <div class="field">
                <label for="planWasteId">Déchet à suivre</label>
                <select id="planWasteId" required>
                  <option value="">— Sélectionner un déchet enregistré —</option>
                </select>
              </div>
              <div class="field">
                <label for="planTreatment">Filière de traitement</label>
                <select id="planTreatment" required>
                  <option value="">— Sélectionner une filière —</option>
                  <option value="Compostage">Compostage</option>
                  <option value="Méthanisation">Méthanisation</option>
                  <option value="Recyclage">Recyclage</option>
                  <option value="Réutilisation">Réutilisation</option>
                  <option value="Collecte spécialisée">Collecte spécialisée</option>
                  <option value="Stockage temporaire">Stockage temporaire</option>
                </select>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="planStatus">Statut du traitement</label>
                  <select id="planStatus" required>
                    <option value="Planifié">Planifié</option>
                    <option value="En cours">En cours</option>
                    <option value="Terminé">Terminé</option>
                  </select>
                </div>
                <div class="field">
                  <label for="planCollectedAt">Date de collecte ou de traitement</label>
                  <input type="date" id="planCollectedAt" aria-describedby="planCollectedAtHelp">
                  <small class="helper-text" id="planCollectedAtHelp">Saisis la date ici ; elle est obligatoire si le statut est « Terminé ».</small>
                </div>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="planLocation">Lieu de stockage</label>
                  <input type="text" id="planLocation" maxlength="255" placeholder="Ex. zone de stockage nord">
                </div>
                <div class="field">
                  <label for="planCompany">Entreprise de collecte / traitement</label>
                  <select id="planCompany" required>
                    <option value="">— Sélectionner une entreprise —</option>
                  </select>
                  <small class="helper-text" id="planCompanyContact" hidden></small>
                </div>
              </div>
              <p class="hazardous-waste-warning" id="hazardousWasteWarning" role="alert" hidden>
                <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                Déchet potentiellement dangereux : choisissez une entreprise de « Collecte spécialisée ».
              </p>
              <p class="waste-tracking-notice" id="wasteTrackingNotice" role="status" hidden></p>
              <button type="submit" class="btn-primary" id="saveWastePlan">
                <i class="fas fa-save" aria-hidden="true"></i> Enregistrer le plan
              </button>
            </form>

            <section class="card waste-plan-stats" aria-label="Statistiques des traitements">
              <div class="card-title"><i class="fas fa-chart-bar"></i> Suivi des traitements</div>
              <div class="waste-plan-stat"><span>Plans enregistrés</span><strong id="planTotal">0</strong></div>
              <div class="waste-plan-stat"><span>Planifiés</span><strong id="planPlanned">0</strong></div>
              <div class="waste-plan-stat"><span>En cours</span><strong id="planInProgress">0</strong></div>
              <div class="waste-plan-stat"><span>Terminés</span><strong id="planCompleted">0</strong></div>
              <div class="waste-plan-stat waste-plan-stat-highlight"><span>Quantité valorisée</span><strong><span id="planValorizedKg">0</span> kg</strong></div>
            </section>
          </div>

          <?php if (!empty($user) && isset($user['role']) && $user['role'] === 'administrateur'): ?>
            <details class="waste-company-admin">
              <summary><i class="fas fa-building" aria-hidden="true"></i> Ajouter une entreprise au répertoire</summary>
              <form id="wasteCompanyForm" class="waste-company-form">
                <div class="field-row">
                  <div class="field">
                    <label for="companyName">Nom de l’entreprise</label>
                    <input type="text" id="companyName" maxlength="150" required>
                  </div>
                  <div class="field">
                    <label for="companyRegion">Zone d’intervention</label>
                    <input type="text" id="companyRegion" maxlength="150" placeholder="Ville, région ou gouvernorat">
                  </div>
                </div>
                <div class="field">
                  <label for="companySpecialties">Filières proposées (choix multiples)</label>
                  <select id="companySpecialties" multiple required size="4">
                    <option value="Compostage">Compostage</option>
                    <option value="Méthanisation">Méthanisation</option>
                    <option value="Recyclage">Recyclage</option>
                    <option value="Réutilisation">Réutilisation</option>
                    <option value="Collecte spécialisée">Collecte spécialisée</option>
                    <option value="Stockage temporaire">Stockage temporaire</option>
                  </select>
                </div>
                <div class="field-row">
                  <div class="field">
                    <label for="companyPhone">Téléphone</label>
                    <input type="tel" id="companyPhone" maxlength="30">
                  </div>
                  <div class="field">
                    <label for="companyEmail">E-mail</label>
                    <input type="email" id="companyEmail" maxlength="150">
                  </div>
                </div>
                <div class="field">
                  <label for="companyAddress">Adresse</label>
                  <input type="text" id="companyAddress" maxlength="255">
                </div>
                <p class="waste-tracking-notice" id="wasteCompanyNotice" role="status" hidden></p>
                <button type="submit" class="btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> Enregistrer l’entreprise</button>
              </form>
            </details>
          <?php endif; ?>

          <div class="table-responsive waste-plan-table-wrap">
            <table class="waste-plan-table">
              <thead>
                <tr>
                  <th>Déchet</th>
                  <th>Filière</th>
                  <th>Échéance</th>
                  <th>Stockage / entreprise</th>
                  <th>Responsable</th>
                  <th>Statut et collecte</th>
                </tr>
              </thead>
              <tbody id="wastePlanTableBody"></tbody>
            </table>
          </div>
          <div id="emptyWastePlans" class="empty-message" style="display:none;">
            <i class="fas fa-route" aria-hidden="true"></i><br>
            Aucun plan de traitement. Choisissez un déchet ci-dessus pour commencer son suivi.
          </div>
        </section>

        <div class="footer-note"><i class="fas fa-sync-alt"></i> Suivi des actions de tri, recyclage et valorisation</div>

        <div class="auction-header" style="margin-top:3rem;">
          <h1><i class="fas fa-gavel"></i> Enchères de déchets agricoles</h1>
        </div>
        <div class="subhead">
          <i class="fas fa-clock" style="margin-right: 8px;"></i>
          Chaque enchère dure <strong>1 heure</strong> — le plus offrant remporte le lot !
          <a href="#wasteForm" class="nav-link"><i class="fas fa-arrow-left"></i> Gestion des déchets</a>
        </div>

        <div class="form-card">
          <div class="form-title"><i class="fas fa-plus-circle"></i> Mettre un déchet aux enchères</div>
          <form id="auctionForm">
            <div class="form-grid">
              <div class="field">
                <label for="aType"><i class="fas fa-tractor"></i> Type de déchet</label>
                <select id="aType" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="Déchets verts">Déchets verts</option>
                  <option value="Résidus de culture">Résidus de culture</option>
                  <option value="Fumier / lisier">Fumier / lisier</option>
                  <option value="Déchets plastiques">Déchets plastiques</option>
                  <option value="Emballages">Emballages</option>
                  <option value="Huiles / lubrifiants">Huiles / lubrifiants</option>
                  <option value="Autre">Autre</option>
                </select>
              </div>
              <div class="field">
                <label for="aQuantite"><i class="fas fa-weight-hanging"></i> Quantité (kg)</label>
                <input type="number" id="aQuantite" min="1" step="1" placeholder="ex: 200" required>
              </div>
              <div class="field">
                <label for="aPrixDepart"><i class="fas fa-coins"></i> Prix de départ (DT)</label>
                <input type="number" id="aPrixDepart" min="1" step="1" placeholder="ex: 50" required>
              </div>
              <div class="field">
                <label for="aVendeur"><i class="fas fa-user"></i> Votre nom</label>
                <input type="text" id="aVendeur" placeholder="ex: Ferme Ben Ali" required>
              </div>
              <div class="field">
                <button type="submit" class="btn-primary"><i class="fas fa-gavel"></i> Lancer l'enchère</button>
              </div>
            </div>
          </form>
        </div>

        <div class="auction-header">
          <h2><i class="fas fa-list"></i> Enchères en cours et terminées</h2>
          <span id="activeCount" class="active-badge">0 active(s)</span>
        </div>
        <div id="auctionList" class="auction-grid"></div>
        <div id="emptyAuctions" class="empty-message" style="display:none;">
          <i class="fas fa-gavel"></i><br>
          Aucune enchère pour le moment. Lancez la première !
        </div>
      </div>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <div class="assistant-widget">
    <button class="assistant-toggle" id="assistantToggle" type="button" aria-controls="assistantPanel" aria-expanded="false">
      <i class="fas fa-comments" aria-hidden="true"></i><span>Besoin d’aide ?</span>
    </button>
    <section class="assistant-panel" id="assistantPanel" role="dialog" aria-modal="false" aria-labelledby="assistantTitle" hidden>
      <header class="assistant-header">
        <div><h2 id="assistantTitle">Assistant d’aide</h2><p>Déchets agricoles et enchères</p></div>
        <button class="assistant-close" id="assistantClose" type="button" aria-label="Fermer l’aide"><i class="fas fa-times" aria-hidden="true"></i></button>
      </header>
      <p class="assistant-note">Aide intégrée : vos messages restent dans votre navigateur.</p>
      <div class="assistant-messages" id="assistantMessages" aria-live="polite" aria-relevant="additions text">
        <p class="assistant-message is-assistant">Bonjour ! Je peux vous guider pour ajouter un déchet, utiliser son suivi et sa valorisation, créer une enchère ou faire une offre.</p>
      </div>
      <div class="assistant-actions" id="assistantActions" aria-label="Aide rapide">
        <button type="button" data-prompt="Comment ajouter un nouveau déchet agricole ?">Ajouter un déchet</button>
        <button type="button" data-prompt="Comment utiliser le suivi et la valorisation des déchets ?">Utiliser le suivi</button>
        <button type="button" data-prompt="Comment créer une enchère ?">Créer une enchère</button>
        <button type="button" data-prompt="Comment faire une offre ?">Faire une offre</button>
      </div>
      <form class="assistant-question" id="assistantForm">
        <label class="assistant-sr-only" for="assistantInput">Votre question</label>
        <input id="assistantInput" type="text" maxlength="4000" placeholder="Posez votre question…" autocomplete="off" required>
        <button type="submit" aria-label="Envoyer la question"><i class="fas fa-paper-plane" aria-hidden="true"></i></button>
      </form>
    </section>
  </div>

  <script src="assets/shared/ecoagri-api.js"></script>
  <script src="assets/dechets/js/dechets.js"></script>
  <script src="assets/dechets/js/suivi.js"></script>
  <script src="assets/dechets/js/encheres.js"></script>
  <script src="assets/dechets/js/assistant.js"></script>
  <script src="assets/dechets/js/tabs.js"></script>
</body>
</html>
