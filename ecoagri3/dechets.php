<?php
require_once __DIR__ . '/config.php';
$user = current_user();
$pageTitle = 'Dechets Agricoles';
$activePage = 'dechets';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dechets Agricoles | ECOAGRI</title>
  <link rel="icon" href="./logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="./style.css">
  <link rel="stylesheet" href="./marketplace-style.css">
  <link rel="stylesheet" href="./marketplace-encheres.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="./index.html" aria-label="ECOAGRI accueil"><img src="./logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="./index.html"><span>Accueil</span></a></li>
        <li><a href="./dashboard.php"><span>Vue D'ensemble</span></a></li>
        <li><a href="./parcelles.php"><span>Parcelles et Cultures</span></a></li>
        <li><a href="./irrigation.php"><span>Irrigation</span></a></li>
        <li><a href="./marketplace.php"><span>Marketplace</span></a></li>
        <li><a class="active" aria-current="page" href="./dechets.php"><span>Dechets Agricoles</span></a></li>
        <li><a href="./conseils.php"><span>Conseils et Alertes</span></a></li>
        <li><a href="./users.php"><span>utilisateurs</span></a></li>
        <li><a href="./equipements.php"><span>Equipements</span></a></li>
        <li><a href="./profile.php"><span>Profil</span></a></li>
        <li><a href="./index.html" class="logout"><span>Se deconnecter</span></a></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Déchets agricoles &amp; enchères</span>
      <a class="profile" href="./profile.php"><div><strong><?= $user ? h($user['nom']) : 'Utilisateur' ?></strong><small><?= $user ? h(ucfirst($user['role'])) : 'Agriculteur' ?></small></div><span class="avatar"><?= $user ? h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) : 'U' ?></span></a>
    </header>
    <nav class="mp-top-tabs" aria-label="Déchets agricoles">
      <a class="mp-top-tab active" aria-current="page" href="./dechets.php#wasteForm">Gestion déchets</a>
      <a class="mp-top-tab" href="./dechets.php#auctionList">Enchères</a>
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
                  <option value="Huiles / lubrifiants">Huiles / lubrifiants</option>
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
                <label for="date"><i class="fas fa-calendar-alt"></i> Date d'enregistrement</label>
                <input type="date" id="date" required>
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
        <p class="assistant-message is-assistant">Bonjour ! Je peux vous guider pour ajouter un déchet agricole, créer une enchère ou faire une offre.</p>
      </div>
      <div class="assistant-actions" id="assistantActions" aria-label="Aide rapide">
        <button type="button" data-prompt="Comment ajouter un nouveau déchet agricole ?">Ajouter un déchet</button>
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

  <script src="./ecoagri-api.js"></script>
  <script src="./marketplace-script.js"></script>
  <script src="./marketplace-encheres.js"></script>
  <script src="./marketplace-assistant.js"></script>
  <script src="./dechets-tabs.js"></script>
</body>
</html>
