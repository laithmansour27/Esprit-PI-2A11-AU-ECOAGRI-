<?php
  $categories   = $categories ?? [];
  $sellingModes = $sellingModes ?? [];
  $availabilities = $availabilities ?? [];
  $favoriteIds  = $favoriteIds ?? [];
  $activeAuctions = $activeAuctions ?? [];
  $closedAuctions = $closedAuctions ?? [];
?>
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> ENCHÈRES AGRICOLES EN DIRECT</div>
      <h1>Lots, cheptel & équipements aux enchères.</h1>
    </div>
    <div class="toolbar-actions-row">
      <a class="button small secondary" href="<?= e(url('/marketplace?mode_vente=enchere&sort=ending_soon')) ?>">Filtrer dans le catalogue ↗</a>
      <?php if (Auth::user()): ?>
        <a class="button small" href="<?= e(url('/module?key=marketplace&tab=auctions#auctionsSection')) ?>">Mes enchères ↗</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($activeAuctions)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">🔨</span>
      <h3>Aucune enchère active pour le moment.</h3>
      <p class="muted">Découvrez toutes les offres à prix fixe, négociables ou en location sur la marketplace.</p>
      <a class="button small" href="<?= e(url('/marketplace')) ?>">Explorer le catalogue ↗</a>
    </div>
  <?php else: ?>
    <div class="product-cards-grid">
      <?php foreach ($activeAuctions as $product): ?>
        <?php require __DIR__ . '/../includes/product_card.php'; ?>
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
          <?php require __DIR__ . '/../includes/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>
