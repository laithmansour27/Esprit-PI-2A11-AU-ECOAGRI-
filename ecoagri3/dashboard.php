<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$user = require_login();
$pageTitle = 'Tableau de bord';
$activePage = 'dashboard';
$stats = null;
$error = null;

try {
    $stats = db_call(function (PDO $db) use ($user): array {
        $isAdmin = $user['role'] === 'administrateur';
        $userId = (int)$user['id_user'];

        $parcelQuery = $isAdmin
            ? 'SELECT COUNT(*) AS total, COALESCE(SUM(surface_ha), 0) AS surface FROM parcelle'
            : 'SELECT COUNT(*) AS total, COALESCE(SUM(surface_ha), 0) AS surface FROM parcelle WHERE id_user = ?';
        $parcelStatement = $db->prepare($parcelQuery);
        $parcelStatement->execute($isAdmin ? [] : [$userId]);
        $parcels = $parcelStatement->fetch();

        $activeCultures = "statut NOT IN ('Récolté', 'récoltée', 'Récoltée')";
        $cultureQuery = $isAdmin
            ? "SELECT COUNT(*) FROM culture WHERE $activeCultures"
            : "SELECT COUNT(*) FROM culture c JOIN parcelle p ON p.id_parcelle = c.id_parcelle WHERE p.id_user = ? AND c.$activeCultures";
        $cultureStatement = $db->prepare($cultureQuery);
        $cultureStatement->execute($isAdmin ? [] : [$userId]);

        if ($isAdmin) {
            $productQuery = 'SELECT COUNT(*) FROM produit';
            $productParameters = [];
            $productLabel = 'Produits en vente';
        } elseif ($user['role'] === 'acheteur') {
            $productQuery = 'SELECT COUNT(*) FROM produit WHERE valide = 1 AND stock > 0';
            $productParameters = [];
            $productLabel = 'Produits disponibles';
        } else {
            $productQuery = 'SELECT COUNT(*) FROM produit WHERE id_user = ?';
            $productParameters = [$userId];
            $productLabel = 'Mes produits';
        }

        $productStatement = $db->prepare($productQuery);
        $productStatement->execute($productParameters);

        $irrigationStatement = $db->prepare('SELECT COUNT(*) FROM irrigation WHERE YEAR(date) = ? AND MONTH(date) = ?');
        $irrigationStatement->execute([(int)date('Y'), (int)date('m')]);

        return [
            'parcels' => (int)$parcels['total'],
            'surface' => (float)$parcels['surface'],
            'cultures' => (int)$cultureStatement->fetchColumn(),
            'products' => (int)$productStatement->fetchColumn(),
            'productLabel' => $productLabel,
            'irrigations' => (int)$irrigationStatement->fetchColumn(),
        ];
    });
} catch (RuntimeException $exception) {
    $error = $exception->getMessage();
}

$roleLabel = ucfirst($user['role']);
$initial = mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord | ECOAGRI</title>
  <link rel="icon" href="./logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="./style.css">
  <link rel="stylesheet" href="./dashboard-style.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="./index.html" aria-label="ECOAGRI accueil"><img src="./logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="./index.html"><span>Accueil</span></a></li>
        <li><a class="active" aria-current="page" href="./dashboard.php"><span>Vue D'ensemble</span></a></li>
        <li><a href="./parcelles.php"><span>Parcelles et Cultures</span></a></li>
        <li><a href="./irrigation.php"><span>Irrigation</span></a></li>
        <li><a href="./marketplace.php"><span>Marketplace</span></a></li>
        <li><a href="./dechets.php"><span>Dechets Agricoles</span></a></li>
        <li><a href="./conseils.php"><span>Conseils et Alertes</span></a></li>
        <li><a href="./users.php"><span>utilisateurs</span></a></li>
        <li><a href="./equipements.php"><span>Equipements</span></a></li>
        <li><a href="./profile.php"><span>Profil</span></a></li>
        <li><a href="./index.html" class="logout"><span>Se deconnecter</span></a></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Espace de gestion <span class="muted">/ Tableau de bord</span></span>
      <a class="profile" href="./profile.php"><div><strong><?= h($user['nom']) ?></strong><small><?= h($roleLabel) ?></small></div><span class="avatar"><?= h($initial) ?></span></a>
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

      <section class="modules-section" aria-label="Accès rapide">
        <h2 class="section-title"><i class="fas fa-th-large"></i> Accès rapide aux modules</h2>
        <div class="module-grid">
          <a class="module-card" href="./marketplace.php">
            <div class="module-icon module-icon--market"><i class="fas fa-store"></i></div>
            <div class="module-text"><h3>Marketplace</h3><p>Gérez vos offres et découvrez des produits locaux.</p></div>
          </a>
          <a class="module-card" href="./parcelles.php">
            <div class="module-icon module-icon--parcelles"><i class="fas fa-map-marked-alt"></i></div>
            <div class="module-text"><h3>Parcelles &amp; cultures</h3><p>Suivez l'état de vos parcelles et de vos cultures.</p></div>
          </a>
          <a class="module-card" href="./irrigation.php">
            <div class="module-icon module-icon--irrigation"><i class="fas fa-tint"></i></div>
            <div class="module-text"><h3>Irrigation</h3><p>Planifiez et suivez la consommation d'eau.</p></div>
          </a>
          <a class="module-card" href="./equipements.php">
            <div class="module-icon module-icon--equipements"><i class="fas fa-tractor"></i></div>
            <div class="module-text"><h3>Équipements</h3><p>Gérez la maintenance de votre matériel agricole.</p></div>
          </a>
          <a class="module-card" href="./dechets.php">
            <div class="module-icon module-icon--dechets"><i class="fas fa-recycle"></i></div>
            <div class="module-text"><h3>Déchets Agricoles</h3><p>Suivez le tri et la valorisation de vos déchets.</p></div>
          </a>
          <a class="module-card" href="./conseils.php">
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
