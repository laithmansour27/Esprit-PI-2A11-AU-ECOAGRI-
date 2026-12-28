<div class="dechets-module">
  <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
  <div class="page-wrap">
    <nav class="mp-top-tabs subnav" aria-label="Navigation déchets">
      <a class="mp-top-tab subnav-btn active" aria-current="page" href="#sec-gestion">Gestion déchets</a>
      <a class="mp-top-tab subnav-btn" href="#wasteTracking">Suivi &amp; valorisation</a>
      <a class="mp-top-tab subnav-btn" href="#sec-encheres">Enchères</a>
    </nav>

    <section class="main-card" id="sec-gestion">
      <div class="card-title-row">
        <span class="leaf-badge" aria-hidden="true">🌱</span>
        <h1>Gestion des déchets agricoles</h1>
      </div>
      <div class="info-banner">
        <div class="info-banner-left">
          <span aria-hidden="true">♻️</span>
          <span>Enregistrez, triez, recyclez et valorisez vos déchets agricoles. Tous les agriculteurs peuvent consulter la liste ; seul le propriétaire ou un administrateur peut modifier ou supprimer un déchet.</span>
        </div>
        <a class="btn-pill-dark" href="#sec-encheres"><i class="fas fa-gavel" aria-hidden="true"></i> Voir les enchères</a>
      </div>

        <div class="inner-box">
          <h3><span class="plus-circle" aria-hidden="true">+</span> Nouveau déchet agricole</h3>
          <form id="wasteForm">
            <div class="form-inline-4 waste-form-grid">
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
                    <input type="text" id="customTypeInput" maxlength="60" placeholder="ex: Filets agricoles">
                  </div>
                </div>
              </div>
              <div class="field" id="wasteOwnerField" hidden>
                <label for="wasteFarmerId"><i class="fas fa-user"></i> Agriculteur responsable</label>
                <select id="wasteFarmerId">
                  <option value="">— Sélectionner un agriculteur —</option>
                </select>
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
                <button type="submit" class="btn-green" id="submitBtn"><i class="fas fa-save"></i> Enregistrer</button>
              </div>
            </div>
            <details class="accordion status-definitions">
              <summary class="accordion-btn"><span class="tri">▶</span> Que signifie chaque statut ?</summary>
              <div class="accordion-content">
                <strong>En attente :</strong> le déchet est enregistré, mais n’a pas encore été pris en charge.<br>
                <strong>Tri :</strong> le déchet est séparé et classé selon sa nature et son mode de traitement.<br>
                <strong>Recyclage :</strong> le déchet est destiné à une filière qui le transforme en matière réutilisable.<br>
                <strong>Valorisation :</strong> le déchet est réutilisé ou transformé en ressource utile.
              </div>
            </details>
          </form>
        </div>

        <div class="stats-row" id="statsContainer">
          <div class="stat-box"><strong id="totalCount">0</strong><span>Total</span></div>
          <div class="stat-box"><strong id="totalWeight">0</strong><span>kg collectés</span></div>
          <div class="stat-box"><strong id="triCount">0</strong><span>Tri</span></div>
          <div class="stat-box"><strong id="recyclageCount">0</strong><span>Recyclage</span></div>
          <div class="stat-box"><strong id="valorisationCount">0</strong><span>Valorisation</span></div>
        </div>

        <div id="wasteTable" class="waste-list">
          <div class="green-table-head waste-cols">
            <span>Type</span>
            <span>Agriculteur</span>
            <span>Quantité</span>
            <span>Date</span>
            <span>Statut</span>
            <span>Actions</span>
          </div>
          <div id="emptyState" class="dashed-empty" style="display: none;">
            <span aria-hidden="true">🌿</span>
            <em>Aucun déchet enregistré. Ajoutez votre premier déchet agricole.</em>
          </div>
          <div id="tableBody"></div>
        </div>
    </section>

        <section class="planning-section" id="wasteTracking" aria-labelledby="wasteTrackingTitle">
          <p class="planning-eyebrow">TRAÇABILITÉ ET VALORISATION</p>
          <h2 id="wasteTrackingTitle"><i class="fas fa-route" aria-hidden="true"></i> Planifier le traitement des déchets</h2>
          <p class="planning-sub">Associez une filière et une entreprise à chaque déchet. L’échéance est définie automatiquement.</p>

          <div class="planning-grid">
            <form class="form-panel plan-form-stack" id="wastePlanForm">
              <h3 class="form-title"><i class="fas fa-clipboard-check" aria-hidden="true"></i> Nouveau plan de traitement</h3>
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
              <div class="plan-form-2">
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
                  <small class="field-hint" id="planCollectedAtHelp">Saisis la date ici ; elle est obligatoire si le statut est « Terminé ».</small>
                </div>
              </div>
              <div class="plan-form-2">
                <div class="field">
                  <label for="planLocation">Lieu de stockage</label>
                  <input type="text" id="planLocation" maxlength="255" placeholder="Ex. zone de stockage nord">
                </div>
                <div class="field">
                  <label for="planCompany">Entreprise de collecte / traitement</label>
                  <select id="planCompany" required>
                    <option value="">— Sélectionner une entreprise —</option>
                  </select>
                  <small class="field-hint" id="planCompanyContact" hidden></small>
                </div>
              </div>
              <p class="hazardous-waste-warning" id="hazardousWasteWarning" role="alert" hidden>
                <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                Déchet potentiellement dangereux : choisissez une entreprise de « Collecte spécialisée ».
              </p>
              <p class="waste-tracking-notice" id="wasteTrackingNotice" role="status" hidden></p>
              <button type="submit" class="btn-green" id="saveWastePlan">
                <i class="fas fa-save" aria-hidden="true"></i> Enregistrer le plan
              </button>
            </form>

            <section class="tracking-box" aria-label="Statistiques des traitements">
              <h4>Suivi des traitements</h4>
              <div class="track-row"><span>Plans enregistrés</span><strong id="planTotal">0</strong></div>
              <div class="track-row"><span>Planifiés</span><strong id="planPlanned">0</strong></div>
              <div class="track-row"><span>En cours</span><strong id="planInProgress">0</strong></div>
              <div class="track-row"><span>Terminés</span><strong id="planCompleted">0</strong></div>
              <div class="track-highlight"><span>Quantité valorisée</span><span><strong id="planValorizedKg">0</strong> kg</span></div>
            </section>
          </div>

          <details class="rep-accordion">
              <summary class="rep-btn"><span class="tri">▶</span><i class="fas fa-building" aria-hidden="true"></i> Ajouter une entreprise au répertoire</summary>
              <div class="rep-body">
                <form id="wasteCompanyForm" class="form-inline-3">
                  <div class="field">
                    <label for="companyName">Nom de l’entreprise</label>
                    <input type="text" id="companyName" maxlength="150" required>
                  </div>
                  <div class="field">
                    <label for="companyRegion">Zone d’intervention</label>
                    <input type="text" id="companyRegion" maxlength="150" placeholder="Ville, région ou gouvernorat">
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
                <div class="field">
                  <label for="companyPhone">Téléphone</label>
                  <input type="tel" id="companyPhone" maxlength="30">
                </div>
                <div class="field">
                  <label for="companyEmail">E-mail</label>
                  <input type="email" id="companyEmail" maxlength="150">
                </div>
                <div class="field">
                  <label for="companyAddress">Adresse</label>
                  <input type="text" id="companyAddress" maxlength="255">
                </div>
                <p class="waste-tracking-notice" id="wasteCompanyNotice" role="status" hidden></p>
                <button type="submit" class="btn-green"><i class="fas fa-plus" aria-hidden="true"></i> Enregistrer l’entreprise</button>
                </form>
              </div>
          </details>

          <div class="plan-table-card">
            <div class="green-table-head plan-cols">
              <span>Déchet</span>
              <span>Filière</span>
              <span>Échéance</span>
              <span>Stockage / entreprise</span>
              <span>Responsable</span>
              <span>Statut et collecte</span>
            </div>
            <div id="emptyWastePlans" class="dashed-empty" style="display:none;">
              <span aria-hidden="true">♻️</span>
              <em>Aucun plan de traitement. Choisissez un déchet ci-dessus pour commencer son suivi.</em>
            </div>
            <div id="wastePlanTableBody"></div>
          </div>
        </section>

        <section class="main-card auction-section" id="sec-encheres">
          <div class="auction-header">
            <h2><i class="fas fa-gavel" aria-hidden="true"></i> Enchères de déchets agricoles</h2>
            <span class="auction-sub">Suivi des actions de tri, recyclage et valorisation</span>
          </div>
          <div class="info-banner">
            <div class="info-banner-left">
              <span aria-hidden="true">🕒</span>
              <span>Chaque enchère dure <strong>1 heure</strong> — le plus offrant remporte le lot !</span>
            </div>
            <a href="#sec-gestion" class="btn-pill-dark"><i class="fas fa-arrow-left" aria-hidden="true"></i> Gestion des déchets</a>
          </div>

          <div class="inner-box">
            <h3><span class="plus-circle" aria-hidden="true">+</span> Mettre un déchet aux enchères</h3>
            <form id="auctionForm">
                  <div class="form-inline-3">
              <div class="field">
                <label for="aWasteId"><i class="fas fa-tractor"></i> Déchet enregistré</label>
                <select id="aWasteId" required>
                  <option value="">— Sélectionner un déchet —</option>
                </select>
              </div>
              <div class="field">
                <label for="aPrixDepart"><i class="fas fa-coins"></i> Prix de départ (DT)</label>
                <input type="number" id="aPrixDepart" min="1" step="1" placeholder="ex: 50" required>
              </div>
                <div class="field">
                  <button type="submit" class="btn-green"><i class="fas fa-gavel" aria-hidden="true"></i> Lancer l’enchère</button>
                </div>
              </div>
            </form>
          </div>

        <div class="auction-header">
          <h2><i class="fas fa-list" aria-hidden="true"></i> Enchères en cours et terminées</h2>
          <span id="activeCount" class="pill-gold">0 active(s)</span>
        </div>
        <div id="auctionList" class="auction-grid auction-cards"></div>
        <div id="emptyAuctions" class="dashed-empty" style="display:none;">
          <span aria-hidden="true">🔨</span>
          <em>Aucune enchère pour le moment. Lancez la première !</em>
        </div>
        </section>
  </div>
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

<script>window.DECHETS_CONFIG = <?= json_encode(["apiUrl" => url("/espace/dechets/api"), "csrfToken" => $csrfToken, "userId" => (int) ($user["id_user"] ?? 0), "userName" => (string) ($user["nom"] ?? ""), "isAdmin" => ($user["nom_role"] ?? "") === "administrateur"], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
