<?php
  $csrfToken = Session::csrfToken();
  $pId = (int)($product['id_produit'] ?? 0);
  $categories = $categories ?? [];
  $familySchemas = $familySchemas ?? [];
  $units = $units ?? [];
  $regions = $regions ?? [];
  $listingStatuses = $listingStatuses ?? [];
  $sellingModes = $sellingModes ?? [];
  $conditions = $conditions ?? [];
  $curCat = (string)($curCat ?? ($product['categorie'] ?? 'Produits agricoles'));
  $curSubCat = (string)($curSubCat ?? ($product['sous_categorie'] ?? ''));
  $curCustomType = (string)($curCustomType ?? ($product['type_personnalise'] ?? ''));
  $curAttrs = is_array($curAttrs ?? null) ? $curAttrs : (is_array($product['attributs'] ?? null) ? $product['attributs'] : []);
  $curFamily = (string)($curFamily ?? ($product['famille_categorie'] ?? 'produits_agricoles'));
  $schema = is_array($schema ?? null) ? $schema : ($familySchemas[$curFamily] ?? []);
  $curSubOptions = is_array($curSubOptions ?? null) ? $curSubOptions : ($categories[$curCat]['subcategories'] ?? []);
?>
<div id="marketplaceEditRoot"
     data-categories-meta="<?= e(json_encode($categories, JSON_UNESCAPED_UNICODE)) ?>"
     data-family-schemas="<?= e(json_encode($familySchemas, JSON_UNESCAPED_UNICODE)) ?>">
<div class="profile-nav-bar">
  <a href="<?= e(url('/module?key=marketplace')) ?>" class="text-link">← Retour à mon espace vendeur</a>
  <span class="muted">·</span>
  <a href="<?= e(product_detail_url($pId)) ?>" class="text-link">👁️ Voir la fiche publique</a>
</div>

<div class="eyebrow">MODIFICATION D’ANNONCE</div>
<h1>Modifier « <?= e($product['nom'] ?? '') ?> »</h1>
<p class="intro">Ajustez la catégorie, le type de produit, les caractéristiques techniques et les informations générales de votre annonce.</p>

<div class="panel product-form-panel">
  <form method="post" action="<?= e(url('/marketplace/modifier')) ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="id_produit" value="<?= $pId ?>">

    <div class="publish-step-box form-field-block">
      <div class="form-grid-3">
        <div>
          <label for="page_edit_cat">Étape 1 · Catégorie principale *</label>
          <select id="page_edit_cat" name="categorie" required>
            <?php foreach ($categories as $catName => $catInfo): ?>
              <option value="<?= e($catName) ?>" <?= $curCat === $catName ? 'selected' : '' ?>><?= e($catInfo['icon']) ?> <?= e($catName) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="page_edit_subcat">Étape 2 · Type de produit *</label>
          <select id="page_edit_subcat" name="sous_categorie" required data-selected="<?= e($curSubCat) ?>">
            <option value="">Sélectionner...</option>
            <?php foreach ($curSubOptions as $subOpt): ?>
              <option value="<?= e($subOpt) ?>" <?= $curSubCat === $subOpt ? 'selected' : '' ?>><?= e($subOpt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div id="pageEditCustomTypeWrap" class="<?= $curCustomType === '' ? 'hidden' : '' ?>">
          <label for="page_edit_custom_type">Type personnalisé</label>
          <input id="page_edit_custom_type" name="type_personnalise" maxlength="100" value="<?= e($curCustomType) ?>" placeholder="Préciser...">
        </div>
      </div>
    </div>

    <div id="pageEditDynamicAttrsBox" class="dynamic-attrs-panel form-field-block <?= empty($schema) ? 'hidden' : '' ?>">
      <?php if (!empty($schema)): ?>
        <h4 class="dynamic-attrs-title">Étape 3 · Caractéristiques — <?= e($curCat) ?></h4>
        <div class="form-grid-3">
          <?php foreach ($schema as $attrKey => $def): ?>
            <div>
              <label for="pe_attr_<?= e($attrKey) ?>"><?= e($def['label']) ?></label>
              <?php if (($def['type'] ?? '') === 'select' && !empty($def['options'])): ?>
                <select id="pe_attr_<?= e($attrKey) ?>" name="attrs[<?= e($attrKey) ?>]">
                  <option value="">Sélectionner...</option>
                  <?php foreach ($def['options'] as $optVal): ?>
                    <option value="<?= e($optVal) ?>" <?= ($curAttrs[$attrKey] ?? '') === $optVal ? 'selected' : '' ?>><?= e($optVal) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php else: ?>
                <input id="pe_attr_<?= e($attrKey) ?>" type="<?= e($def['type'] ?? 'text') ?>" name="attrs[<?= e($attrKey) ?>]" value="<?= e($curAttrs[$attrKey] ?? '') ?>" placeholder="<?= e($def['placeholder'] ?? '') ?>">
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="form-field-block">
      <label for="page_edit_nom">Étape 4 · Titre de l’annonce *</label>
      <input id="page_edit_nom" name="nom" required minlength="2" maxlength="120" value="<?= e($product['nom'] ?? '') ?>">
    </div>

    <div class="form-grid-2 form-field-block">
      <div>
        <label for="page_edit_mode">Mode de vente *</label>
        <select id="page_edit_mode" name="mode_vente">
          <?php foreach ($sellingModes as $mKey => $mInfo): ?>
            <option value="<?= e($mKey) ?>" <?= ($product['mode_vente'] ?? 'prix_fixe') === $mKey ? 'selected' : '' ?>><?= e($mInfo['icon']) ?> <?= e($mInfo['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="page_edit_statut">État publication *</label>
        <select id="page_edit_statut" name="statut_annonce">
          <?php foreach ($listingStatuses as $lsKey => $lsInfo): ?>
            <option value="<?= e($lsKey) ?>" <?= ($product['statut_annonce'] ?? 'publiee') === $lsKey ? 'selected' : '' ?>><?= e($lsInfo['icon']) ?> <?= e($lsInfo['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-field-block">
      <label for="page_edit_desc">Description *</label>
      <textarea id="page_edit_desc" name="description" rows="4" required minlength="5" maxlength="2000"><?= e($product['description'] ?? '') ?></textarea>
    </div>

    <div class="form-grid-3 form-field-block">
      <div>
        <label for="page_edit_prix">Prix unitaire (DT) *</label>
        <input id="page_edit_prix" name="prix" type="number" step="0.01" min="0.01" required value="<?= e($product['prix'] ?? '') ?>">
      </div>
      <div>
        <label for="page_edit_stock">Quantité *</label>
        <input id="page_edit_stock" name="stock" type="number" step="0.01" min="0" required value="<?= e($product['stock'] ?? '') ?>">
      </div>
      <div>
        <label for="page_edit_unite">Unité *</label>
        <select id="page_edit_unite" name="unite">
          <?php foreach ($units as $uKey => $uLabel): ?>
            <option value="<?= e($uKey) ?>" <?= ($product['unite'] ?? 'kg') === $uKey ? 'selected' : '' ?>><?= e($uLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-grid-3 form-field-block">
      <div>
        <label for="page_edit_gov">Gouvernorat *</label>
        <select id="page_edit_gov" name="gouvernorat" required>
          <?php foreach ($regions as $reg): ?>
            <option value="<?= e($reg) ?>" <?= ($product['gouvernorat'] ?? $product['localisation'] ?? '') === $reg ? 'selected' : '' ?>><?= e($reg) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="page_edit_del">Délégation</label>
        <input id="page_edit_del" name="delegation" value="<?= e($product['delegation'] ?? '') ?>">
      </div>
      <div>
        <label for="page_edit_tel">Téléphone *</label>
        <input id="page_edit_tel" name="telephone" required value="<?= e($product['telephone'] ?? '') ?>">
      </div>
    </div>

    <div class="form-grid-2 form-field-block">
      <div>
        <label for="page_edit_dispo">Disponibilité *</label>
        <select id="page_edit_dispo" name="disponibilite">
          <option value="disponible" <?= ($product['disponibilite'] ?? 'disponible') === 'disponible' ? 'selected' : '' ?>>🟢 En stock</option>
          <option value="reserve" <?= ($product['disponibilite'] ?? '') === 'reserve' ? 'selected' : '' ?>>🟡 Réservé</option>
          <option value="vendu" <?= ($product['disponibilite'] ?? '') === 'vendu' ? 'selected' : '' ?>>⚪ Vendu</option>
        </select>
      </div>
      <div>
        <label for="page_edit_etat">État du produit</label>
        <select id="page_edit_etat" name="etat_produit">
          <option value="">Non précisé</option>
          <?php foreach ($conditions as $cond): ?>
            <option value="<?= e($cond) ?>" <?= ($product['etat_produit'] ?? '') === $cond ? 'selected' : '' ?>><?= e($cond) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group-photo form-field-block-lg">
      <label for="page_edit_photos">Ajouter ou remplacer des photos (Optionnel)</label>
      <input type="file" id="page_edit_photos" name="photos[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="file-input-sm">
    </div>

    <div class="form-actions">
      <button type="submit" class="button">Enregistrer les modifications ↗</button>
      <a href="<?= e(url('/module?key=marketplace')) ?>" class="button light">Annuler</a>
    </div>
  </form>
</div>
