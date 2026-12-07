<?php
$pageTitle = "Vue d'ensemble";
$active = 'admin';
require __DIR__ . '/_layout_top.php';
?>
<section class="admin-page-head">
  <div>
    <p class="eyebrow">BACK OFFICE · PILOTAGE DE LA PLATEFORME</p>
    <h1>Bonjour, <?= h($user['nom']) ?></h1>
    <p class="intro">Toutes les gestions d'ECOAGRI en un coup d'œil. Cliquez sur une carte pour administrer la gestion correspondante.</p>
  </div>
</section>

<?php if (!empty($overview)): ?>
  <section class="admin-kpis" aria-label="Indicateurs par gestion">
    <a class="admin-kpi" href="<?= h(app_url('users')) ?>">
      <span class="admin-kpi-icon tone-users"><i class="fas fa-users"></i></span>
      <span><p>Utilisateurs</p><strong><?= fnum($overview['users']) ?></strong><small>comptes inscrits</small></span>
    </a>
    <a class="admin-kpi" href="<?= h(app_url('admin-parcelles')) ?>">
      <span class="admin-kpi-icon tone-parcelles"><i class="fas fa-map-marked-alt"></i></span>
      <span><p>Parcelles</p><strong><?= fnum($overview['parcelles']) ?></strong><small><?= fnum($overview['surface'], 2) ?> ha · <?= fnum($overview['cultures_actives']) ?> culture(s) en cours</small></span>
    </a>
    <a class="admin-kpi" href="<?= h(app_url('admin-irrigation')) ?>">
      <span class="admin-kpi-icon tone-irrigation"><i class="fas fa-tint"></i></span>
      <span><p>Irrigations</p><strong><?= fnum($overview['irrigations']) ?></strong><small><?= fnum($overview['volume'], 1) ?> m³ d'eau utilisés</small></span>
    </a>
    <a class="admin-kpi" href="<?= h(app_url('admin-equipements')) ?>">
      <span class="admin-kpi-icon tone-equipements"><i class="fas fa-tractor"></i></span>
      <span><p>Équipements</p><strong><?= fnum($overview['equipements']) ?></strong><small><?= fnum($overview['maintenances']) ?> maintenance(s)</small></span>
    </a>
    <a class="admin-kpi" href="<?= h(app_url('admin-dechets')) ?>">
      <span class="admin-kpi-icon tone-dechets"><i class="fas fa-recycle"></i></span>
      <span><p>Déchets</p><strong><?= fnum($overview['dechets']) ?></strong><small><?= fnum($overview['dechets_kg'], 1) ?> kg enregistrés</small></span>
    </a>
    <a class="admin-kpi" href="<?= h(app_url('admin-marketplace')) ?>">
      <span class="admin-kpi-icon tone-market"><i class="fas fa-store"></i></span>
      <span><p>Marketplace</p><strong><?= fnum($overview['produits']) ?></strong><small><?= fnum($overview['commandes']) ?> commande(s)</small></span>
    </a>
    <a class="admin-kpi" href="<?= h(app_url('admin-conseils')) ?>">
      <span class="admin-kpi-icon tone-conseils"><i class="fas fa-bullhorn"></i></span>
      <span><p>Publications</p><strong><?= fnum($overview['publications']) ?></strong><small>conseils et alertes</small></span>
    </a>
  </section>
<?php endif; ?>

<div class="admin-grid-2">
  <section class="panel admin-panel" aria-labelledby="todoTitle">
    <div class="admin-panel-head">
      <h2 id="todoTitle"><i class="fas fa-tasks"></i> À traiter</h2>
    </div>
    <?php
      $pendingTodo = array_filter(isset($todo) ? $todo : array(), function ($item) { return $item['count'] > 0; });
    ?>
    <?php if (empty($pendingTodo)): ?>
      <p class="admin-allgood"><i class="fas fa-check-circle"></i> Rien à traiter pour le moment.</p>
    <?php else: ?>
      <ul class="admin-todo">
        <?php foreach ($pendingTodo as $item): ?>
          <li>
            <a href="<?= h(app_url($item['route'])) ?>">
              <span class="todo-count badge badge--<?= h($item['tone']) ?>"><?= h($item['count']) ?></span>
              <span><i class="fas <?= h($item['icon']) ?>" aria-hidden="true"></i> <?= h($item['label']) ?></span>
              <i class="fas fa-chevron-right todo-arrow" aria-hidden="true"></i>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="panel admin-panel" aria-labelledby="rolesTitle">
    <div class="admin-panel-head">
      <h2 id="rolesTitle"><i class="fas fa-user-tag"></i> Utilisateurs par rôle</h2>
      <a class="text-link" href="<?= h(app_url('users')) ?>">Gérer →</a>
    </div>
    <?php if (!empty($userStats)): ?>
      <div class="role-bars">
        <?php foreach ($userStats['roles'] as $role): ?>
          <div>
            <div class="role-bar-label"><span><?= h($role['label']) ?></span><span><?= h($role['count']) ?> · <?= fnum($role['percentage'], 1) ?> %</span></div>
            <div class="role-bar-track"><div class="role-bar-fill" style="width: <?= h(number_format($role['percentage'], 1, '.', '')) ?>%; background: <?= h($role['color']) ?>;"></div></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="panel admin-panel" aria-labelledby="recentTitle">
  <div class="admin-panel-head">
    <h2 id="recentTitle"><i class="fas fa-user-plus"></i> Dernières inscriptions</h2>
  </div>
  <?php if (empty($recentUsers)): ?>
    <p class="admin-empty">Aucun utilisateur.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table">
        <thead><tr><th>NOM</th><th>E-MAIL</th><th>RÔLE</th><th>INSCRIT LE</th></tr></thead>
        <tbody>
          <?php foreach ($recentUsers as $u): ?>
            <tr>
              <td><strong><?= h($u['nom']) ?></strong></td>
              <td><?= h($u['email']) ?></td>
              <td><?= badge(UserModel::roleLabel($u['role']), $u['role'] === 'administrateur' ? 'info' : 'neutral') ?></td>
              <td class="nowrap"><?= fdate($u['date_creation']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
