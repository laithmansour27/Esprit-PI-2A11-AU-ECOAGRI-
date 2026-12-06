<?php
  $oldForm = $_SESSION['old_product_form'] ?? [];
  unset($_SESSION['old_product_form']);
  $hasOldForm = !empty($oldForm);
  $csrfToken = Session::csrfToken();
  $currentUserId = (int)($user['id_user'] ?? 0);
  $currentUserRole = $user['nom_role'] ?? 'acheteur';

  $categories      = $categories ?? [];
  $families        = $families ?? [];
  $familySchemas   = $familySchemas ?? [];
  $units           = $units ?? [];
  $regions         = $regions ?? [];
  $delegations     = $delegations ?? [];
  $availabilities  = $availabilities ?? [];
  $listingStatuses = $listingStatuses ?? [];
  $sellingModes    = $sellingModes ?? [];
  $conditions      = $conditions ?? [];

  $orderStatuses          = $orderStatuses ?? [];
  $offerStatuses          = $offerStatuses ?? [];
  $auctionStatuses        = $auctionStatuses ?? [];
  $userOrders             = $userOrders ?? [];
  $orderHistories         = $orderHistories ?? [];
  $userOffers             = $userOffers ?? [];
  $userAuctions           = $userAuctions ?? [];
  $favoriteIds            = $favoriteIds ?? [];
  $eligibleReviewOrderIds = $eligibleReviewOrderIds ?? [];
  $sellerStats            = $sellerStats ?? ['total' => 0, 'published' => 0, 'drafts' => 0, 'reserved' => 0, 'sold' => 0, 'archived' => 0, 'total_views' => 0];
  $productJsonById        = [];

  // Precompute active offers & auctions count per product for Seller Dashboard visibility
  $activeOffersByProd = [];
  foreach ($userOffers as $uo) {
      if (($uo['statut'] ?? '') === 'en_attente') {
          $pid = (int)($uo['id_produit'] ?? 0);
          $activeOffersByProd[$pid] = ($activeOffersByProd[$pid] ?? 0) + 1;
      }
  }
  $pendingOffersCount = count(array_filter($userOffers, static fn(array $o): bool => ($o['statut'] ?? '') === 'en_attente'));
  $activeAuctionsCount = count(array_filter($userAuctions, static fn(array $a): bool => ($a['statut'] ?? '') === 'active'));
?>
<section id="marketplaceRoot"
         class="marketplace-section"
         data-user-id="<?= $currentUserId ?>"
         data-user-role="<?= e($currentUserRole) ?>"
         data-csrf="<?= e($csrfToken) ?>"
         data-delete-comment-url="<?= e(url('/marketplace/commentaire/supprimer')) ?>"
         data-toggle-fav-url="<?= e(url('/marketplace/favoris/toggle')) ?>"
         data-price-assistant-url="<?= e(url('/marketplace/assistant-prix')) ?>"
         data-family-schemas="<?= e(json_encode($familySchemas, JSON_UNESCAPED_UNICODE)) ?>"
         data-categories-meta="<?= e(json_encode($categories, JSON_UNESCAPED_UNICODE)) ?>"
         data-delegations="<?= e(json_encode($delegations, JSON_UNESCAPED_UNICODE)) ?>">

  <!-- Seller & Activity KPI Strip -->
  <div class="dash-kpi-strip">
    <div class="dash-kpi-card">
      <span class="dash-kpi-label">Mes annonces</span>
      <strong class="dash-kpi-value"><?= (int)($sellerStats['published'] ?? 0) ?> <small class="muted">/ <?= (int)($sellerStats['total'] ?? 0) ?></small></strong>
    </div>
    <div class="dash-kpi-card">
      <span class="dash-kpi-label">Vues cumulées</span>
      <strong class="dash-kpi-value">👁️ <?= (int)($sellerStats['total_views'] ?? 0) ?></strong>
    </div>
    <div class="dash-kpi-card">
      <span class="dash-kpi-label">Offres en attente</span>
      <strong class="dash-kpi-value"><?= $pendingOffersCount ?></strong>
    </div>
    <div class="dash-kpi-card">
      <span class="dash-kpi-label">Enchères actives</span>
      <strong class="dash-kpi-value"><?= $activeAuctionsCount ?></strong>
    </div>
    <div class="dash-kpi-card">
      <span class="dash-kpi-label">Commandes</span>
      <strong class="dash-kpi-value"><?= count($userOrders) ?></strong>
    </div>
  </div>

  <!-- Action bar -->
  <div class="market-header-bar">
    <div>
      <h2>Espace Vendeur & Marketplace Agricole</h2>
      <span class="muted"><?= count($rows) ?> annonce(s) · Gérez vos produits, photos, enchères, négociations et commandes</span>
    </div>
    <div class="toolbar-actions-row">
      <a class="button small secondary" href="<?= e(seller_profile_url($currentUserId)) ?>">Ma vitrine vendeur ↗</a>
      <?php if (in_array($currentUserRole, ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
        <button id="togglePublishBtn" class="button" type="button" data-toggle-target="publishFormPanel" data-focus-target="p_nom">
          + Publier un produit ↗
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Publication Form Panel (Phases 5, 6 & 14) -->
  <?php if (in_array($currentUserRole, ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
    <div id="publishFormPanel" class="panel product-form-panel <?= $hasOldForm ? '' : 'hidden' ?>">
      <div class="form-header">
        <span class="module-icon">▧</span>
        <div>
          <h3>Publier un nouveau produit ou équipement agricole</h3>
          <p class="muted">Les champs techniques s’adaptent automatiquement à la catégorie sélectionnée. Utilisez l’assistant prix ECOAGRI pour positionner votre offre.</p>
        </div>
      </div>

      <form method="post" action="<?= e(url('/marketplace/ajouter')) ?>" enctype="multipart/form-data" class="product-publish-form" id="publishProductForm">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

        <div class="publish-step-box">
          <div class="publish-step-head">
            <span class="publish-step-num">1 · 2</span>
            <div>
              <h4>Catégorie principale & Type de produit</h4>
              <p class="muted">Choisissez d’abord l’une des 4 catégories principales, puis le type précis de votre annonce.</p>
            </div>
          </div>

          <div class="form-grid-3">
            <div>
              <label for="p_categorie">Étape 1 · Catégorie principale <span class="badge-required">* Requis</span></label>
              <select id="p_categorie" name="categorie" required>
                <option value="" disabled <?= empty($oldForm['categorie']) ? 'selected' : '' ?>>Sélectionnez une catégorie</option>
                <?php foreach ($categories as $catName => $catInfo): ?>
                  <option value="<?= e($catName) ?>" <?= (($oldForm['categorie'] ?? '') === $catName) ? 'selected' : '' ?>>
                    <?= e($catInfo['icon']) ?> <?= e($catName) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label for="p_sous_categorie">Étape 2 · Type de produit <span class="badge-required">* Requis</span></label>
              <select id="p_sous_categorie" name="sous_categorie" required data-selected="<?= e($oldForm['sous_categorie'] ?? '') ?>">
                <option value="">Choisissez d’abord la catégorie...</option>
              </select>
            </div>

            <div id="publishCustomTypeWrap" class="<?= empty($oldForm['type_personnalise']) ? 'hidden' : '' ?>">
              <label for="p_type_personnalise">Préciser le type personnalisé</label>
              <input id="p_type_personnalise" name="type_personnalise" maxlength="100" placeholder="Ex: Artichauts, Miel de thym, Broyeur..." value="<?= e($oldForm['type_personnalise'] ?? '') ?>">
            </div>
          </div>
        </div>

        <!-- Étape 3 : Dynamic Category Attributes Container -->
        <div id="publishDynamicAttrsBox" class="dynamic-attrs-panel hidden"></div>

        <div class="publish-step-head publish-step-head-spaced">
          <span class="publish-step-num">4</span>
          <div>
            <h4>Informations générales, prix & logistique</h4>
            <p class="muted">Renseignez un titre clair, votre description libre, le tarif, la quantité disponible et les photos.</p>
          </div>
        </div>

        <div class="form-field-block">
          <label for="p_nom">Titre de l’annonce <span class="badge-required">* Requis</span></label>
          <input id="p_nom" name="nom" required minlength="2" maxlength="120" placeholder="Ex: Vache laitière Holstein 4 ans, Tomates de serre Bio, Tracteur New Holland..." value="<?= e($oldForm['nom'] ?? '') ?>">
        </div>

        <div>
          <label for="p_description">Description détaillée <span class="badge-required">* Requis</span></label>
          <textarea id="p_description" name="description" rows="3" required minlength="5" maxlength="2000" placeholder="Décrivez librement votre produit, son origine, sa qualité ou ses conditions d’entretien..."><?= e($oldForm['description'] ?? '') ?></textarea>
        </div>

        <!-- Selling Mode, Pricing & Smart Price Assistant (Phase 14) -->
        <div class="form-grid-3">
          <div>
            <label for="p_mode_vente">Mode de transaction <span class="badge-required">*</span></label>
            <select id="p_mode_vente" name="mode_vente">
              <?php foreach ($sellingModes as $mKey => $mInfo): ?>
                <option value="<?= e($mKey) ?>" <?= (($oldForm['mode_vente'] ?? 'prix_fixe') === $mKey) ? 'selected' : '' ?>>
                  <?= e($mInfo['icon']) ?> <?= e($mInfo['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="p_prix">Prix / Mise de départ (DT) <span class="badge-required">* Requis</span></label>
            <div class="price-assistant-input-row">
              <input id="p_prix" name="prix" type="number" step="0.01" min="0.01" required placeholder="Ex: 3.50" value="<?= e($oldForm['prix'] ?? '') ?>">
              <button type="button" id="btnRunPriceAssistant" class="button small secondary" title="Estimer à partir des annonces ECOAGRI">🤖 Estimer</button>
            </div>
          </div>

          <div>
            <label for="p_etat">État / Fraîcheur</label>
            <select id="p_etat" name="etat_produit">
              <option value="">Standard / Non précisé</option>
              <?php foreach ($conditions as $cond): ?>
                <option value="<?= e($cond) ?>" <?= (($oldForm['etat_produit'] ?? '') === $cond) ? 'selected' : '' ?>><?= e($cond) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div id="priceAssistantResultBox" class="price-assistant-box hidden"></div>

        <!-- Auction Specific Fields (shown when mode_vente === 'enchere') -->
        <div id="publishAuctionFieldsBox" class="auction-config-panel hidden">
          <h4>🔨 Paramètres de l’enchère (Phase 9)</h4>
          <div class="form-grid-3">
            <div>
              <label for="p_auc_step">Pas minimum d’enchère (DT)</label>
              <input id="p_auc_step" name="auction_min_step" type="number" step="0.5" min="0.5" value="<?= e($oldForm['auction_min_step'] ?? '5') ?>">
            </div>
            <div>
              <label for="p_auc_start">Date & heure d’ouverture</label>
              <input id="p_auc_start" name="auction_start_at" type="datetime-local" value="<?= e($oldForm['auction_start_at'] ?? date('Y-m-d\TH:i')) ?>">
            </div>
            <div>
              <label for="p_auc_end">Date & heure de clôture</label>
              <input id="p_auc_end" name="auction_end_at" type="datetime-local" value="<?= e($oldForm['auction_end_at'] ?? date('Y-m-d\TH:i', strtotime('+3 days'))) ?>">
            </div>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="p_stock">Quantité disponible <span class="badge-required">* Requis</span></label>
            <input id="p_stock" name="stock" type="number" step="0.01" min="0" required placeholder="Ex: 100" value="<?= e($oldForm['stock'] ?? '') ?>">
          </div>

          <div>
            <label for="p_qmin">Quantité min. commande</label>
            <input id="p_qmin" name="quantite_min" type="number" step="0.1" min="0.1" value="<?= e($oldForm['quantite_min'] ?? '1') ?>">
          </div>

          <div>
            <label for="p_unite">Unité de mesure <span class="badge-required">* Requis</span></label>
            <select id="p_unite" name="unite" required>
              <?php foreach ($units as $uKey => $uLabel): ?>
                <option value="<?= e($uKey) ?>" <?= (($oldForm['unite'] ?? 'kg') === $uKey) ? 'selected' : '' ?>><?= e($uLabel) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="p_localisation">Gouvernorat <span class="badge-required">* Requis</span></label>
            <select id="p_localisation" name="localisation" required>
              <option value="" disabled <?= empty($oldForm['localisation']) ? 'selected' : '' ?>>Sélectionnez un gouvernorat...</option>
              <?php foreach ($regions as $reg): ?>
                <option value="<?= e($reg) ?>" <?= (($oldForm['localisation'] ?? $user['gouvernorat'] ?? 'Béja') === $reg ? 'selected' : '') ?>><?= e($reg) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="p_delegation">Délégation</label>
            <select id="p_delegation" name="delegation" data-selected="<?= e($oldForm['delegation'] ?? $user['delegation'] ?? '') ?>">
              <option value="">Toute délégation</option>
            </select>
          </div>

          <div>
            <label for="p_telephone">Téléphone / WhatsApp <span class="badge-required">* Requis</span></label>
            <input id="p_telephone" name="telephone" required placeholder="Ex: +216 98 123 456" value="<?= e($oldForm['telephone'] ?? $user['telephone'] ?? '+216 98 450 120') ?>">
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="p_statut_annonce">Statut initial de l’annonce</label>
            <select id="p_statut_annonce" name="statut_annonce">
              <option value="publiee" <?= (($oldForm['statut_annonce'] ?? 'publiee') === 'publiee') ? 'selected' : '' ?>>🟢 Publier immédiatement</option>
              <option value="brouillon" <?= (($oldForm['statut_annonce'] ?? '') === 'brouillon') ? 'selected' : '' ?>>📝 Enregistrer comme brouillon</option>
            </select>
          </div>

          <div>
            <label for="p_dispo">Disponibilité</label>
            <select id="p_dispo" name="disponibilite">
              <option value="disponible" <?= (($oldForm['disponibilite'] ?? 'disponible') === 'disponible') ? 'selected' : '' ?>>En stock / Immédiat</option>
              <option value="reserve" <?= (($oldForm['disponibilite'] ?? '') === 'reserve') ? 'selected' : '' ?>>Réservé / En négociation</option>
              <option value="vendu" <?= (($oldForm['disponibilite'] ?? '') === 'vendu') ? 'selected' : '' ?>>Vendu / Épuisé</option>
            </select>
          </div>

          <div>
            <label for="p_modalites">Modalités retrait / livraison</label>
            <input id="p_modalites" name="modalites_livraison" placeholder="Ex: Retrait à la ferme ou livraison régionale" value="<?= e($oldForm['modalites_livraison'] ?? '') ?>">
          </div>
        </div>

        <div class="logistics-checks-row">
          <label class="checkbox-inline-filter">
            <input type="checkbox" name="retrait_sur_place" value="1" checked>
            <span>✓ Retrait sur place accepté</span>
          </label>
          <label class="checkbox-inline-filter">
            <input type="checkbox" name="livraison_disponible" value="1" <?= !empty($oldForm['livraison_disponible']) ? 'checked' : '' ?>>
            <span>🚚 Livraison disponible</span>
          </label>
        </div>

        <div class="form-group-photo">
          <label for="p_photo">Images du produit <span class="badge-optional">Image principale + galerie jusqu’à 6 photos</span></label>
          <div class="photo-input-wrapper">
            <input type="file" id="p_photo" name="photo" accept="image/jpeg,image/png,image/webp,image/gif" data-preview-img="imagePreviewTarget" data-preview-box="imagePreviewBox">
            <input type="file" id="p_photos" name="photos[]" multiple accept="image/jpeg,image/png,image/webp,image/gif" class="file-input-sm">
            <small class="muted">Formats sécurisés uniquement : JPG, PNG, WEBP, GIF (Max 5 Mo / image).</small>
          </div>
          <div id="imagePreviewBox" class="hidden upload-preview-wrap">
            <img id="imagePreviewTarget" src="" alt="Aperçu photo" class="upload-preview-img">
          </div>
        </div>

        <div class="form-actions">
          <button class="button secondary" type="button" id="btnPreviewProduct">👁️ Aperçu avant publication</button>
          <button class="button" type="submit" id="btnPublishSubmit">Publier sur la Marketplace ↗</button>
          <button class="button light" type="button" data-hide-target="publishFormPanel">Annuler</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <!-- Filter & Tab Hub Toolbar -->
  <div class="market-toolbar panel">
    <div class="platform-tabs-row">
      <div class="platform-tabs" id="platformTabsGroup">
        <button id="tabAllBtn" class="platform-tab active" type="button" data-tab="all" data-market-view="grid">🌐 Catalogue (<?= count($rows) ?>)</button>
        <button id="tabMineBtn" class="platform-tab" type="button" data-tab="mine" data-market-view="grid">👨‍🌾 Mes annonces (<?= (int)($sellerStats['total'] ?? 0) ?>)</button>
        <button id="tabFavBtn" class="platform-tab" type="button" data-tab="fav" data-market-view="grid">❤️ Favoris (<span id="favCount"><?= count($favoriteIds) ?></span>)</button>
        <button id="tabOffersBtn" class="platform-tab" type="button" data-tab="offers" data-market-view="offers">🤝 Offres (<?= count($userOffers) ?>)</button>
        <button id="tabAuctionsBtn" class="platform-tab" type="button" data-tab="auctions" data-market-view="auctions">🔨 Enchères (<?= count($userAuctions) ?>)</button>
        <button id="tabOrdersBtn" class="platform-tab" type="button" data-tab="orders" data-market-view="orders">📋 Commandes (<?= count($userOrders) ?>)</button>
      </div>
      <div class="region-filter-wrapper">
        <select id="marketRegionFilter" class="region-select" aria-label="Filtrer par gouvernorat">
          <option value="all">📍 Tous les gouvernorats (24)</option>
          <?php foreach ($regions as $reg): ?>
            <option value="<?= e($reg) ?>"><?= e($reg) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="toolbar-search-row">
      <label class="search-label flex-grow">
        Rechercher dans le catalogue
        <input type="search" id="marketSearchInput" placeholder="Rechercher par produit, variété, agriculteur, gouvernorat…">
      </label>
      <div class="view-toggles">
        <button id="viewGridBtn" class="toggle-btn active" type="button" data-market-view="grid">▦ Grille</button>
        <button id="viewTableBtn" class="toggle-btn" type="button" data-market-view="table">▤ Tableau</button>
        <button id="viewOffersBtn" class="toggle-btn" type="button" data-market-view="offers">🤝 Offres (<?= $pendingOffersCount ?>)</button>
        <button id="viewAuctionsBtn" class="toggle-btn" type="button" data-market-view="auctions">🔨 Enchères (<?= $activeAuctionsCount ?>)</button>
        <button id="viewOrdersBtn" class="toggle-btn" type="button" data-market-view="orders">📋 Commandes (<?= count($userOrders) ?>)</button>
      </div>
    </div>

    <div class="market-filters-row-2">
      <select id="marketSortSelect" class="filter-select-sm" aria-label="Trier les résultats">
        <option value="recent">🕒 Plus récents</option>
        <option value="price_asc">💰 Prix croissant (DT)</option>
        <option value="price_desc">💎 Prix décroissant (DT)</option>
        <option value="stock_desc">📦 Stock disponible</option>
      </select>

      <select id="marketSubcatFilter" class="filter-select-sm" aria-label="Filtrer par type de produit">
        <option value="all">🔖 Tous les types</option>
      </select>

      <select id="marketAvailabilityFilter" class="filter-select-sm" aria-label="Filtrer par disponibilité">
        <option value="all">🏷️ Tous les statuts</option>
        <option value="disponible">🟢 En stock uniquement</option>
        <option value="reserve">🟡 Réservé</option>
        <option value="vendu">⚪ Vendu</option>
      </select>

      <div class="price-filter-group">
        <span>Prix :</span>
        <input type="number" id="priceMinInput" placeholder="Min DT" min="0" step="0.5" class="price-filter-input" aria-label="Prix minimum">
        <span>à</span>
        <input type="number" id="priceMaxInput" placeholder="Max DT" min="0" step="0.5" class="price-filter-input" aria-label="Prix maximum">
      </div>

      <button type="button" class="btn-reset-filters" data-reset-filters>✕ Réinitialiser</button>
    </div>

    <div class="category-filters-container">
      <span class="filter-heading">Catégories principales :</span>
      <div class="category-pills" id="categoryPillsList">
        <button class="cat-pill active" type="button" data-cat="all">Toutes</button>
        <?php foreach ($categories as $catName => $catInfo): ?>
          <button class="cat-pill" type="button" data-cat="<?= e($catName) ?>"><?= e($catInfo['icon']) ?> <?= e($catName) ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="subcat-pills-bar hidden" id="backSubcatPillsWrap">
      <span class="subcat-pill-prefix" id="backSubcatPillsPrefix"></span>
      <div class="category-pills" id="backSubcatPillsList"></div>
    </div>
  </div>

  <!-- Product Cards Grid View -->
  <div id="marketGridView" class="product-cards-grid">
    <?php if (!$rows): ?>
      <div class="empty-state panel full-width">
        <span class="module-icon">▧</span>
        <h3>Aucun produit disponible.</h3>
        <p>Publiez votre première annonce agricole ou équipement en cliquant sur « + Publier un produit ».</p>
      </div>
    <?php else: ?>
      <?php foreach ($rows as $product): ?>
        <?php
          $pNom = $product['Produit'] ?? $product['nom'] ?? 'Produit';
          $pCat = $product['Catégorie'] ?? $product['categorie'] ?? 'Produits agricoles';
          $pSubCat = $product['sous_categorie'] ?? '';
          $pCustomType = $product['type_personnalise'] ?? '';
          $pHierarchy = product_hierarchy_label($product, false, ' · ');
          $pDesc = $product['Description'] ?? $product['description'] ?? '';
          $pPrix = (float)($product['Prix (DT)'] ?? $product['prix'] ?? 0);
          $pStock = (float)($product['Stock'] ?? $product['stock'] ?? 0);
          $pUnite = $product['Unité'] ?? $product['unite'] ?? 'kg';
          $pVendeur = $product['Vendeur'] ?? 'Agriculteur Partenaire';
          $pRoleVendeur = $product['Role_Vendeur'] ?? 'agriculteur';
          $pTelephone = $product['Telephone'] ?? '+216 98 450 120';
          $pLocalisation = $product['gouvernorat'] ?? $product['Localisation'] ?? 'Béja';
          $pDel = $product['delegation'] ?? '';
          $pDatePub = $product['Date_Publication'] ?? 'Aujourd\'hui';
          $pIdFarmer = $product['id_agriculteur'] ?? null;
          $pIdProduit = (int)($product['id_produit'] ?? 0);
          $pModeVente = $product['mode_vente'] ?? 'prix_fixe';
          $pListingStatus = $product['statut_annonce'] ?? 'publiee';
          $pVues = (int)($product['vues'] ?? 0);
          $pVerified = !empty($product['est_verifie_vendeur']);
          $imageUrl = product_image_url($product['Image'] ?? $product['image'] ?? null);
          $pPhotoVendeur = user_avatar_url($product['Photo_Vendeur'] ?? $product['photo'] ?? null);
          $isOwner = ($pIdFarmer && (int)$pIdFarmer === $currentUserId);
          $canManage = $isOwner || $currentUserRole === 'administrateur';
          $pDispo = $product['Disponibilite'] ?? ($pStock > 0 ? 'disponible' : 'vendu');
          $dispoMeta = $availabilities[$pDispo] ?? $availabilities['disponible'];
          $listMeta = $listingStatuses[$pListingStatus] ?? $listingStatuses['publiee'];
          $modeMeta = $sellingModes[$pModeVente] ?? $sellingModes['prix_fixe'];
          $isFav = in_array($pIdProduit, $favoriteIds, true);
          $prodOfferCount = $activeOffersByProd[$pIdProduit] ?? 0;

          $cleanPhone = format_whatsapp_phone($pTelephone);
          $waUrl = whatsapp_inquiry_url($pTelephone, $pNom, $pVendeur, $pPrix, $pUnite);

          $productComments = $allComments[$pIdProduit] ?? [];
          $numComments = $commentsCounts[$pIdProduit] ?? count($productComments);
          $formattedComments = array_map(fn($c) => [
              'id'      => (int)($c['id_commentaire'] ?? 0),
              'auteur'  => (string)($c['auteur'] ?? 'Membre ECOAGRI'),
              'role'    => (string)($c['role_auteur'] ?? 'acheteur'),
              'photo'   => user_avatar_url($c['photo_auteur'] ?? null),
              'contenu' => (string)($c['contenu'] ?? ''),
              'note'    => isset($c['note']) && $c['note'] !== null && $c['note'] !== '' ? (int)$c['note'] : null,
              'date'    => (string)($c['date_creation'] ?? ''),
              'id_user' => (int)($c['id_user'] ?? 0),
          ], $productComments);

          $productJson = htmlspecialchars(json_encode([
              'id'               => $pIdProduit,
              'nom'              => $pNom,
              'categorie'        => $pCat,
              'sous_categorie'   => $pSubCat,
              'type_personnalise'=> $pCustomType,
              'hierarchy'        => $pHierarchy,
              'description'      => $pDesc,
              'prix'           => $pPrix,
              'stock'          => $pStock,
              'unite'          => $pUnite,
              'mode_vente'     => $pModeVente,
              'mode_label'     => $modeMeta['label'],
              'statut_annonce' => $pListingStatus,
              'etat_produit'   => $product['etat_produit'] ?? '',
              'delegation'     => $pDel,
              'attributs'      => $product['attributs'] ?? [],
              'vendeur'        => $pVendeur,
              'role_vendeur'   => $pRoleVendeur,
              'est_verifie'    => $pVerified,
              'telephone'      => $pTelephone,
              'clean_phone'    => $cleanPhone,
              'wa_url'         => $waUrl,
              'localisation'   => $pLocalisation,
              'date'           => $pDatePub,
              'detail_url'     => product_detail_url($pIdProduit),
              'image_url'      => $imageUrl,
              'photo_vendeur'  => $pPhotoVendeur,
              'disponibilite'  => $pDispo,
              'dispo_label'    => $dispoMeta['label'],
              'dispo_badge'    => $dispoMeta['badge'],
              'is_owner'       => $isOwner,
              'comments'       => $formattedComments,
              'num_comments'   => $numComments,
          ]), ENT_QUOTES, 'UTF-8');
          $productJsonById[$pIdProduit] = $productJson;
          $catIcon = $categories[$pCat]['icon'] ?? '▧';
        ?>
        <article class="product-card panel"
                 data-product-card
                 data-id="<?= e($pIdProduit) ?>"
                 data-category="<?= e($pCat) ?>"
                 data-subcat="<?= e($pSubCat) ?>"
                 data-owner="<?= $isOwner ? 'true' : 'false' ?>"
                 data-fav="<?= $isFav ? 'true' : 'false' ?>"
                 data-region="<?= e($pLocalisation) ?>"
                 data-price="<?= e($pPrix) ?>"
                 data-stock="<?= e($pStock) ?>"
                 data-dispo="<?= e($pDispo) ?>"
                 data-date="<?= e($pIdProduit) ?>">

          <div class="product-card-media">
            <?php if (!empty($imageUrl)): ?>
              <img src="<?= e($imageUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img cursor-pointer" data-product-json="<?= $productJson ?>" data-product-action="detail">
            <?php else: ?>
              <div class="product-placeholder-media cursor-pointer" data-product-json="<?= $productJson ?>" data-product-action="detail">
                <span class="product-placeholder-icon"><?= $catIcon ?></span>
              </div>
            <?php endif; ?>

            <button type="button"
                    class="btn-fav <?= $isFav ? 'active' : '' ?>"
                    data-fav-id="<?= e($pIdProduit) ?>"
                    title="Enregistrer dans mes favoris"
                    aria-label="Ajouter <?= e($pNom) ?> aux favoris">
              <?= $isFav ? '❤️' : '🤍' ?>
            </button>
          </div>

          <div class="product-card-body">
            <div class="product-card-top">
              <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
              <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
            </div>

            <div class="modal-badges-row">
              <span class="mini-chip"><?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?></span>
              <?php if ($canManage): ?>
                <span class="mini-chip"><?= $listMeta['icon'] ?> <?= e($listMeta['label']) ?></span>
                <span class="mini-chip">👁️ <?= $pVues ?> vue(s)</span>
                <?php if ($prodOfferCount > 0): ?>
                  <span class="mini-chip mini-chip-warn">🤝 <?= $prodOfferCount ?> offre(s)</span>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <h3 class="product-card-title cursor-pointer" data-product-json="<?= $productJson ?>" data-product-action="detail" title="Voir les détails complets">
              <?= e($pNom) ?>
            </h3>

            <p class="product-card-desc"><?= e($pDesc ?: 'Produit agricole garanti sans intermédiaire.') ?></p>

            <div class="platform-seller-box">
              <?php if ($pPhotoVendeur): ?>
                <img src="<?= e($pPhotoVendeur) ?>" alt="<?= e($pVendeur) ?>" class="seller-avatar-initial avatar-cover">
              <?php else: ?>
                <div class="seller-avatar-initial"><?= strtoupper(substr($pVendeur, 0, 1)) ?></div>
              <?php endif; ?>
              <div class="seller-info">
                <div class="seller-name-row">
                  <strong class="seller-name"><?= e($pVendeur) ?></strong>
                  <?php if ($pVerified): ?>
                    <span class="badge-verified">✓ Vérifié</span>
                  <?php endif; ?>
                </div>
                <div class="seller-meta-row">
                  <span class="seller-meta-item">📍 <?= e($pLocalisation) ?><?= $pDel ? ' · ' . e($pDel) : '' ?></span>
                </div>
              </div>
            </div>

            <button type="button" class="btn-comment-indicator" data-product-json="<?= $productJson ?>" data-product-action="comments">
              💬 <?= $numComments ?> <?= $numComments <= 1 ? 'commentaire / question' : 'commentaires / questions' ?>
            </button>
          </div>

          <div class="product-card-footer">
            <div class="product-price-block">
              <div class="product-card-price">
                <strong><?= e(number_format($pPrix, 2, ',', ' ')) ?> DT</strong>
                <small>/ <?= e($pUnite) ?></small>
              </div>
              <div class="product-card-meta">
                <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
              </div>
            </div>

            <div class="product-actions-group">
              <a class="button small secondary" href="<?= e(product_detail_url($pIdProduit)) ?>" title="Ouvrir la fiche complète">↗ Fiche</a>

              <?php if ($canManage): ?>
                <button type="button" class="button small" data-product-json="<?= $productJson ?>" data-product-action="edit" title="Modifier">✏️ Modifier</button>
                <form method="post" action="<?= e(url('/marketplace/annonce/etat')) ?>" class="delete-form-inline">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="id_produit" value="<?= e($pIdProduit) ?>">
                  <select name="statut_annonce" class="select-compact" onchange="this.form.submit()" aria-label="Changer état de publication">
                    <?php foreach ($listingStatuses as $lsK => $lsInfo): ?>
                      <option value="<?= e($lsK) ?>" <?= $pListingStatus === $lsK ? 'selected' : '' ?>><?= e($lsInfo['label']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
                <form method="post" action="<?= e(url('/marketplace/dupliquer')) ?>" class="delete-form-inline">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="id_produit" value="<?= e($pIdProduit) ?>">
                  <button class="button small light" type="submit" title="Dupliquer">📋</button>
                </form>
                <form method="post" action="<?= e(url('/marketplace/supprimer')) ?>" class="delete-form-inline" data-confirm="Supprimer définitivement cette annonce ?">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="id_produit" value="<?= e($pIdProduit) ?>">
                  <button class="button small danger" type="submit" title="Supprimer">🗑️</button>
                </form>
              <?php else: ?>
                <a class="button small whatsapp btn-wa" href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer">💬</a>
                <button class="button small btn-order" type="button" data-product-json="<?= $productJson ?>" data-product-action="order">Commander ↗</button>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <p id="noMarketResults" hidden class="empty-state panel full-width">
    Aucun produit agricole ne correspond à vos filtres actuels.
  </p>

  <!-- Table View -->
  <div id="marketTableView" class="panel data-panel hidden">
    <?php if ($rows): ?>
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Visuel</th>
              <th>Produit</th>
              <th>Catégorie</th>
              <th>Mode</th>
              <th>Prix (DT)</th>
              <th>Stock</th>
              <th>Vues</th>
              <th>État</th>
              <th class="col-actions-right">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
              <?php
                $tId = (int)($row['id_produit'] ?? 0);
                $tImg = product_image_url($row['Image'] ?? $row['image'] ?? null);
                $tDispo = $row['Disponibilite'] ?? 'disponible';
                $tOwner = ((int)($row['id_agriculteur'] ?? 0) === $currentUserId) ? 'true' : 'false';
                $tMode = $sellingModes[$row['mode_vente'] ?? 'prix_fixe'] ?? $sellingModes['prix_fixe'];
                $tListSt = $listingStatuses[$row['statut_annonce'] ?? 'publiee'] ?? $listingStatuses['publiee'];
              ?>
              <tr data-table-row data-id="<?= e($tId) ?>" data-category="<?= e($row['categorie'] ?? '') ?>" data-subcat="<?= e($row['sous_categorie'] ?? '') ?>" data-region="<?= e($row['gouvernorat'] ?? '') ?>" data-price="<?= e($row['prix'] ?? 0) ?>" data-dispo="<?= e($tDispo) ?>" data-owner="<?= $tOwner ?>" data-fav="<?= in_array($tId, $favoriteIds, true) ? 'true' : 'false' ?>">
                <td>
                  <?php if ($tImg): ?>
                    <img src="<?= e($tImg) ?>" alt="" class="table-thumb-img">
                  <?php else: ?>
                    <span class="table-thumb-placeholder">▧</span>
                  <?php endif; ?>
                </td>
                <td><strong><?= e($row['nom'] ?? '') ?></strong></td>
                <td><?= e(product_hierarchy_label($row, false, ' · ')) ?></td>
                <td><?= e($tMode['short']) ?></td>
                <td><?= e(number_format((float)($row['prix'] ?? 0), 2, ',', ' ')) ?> DT</td>
                <td><?= e($row['stock'] ?? 0) ?> <?= e($row['unite'] ?? '') ?></td>
                <td>👁️ <?= (int)($row['vues'] ?? 0) ?></td>
                <td><span class="badge-dispo <?= e($tListSt['badge']) ?>"><?= e($tListSt['label']) ?></span></td>
                <td class="col-actions-right">
                  <a href="<?= e(product_detail_url($tId)) ?>" class="button small secondary">↗ Ouvrir</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Offers & Negotiations View (Phase 10) -->
  <div id="marketOffersView" class="panel data-panel hidden">
    <div id="offersSection" class="orders-header-row">
      <div>
        <h3 class="orders-heading">🤝 Négociations & Offres de prix <span class="badge-dispo"><?= count($userOffers) ?></span></h3>
        <p class="muted">Consultez les offres reçues sur vos annonces et suivez les propositions que vous avez envoyées.</p>
      </div>
      <button type="button" class="button small secondary" data-market-view="grid">← Retour au catalogue</button>
    </div>

    <?php if (empty($userOffers)): ?>
      <div class="empty-state">
        <span class="module-icon">🤝</span>
        <h3>Aucune négociation en cours.</h3>
        <p class="muted">Sur les annonces marquées « Négociable », les acheteurs peuvent proposer un prix directement.</p>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="responsive-orders-table">
          <thead>
            <tr>
              <th>Offre</th>
              <th>Annonce</th>
              <th>Prix proposé vs Liste</th>
              <th>Quantité</th>
              <th>Interlocuteur</th>
              <th>Statut</th>
              <th class="col-actions-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userOffers as $off): ?>
              <?php
                $offId = (int)$off['id_negociation'];
                $offIsSeller = ((int)$off['id_vendeur'] === $currentUserId) || $currentUserRole === 'administrateur';
                $offIsBuyer = ((int)$off['id_acheteur'] === $currentUserId);
                $offStatus = $off['statut'] ?? 'en_attente';
                $osMeta = $offerStatuses[$offStatus] ?? $offerStatuses['en_attente'];
              ?>
              <tr>
                <td><strong>#<?= $offId ?></strong><br><small class="muted"><?= e(substr((string)$off['date_creation'], 0, 16)) ?></small></td>
                <td>
                  <a href="<?= e(product_detail_url((int)$off['id_produit'])) ?>"><strong><?= e($off['nom_produit']) ?></strong></a>
                  <?php if (!empty($off['message'])): ?>
                    <div class="muted order-note-line">💬 <?= e($off['message']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <strong class="text-green-active"><?= e(number_format((float)$off['prix_propose'], 2, ',', ' ')) ?> DT</strong>
                  <small class="muted">/ <?= e($off['unite']) ?> (liste : <?= e(number_format((float)$off['prix_annonce'], 2, ',', ' ')) ?> DT)</small>
                </td>
                <td><?= e($off['quantite']) ?> <?= e($off['unite']) ?></td>
                <td>
                  <?php if ($offIsSeller): ?>
                    <a href="<?= e(seller_profile_url((int)$off['id_acheteur'])) ?>"><?= e($off['acheteur_nom'] ?? 'Acheteur') ?></a>
                  <?php else: ?>
                    <a href="<?= e(seller_profile_url((int)$off['id_vendeur'])) ?>"><?= e($off['vendeur_nom'] ?? 'Vendeur') ?></a>
                  <?php endif; ?>
                </td>
                <td><span class="badge-dispo <?= e($osMeta['badge']) ?>"><?= $osMeta['icon'] ?> <?= e($osMeta['label']) ?></span></td>
                <td class="col-actions-right">
                  <div class="user-actions user-actions-right">
                    <?php if ($offStatus === 'en_attente' && $offIsSeller): ?>
                      <form method="post" action="<?= e(url('/marketplace/offre/repondre')) ?>" class="delete-form-inline">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_negociation" value="<?= $offId ?>">
                        <input type="hidden" name="decision" value="acceptee">
                        <button type="submit" class="button small btn-compact">✓ Accepter</button>
                      </form>
                      <form method="post" action="<?= e(url('/marketplace/offre/repondre')) ?>" class="delete-form-inline">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_negociation" value="<?= $offId ?>">
                        <input type="hidden" name="decision" value="refusee">
                        <button type="submit" class="button small danger btn-compact">✕ Refuser</button>
                      </form>
                    <?php elseif ($offStatus === 'en_attente' && $offIsBuyer): ?>
                      <form method="post" action="<?= e(url('/marketplace/offre/annuler')) ?>" class="delete-form-inline">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_negociation" value="<?= $offId ?>">
                        <button type="submit" class="button small light btn-compact text-danger">Annuler</button>
                      </form>
                    <?php else: ?>
                      <small class="muted">—</small>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Auctions View (Phase 9) -->
  <div id="marketAuctionsView" class="panel data-panel hidden">
    <div id="auctionsSection" class="orders-header-row">
      <div>
        <h3 class="orders-heading">🔨 Mes enchères (Vendeur & Enchérisseur) <span class="badge-dispo"><?= count($userAuctions) ?></span></h3>
        <p class="muted">Suivez les enchères actives et confirmez l’adjudication après clôture avant de finaliser la vente.</p>
      </div>
      <button type="button" class="button small secondary" data-market-view="grid">← Retour au catalogue</button>
    </div>

    <?php if (empty($userAuctions)): ?>
      <div class="empty-state">
        <span class="module-icon">🔨</span>
        <h3>Aucune enchère active ou suivie.</h3>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="responsive-orders-table">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Offre actuelle</th>
              <th>Nb mises</th>
              <th>Clôture</th>
              <th>Gagnant</th>
              <th>Statut</th>
              <th class="col-actions-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userAuctions as $auc): ?>
              <?php
                $aId = (int)$auc['id_enchere'];
                $aStatus = $auc['statut'] ?? 'active';
                $asMeta = $auctionStatuses[$aStatus] ?? $auctionStatuses['active'];
                $isSellerOrAdmin = ((int)$auc['id_agriculteur'] === $currentUserId) || $currentUserRole === 'administrateur';
                $isWinner = ((int)($auc['id_gagnant'] ?? 0) === $currentUserId);
              ?>
              <tr>
                <td><a href="<?= e(product_detail_url((int)$auc['id_produit'])) ?>"><strong><?= e($auc['nom_produit']) ?></strong></a></td>
                <td><strong class="text-green-active"><?= e(number_format((float)$auc['prix_actuel'], 2, ',', ' ')) ?> DT</strong></td>
                <td><?= (int)$auc['nb_offres'] ?></td>
                <td><?= e($auc['date_fin']) ?></td>
                <td><?= !empty($auc['gagnant_nom']) ? e($auc['gagnant_nom']) : '<span class="muted">—</span>' ?></td>
                <td><span class="badge-dispo <?= e($asMeta['badge']) ?>"><?= $asMeta['icon'] ?> <?= e($asMeta['label']) ?></span></td>
                <td class="col-actions-right">
                  <?php if ($aStatus === 'terminee' && !empty($auc['id_gagnant']) && empty($auc['achat_confirme']) && ($isSellerOrAdmin || $isWinner)): ?>
                    <form method="post" action="<?= e(url('/marketplace/enchere/confirmer-vente')) ?>" class="delete-form-inline">
                      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="id_enchere" value="<?= $aId ?>">
                      <button type="submit" class="button small btn-compact">✓ Confirmer la commande</button>
                    </form>
                  <?php elseif (!empty($auc['achat_confirme'])): ?>
                    <span class="badge-dispo badge-dispo">✓ Vente confirmée</span>
                  <?php else: ?>
                    <a href="<?= e(product_detail_url((int)$auc['id_produit'])) ?>" class="button small secondary btn-compact">Voir ↗</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Orders / Transactions View (Phase 11 & 12) -->
  <div id="marketOrdersView" class="panel data-panel hidden">
    <div id="ordersSection" class="orders-header-row">
      <div>
        <h3 class="orders-heading">
          📋 Commandes & Suivi des transactions (Paiement à la livraison)
          <span class="badge-dispo"><?= count($userOrders) ?></span>
        </h3>
        <p class="muted">Gérez le cycle complet des commandes : confirmation, préparation, prêt pour retrait, expédition, livraison et avis vendeur.</p>
      </div>
      <button type="button" class="button small secondary" data-market-view="grid">← Retour au catalogue</button>
    </div>

    <?php if (empty($userOrders)): ?>
      <div class="empty-state">
        <span class="module-icon">📋</span>
        <h3>Aucune commande pour le moment.</h3>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table class="responsive-orders-table">
          <thead>
            <tr>
              <th>Réf.</th>
              <th>Produit & Paiement</th>
              <th>Quantité / Total</th>
              <th>Contact</th>
              <th>Statut & Historique</th>
              <th class="col-actions-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($userOrders as $ord): ?>
              <?php
                $ordId = (int)($ord['id_commande'] ?? 0);
                $ordProd = $ord['nom_produit'] ?? 'Produit agricole';
                $ordQty = (float)($ord['quantite'] ?? 1);
                $ordUnit = $ord['unite'] ?? 'unités';
                $ordPrice = (float)($ord['prix_unitaire'] ?? 0);
                $ordTotal = (float)($ord['total_estime'] ?? ($ordQty * $ordPrice));
                $ordStatus = $ord['statut'] ?? 'en_attente';
                $ordPhone = $ord['telephone'] ?? '';
                $ordIsBuyer = ((int)($ord['id_acheteur'] ?? 0) === $currentUserId);
                $ordIsSeller = ((int)($ord['id_vendeur'] ?? 0) === $currentUserId);
                $stMeta = $orderStatuses[$ordStatus] ?? $orderStatuses['en_attente'];
                $otherParty = $ordIsBuyer ? ($ord['vendeur_nom'] ?? 'Vendeur') : ($ord['acheteur_nom'] ?? 'Acheteur');
                $canLeaveReview = $ordIsBuyer && $ordStatus === 'livree' && empty($ord['has_review']) && in_array($ordId, $eligibleReviewOrderIds, true);
                $ordHist = $orderHistories[$ordId] ?? [];
              ?>
              <tr>
                <td><strong>#<?= $ordId ?></strong><br><small class="muted"><?= e(substr((string)($ord['date_creation'] ?? ''), 0, 10)) ?></small></td>
                <td>
                  <strong><?= e($ordProd) ?></strong>
                  <div class="muted order-note-line">
                    💵 Paiement à la livraison · <?= ($ord['mode_retrait'] ?? 'retrait_ferme') === 'livraison' ? '🚚 Livraison' : '🚜 Retrait ferme' ?>
                  </div>
                  <?php if (!empty($ord['adresse_livraison'])): ?>
                    <div class="muted order-note-line">📍 <?= e($ord['adresse_livraison']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?= e($ordQty) ?> <?= e($ordUnit) ?><br>
                  <strong class="text-green-active"><?= number_format($ordTotal, 2, ',', ' ') ?> DT</strong>
                </td>
                <td>
                  <strong><?= e($otherParty) ?></strong><br>
                  <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $ordPhone)) ?>" class="phone-link-clean">📞 <?= e(format_phone_display($ordPhone)) ?></a>
                </td>
                <td>
                  <span class="badge-dispo <?= e($stMeta['badge']) ?>"><?= $stMeta['icon'] ?> <?= e($stMeta['label']) ?></span>
                  <?php if (!empty($ordHist)): ?>
                    <div class="muted order-note-line">Dernier : <?= e(end($ordHist)['note'] ?? '') ?></div>
                  <?php endif; ?>
                </td>
                <td class="col-actions-right">
                  <div class="user-actions user-actions-right">
                    <?php if ($ordIsSeller || $currentUserRole === 'administrateur'): ?>
                      <form method="post" action="<?= e(url('/marketplace/commande/statut')) ?>" class="delete-form-inline">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_commande" value="<?= $ordId ?>">
                        <select name="statut" class="select-compact" onchange="this.form.submit()" aria-label="Changer statut commande #<?= $ordId ?>">
                          <?php foreach ($orderStatuses as $sk => $sm): ?>
                            <option value="<?= e($sk) ?>" <?= $ordStatus === $sk ? 'selected' : '' ?>><?= e($sm['label']) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </form>
                    <?php elseif ($ordIsBuyer && $ordStatus === 'en_attente'): ?>
                      <form method="post" action="<?= e(url('/marketplace/commande/statut')) ?>" class="delete-form-inline" data-confirm="Annuler votre commande ?">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_commande" value="<?= $ordId ?>">
                        <input type="hidden" name="statut" value="annulee">
                        <button type="submit" class="button small light btn-compact text-danger">✕ Annuler</button>
                      </form>
                    <?php elseif ($canLeaveReview): ?>
                      <a href="<?= e(seller_profile_url((int)$ord['id_vendeur'])) ?>" class="button small btn-compact">★ Évaluer le vendeur</a>
                    <?php else: ?>
                      <small class="muted">—</small>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php require __DIR__ . '/_marketplace_modals.php'; ?>
  <div id="toastContainer" aria-live="polite"></div>
</section>
