<?php
$pageTitle = 'Déchets agricoles';
$active = 'admin-dechets';
require __DIR__ . '/_layout_top.php';

$dechets = isset($dechets) ? $dechets : array();
$entreprises = isset($entreprises) ? $entreprises : array();
$encheres = isset($encheres) ? $encheres : array();
$planStats = isset($planStats) ? $planStats : array('total' => 0, 'completed' => 0, 'valorizedKg' => 0);
$statuts = array_values(array_unique(array_filter(array_column($dechets, 'statut'))));
sort($statuts);
$totalKg = array_sum(array_column($dechets, 'quantite'));
$nowMs = (int)(microtime(true) * 1000);
$today = date('Y-m-d');
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · DÉCHETS, SUIVI & ENCHÈRES</p>
    <h1>Déchets agricoles</h1>
    <p class="intro">Les déchets déclarés, leur plan de traitement, le répertoire des entreprises et les enchères.</p>
  </div>
</section>

<section class="admin-kpis">
  <div class="admin-kpi"><span class="admin-kpi-icon tone-dechets"><i class="fas fa-recycle"></i></span><span><p>Déchets</p><strong><?= fnum(count($dechets)) ?></strong><small><?= fnum($totalKg, 1) ?> kg</small></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-parcelles"><i class="fas fa-route"></i></span><span><p>Plans de traitement</p><strong><?= fnum($planStats['total']) ?></strong><small><?= fnum($planStats['completed']) ?> terminé(s)</small></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-conseils"><i class="fas fa-leaf"></i></span><span><p>Valorisé</p><strong><?= fnum($planStats['valorizedKg'], 1) ?></strong><small>kg traités</small></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-market"><i class="fas fa-gavel"></i></span><span><p>Enchères</p><strong><?= fnum(count($encheres)) ?></strong></span></div>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-recycle"></i> Déchets déclarés <span class="admin-count"><?= count($dechets) ?></span></h2>
    <?= table_tools('tblDechets', 'Type, propriétaire, entreprise…', array('statut' => array('Statut', $statuts))) ?>
  </div>
  <?php if (empty($dechets)): ?>
    <p class="admin-empty"><i class="fas fa-recycle"></i>Aucun déchet enregistré.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblDechets">
        <thead><tr><th>DÉCHET</th><th>PROPRIÉTAIRE</th><th>DATE</th><th class="num">QUANTITÉ</th><th>STATUT</th><th>PLAN DE TRAITEMENT</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($dechets as $d): ?>
            <?php $enRetard = $d['statut_suivi'] && $d['statut_suivi'] !== 'Terminé' && $d['date_limite'] < $today; ?>
            <tr data-statut="<?= h($d['statut']) ?>">
              <td><strong><?= h($d['type_dechet']) ?></strong></td>
              <td><?= h($d['proprietaire'] ?: 'Non attribué') ?></td>
              <td class="nowrap"><?= fdate($d['date_enregistrement']) ?></td>
              <td class="num"><?= fnum($d['quantite'], 1) ?> <?= h($d['unite'] ?: 'kg') ?></td>
              <td><?= badge($d['statut']) ?></td>
              <td>
                <?php if ($d['statut_suivi']): ?>
                  <?= badge($enRetard ? 'En retard' : $d['statut_suivi']) ?>
                  <small class="cell-sub"><?= h($d['filiere']) ?> · <?= h($d['entreprise'] ?: '—') ?> · avant le <?= fdate($d['date_limite']) ?></small>
                <?php else: ?>
                  <?= badge('Aucun plan', 'neutral') ?>
                <?php endif; ?>
              </td>
              <td><div class="row-actions">
                <?= action_button('waste.delete', array('id' => $d['id_dechet']), 'fa-trash-alt', 'Supprimer', 'Supprimer ce déchet et son plan de traitement ?', 'Déchet supprimé.') ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblDechets" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>

<div class="admin-grid-2">
  <section class="panel admin-panel">
    <div class="admin-panel-head">
      <h2><i class="fas fa-building"></i> Entreprises de traitement <span class="admin-count"><?= count($entreprises) ?></span></h2>
    </div>
    <?php if (empty($entreprises)): ?>
      <p class="admin-empty"><i class="fas fa-building"></i>Aucune entreprise dans le répertoire.</p>
    <?php else: ?>
      <div class="table-scroll">
        <table class="table">
          <thead><tr><th>ENTREPRISE</th><th>FILIÈRES</th><th class="num">PLANS</th><th>STATUT</th><th><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>
            <?php foreach ($entreprises as $e): ?>
              <?php $actif = (int)$e['actif'] === 1; ?>
              <tr>
                <td><strong><?= h($e['nom']) ?></strong><small class="cell-sub"><?= h($e['region'] ?: '—') ?><?= $e['telephone'] ? ' · ' . h($e['telephone']) : '' ?></small></td>
                <td><small><?= h($e['specialites']) ?></small></td>
                <td class="num"><?= fnum($e['nb_plans']) ?></td>
                <td><?= $actif ? badge('Active', 'success') : badge('Inactive', 'neutral') ?></td>
                <td><div class="row-actions">
                  <?php if ($actif): ?>
                    <?= action_button('wasteCompanies.toggle', array('id' => $e['id_entreprise'], 'actif' => 0), 'fa-pause', 'Désactiver', 'Désactiver « ' . $e['nom'] . ' » ? Elle ne sera plus proposée aux agriculteurs.', 'Entreprise désactivée.', 'neutral') ?>
                  <?php else: ?>
                    <?= action_button('wasteCompanies.toggle', array('id' => $e['id_entreprise'], 'actif' => 1), 'fa-play', 'Réactiver', '', 'Entreprise réactivée.', 'success') ?>
                  <?php endif; ?>
                </div></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel admin-panel">
    <div class="admin-panel-head">
      <h2><i class="fas fa-gavel"></i> Enchères <span class="admin-count"><?= count($encheres) ?></span></h2>
    </div>
    <?php if (empty($encheres)): ?>
      <p class="admin-empty"><i class="fas fa-gavel"></i>Aucune enchère pour le moment.</p>
    <?php else: ?>
      <div class="table-scroll">
        <table class="table">
          <thead><tr><th>LOT</th><th class="num">PRIX</th><th>FIN</th><th>STATUT</th><th><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>
            <?php foreach ($encheres as $a): ?>
              <?php $terminee = $a['statut'] === 'ended' || (int)$a['end_ms'] <= $nowMs; ?>
              <tr>
                <td><strong><?= h($a['type_dechet']) ?></strong><small class="cell-sub"><?= fnum($a['quantite'], 1) ?> kg · <?= h($a['vendeur']) ?></small></td>
                <td class="num"><?= fnum($a['meilleure_offre'] !== null ? $a['meilleure_offre'] : $a['prix_depart'], 2) ?> DT<small class="cell-sub"><?= fnum($a['nb_offres']) ?> offre(s)</small></td>
                <td class="nowrap"><?= h(date('d/m/Y H:i', (int)($a['end_ms'] / 1000))) ?></td>
                <td><?= $terminee ? badge('Terminée', 'neutral') : badge('En cours', 'warning') ?></td>
                <td><div class="row-actions">
                  <?= action_button('auctions.delete', array('id' => $a['id_enchere']), 'fa-trash-alt', 'Supprimer', 'Supprimer cette enchère et toutes ses offres ?', 'Enchère supprimée.') ?>
                </div></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
