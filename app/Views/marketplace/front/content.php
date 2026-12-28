<?php if ($renderMode === 'layout'): ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="ECOAGRI : votre espace de gestion agricole durable."><title><?= e($title ?? 'Accueil') ?> | ECOAGRI</title><link rel="icon" href="<?= e(asset('images/logo.svg')) ?>" type="image/svg+xml"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=Newsreader:ital,opsz,wght@1,6..72,400;1,6..72,500&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(asset('css/marketplace.css')) ?>"><script src="<?= e(asset('js/marketplace.bundle.js')) ?>" defer></script>

</head>
<body>
  <main id="main">
    <?php foreach ($flashes as $flash): ?>
      <div class="container">
        <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
      </div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
  <footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand" href="<?= e(url('/')) ?>">
        <img src="<?= e(asset('images/logo.svg')) ?>" width="24" height="30" alt="Logo ECOAGRI">
        <span>ecoagri.</span>
      </a>
      <p>La marketplace agricole tunisienne.</p>
    </div>

    <div>
      <strong>Plateforme</strong>
      <a href="<?= e(url('/marketplace')) ?>">Marketplace agricole</a>
      <a href="<?= e(url('/encheres')) ?>">Enchères en direct</a>
    </div>

    <div>
      <strong>Espace membre</strong>
      <?php if (Auth::user()): ?>
        <a href="<?= e(url('/favoris')) ?>">Mes favoris</a>
        <a href="<?= e(url('/notifications')) ?>">Notifications</a>
      <?php else: ?>
        <a href="<?= e(url('/connexion')) ?>">Connexion</a>
        <a href="<?= e(url('/inscription')) ?>">Créer un compte</a>
      <?php endif; ?>
    </div>

  </div>

  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> ECOAGRI · Agriculture durable & circuits courts</span>
    <a href="#">Retour en haut ↑</a>
  </div>
</footer>

</body>
</html>

<?php else: ?>
<?php switch ($currentView): ?>
<?php case 'marketplace_overview': ?>
<?php require dirname(__DIR__, 2) . '/front/includes/public-module-overview.php'; ?>
<?php break; ?>
<?php case 'marketplace': ?>
<?php
  $categories       = $categories ?? [];
  $families         = $families ?? [];
  $regions          = $regions ?? [];
  $delegations      = $delegations ?? [];
  $sellingModes     = $sellingModes ?? [];
  $conditions       = $conditions ?? [];
  $filters          = $filters ?? [];
  $pagination       = $pagination ?? ['total' => count($products ?? []), 'page' => 1, 'total_pages' => 1];
  $favoriteIds      = $favoriteIds ?? [];
  $selectedMainCat  = (string)($selectedMainCat ?? '');
  $selectedSubtypes = is_array($selectedSubtypes ?? null) ? $selectedSubtypes : [];

  $currentSearch  = trim((string)($filters['search'] ?? ''));
  $currentGov     = trim((string)($filters['gouvernorat'] ?? ''));
  $currentDel     = trim((string)($filters['delegation'] ?? ''));
  $currentCat     = trim((string)($filters['categorie'] ?? ''));
  $currentFam     = trim((string)($filters['famille'] ?? ''));
  $currentSub     = trim((string)($filters['sous_categorie'] ?? ''));
  $currentMode    = trim((string)($filters['mode_vente'] ?? ''));
  $currentEtat    = trim((string)($filters['etat_produit'] ?? ''));
  $currentSort    = trim((string)($filters['sort'] ?? 'recent'));
  $currentDatePub = trim((string)($filters['date_pub'] ?? ''));
  $currentRating  = trim((string)($filters['min_rating'] ?? ''));
  $currentPMin    = trim((string)($filters['prix_min'] ?? ''));
  $currentPMax    = trim((string)($filters['prix_max'] ?? ''));
  $currentQMin    = trim((string)($filters['quantite_min'] ?? ''));
  $currentDeliv   = !empty($filters['livraison_disponible']);

  $hasFilters = ($currentSearch !== '' || $currentGov !== '' || $currentDel !== '' || $currentCat !== '' || $currentFam !== '' || $currentSub !== '' || $currentMode !== '' || $currentEtat !== '' || $currentDatePub !== '' || $currentRating !== '' || $currentPMin !== '' || $currentPMax !== '' || $currentQMin !== '' || $currentDeliv || $currentSort !== 'recent');

?>
<section class="container section marketplace-page marketplace-catalog-redesign" id="marketplace-catalogue">
  <header class="mp-header">
    <div class="header-content">
      <div>
        <div class="eyebrow-pill">Marketplace directe ECOAGRI</div>
        <h1 class="page-title"><i class="fas fa-store" aria-hidden="true"></i> Marketplace ECOAGRI</h1>
        <p class="subhead">Achetez et vendez en direct vos produits et ressources agricoles.</p>
      </div>
      <button type="button" class="btn-cart" id="cartBtn" aria-controls="cartModal" aria-expanded="false">
        <i class="fas fa-shopping-cart" aria-hidden="true"></i> Panier
        <span class="cart-badge" id="cartCount">0</span>
      </button>
    </div>
  </header>

  <!-- 4 Main Categories Quick Tabs -->
  <div class="family-pills-bar category-bar" id="frontMainCategoryPills">
    <a class="cat-pill <?= $selectedMainCat === '' ? 'active' : '' ?>" href="<?= e(marketplace_query_url([], ['famille', 'categorie', 'sous_categorie', 'page'])) ?>">Toutes les catégories</a>
    <?php foreach ($categories as $catName => $catInfo): ?>
      <?php $isCatSelected = ($selectedMainCat === $catName); ?>
      <a class="cat-pill <?= $isCatSelected ? 'active' : '' ?>"
         data-main-cat="<?= e($catName) ?>"
         href="<?= e(marketplace_query_url(['categorie' => $catName, 'page' => 1], ['famille', 'sous_categorie'])) ?>">
        <?= e($catInfo['icon']) ?> <?= e($catName) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Step 2: Second Category / Product Type Drilldown Pills (shown once a main category is chosen) -->
  <div class="subcat-pills-bar <?= $selectedMainCat === '' ? 'hidden' : '' ?>" id="frontSubcatPillsBar" aria-label="Filtrer par type de produit">
    <?php if ($selectedMainCat !== ''): ?>
      <span class="subcat-pill-prefix" id="frontSubcatPillsLabel"><?= e($categories[$selectedMainCat]['icon'] ?? '🔖') ?> <?= e($selectedMainCat) ?> →</span>
      <a class="cat-pill cat-pill-sub <?= $currentSub === '' ? 'active' : '' ?>"
         href="<?= e(marketplace_query_url(['categorie' => $selectedMainCat, 'page' => 1], ['famille', 'sous_categorie'])) ?>">
        Tous les types
      </a>
      <?php foreach ($selectedSubtypes as $sc): ?>
        <a class="cat-pill cat-pill-sub <?= strcasecmp($currentSub, $sc) === 0 ? 'active' : '' ?>"
           href="<?= e(marketplace_query_url(['categorie' => $selectedMainCat, 'sous_categorie' => $sc, 'page' => 1], ['famille'])) ?>">
          <?= e($sc) ?>
        </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Advanced Multi-Filter SQL Search Form -->
  <form method="get" action="<?= e(url('/marketplace/catalogue')) ?>" class="panel market-toolbar filter-panel" id="frontMarketplaceFilterForm" data-delegations="<?= e(json_encode($delegations, JSON_UNESCAPED_UNICODE)) ?>" data-categories="<?= e(json_encode($categories, JSON_UNESCAPED_UNICODE)) ?>">
    <input type="hidden" name="route" value="/marketplace/catalogue">

    <div class="toolbar-search-row row-top">
      <label class="search-label flex-grow">
        Produit, mot-clé ou vendeur
        <input type="search" name="search" value="<?= e($currentSearch) ?>" placeholder="Ex: tomates, huile d'olive, tracteur, ovins, grignons...">
      </label>

      <div>
        <label class="search-label">
          Gouvernorat
          <select name="gouvernorat" id="frontFilterGov" class="region-select">
            <option value="">📍 Tous les gouvernorats (24)</option>
            <?php foreach ($regions as $reg): ?>
              <option value="<?= e($reg) ?>" <?= strcasecmp($currentGov, $reg) === 0 ? 'selected' : '' ?>><?= e($reg) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>

      <div>
        <label class="search-label">
          Délégation
          <select name="delegation" id="frontFilterDel" class="region-select" data-selected="<?= e($currentDel) ?>">
            <option value="">Toutes les délégations</option>
            <?php if ($currentGov !== '' && !empty($delegations[$currentGov])): ?>
              <?php foreach ($delegations[$currentGov] as $del): ?>
                <option value="<?= e($del) ?>" <?= strcasecmp($currentDel, $del) === 0 ? 'selected' : '' ?>><?= e($del) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </label>
      </div>
    </div>

    <div class="advanced-filters-grid">
      <label class="search-label">
        Catégorie principale
        <select name="categorie" id="frontFilterCat">
          <option value="">Toutes les catégories</option>
          <?php foreach ($categories as $catName => $catInfo): ?>
            <option value="<?= e($catName) ?>" <?= $selectedMainCat === $catName ? 'selected' : '' ?>>
              <?= e($catInfo['icon']) ?> <?= e($catName) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label class="search-label">
        Type de produit
        <select name="sous_categorie" id="frontFilterSubCat" data-selected="<?= e($currentSub) ?>" <?= $selectedMainCat === '' ? 'disabled' : '' ?>>
          <?php if ($selectedMainCat !== ''): ?>
            <option value="">Tous les types (<?= e($selectedMainCat) ?>)</option>
            <?php foreach ($selectedSubtypes as $sc): ?>
              <option value="<?= e($sc) ?>" <?= strcasecmp($currentSub, $sc) === 0 ? 'selected' : '' ?>><?= e($sc) ?></option>
            <?php endforeach; ?>
          <?php else: ?>
            <option value="">Choisissez d’abord une catégorie...</option>
          <?php endif; ?>
        </select>
      </label>

      <label class="search-label">
        Mode de vente
        <select name="mode_vente">
          <option value="">Tous modes</option>
          <?php foreach ($sellingModes as $mKey => $mInfo): ?>
            <option value="<?= e($mKey) ?>" <?= $currentMode === $mKey ? 'selected' : '' ?>><?= e($mInfo['icon']) ?> <?= e($mInfo['short']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label class="search-label">
        État
        <select name="etat_produit">
          <option value="">Tous états</option>
          <?php foreach ($conditions as $cond): ?>
            <option value="<?= e($cond) ?>" <?= $currentEtat === $cond ? 'selected' : '' ?>><?= e($cond) ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label class="search-label">
        Prix min (DT)
        <input type="number" name="prix_min" min="0" step="0.5" value="<?= e($currentPMin) ?>" placeholder="0">
      </label>

      <label class="search-label">
        Prix max (DT)
        <input type="number" name="prix_max" min="0" step="0.5" value="<?= e($currentPMax) ?>" placeholder="Max">
      </label>

      <label class="search-label">
        Quantité min disponible
        <input type="number" name="quantite_min" min="0" step="1" value="<?= e($currentQMin) ?>" placeholder="Ex: 10">
      </label>

      <label class="search-label">
        Note min vendeur
        <select name="min_rating">
          <option value="">Toutes notes</option>
          <option value="4" <?= $currentRating === '4' ? 'selected' : '' ?>>4★ et plus</option>
          <option value="3" <?= $currentRating === '3' ? 'selected' : '' ?>>3★ et plus</option>
        </select>
      </label>

      <label class="search-label">
        Publication
        <select name="date_pub">
          <option value="">Toute période</option>
          <option value="24h" <?= $currentDatePub === '24h' ? 'selected' : '' ?>>Dernières 24h</option>
          <option value="7d" <?= $currentDatePub === '7d' ? 'selected' : '' ?>>7 derniers jours</option>
          <option value="30d" <?= $currentDatePub === '30d' ? 'selected' : '' ?>>30 derniers jours</option>
        </select>
      </label>

      <label class="search-label">
        Trier par
        <select name="sort">
          <option value="recent" <?= $currentSort === 'recent' ? 'selected' : '' ?>>Plus récents</option>
          <option value="price_asc" <?= $currentSort === 'price_asc' ? 'selected' : '' ?>>Prix croissant</option>
          <option value="price_desc" <?= $currentSort === 'price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
          <option value="ending_soon" <?= $currentSort === 'ending_soon' ? 'selected' : '' ?>>Enchères se terminant bientôt</option>
        </select>
      </label>
    </div>

    <div class="market-filters-row-2 filter-footer">
      <label class="checkbox-inline-filter checkbox-label">
        <input type="checkbox" name="livraison_disponible" value="1" <?= $currentDeliv ? 'checked' : '' ?>>
        <span>🚚 Livraison disponible uniquement</span>
      </label>

      <div class="toolbar-actions-row">
        <button type="submit" class="button small btn-apply">Appliquer les filtres <span class="arrow-ico" aria-hidden="true">↗</span></button>
        <?php if ($hasFilters): ?>
          <a href="<?= e(url('/marketplace/catalogue')) ?>" class="button small light">✕ Réinitialiser</a>
        <?php endif; ?>
      </div>
    </div>
  </form>

  <div class="main-layout">
    <aside class="product-aside">
      <div class="card">
        <div class="card-title"><i class="fas fa-plus-circle" aria-hidden="true"></i> Publier une annonce</div>
        <?php if ($user && in_array(($user['nom_role'] ?? ''), ['agriculteur', 'administrateur'], true)): ?>
          <form id="productForm" method="post" action="<?= e(url('/marketplace/publier')) ?>">
            <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
            <div class="field">
              <label for="pTitle">Titre de l’annonce</label>
              <input type="text" id="pTitle" name="nom" maxlength="120" placeholder="Ex. Blé dur de qualité" required>
            </div>
            <div class="field">
              <label for="pCategory">Catégorie</label>
              <select id="pCategory" name="categorie" required>
                <option value="" selected disabled>— Sélectionner —</option>
                <?php foreach ($categories as $catName => $catInfo): ?>
                  <option value="<?= e($catName) ?>"><?= e($catName) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field-row">
              <div class="field">
                <label for="pPrice">Prix (DT)</label>
                <input type="number" id="pPrice" name="prix" min="0.01" step="0.01" placeholder="Ex. 120" required>
              </div>
              <div class="field">
                <label for="pUnit">Unité</label>
                <select id="pUnit" name="unite" required>
                  <option value="kg">kg</option>
                  <option value="tonne">tonne</option>
                  <option value="unité">unité</option>
                  <option value="lot">lot</option>
                </select>
              </div>
            </div>
            <div class="field">
              <label for="pQuantity">Quantité disponible</label>
              <input type="number" id="pQuantity" name="stock" min="0.01" step="0.01" placeholder="Ex. 500" required>
            </div>
            <div class="field">
              <label for="pSeller">Vendeur</label>
              <input type="text" id="pSeller" value="<?= e($user['nom'] ?? '') ?>" readonly>
            </div>
            <div class="field">
              <label for="pLocation">Localisation</label>
              <input type="text" id="pLocation" name="localisation" maxlength="100" placeholder="Ex. Sfax" required>
            </div>
            <button type="submit" class="btn-primary"><i class="fas fa-bullhorn" aria-hidden="true"></i> Envoyer l’annonce</button>
            <p class="muted listing-review-note">Votre annonce sera publiée immédiatement après son enregistrement.</p>
          </form>
        <?php elseif (!$user): ?>
          <p>Connectez-vous comme agriculteur pour publier vos produits.</p>
          <a class="button" href="<?= e(url('/connexion')) ?>">Se connecter ↗</a>
        <?php else: ?>
          <p>La publication d’annonces est réservée aux agriculteurs.</p>
        <?php endif; ?>

        <?php if (!empty($myListings)): ?>
          <div class="seller-listings">
            <h3>Mes annonces récentes</h3>
            <ul class="seller-listings-list">
              <?php foreach ($myListings as $listing): ?>
                <?php
                  $listingStatus = (string)($listing['statut'] ?? '');
                  $listingAnnouncementStatus = (string)($listing['statut_annonce'] ?? '');
                  $listingStatusLabel = match (true) {
                      $listingStatus === 'en_attente' => 'En attente de validation',
                      $listingStatus === 'refuse' => 'Refusée',
                      $listingAnnouncementStatus === 'brouillon' => 'Brouillon',
                      $listingAnnouncementStatus === 'reservee' => 'Réservée',
                      $listingAnnouncementStatus === 'vendue' => 'Vendue',
                      $listingAnnouncementStatus === 'archivee' => 'Archivée',
                      default => 'Publiée',
                  };
                  $listingStatusClass = $listingStatus === 'en_attente' || $listingStatus === 'refuse'
                      ? 'seller-listing-status-pending'
                      : 'seller-listing-status-published';
                ?>
                <li class="seller-listing-row">
                  <a href="<?= e(product_detail_url((int)($listing['id_produit'] ?? 0))) ?>">
                    <?= e($listing['nom'] ?? 'Annonce sans titre') ?>
                  </a>
                  <span class="seller-listing-status <?= e($listingStatusClass) ?>"><?= e($listingStatusLabel) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
            <p class="muted listing-review-note">Les annonces en attente ne sont visibles que par vous et ne paraissent pas encore dans le catalogue public.</p>
          </div>
        <?php elseif ($user && in_array(($user['nom_role'] ?? ''), ['agriculteur', 'administrateur'], true)): ?>
          <div class="seller-listings">
            <h3>Mes annonces</h3>
            <p class="muted">Aucune annonce créée pour le moment.</p>
          </div>
        <?php endif; ?>
      </div>
    </aside>
    <div class="products-section">

  <!-- Result Summary -->
  <div class="results-summary-bar results-count">
    <span class="muted">
      <strong><?= (int)($pagination['total'] ?? count($products)) ?></strong> annonce(s) trouvée(s)
      <?= ($pagination['total_pages'] ?? 1) > 1 ? '· Page ' . (int)$pagination['page'] . ' sur ' . (int)$pagination['total_pages'] : '' ?>
    </span>
  </div>

  <!-- Product Grid -->
  <?php if (empty($products)): ?>
    <div class="empty-state panel full-width empty-state-spaced empty-card">
      <span class="module-icon empty-icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <rect x="3" y="3" width="18" height="18" rx="2"/>
          <line x1="3" y1="15" x2="21" y2="9"/>
        </svg>
      </span>
      <h3>Aucune annonce ne correspond à vos critères actuels.</h3>
      <p class="muted">Essayez d’assouplir la fourchette de prix, la délégation ou explorez toutes les catégories ECOAGRI.</p>
      <a class="button small" href="<?= e(url('/marketplace/catalogue')) ?>">Réinitialiser tous les filtres ↗</a>
    </div>
  <?php else: ?>
    <div class="product-cards-grid listings-grid toolbar-spaced">
      <?php foreach ($products as $product): ?>
        <?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects a product data array, $categories, $sellingModes, and $favoriteIds.
 */
$pId         = (int)($product['id_produit'] ?? 0);
$pNom        = (string)($product['nom'] ?? $product['Produit'] ?? 'Produit');
$pCat        = (string)($product['categorie'] ?? $product['Catégorie'] ?? 'Produits agricoles');
$pSubCat     = (string)($product['sous_categorie'] ?? '');
$pCustomType = (string)($product['type_personnalise'] ?? '');
$pHierarchy  = product_hierarchy_label($product, false, ' · ');
$pDesc       = (string)($product['description'] ?? $product['Description'] ?? '');
$pMode       = (string)($product['mode_vente'] ?? 'prix_fixe');
$pStock      = (float)($product['stock'] ?? $product['Stock'] ?? 0);
$pUnite      = (string)($product['unite'] ?? $product['Unité'] ?? 'kg');
$pVendeurId  = (int)($product['id_agriculteur'] ?? 0);
$pVendeur    = (string)($product['vendeur'] ?? $product['Vendeur'] ?? 'Producteur');
$pGov        = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
$pDel        = (string)($product['delegation'] ?? '');
$pLocLabel   = $pDel !== '' ? "{$pGov} · {$pDel}" : $pGov;
$pImgUrl     = product_image_url($product['image'] ?? $product['Image'] ?? null);
$pDispo      = (string)($product['disponibilite'] ?? $product['Disponibilite'] ?? 'disponible');
$pVerified   = !empty($product['est_verifie_vendeur']);
$pRating     = (float)($product['note_vendeur'] ?? 0);
$pReviewCnt  = (int)($product['nb_avis_vendeur'] ?? 0);
$pLivraison  = !empty($product['livraison_disponible']);
$pEtat       = (string)($product['etat_produit'] ?? '');
$pAuction    = is_array($product['enchere'] ?? null) ? $product['enchere'] : null;

$pPrixDisplay = ($pMode === 'enchere' && $pAuction)
    ? (float)$pAuction['prix_actuel']
    : (float)($product['prix'] ?? $product['Prix (DT)'] ?? 0);

$catIcon     = $categories[$pCat]['icon'] ?? '▧';
$modeMeta    = $sellingModes[$pMode] ?? ['short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'];
$availList   = $availabilities ?? [];
$dispoMeta   = $availList[$pDispo] ?? ['badge' => 'badge-dispo', 'icon' => '🟢', 'short' => ucfirst($pDispo)];
$isFav       = in_array($pId, $favoriteIds ?? [], true);
$detailUrl   = product_detail_url($pId);
$sellerUrl   = seller_profile_url($pVendeurId);
$csrfToken   = Session::csrfToken();
$currentUri  = '/' . ltrim((string)($currentUri ?? '/marketplace/catalogue'), '/');
?>
<article class="product-card panel">
  <div class="product-card-media">
    <a href="<?= e($detailUrl) ?>" class="product-media-link" aria-label="<?= e($pNom) ?>">
      <?php if (!empty($pImgUrl)): ?>
        <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img">
      <?php else: ?>
        <div class="product-placeholder-media">
          <span class="product-placeholder-icon" aria-hidden="true"><?= $catIcon ?></span>
        </div>
      <?php endif; ?>
    </a>

    <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="id_produit" value="<?= $pId ?>">
      <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">
      <button type="submit"
              class="btn-fav <?= $isFav ? 'active' : '' ?>"
              data-fav-toggle="<?= $pId ?>"
              aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
              title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
        <?= $isFav ? '❤️' : '🤍' ?>
      </button>
    </form>

    <span class="product-mode-overlay <?= e($modeMeta['badge']) ?>">
      <?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?>
    </span>
  </div>

  <div class="product-card-body">
    <div class="product-card-top">
      <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
      <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
    </div>

    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($pNom) ?></a>
    </h3>

    <p class="product-card-desc"><?= e(safe_truncate($pDesc ?: 'Offre agricole directe producteur sur ECOAGRI.', 110)) ?></p>

    <div class="product-mini-chips">
      <?php if ($pEtat !== ''): ?>
        <span class="mini-chip">État : <?= e($pEtat) ?></span>
      <?php endif; ?>
      <?php if ($pLivraison): ?>
        <span class="mini-chip mini-chip-green">🚚 Livraison</span>
      <?php endif; ?>
      <?php if ($pMode === 'enchere' && $pAuction && !empty($pAuction['date_fin'])): ?>
        <span class="mini-chip mini-chip-warn" data-countdown="<?= e($pAuction['date_fin']) ?>" data-server-now="<?= e(date('Y-m-d H:i:s')) ?>">
          ⏳ Clôture : <?= e(substr((string)$pAuction['date_fin'], 0, 16)) ?>
        </span>
      <?php endif; ?>
    </div>

    <a href="<?= e($sellerUrl) ?>" class="platform-seller-box seller-link-box">
      <div class="seller-avatar-initial"><?= e(strtoupper(substr($pVendeur, 0, 1))) ?></div>
      <div class="seller-info">
        <div class="seller-name-row">
          <strong class="seller-name"><?= e($pVendeur) ?></strong>
          <?php if ($pVerified): ?>
            <span class="badge-verified">✓ Vérifié</span>
          <?php endif; ?>
        </div>
        <div class="seller-meta-row">
          <span class="seller-meta-item">📍 <?= e($pLocLabel) ?></span>
          <?php if ($pReviewCnt > 0): ?>
            <span class="seller-meta-item">★ <?= e(number_format($pRating, 1)) ?> (<?= $pReviewCnt ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  </div>

  <div class="product-card-footer">
    <div class="product-price-block">
      <div class="product-card-price">
        <strong><?= e(number_format($pPrixDisplay, 2, ',', ' ')) ?> DT</strong>
        <small><?= $pMode === 'location' ? '/ jour' : '/ ' . e($pUnite) ?></small>
      </div>
      <div class="product-card-meta">
        <?php if ($pMode === 'enchere' && $pAuction): ?>
          <span><?= (int)($pAuction['nb_offres'] ?? 0) ?> enchère(s)</span>
        <?php else: ?>
          <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($pMode !== 'enchere' && $pStock > 0): ?>
      <button type="button"
              class="btn-add-cart"
              data-add-to-cart
              data-product-id="<?= $pId ?>"
              data-title="<?= e($pNom) ?>"
              data-price="<?= e((string)$pPrixDisplay) ?>"
              data-unit="<?= e($pUnite) ?>"
              data-stock="<?= e((string)$pStock) ?>"
              data-min-quantity="<?= e((string)($product['quantite_min'] ?? 1)) ?>">
        <i class="fas fa-cart-plus" aria-hidden="true"></i> Ajouter au panier
      </button>
    <?php endif; ?>

    <a class="button small" href="<?= e($detailUrl) ?>">
      <?php
        echo match ($pMode) {
            'enchere'    => 'Enchérir ↗',
            'negociable' => 'Faire offre ↗',
            'location'   => 'Louer ↗',
            default      => 'Voir l’offre ↗',
        };
      ?>
    </a>
  </div>
</article>

      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
      <nav class="pagination-bar" aria-label="Pagination du catalogue">
        <?php $curPage = (int)$pagination['page']; $totPages = (int)$pagination['total_pages']; ?>
        <?php if ($curPage > 1): ?>
          <a class="button small light" href="<?= e(marketplace_query_url(['page' => $curPage - 1])) ?>">← Précédente</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totPages; $i++): ?>
          <a class="page-pill <?= $i === $curPage ? 'active' : '' ?>" href="<?= e(marketplace_query_url(['page' => $i])) ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>

        <?php if ($curPage < $totPages): ?>
          <a class="button small light" href="<?= e(marketplace_query_url(['page' => $curPage + 1])) ?>">Suivante →</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
    </div>
  </div>

  <div id="cartModal" class="cart-modal" role="dialog" aria-modal="true" aria-labelledby="cartModalTitle" aria-hidden="true">
    <div class="modal-content">
      <div class="modal-header">
        <h2 id="cartModalTitle"><i class="fas fa-shopping-cart" aria-hidden="true"></i> Votre panier</h2>
        <button type="button" class="close-btn" id="closeCartBtn" aria-label="Fermer le panier">&times;</button>
      </div>
      <div class="modal-body" id="cartItemsContainer"></div>
      <div class="modal-footer">
        <div class="cart-total">Total estimé : <span id="cartTotalPrice">0,00</span> DT</div>
        <?php if ($user): ?>
          <form id="checkoutForm" method="post" action="<?= e(url('/marketplace/panier/commander')) ?>">
            <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
            <input type="hidden" name="items" id="cartItemsPayload" value="[]">
            <label class="cart-checkout-field">
              Téléphone
              <input type="tel" name="telephone" value="<?= e($user['telephone'] ?? '') ?>" minlength="8" required>
            </label>
            <label class="cart-checkout-field">
              Retrait
              <select name="mode_retrait" id="cartDeliveryMode">
                <option value="retrait_ferme">Retrait à la ferme</option>
                <option value="livraison">Livraison</option>
              </select>
            </label>
            <label class="cart-checkout-field hidden" id="cartAddressField">
              Adresse de livraison
              <input type="text" name="adresse_livraison" id="cartDeliveryAddress" maxlength="255">
            </label>
            <button type="submit" class="btn-primary" id="checkoutBtn"><i class="fas fa-check" aria-hidden="true"></i> Valider la commande</button>
          </form>
        <?php else: ?>
          <a class="button" href="<?= e(url('/connexion')) ?>">Connectez-vous pour commander ↗</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php break; ?>
<?php case 'form': ?>
<?php
$register = (bool)($register ?? false);
$old = is_array($old ?? null) ? $old : [];
$error = $error ?? null;
?>
<section class="container auth-section">
  <div class="auth-story">
    <span class="eyebrow"><span class="status-dot"></span> ECOAGRI MARKETPLACE</span>
    <h1>La terre tunisienne, au cœur des échanges.</h1>
    <p>Publiez vos produits, trouvez des offres et suivez vos transactions sur la Marketplace agricole tunisienne.</p>
    <img src="<?= e(asset('images/landscape.svg')) ?>" alt="Paysage agricole illustré">
  </div>

  <div class="auth-card">
    <span class="eyebrow"><?= $register ? 'REJOIGNEZ ECOAGRI' : 'BON RETOUR' ?></span>
    <h2><?= $register ? 'Créer un compte' : 'Connexion' ?></h2>
    <p><?= $register ? 'Rejoignez la communauté en tant que vendeur agricole ou acheteur.' : 'Connectez-vous à votre espace Marketplace.' ?></p>

    <?php if ($error): ?>
      <p class="flash flash-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(url($register ? '/inscription' : '/connexion')) ?>">
      <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

      <?php if ($register): ?>
        <label for="nom">Nom complet</label>
        <input id="nom" name="nom" type="text" value="<?= e($old['nom'] ?? '') ?>" autocomplete="name" maxlength="100" required>

        <label for="telephone">Téléphone</label>
        <input id="telephone" name="telephone" type="tel" value="<?= e($old['telephone'] ?? '') ?>" autocomplete="tel">

        <label for="role">Type de compte</label>
        <select id="role" name="role" required>
          <option value="">Choisir un profil</option>
          <option value="agriculteur" <?= (($old['role'] ?? '') === 'agriculteur') ? 'selected' : '' ?>>🌱 Agriculteur / Vendeur</option>
          <option value="acheteur" <?= (($old['role'] ?? '') === 'acheteur') ? 'selected' : '' ?>>🛒 Acheteur / Client Marketplace</option>
        </select>
      <?php endif; ?>

      <label for="email">Adresse e-mail</label>
      <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" maxlength="150" required>

      <label for="password">Mot de passe</label>
      <input id="password" name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" minlength="8" maxlength="72" required>

      <?php if ($register): ?>
        <ul class="password-rules" id="password-rules" aria-label="Règles du mot de passe">
          <li data-rule="length">8 à 72 caractères</li>
          <li data-rule="upper">Une majuscule</li>
          <li data-rule="lower">Une minuscule</li>
          <li data-rule="number">Un chiffre</li>
          <li data-rule="symbol">Un symbole</li>
        </ul>

        <label for="password_confirmation">Confirmer le mot de passe</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
      <?php endif; ?>

      <button class="button" type="submit"><?= $register ? 'Créer mon compte' : 'Se connecter' ?> ↗</button>
    </form>

    <p class="auth-switch">
      <?= $register ? 'Vous avez déjà un compte ?' : 'Pas encore de compte ?' ?>
      <a href="<?= e(url($register ? '/connexion' : '/inscription')) ?>"><?= $register ? 'Se connecter' : 'Nous rejoindre' ?></a>
    </p>

    <?php if (!$register): ?>
      <div class="auth-demo-box">
        <strong class="auth-demo-title">Accès démo</strong>
        <div class="auth-demo-pills">
          <a class="button small secondary" href="<?= e(url('/connexion?demo=agriculteur')) ?>">Agriculteur</a>
          <a class="button small secondary" href="<?= e(url('/connexion?demo=acheteur')) ?>">Acheteur</a>
          <a class="button small demo-btn-admin" href="<?= e(url('/connexion?demo=admin')) ?>">Admin</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php break; ?>
<?php case 'auctions': ?>
<?php
  $categories   = $categories ?? [];
  $sellingModes = $sellingModes ?? [];
  $availabilities = $availabilities ?? [];
  $favoriteIds  = $favoriteIds ?? [];
  $activeAuctions = $activeAuctions ?? [];
  $closedAuctions = $closedAuctions ?? [];
?>
<section class="container section marketplace-page">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> ENCHÈRES AGRICOLES EN DIRECT</div>
      <h1>Lots, cheptel & équipements aux enchères.</h1>
    </div>
    <div class="toolbar-actions-row">
      <a class="button small secondary" href="<?= e(url('/marketplace/catalogue?mode_vente=enchere&sort=ending_soon')) ?>">Filtrer dans le catalogue ↗</a>
    </div>
  </div>

  <?php if (empty($activeAuctions)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">🔨</span>
      <h3>Aucune enchère active pour le moment.</h3>
      <p class="muted">Découvrez toutes les offres à prix fixe, négociables ou en location sur la marketplace.</p>
      <a class="button small" href="<?= e(url('/marketplace/catalogue')) ?>">Explorer le catalogue ↗</a>
    </div>
  <?php else: ?>
    <div class="product-cards-grid">
      <?php foreach ($activeAuctions as $product): ?>
        <?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects a product data array, $categories, $sellingModes, and $favoriteIds.
 */
$pId         = (int)($product['id_produit'] ?? 0);
$pNom        = (string)($product['nom'] ?? $product['Produit'] ?? 'Produit');
$pCat        = (string)($product['categorie'] ?? $product['Catégorie'] ?? 'Produits agricoles');
$pSubCat     = (string)($product['sous_categorie'] ?? '');
$pCustomType = (string)($product['type_personnalise'] ?? '');
$pHierarchy  = product_hierarchy_label($product, false, ' · ');
$pDesc       = (string)($product['description'] ?? $product['Description'] ?? '');
$pMode       = (string)($product['mode_vente'] ?? 'prix_fixe');
$pStock      = (float)($product['stock'] ?? $product['Stock'] ?? 0);
$pUnite      = (string)($product['unite'] ?? $product['Unité'] ?? 'kg');
$pVendeurId  = (int)($product['id_agriculteur'] ?? 0);
$pVendeur    = (string)($product['vendeur'] ?? $product['Vendeur'] ?? 'Producteur');
$pGov        = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
$pDel        = (string)($product['delegation'] ?? '');
$pLocLabel   = $pDel !== '' ? "{$pGov} · {$pDel}" : $pGov;
$pImgUrl     = product_image_url($product['image'] ?? $product['Image'] ?? null);
$pDispo      = (string)($product['disponibilite'] ?? $product['Disponibilite'] ?? 'disponible');
$pVerified   = !empty($product['est_verifie_vendeur']);
$pRating     = (float)($product['note_vendeur'] ?? 0);
$pReviewCnt  = (int)($product['nb_avis_vendeur'] ?? 0);
$pLivraison  = !empty($product['livraison_disponible']);
$pEtat       = (string)($product['etat_produit'] ?? '');
$pAuction    = is_array($product['enchere'] ?? null) ? $product['enchere'] : null;

$pPrixDisplay = ($pMode === 'enchere' && $pAuction)
    ? (float)$pAuction['prix_actuel']
    : (float)($product['prix'] ?? $product['Prix (DT)'] ?? 0);

$catIcon     = $categories[$pCat]['icon'] ?? '▧';
$modeMeta    = $sellingModes[$pMode] ?? ['short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'];
$availList   = $availabilities ?? [];
$dispoMeta   = $availList[$pDispo] ?? ['badge' => 'badge-dispo', 'icon' => '🟢', 'short' => ucfirst($pDispo)];
$isFav       = in_array($pId, $favoriteIds ?? [], true);
$detailUrl   = product_detail_url($pId);
$sellerUrl   = seller_profile_url($pVendeurId);
$csrfToken   = Session::csrfToken();
$currentUri  = '/' . ltrim((string)($currentUri ?? '/marketplace/catalogue'), '/');
?>
<article class="product-card panel">
  <div class="product-card-media">
    <a href="<?= e($detailUrl) ?>" class="product-media-link" aria-label="<?= e($pNom) ?>">
      <?php if (!empty($pImgUrl)): ?>
        <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img">
      <?php else: ?>
        <div class="product-placeholder-media">
          <span class="product-placeholder-icon" aria-hidden="true"><?= $catIcon ?></span>
        </div>
      <?php endif; ?>
    </a>

    <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="id_produit" value="<?= $pId ?>">
      <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">
      <button type="submit"
              class="btn-fav <?= $isFav ? 'active' : '' ?>"
              data-fav-toggle="<?= $pId ?>"
              aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
              title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
        <?= $isFav ? '❤️' : '🤍' ?>
      </button>
    </form>

    <span class="product-mode-overlay <?= e($modeMeta['badge']) ?>">
      <?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?>
    </span>
  </div>

  <div class="product-card-body">
    <div class="product-card-top">
      <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
      <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
    </div>

    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($pNom) ?></a>
    </h3>

    <p class="product-card-desc"><?= e(safe_truncate($pDesc ?: 'Offre agricole directe producteur sur ECOAGRI.', 110)) ?></p>

    <div class="product-mini-chips">
      <?php if ($pEtat !== ''): ?>
        <span class="mini-chip">État : <?= e($pEtat) ?></span>
      <?php endif; ?>
      <?php if ($pLivraison): ?>
        <span class="mini-chip mini-chip-green">🚚 Livraison</span>
      <?php endif; ?>
      <?php if ($pMode === 'enchere' && $pAuction && !empty($pAuction['date_fin'])): ?>
        <span class="mini-chip mini-chip-warn" data-countdown="<?= e($pAuction['date_fin']) ?>" data-server-now="<?= e(date('Y-m-d H:i:s')) ?>">
          ⏳ Clôture : <?= e(substr((string)$pAuction['date_fin'], 0, 16)) ?>
        </span>
      <?php endif; ?>
    </div>

    <a href="<?= e($sellerUrl) ?>" class="platform-seller-box seller-link-box">
      <div class="seller-avatar-initial"><?= e(strtoupper(substr($pVendeur, 0, 1))) ?></div>
      <div class="seller-info">
        <div class="seller-name-row">
          <strong class="seller-name"><?= e($pVendeur) ?></strong>
          <?php if ($pVerified): ?>
            <span class="badge-verified">✓ Vérifié</span>
          <?php endif; ?>
        </div>
        <div class="seller-meta-row">
          <span class="seller-meta-item">📍 <?= e($pLocLabel) ?></span>
          <?php if ($pReviewCnt > 0): ?>
            <span class="seller-meta-item">★ <?= e(number_format($pRating, 1)) ?> (<?= $pReviewCnt ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  </div>

  <div class="product-card-footer">
    <div class="product-price-block">
      <div class="product-card-price">
        <strong><?= e(number_format($pPrixDisplay, 2, ',', ' ')) ?> DT</strong>
        <small><?= $pMode === 'location' ? '/ jour' : '/ ' . e($pUnite) ?></small>
      </div>
      <div class="product-card-meta">
        <?php if ($pMode === 'enchere' && $pAuction): ?>
          <span><?= (int)($pAuction['nb_offres'] ?? 0) ?> enchère(s)</span>
        <?php else: ?>
          <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <a class="button small" href="<?= e($detailUrl) ?>">
      <?php
        echo match ($pMode) {
            'enchere'    => 'Enchérir ↗',
            'negociable' => 'Faire offre ↗',
            'location'   => 'Louer ↗',
            default      => 'Voir l’offre ↗',
        };
      ?>
    </a>
  </div>
</article>

      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($closedAuctions)): ?>
    <div class="discovery-block-gap">
      <div class="section-heading section-heading-spaced">
        <h2>Enchères récemment clôturées</h2>
      </div>
      <div class="product-cards-grid">
        <?php foreach ($closedAuctions as $product): ?>
          <?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects a product data array, $categories, $sellingModes, and $favoriteIds.
 */
$pId         = (int)($product['id_produit'] ?? 0);
$pNom        = (string)($product['nom'] ?? $product['Produit'] ?? 'Produit');
$pCat        = (string)($product['categorie'] ?? $product['Catégorie'] ?? 'Produits agricoles');
$pSubCat     = (string)($product['sous_categorie'] ?? '');
$pCustomType = (string)($product['type_personnalise'] ?? '');
$pHierarchy  = product_hierarchy_label($product, false, ' · ');
$pDesc       = (string)($product['description'] ?? $product['Description'] ?? '');
$pMode       = (string)($product['mode_vente'] ?? 'prix_fixe');
$pStock      = (float)($product['stock'] ?? $product['Stock'] ?? 0);
$pUnite      = (string)($product['unite'] ?? $product['Unité'] ?? 'kg');
$pVendeurId  = (int)($product['id_agriculteur'] ?? 0);
$pVendeur    = (string)($product['vendeur'] ?? $product['Vendeur'] ?? 'Producteur');
$pGov        = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
$pDel        = (string)($product['delegation'] ?? '');
$pLocLabel   = $pDel !== '' ? "{$pGov} · {$pDel}" : $pGov;
$pImgUrl     = product_image_url($product['image'] ?? $product['Image'] ?? null);
$pDispo      = (string)($product['disponibilite'] ?? $product['Disponibilite'] ?? 'disponible');
$pVerified   = !empty($product['est_verifie_vendeur']);
$pRating     = (float)($product['note_vendeur'] ?? 0);
$pReviewCnt  = (int)($product['nb_avis_vendeur'] ?? 0);
$pLivraison  = !empty($product['livraison_disponible']);
$pEtat       = (string)($product['etat_produit'] ?? '');
$pAuction    = is_array($product['enchere'] ?? null) ? $product['enchere'] : null;

$pPrixDisplay = ($pMode === 'enchere' && $pAuction)
    ? (float)$pAuction['prix_actuel']
    : (float)($product['prix'] ?? $product['Prix (DT)'] ?? 0);

$catIcon     = $categories[$pCat]['icon'] ?? '▧';
$modeMeta    = $sellingModes[$pMode] ?? ['short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'];
$availList   = $availabilities ?? [];
$dispoMeta   = $availList[$pDispo] ?? ['badge' => 'badge-dispo', 'icon' => '🟢', 'short' => ucfirst($pDispo)];
$isFav       = in_array($pId, $favoriteIds ?? [], true);
$detailUrl   = product_detail_url($pId);
$sellerUrl   = seller_profile_url($pVendeurId);
$csrfToken   = Session::csrfToken();
$currentUri  = '/' . ltrim((string)($currentUri ?? '/marketplace/catalogue'), '/');
?>
<article class="product-card panel">
  <div class="product-card-media">
    <a href="<?= e($detailUrl) ?>" class="product-media-link" aria-label="<?= e($pNom) ?>">
      <?php if (!empty($pImgUrl)): ?>
        <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img">
      <?php else: ?>
        <div class="product-placeholder-media">
          <span class="product-placeholder-icon" aria-hidden="true"><?= $catIcon ?></span>
        </div>
      <?php endif; ?>
    </a>

    <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="id_produit" value="<?= $pId ?>">
      <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">
      <button type="submit"
              class="btn-fav <?= $isFav ? 'active' : '' ?>"
              data-fav-toggle="<?= $pId ?>"
              aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
              title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
        <?= $isFav ? '❤️' : '🤍' ?>
      </button>
    </form>

    <span class="product-mode-overlay <?= e($modeMeta['badge']) ?>">
      <?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?>
    </span>
  </div>

  <div class="product-card-body">
    <div class="product-card-top">
      <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
      <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
    </div>

    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($pNom) ?></a>
    </h3>

    <p class="product-card-desc"><?= e(safe_truncate($pDesc ?: 'Offre agricole directe producteur sur ECOAGRI.', 110)) ?></p>

    <div class="product-mini-chips">
      <?php if ($pEtat !== ''): ?>
        <span class="mini-chip">État : <?= e($pEtat) ?></span>
      <?php endif; ?>
      <?php if ($pLivraison): ?>
        <span class="mini-chip mini-chip-green">🚚 Livraison</span>
      <?php endif; ?>
      <?php if ($pMode === 'enchere' && $pAuction && !empty($pAuction['date_fin'])): ?>
        <span class="mini-chip mini-chip-warn" data-countdown="<?= e($pAuction['date_fin']) ?>" data-server-now="<?= e(date('Y-m-d H:i:s')) ?>">
          ⏳ Clôture : <?= e(substr((string)$pAuction['date_fin'], 0, 16)) ?>
        </span>
      <?php endif; ?>
    </div>

    <a href="<?= e($sellerUrl) ?>" class="platform-seller-box seller-link-box">
      <div class="seller-avatar-initial"><?= e(strtoupper(substr($pVendeur, 0, 1))) ?></div>
      <div class="seller-info">
        <div class="seller-name-row">
          <strong class="seller-name"><?= e($pVendeur) ?></strong>
          <?php if ($pVerified): ?>
            <span class="badge-verified">✓ Vérifié</span>
          <?php endif; ?>
        </div>
        <div class="seller-meta-row">
          <span class="seller-meta-item">📍 <?= e($pLocLabel) ?></span>
          <?php if ($pReviewCnt > 0): ?>
            <span class="seller-meta-item">★ <?= e(number_format($pRating, 1)) ?> (<?= $pReviewCnt ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  </div>

  <div class="product-card-footer">
    <div class="product-price-block">
      <div class="product-card-price">
        <strong><?= e(number_format($pPrixDisplay, 2, ',', ' ')) ?> DT</strong>
        <small><?= $pMode === 'location' ? '/ jour' : '/ ' . e($pUnite) ?></small>
      </div>
      <div class="product-card-meta">
        <?php if ($pMode === 'enchere' && $pAuction): ?>
          <span><?= (int)($pAuction['nb_offres'] ?? 0) ?> enchère(s)</span>
        <?php else: ?>
          <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <a class="button small" href="<?= e($detailUrl) ?>">
      <?php
        echo match ($pMode) {
            'enchere'    => 'Enchérir ↗',
            'negociable' => 'Faire offre ↗',
            'location'   => 'Louer ↗',
            default      => 'Voir l’offre ↗',
        };
      ?>
    </a>
  </div>
</article>

        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php break; ?>
<?php case 'favorites': ?>
<?php
  $categories   = $categories ?? [];
  $sellingModes = $sellingModes ?? [];
  $availabilities = $availabilities ?? [];
  $favoriteIds  = $favoriteIds ?? [];
?>
<section class="container section marketplace-page">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> SÉLECTION PERSONNELLE</div>
      <h1>Mes produits favoris (<?= count($products) ?>)</h1>
    </div>
    <a class="button small secondary" href="<?= e(url('/marketplace/catalogue')) ?>">Explorer la Marketplace ↗</a>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">❤️</span>
      <h3>Votre liste de favoris est vide.</h3>
      <p class="muted">Cliquez sur le cœur d’une annonce agricole pour la retrouver facilement ici et suivre l’évolution de son prix ou de son enchère.</p>
      <a class="button small" href="<?= e(url('/marketplace/catalogue')) ?>">Découvrir les annonces ↗</a>
    </div>
  <?php else: ?>
    <div class="product-cards-grid">
      <?php foreach ($products as $product): ?>
        <?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects a product data array, $categories, $sellingModes, and $favoriteIds.
 */
$pId         = (int)($product['id_produit'] ?? 0);
$pNom        = (string)($product['nom'] ?? $product['Produit'] ?? 'Produit');
$pCat        = (string)($product['categorie'] ?? $product['Catégorie'] ?? 'Produits agricoles');
$pSubCat     = (string)($product['sous_categorie'] ?? '');
$pCustomType = (string)($product['type_personnalise'] ?? '');
$pHierarchy  = product_hierarchy_label($product, false, ' · ');
$pDesc       = (string)($product['description'] ?? $product['Description'] ?? '');
$pMode       = (string)($product['mode_vente'] ?? 'prix_fixe');
$pStock      = (float)($product['stock'] ?? $product['Stock'] ?? 0);
$pUnite      = (string)($product['unite'] ?? $product['Unité'] ?? 'kg');
$pVendeurId  = (int)($product['id_agriculteur'] ?? 0);
$pVendeur    = (string)($product['vendeur'] ?? $product['Vendeur'] ?? 'Producteur');
$pGov        = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
$pDel        = (string)($product['delegation'] ?? '');
$pLocLabel   = $pDel !== '' ? "{$pGov} · {$pDel}" : $pGov;
$pImgUrl     = product_image_url($product['image'] ?? $product['Image'] ?? null);
$pDispo      = (string)($product['disponibilite'] ?? $product['Disponibilite'] ?? 'disponible');
$pVerified   = !empty($product['est_verifie_vendeur']);
$pRating     = (float)($product['note_vendeur'] ?? 0);
$pReviewCnt  = (int)($product['nb_avis_vendeur'] ?? 0);
$pLivraison  = !empty($product['livraison_disponible']);
$pEtat       = (string)($product['etat_produit'] ?? '');
$pAuction    = is_array($product['enchere'] ?? null) ? $product['enchere'] : null;

$pPrixDisplay = ($pMode === 'enchere' && $pAuction)
    ? (float)$pAuction['prix_actuel']
    : (float)($product['prix'] ?? $product['Prix (DT)'] ?? 0);

$catIcon     = $categories[$pCat]['icon'] ?? '▧';
$modeMeta    = $sellingModes[$pMode] ?? ['short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'];
$availList   = $availabilities ?? [];
$dispoMeta   = $availList[$pDispo] ?? ['badge' => 'badge-dispo', 'icon' => '🟢', 'short' => ucfirst($pDispo)];
$isFav       = in_array($pId, $favoriteIds ?? [], true);
$detailUrl   = product_detail_url($pId);
$sellerUrl   = seller_profile_url($pVendeurId);
$csrfToken   = Session::csrfToken();
$currentUri  = '/' . ltrim((string)($currentUri ?? '/marketplace/catalogue'), '/');
?>
<article class="product-card panel">
  <div class="product-card-media">
    <a href="<?= e($detailUrl) ?>" class="product-media-link" aria-label="<?= e($pNom) ?>">
      <?php if (!empty($pImgUrl)): ?>
        <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img">
      <?php else: ?>
        <div class="product-placeholder-media">
          <span class="product-placeholder-icon" aria-hidden="true"><?= $catIcon ?></span>
        </div>
      <?php endif; ?>
    </a>

    <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="id_produit" value="<?= $pId ?>">
      <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">
      <button type="submit"
              class="btn-fav <?= $isFav ? 'active' : '' ?>"
              data-fav-toggle="<?= $pId ?>"
              aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
              title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
        <?= $isFav ? '❤️' : '🤍' ?>
      </button>
    </form>

    <span class="product-mode-overlay <?= e($modeMeta['badge']) ?>">
      <?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?>
    </span>
  </div>

  <div class="product-card-body">
    <div class="product-card-top">
      <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
      <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
    </div>

    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($pNom) ?></a>
    </h3>

    <p class="product-card-desc"><?= e(safe_truncate($pDesc ?: 'Offre agricole directe producteur sur ECOAGRI.', 110)) ?></p>

    <div class="product-mini-chips">
      <?php if ($pEtat !== ''): ?>
        <span class="mini-chip">État : <?= e($pEtat) ?></span>
      <?php endif; ?>
      <?php if ($pLivraison): ?>
        <span class="mini-chip mini-chip-green">🚚 Livraison</span>
      <?php endif; ?>
      <?php if ($pMode === 'enchere' && $pAuction && !empty($pAuction['date_fin'])): ?>
        <span class="mini-chip mini-chip-warn" data-countdown="<?= e($pAuction['date_fin']) ?>" data-server-now="<?= e(date('Y-m-d H:i:s')) ?>">
          ⏳ Clôture : <?= e(substr((string)$pAuction['date_fin'], 0, 16)) ?>
        </span>
      <?php endif; ?>
    </div>

    <a href="<?= e($sellerUrl) ?>" class="platform-seller-box seller-link-box">
      <div class="seller-avatar-initial"><?= e(strtoupper(substr($pVendeur, 0, 1))) ?></div>
      <div class="seller-info">
        <div class="seller-name-row">
          <strong class="seller-name"><?= e($pVendeur) ?></strong>
          <?php if ($pVerified): ?>
            <span class="badge-verified">✓ Vérifié</span>
          <?php endif; ?>
        </div>
        <div class="seller-meta-row">
          <span class="seller-meta-item">📍 <?= e($pLocLabel) ?></span>
          <?php if ($pReviewCnt > 0): ?>
            <span class="seller-meta-item">★ <?= e(number_format($pRating, 1)) ?> (<?= $pReviewCnt ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  </div>

  <div class="product-card-footer">
    <div class="product-price-block">
      <div class="product-card-price">
        <strong><?= e(number_format($pPrixDisplay, 2, ',', ' ')) ?> DT</strong>
        <small><?= $pMode === 'location' ? '/ jour' : '/ ' . e($pUnite) ?></small>
      </div>
      <div class="product-card-meta">
        <?php if ($pMode === 'enchere' && $pAuction): ?>
          <span><?= (int)($pAuction['nb_offres'] ?? 0) ?> enchère(s)</span>
        <?php else: ?>
          <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <a class="button small" href="<?= e($detailUrl) ?>">
      <?php
        echo match ($pMode) {
            'enchere'    => 'Enchérir ↗',
            'negociable' => 'Faire offre ↗',
            'location'   => 'Louer ↗',
            default      => 'Voir l’offre ↗',
        };
      ?>
    </a>
  </div>
</article>

      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php break; ?>
<?php case 'notifications': ?>
<?php
  $csrfToken = Session::csrfToken();
  $unreadCount = count(array_filter($notifications, static fn(array $n): bool => empty($n['est_lu'])));
?>
<section class="container section marketplace-page">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> ACTIVITÉ MARKETPLACE</div>
      <h1>Notifications & alertes (<?= $unreadCount ?> non lue<?= $unreadCount > 1 ? 's' : '' ?>)</h1>
    </div>
    <?php if ($unreadCount > 0): ?>
      <form method="post" action="<?= e(url('/marketplace/notifications/lire')) ?>">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="return_to" value="/notifications">
        <button type="submit" class="button small secondary">✓ Tout marquer comme lu</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (empty($notifications)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">🔔</span>
      <h3>Aucune notification pour le moment.</h3>
      <p class="muted">Vous recevrez ici les alertes sur vos offres, enchères, commandes et livraisons.</p>
      <a class="button small" href="<?= e(url('/marketplace/catalogue')) ?>">Accéder à la Marketplace ↗</a>
    </div>
  <?php else: ?>
    <div class="panel notifications-list-panel">
      <?php foreach ($notifications as $notif): ?>
        <?php
          $isUnread = empty($notif['est_lu']);
          $nId = (int)($notif['id_notification'] ?? 0);
          $targetLink = (string)($notif['lien'] ?? '/marketplace/catalogue');
        ?>
        <article class="notification-row <?= $isUnread ? 'unread' : '' ?>">
          <div class="notif-main-col">
            <div class="notif-title-line">
              <?php if ($isUnread): ?>
                <span class="badge-dispo badge-reserve">Nouveau</span>
              <?php endif; ?>
              <strong><?= e($notif['titre'] ?? 'Notification') ?></strong>
              <small class="muted"><?= e($notif['date_creation'] ?? '') ?></small>
            </div>
            <p class="muted"><?= e($notif['message'] ?? '') ?></p>
          </div>
          <div class="toolbar-actions-row">
            <a class="button small secondary" href="<?= e(url($targetLink)) ?>">Ouvrir ↗</a>
            <?php if ($isUnread): ?>
              <form method="post" action="<?= e(url('/marketplace/notifications/lire')) ?>" class="form-inline-reset">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_notification" value="<?= $nId ?>">
                <input type="hidden" name="return_to" value="/notifications">
                <button type="submit" class="button small light">Marquer lu</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php break; ?>
<?php case 'product_detail': ?>
<?php
  $pId            = (int)($product['id_produit'] ?? 0);
  $pNom           = (string)($product['nom'] ?? 'Produit');
  $pCat           = (string)($product['categorie'] ?? '');
  $mainProductCat = $pCat;
  $pSubCat        = (string)($product['sous_categorie'] ?? '');
  $pCustomType    = (string)($product['type_personnalise'] ?? '');
  $pFamily        = (string)($product['famille_categorie'] ?? 'produits_agricoles');
  $pDesc          = (string)($product['description'] ?? '');
  $pPrix          = (float)($product['prix'] ?? 0);
  $pMode          = (string)($product['mode_vente'] ?? 'prix_fixe');
  $pStock         = (float)($product['stock'] ?? 0);
  $pMinQty        = (float)($product['quantite_min'] ?? 1);
  $pUnite         = (string)($product['unite'] ?? 'kg');
  $pGov           = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
  $pDel           = (string)($product['delegation'] ?? '');
  $pTel           = (string)($product['telephone'] ?? '+216 98 450 120');
  $pDate          = (string)($product['date_publication'] ?? '');
  $pDispo         = (string)($product['disponibilite'] ?? 'disponible');
  $pListingStatus = (string)($product['statut_annonce'] ?? 'publiee');
  $pEtat          = (string)($product['etat_produit'] ?? '');
  $pLivraison     = !empty($product['livraison_disponible']);
  $pRetrait       = !empty($product['retrait_sur_place']);
  $pModalites     = (string)($product['modalites_livraison'] ?? '');
  $pVues          = (int)($product['vues'] ?? 0);
  $pAttrs         = is_array($product['attributs'] ?? null) ? $product['attributs'] : [];

  $sellerId       = (int)($product['id_agriculteur'] ?? 0);
  $sellerName     = (string)($sellerProfile['nom'] ?? $product['vendeur'] ?? 'Producteur');
  $sellerVerified = !empty($sellerProfile['est_verifie']);
  $sellerRating   = (float)($sellerProfile['avg_rating'] ?? 0);
  $sellerReviewsCnt = (int)($sellerProfile['review_count'] ?? 0);
  $sellerCompleted = (int)($sellerProfile['completed_transactions_count'] ?? 0);

  $currentUser    = Auth::user();
  $currentUserId  = (int)($currentUser['id_user'] ?? 0);
  $csrfToken      = Session::csrfToken();
  $returnTo       = '/marketplace/produit?id=' . $pId;

  $catIcon        = $categories[$pCat]['icon'] ?? '▧';
  $schema         = $familySchemas[$pFamily] ?? [];
  $dispoMeta      = $availabilities[$pDispo] ?? $availabilities['disponible'];
  $modeMeta       = $sellingModes[$pMode] ?? $sellingModes['prix_fixe'];
  $waUrl          = whatsapp_inquiry_url($pTel, $pNom, $sellerName, $pPrix, $pUnite);
  $primaryImgUrl  = !empty($images[0]['chemin_image'])
      ? product_image_url($images[0]['chemin_image'])
      : product_image_url($product['image'] ?? null);
?>
<section class="container section marketplace-page">
  <nav class="breadcrumb-trail" aria-label="Fil d'Ariane">
    <a href="<?= e(url('/marketplace/catalogue')) ?>">← Retour au catalogue</a>
    <?php if ($pCat !== ''): ?>
      <span>/</span>
      <a href="<?= e(url('/marketplace/catalogue?categorie=' . rawurlencode($pCat))) ?>"><?= $catIcon ?> <?= e($pCat) ?></a>
    <?php endif; ?>
    <?php if ($pSubCat !== '' && strcasecmp($pSubCat, $pCat) !== 0): ?>
      <span>/</span>
      <a href="<?= e(url('/marketplace/catalogue?categorie=' . rawurlencode($pCat) . '&sous_categorie=' . rawurlencode($pSubCat))) ?>"><?= e($pSubCat) ?></a>
    <?php endif; ?>
    <?php if ($pCustomType !== '' && strcasecmp($pCustomType, $pSubCat) !== 0): ?>
      <span>/</span>
      <span><?= e($pCustomType) ?></span>
    <?php endif; ?>
  </nav>

  <div class="product-detail-page-grid">
    <!-- Left Column: Multi-Image Gallery & Agricultural Attributes -->
    <div class="detail-left-column">
      <div class="panel detail-gallery-panel">
        <div class="detail-main-image-frame">
          <?php if ($primaryImgUrl): ?>
            <img id="detailGalleryMainImg" src="<?= e($primaryImgUrl) ?>" alt="<?= e($pNom) ?>" class="detail-gallery-main-img">
          <?php else: ?>
            <div class="product-placeholder-media detail-placeholder-tall">
              <span class="product-placeholder-icon"><?= $catIcon ?></span>
            </div>
          <?php endif; ?>

          <?php if ($currentUser): ?>
            <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
              <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="id_produit" value="<?= $pId ?>">
              <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
              <button type="submit" class="btn-fav <?= $isFavorite ? 'active' : '' ?>" data-fav-toggle="<?= $pId ?>" title="Favori">
                <?= $isFavorite ? '❤️' : '🤍' ?>
              </button>
            </form>
          <?php endif; ?>
        </div>

        <?php if (!empty($images)): ?>
          <div class="detail-thumbs-strip">
            <?php foreach ($images as $idx => $img): ?>
              <?php $thumbUrl = product_image_url($img['chemin_image']); ?>
              <?php if ($thumbUrl): ?>
                <div class="detail-thumb-card">
                  <button type="button" class="detail-thumb-btn <?= $idx === 0 ? 'active' : '' ?>" data-gallery-src="<?= e($thumbUrl) ?>">
                    <img src="<?= e($thumbUrl) ?>" alt="<?= e($pNom) ?> photo <?= $idx + 1 ?>">
                  </button>
                </div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Description & Category-Specific Agricultural Attributes -->
      <div class="panel detail-info-panel">
        <h3>Description de l’annonce</h3>
        <p class="detail-description-text"><?= nl2br(e($pDesc)) ?></p>

        <h3>Caractéristiques techniques & agricoles</h3>
        <table class="product-specs-table">
          <tbody>
            <tr><td>Filière / Catégorie</td><td><?= $catIcon ?> <?= e($pCat) ?><?= $pSubCat !== '' ? ' · ' . e($pSubCat) : '' ?></td></tr>
            <tr><td>Localisation</td><td>📍 <?= e($pGov) ?><?= $pDel !== '' ? ' · ' . e($pDel) : '' ?></td></tr>
            <tr><td>Quantité disponible</td><td><?= e($pStock) ?> <?= e($pUnite) ?><?= $pMinQty > 1 ? ' (commande min. ' . e($pMinQty) . ' ' . e($pUnite) . ')' : '' ?></td></tr>
            <?php if ($pEtat !== ''): ?>
              <tr><td>État / Fraîcheur</td><td><?= e($pEtat) ?></td></tr>
            <?php endif; ?>
            <tr>
              <td>Logistique & Remise</td>
              <td>
                <?= $pRetrait ? '✓ Retrait sur place' : '' ?>
                <?= ($pRetrait && $pLivraison) ? ' · ' : '' ?>
                <?= $pLivraison ? '🚚 Livraison disponible' : '' ?>
                <?= $pModalites !== '' ? ' — ' . e($pModalites) : '' ?>
              </td>
            </tr>
            <?php foreach ($schema as $attrKey => $fieldDef): ?>
              <?php if (!empty($pAttrs[$attrKey])): ?>
                <tr>
                  <td><?= e($fieldDef['label']) ?></td>
                  <td><?= e($pAttrs[$attrKey]) ?></td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
            <tr><td>Date de publication</td><td>🕒 <?= e($pDate) ?> · 👁️ <?= $pVues ?> vue(s)</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Right Column: Price, Mode-Specific Actions, Seller Card -->
    <div class="detail-right-column">
      <div class="panel detail-buy-panel">
        <div class="modal-badges-row">
          <span class="badge-dispo <?= e($modeMeta['badge']) ?>"><?= $modeMeta['icon'] ?> <?= e($modeMeta['label']) ?></span>
          <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['label']) ?></span>
        </div>

        <h1 class="detail-page-title"><?= e($pNom) ?></h1>

        <div class="detail-price-box">
          <?php if ($pMode === 'enchere' && $auction): ?>
            <small class="muted">Enchère actuelle la plus élevée</small>
            <div class="detail-price-big"><?= e(number_format((float)$auction['prix_actuel'], 2, ',', ' ')) ?> DT</div>
            <div class="muted">
              Prix de départ : <?= e(number_format((float)$auction['prix_depart'], 2, ',', ' ')) ?> DT ·
              Prochaine mise minimum : <strong><?= e(number_format((float)$auction['min_next_bid'], 2, ',', ' ')) ?> DT</strong>
            </div>
          <?php else: ?>
            <div class="detail-price-big">
              <?= e(number_format($pPrix, 2, ',', ' ')) ?> DT
              <small>/ <?= $pMode === 'location' ? 'jour' : e($pUnite) ?></small>
            </div>
          <?php endif; ?>

          <?php if (!empty($priceEstimate['has_data'])): ?>
            <div class="price-benchmark-note">
              📊 Repère ECOAGRI : <?= e(number_format((float)$priceEstimate['min_price'], 2, ',', ' ')) ?> – <?= e(number_format((float)$priceEstimate['max_price'], 2, ',', ' ')) ?> DT / <?= e($priceEstimate['unit']) ?>
              <small class="muted">(basé sur <?= (int)$priceEstimate['sample_count'] ?> annonce(s) comparable(s))</small>
            </div>
          <?php endif; ?>
        </div>

        <!-- MODE 1: FIXED PRICE / RENTAL -->
        <?php if (in_array($pMode, ['prix_fixe', 'location'], true)): ?>
          <?php if ($pListingStatus === 'publiee' && $pDispo === 'disponible'): ?>
            <?php if (!$currentUser): ?>
              <a class="button full-width" href="<?= e(url('/connexion')) ?>">Se connecter pour commander ↗</a>
            <?php elseif ($currentUserId !== $sellerId): ?>
              <form method="post" action="<?= e(url('/marketplace/commander')) ?>" class="detail-action-form">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_produit" value="<?= $pId ?>">
                <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">

                <div class="form-grid-2">
                  <label>
                    <?= $pMode === 'location' ? 'Durée (jours)' : 'Quantité (' . e($pUnite) . ')' ?>
                    <input type="number" name="quantite" step="0.5" min="<?= e($pMinQty > 1 ? $pMinQty : 0.5) ?>" max="<?= e($pStock > 0 ? $pStock : 99999) ?>" value="<?= e($pMinQty > 1 ? $pMinQty : 1) ?>" required>
                  </label>
                  <label>
                    Votre téléphone *
                    <input type="text" name="telephone" value="<?= e($currentUser['telephone'] ?? '') ?>" required placeholder="+216 ...">
                  </label>
                </div>

                <label>
                  Modalité de réception (Paiement à la livraison / retrait)
                  <select name="mode_retrait">
                    <?php if ($pRetrait): ?>
                      <option value="retrait_ferme">Retrait à l’exploitation (Paiement sur place)</option>
                    <?php endif; ?>
                    <?php if ($pLivraison): ?>
                      <option value="livraison">Livraison (Paiement à la livraison)</option>
                    <?php endif; ?>
                  </select>
                </label>

                <label>
                  Adresse de livraison (si livraison choisie) ou message au vendeur
                  <input type="text" name="adresse_livraison" placeholder="Gouvernorat / Délégation / Précisions...">
                </label>

                <input type="hidden" name="message" value="Commande directe ECOAGRI (Paiement à la livraison)">
                <button type="submit" class="button full-width">
                  <?= $pMode === 'location' ? 'Demander la location ↗' : 'Commander maintenant (Paiement à la livraison) ↗' ?>
                </button>
              </form>
            <?php endif; ?>
          <?php else: ?>
            <p class="info-callout-box">Cette annonce n’est actuellement plus disponible à la commande directe (<?= e($dispoMeta['label']) ?>).</p>
          <?php endif; ?>

        <!-- MODE 2: NEGOTIABLE -->
        <?php elseif ($pMode === 'negociable'): ?>
          <?php if ($pListingStatus === 'publiee' && $pDispo === 'disponible'): ?>
            <?php if (!$currentUser): ?>
              <a class="button full-width" href="<?= e(url('/connexion')) ?>">Se connecter pour proposer une offre ↗</a>
            <?php elseif ($currentUserId !== $sellerId): ?>
              <form method="post" action="<?= e(url('/marketplace/offre/soumettre')) ?>" class="detail-action-form">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_produit" value="<?= $pId ?>">
                <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">

                <div class="form-grid-2">
                  <label>
                    Prix proposé (DT / <?= e($pUnite) ?>) *
                    <input type="number" name="prix_propose" step="0.1" min="0.1" required value="<?= e(round($pPrix * 0.9, 2)) ?>">
                  </label>
                  <label>
                    Quantité (<?= e($pUnite) ?>) *
                    <input type="number" name="quantite" step="0.5" min="0.5" max="<?= e($pStock > 0 ? $pStock : 99999) ?>" required value="<?= e($pMinQty) ?>">
                  </label>
                </div>
                <label>
                  Message de négociation (optionnel)
                  <textarea name="message" rows="2" placeholder="Précisez vos conditions de retrait ou paiement..."></textarea>
                </label>
                <button type="submit" class="button full-width">🤝 Envoyer mon offre de prix ↗</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>

          <?php if (!empty($buyerOffers)): ?>
            <div class="buyer-offers-box">
              <h4>Vos offres sur cette annonce</h4>
              <?php foreach ($buyerOffers as $bo): ?>
                <?php $os = $offerStatuses[$bo['statut']] ?? $offerStatuses['en_attente']; ?>
                <div class="mini-offer-row">
                  <span><?= e(number_format((float)$bo['prix_propose'], 2, ',', ' ')) ?> DT × <?= e($bo['quantite']) ?></span>
                  <span class="badge-dispo <?= e($os['badge']) ?>"><?= $os['icon'] ?> <?= e($os['label']) ?></span>
                  <?php if ($bo['statut'] === 'en_attente'): ?>
                    <form method="post" action="<?= e(url('/marketplace/offre/annuler')) ?>" class="form-inline-reset">
                      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="id_negociation" value="<?= (int)$bo['id_negociation'] ?>">
                      <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                      <button type="submit" class="mini-action-btn danger">Annuler</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

        <!-- MODE 3: AUCTION -->
        <?php elseif ($pMode === 'enchere' && $auction): ?>
          <?php $aucStatus = $auctionStatuses[$auction['statut']] ?? $auctionStatuses['active']; ?>
          <div class="auction-box">
            <div class="auction-status-line">
              <span class="badge-dispo <?= e($aucStatus['badge']) ?>"><?= $aucStatus['icon'] ?> <?= e($aucStatus['label']) ?></span>
              <span class="muted" data-countdown="<?= e($auction['date_fin']) ?>" data-server-now="<?= e($auction['server_now']) ?>">
                Clôture serveur : <?= e($auction['date_fin']) ?>
              </span>
            </div>

            <?php if ($auction['statut'] === 'active'): ?>
              <?php if (!$currentUser): ?>
                <a class="button full-width" href="<?= e(url('/connexion')) ?>">Se connecter pour enchérir ↗</a>
              <?php elseif ($currentUserId !== $sellerId): ?>
                <form method="post" action="<?= e(url('/marketplace/enchere/encherir')) ?>" class="detail-action-form">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="id_produit" value="<?= $pId ?>">
                  <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                  <label>
                    Votre enchère (DT) — minimum <?= e(number_format((float)$auction['min_next_bid'], 2, ',', ' ')) ?> DT
                    <input type="number" name="montant" step="0.5" min="<?= e($auction['min_next_bid']) ?>" value="<?= e($auction['min_next_bid']) ?>" required>
                  </label>
                  <button type="submit" class="button full-width">🔨 Placer mon enchère ↗</button>
                </form>
              <?php else: ?>
                <p class="info-callout-box">Enchère en cours (<?= (int)$auction['nb_offres'] ?> offre(s)). Un vendeur ne peut pas enchérir sur son propre lot.</p>
              <?php endif; ?>
            <?php elseif ($auction['statut'] === 'terminee'): ?>
              <p class="info-callout-box">
                <?php if (!empty($auction['id_gagnant'])): ?>
                  Enchère remportée par <strong><?= e($auction['gagnant_nom'] ?? 'Acheteur') ?></strong> à <strong><?= e(number_format((float)$auction['prix_actuel'], 2, ',', ' ')) ?> DT</strong>.
                  <?php if (!empty($auction['achat_confirme'])): ?>
                    <br><strong>✓ Transaction confirmée.</strong>
                  <?php endif; ?>
                <?php else: ?>
                  Enchère terminée sans offre enregistrée.
                <?php endif; ?>
              </p>
            <?php else: ?>
              <p class="info-callout-box">Début prévu le <?= e($auction['date_debut']) ?>.</p>
            <?php endif; ?>

            <div class="bid-history-block">
              <h4>Historique des enchères (<?= count($bidHistory) ?>)</h4>
              <?php if (empty($bidHistory)): ?>
                <p class="muted">Aucune enchère placée pour l’instant. Soyez le premier !</p>
              <?php else: ?>
                <ul class="bid-history-list">
                  <?php foreach ($bidHistory as $bid): ?>
                    <li>
                      <span><strong><?= e($bid['acheteur_nom']) ?></strong> <small class="muted"><?= e($bid['date_enchere']) ?></small></span>
                      <strong><?= e(number_format((float)$bid['montant'], 2, ',', ' ')) ?> DT</strong>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="detail-contact-buttons">
          <a class="button small secondary flex-1" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $pTel)) ?>">📞 <?= e(format_phone_display($pTel)) ?></a>
          <a class="button small whatsapp flex-1" href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer">💬 WhatsApp</a>
        </div>
      </div>

      <!-- Seller Trust Card -->
      <div class="panel detail-seller-panel">
        <small class="detail-micro-label">VENDEUR & CONFIANCE</small>
        <div class="detail-seller-head">
          <div class="detail-seller-avatar"><?= e(strtoupper(substr($sellerName, 0, 1))) ?></div>
          <div>
            <strong><a href="<?= e(seller_profile_url($sellerId)) ?>" class="product-title-link"><?= e($sellerName) ?></a></strong>
            <div>
              <?php if ($sellerVerified): ?>
                <span class="badge-verified">✓ Compte vérifié ECOAGRI</span>
              <?php else: ?>
                <span class="badge-dispo">Membre standard (non vérifié)</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="seller-card-stats-line">
          <span>★ <?= $sellerReviewsCnt > 0 ? e(number_format($sellerRating, 1)) . ' (' . $sellerReviewsCnt . ' avis)' : 'Aucun avis' ?></span>
          <span>✅ <?= $sellerCompleted ?> vente(s) finalisée(s)</span>
        </div>
        <a href="<?= e(seller_profile_url($sellerId)) ?>" class="button small light full-width">Voir le profil complet du vendeur ↗</a>
      </div>
    </div>
  </div>

  <!-- Questions & Comments Section -->
  <div class="panel detail-comments-panel" id="commentsSection">
    <h3>💬 Questions & Commentaires (<?= count($comments) ?>)</h3>
    <?php if (!empty($comments)): ?>
      <div class="comments-list-scroll">
        <?php foreach ($comments as $cm): ?>
          <div class="comment-item-card">
            <div class="comment-header-row">
              <strong><?= e($cm['auteur'] ?? 'Membre') ?></strong>
              <span class="muted"><?= e($cm['date_creation'] ?? '') ?></span>
            </div>
            <p class="comment-content-text"><?= e($cm['contenu'] ?? '') ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="muted">Aucune question pour le moment.</p>
    <?php endif; ?>

    <?php if ($currentUser): ?>
      <form method="post" action="<?= e(url('/marketplace/commentaire/ajouter')) ?>" class="comment-add-form">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id_produit" value="<?= $pId ?>">
        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
        <textarea name="contenu" rows="2" required minlength="2" maxlength="1000" placeholder="Posez une question au vendeur sur ce lot..."></textarea>
        <div class="comment-submit-row">
          <button type="submit" class="button small">Publier la question ↗</button>
        </div>
      </form>
    <?php else: ?>
      <a class="button small light" href="<?= e(url('/connexion')) ?>">Connectez-vous pour poser une question</a>
    <?php endif; ?>
  </div>

  <!-- More From Seller -->
  <?php if (!empty($sellerProducts)): ?>
    <div class="discovery-block-gap">
      <div class="section-heading section-heading-spaced">
        <h2>Autres annonces de <?= e($sellerName) ?>.</h2>
        <a class="text-link" href="<?= e(seller_profile_url($sellerId)) ?>">Voir toute sa boutique →</a>
      </div>
      <div class="product-cards-grid">
        <?php foreach ($sellerProducts as $product): ?>
          <?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects a product data array, $categories, $sellingModes, and $favoriteIds.
 */
$pId         = (int)($product['id_produit'] ?? 0);
$pNom        = (string)($product['nom'] ?? $product['Produit'] ?? 'Produit');
$pCat        = (string)($product['categorie'] ?? $product['Catégorie'] ?? 'Produits agricoles');
$pSubCat     = (string)($product['sous_categorie'] ?? '');
$pCustomType = (string)($product['type_personnalise'] ?? '');
$pHierarchy  = product_hierarchy_label($product, false, ' · ');
$pDesc       = (string)($product['description'] ?? $product['Description'] ?? '');
$pMode       = (string)($product['mode_vente'] ?? 'prix_fixe');
$pStock      = (float)($product['stock'] ?? $product['Stock'] ?? 0);
$pUnite      = (string)($product['unite'] ?? $product['Unité'] ?? 'kg');
$pVendeurId  = (int)($product['id_agriculteur'] ?? 0);
$pVendeur    = (string)($product['vendeur'] ?? $product['Vendeur'] ?? 'Producteur');
$pGov        = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
$pDel        = (string)($product['delegation'] ?? '');
$pLocLabel   = $pDel !== '' ? "{$pGov} · {$pDel}" : $pGov;
$pImgUrl     = product_image_url($product['image'] ?? $product['Image'] ?? null);
$pDispo      = (string)($product['disponibilite'] ?? $product['Disponibilite'] ?? 'disponible');
$pVerified   = !empty($product['est_verifie_vendeur']);
$pRating     = (float)($product['note_vendeur'] ?? 0);
$pReviewCnt  = (int)($product['nb_avis_vendeur'] ?? 0);
$pLivraison  = !empty($product['livraison_disponible']);
$pEtat       = (string)($product['etat_produit'] ?? '');
$pAuction    = is_array($product['enchere'] ?? null) ? $product['enchere'] : null;

$pPrixDisplay = ($pMode === 'enchere' && $pAuction)
    ? (float)$pAuction['prix_actuel']
    : (float)($product['prix'] ?? $product['Prix (DT)'] ?? 0);

$catIcon     = $categories[$pCat]['icon'] ?? '▧';
$modeMeta    = $sellingModes[$pMode] ?? ['short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'];
$availList   = $availabilities ?? [];
$dispoMeta   = $availList[$pDispo] ?? ['badge' => 'badge-dispo', 'icon' => '🟢', 'short' => ucfirst($pDispo)];
$isFav       = in_array($pId, $favoriteIds ?? [], true);
$detailUrl   = product_detail_url($pId);
$sellerUrl   = seller_profile_url($pVendeurId);
$csrfToken   = Session::csrfToken();
$currentUri  = '/' . ltrim((string)($currentUri ?? '/marketplace/catalogue'), '/');
?>
<article class="product-card panel">
  <div class="product-card-media">
    <a href="<?= e($detailUrl) ?>" class="product-media-link" aria-label="<?= e($pNom) ?>">
      <?php if (!empty($pImgUrl)): ?>
        <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img">
      <?php else: ?>
        <div class="product-placeholder-media">
          <span class="product-placeholder-icon" aria-hidden="true"><?= $catIcon ?></span>
        </div>
      <?php endif; ?>
    </a>

    <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="id_produit" value="<?= $pId ?>">
      <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">
      <button type="submit"
              class="btn-fav <?= $isFav ? 'active' : '' ?>"
              data-fav-toggle="<?= $pId ?>"
              aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
              title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
        <?= $isFav ? '❤️' : '🤍' ?>
      </button>
    </form>

    <span class="product-mode-overlay <?= e($modeMeta['badge']) ?>">
      <?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?>
    </span>
  </div>

  <div class="product-card-body">
    <div class="product-card-top">
      <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
      <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
    </div>

    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($pNom) ?></a>
    </h3>

    <p class="product-card-desc"><?= e(safe_truncate($pDesc ?: 'Offre agricole directe producteur sur ECOAGRI.', 110)) ?></p>

    <div class="product-mini-chips">
      <?php if ($pEtat !== ''): ?>
        <span class="mini-chip">État : <?= e($pEtat) ?></span>
      <?php endif; ?>
      <?php if ($pLivraison): ?>
        <span class="mini-chip mini-chip-green">🚚 Livraison</span>
      <?php endif; ?>
      <?php if ($pMode === 'enchere' && $pAuction && !empty($pAuction['date_fin'])): ?>
        <span class="mini-chip mini-chip-warn" data-countdown="<?= e($pAuction['date_fin']) ?>" data-server-now="<?= e(date('Y-m-d H:i:s')) ?>">
          ⏳ Clôture : <?= e(substr((string)$pAuction['date_fin'], 0, 16)) ?>
        </span>
      <?php endif; ?>
    </div>

    <a href="<?= e($sellerUrl) ?>" class="platform-seller-box seller-link-box">
      <div class="seller-avatar-initial"><?= e(strtoupper(substr($pVendeur, 0, 1))) ?></div>
      <div class="seller-info">
        <div class="seller-name-row">
          <strong class="seller-name"><?= e($pVendeur) ?></strong>
          <?php if ($pVerified): ?>
            <span class="badge-verified">✓ Vérifié</span>
          <?php endif; ?>
        </div>
        <div class="seller-meta-row">
          <span class="seller-meta-item">📍 <?= e($pLocLabel) ?></span>
          <?php if ($pReviewCnt > 0): ?>
            <span class="seller-meta-item">★ <?= e(number_format($pRating, 1)) ?> (<?= $pReviewCnt ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  </div>

  <div class="product-card-footer">
    <div class="product-price-block">
      <div class="product-card-price">
        <strong><?= e(number_format($pPrixDisplay, 2, ',', ' ')) ?> DT</strong>
        <small><?= $pMode === 'location' ? '/ jour' : '/ ' . e($pUnite) ?></small>
      </div>
      <div class="product-card-meta">
        <?php if ($pMode === 'enchere' && $pAuction): ?>
          <span><?= (int)($pAuction['nb_offres'] ?? 0) ?> enchère(s)</span>
        <?php else: ?>
          <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <a class="button small" href="<?= e($detailUrl) ?>">
      <?php
        echo match ($pMode) {
            'enchere'    => 'Enchérir ↗',
            'negociable' => 'Faire offre ↗',
            'location'   => 'Louer ↗',
            default      => 'Voir l’offre ↗',
        };
      ?>
    </a>
  </div>
</article>

        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Similar Products -->
  <?php if (!empty($similarProducts)): ?>
    <div class="discovery-block-gap">
      <div class="section-heading section-heading-spaced">
        <h2>Produits similaires sur ECOAGRI.</h2>
        <a class="text-link" href="<?= e(url('/marketplace/catalogue?categorie=' . rawurlencode($mainProductCat))) ?>">Explorer la catégorie →</a>
      </div>
      <div class="product-cards-grid">
        <?php foreach ($similarProducts as $product): ?>
          <?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects a product data array, $categories, $sellingModes, and $favoriteIds.
 */
$pId         = (int)($product['id_produit'] ?? 0);
$pNom        = (string)($product['nom'] ?? $product['Produit'] ?? 'Produit');
$pCat        = (string)($product['categorie'] ?? $product['Catégorie'] ?? 'Produits agricoles');
$pSubCat     = (string)($product['sous_categorie'] ?? '');
$pCustomType = (string)($product['type_personnalise'] ?? '');
$pHierarchy  = product_hierarchy_label($product, false, ' · ');
$pDesc       = (string)($product['description'] ?? $product['Description'] ?? '');
$pMode       = (string)($product['mode_vente'] ?? 'prix_fixe');
$pStock      = (float)($product['stock'] ?? $product['Stock'] ?? 0);
$pUnite      = (string)($product['unite'] ?? $product['Unité'] ?? 'kg');
$pVendeurId  = (int)($product['id_agriculteur'] ?? 0);
$pVendeur    = (string)($product['vendeur'] ?? $product['Vendeur'] ?? 'Producteur');
$pGov        = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
$pDel        = (string)($product['delegation'] ?? '');
$pLocLabel   = $pDel !== '' ? "{$pGov} · {$pDel}" : $pGov;
$pImgUrl     = product_image_url($product['image'] ?? $product['Image'] ?? null);
$pDispo      = (string)($product['disponibilite'] ?? $product['Disponibilite'] ?? 'disponible');
$pVerified   = !empty($product['est_verifie_vendeur']);
$pRating     = (float)($product['note_vendeur'] ?? 0);
$pReviewCnt  = (int)($product['nb_avis_vendeur'] ?? 0);
$pLivraison  = !empty($product['livraison_disponible']);
$pEtat       = (string)($product['etat_produit'] ?? '');
$pAuction    = is_array($product['enchere'] ?? null) ? $product['enchere'] : null;

$pPrixDisplay = ($pMode === 'enchere' && $pAuction)
    ? (float)$pAuction['prix_actuel']
    : (float)($product['prix'] ?? $product['Prix (DT)'] ?? 0);

$catIcon     = $categories[$pCat]['icon'] ?? '▧';
$modeMeta    = $sellingModes[$pMode] ?? ['short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'];
$availList   = $availabilities ?? [];
$dispoMeta   = $availList[$pDispo] ?? ['badge' => 'badge-dispo', 'icon' => '🟢', 'short' => ucfirst($pDispo)];
$isFav       = in_array($pId, $favoriteIds ?? [], true);
$detailUrl   = product_detail_url($pId);
$sellerUrl   = seller_profile_url($pVendeurId);
$csrfToken   = Session::csrfToken();
$currentUri  = '/' . ltrim((string)($currentUri ?? '/marketplace/catalogue'), '/');
?>
<article class="product-card panel">
  <div class="product-card-media">
    <a href="<?= e($detailUrl) ?>" class="product-media-link" aria-label="<?= e($pNom) ?>">
      <?php if (!empty($pImgUrl)): ?>
        <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img">
      <?php else: ?>
        <div class="product-placeholder-media">
          <span class="product-placeholder-icon" aria-hidden="true"><?= $catIcon ?></span>
        </div>
      <?php endif; ?>
    </a>

    <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="id_produit" value="<?= $pId ?>">
      <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">
      <button type="submit"
              class="btn-fav <?= $isFav ? 'active' : '' ?>"
              data-fav-toggle="<?= $pId ?>"
              aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
              title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
        <?= $isFav ? '❤️' : '🤍' ?>
      </button>
    </form>

    <span class="product-mode-overlay <?= e($modeMeta['badge']) ?>">
      <?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?>
    </span>
  </div>

  <div class="product-card-body">
    <div class="product-card-top">
      <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
      <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
    </div>

    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($pNom) ?></a>
    </h3>

    <p class="product-card-desc"><?= e(safe_truncate($pDesc ?: 'Offre agricole directe producteur sur ECOAGRI.', 110)) ?></p>

    <div class="product-mini-chips">
      <?php if ($pEtat !== ''): ?>
        <span class="mini-chip">État : <?= e($pEtat) ?></span>
      <?php endif; ?>
      <?php if ($pLivraison): ?>
        <span class="mini-chip mini-chip-green">🚚 Livraison</span>
      <?php endif; ?>
      <?php if ($pMode === 'enchere' && $pAuction && !empty($pAuction['date_fin'])): ?>
        <span class="mini-chip mini-chip-warn" data-countdown="<?= e($pAuction['date_fin']) ?>" data-server-now="<?= e(date('Y-m-d H:i:s')) ?>">
          ⏳ Clôture : <?= e(substr((string)$pAuction['date_fin'], 0, 16)) ?>
        </span>
      <?php endif; ?>
    </div>

    <a href="<?= e($sellerUrl) ?>" class="platform-seller-box seller-link-box">
      <div class="seller-avatar-initial"><?= e(strtoupper(substr($pVendeur, 0, 1))) ?></div>
      <div class="seller-info">
        <div class="seller-name-row">
          <strong class="seller-name"><?= e($pVendeur) ?></strong>
          <?php if ($pVerified): ?>
            <span class="badge-verified">✓ Vérifié</span>
          <?php endif; ?>
        </div>
        <div class="seller-meta-row">
          <span class="seller-meta-item">📍 <?= e($pLocLabel) ?></span>
          <?php if ($pReviewCnt > 0): ?>
            <span class="seller-meta-item">★ <?= e(number_format($pRating, 1)) ?> (<?= $pReviewCnt ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  </div>

  <div class="product-card-footer">
    <div class="product-price-block">
      <div class="product-card-price">
        <strong><?= e(number_format($pPrixDisplay, 2, ',', ' ')) ?> DT</strong>
        <small><?= $pMode === 'location' ? '/ jour' : '/ ' . e($pUnite) ?></small>
      </div>
      <div class="product-card-meta">
        <?php if ($pMode === 'enchere' && $pAuction): ?>
          <span><?= (int)($pAuction['nb_offres'] ?? 0) ?> enchère(s)</span>
        <?php else: ?>
          <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <a class="button small" href="<?= e($detailUrl) ?>">
      <?php
        echo match ($pMode) {
            'enchere'    => 'Enchérir ↗',
            'negociable' => 'Faire offre ↗',
            'location'   => 'Louer ↗',
            default      => 'Voir l’offre ↗',
        };
      ?>
    </a>
  </div>
</article>

        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php break; ?>
<?php case 'seller_profile': ?>
<?php
  $sellerId    = (int)($seller['id_user'] ?? 0);
  $sellerName  = (string)($seller['nom'] ?? 'Producteur');
  $sellerPhoto = user_avatar_url($seller['photo'] ?? null);
  $sellerGov   = (string)($seller['gouvernorat'] ?? $seller['exploitation_localisation'] ?? 'Tunisie');
  $sellerDel   = (string)($seller['delegation'] ?? '');
  $sellerDesc  = (string)($seller['description_vendeur'] ?? $seller['nom_exploitation'] ?? '');
  $isVerified  = !empty($seller['est_verifie']);
  $avgRating   = (float)($seller['avg_rating'] ?? 0);
  $reviewCount = (int)($seller['review_count'] ?? 0);
  $csrfToken   = Session::csrfToken();
  $returnTo    = '/vendeur?id=' . $sellerId;
?>
<section class="container section marketplace-page">
  <div class="panel seller-hero-panel">
    <div class="seller-hero-head">
      <div class="seller-hero-avatar">
        <?php if ($sellerPhoto): ?>
          <img src="<?= e($sellerPhoto) ?>" alt="<?= e($sellerName) ?>" class="avatar-cover">
        <?php else: ?>
          <span><?= e(strtoupper(substr($sellerName, 0, 1))) ?></span>
        <?php endif; ?>
      </div>
      <div class="flex-1">
        <div class="modal-badges-row">
          <?php if ($isVerified): ?>
            <span class="badge-verified">✓ Vendeur vérifié ECOAGRI</span>
          <?php else: ?>
            <span class="badge-dispo">Statut standard (non vérifié)</span>
          <?php endif; ?>
          <span class="badge-farmer"><?= e(ucfirst((string)($seller['nom_role'] ?? 'agriculteur'))) ?></span>
        </div>
        <h1><?= e($sellerName) ?></h1>
        <p class="muted">
          📍 <?= e($sellerGov) ?><?= $sellerDel !== '' ? ' · ' . e($sellerDel) : '' ?>
          · Membre depuis <?= e(substr((string)($seller['date_creation'] ?? ''), 0, 10)) ?>
        </p>
        <?php if ($sellerDesc !== ''): ?>
          <p class="seller-bio-text"><?= e($sellerDesc) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="dash-kpi-strip seller-kpi-row">
      <div class="dash-kpi-card">
        <span class="dash-kpi-label">Annonces actives</span>
        <strong class="dash-kpi-value"><?= (int)($seller['active_listings_count'] ?? 0) ?></strong>
      </div>
      <div class="dash-kpi-card">
        <span class="dash-kpi-label">Transactions livrées</span>
        <strong class="dash-kpi-value"><?= (int)($seller['completed_transactions_count'] ?? 0) ?></strong>
      </div>
      <div class="dash-kpi-card">
        <span class="dash-kpi-label">Note moyenne</span>
        <strong class="dash-kpi-value"><?= $reviewCount > 0 ? e(number_format($avgRating, 1)) . ' ★' : '—' ?></strong>
      </div>
      <div class="dash-kpi-card">
        <span class="dash-kpi-label">Avis clients</span>
        <strong class="dash-kpi-value"><?= $reviewCount ?></strong>
      </div>
    </div>
  </div>

  <!-- Customer Reviews & Eligible Review Submission -->
  <div class="panel seller-reviews-panel">
    <h2>Avis des acheteurs (<?= $reviewCount ?>)</h2>

    <?php if (!empty($eligibleOrders)): ?>
      <form method="post" action="<?= e(url('/marketplace/avis/ajouter')) ?>" class="comment-add-form form-field-block-lg">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
        <h4>Évaluer votre transaction finalisée avec <?= e($sellerName) ?></h4>
        <div class="form-grid-2 form-field-block">
          <label>
            Transaction éligible *
            <select name="id_commande" required>
              <?php foreach ($eligibleOrders as $eo): ?>
                <option value="<?= (int)$eo['id_commande'] ?>">
                  Commande #<?= (int)$eo['id_commande'] ?> — <?= e($eo['nom_produit']) ?> (<?= e(substr((string)$eo['date_creation'], 0, 10)) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Note (1 à 5) *
            <select name="note" required>
              <option value="5">⭐⭐⭐⭐⭐ (5/5 — Excellent)</option>
              <option value="4">⭐⭐⭐⭐ (4/5 — Très bien)</option>
              <option value="3">⭐⭐⭐ (3/5 — Correct)</option>
              <option value="2">⭐⭐ (2/5 — Moyen)</option>
              <option value="1">⭐ (1/5 — Insuffisant)</option>
            </select>
          </label>
        </div>
        <label>
          Votre commentaire sur la qualité et le sérieux
          <textarea name="commentaire" rows="2" maxlength="1000" placeholder="Partagez votre retour d’expérience avec la communauté ECOAGRI..."></textarea>
        </label>
        <div class="comment-submit-row">
          <button type="submit" class="button small">Publier mon avis vérifié ↗</button>
        </div>
      </form>
    <?php endif; ?>

    <?php if (empty($reviews)): ?>
      <p class="muted">Aucun avis client publié pour le moment. Seuls les acheteurs ayant finalisé une commande livrée peuvent évaluer ce vendeur.</p>
    <?php else: ?>
      <div class="reviews-grid-list">
        <?php foreach ($reviews as $rev): ?>
          <article class="comment-item-card">
            <div class="comment-header-row">
              <strong><?= e($rev['acheteur_nom'] ?? 'Acheteur') ?></strong>
              <span class="comment-rating-stars"><?= str_repeat('★', (int)$rev['note']) . str_repeat('☆', max(0, 5 - (int)$rev['note'])) ?></span>
            </div>
            <?php if (!empty($rev['nom_produit'])): ?>
              <small class="muted">Achat vérifié : <?= e($rev['nom_produit']) ?> · <?= e(substr((string)$rev['date_creation'], 0, 10)) ?></small>
            <?php endif; ?>
            <?php if (!empty($rev['commentaire'])): ?>
              <p class="comment-content-text"><?= e($rev['commentaire']) ?></p>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Seller Active Listings -->
  <div class="discovery-block-gap">
    <div class="section-heading section-heading-spaced">
      <h2>Annonces publiées par <?= e($sellerName) ?> (<?= count($listings) ?>)</h2>
      <a class="text-link" href="<?= e(url('/marketplace/catalogue')) ?>">Retour au catalogue →</a>
    </div>
    <?php if (empty($listings)): ?>
      <div class="empty-state panel">
        <p class="muted">Ce vendeur n’a aucune annonce active actuellement.</p>
      </div>
    <?php else: ?>
      <div class="product-cards-grid">
        <?php foreach ($listings as $product): ?>
          <?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects a product data array, $categories, $sellingModes, and $favoriteIds.
 */
$pId         = (int)($product['id_produit'] ?? 0);
$pNom        = (string)($product['nom'] ?? $product['Produit'] ?? 'Produit');
$pCat        = (string)($product['categorie'] ?? $product['Catégorie'] ?? 'Produits agricoles');
$pSubCat     = (string)($product['sous_categorie'] ?? '');
$pCustomType = (string)($product['type_personnalise'] ?? '');
$pHierarchy  = product_hierarchy_label($product, false, ' · ');
$pDesc       = (string)($product['description'] ?? $product['Description'] ?? '');
$pMode       = (string)($product['mode_vente'] ?? 'prix_fixe');
$pStock      = (float)($product['stock'] ?? $product['Stock'] ?? 0);
$pUnite      = (string)($product['unite'] ?? $product['Unité'] ?? 'kg');
$pVendeurId  = (int)($product['id_agriculteur'] ?? 0);
$pVendeur    = (string)($product['vendeur'] ?? $product['Vendeur'] ?? 'Producteur');
$pGov        = (string)($product['gouvernorat'] ?? $product['localisation'] ?? 'Tunisie');
$pDel        = (string)($product['delegation'] ?? '');
$pLocLabel   = $pDel !== '' ? "{$pGov} · {$pDel}" : $pGov;
$pImgUrl     = product_image_url($product['image'] ?? $product['Image'] ?? null);
$pDispo      = (string)($product['disponibilite'] ?? $product['Disponibilite'] ?? 'disponible');
$pVerified   = !empty($product['est_verifie_vendeur']);
$pRating     = (float)($product['note_vendeur'] ?? 0);
$pReviewCnt  = (int)($product['nb_avis_vendeur'] ?? 0);
$pLivraison  = !empty($product['livraison_disponible']);
$pEtat       = (string)($product['etat_produit'] ?? '');
$pAuction    = is_array($product['enchere'] ?? null) ? $product['enchere'] : null;

$pPrixDisplay = ($pMode === 'enchere' && $pAuction)
    ? (float)$pAuction['prix_actuel']
    : (float)($product['prix'] ?? $product['Prix (DT)'] ?? 0);

$catIcon     = $categories[$pCat]['icon'] ?? '▧';
$modeMeta    = $sellingModes[$pMode] ?? ['short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'];
$availList   = $availabilities ?? [];
$dispoMeta   = $availList[$pDispo] ?? ['badge' => 'badge-dispo', 'icon' => '🟢', 'short' => ucfirst($pDispo)];
$isFav       = in_array($pId, $favoriteIds ?? [], true);
$detailUrl   = product_detail_url($pId);
$sellerUrl   = seller_profile_url($pVendeurId);
$csrfToken   = Session::csrfToken();
$currentUri  = '/' . ltrim((string)($currentUri ?? '/marketplace/catalogue'), '/');
?>
<article class="product-card panel">
  <div class="product-card-media">
    <a href="<?= e($detailUrl) ?>" class="product-media-link" aria-label="<?= e($pNom) ?>">
      <?php if (!empty($pImgUrl)): ?>
        <img src="<?= e($pImgUrl) ?>" alt="<?= e($pNom) ?>" loading="lazy" class="product-card-img">
      <?php else: ?>
        <div class="product-placeholder-media">
          <span class="product-placeholder-icon" aria-hidden="true"><?= $catIcon ?></span>
        </div>
      <?php endif; ?>
    </a>

    <form method="post" action="<?= e(url('/marketplace/favoris/toggle')) ?>" class="fav-toggle-form" data-ajax-fav="1">
      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
      <input type="hidden" name="id_produit" value="<?= $pId ?>">
      <input type="hidden" name="return_to" value="<?= e($currentUri) ?>">
      <button type="submit"
              class="btn-fav <?= $isFav ? 'active' : '' ?>"
              data-fav-toggle="<?= $pId ?>"
              aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
              title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
        <?= $isFav ? '❤️' : '🤍' ?>
      </button>
    </form>

    <span class="product-mode-overlay <?= e($modeMeta['badge']) ?>">
      <?= $modeMeta['icon'] ?> <?= e($modeMeta['short']) ?>
    </span>
  </div>

  <div class="product-card-body">
    <div class="product-card-top">
      <span class="product-cat-badge"><?= $catIcon ?> <?= e($pHierarchy !== '' ? $pHierarchy : $pCat) ?></span>
      <span class="badge-dispo <?= e($dispoMeta['badge']) ?>"><?= $dispoMeta['icon'] ?> <?= e($dispoMeta['short']) ?></span>
    </div>

    <h3 class="product-card-title">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($pNom) ?></a>
    </h3>

    <p class="product-card-desc"><?= e(safe_truncate($pDesc ?: 'Offre agricole directe producteur sur ECOAGRI.', 110)) ?></p>

    <div class="product-mini-chips">
      <?php if ($pEtat !== ''): ?>
        <span class="mini-chip">État : <?= e($pEtat) ?></span>
      <?php endif; ?>
      <?php if ($pLivraison): ?>
        <span class="mini-chip mini-chip-green">🚚 Livraison</span>
      <?php endif; ?>
      <?php if ($pMode === 'enchere' && $pAuction && !empty($pAuction['date_fin'])): ?>
        <span class="mini-chip mini-chip-warn" data-countdown="<?= e($pAuction['date_fin']) ?>" data-server-now="<?= e(date('Y-m-d H:i:s')) ?>">
          ⏳ Clôture : <?= e(substr((string)$pAuction['date_fin'], 0, 16)) ?>
        </span>
      <?php endif; ?>
    </div>

    <a href="<?= e($sellerUrl) ?>" class="platform-seller-box seller-link-box">
      <div class="seller-avatar-initial"><?= e(strtoupper(substr($pVendeur, 0, 1))) ?></div>
      <div class="seller-info">
        <div class="seller-name-row">
          <strong class="seller-name"><?= e($pVendeur) ?></strong>
          <?php if ($pVerified): ?>
            <span class="badge-verified">✓ Vérifié</span>
          <?php endif; ?>
        </div>
        <div class="seller-meta-row">
          <span class="seller-meta-item">📍 <?= e($pLocLabel) ?></span>
          <?php if ($pReviewCnt > 0): ?>
            <span class="seller-meta-item">★ <?= e(number_format($pRating, 1)) ?> (<?= $pReviewCnt ?>)</span>
          <?php endif; ?>
        </div>
      </div>
    </a>
  </div>

  <div class="product-card-footer">
    <div class="product-price-block">
      <div class="product-card-price">
        <strong><?= e(number_format($pPrixDisplay, 2, ',', ' ')) ?> DT</strong>
        <small><?= $pMode === 'location' ? '/ jour' : '/ ' . e($pUnite) ?></small>
      </div>
      <div class="product-card-meta">
        <?php if ($pMode === 'enchere' && $pAuction): ?>
          <span><?= (int)($pAuction['nb_offres'] ?? 0) ?> enchère(s)</span>
        <?php else: ?>
          <span>Stock : <?= e($pStock) ?> <?= e($pUnite) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <a class="button small" href="<?= e($detailUrl) ?>">
      <?php
        echo match ($pMode) {
            'enchere'    => 'Enchérir ↗',
            'negociable' => 'Faire offre ↗',
            'location'   => 'Louer ↗',
            default      => 'Voir l’offre ↗',
        };
      ?>
    </a>
  </div>
</article>

        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php break; ?>
<?php case '404': ?>
<section class="container section empty-state"><div class="eyebrow">404 · UNE AUTRE VOIE</div><h1>Cette page est introuvable.</h1><p>L’adresse demandée n’existe pas ou a été déplacée.</p><a class="button" href="<?= e(url('/')) ?>">Retour à l’accueil ↗</a></section>

<?php break; ?>
<?php default: throw new RuntimeException("Unknown view template: " . $currentView); endswitch; ?>
<?php endif; ?>
