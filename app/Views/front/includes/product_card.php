<?php
/**
 * Shared ECOAGRI Front-Office Product Card Partial.
 * Expects $product (array from Product::toArray()), $categories, $sellingModes, $favoriteIds.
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
$currentUri  = '/' . ltrim((string)($_GET['route'] ?? '/marketplace'), '/');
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
