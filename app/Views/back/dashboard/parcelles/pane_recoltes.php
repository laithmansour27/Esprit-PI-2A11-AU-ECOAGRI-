<!-- ==================== PANE 6 : RÉCOLTES & VENTE ==================== -->
<div id="pane-recoltes" class="farm-tab-pane <?= $activeTab === 'recoltes' ? 'active' : '' ?>">
  <!-- Harvest KPI Ribbon -->
  <div class="plot-kpi-ribbon">
    <div class="plot-kpi-card">
      <div class="kpi-icon">🧺</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Récoltes enregistrées</span>
        <strong class="kpi-value"><?= (int)$harvestStats['total_recoltes'] ?></strong>
        <small class="muted">Chantiers clôturés</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">⚖️</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Production cumulée estimée</span>
        <strong class="kpi-value" style="color: var(--brand);"><?= number_format($harvestStats['total_kg_estime'], 0, ',', ' ') ?> kg</strong>
        <small class="muted">Volume physique récolté</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">💵</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Valeur marchande estimée</span>
        <strong class="kpi-value" style="color: #15803d;"><?= number_format($harvestStats['valeur_estimee_totale'], 2) ?> DT</strong>
        <small class="muted">Potentiel brut de vente</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">📅</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Dernière récolte</span>
        <strong class="kpi-value" style="font-size: 16px;"><?= $harvestStats['derniere_recolte'] ? date('d/m/Y', strtotime($harvestStats['derniere_recolte'])) : 'Aucune' ?></strong>
        <small class="muted">Dernier passage au champ</small>
      </div>
    </div>
  </div>

  <!-- Header Bar -->
  <div class="market-header-bar" style="margin-top: 24px;">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">🧺 Registre des Récoltes & Passerelle Marketplace</h3>
      <span class="muted">Consignez vos rendements réels par parcelle et mettez-les directement en vente auprès des acheteurs vérifiés.</span>
    </div>
    <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
      <button type="button" class="button" data-toggle-target="harvestFormPanel" data-focus-target="harv_parcelle">
        + Déclarer une récolte ↗
      </button>
    <?php endif; ?>
  </div>

  <!-- Harvest Registration Form Panel -->
  <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
    <div id="harvestFormPanel" class="panel product-form-panel hidden" style="margin-top: 16px;">
      <div class="form-header">
        <span class="module-icon">🧺</span>
        <div>
          <h3>Enregistrer un chantier de récolte</h3>
          <p class="muted">Indiquez la parcelle, la culture, le volume récolté et son prix unitaire indicatif.</p>
        </div>
      </div>

      <form method="post" action="<?= e(url('/recoltes/ajouter')) ?>" class="product-publish-form" id="harvestCreateForm">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

        <div class="form-grid-2">
          <div>
            <label for="harv_parcelle">Parcelle d'origine *</label>
            <select id="harv_parcelle" name="id_parcelle" required>
              <option value="" disabled selected>Sélectionnez la parcelle</option>
              <?php foreach ($plots as $p): ?>
                <option value="<?= (int)$p['id_parcelle'] ?>"><?= e($p['nom']) ?> (<?= $p['surface_valeur'] ?> <?= e($p['unite_surface']) ?> · <?= e($p['localisation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="harv_culture">Culture associée (optionnel)</label>
            <select id="harv_culture" name="id_culture">
              <option value="">Culture non répertoriée / Production directe</option>
              <?php foreach ($crops as $c): ?>
                <option value="<?= (int)$c['id_culture'] ?>"><?= e($c['nom_culture']) ?> <?= !empty($c['variete']) ? '('.e($c['variete']).')' : '' ?> — <?= e($c['parcelle_nom'] ?? '') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="harv_date">Date de récolte *</label>
            <input type="date" id="harv_date" name="date_recolte" required value="<?= date('Y-m-d') ?>">
          </div>

          <div>
            <label for="harv_quantite">Quantité récoltée *</label>
            <input type="number" step="0.01" min="0.01" id="harv_quantite" name="quantite" required placeholder="Ex: 1200">
          </div>

          <div>
            <label for="harv_unite">Unité de mesure *</label>
            <select id="harv_unite" name="unite" required>
              <?php foreach ($harvestUnits as $uk => $ul): ?>
                <option value="<?= e($uk) ?>"><?= e($ul) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="harv_qualite">Calibre / Qualité *</label>
            <select id="harv_qualite" name="qualite" required>
              <?php foreach ($harvestQuality as $qk => $qinfo): ?>
                <option value="<?= e($qk) ?>"><?= e(is_array($qinfo) ? ($qinfo['label'] ?? $qk) : $qinfo) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="harv_prix">Prix unitaire indicatif (DT)</label>
            <input type="number" step="0.01" min="0" id="harv_prix" name="prix_unitaire_estime" placeholder="Ex: 2.800">
          </div>

          <div>
            <label for="harv_rendement">Rendement calculé (kg/ha)</label>
            <input type="number" step="0.01" min="0" id="harv_rendement" name="rendement_kg_ha" placeholder="Ex: 4500">
          </div>
        </div>

        <div>
          <label for="harv_notes">Notes de récolte & traçabilité lot</label>
          <textarea id="harv_notes" name="notes" rows="2" placeholder="Ex: Récolte matinale par temps sec, calibre homogène, taux de sucre optimal."></textarea>
        </div>

        <div class="form-actions">
          <button class="button" type="submit">Enregistrer la récolte ↗</button>
          <button class="button secondary" type="button" data-hide-target="harvestFormPanel">Annuler</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <!-- Harvests Grid Container -->
  <?php if (empty($farmHarvests)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">🧺</span>
      <h3>Aucune récolte enregistrée pour le moment</h3>
      <p class="muted">
        Dès que vous terminez la récolte d'une parcelle, enregistrez vos volumes ici pour calculer la rentabilité et mettre vos produits en vente sur la Marketplace en 1 clic.
      </p>
      <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
        <button class="button" type="button" data-show-target="harvestFormPanel" data-focus-target="harv_parcelle">
          + Enregistrer une première récolte ↗
        </button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="plots-grid-container" style="margin-top: 16px;">
      <?php foreach ($farmHarvests as $h): ?>
        <?php
          $hId = (int)$h['id_recolte'];
          $hParcelle = $h['parcelle_nom'] ?? 'Parcelle';
          $hCulture = $h['culture_nom'] ?? ($h['parcelle_culture'] ?? 'Production agricole');
          $hQty = (float)$h['quantite'];
          $hUnit = $h['unite'] ?? 'kg';
          $hDate = date('d/m/Y', strtotime($h['date_recolte']));
          $hQual = $h['qualite'] ?? 'standard';
          $hPrixUnit = (float)($h['prix_unitaire_estime'] ?? 0);
          $hValeur = $hPrixUnit > 0 ? ($hQty * $hPrixUnit) : 0;
          $hRendement = (float)($h['rendement_kg_ha'] ?? 0);
          $isOwner = ($user['nom_role'] === 'administrateur' || (int)($h['id_agriculteur'] ?? 0) === (int)$user['id_user']);

          $harvestJson = htmlspecialchars(json_encode([
            'id' => $hId,
            'culture' => $hCulture,
            'parcelle' => $hParcelle,
            'quantite' => $hQty,
            'unite' => $hUnit,
            'prix' => $hPrixUnit,
            'qualite' => $hQual,
            'notes' => $h['notes'] ?? ''
          ]), ENT_QUOTES, 'UTF-8');
        ?>
        <article class="plot-card">
          <div class="plot-card-body" style="padding: 18px;">
            <div class="plot-meta-row" style="margin-bottom: 10px;">
              <span class="badge-soil-pill <?= $hQual === 'extra' ? 'badge-dispo' : ($hQual === 'transformation' ? 'badge-reserve' : 'badge-loue') ?>">
                <?= $hQual === 'extra' ? '⭐⭐⭐ Extra' : ($hQual === 'transformation' ? '⭐ Transformation' : '⭐⭐ Standard') ?>
              </span>
              <span class="plot-surface-badge" style="font-size: 11px;">
                📍 <?= e($hParcelle) ?>
              </span>
            </div>

            <h3 class="plot-card-title" style="margin-bottom: 6px;">
              <?= e($hCulture) ?>
            </h3>

            <div style="font-size: 20px; font-weight: 800; color: var(--brand); margin-bottom: 12px;">
              <?= number_format($hQty, 2) ?> <?= e($hUnit) ?>
              <?php if ($hValeur > 0): ?>
                <span style="font-size: 13px; font-weight: 600; color: #15803d; margin-left: 6px;">(~<?= number_format($hValeur, 2) ?> DT)</span>
              <?php endif; ?>
            </div>

            <div style="font-size: 12px; line-height: 1.6; color: var(--dark); background: #fbfdfa; border: 1px solid var(--line); border-radius: 8px; padding: 10px; margin-bottom: 14px;">
              <div>📅 <strong>Date de récolte :</strong> <?= e($hDate) ?></div>
              <?php if ($hPrixUnit > 0): ?>
                <div>🏷️ <strong>Prix estimé :</strong> <?= number_format($hPrixUnit, 3) ?> DT / <?= e($hUnit) ?></div>
              <?php endif; ?>
              <?php if ($hRendement > 0): ?>
                <div>📊 <strong>Rendement :</strong> <?= number_format($hRendement, 1) ?> kg/ha</div>
              <?php endif; ?>
              <?php if (!empty($h['notes'])): ?>
                <div style="margin-top: 4px; color: var(--muted); font-style: italic;">📝 <?= e($h['notes']) ?></div>
              <?php endif; ?>
            </div>

            <div class="plot-card-footer crop-card-footer">
              <?php if ($isOwner): ?>
                <button type="button" class="button small flex-1" data-harvest-json="<?= $harvestJson ?>">
                  🛒 Vendre sur la Marketplace ↗
                </button>
                <form method="post" action="<?= e(url('/recoltes/supprimer')) ?>" data-confirm="Confirmez-vous le retrait de cette récolte ?" class="delete-form-inline">
                  <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
                  <input type="hidden" name="id_recolte" value="<?= $hId ?>">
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
