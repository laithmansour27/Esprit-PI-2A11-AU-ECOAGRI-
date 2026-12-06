<!-- ==================== PANE 2 : CULTURES ==================== -->
<div id="pane-cultures" class="farm-tab-pane <?= $activeTab === 'cultures' ? 'active' : '' ?>">
  <!-- Crop KPI Ribbon -->
  <div class="plot-kpi-ribbon">
    <div class="plot-kpi-card">
      <div class="kpi-icon">🌾</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Cultures totales</span>
        <strong class="kpi-value"><?= $cropStats['total_cultures'] ?></strong>
        <small class="muted">Sur toutes vos terres</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">🌱</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">En végétation</span>
        <strong class="kpi-value" style="color: var(--brand);"><?= $cropStats['en_cours'] ?></strong>
        <small class="muted">Cultures actives</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">📋</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Planifiées</span>
        <strong class="kpi-value"><?= $cropStats['planifiees'] ?></strong>
        <small class="muted">Prochains semis</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">🧺</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Récoltes imminentes</span>
        <strong class="kpi-value" style="color: #c2410c;"><?= $cropStats['recoltes_prevues'] ?></strong>
        <small class="muted">Sous 14 jours</small>
      </div>
    </div>
  </div>

  <!-- Header & Action Bar -->
  <div class="market-header-bar" style="margin-top: 24px;">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">🌾 Suivi des Cultures & Assolements</h3>
      <span class="muted">Associez plusieurs cultures à une même parcelle et suivez leurs cycles végétatifs.</span>
    </div>
    <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
      <button type="button" class="button" data-toggle-target="cropFormPanel" data-focus-target="crop_nom">
        + Ajouter une culture ↗
      </button>
    <?php endif; ?>
  </div>

  <!-- Crop Registration Form Panel -->
  <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
    <div id="cropFormPanel" class="panel product-form-panel hidden toolbar-spaced">
      <div class="form-header">
        <span class="module-icon">🌱</span>
        <div>
          <h3>Planifier une nouvelle culture</h3>
          <p class="muted">Rattachez cette culture à l'une de vos parcelles et fixez les dates de semis et de récolte.</p>
        </div>
      </div>

      <form method="post" action="<?= e(url('/cultures/ajouter')) ?>" class="product-publish-form" id="cropCreateForm" data-validate-crop-dates>
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

        <div class="form-grid-2">
          <div>
            <label for="crop_nom">Nom de la culture *</label>
            <input id="crop_nom" name="nom_culture" required placeholder="Ex: Tomate Chétoui, Blé dur, Orge, Fèves" minlength="2" maxlength="100">
          </div>

          <div>
            <label for="crop_parcelle">Parcelle de rattachement *</label>
            <select id="crop_parcelle" name="id_parcelle" required>
              <option value="" disabled selected>Sélectionnez la parcelle exploitée</option>
              <?php foreach ($plots as $p): ?>
                <option value="<?= (int)$p['id_parcelle'] ?>"><?= e($p['nom']) ?> (<?= $p['surface_valeur'] ?> <?= e($p['unite_surface']) ?> · <?= e($p['localisation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="crop_variete">Variété agricole (optionnel)</label>
            <input id="crop_variete" name="variete" placeholder="Ex: Chétoui, Karim, Rihane, Rio Grande">
          </div>

          <div>
            <label for="crop_superficie">Superficie occupée (ha)</label>
            <input type="number" step="0.01" min="0" id="crop_superficie" name="superficie_occupee_ha" placeholder="Ex: 2.5">
          </div>

          <div>
            <label for="crop_statut">Statut du cycle *</label>
            <select id="crop_statut" name="statut" required>
              <?php foreach ($cropStatuses as $k => $st): ?>
                <option value="<?= e($k) ?>" <?= $k === 'En cours' ? 'selected' : '' ?>><?= $st['icon'] ?> <?= e($st['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-2">
          <div>
            <label for="crop_date_semis">Date de semis / plantation</label>
            <input type="date" id="crop_date_semis" name="date_semis" value="<?= date('Y-m-d') ?>">
          </div>

          <div>
            <label for="crop_date_recolte">Date de récolte prévue</label>
            <input type="date" id="crop_date_recolte" name="date_recolte_prevue" value="<?= date('Y-m-d', strtotime('+90 days')) ?>">
          </div>
        </div>

        <div class="form-actions">
          <button class="button" type="submit">Enregistrer la culture ↗</button>
          <button class="button secondary" type="button" data-hide-target="cropFormPanel">Annuler</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <!-- Status Filter Toolbar -->
  <div class="market-toolbar toolbar-spaced">
    <div class="filter-pills-row">
      <button type="button" class="soil-pill active" data-crop-status-filter="all">Toutes (<?= count($crops) ?>)</button>
      <button type="button" class="soil-pill" data-crop-status-filter="en cours">🌱 En cours (<?= $cropStats['en_cours'] ?>)</button>
      <button type="button" class="soil-pill" data-crop-status-filter="planifiée">📋 Planifiées (<?= $cropStats['planifiees'] ?>)</button>
      <button type="button" class="soil-pill" data-crop-status-filter="récoltée">🧺 Récoltées (<?= $cropStats['recoltees'] ?>)</button>
    </div>
  </div>

  <!-- Crops Grid Container -->
  <?php if (empty($crops)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">🌾</span>
      <h3>Aucune culture enregistrée pour le moment</h3>
      <p class="muted">
        Rattachez vos premières cultures à vos parcelles pour anticiper les dates de récolte et suivre vos rendements.
      </p>
      <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
        <button class="button" type="button" data-show-target="cropFormPanel" data-focus-target="crop_nom">
          + Ajouter une première culture ↗
        </button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="plots-grid-container" id="cropsGrid" style="margin-top: 16px;">
      <?php foreach ($crops as $c): ?>
        <?php
          $cId = (int)$c['id_culture'];
          $cNom = $c['nom_culture'];
          $cVar = $c['variete'] ?? '';
          $cStat = $c['statut'] ?? 'En cours';
          $cStatInfo = $cropStatuses[$cStat] ?? ['icon' => '🌱', 'badge' => 'badge-dispo', 'label' => $cStat];
          $cParcelle = $c['parcelle_nom'] ?? 'Parcelle';
          $cSemis = $c['date_semis'] ? date('d/m/Y', strtotime($c['date_semis'])) : 'Non renseignée';
          $cRecolte = $c['date_recolte_prevue'] ? date('d/m/Y', strtotime($c['date_recolte_prevue'])) : 'Non renseignée';
          $cSup = (float)($c['superficie_occupee_ha'] ?? 0);
          $isOwner = ($user['nom_role'] === 'administrateur' || (int)($c['id_agriculteur'] ?? 0) === (int)$user['id_user']);

          $cropJson = htmlspecialchars(json_encode([
            'id' => $cId,
            'nom' => $cNom,
            'variete' => $cVar,
            'id_parcelle' => (int)$c['id_parcelle'],
            'parcelle_nom' => $cParcelle,
            'date_semis' => $c['date_semis'] ?? '',
            'date_recolte_prevue' => $c['date_recolte_prevue'] ?? '',
            'statut' => $cStat,
            'superficie' => $cSup
          ]), ENT_QUOTES, 'UTF-8');
        ?>
        <article class="plot-card crop-card" data-crop-status="<?= e(strtolower($cStat)) ?>">
          <div class="plot-card-body" style="padding: 18px;">
            <div class="plot-meta-row" style="margin-bottom: 10px;">
              <span class="badge-soil-pill <?= e($cStatInfo['badge']) ?>">
                <?= $cStatInfo['icon'] ?> <?= e($cStat) ?>
              </span>
              <span class="plot-surface-badge" style="font-size: 11px;">
                📍 <?= e($cParcelle) ?>
              </span>
            </div>

            <h3 class="plot-card-title" style="margin-bottom: 4px;">
              <?= e($cNom) ?>
            </h3>
            <?php if (!empty($cVar)): ?>
              <small class="muted" style="display: block; margin-bottom: 12px;">Variété : <strong><?= e($cVar) ?></strong></small>
            <?php endif; ?>

            <div style="font-size: 12px; line-height: 1.6; color: var(--dark); background: #fbfdfa; border: 1px solid var(--line); border-radius: 8px; padding: 10px; margin-bottom: 14px;">
              <div>📅 <strong>Semis :</strong> <?= e($cSemis) ?></div>
              <div>🧺 <strong>Récolte prévue :</strong> <?= e($cRecolte) ?></div>
              <?php if ($cSup > 0): ?>
                <div>📐 <strong>Superficie :</strong> <?= number_format($cSup, 2) ?> ha</div>
              <?php endif; ?>
            </div>

            <div class="plot-card-footer crop-card-footer">
              <?php if ($isOwner): ?>
                <button type="button" class="button small light flex-1" data-crop-json="<?= $cropJson ?>">
                  ✏️ Modifier
                </button>
                <form method="post" action="<?= e(url('/cultures/supprimer')) ?>" data-confirm="Confirmez-vous le retrait de cette culture ?" class="delete-form-inline">
                  <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
                  <input type="hidden" name="id_culture" value="<?= $cId ?>">
                  <button type="submit" class="button small danger" title="Supprimer" aria-label="Supprimer">🗑️</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
