<?php
  $sellerReviews = $sellerReviews ?? [];
  $productComments = $productComments ?? [];
  $csrfToken = Session::csrfToken();
?>
<div class="dash-kpi-strip">
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Avis vendeurs vérifiés</span>
    <strong class="dash-kpi-value"><?= count($sellerReviews) ?></strong>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Questions & commentaires produits</span>
    <strong class="dash-kpi-value"><?= count($productComments) ?></strong>
  </div>
</div>

<div class="panel data-panel form-field-block-lg">
  <h3>Modération des avis vendeurs</h3>
  <?php if (empty($sellerReviews)): ?>
    <p class="muted">Aucun avis vendeur enregistré pour le moment.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Vendeur</th>
            <th>Acheteur</th>
            <th>Produit / Commande</th>
            <th>Note</th>
            <th>Commentaire</th>
            <th class="col-actions-right">Modération</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($sellerReviews as $rev): ?>
            <tr>
              <td>#<?= (int)$rev['id_avis'] ?></td>
              <td><a href="<?= e(seller_profile_url((int)$rev['id_vendeur'])) ?>"><strong><?= e($rev['vendeur_nom'] ?? 'Vendeur') ?></strong></a></td>
              <td><?= e($rev['acheteur_nom'] ?? 'Acheteur') ?></td>
              <td><?= e($rev['nom_produit'] ?? ('Commande #' . (int)$rev['id_commande'])) ?></td>
              <td><span class="comment-rating-stars"><?= str_repeat('★', (int)$rev['note']) ?></span> (<?= (int)$rev['note'] ?>/5)</td>
              <td><?= e($rev['commentaire'] ?? '—') ?></td>
              <td class="col-actions-right">
                <form method="post" action="<?= e(url('/admin/avis/supprimer')) ?>" class="delete-form-inline" data-confirm="Supprimer cet avis ?">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="id_avis" value="<?= (int)$rev['id_avis'] ?>">
                  <button type="submit" class="button small danger btn-compact">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="panel data-panel">
  <h3>Questions & commentaires produits</h3>
  <?php if (empty($productComments)): ?>
    <p class="muted">Aucun commentaire produit pour le moment.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Annonce</th>
            <th>Auteur</th>
            <th>Contenu</th>
            <th>Date</th>
            <th class="col-actions-right">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($productComments as $cm): ?>
            <tr>
              <td>#<?= (int)$cm['id_commentaire'] ?></td>
              <td><a href="<?= e(product_detail_url((int)$cm['id_produit'])) ?>"><strong><?= e($cm['nom_produit'] ?? 'Annonce') ?></strong></a></td>
              <td><?= e($cm['auteur'] ?? 'Membre') ?></td>
              <td><?= e($cm['contenu'] ?? '') ?></td>
              <td><?= e($cm['date_creation'] ?? '') ?></td>
              <td class="col-actions-right">
                <form method="post" action="<?= e(url('/marketplace/commentaire/supprimer')) ?>" class="delete-form-inline" data-confirm="Supprimer ce commentaire ?">
                  <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="id_commentaire" value="<?= (int)$cm['id_commentaire'] ?>">
                  <input type="hidden" name="return_to" value="/module?key=avis">
                  <button type="submit" class="button small danger btn-compact">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
