<!-- ==================== MODAL : MODIFIER UNE CULTURE ==================== -->
<div id="cropEditModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="editCropTitle">
  <div class="modal-backdrop" data-close-modal="cropEditModal"></div>
  <div class="modal-dialog">
    <div class="modal-header">
      <div class="modal-title-group">
        <span>🌾</span>
        <h3 id="editCropTitle">Modifier la culture</h3>
      </div>
      <button type="button" class="modal-close-btn" data-close-modal="cropEditModal" aria-label="Fermer">✕</button>
    </div>

    <div class="modal-body modal-body-padded">
      <form method="post" action="<?= e(url('/cultures/modifier')) ?>" class="product-publish-form" id="cropEditForm" data-validate-crop-dates>
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" id="edit_crop_id" name="id_culture">

        <div class="form-grid-2">
          <div>
            <label for="edit_crop_nom">Nom de la culture *</label>
            <input id="edit_crop_nom" name="nom_culture" required minlength="2" maxlength="100">
          </div>

          <div>
            <label for="edit_crop_parcelle">Parcelle *</label>
            <select id="edit_crop_parcelle" name="id_parcelle" required>
              <?php foreach ($plots as $p): ?>
                <option value="<?= (int)$p['id_parcelle'] ?>"><?= e($p['nom']) ?> (<?= e($p['localisation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="edit_crop_variete">Variété agricole</label>
            <input id="edit_crop_variete" name="variete">
          </div>

          <div>
            <label for="edit_crop_superficie">Superficie occupée (ha)</label>
            <input type="number" step="0.01" min="0" id="edit_crop_superficie" name="superficie_occupee_ha">
          </div>

          <div>
            <label for="edit_crop_statut">Statut *</label>
            <select id="edit_crop_statut" name="statut" required>
              <?php foreach ($cropStatuses as $k => $st): ?>
                <option value="<?= e($k) ?>"><?= $st['icon'] ?> <?= e($st['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-2">
          <div>
            <label for="edit_crop_date_semis">Date de semis</label>
            <input type="date" id="edit_crop_date_semis" name="date_semis">
          </div>

          <div>
            <label for="edit_crop_date_recolte">Date de récolte prévue</label>
            <input type="date" id="edit_crop_date_recolte" name="date_recolte_prevue">
          </div>
        </div>

        <div class="form-actions">
          <button class="button" type="submit">Enregistrer les modifications ↗</button>
          <button class="button secondary" type="button" data-close-modal="cropEditModal">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ==================== MODAL : PUBLIER RÉCOLTE SUR MARKETPLACE ==================== -->
<div id="publishToMarketModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="publishToMarketTitle">
  <div class="modal-backdrop" data-close-modal="publishToMarketModal"></div>
  <div class="modal-dialog modal-large">
    <div class="modal-header">
      <div class="modal-title-group">
        <span>🛒</span>
        <h3 id="publishToMarketTitle">Mettre en vente sur la Marketplace ECOAGRI</h3>
      </div>
      <button type="button" class="modal-close-btn" data-close-modal="publishToMarketModal" aria-label="Fermer">✕</button>
    </div>

    <div class="modal-body modal-body-padded">
      <div class="info-callout-box">
        <strong>Passerelle Directe Récolte → Vente :</strong> Les informations de votre récolte ont été automatiquement pré-remplies. Ajustez le prix et la description pour publier votre produit en direct auprès de la communauté ECOAGRI.
      </div>

      <form method="post" action="<?= e(url('/recoltes/publier-marketplace')) ?>" class="product-publish-form" id="publishToMarketForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" id="pub_harvest_id" name="id_recolte">

        <div class="form-grid-3">
          <div>
            <label for="pub_nom">Titre de l'annonce *</label>
            <input id="pub_nom" name="nom" required placeholder="Ex: Tomates fraîches plein champ, Huile d'olive extra" minlength="3" maxlength="150">
          </div>

          <div>
            <label for="pub_categorie">Catégorie principale *</label>
            <select id="pub_categorie" name="categorie" required>
              <?php foreach (($marketplaceCategories ?? []) as $catName => $catInfo): ?>
                <option value="<?= e($catName) ?>" <?= ($catName === 'Produits agricoles') ? 'selected' : '' ?>>
                  <?= e($catInfo['icon']) ?> <?= e($catName) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="pub_sous_categorie">Type de produit *</label>
            <select id="pub_sous_categorie" name="sous_categorie" required>
              <?php foreach (($marketplaceCategories['Produits agricoles']['subcategories'] ?? ['Légumes', 'Fruits', 'Tomates', 'Pommes de terre', 'Céréales & Grains', 'Olives & Produits oléicoles', 'Dattes']) as $subOpt): ?>
                <option value="<?= e($subOpt) ?>" <?= ($subOpt === 'Légumes') ? 'selected' : '' ?>><?= e($subOpt) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="pub_prix">Prix unitaire demandé (DT) *</label>
            <input type="number" step="0.01" min="0.01" id="pub_prix" name="prix" required placeholder="Ex: 2.500">
          </div>

          <div>
            <label for="pub_stock">Quantité disponible à la vente *</label>
            <input type="number" step="0.01" min="0.01" id="pub_stock" name="stock" required placeholder="Ex: 500">
          </div>

          <div>
            <label for="pub_unite">Unité</label>
            <input id="pub_unite" name="unite" placeholder="Ex: kg, botte, caisse, litre" value="kg">
          </div>
        </div>

        <div class="form-grid-2">
          <div>
            <label for="pub_lieu">Lieu / Gouvernorat d'enlèvement *</label>
            <input id="pub_lieu" name="lieu" required placeholder="Ex: Béja, Nabeul, Bizerte">
          </div>

          <div>
            <label for="pub_image">Photo du produit (optionnel)</label>
            <input type="file" id="pub_image" name="image" accept="image/jpeg,image/png,image/webp">
          </div>
        </div>

        <div>
          <label for="pub_description">Description & engagement qualité *</label>
          <textarea id="pub_description" name="description" rows="3" required placeholder="Décrivez votre produit, méthode de culture, fraîcheur..."></textarea>
        </div>

        <div class="form-actions">
          <button class="button" type="submit">🚀 Publier immédiatement sur la Marketplace</button>
          <button class="button secondary" type="button" data-close-modal="publishToMarketModal">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</div>
