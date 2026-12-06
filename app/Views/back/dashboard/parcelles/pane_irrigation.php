<!-- ==================== PANE 5 : IRRIGATION & EAU ==================== -->
<div id="pane-irrigation" class="farm-tab-pane <?= $activeTab === 'irrigation' ? 'active' : '' ?>">
  <!-- Irrigation KPI Ribbon -->
  <div class="plot-kpi-ribbon">
    <div class="plot-kpi-card">
      <div class="kpi-icon">💧</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Volume total consommé</span>
        <strong class="kpi-value" style="color: #0284c7;"><?= number_format($irrigationStats['volume_total_m3'], 1) ?> m³</strong>
        <small class="muted">Eau d'irrigation cumulée</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">🔄</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Interventions d'arrosage</span>
        <strong class="kpi-value"><?= (int)$irrigationStats['total_interventions'] ?></strong>
        <small class="muted">Tours d'eau enregistrés</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">📍</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Parcelles irriguées</span>
        <strong class="kpi-value"><?= (int)$irrigationStats['parcelles_irriguees'] ?></strong>
        <small class="muted">Bénéficiant d'un suivi hydrique</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">🌿</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Méthode éco-efficiente</span>
        <strong class="kpi-value" style="color: var(--brand);">Goutte-à-goutte</strong>
        <small class="muted">Économie d'eau jusqu'à 95%</small>
      </div>
    </div>
  </div>

  <!-- Header Bar -->
  <div class="market-header-bar" style="margin-top: 24px;">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">💧 Suivi des Ressources en Eau & Irrigations</h3>
      <span class="muted">Consignez chaque apport hydrique pour optimiser vos rendements tout en préservant la nappe phréatique.</span>
    </div>
    <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
      <button type="button" class="button" data-toggle-target="irrigationFormPanel" data-focus-target="irrig_parcelle">
        + Enregistrer un arrosage ↗
      </button>
    <?php endif; ?>
  </div>

  <!-- Irrigation Form Panel -->
  <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
    <div id="irrigationFormPanel" class="panel product-form-panel hidden" style="margin-top: 16px;">
      <div class="form-header">
        <span class="module-icon">💧</span>
        <div>
          <h3>Consigner un tour d'eau</h3>
          <p class="muted">Indiquez la parcelle, la méthode utilisée, le volume apporté et la durée.</p>
        </div>
      </div>

      <form method="post" action="<?= e(url('/irrigations/ajouter')) ?>" class="product-publish-form" id="irrigationCreateForm">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

        <div class="form-grid-2">
          <div>
            <label for="irrig_parcelle">Parcelle irriguée *</label>
            <select id="irrig_parcelle" name="id_parcelle" required>
              <option value="" disabled selected>Sélectionnez la parcelle</option>
              <?php foreach ($plots as $p): ?>
                <option value="<?= (int)$p['id_parcelle'] ?>"><?= e($p['nom']) ?> (<?= $p['surface_valeur'] ?> <?= e($p['unite_surface']) ?> · <?= e($p['localisation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="irrig_date">Date de l'intervention *</label>
            <input type="date" id="irrig_date" name="date_irrigation" required value="<?= date('Y-m-d') ?>">
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="irrig_methode">Méthode d'irrigation *</label>
            <select id="irrig_methode" name="methode" required>
              <?php foreach ($irrigationMethods as $k => $m): ?>
                <option value="<?= e($k) ?>"><?= $m['icon'] ?> <?= e($m['label']) ?> (<?= e($m['efficiency']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="irrig_volume">Volume d'eau apporté (m³) *</label>
            <input type="number" step="0.1" min="0.1" id="irrig_volume" name="volume_eau_m3" required placeholder="Ex: 45.5">
          </div>

          <div>
            <label for="irrig_duree">Durée d'arrosage (minutes)</label>
            <input type="number" min="1" id="irrig_duree" name="duree_minutes" placeholder="Ex: 120">
          </div>
        </div>

        <div class="form-grid-2">
          <div>
            <label for="irrig_cout">Coût énergétique / pompage estimé (DT)</label>
            <input type="number" step="0.01" min="0" id="irrig_cout" name="cout_estime_dt" placeholder="Ex: 24.500">
          </div>

          <div>
            <label for="irrig_notes">Observations & hygrométrie</label>
            <input id="irrig_notes" name="notes" placeholder="Ex: Arrosage nocturne suite à forte chaleur, sol bien drainé">
          </div>
        </div>

        <div class="form-actions">
          <button class="button" type="submit">Enregistrer le tour d'eau ↗</button>
          <button class="button secondary" type="button" data-hide-target="irrigationFormPanel">Annuler</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <!-- Irrigation History Table -->
  <?php if (empty($farmIrrigations)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">💧</span>
      <h3>Aucun arrosage consigné pour le moment</h3>
      <p class="muted">
        Enregistrez les tours d'eau de vos parcelles pour mesurer précisément votre consommation en m³ et anticiper les stress hydriques.
      </p>
      <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
        <button class="button" type="button" data-show-target="irrigationFormPanel" data-focus-target="irrig_parcelle">
          + Enregistrer un premier tour d'eau ↗
        </button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="panel data-panel" style="margin-top: 16px; padding: 0; overflow: hidden;">
      <div class="table-container" style="overflow-x: auto;">
        <table class="data-table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr>
              <th style="padding: 14px 18px; text-align: left;">Date</th>
              <th style="padding: 14px 18px; text-align: left;">Parcelle</th>
              <th style="padding: 14px 18px; text-align: left;">Méthode</th>
              <th style="padding: 14px 18px; text-align: right;">Volume (m³)</th>
              <th style="padding: 14px 18px; text-align: right;">Durée</th>
              <th style="padding: 14px 18px; text-align: right;">Coût (DT)</th>
              <th style="padding: 14px 18px; text-align: left;">Observations</th>
              <th style="padding: 14px 18px; text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($farmIrrigations as $irrig): ?>
              <?php
                $irrigId = (int)$irrig['id_irrigation'];
                $methKey = $irrig['methode'] ?? 'goutte_a_goutte';
                $methInfo = $irrigationMethods[$methKey] ?? ['icon' => '💧', 'label' => ucfirst($methKey), 'badge' => 'badge-dispo'];
                $isOwner = ($user['nom_role'] === 'administrateur' || (int)($irrig['id_agriculteur'] ?? 0) === (int)$user['id_user']);
              ?>
              <tr>
                <td style="padding: 14px 18px; font-weight: 600; white-space: nowrap;">
                  <?= date('d/m/Y', strtotime($irrig['date_irrigation'])) ?>
                </td>
                <td style="padding: 14px 18px;">
                  <strong><?= e($irrig['parcelle_nom'] ?? 'Parcelle inconnue') ?></strong>
                </td>
                <td style="padding: 14px 18px;">
                  <span class="badge-soil-pill <?= e($methInfo['badge'] ?? 'badge-dispo') ?>">
                    <?= $methInfo['icon'] ?> <?= e($methInfo['label']) ?>
                  </span>
                </td>
                <td style="padding: 14px 18px; text-align: right; font-weight: 700; color: #0284c7;">
                  <?= number_format((float)$irrig['volume_eau_m3'], 1) ?> m³
                </td>
                <td style="padding: 14px 18px; text-align: right; color: var(--muted);">
                  <?= !empty($irrig['duree_minutes']) ? ((int)$irrig['duree_minutes'] . ' min') : '—' ?>
                </td>
                <td style="padding: 14px 18px; text-align: right; font-weight: 600;">
                  <?= !empty($irrig['cout_estime_dt']) ? number_format((float)$irrig['cout_estime_dt'], 2) . ' DT' : '—' ?>
                </td>
                <td style="padding: 14px 18px; font-size: 13px; color: var(--muted); max-width: 250px;">
                  <?= !empty($irrig['notes']) ? e($irrig['notes']) : '<span style="opacity:0.5;">—</span>' ?>
                </td>
                <td style="padding: 14px 18px; text-align: right; white-space: nowrap;">
                  <?php if ($isOwner): ?>
                    <form method="post" action="<?= e(url('/irrigations/supprimer')) ?>" data-confirm="Confirmez-vous la suppression de cette fiche d'arrosage ?" class="delete-form-inline">
                      <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
                      <input type="hidden" name="id_irrigation" value="<?= $irrigId ?>">
                      <button type="submit" class="button small danger" title="Supprimer" aria-label="Supprimer">🗑️</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
