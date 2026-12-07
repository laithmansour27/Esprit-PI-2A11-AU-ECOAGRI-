<?php
$pageTitle = 'Équipements';
$active = 'admin-equipements';
require __DIR__ . '/_layout_top.php';

$equipements = isset($equipements) ? $equipements : array();
$maintenances = isset($maintenances) ? $maintenances : array();
$etats = array_values(array_unique(array_filter(array_column($equipements, 'etat'))));
sort($etats);
$indisponibles = count(array_filter($equipements, function ($e) {
    return in_array($e['etat'], array('en maintenance', 'En maintenance', 'hors service', 'En panne'), true);
}));
$coutTotal = array_sum(array_column($maintenances, 'cout'));
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · ÉQUIPEMENTS & MAINTENANCES</p>
    <h1>Équipements</h1>
    <p class="intro">Le matériel agricole de tous les utilisateurs, son état et son historique de maintenance.</p>
  </div>
</section>

<section class="admin-kpis">
  <div class="admin-kpi"><span class="admin-kpi-icon tone-equipements"><i class="fas fa-tractor"></i></span><span><p>Équipements</p><strong><?= fnum(count($equipements)) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-dechets"><i class="fas fa-tools"></i></span><span><p>Indisponibles</p><strong><?= fnum($indisponibles) ?></strong><small>en maintenance ou en panne</small></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-equipements"><i class="fas fa-wrench"></i></span><span><p>Maintenances</p><strong><?= fnum(count($maintenances)) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-market"><i class="fas fa-coins"></i></span><span><p>Coût total</p><strong><?= fnum($coutTotal) ?></strong><small>DT de maintenance</small></span></div>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-tractor"></i> Parc d'équipements <span class="admin-count"><?= count($equipements) ?></span></h2>
    <?= table_tools('tblEquipements', 'Nom, type, propriétaire…', array('etat' => array('État', $etats))) ?>
  </div>
  <?php if (empty($equipements)): ?>
    <p class="admin-empty"><i class="fas fa-tractor"></i>Aucun équipement enregistré.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblEquipements">
        <thead><tr><th>ÉQUIPEMENT</th><th>PROPRIÉTAIRE</th><th>ACHAT</th><th>ÉTAT</th><th class="num">MAINTENANCES</th><th class="num">COÛT</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($equipements as $e): ?>
            <tr data-etat="<?= h($e['etat']) ?>">
              <td><strong><?= h($e['nom']) ?></strong><small class="cell-sub"><?= h($e['type'] ?: '—') ?></small></td>
              <td><?= h($e['proprietaire'] ?: 'Non attribué') ?></td>
              <td class="nowrap"><?= fdate($e['date_achat']) ?></td>
              <td><?= badge($e['etat']) ?></td>
              <td class="num"><?= fnum($e['nb_maintenances']) ?><small class="cell-sub"><?= $e['derniere_maintenance'] ? 'dernière : ' . fdate($e['derniere_maintenance']) : 'jamais' ?></small></td>
              <td class="num"><?= fnum($e['cout_total']) ?> DT</td>
              <td><div class="row-actions">
                <?= action_button('equipements.delete', array('id' => $e['id_equipement']), 'fa-trash-alt', 'Supprimer', 'Supprimer « ' . $e['nom'] . ' » et son historique de maintenance ?', 'Équipement supprimé.') ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblEquipements" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-wrench"></i> Historique des maintenances <span class="admin-count"><?= count($maintenances) ?></span></h2>
    <?= table_tools('tblMaintenances', 'Équipement, type, description…') ?>
  </div>
  <?php if (empty($maintenances)): ?>
    <p class="admin-empty"><i class="fas fa-wrench"></i>Aucune maintenance enregistrée.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblMaintenances">
        <thead><tr><th>DATE</th><th>ÉQUIPEMENT</th><th>TYPE</th><th>DESCRIPTION</th><th class="num">COÛT</th></tr></thead>
        <tbody>
          <?php foreach ($maintenances as $m): ?>
            <tr>
              <td class="nowrap"><?= fdate($m['date_maintenance']) ?></td>
              <td><strong><?= h($m['equipement']) ?></strong><small class="cell-sub"><?= h($m['proprietaire'] ?: '—') ?></small></td>
              <td><?= badge($m['type_maintenance'] ?: '—', 'neutral') ?></td>
              <td><?= h($m['description'] ?: '—') ?></td>
              <td class="num"><?= fnum($m['cout']) ?> DT</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblMaintenances" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
