<?php
  $rep = $reportsSummary ?? [];
  $families = $families ?? [];
  $orderStatuses = $orderStatuses ?? [];
?>
<div class="dash-kpi-strip">
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Utilisateurs inscrits</span>
    <strong class="dash-kpi-value"><?= (int)$rep['users_total'] ?></strong>
    <small class="muted"><?= (int)$rep['verified_users'] ?> compte(s) vérifié(s)</small>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Annonces actives</span>
    <strong class="dash-kpi-value"><?= (int)$rep['products_active'] ?> <small class="muted">/ <?= (int)$rep['products_total'] ?></small></strong>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Volume commandes</span>
    <strong class="dash-kpi-value"><?= e(number_format((float)$rep['orders_gmv'], 2, ',', ' ')) ?> DT</strong>
    <small class="muted"><?= (int)$rep['orders_total'] ?> transaction(s)</small>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Enchères & Offres</span>
    <strong class="dash-kpi-value"><?= (int)$rep['auctions_active'] ?> / <?= (int)$rep['offers_pending'] ?></strong>
    <small class="muted">Enchères actives / Offres en attente</small>
  </div>
</div>

<div class="profile-cards-grid">
  <div class="panel data-panel">
    <h3>Répartition par famille agricole</h3>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Famille</th><th>Annonces</th><th>Vues</th></tr></thead>
        <tbody>
          <?php foreach ($rep['by_family'] as $bf): ?>
            <?php $fk = (string)$bf['famille_categorie']; ?>
            <tr>
              <td><strong><?= e($families[$fk]['label'] ?? $fk) ?></strong></td>
              <td><?= (int)$bf['nb'] ?></td>
              <td><?= (int)$bf['total_vues'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel data-panel">
    <h3>État des commandes</h3>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Statut</th><th>Commandes</th><th>Montant (DT)</th></tr></thead>
        <tbody>
          <?php foreach ($rep['by_order_status'] as $bo): ?>
            <?php $sk = (string)$bo['statut']; ?>
            <tr>
              <td><span class="badge-dispo <?= e($orderStatuses[$sk]['badge'] ?? 'badge-dispo') ?>"><?= e($orderStatuses[$sk]['label'] ?? $sk) ?></span></td>
              <td><?= (int)$bo['nb'] ?></td>
              <td><?= e(number_format((float)$bo['montant'], 2, ',', ' ')) ?> DT</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel data-panel toolbar-spaced">
  <h3>Activité des vendeurs</h3>
  <div class="table-scroll">
    <table>
      <thead><tr><th>Vendeur</th><th>Gouvernorat</th><th>Statut</th><th>Annonces</th><th>Livrées</th><th>Note</th></tr></thead>
      <tbody>
        <?php foreach ($rep['top_sellers'] as $ts): ?>
          <tr>
            <td><a href="<?= e(seller_profile_url((int)$ts['id_user'])) ?>"><strong><?= e($ts['nom']) ?></strong></a></td>
            <td><?= e($ts['gouvernorat'] ?? 'Tunisie') ?></td>
            <td><?= !empty($ts['est_verifie']) ? '<span class="badge-verified">✓ Vérifié</span>' : '<span class="badge-dispo">Standard</span>' ?></td>
            <td><?= (int)$ts['nb_annonces'] ?></td>
            <td><?= (int)$ts['nb_livrees'] ?></td>
            <td><?= (float)$ts['note_moy'] > 0 ? e($ts['note_moy']) . ' ★' : '—' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
