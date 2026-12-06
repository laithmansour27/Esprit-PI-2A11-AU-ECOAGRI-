<?php
  $categories     = $categories ?? [];
  $families       = $families ?? [];
  $regions        = $regions ?? [];
  $sellingModes   = $sellingModes ?? [];
  $availabilities = $availabilities ?? [];
  $favoriteIds    = $favoriteIds ?? [];
  $sections       = $sections ?? [];

  $featuredList  = $sections['featured'] ?? ($featuredProducts ?? []);
  $recentList    = $sections['recent'] ?? ($featuredProducts ?? []);
  $auctionsSoon  = $sections['auctions_ending'] ?? [];
  $bestDeals     = $sections['best_deals'] ?? [];
  $nearbyList    = $sections['nearby'] ?? [];
  $nearbyRegion  = (string)($sections['nearby_region'] ?? '');
  $verifiedList  = $sections['verified_sellers'] ?? [];
  $seasonalList  = $sections['seasonal'] ?? [];
  $recommended   = $sections['recommended'] ?? [];

  $renderGrid = static function (array $items) use ($categories, $sellingModes, $availabilities, $favoriteIds): void {
      echo '<div class="product-cards-grid home-featured-grid">';
      foreach ($items as $product) {
          require __DIR__ . '/../includes/product_card.php';
      }
      echo '</div>';
  };
?>
<section class="hero container">
  <div class="hero-copy">
    <div class="eyebrow"><span class="status-dot"></span> MARCHÉ & GESTION AGRICOLE TUNISIEN</div>
    <h1>Cultivons mieux.<br>Valorisons <em>demain.</em></h1>
    <p>Achetez, vendez, négociez, enchérissez ou louez du matériel agricole au même endroit. La marketplace directe entre exploitants, éleveurs et acheteurs en Tunisie.</p>

    <form action="<?= e(url('/marketplace')) ?>" method="get" class="home-search-hero-box">
      <input type="hidden" name="route" value="/marketplace">
      <span class="hero-search-icon" aria-hidden="true">🔍</span>
      <input type="search" name="search" placeholder="Rechercher tomates, agneaux, tracteur, huile d'olive, Béja..." class="home-search-hero-input" aria-label="Rechercher un produit agricole">
      <button type="submit" class="button small">Explorer ↗</button>
    </form>

    <div class="actions hero-actions-spaced">
      <a class="button" href="<?= e(url('/marketplace')) ?>">Accéder à la Marketplace ↗</a>
      <a class="text-link" href="<?= e(url('/services')) ?>">Découvrir nos solutions →</a>
    </div>

    <div class="hero-foot">
      <span class="leaf-icon" aria-hidden="true">♧</span>
      <span>Circuits courts & enchères transparentes.<br><strong>24 gouvernorats connectés en Tunisie.</strong></span>
    </div>
  </div>

  <div class="hero-art">
    <img class="landscape" src="<?= e(asset('images/landscape.svg')) ?>" alt="Illustration de champs cultivés et d’oliviers dans un paysage tunisien">
    <div class="art-label">35° N · TUNISIE<br><strong>Chaque terroir a une valeur unique.</strong></div>
    <div class="floating-card">
      <span class="round-icon" aria-hidden="true">✓</span>
      <div>
        <small>ENGAGEMENT ECOAGRI</small>
        <strong>Achat · Offres · Enchères · Location</strong>
      </div>
      <span class="check" aria-hidden="true">🌱</span>
    </div>
  </div>
</section>

<div class="mission-strip">
  <div class="container">
    <span>ÉCOSYSTÈME COMPLET</span>
    <strong>Prix fixe & Négociation</strong>
    <span aria-hidden="true">✳</span>
    <strong>Enchères sécurisées</strong>
    <span aria-hidden="true">✳</span>
    <strong>Location d’équipements</strong>
    <span aria-hidden="true">✳</span>
    <strong>Paiement à la livraison</strong>
  </div>
</div>

<!-- 4 Grandes Familles -->
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow">PARCOURIR PAR UNIVERS</div>
      <h2>Quatre pôles agricoles spécialisés.</h2>
    </div>
    <p>Chaque filière dispose de critères techniques dédiés pour faciliter vos décisions d’achat.</p>
  </div>
  <div class="dash-kpi-strip">
    <?php foreach ($families as $fKey => $fInfo): ?>
      <a class="dash-kpi-card family-shortcut-card" href="<?= e(url('/marketplace') . '&famille=' . rawurlencode($fKey)) ?>">
        <span class="home-cat-icon" aria-hidden="true"><?= e($fInfo['icon']) ?></span>
        <strong class="family-shortcut-title"><?= e($fInfo['label']) ?></strong>
        <small class="muted"><?= e($fInfo['desc']) ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- Section 1 & 2: Produits en vedette & Publications récentes -->
<section class="home-showcase-section">
  <div class="container">
    <?php if (!empty($featuredList)): ?>
      <div class="section-heading section-heading-spaced">
        <div>
          <div class="eyebrow">1 · À LA UNE</div>
          <h2>Produits agricoles en vedette.</h2>
        </div>
        <a class="button small secondary" href="<?= e(url('/marketplace')) ?>">Tout le catalogue ↗</a>
      </div>
      <?php $renderGrid($featuredList); ?>
    <?php endif; ?>

    <?php if (!empty($recentList)): ?>
      <div class="section-heading section-heading-spaced discovery-block-gap">
        <div>
          <div class="eyebrow">2 · NOUVEAUTÉS</div>
          <h2>Annonces récemment publiées.</h2>
        </div>
        <a class="text-link" href="<?= e(url('/marketplace') . '&sort=recent') ?>">Voir les plus récentes →</a>
      </div>
      <?php $renderGrid($recentList); ?>
    <?php endif; ?>

    <!-- Section 3: Enchères se terminant bientôt -->
    <?php if (!empty($auctionsSoon)): ?>
      <div class="section-heading section-heading-spaced discovery-block-gap">
        <div>
          <div class="eyebrow">3 · ENCHÈRES ACTIVES</div>
          <h2>Enchères se terminant bientôt.</h2>
        </div>
        <a class="button small" href="<?= e(url('/marketplace') . '&mode_vente=enchere&sort=ending_soon') ?>">Toutes les enchères ↗</a>
      </div>
      <?php $renderGrid($auctionsSoon); ?>
    <?php endif; ?>

    <!-- Section 4: Meilleures opportunités & offres négociables -->
    <?php if (!empty($bestDeals)): ?>
      <div class="section-heading section-heading-spaced discovery-block-gap">
        <div>
          <div class="eyebrow">4 · BONS PLANS & NÉGOCIATION</div>
          <h2>Meilleures opportunités disponibles.</h2>
        </div>
        <a class="text-link" href="<?= e(url('/marketplace') . '&sort=price_asc') ?>">Trier par prix croissant →</a>
      </div>
      <?php $renderGrid($bestDeals); ?>
    <?php endif; ?>
  </div>
</section>

<!-- Section 5, 6, 7 & 8 -->
<section class="container section">
  <?php if (!empty($nearbyList)): ?>
    <div class="section-heading section-heading-spaced">
      <div>
        <div class="eyebrow">5 · PROXIMITÉ RÉGIONALE</div>
        <h2><?= $nearbyRegion !== '' ? 'Annonces près de chez vous (' . e($nearbyRegion) . ').' : 'Productions par région en Tunisie.' ?></h2>
      </div>
      <a class="text-link" href="<?= e(url('/marketplace') . ($nearbyRegion !== '' ? '&gouvernorat=' . rawurlencode($nearbyRegion) : '')) ?>">Filtrer par région →</a>
    </div>
    <?php $renderGrid($nearbyList); ?>
  <?php endif; ?>

  <?php if (!empty($verifiedList)): ?>
    <div class="section-heading section-heading-spaced discovery-block-gap">
      <div>
        <div class="eyebrow">6 · CONFIANCE & QUALITÉ</div>
        <h2>Producteurs & vendeurs vérifiés.</h2>
      </div>
      <p>Comptes contrôlés avec historique de transactions finalisées et avis d’acheteurs.</p>
    </div>
    <div class="dash-kpi-strip">
      <?php foreach ($verifiedList as $vs): ?>
        <a class="dash-kpi-card seller-card-mini" href="<?= e(seller_profile_url((int)$vs['id_user'])) ?>">
          <div class="platform-seller-box">
            <div class="seller-avatar-initial"><?= e(strtoupper(substr((string)$vs['nom'], 0, 1))) ?></div>
            <div class="seller-info">
              <div class="seller-name-row">
                <strong class="seller-name"><?= e($vs['nom']) ?></strong>
                <span class="badge-verified">✓ Vérifié</span>
              </div>
              <small class="muted">📍 <?= e(($vs['gouvernorat'] ?? 'Tunisie') . (!empty($vs['delegation']) ? ' · ' . $vs['delegation'] : '')) ?></small>
            </div>
          </div>
          <div class="seller-card-stats-line">
            <span>📦 <?= (int)$vs['active_listings_count'] ?> annonce(s)</span>
            <span>✅ <?= (int)$vs['completed_transactions_count'] ?> vente(s)</span>
            <span>★ <?= (int)$vs['review_count'] > 0 ? number_format((float)$vs['avg_rating'], 1) . ' (' . (int)$vs['review_count'] . ')' : 'Nouveau' ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($seasonalList)): ?>
    <div class="section-heading section-heading-spaced discovery-block-gap">
      <div>
        <div class="eyebrow">7 · SAISONNALITÉ AGRICOLE</div>
        <h2>Opportunités de saison & récoltes fraîches.</h2>
      </div>
      <a class="text-link" href="<?= e(url('/marketplace') . '&categorie=' . rawurlencode('Produits agricoles')) ?>">Explorer les récoltes →</a>
    </div>
    <?php $renderGrid($seasonalList); ?>
  <?php endif; ?>

  <?php if (!empty($recommended)): ?>
    <div class="section-heading section-heading-spaced discovery-block-gap">
      <div>
        <div class="eyebrow">8 · SÉLECTION POUR VOUS</div>
        <h2>Produits recommandés.</h2>
      </div>
      <a class="button small secondary" href="<?= e(url('/marketplace')) ?>">Tout découvrir ↗</a>
    </div>
    <?php $renderGrid($recommended); ?>
  <?php endif; ?>
</section>

<!-- Filières & Régions -->
<section class="container section">
  <div class="section-heading">
    <div>
      <div class="eyebrow">SECTEURS CLÉS</div>
      <h2>Nos filières agricoles d’excellence.</h2>
    </div>
    <p>Des cultures maraîchères du Cap Bon au matériel agricole de Bizerte et aux sous-produits de Sfax.</p>
  </div>

  <div class="home-categories-grid">
    <?php foreach ($categories as $cName => $cInfo): ?>
      <a class="home-cat-card" href="<?= e(url('/marketplace') . '&categorie=' . rawurlencode($cName)) ?>">
        <span class="home-cat-icon" aria-hidden="true"><?= e($cInfo['icon']) ?></span>
        <h3 class="home-cat-title"><?= e($cName) ?></h3>
        <p class="home-cat-desc"><?= e($cInfo['description']) ?></p>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="home-regions-card">
    <strong class="home-regions-title">📍 Explorez les productions par Gouvernorat tunisien :</strong>
    <p class="muted">Accédez aux offres agricoles locales et réduisez les distances logistiques :</p>
    <div class="tunisia-regions-strip">
      <?php foreach ($regions as $reg): ?>
        <a class="region-pill-tag" href="<?= e(url('/marketplace') . '&gouvernorat=' . rawurlencode($reg)) ?>">📍 <?= e($reg) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="container callout">
  <div>
    <div class="eyebrow">FAISONS POUSSER LE CHANGEMENT</div>
    <h2>Votre prochaine récolte<br>se valorise ici.</h2>
  </div>
  <a class="button light" href="<?= e(url('/inscription')) ?>">Créer mon compte ECOAGRI ↗</a>
</section>
