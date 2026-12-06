<?php
  $totalItems = array_sum(array_map('intval', $counts));
  $activeModulesCount = count($modules);
  $roleDisplay = ucfirst($user['nom_role'] ?? 'Membre');
?>
<div class="dash-overview-head">
  <div>
    <div class="eyebrow">TABLEAU DE BORD · <?= e(strtoupper($roleDisplay)) ?></div>
    <h1>Bonjour, <?= e($user['nom']) ?></h1>
    <p class="intro">Pilotez votre activité agricole, suivez vos ressources et accédez rapidement à vos espaces opérationnels.</p>
  </div>
  <div class="dash-overview-actions">
    <a class="button small" href="<?= e(url('/module') . '&key=' . (isset($modules['parcelles']) ? 'parcelles' : 'marketplace')) ?>">
      Accès rapide ↗
    </a>
  </div>
</div>

<?php if ($error): ?>
  <p class="flash flash-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<!-- Clean SaaS Summary Strip -->
<section class="dash-kpi-strip" aria-label="Indicateurs clés">
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Modules autorisés</span>
    <strong class="dash-kpi-value"><?= (int)$activeModulesCount ?></strong>
    <small class="muted">Espaces disponibles pour votre profil</small>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Enregistrements suivis</span>
    <strong class="dash-kpi-value"><?= (int)$totalItems ?></strong>
    <small class="muted">Total consolidé sur vos modules</small>
  </div>
  <div class="dash-kpi-card">
    <span class="dash-kpi-label">Rôle actif</span>
    <strong class="dash-kpi-value dash-kpi-role"><?= e($roleDisplay) ?></strong>
    <small class="muted">Permissions appliquées en temps réel</small>
  </div>
</section>

<!-- Compact Professional SaaS Banner -->
<div class="dashboard-banner">
  <div>
    <span class="eyebrow">PILOTAGE AGRONOMIQUE & COMMERCIAL</span>
    <h2>Des décisions éclairées. Des ressources préservées.</h2>
    <p>Centralisez le suivi de vos parcelles, vos consommations d’eau, vos récoltes et vos échanges directs sans intermédiaire.</p>
    <div class="dash-banner-links">
      <a class="button light small" href="<?= e(url('/module') . '&key=conseils') ?>">Voir les conseils ↗</a>
      <?php if (isset($modules['marketplace'])): ?>
        <a class="button light small" href="<?= e(url('/module') . '&key=marketplace') ?>">Ouvrir la Marketplace</a>
      <?php endif; ?>
    </div>
  </div>
  <img src="<?= e(asset('images/landscape.svg')) ?>" alt="Champs agricoles illustrés">
</div>

<div class="section-heading">
  <h2>Vos modules métier</h2>
  <span class="muted">Accès <?= e($user['nom_role']) ?> · <?= (int)$activeModulesCount ?> espace(s)</span>
</div>

<div class="module-grid">
  <?php foreach ($modules as $key => $module): ?>
    <a class="module-card" href="<?= e(url('/module') . '&key=' . $key) ?>">
      <div class="card-top">
        <span class="module-icon"><?= e($module['icon']) ?></span>
        <strong class="count"><?= isset($counts[$key]) ? e($counts[$key]) . ($counts[$key] === 200 ? '+' : '') : '—' ?></strong>
      </div>
      <h3><?= e($module['name']) ?></h3>
      <p><?= e($module['description']) ?></p>
      <span class="card-arrow" aria-hidden="true">↗</span>
    </a>
  <?php endforeach; ?>
</div>

<p class="muted dash-footnote">Indicateurs calculés sur les 200 premiers enregistrements accessibles par module.</p>
