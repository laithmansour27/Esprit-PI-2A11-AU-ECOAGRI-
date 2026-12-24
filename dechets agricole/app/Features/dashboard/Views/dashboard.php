<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;0,9..144,900;1,9..144,400;1,9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/shared/style.css">
  <link rel="stylesheet" href="assets/dashboard/css/dashboard.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation latérale">
    <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="<?= h(app_url('home')) ?>"><span>Accueil</span></a></li>
        <li><a class="active" aria-current="page" href="<?= h(app_url('dashboard')) ?>"><span>Tableau de bord</span></a></li>
        <li><a href="<?= h(app_url('dechets')) ?>"><span>Déchets agricoles</span></a></li>
        <li><a href="<?= h(app_url('profile')) ?>"><span>Profil</span></a></li>
        <li><form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Se déconnecter</button></form></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Espace de gestion <span class="muted">/ Déchets agricoles</span></span>
      <a class="profile" href="<?= h(app_url('profile')) ?>"><div><strong><?= h($user['nom']) ?></strong><small><?= h($roleLabel) ?></small></div><span class="avatar"><?= h($initial) ?></span></a>
    </header>

    <main class="dashboard-main dashboard-view" id="main">
      <section class="welcome-section">
        <p class="eyebrow">GESTION DES DÉCHETS AGRICOLES</p>
        <h1>Bonjour, <?= h($user['nom']) ?></h1>
        <p class="intro">Suivez les déchets enregistrés, leur traitement et les enchères de valorisation.</p>
      </section>

      <?php if ($error !== null): ?>
        <p class="notice notice-error" role="alert"><?= h($error) ?></p>
      <?php elseif ($stats !== null): ?>
        <section class="kpi-grid" aria-label="Indicateurs des déchets agricoles">
          <article class="kpi-card"><div class="kpi-icon"><i class="fas fa-recycle"></i></div><div class="kpi-info"><p class="muted">Déchets enregistrés</p><h2><?= h($stats['waste']) ?></h2></div></article>
          <article class="kpi-card"><div class="kpi-icon"><i class="fas fa-weight-hanging"></i></div><div class="kpi-info"><p class="muted">Quantité en kg</p><h2><?= h(number_format($stats['quantityKg'], 2, ',', ' ')) ?></h2></div></article>
          <article class="kpi-card"><div class="kpi-icon"><i class="fas fa-truck"></i></div><div class="kpi-info"><p class="muted">Suivis en cours</p><h2><?= h($stats['plans']) ?></h2></div></article>
          <article class="kpi-card"><div class="kpi-icon"><i class="fas fa-gavel"></i></div><div class="kpi-info"><p class="muted">Enchères actives</p><h2><?= h($stats['auctions']) ?></h2></div></article>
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
            <div class="user-roles-chart" style="--user-roles-chart: <?= h($chartBackground) ?>;" role="img" aria-label="Répartition des utilisateurs par rôle">
              <div class="user-roles-chart-center">
                <strong><?= h($userStats['total']) ?></strong>
                <span>utilisateurs</span>
              </div>
            </div>
            <div class="user-roles-table-wrap">
              <table class="user-roles-table">
                <thead><tr><th>Rôle</th><th>Nombre</th><th>Pourcentage</th></tr></thead>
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
          <div><p class="eyebrow">RÉSULTATS DES ENCHÈRES</p><h2 id="auctionWinnersTitle">Gagnants des enchères</h2></div>
          <span class="auction-winners-total"><?= h(count($auctionWinners)) ?> gagnant<?= count($auctionWinners) === 1 ? '' : 's' ?></span>
        </div>
        <?php if (count($auctionWinners) > 0): ?>
          <div class="auction-winners-table-wrap">
            <table class="auction-winners-table">
              <thead><tr><th>Gagnant</th><?php if ($canViewWinnerEmails): ?><th>E-mail</th><?php endif; ?><th>Déchet</th><th>Offre gagnante</th><th>Date de clôture</th></tr></thead>
              <tbody>
                <?php foreach ($auctionWinners as $winner): ?>
                  <tr>
                    <td><?= h($winner['winner']) ?><?php if ($winner['demo']): ?><span class="auction-demo-badge">Démo</span><?php endif; ?></td>
                    <?php if ($canViewWinnerEmails): ?><td><?= h($winner['email'] ?: 'E-mail non associé') ?></td><?php endif; ?>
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

      <section class="modules-section" aria-label="Accès au module déchets agricoles">
        <h2 class="section-title"><i class="fas fa-recycle"></i> Déchets agricoles</h2>
        <div class="module-grid">
          <a class="module-card" href="<?= h(app_url('dechets')) ?>">
            <div class="module-icon module-icon--dechets"><i class="fas fa-recycle"></i></div>
            <div class="module-text"><h3>Gestion des déchets</h3><p>Enregistrez les déchets et suivez leur tri et leur valorisation.</p></div>
          </a>
        </div>
      </section>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Gestion durable des déchets agricoles</footer>
  </div>
</body>
</html>
