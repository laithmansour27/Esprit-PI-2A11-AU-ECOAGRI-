<?php
$pageTitle = 'Conseils & alertes';
$active = 'admin-conseils';
require __DIR__ . '/_layout_top.php';

$publications = isset($publications) ? $publications : array();
$nbAlertes = count(array_filter($publications, function ($p) { return $p['kind'] === 'alerte'; }));
$nbCritiques = count(array_filter($publications, function ($p) { return $p['level'] === 'Critique'; }));
$types = array_values(array_unique(array_column($publications, 'type')));
sort($types);
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · CONSEILS & ALERTES</p>
    <h1>Conseils &amp; alertes</h1>
    <p class="intro">Toutes les publications des conseillers : modérez ou retirez les contenus obsolètes.</p>
  </div>
</section>

<section class="admin-kpis">
  <div class="admin-kpi"><span class="admin-kpi-icon tone-conseils"><i class="fas fa-bullhorn"></i></span><span><p>Publications</p><strong><?= fnum(count($publications)) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-conseils"><i class="fas fa-lightbulb"></i></span><span><p>Conseils</p><strong><?= fnum(count($publications) - $nbAlertes) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-market"><i class="fas fa-exclamation-triangle"></i></span><span><p>Alertes</p><strong><?= fnum($nbAlertes) ?></strong></span></div>
  <div class="admin-kpi"><span class="admin-kpi-icon tone-dechets"><i class="fas fa-fire"></i></span><span><p>Critiques</p><strong><?= fnum($nbCritiques) ?></strong></span></div>
</section>

<section class="panel admin-panel">
  <div class="admin-panel-head">
    <h2><i class="fas fa-newspaper"></i> Publications <span class="admin-count"><?= count($publications) ?></span></h2>
    <?= table_tools('tblPublications', 'Titre, auteur, message…', array(
        'type' => array('Type', $types),
        'niveau' => array('Niveau', array('Info', 'Important', 'Critique')),
    )) ?>
  </div>
  <?php if (empty($publications)): ?>
    <p class="admin-empty"><i class="fas fa-bullhorn"></i>Aucune publication.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table" id="tblPublications">
        <thead><tr><th>DATE</th><th>PUBLICATION</th><th>TYPE</th><th>NIVEAU</th><th>AUTEUR</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($publications as $p): ?>
            <tr data-type="<?= h($p['type']) ?>" data-niveau="<?= h($p['level']) ?>">
              <td class="nowrap"><?= fdate($p['date']) ?></td>
              <td><strong><?= h($p['title']) ?></strong><small class="cell-sub"><?= h(mb_strimwidth((string)$p['message'], 0, 110, '…', 'UTF-8')) ?></small></td>
              <td><?= badge($p['type'], $p['kind'] === 'alerte' ? 'warning' : 'success') ?></td>
              <td><?= badge($p['level']) ?></td>
              <td><?= h($p['author']) ?></td>
              <td><div class="row-actions">
                <?= action_button('publications.delete', array('id' => $p['id'], 'kind' => $p['kind']), 'fa-trash-alt', 'Supprimer', 'Supprimer la publication « ' . $p['title'] . ' » ?', 'Publication supprimée.') ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="admin-empty" data-empty-for="tblPublications" hidden>Aucun résultat.</p>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
