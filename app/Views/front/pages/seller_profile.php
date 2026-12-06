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
<section class="container section">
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
      <a class="text-link" href="<?= e(url('/marketplace')) ?>">Retour au catalogue →</a>
    </div>
    <?php if (empty($listings)): ?>
      <div class="empty-state panel">
        <p class="muted">Ce vendeur n’a aucune annonce active actuellement.</p>
      </div>
    <?php else: ?>
      <div class="product-cards-grid">
        <?php foreach ($listings as $product): ?>
          <?php require __DIR__ . '/../includes/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
