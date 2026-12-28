<?php
  $categories   = $categories ?? [];
  $sellingModes = $sellingModes ?? [];
  $availabilities = $availabilities ?? [];
  $favoriteIds  = $favoriteIds ?? [];
?>
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> SÉLECTION PERSONNELLE</div>
      <h1>Mes produits favoris (<?= count($products) ?>)</h1>
    </div>
    <a class="button small secondary" href="<?= e(url('/marketplace')) ?>">Explorer la Marketplace ↗</a>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">❤️</span>
      <h3>Votre liste de favoris est vide.</h3>
      <p class="muted">Cliquez sur le cœur d’une annonce agricole pour la retrouver facilement ici et suivre l’évolution de son prix ou de son enchère.</p>
      <a class="button small" href="<?= e(url('/marketplace')) ?>">Découvrir les annonces ↗</a>
    </div>
  <?php else: ?>
    <div class="product-cards-grid">
      <?php foreach ($products as $product): ?>
        <?php require __DIR__ . '/../includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
