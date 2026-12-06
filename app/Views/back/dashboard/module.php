<div class="eyebrow">VOTRE ESPACE ECOAGRI</div>
<h1><?= e($module['name']) ?></h1>
<p class="intro"><?= e($module['description']) ?></p>

<?php if ($error): ?>
  <p class="flash flash-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($key === 'marketplace'): ?>
  <?php require __DIR__ . '/modules/marketplace.php'; ?>
<?php elseif ($key === 'parcelles'): ?>
  <?php require __DIR__ . '/modules/parcelles.php'; ?>
<?php elseif ($key === 'categories'): ?>
  <?php require __DIR__ . '/modules/categories.php'; ?>
<?php elseif ($key === 'avis'): ?>
  <?php require __DIR__ . '/modules/avis.php'; ?>
<?php elseif ($key === 'rapports'): ?>
  <?php require __DIR__ . '/modules/rapports.php'; ?>
<?php elseif ($key === 'parametres'): ?>
  <?php require __DIR__ . '/modules/parametres.php'; ?>
<?php else: ?>
  <?php require __DIR__ . '/modules/generic.php'; ?>
<?php endif; ?>

<p class="muted" style="margin-top: 30px;">Plateforme ECOAGRI · Écosystème agricole tunisien interconnecté.</p>
