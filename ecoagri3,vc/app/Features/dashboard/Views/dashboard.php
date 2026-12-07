<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/dashboard/css/dashboard.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="<?= h(app_url('home')) ?>"><span>Accueil</span></a></li>
        <li><a class="active" aria-current="page" href="<?= h(app_url('dashboard')) ?>"><span>Vue D'ensemble</span></a></li>
        <li><a href="<?= h(app_url('parcelles')) ?>"><span>Parcelles et Cultures</span></a></li>
        <li><a href="<?= h(app_url('irrigation')) ?>"><span>Irrigation</span></a></li>
        <li><a href="<?= h(app_url('marketplace')) ?>"><span>Marketplace</span></a></li>
        <li><a href="<?= h(app_url('dechets')) ?>"><span>Dechets Agricoles</span></a></li>
        <li><a href="<?= h(app_url('conseils')) ?>"><span>Conseils et Alertes</span></a></li>
        <li><a href="<?= h(app_url('users')) ?>"><span>utilisateurs</span></a></li>
        <li><a href="<?= h(app_url('equipements')) ?>"><span>Equipements</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Espace de gestion <span class="muted">/ Tableau de bord</span></span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= h($user['nom']) ?></strong><small><?= h($roleLabel) ?></small></div><span class="avatar"><?= h($initial) ?></span></a>
    </header>

    <main class="dashboard-main dashboard-view" id="main">
      <section class="welcome-section">
        <p class="eyebrow">VOTRE EXPLOITATION, EN UN REGARD</p>
        <h1>Bonjour, <?= h($user['nom']) ?></h1>
        <p class="intro">Voici un aperçu dynamique de votre espace agricole aujourd'hui.</p>
      </section>

      <?php if ($error !== null): ?>
        <p class="notice notice-error" role="alert"><?= h($error) ?></p>
      <?php elseif ($stats !== null): ?>
        <section class="kpi-grid" aria-label="Indicateurs">
          <article class="kpi-card">
            <div class="kpi-icon"><i class="fas fa-map-marked-alt"></i></div>
            <div class="kpi-info"><p class="muted">Parcelles · <?= h(number_format($stats['surface'], 2, ',', ' ')) ?> ha</p><h2 id="kpiParcelles"><?= h($stats['parcels']) ?></h2></div>
          </article>
          <article class="kpi-card">
            <div class="kpi-icon"><i class="fas fa-seedling"></i></div>
            <div class="kpi-info"><p class="muted">Cultures actives</p><h2 id="kpiCultures"><?= h($stats['cultures']) ?></h2></div>
          </article>
          <article class="kpi-card">
            <div class="kpi-icon"><i class="fas fa-store"></i></div>
            <div class="kpi-info"><p class="muted"><?= h($stats['productLabel']) ?></p><h2 id="kpiMarketplace"><?= h($stats['products']) ?></h2></div>
          </article>
          <article class="kpi-card">
            <div class="kpi-icon"><i class="fas fa-water"></i></div>
            <div class="kpi-info"><p class="muted">Irrigations ce mois</p><h2 id="kpiIrrigations"><?= h($stats['irrigations']) ?></h2></div>
          </article>
        </section>
      <?php endif; ?>

      <?php if ($userStats !== null): ?>
        <?php
          $chartStops = array();
          $chartStart = 0;
          foreach ($userStats['roles'] as $role):
              $chartEnd = $userStats['total'] > 0
                  ? $chartStart + ($role['count'] * 100 / $userStats['total'])
                  : $chartStart;
              $chartStops[] = $role['color'] . ' ' . number_format($chartStart, 2, '.', '') . '% ' . number_format($chartEnd, 2, '.', '') . '%';
              $chartStart = $chartEnd;
          endforeach;
          $chartBackground = $userStats['total'] > 0
              ? 'conic-gradient(' . implode(', ', $chartStops) . ')'
              : '#e1e8df';
        ?>
        <section class="user-roles-panel" aria-labelledby="userRolesTitle">
          <div class="user-roles-heading">
            <div>
              <p class="eyebrow">COMMUNAUTÉ ECOAGRI</p>
              <h2 id="userRolesTitle">Répartition des utilisateurs</h2>
            </div>
            <span class="user-roles-total"><?= h($userStats['total']) ?> utilisateur<?= $userStats['total'] > 1 ? 's' : '' ?></span>
          </div>
          <div class="user-roles-content">
            <div class="user-roles-chart" style="--user-roles-chart: <?= h($chartBackground) ?>;" role="img" aria-label="Répartition circulaire des utilisateurs par rôle">
              <div class="user-roles-chart-center">
                <strong><?= h($userStats['total']) ?></strong>
                <span>utilisateurs</span>
              </div>
            </div>
            <div class="user-roles-table-wrap">
              <table class="user-roles-table">
                <thead>
                  <tr><th>Rôle</th><th>Nombre</th><th>Pourcentage</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($userStats['roles'] as $role): ?>
                    <tr>
                      <td><span class="user-role-dot" style="--role-color: <?= h($role['color']) ?>;"></span><?= h($role['label']) ?></td>
                      <td><?= h($role['count']) ?></td>
                      <td><?= h(number_format($role['percentage'], 1, ',', ' ')) ?> %</td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <section class="auction-winners-panel" aria-labelledby="auctionWinnersTitle">
        <div class="auction-winners-heading">
          <div>
            <p class="eyebrow">RÉSULTATS DES ENCHÈRES</p>
            <h2 id="auctionWinnersTitle">Gagnants des enchères</h2>
          </div>
          <span class="auction-winners-total"><?= h(count($auctionWinners)) ?> gagnant<?= count($auctionWinners) === 1 ? '' : 's' ?></span>
        </div>
        <?php if (count($auctionWinners) > 0): ?>
          <div class="auction-winners-table-wrap">
            <table class="auction-winners-table">
              <thead>
                <tr>
                  <th>Gagnant</th>
                  <?php if ($canViewWinnerEmails): ?><th>E-mail</th><?php endif; ?>
                  <th>Déchet</th>
                  <th>Offre gagnante</th>
                  <th>Date de clôture</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($auctionWinners as $winner): ?>
                  <tr>
                    <td>
                      <?= h($winner['winner']) ?>
                      <?php if ($winner['demo']): ?><span class="auction-demo-badge">Démo</span><?php endif; ?>
                    </td>
                    <?php if ($canViewWinnerEmails): ?>
                      <td><?= h($winner['email'] ?: 'E-mail non associé') ?></td>
                    <?php endif; ?>
                    <td><?= h($winner['type']) ?> · <?= h(number_format($winner['quantity'], 1, ',', ' ')) ?> kg</td>
                    <td><?= h(number_format($winner['amount'], 2, ',', ' ')) ?> DT</td>
                    <td><time datetime="<?= h($winner['date']) ?>"><?= h(date('d/m/Y à H:i', strtotime($winner['date']))) ?></time></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="auction-winners-empty">Aucune enchère terminée avec une offre gagnante pour le moment.</p>
        <?php endif; ?>
      </section>

      <section class="modules-section" aria-label="Accès rapide">
        <h2 class="section-title"><i class="fas fa-th-large"></i> Accès rapide aux modules</h2>
        <div class="module-grid">
          <a class="module-card" href="<?= h(app_url('marketplace')) ?>">
            <div class="module-icon module-icon--market"><i class="fas fa-store"></i></div>
            <div class="module-text"><h3>Marketplace</h3><p>Gérez vos offres et découvrez des produits locaux.</p></div>
          </a>
          <a class="module-card" href="<?= h(app_url('parcelles')) ?>">
            <div class="module-icon module-icon--parcelles"><i class="fas fa-map-marked-alt"></i></div>
            <div class="module-text"><h3>Parcelles &amp; cultures</h3><p>Suivez l'état de vos parcelles et de vos cultures.</p></div>
          </a>
          <a class="module-card" href="<?= h(app_url('irrigation')) ?>">
            <div class="module-icon module-icon--irrigation"><i class="fas fa-tint"></i></div>
            <div class="module-text"><h3>Irrigation</h3><p>Planifiez et suivez la consommation d'eau.</p></div>
          </a>
          <a class="module-card" href="<?= h(app_url('equipements')) ?>">
            <div class="module-icon module-icon--equipements"><i class="fas fa-tractor"></i></div>
            <div class="module-text"><h3>Équipements</h3><p>Gérez la maintenance de votre matériel agricole.</p></div>
          </a>
          <a class="module-card" href="<?= h(app_url('dechets')) ?>">
            <div class="module-icon module-icon--dechets"><i class="fas fa-recycle"></i></div>
            <div class="module-text"><h3>Déchets Agricoles</h3><p>Suivez le tri et la valorisation de vos déchets.</p></div>
          </a>
          <a class="module-card" href="<?= h(app_url('conseils')) ?>">
            <div class="module-icon module-icon--conseils"><i class="fas fa-bullhorn"></i></div>
            <div class="module-text"><h3>Conseils &amp; Alertes</h3><p>Consultez les alertes météo et les conseils.</p></div>
          </a>
        </div>
      </section>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Plateforme intelligente de gestion agricole durable</footer>
  </div>
</body>
</html>
