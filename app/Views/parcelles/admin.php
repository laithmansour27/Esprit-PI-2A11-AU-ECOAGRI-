<?php
/* Back Office Parcelles — variables : $user, $error, $parcelles, $stats, $typesSol, $statuts */
$pageTitle = 'Parcelles & cultures';
$active = 'admin-parcelles';
$mainClass = 'parcelles-page';
$extraStyles = array('assets/parcelles/css/parcelles.css');
$extraScripts = array('assets/parcelles/js/parcelles-common.js', 'assets/parcelles/js/admin-parcelles.js');
require __DIR__ . '/../admin/_layout_top.php';
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · PARCELLES & CULTURES</p>
    <h1>Parcelles &amp; cultures</h1>
    <p class="intro">Toutes les parcelles de la plateforme, leurs propriétaires et leurs cultures.</p>
  </div>
</section>

<section class="admin-kpis">
  <div class="admin-kpi"><span class="admin-kpi-icon tone-parcelles"><i class="fas fa-layer-group"></i></span><span><p>Parcelles</p><strong><?= fnum($stats['parcelles']) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-parcelles"><i class="fas fa-ruler-combined"></i></span><span><p>Surface totale</p><strong><?= fnum($stats['surface'], 2) ?></strong><small>hectares</small></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-users"><i class="fas fa-users"></i></span><span><p>Agriculteurs</p><strong><?= fnum($stats['agriculteurs']) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-conseils"><i class="fas fa-seedling"></i></span><span><p>Cultures en cours</p><strong><?= fnum($stats['culturesActives']) ?></strong></span></div>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-map-marked-alt"></i> Registre des parcelles <span class="admin-count"><?= count($parcelles) ?></span></h2>
    <?= table_tools('tblParcelles', 'Parcelle, propriétaire, culture…', array(
        'sol' => array('Sol', $typesSol),
        'proprio' => array('Propriétaire', array('Attribuée', 'Non attribuée')),
    )) ?>
  </div>

  <?php if (empty($parcelles)): ?>
    <p class="admin-empty"><i class="fas fa-map"></i>Aucune parcelle enregistrée.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblParcelles">
        <thead>
          <tr><th>PARCELLE</th><th>PROPRIÉTAIRE</th><th class="num">SURFACE</th><th>SOL</th><th>CULTURES</th><th><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody id="adminTableBody">
          <?php foreach ($parcelles as $p): ?>
            <?php $parcelleJson = json_encode(array_diff_key($p, array('cultures' => 1)), JSON_UNESCAPED_UNICODE); ?>
            <tr data-sol="<?= h($p['sol']) ?>" data-proprio="<?= $p['owner'] ? 'Attribuée' : 'Non attribuée' ?>">
              <td><strong><?= h($p['nom']) ?></strong><small class="cell-sub"><i class="fas fa-map-marker-alt"></i> <?= h($p['localisation']) ?></small></td>
              <td>
                <?php if ($p['owner']): ?>
                  <?= h($p['owner']) ?><small class="cell-sub"><?= h($p['ownerEmail']) ?></small>
                <?php else: ?>
                  <?= badge('Non attribuée', 'neutral') ?>
                <?php endif; ?>
                <small class="cell-sub">Exploitant : <?= h($p['agriculteur']) ?></small>
              </td>
              <td class="num"><?= fnum($p['surface'], 2) ?> ha</td>
              <td><?= badge($p['sol'], 'neutral') ?></td>
              <td>
                <?php if (empty($p['cultures'])): ?>
                  <span class="cell-sub">Aucune culture</span>
                <?php endif; ?>
                <?php foreach ($p['cultures'] as $c): ?>
                  <?php $cultureJson = json_encode($c, JSON_UNESCAPED_UNICODE); ?>
                  <div class="culture-line">
                    <span><?= h($c['nom']) ?> <small>(<?= fdate($c['dateSemis']) ?> → <?= fdate($c['dateRecolte']) ?>)</small></span>
                    <?= badge($c['statut']) ?>
                    <button type="button" class="admin-action admin-action--neutral" data-culture="<?= h($cultureJson) ?>" data-action="edit-culture" title="Modifier" aria-label="Modifier la culture <?= h($c['nom']) ?>"><i class="fas fa-pen"></i></button>
                    <button type="button" class="admin-action admin-action--danger" data-culture="<?= h($cultureJson) ?>" data-action="delete-culture" title="Supprimer" aria-label="Supprimer la culture <?= h($c['nom']) ?>"><i class="fas fa-times"></i></button>
                  </div>
                <?php endforeach; ?>
              </td>
              <td><div class="row-actions">
                <button type="button" class="admin-action admin-action--neutral" data-parcelle="<?= h($parcelleJson) ?>" data-action="edit-parcelle" title="Modifier" aria-label="Modifier la parcelle <?= h($p['nom']) ?>"><i class="fas fa-pen"></i></button>
                <button type="button" class="admin-action admin-action--danger" data-parcelle="<?= h($parcelleJson) ?>" data-action="delete-parcelle" title="Supprimer" aria-label="Supprimer la parcelle <?= h($p['nom']) ?>"><i class="fas fa-trash-alt"></i></button>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblParcelles" hidden>Aucune parcelle ne correspond à la recherche.</p>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/_edit_dialogs.php'; ?>
<?php require __DIR__ . '/../admin/_layout_bottom.php'; ?>
