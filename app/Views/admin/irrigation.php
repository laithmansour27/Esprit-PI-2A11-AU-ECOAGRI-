<?php
$pageTitle = 'Irrigation';
$active = 'admin-irrigation';
require __DIR__ . '/_layout_top.php';

$irrigations = isset($irrigations) ? $irrigations : array();
$sources = isset($sources) ? $sources : array();
$totalVolume = array_sum(array_column($irrigations, 'volume_m3'));
$methodes = array_values(array_unique(array_filter(array_column($irrigations, 'methode'))));
sort($methodes);
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · GESTION DE L'IRRIGATION</p>
    <h1>Irrigation</h1>
    <p class="intro">Toutes les opérations d'irrigation de la plateforme et les sources d'eau utilisées.</p>
  </div>
</section>

<section class="admin-kpis">
  <div class="admin-kpi"><span class="admin-kpi-icon tone-irrigation"><i class="fas fa-tint"></i></span><span><p>Irrigations</p><strong><?= fnum(count($irrigations)) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-irrigation"><i class="fas fa-water"></i></span><span><p>Volume total</p><strong><?= fnum($totalVolume, 1) ?></strong><small>m³</small></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-irrigation"><i class="fas fa-faucet"></i></span><span><p>Sources d'eau</p><strong><?= fnum(count($sources)) ?></strong></span></div>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-list"></i> Opérations d'irrigation <span class="admin-count"><?= count($irrigations) ?></span></h2>
    <?= table_tools('tblIrrigations', 'Parcelle, source, propriétaire…', array('methode' => array('Méthode', $methodes))) ?>
  </div>
  <?php if (empty($irrigations)): ?>
    <p class="admin-empty"><i class="fas fa-tint-slash"></i>Aucune irrigation enregistrée.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblIrrigations">
        <thead><tr><th>DATE</th><th>PARCELLE</th><th>SOURCE</th><th>MÉTHODE</th><th class="num">VOLUME</th><th class="num">DURÉE</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($irrigations as $i): ?>
            <tr data-methode="<?= h($i['methode']) ?>">
              <td class="nowrap"><?= fdate($i['date']) ?></td>
              <td><strong><?= h($i['parcelle'] ?: '—') ?></strong><small class="cell-sub"><?= h($i['proprietaire'] ?: 'Propriétaire inconnu') ?></small></td>
              <td><?= h($i['source'] ?: '—') ?><small class="cell-sub"><?= h($i['source_type']) ?></small></td>
              <td><?= badge($i['methode'], 'info') ?></td>
              <td class="num"><?= fnum($i['volume_m3'], 1) ?> m³</td>
              <td class="num"><?= fnum($i['duree_min']) ?> min</td>
              <td><div class="row-actions">
                <?= action_button('irrigations.delete', array('id' => $i['id_irrigation']), 'fa-trash-alt', 'Supprimer', 'Supprimer cette opération d\'irrigation ?', 'Irrigation supprimée.') ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblIrrigations" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-faucet"></i> Sources d'eau <span class="admin-count"><?= count($sources) ?></span></h2>
    <?= table_tools('tblSources', 'Nom, type, localisation…') ?>
  </div>
  <?php if (empty($sources)): ?>
    <p class="admin-empty"><i class="fas fa-faucet"></i>Aucune source d'eau.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblSources">
        <thead><tr><th>SOURCE</th><th>TYPE</th><th class="num">CAPACITÉ</th><th class="num">UTILISATIONS</th><th class="num">VOLUME PRÉLEVÉ</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($sources as $s): ?>
            <tr>
              <td><strong><?= h($s['nom']) ?></strong><small class="cell-sub"><?= h($s['localisation'] ?: '—') ?></small></td>
              <td><?= badge($s['type'], 'neutral') ?></td>
              <td class="num"><?= $s['capacite_m3'] !== null ? fnum($s['capacite_m3']) . ' m³' : '—' ?></td>
              <td class="num"><?= fnum($s['nb_irrigations']) ?></td>
              <td class="num"><?= fnum($s['volume_total'], 1) ?> m³</td>
              <td><div class="row-actions">
                <?= action_button('sources.delete', array('id' => $s['id_source']), 'fa-trash-alt', 'Supprimer', 'Supprimer la source « ' . $s['nom'] . ' » ? Les irrigations liées seront conservées sans source.', 'Source supprimée.') ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblSources" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
