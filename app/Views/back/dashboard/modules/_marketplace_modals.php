  <!-- ==================== MODAL : FICHE DÉTAILLÉE PRODUIT ==================== -->
  <div id="productDetailModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="detailTitle">
    <div class="modal-dialog modal-product-dialog">
      <div class="modal-header modal-header-soft">
        <div class="modal-badges-row">
          <span id="detailCatBadge" class="product-cat-badge">Catégorie</span>
          <span id="detailDispoBadge" class="badge-dispo">Disponibilité</span>
        </div>
        <button type="button" class="modal-close-btn" data-close-modal="productDetailModal" aria-label="Fermer">✕</button>
      </div>

      <div class="product-detail-layout">
        <div class="product-detail-media-side">
          <div class="product-detail-img-box" id="detailImgBox">
            <img id="detailImg" src="" alt="Visuel produit" class="product-detail-img">
          </div>

          <div class="detail-seller-card">
            <small class="detail-micro-label">Producteur & Origine</small>
            <div class="detail-seller-head">
              <div id="detailSellerAvatarBox" class="detail-seller-avatar">M</div>
              <div>
                <strong id="detailSellerName">Mohamed Ben Ali</strong>
                <span id="detailVerifiedBadge" class="badge-verified hidden">✓ Vérifié ECOAGRI</span>
              </div>
            </div>
            <p class="detail-seller-meta">
              📍 Localisation : <strong id="detailRegion">Béja</strong><br>
              🕒 Mise en ligne : <span id="detailDate">Aujourd'hui</span>
            </p>
          </div>
        </div>

        <div class="product-detail-content-side">
          <div>
            <h2 id="detailTitle" class="detail-title-main">Nom du produit</h2>

            <div class="detail-price-row">
              <span id="detailPrice" class="detail-price-val">0.00 DT</span>
              <span id="detailUnit" class="detail-unit-val">/ kg</span>
              <span class="detail-stock-label">Stock disponible : <strong id="detailStock">0</strong></span>
            </div>

            <div class="form-field-block-lg">
              <h4 class="detail-micro-label">Description du lot</h4>
              <p id="detailDesc" class="detail-desc-box"></p>
            </div>

            <table class="product-specs-table">
              <tbody>
                <tr><td>Filière agricole :</td><td id="detailSpecCat">Légumes</td></tr>
                <tr><td>Gouvernorat :</td><td id="detailSpecRegion">Béja, Tunisie</td></tr>
                <tr><td>Mode de vente :</td><td id="detailSpecMode">Prix fixe</td></tr>
                <tr><td>Contact direct :</td><td id="detailSpecPhone">+216 98 450 120</td></tr>
              </tbody>
            </table>
          </div>

          <div class="detail-action-row">
            <a id="detailBtnFullPage" class="button small secondary" href="#">🔗 Fiche complète</a>
            <a id="detailBtnCall" class="button secondary btn-call flex-1" href="#">📞 Appeler</a>
            <a id="detailBtnWa" class="button whatsapp btn-wa flex-1" href="#" target="_blank" rel="noopener noreferrer">💬 WhatsApp</a>
            <button id="detailBtnOrder" type="button" class="button flex-1">Commander ↗</button>
          </div>

          <div id="commentsSection" class="comments-section-block">
            <div class="comments-section-head">
              <h4>
                💬 Questions & Avis des acheteurs
                <span id="detailCommentsCountBadge" class="product-cat-badge">0</span>
              </h4>
            </div>

            <div id="detailCommentsList" class="comments-list-scroll"></div>

            <form method="post" action="<?= e(url('/marketplace/commentaire/ajouter')) ?>" id="addCommentForm" class="comment-add-form">
              <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="id_produit" id="comment_prod_id" value="">

              <div class="comment-form-top">
                <label for="comment_contenu">Poser une question ou laisser un avis :</label>
                <div class="comment-rating-group">
                  <label for="comment_note">Note :</label>
                  <select id="comment_note" name="note" class="select-compact">
                    <option value="">Sans note</option>
                    <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                    <option value="4">⭐⭐⭐⭐ (4/5)</option>
                    <option value="3">⭐⭐⭐ (3/5)</option>
                    <option value="2">⭐⭐ (2/5)</option>
                    <option value="1">⭐ (1/5)</option>
                  </select>
                </div>
              </div>

              <textarea id="comment_contenu" name="contenu" rows="2" placeholder="Écrivez votre question sur la récolte, le calibre, la disponibilité ou votre avis..." required minlength="2" maxlength="1000"></textarea>

              <div class="comment-submit-row">
                <button type="submit" class="button small">💬 Publier mon commentaire</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ==================== MODAL : APERÇU AVANT PUBLICATION ==================== -->
  <div id="previewProductModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="previewProdTitle">
    <div class="modal-dialog modal-dialog-md">
      <div class="modal-header">
        <h3 id="previewProdTitle">Aperçu de votre annonce avant publication</h3>
        <button type="button" class="modal-close-btn" data-close-modal="previewProductModal" aria-label="Fermer">✕</button>
      </div>
      <div id="previewProductBody" class="preview-product-body"></div>
      <div class="modal-footer">
        <button type="button" class="button light" data-close-modal="previewProductModal">Continuer l’édition</button>
        <button type="button" class="button" id="confirmPublishFromPreviewBtn">Publier maintenant ↗</button>
      </div>
    </div>
  </div>

  <!-- ==================== MODAL : MODIFIER UN PRODUIT ==================== -->
  <div id="editProductModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="editProdTitle">
    <div class="modal-dialog modal-lg-form">
      <div class="modal-header">
        <h3 id="editProdTitle">Modifier mon annonce agricole</h3>
        <button type="button" class="modal-close-btn" data-close-modal="editProductModal" aria-label="Fermer">✕</button>
      </div>

      <form method="post" action="<?= e(url('/marketplace/modifier')) ?>" enctype="multipart/form-data" id="editProductForm">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" id="edit_prod_id" name="id_produit" value="">

        <div class="publish-step-box form-field-block">
          <div class="form-grid-3">
            <div>
              <label for="edit_p_categorie">Étape 1 · Catégorie principale *</label>
              <select id="edit_p_categorie" name="categorie" required>
                <?php foreach ($categories as $catName => $catInfo): ?>
                  <option value="<?= e($catName) ?>"><?= e($catInfo['icon']) ?> <?= e($catName) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="edit_p_sous_categorie">Étape 2 · Type de produit *</label>
              <select id="edit_p_sous_categorie" name="sous_categorie" required>
                <option value="">Sélectionner...</option>
              </select>
            </div>
            <div id="editCustomTypeWrap" class="hidden">
              <label for="edit_p_type_personnalise">Type personnalisé</label>
              <input id="edit_p_type_personnalise" name="type_personnalise" maxlength="100" placeholder="Préciser le type...">
            </div>
          </div>
        </div>

        <div id="editDynamicAttrsBox" class="dynamic-attrs-panel form-field-block"></div>

        <div class="form-field-block">
          <label for="edit_p_nom">Étape 4 · Titre de l’annonce *</label>
          <input id="edit_p_nom" name="nom" required minlength="2" maxlength="120">
        </div>

        <div class="form-grid-2 form-field-block">
          <div>
            <label for="edit_p_mode_vente">Mode de vente *</label>
            <select id="edit_p_mode_vente" name="mode_vente">
              <?php foreach ($sellingModes as $mKey => $mInfo): ?>
                <option value="<?= e($mKey) ?>"><?= e($mInfo['icon']) ?> <?= e($mInfo['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="edit_p_statut_annonce">État publication *</label>
            <select id="edit_p_statut_annonce" name="statut_annonce">
              <?php foreach ($listingStatuses as $lsKey => $lsInfo): ?>
                <option value="<?= e($lsKey) ?>"><?= e($lsInfo['icon']) ?> <?= e($lsInfo['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-2 form-field-block">
          <div>
            <label for="edit_p_dispo">Disponibilité *</label>
            <select id="edit_p_dispo" name="disponibilite" required>
              <option value="disponible">🟢 En stock / Disponible</option>
              <option value="reserve">🟡 Réservé / En cours</option>
              <option value="vendu">⚪ Vendu / Épuisé</option>
            </select>
          </div>
          <div>
            <label for="edit_p_etat">État / Fraîcheur</label>
            <select id="edit_p_etat" name="etat_produit">
              <option value="">Préciser...</option>
              <?php foreach ($conditions as $cond): ?>
                <option value="<?= e($cond) ?>"><?= e($cond) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-field-block">
          <label for="edit_p_description">Description détaillée *</label>
          <textarea id="edit_p_description" name="description" rows="3" required minlength="5" maxlength="2000"></textarea>
        </div>

        <div class="form-grid-3 form-field-block">
          <div>
            <label for="edit_p_prix">Prix unitaire (DT) *</label>
            <input id="edit_p_prix" name="prix" type="number" step="0.01" min="0.01" required>
          </div>
          <div>
            <label for="edit_p_stock">Quantité *</label>
            <input id="edit_p_stock" name="stock" type="number" step="0.01" min="0" required>
          </div>
          <div>
            <label for="edit_p_unite">Unité *</label>
            <select id="edit_p_unite" name="unite" required>
              <?php foreach ($units as $uKey => $uLabel): ?>
                <option value="<?= e($uKey) ?>"><?= e($uLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3 form-field-block">
          <div>
            <label for="edit_p_localisation">Gouvernorat *</label>
            <select id="edit_p_localisation" name="gouvernorat" required>
              <?php foreach ($regions as $reg): ?>
                <option value="<?= e($reg) ?>"><?= e($reg) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="edit_p_delegation">Délégation</label>
            <input id="edit_p_delegation" name="delegation" placeholder="Ex: Téboursouk">
          </div>
          <div>
            <label for="edit_p_telephone">Téléphone / WhatsApp *</label>
            <input id="edit_p_telephone" name="telephone" required>
          </div>
        </div>

        <div class="form-group-photo form-field-block-lg">
          <label for="edit_p_photo">Remplacer ou ajouter des photos (Optionnel)</label>
          <div class="photo-input-wrapper">
            <input type="file" id="edit_p_photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-img="editImagePreviewTarget" data-preview-box="editImagePreviewBox">
            <input type="file" id="edit_p_photos" name="photos[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="file-input-sm">
            <small class="muted">Ajoutez jusqu’à 6 images supplémentaires. Gérez l’image principale depuis la fiche produit.</small>
          </div>
          <div id="editImagePreviewBox" class="hidden upload-preview-wrap">
            <img id="editImagePreviewTarget" src="" alt="Aperçu nouvelle photo" class="upload-preview-img">
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="button light" data-close-modal="editProductModal">Annuler</button>
          <button type="submit" class="button">Enregistrer les modifications ↗</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL : COMMANDER / RÉSERVER UN PRODUIT ==================== -->
  <div id="orderModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="orderModalTitle">
    <div class="modal-dialog modal-dialog-md">
      <div class="modal-header">
        <h3 id="orderModalTitle">Commander (Paiement à la livraison / retrait)</h3>
        <button type="button" class="modal-close-btn" data-close-modal="orderModal" aria-label="Fermer">✕</button>
      </div>

      <form method="post" action="<?= e(url('/marketplace/commander')) ?>" id="orderForm">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" id="order_prod_id" name="id_produit" value="">

        <div class="order-summary-box">
          <strong id="order_prod_name" class="order-prod-title">Produit</strong>
          <span class="muted">Producteur : <strong id="order_prod_seller">Mohamed Ben Ali</strong></span>
          <div class="order-prod-price" id="order_prod_price">0.00 DT / kg</div>
          <div id="order_calc_preview" class="order-total-row">
            Total estimé : <span id="order_total_val" class="text-green-active">0.00 DT</span>
          </div>
        </div>

        <p class="info-callout-box">
          ℹ️ <strong>Paiement à la livraison :</strong> Aucun paiement en ligne requis. Réglez en espèces ou selon accord direct lors de la réception ou du retrait à la ferme.
        </p>

        <div class="form-grid-2 form-field-block">
          <div>
            <label for="order_quantite">Quantité (<span id="order_unit_label">unités</span>) *</label>
            <input id="order_quantite" name="quantite" type="number" step="0.5" min="0.5" required value="1">
          </div>
          <div>
            <label for="order_phone">Votre téléphone *</label>
            <input id="order_phone" name="telephone" required value="<?= e($user['telephone'] ?? '') ?>" placeholder="+216 ...">
          </div>
        </div>

        <div class="form-field-block">
          <label for="order_mode_retrait">Mode de réception *</label>
          <select id="order_mode_retrait" name="mode_retrait">
            <option value="retrait_ferme">Retrait à l’exploitation</option>
            <option value="livraison">Livraison convenue avec le vendeur</option>
          </select>
        </div>

        <div class="form-field-block">
          <label for="order_adresse">Adresse de livraison (si livraison)</label>
          <input id="order_adresse" name="adresse_livraison" placeholder="Gouvernorat, Délégation, point de repère...">
        </div>

        <div class="form-field-block-lg">
          <label for="order_message">Instructions complémentaires (Optionnel)</label>
          <textarea id="order_message" name="message" rows="2" placeholder="Créneau horaire, conditionnement souhaité..."></textarea>
        </div>

        <div class="modal-footer">
          <button type="button" class="button light" data-close-modal="orderModal">Annuler</button>
          <button type="submit" class="button">Confirmer ma commande ↗</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL : CHANGEMENT RAPIDE DE STATUT ==================== -->
  <div id="statusModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="statusModalTitle">
    <div class="modal-dialog modal-dialog-sm">
      <div class="modal-header">
        <h3 id="statusModalTitle">Disponibilité de l'offre</h3>
        <button type="button" class="modal-close-btn" data-close-modal="statusModal" aria-label="Fermer">✕</button>
      </div>

      <form method="post" action="<?= e(url('/marketplace/statut')) ?>" id="statusForm">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" id="status_prod_id" name="id_produit" value="">

        <p class="muted form-field-block">
          Mettez à jour l'état de votre offre <strong id="status_prod_name"></strong> :
        </p>

        <div class="status-radio-list">
          <label class="status-radio-card status-card-dispo">
            <input type="radio" name="disponibilite" value="disponible" id="status_radio_dispo">
            <div>
              <strong>🟢 En stock / Disponible immédiatement</strong>
              <small class="muted">L'offre est visible et ouverte aux commandes.</small>
            </div>
          </label>

          <label class="status-radio-card status-card-reserve">
            <input type="radio" name="disponibilite" value="reserve" id="status_radio_reserve">
            <div>
              <strong>🟡 Réservé / En cours de négociation</strong>
              <small class="muted">Un acheteur est déjà positionné sur ce lot.</small>
            </div>
          </label>

          <label class="status-radio-card status-card-vendu">
            <input type="radio" name="disponibilite" value="vendu" id="status_radio_vendu">
            <div>
              <strong>⚪ Vendu / Épuisé</strong>
              <small class="muted">Le stock est épuisé. L'offre est marquée vendue.</small>
            </div>
          </label>
        </div>

        <div class="modal-footer">
          <button type="button" class="button light" data-close-modal="statusModal">Annuler</button>
          <button type="submit" class="button">Mettre à jour le statut ↗</button>
        </div>
      </form>
    </div>
  </div>
