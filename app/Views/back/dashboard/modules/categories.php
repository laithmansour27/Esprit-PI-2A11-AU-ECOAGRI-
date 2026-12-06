<?php
  $categoriesOverview = $categoriesOverview ?? [];
  $csrfToken = Session::csrfToken();
  $units = $units ?? [];

  $allActiveTypes = [];
  $totalTypesCount = 0;
  $totalActiveListings = 0;
  $totalListings = 0;
  foreach ($categoriesOverview as $cRow) {
      $totalTypesCount += count($cRow['subcategories_detailed'] ?? []);
      $totalActiveListings += (int)($cRow['active_count'] ?? 0);
      $totalListings += (int)($cRow['total_count'] ?? 0);
      foreach ($cRow['subcategories_detailed'] ?? [] as $subRow) {
          $allActiveTypes[] = [
              'id' => (int)$subRow['id_sous_categorie'],
              'label' => $cRow['name'] . ' → ' . $subRow['nom'],
          ];
      }
  }
?>
<div class="dash-overview-head">
  <div>
    <span class="badge-dispo badge-admin">Administration · Catégories Marketplace</span>
    <p class="muted">Gérez les <strong>4 catégories principales</strong>, ajoutez ou modifiez leurs <strong>types de produits</strong> et contrôlez leur disponibilité sur le catalogue.</p>
  </div>
  <div class="toolbar-actions-row">
    <a class="button small secondary" href="<?= e(url('/marketplace')) ?>">Voir le catalogue public ↗</a>
    <a class="button small" href="<?= e(url('/module?key=marketplace')) ?>">Gérer les annonces ↗</a>
  </div>
</div>

<div class="dash-kpi-strip">
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Catégories principales</span>
    <strong class="dash-kpi-value"><?= count($categoriesOverview) ?></strong>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Types de produits configurés</span>
    <strong class="dash-kpi-value"><?= $totalTypesCount ?></strong>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Annonces actives</span>
    <strong class="dash-kpi-value"><?= $totalActiveListings ?></strong>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Total annonces indexées</span>
    <strong class="dash-kpi-value"><?= $totalListings ?></strong>
  </div>
</div>

<!-- Add New Product Type Form -->
<div class="panel product-form-panel form-field-block-lg">
  <div class="form-header">
    <span class="module-icon">➕</span>
    <div>
      <h3>Ajouter un nouveau type de produit</h3>
      <p class="muted">Le nouveau type sera immédiatement proposé à l’étape 2 de publication et dans les filtres du catalogue.</p>
    </div>
  </div>

  <form method="post" action="<?= e(url('/admin/categories/type/ajouter')) ?>" class="cat-add-type-form">
    <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="return_to" value="/module?key=categories">

    <div class="form-grid-3">
      <div>
        <label for="new_type_cat">Catégorie principale *</label>
        <select id="new_type_cat" name="id_categorie" required>
          <?php foreach ($categoriesOverview as $cat): ?>
            <option value="<?= (int)$cat['id_categorie'] ?>"><?= e($cat['icon']) ?> <?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label for="new_type_nom">Nom du type de produit *</label>
        <input id="new_type_nom" name="nom" required minlength="2" maxlength="100" placeholder="Ex: Artichauts, Lapins, Épandeurs, Compost...">
      </div>

      <div>
        <label for="new_type_unite">Unité suggérée</label>
        <select id="new_type_unite" name="unite_defaut">
          <?php foreach ($units as $uKey => $uLabel): ?>
            <option value="<?= e($uKey) ?>"><?= e($uLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-grid-3 cat-add-type-bottom">
      <div>
        <label for="new_type_ordre">Ordre d’affichage</label>
        <input id="new_type_ordre" name="ordre" type="number" min="1" max="999" value="20">
      </div>

      <div class="cat-checkbox-align">
        <label class="checkbox-inline-filter">
          <input type="checkbox" name="est_personnalisable" value="1">
          <span>Autoriser une précision personnalisée (type « Autres »)</span>
        </label>
      </div>

      <div class="cat-submit-align">
        <button type="submit" class="button">+ Ajouter ce type ↗</button>
      </div>
    </div>
  </form>
</div>

<!-- 4 Main Categories Cards with Subtypes Table -->
<div class="cat-admin-grid">
  <?php foreach ($categoriesOverview as $cat): ?>
    <section class="panel cat-admin-card" id="cat-section-<?= (int)$cat['id_categorie'] ?>">
      <div class="cat-admin-header">
        <div>
          <div class="cat-admin-title-row">
            <span class="cat-admin-icon"><?= e($cat['icon']) ?></span>
            <div>
              <h3><?= e($cat['name']) ?></h3>
              <p class="muted"><?= e($cat['description']) ?></p>
            </div>
          </div>
          <?php if (!empty($cat['attributes'])): ?>
            <div class="cat-admin-chips">
              <small class="muted">Champs techniques :</small>
              <?php foreach ($cat['attributes'] as $attrLabel): ?>
                <span class="mini-chip"><?= e($attrLabel) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="cat-admin-stats">
          <span class="badge-dispo"><?= (int)$cat['active_count'] ?> active(s) / <?= (int)$cat['total_count'] ?></span>
          <a class="button small secondary" href="<?= e(url('/marketplace?categorie=' . rawurlencode($cat['name']))) ?>">Filtrer catalogue ↗</a>
        </div>
      </div>

      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Type de produit</th>
              <th>Unité</th>
              <th>Ordre</th>
              <th>Annonces</th>
              <th>Statut</th>
              <th class="col-actions-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (($cat['subcategories_detailed'] ?? []) as $sub): ?>
              <?php
                $subId = (int)$sub['id_sous_categorie'];
                $isActive = !empty($sub['est_active']);
                $prodCount = (int)($sub['product_count'] ?? 0);
              ?>
              <tr>
                <td>
                  <strong><?= e($sub['nom']) ?></strong>
                  <?php if (!empty($sub['est_personnalisable'])): ?>
                    <span class="mini-chip">Personnalisable</span>
                  <?php endif; ?>
                </td>
                <td><?= e($sub['unite_defaut'] ?? 'kg') ?></td>
                <td><?= (int)$sub['ordre'] ?></td>
                <td><strong><?= $prodCount ?></strong></td>
                <td>
                  <span class="badge-dispo <?= $isActive ? '' : 'badge-inactive' ?>">
                    <?= $isActive ? '🟢 Actif' : '⚪ Inactif' ?>
                  </span>
                </td>
                <td class="col-actions-right">
                  <div class="cat-row-actions">
                    <button type="button"
                            class="button small light"
                            data-edit-type-btn
                            data-type-id="<?= $subId ?>"
                            data-cat-id="<?= (int)$cat['id_categorie'] ?>"
                            data-type-nom="<?= e($sub['nom']) ?>"
                            data-type-unite="<?= e($sub['unite_defaut'] ?? 'kg') ?>"
                            data-type-ordre="<?= (int)$sub['ordre'] ?>"
                            data-type-custom="<?= !empty($sub['est_personnalisable']) ? '1' : '0' ?>">
                      ✏️ Modifier
                    </button>

                    <form method="post" action="<?= e(url('/admin/categories/type/statut')) ?>" class="delete-form-inline">
                      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="return_to" value="/module?key=categories">
                      <input type="hidden" name="id_sous_categorie" value="<?= $subId ?>">
                      <input type="hidden" name="est_active" value="<?= $isActive ? '0' : '1' ?>">
                      <button type="submit" class="button small <?= $isActive ? 'secondary' : '' ?>">
                        <?= $isActive ? 'Désactiver' : 'Activer' ?>
                      </button>
                    </form>

                    <?php if ($prodCount === 0): ?>
                      <form method="post" action="<?= e(url('/admin/categories/type/supprimer')) ?>" class="delete-form-inline" data-confirm="Supprimer définitivement le type « <?= e($sub['nom']) ?> » ?">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="return_to" value="/module?key=categories">
                        <input type="hidden" name="id_sous_categorie" value="<?= $subId ?>">
                        <button type="submit" class="button small danger" title="Supprimer">🗑️</button>
                      </form>
                    <?php else: ?>
                      <button type="button"
                              class="button small danger"
                              data-reassign-type-btn
                              data-type-id="<?= $subId ?>"
                              data-type-nom="<?= e($sub['nom']) ?>"
                              data-prod-count="<?= $prodCount ?>"
                              title="Réassigner les annonces puis supprimer">
                        🗑️ Réassigner
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endforeach; ?>
</div>

<!-- Modal : Modifier un type de produit -->
<div id="editCategoryTypeModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="editTypeModalTitle">
  <div class="modal-dialog modal-dialog-md">
    <div class="modal-header">
      <h3 id="editTypeModalTitle">Modifier le type de produit</h3>
      <button type="button" class="modal-close-btn" data-close-modal="editCategoryTypeModal" aria-label="Fermer">✕</button>
    </div>

    <form method="post" action="<?= e(url('/admin/categories/type/modifier')) ?>">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="return_to" value="/module?key=categories">
      <input type="hidden" name="id_sous_categorie" id="edit_type_id" value="">

      <div class="form-field-block">
        <label for="edit_type_cat">Catégorie principale *</label>
        <select id="edit_type_cat" name="id_categorie" required>
          <?php foreach ($categoriesOverview as $cat): ?>
            <option value="<?= (int)$cat['id_categorie'] ?>"><?= e($cat['icon']) ?> <?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field-block">
        <label for="edit_type_nom">Nom du type de produit *</label>
        <input id="edit_type_nom" name="nom" required minlength="2" maxlength="100">
      </div>

      <div class="form-grid-2 form-field-block">
        <div>
          <label for="edit_type_unite">Unité suggérée</label>
          <select id="edit_type_unite" name="unite_defaut">
            <?php foreach ($units as $uKey => $uLabel): ?>
              <option value="<?= e($uKey) ?>"><?= e($uLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="edit_type_ordre">Ordre</label>
          <input id="edit_type_ordre" name="ordre" type="number" min="1" max="999" value="50">
        </div>
      </div>

      <div class="form-field-block-lg">
        <label class="checkbox-inline-filter">
          <input type="checkbox" id="edit_type_custom" name="est_personnalisable" value="1">
          <span>Autoriser une précision personnalisée (« Autres ... »)</span>
        </label>
      </div>

      <div class="modal-footer">
        <button type="button" class="button light" data-close-modal="editCategoryTypeModal">Annuler</button>
        <button type="submit" class="button">Enregistrer ↗</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal : Réassigner et supprimer un type utilisé -->
<div id="reassignCategoryTypeModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="reassignTypeModalTitle">
  <div class="modal-dialog modal-dialog-md">
    <div class="modal-header">
      <h3 id="reassignTypeModalTitle">Réassigner avant suppression</h3>
      <button type="button" class="modal-close-btn" data-close-modal="reassignCategoryTypeModal" aria-label="Fermer">✕</button>
    </div>

    <form method="post" action="<?= e(url('/admin/categories/type/supprimer')) ?>">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="return_to" value="/module?key=categories">
      <input type="hidden" name="id_sous_categorie" id="reassign_type_id" value="">

      <p id="reassignTypeNotice" class="info-callout-box"></p>

      <div class="form-field-block-lg">
        <label for="reassign_target_select">Nouveau type de produit cible *</label>
        <select id="reassign_target_select" name="reassign_to_id" required>
          <?php foreach ($allActiveTypes as $tOpt): ?>
            <option value="<?= (int)$tOpt['id'] ?>"><?= e($tOpt['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="modal-footer">
        <button type="button" class="button light" data-close-modal="reassignCategoryTypeModal">Annuler</button>
        <button type="submit" class="button danger">Réassigner & supprimer ↗</button>
      </div>
    </form>
  </div>
</div>

<script>
(() => {
  document.querySelectorAll('[data-edit-type-btn]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('edit_type_id').value = btn.dataset.typeId || '';
      document.getElementById('edit_type_cat').value = btn.dataset.catId || '';
      document.getElementById('edit_type_nom').value = btn.dataset.typeNom || '';
      document.getElementById('edit_type_unite').value = btn.dataset.typeUnite || 'kg';
      document.getElementById('edit_type_ordre').value = btn.dataset.typeOrdre || '50';
      document.getElementById('edit_type_custom').checked = btn.dataset.typeCustom === '1';
      window.openModal?.('editCategoryTypeModal');
    });
  });

  document.querySelectorAll('[data-reassign-type-btn]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.typeId || '';
      const nom = btn.dataset.typeNom || '';
      const cnt = btn.dataset.prodCount || '0';
      document.getElementById('reassign_type_id').value = id;
      document.getElementById('reassignTypeNotice').textContent =
        `Le type « ${nom} » est utilisé par ${cnt} annonce(s). Sélectionnez le type de remplacement pour conserver toutes les annonces.`;
      const sel = document.getElementById('reassign_target_select');
      if (sel) {
        Array.from(sel.options).forEach(opt => { opt.disabled = (opt.value === id); });
        const firstValid = Array.from(sel.options).find(opt => !opt.disabled);
        if (firstValid) sel.value = firstValid.value;
      }
      window.openModal?.('reassignCategoryTypeModal');
    });
  });
})();
</script>
