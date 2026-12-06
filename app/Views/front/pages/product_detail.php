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
  $listStMeta     = $listingStatuses[$pListingStatus] ?? $listingStatuses['publiee'];
  $modeMeta       = $sellingModes[$pMode] ?? $sellingModes['prix_fixe'];
  $waUrl          = whatsapp_inquiry_url($pTel, $pNom, $sellerName, $pPrix, $pUnite);
  $primaryImgUrl  = !empty($images[0]['chemin_image'])
      ? product_image_url($images[0]['chemin_image'])
      : product_image_url($product['image'] ?? null);
?>
<section class="container section">
  <nav class="breadcrumb-trail" aria-label="Fil d'Ariane">
    <a href="<?= e(url('/marketplace')) ?>">← Retour au catalogue</a>
    <?php if ($pCat !== ''): ?>
      <span>/</span>
      <a href="<?= e(url('/marketplace') . '&categorie=' . rawurlencode($pCat)) ?>"><?= $catIcon ?> <?= e($pCat) ?></a>
    <?php endif; ?>
    <?php if ($pSubCat !== '' && strcasecmp($pSubCat, $pCat) !== 0): ?>
      <span>/</span>
      <a href="<?= e(url('/marketplace') . '&categorie=' . rawurlencode($pCat) . '&sous_categorie=' . rawurlencode($pSubCat)) ?>"><?= e($pSubCat) ?></a>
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
                  <?php if ($isOwnerOrAdmin): ?>
                    <div class="thumb-owner-controls">
                      <?php if (empty($img['est_principale'])): ?>
                        <form method="post" action="<?= e(url('/marketplace/images/principale')) ?>" class="form-inline-reset">
                          <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                          <input type="hidden" name="id_produit" value="<?= $pId ?>">
                          <input type="hidden" name="id_image" value="<?= (int)$img['id_image'] ?>">
                          <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                          <button type="submit" class="mini-action-btn" title="Définir comme principale">★</button>
                        </form>
                      <?php else: ?>
                        <span class="mini-badge-primary">Principale</span>
                      <?php endif; ?>
                      <form method="post" action="<?= e(url('/marketplace/images/supprimer')) ?>" class="form-inline-reset" data-confirm="Supprimer cette photo ?">
                        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_produit" value="<?= $pId ?>">
                        <input type="hidden" name="id_image" value="<?= (int)$img['id_image'] ?>">
                        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                        <button type="submit" class="mini-action-btn danger" title="Supprimer">✕</button>
                      </form>
                    </div>
                  <?php endif; ?>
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
          <?php if ($isOwnerOrAdmin): ?>
            <span class="badge-dispo <?= e($listStMeta['badge']) ?>"><?= $listStMeta['icon'] ?> <?= e($listStMeta['label']) ?></span>
          <?php endif; ?>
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
            <?php else: ?>
              <p class="info-callout-box">
                Vous êtes le propriétaire de cette annonce.
                <a href="<?= e(product_edit_url($pId)) ?>">Modifier l’annonce ↗</a> ·
                <a href="<?= e(url('/module?key=marketplace')) ?>">Gérer dans mon espace ↗</a>
              </p>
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
            <?php else: ?>
              <p class="info-callout-box">Consultez les offres reçues dans votre <a href="<?= e(url('/module') . '&key=marketplace#offersSection') ?>">espace vendeur</a>.</p>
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
                  <?php if (empty($auction['achat_confirme']) && ($currentUserId === $sellerId || $currentUserId === (int)$auction['id_gagnant'])): ?>
                    <form method="post" action="<?= e(url('/marketplace/enchere/confirmer-vente')) ?>" class="toolbar-spaced">
                      <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                      <input type="hidden" name="id_enchere" value="<?= (int)$auction['id_enchere'] ?>">
                      <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                      <button type="submit" class="button small">✓ Confirmer la commande (Paiement à la livraison)</button>
                    </form>
                  <?php elseif (!empty($auction['achat_confirme'])): ?>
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
          <?php require __DIR__ . '/../includes/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Similar Products -->
  <?php if (!empty($similarProducts)): ?>
    <div class="discovery-block-gap">
      <div class="section-heading section-heading-spaced">
        <h2>Produits similaires sur ECOAGRI.</h2>
        <a class="text-link" href="<?= e(url('/marketplace') . '&categorie=' . rawurlencode($mainProductCat)) ?>">Explorer la catégorie →</a>
      </div>
      <div class="product-cards-grid">
        <?php foreach ($similarProducts as $product): ?>
          <?php require __DIR__ . '/../includes/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</section>
