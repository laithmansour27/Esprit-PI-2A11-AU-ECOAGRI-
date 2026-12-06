<?php
  $soilTypes = $soilTypes ?? [];
  $irrigationStatuses = $irrigationStatuses ?? [];
  $weather = $weather ?? [];
  $userPlots = $userPlots ?? [];
  $currentUser = Auth::user();
?>
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> CARTOGRAPHIE & PÉDOLOGIE AGRICOLE</div>
      <h1>Parcelles & gestion des sols.</h1>
    </div>
    <div class="toolbar-actions-row">
      <?php if ($currentUser): ?>
        <a class="button small" href="<?= e(url('/module') . '&key=parcelles') ?>">Gérer mes parcelles ↗</a>
      <?php else: ?>
        <a class="button small" href="<?= e(url('/connexion')) ?>">Gérer mon exploitation ↗</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($currentUser && !empty($userPlots)): ?>
    <div class="panel form-field-block-lg">
      <div class="orders-header-row">
        <div>
          <h2>Vos parcelles actives (<?= count($userPlots) ?>)</h2>
          <p class="muted">Aperçu rapide de votre parcellaire enregistré sur ECOAGRI.</p>
        </div>
        <a class="text-link" href="<?= e(url('/module') . '&key=parcelles') ?>">Ouvrir l’espace complet →</a>
      </div>
      <div class="plots-grid-container">
        <?php foreach (array_slice($userPlots, 0, 6) as $p): ?>
          <?php
            $pSol = $p['type_sol'] ?? 'Limoneux';
            $solInfo = $soilTypes[$pSol] ?? ['icon' => '🪨', 'badge' => 'badge-autre'];
            $irrKey = $p['statut_irrigation'] ?? 'pluviale';
            $irrInfo = $irrigationStatuses[$irrKey] ?? ['icon' => '⛅', 'label' => 'Pluviale'];
          ?>
          <article class="plot-card">
            <div class="plot-card-body">
              <div class="plot-meta-row">
                <span class="badge-soil-pill <?= e($solInfo['badge']) ?>"><?= $solInfo['icon'] ?> <?= e($pSol) ?></span>
                <span class="plot-surface-badge"><?= number_format((float)$p['surface_valeur'], 2, '.', ' ') ?> <?= e($p['unite_surface'] ?? 'ha') ?></span>
              </div>
              <h3 class="plot-card-title"><?= e($p['nom']) ?></h3>
              <div class="plot-card-location">📍 <?= e($p['localisation']) ?></div>
              <div class="plot-crop-pill">
                <?= $irrInfo['icon'] ?> <?= e($irrInfo['label']) ?>
                <?php if (!empty($p['culture_actuelle'])): ?>
                  · 🌾 <?= e($p['culture_actuelle']) ?>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Agro-Weather Summary -->
  <div class="panel form-field-block-lg">
    <div class="orders-header-row">
      <div>
        <h2><?= $weather['icon'] ?? '⛅' ?> Contexte agrométéorologique — <?= e($weather['region']) ?></h2>
        <p class="muted"><?= e($weather['condition']) ?> · Température : <strong><?= (int)$weather['temp'] ?>°C</strong> · Humidité : <strong><?= (int)$weather['humidity'] ?>%</strong> · Vent : <strong><?= (int)$weather['wind'] ?> km/h</strong></p>
      </div>
    </div>
    <p class="info-callout-box"><?= e($weather['advice']['traitement']['text'] ?? '') ?></p>
  </div>

  <!-- Tunisian Soils Catalog -->
  <div class="section-heading">
    <div>
      <div class="eyebrow">RÉFÉRENTIEL PÉDOLOGIQUE TUNISIEN</div>
      <h2>Les grands types de sols suivis.</h2>
    </div>
    <p>Adaptez vos cultures et vos rotations selon la rétention hydrique et la texture de chaque terrain.</p>
  </div>

  <div class="home-categories-grid">
    <?php foreach ($soilTypes as $soilName => $soilInfo): ?>
      <article class="home-cat-card">
        <span class="home-cat-icon" aria-hidden="true"><?= $soilInfo['icon'] ?></span>
        <h3 class="home-cat-title"><?= e($soilName) ?></h3>
        <p class="home-cat-desc"><?= e($soilInfo['desc']) ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
