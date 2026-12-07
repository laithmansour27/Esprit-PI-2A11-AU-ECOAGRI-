<?php
$pageTitle = 'Marketplace';
$active = 'admin-marketplace';
require __DIR__ . '/_layout_top.php';

$produits = isset($produits) ? $produits : array();
$commandes = isset($commandes) ? $commandes : array();
$enAttente = count(array_filter($produits, function ($p) { return (int)$p['valide'] === 0; }));
$chiffreAffaires = array_sum(array_column($commandes, 'total'));
$categories = array_values(array_unique(array_filter(array_column($produits, 'categorie'))));
sort($categories);
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · MARKETPLACE</p>
    <h1>Marketplace</h1>
    <p class="intro">Modérez les annonces publiées par les agriculteurs et suivez les commandes.</p>
  </div>
</section>

<section class="admin-kpis">
  <div class="admin-kpi"><span class="admin-kpi-icon tone-market"><i class="fas fa-box-open"></i></span><span><p>Annonces</p><strong><?= fnum(count($produits)) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-dechets"><i class="fas fa-hourglass-half"></i></span><span><p>À valider</p><strong><?= fnum($enAttente) ?></strong><small>annonce(s) masquée(s)</small></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-market"><i class="fas fa-shopping-basket"></i></span><span><p>Commandes</p><strong><?= fnum(count($commandes)) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-parcelles"><i class="fas fa-coins"></i></span><span><p>Montant commandé</p><strong><?= fnum($chiffreAffaires, 2) ?></strong><small>DT</small></span></div>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-box-open"></i> Annonces <span class="admin-count"><?= count($produits) ?></span></h2>
    <?= table_tools('tblProduits', 'Produit, vendeur, localisation…', array(
        'categorie' => array('Catégorie', $categories),
        'etat' => array('État', array('Publiée', 'Masquée')),
    )) ?>
  </div>
  <?php if (empty($produits)): ?>
    <p class="admin-empty"><i class="fas fa-box-open"></i>Aucune annonce.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblProduits">
        <thead><tr><th>PRODUIT</th><th>VENDEUR</th><th>CATÉGORIE</th><th class="num">PRIX</th><th class="num">STOCK</th><th class="num">COMMANDES</th><th>ÉTAT</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($produits as $p): ?>
            <?php $publie = (int)$p['valide'] === 1; ?>
            <tr data-categorie="<?= h($p['categorie']) ?>" data-etat="<?= $publie ? 'Publiée' : 'Masquée' ?>">
              <td><strong><?= h($p['nom']) ?></strong><small class="cell-sub"><?= h($p['localisation'] ?: '—') ?></small></td>
              <td><?= h($p['nom_agriculteur'] ?: '—') ?><small class="cell-sub"><?= h($p['proprietaire'] ? $p['proprietaire'] . ' · ' . $p['email'] : 'Compte inconnu') ?></small></td>
              <td><?= badge($p['categorie'] ?: '—', 'neutral') ?></td>
              <td class="num"><?= fnum($p['prix'], 2) ?> DT<small class="cell-sub">/ <?= h($p['unite'] ?: 'unité') ?></small></td>
              <td class="num"><?= fnum($p['stock']) ?></td>
              <td class="num"><?= fnum($p['nb_commandes']) ?><small class="cell-sub"><?= fnum($p['quantite_commandee']) ?> <?= h($p['unite']) ?></small></td>
              <td><?= $publie ? badge('Publiée', 'success') : badge('Masquée', 'warning') ?></td>
              <td><div class="row-actions">
                <?php if ($publie): ?>
                  <?= action_button('products.moderate', array('id' => $p['id_produit'], 'valide' => 0), 'fa-eye-slash', 'Masquer l\'annonce', 'Masquer « ' . $p['nom'] . ' » de la marketplace ?', 'Annonce masquée.', 'neutral') ?>
                <?php else: ?>
                  <?= action_button('products.moderate', array('id' => $p['id_produit'], 'valide' => 1), 'fa-check', 'Valider et publier', '', 'Annonce publiée.', 'success') ?>
                <?php endif; ?>
                <?= action_button('products.delete', array('id' => $p['id_produit']), 'fa-trash-alt', 'Supprimer', 'Supprimer « ' . $p['nom'] . ' » ? Ses ' . (int)$p['nb_commandes'] . ' commande(s) seront aussi supprimées.', 'Annonce supprimée.') ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblProduits" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-shopping-basket"></i> Commandes <span class="admin-count"><?= count($commandes) ?></span></h2>
    <?= table_tools('tblCommandes', 'Produit, acheteur…') ?>
  </div>
  <?php if (empty($commandes)): ?>
    <p class="admin-empty"><i class="fas fa-shopping-basket"></i>Aucune commande.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblCommandes">
        <thead><tr><th>DATE</th><th>ACHETEUR</th><th>PRODUIT</th><th class="num">QUANTITÉ</th><th class="num">TOTAL</th><th>STATUT</th></tr></thead>
        <tbody>
          <?php foreach ($commandes as $c): ?>
            <tr>
              <td class="nowrap"><?= fdate($c['date_commande']) ?></td>
              <td><strong><?= h($c['acheteur'] ?: '—') ?></strong></td>
              <td><?= h($c['produit']) ?><small class="cell-sub"><?= fnum($c['prix'], 2) ?> DT / <?= h($c['unite']) ?></small></td>
              <td class="num"><?= fnum($c['quantite']) ?> <?= h($c['unite']) ?></td>
              <td class="num"><strong><?= fnum($c['total'], 2) ?> DT</strong></td>
              <td><?= badge(ucfirst((string)$c['statut'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblCommandes" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
