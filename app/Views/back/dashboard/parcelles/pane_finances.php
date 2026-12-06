<!-- ==================== PANE 7 : DÉPENSES & RENTABILITÉ ==================== -->
<div id="pane-finances" class="farm-tab-pane <?= $activeTab === 'finances' ? 'active' : '' ?>">
  <!-- Financial KPI Ribbon -->
  <div class="plot-kpi-ribbon">
    <div class="plot-kpi-card">
      <div class="kpi-icon">💸</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Charges totales engagées</span>
        <strong class="kpi-value" style="color: #b91c1c;"><?= number_format($financialSummary['total_depenses'], 2) ?> DT</strong>
        <small class="muted">Intrants, eau, matériel, main-d'œuvre</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">🌾</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Recettes récoltes estimées</span>
        <strong class="kpi-value" style="color: #15803d;"><?= number_format($financialSummary['recettes_estimees'], 2) ?> DT</strong>
        <small class="muted">Valeur marchande brute récoltée</small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">📈</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Marge brute estimée</span>
        <strong class="kpi-value" style="color: <?= $financialSummary['rentable'] ? '#15803d' : '#b91c1c' ?>;">
          <?= ($financialSummary['marge_nette'] >= 0 ? '+' : '') . number_format($financialSummary['marge_nette'], 2) ?> DT
        </strong>
        <small class="muted"><?= $financialSummary['rentable'] ? 'Solde net excédentaire' : 'Solde d\'investissement à amortir' ?></small>
      </div>
    </div>

    <div class="plot-kpi-card">
      <div class="kpi-icon">🏷️</div>
      <div class="plot-kpi-content">
        <span class="kpi-label">Statut économique</span>
        <strong class="kpi-value" style="font-size: 15px; color: <?= $financialSummary['rentable'] ? 'var(--brand)' : '#c2410c' ?>;">
          <?= $financialSummary['rentable'] ? 'Bilan Bénéficiaire ✅' : 'En phase d\'investissement ⏳' ?>
        </strong>
        <small class="muted"><?= count($farmExpenses) ?> charge(s) enregistrée(s)</small>
      </div>
    </div>
  </div>

  <!-- Header Bar -->
  <div class="market-header-bar" style="margin-top: 24px;">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">💰 Comptabilité Agricole & Suivi des Dépenses</h3>
      <span class="muted">Pilotez vos postes de coûts (semences, engrais, phytosanitaire, carburant, main-d'œuvre) pour maximiser votre marge nette.</span>
    </div>
    <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
      <button type="button" class="button" data-toggle-target="expenseFormPanel" data-focus-target="exp_description">
        + Saisir une charge ↗
      </button>
    <?php endif; ?>
  </div>

  <!-- Expense Registration Form Panel -->
  <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
    <div id="expenseFormPanel" class="panel product-form-panel hidden" style="margin-top: 16px;">
      <div class="form-header">
        <span class="module-icon">💵</span>
        <div>
          <h3>Enregistrer une charge d'exploitation</h3>
          <p class="muted">Rattachez cette facture à une parcelle spécifique ou à l'ensemble de l'exploitation.</p>
        </div>
      </div>

      <form method="post" action="<?= e(url('/depenses/ajouter')) ?>" class="product-publish-form" id="expenseCreateForm">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

        <div class="form-grid-2">
          <div>
            <label for="exp_description">Intitulé de la dépense *</label>
            <input id="exp_description" name="description" required placeholder="Ex: Achat semences blé dur Karim, Sacs d'engrais NPK 15-15-15, Main-d'œuvre récolte" minlength="3" maxlength="150">
          </div>

          <div>
            <label for="exp_categorie">Poste de coût *</label>
            <select id="exp_categorie" name="categorie" required>
              <?php foreach ($expenseCategories as $ck => $cinfo): ?>
                <option value="<?= e($ck) ?>"><?= $cinfo['icon'] ?> <?= e($cinfo['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="exp_montant">Montant engagé (DT) *</label>
            <input type="number" step="0.01" min="0.01" id="exp_montant" name="montant_dt" required placeholder="Ex: 350.000">
          </div>

          <div>
            <label for="exp_date">Date de paiement / facture *</label>
            <input type="date" id="exp_date" name="date_depense" required value="<?= date('Y-m-d') ?>">
          </div>

          <div>
            <label for="exp_parcelle">Parcelle concernée</label>
            <select id="exp_parcelle" name="id_parcelle">
              <option value="">Frais généraux d'exploitation</option>
              <?php foreach ($plots as $p): ?>
                <option value="<?= (int)$p['id_parcelle'] ?>"><?= e($p['nom']) ?> (<?= e($p['localisation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-2">
          <div>
            <label for="exp_fournisseur">Fournisseur / Prestataire (optionnel)</label>
            <input id="exp_fournisseur" name="fournisseur" placeholder="Ex: Coopérative Blé du Nord, Société Arrosage Pro">
          </div>

          <div>
            <label for="exp_notes">Notes & justificatif</label>
            <input id="exp_notes" name="notes" placeholder="Ex: Facture N° 2026/048, paiement au comptant">
          </div>
        </div>

        <div class="form-actions">
          <button class="button" type="submit">Enregistrer la dépense ↗</button>
          <button class="button secondary" type="button" data-hide-target="expenseFormPanel">Annuler</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <!-- Category Breakdown Ribbon -->
  <?php if (!empty($financialSummary['par_categorie'])): ?>
    <div style="margin-top: 20px;">
      <h4 style="font-size: 14px; font-weight: 700; color: var(--dark); margin-bottom: 10px;">Répartition des charges par poste :</h4>
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <?php foreach ($financialSummary['par_categorie'] as $ckey => $cTotal): ?>
          <?php if ($cTotal > 0): ?>
            <?php $info = $expenseCategories[$ckey] ?? ['icon' => '📦', 'label' => ucfirst($ckey)]; ?>
            <div style="background: #fff; border: 1px solid var(--line); border-radius: 8px; padding: 8px 14px; display: flex; align-items: center; gap: 8px; font-size: 13px;">
              <span><?= $info['icon'] ?></span>
              <span style="font-weight: 600; color: var(--dark);"><?= e($info['label']) ?>:</span>
              <strong style="color: #b91c1c;"><?= number_format($cTotal, 2) ?> DT</strong>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Expenses Table Container -->
  <?php if (empty($farmExpenses)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">💰</span>
      <h3>Aucune charge enregistrée pour le moment</h3>
      <p class="muted">
        Gardez un contrôle rigoureux de vos coûts de production : semences, fertilisants, carburant, eau et main-d'œuvre.
      </p>
      <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
        <button class="button" type="button" data-show-target="expenseFormPanel" data-focus-target="exp_description">
          + Enregistrer une première dépense ↗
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
              <th style="padding: 14px 18px; text-align: left;">Intitulé</th>
              <th style="padding: 14px 18px; text-align: left;">Poste de coût</th>
              <th style="padding: 14px 18px; text-align: left;">Parcelle</th>
              <th style="padding: 14px 18px; text-align: right;">Montant (DT)</th>
              <th style="padding: 14px 18px; text-align: left;">Fournisseur</th>
              <th style="padding: 14px 18px; text-align: right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($farmExpenses as $exp): ?>
              <?php
                $expId = (int)$exp['id_depense'];
                $catKey = $exp['categorie'] ?? 'autre';
                $catInfo = $expenseCategories[$catKey] ?? ['icon' => '📦', 'label' => ucfirst($catKey), 'color' => '#64748b'];
                $isOwner = ($user['nom_role'] === 'administrateur' || (int)($exp['id_agriculteur'] ?? 0) === (int)$user['id_user']);
              ?>
              <tr>
                <td style="padding: 14px 18px; font-weight: 600; white-space: nowrap;">
                  <?= date('d/m/Y', strtotime($exp['date_depense'])) ?>
                </td>
                <td style="padding: 14px 18px; font-weight: 600; color: var(--dark);">
                  <?= e($exp['description']) ?>
                </td>
                <td style="padding: 14px 18px;">
                  <span class="badge-soil-pill" style="background: #f1f5f9; color: <?= e($catInfo['color'] ?? '#334155') ?>; border: 1px solid #cbd5e1;">
                    <?= $catInfo['icon'] ?> <?= e($catInfo['label']) ?>
                  </span>
                </td>
                <td style="padding: 14px 18px; color: var(--muted);">
                  <?= !empty($exp['parcelle_nom']) ? ('📍 ' . e($exp['parcelle_nom'])) : 'Frais généraux' ?>
                </td>
                <td style="padding: 14px 18px; text-align: right; font-weight: 700; color: #b91c1c; font-size: 15px;">
                  -<?= number_format((float)($exp['montant'] ?? ($exp['montant_dt'] ?? 0)), 2) ?> DT
                </td>
                <td style="padding: 14px 18px; font-size: 13px; color: var(--muted);">
                  <?= !empty($exp['fournisseur']) ? e($exp['fournisseur']) : '<span style="opacity:0.5;">—</span>' ?>
                </td>
                <td style="padding: 14px 18px; text-align: right; white-space: nowrap;">
                  <?php if ($isOwner): ?>
                    <form method="post" action="<?= e(url('/depenses/supprimer')) ?>" data-confirm="Confirmez-vous la suppression de cette charge ?" class="delete-form-inline">
                      <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
                      <input type="hidden" name="id_depense" value="<?= $expId ?>">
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
