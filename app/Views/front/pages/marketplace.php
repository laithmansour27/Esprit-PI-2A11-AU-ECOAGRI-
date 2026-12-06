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

  $currentUser = Auth::user();
  $canPublish = $currentUser && in_array($currentUser['nom_role'] ?? '', ['agriculteur', 'acheteur', 'administrateur'], true);
?>
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> MARKETPLACE DIRECTE ECOAGRI</div>
      <h1>Catalogue agricole du terroir tunisien.</h1>
    </div>
    <div class="toolbar-actions-row">
      <?php if ($canPublish): ?>
        <a class="button small" href="<?= e(url('/module') . '&key=marketplace') ?>">+ Gérer / Publier une annonce ↗</a>
      <?php elseif (!$currentUser): ?>
        <a class="button small" href="<?= e(url('/connexion')) ?>">Se connecter pour publier ↗</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- 4 Main Categories Quick Tabs -->
  <div class="family-pills-bar" id="frontMainCategoryPills">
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
  <form method="get" action="<?= e(url('/marketplace')) ?>" class="panel market-toolbar" id="frontMarketplaceFilterForm" data-delegations="<?= e(json_encode($delegations, JSON_UNESCAPED_UNICODE)) ?>" data-categories="<?= e(json_encode($categories, JSON_UNESCAPED_UNICODE)) ?>">
    <input type="hidden" name="route" value="/marketplace">

    <div class="toolbar-search-row">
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

    <div class="market-filters-row-2">
      <label class="checkbox-inline-filter">
        <input type="checkbox" name="livraison_disponible" value="1" <?= $currentDeliv ? 'checked' : '' ?>>
        <span>🚚 Livraison disponible uniquement</span>
      </label>

      <div class="toolbar-actions-row">
        <button type="submit" class="button small">Appliquer les filtres ↗</button>
        <?php if ($hasFilters): ?>
          <a href="<?= e(url('/marketplace')) ?>" class="button small light">✕ Réinitialiser</a>
        <?php endif; ?>
      </div>
    </div>
  </form>

  <!-- Result Summary -->
  <div class="results-summary-bar">
    <span class="muted">
      <strong><?= (int)($pagination['total'] ?? count($products)) ?></strong> annonce(s) trouvée(s)
      <?= ($pagination['total_pages'] ?? 1) > 1 ? '· Page ' . (int)$pagination['page'] . ' sur ' . (int)$pagination['total_pages'] : '' ?>
    </span>
  </div>

  <!-- Product Grid -->
  <?php if (empty($products)): ?>
    <div class="empty-state panel full-width empty-state-spaced">
      <span class="module-icon">▧</span>
      <h3>Aucune annonce ne correspond à vos critères actuels.</h3>
      <p class="muted">Essayez d’assouplir la fourchette de prix, la délégation ou explorez toutes les catégories ECOAGRI.</p>
      <a class="button small" href="<?= e(url('/marketplace')) ?>">Réinitialiser tous les filtres ↗</a>
    </div>
  <?php else: ?>
    <div class="product-cards-grid toolbar-spaced">
      <?php foreach ($products as $product): ?>
        <?php require __DIR__ . '/../includes/product_card.php'; ?>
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
</section>
