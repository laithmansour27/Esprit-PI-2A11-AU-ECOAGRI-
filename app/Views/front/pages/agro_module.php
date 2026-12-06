<?php
  $currentUser = Auth::user();
  $pageKey = $pageKey ?? 'conseils';
?>
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> <?= e(strtoupper($eyebrow ?? 'SOLUTION ECOAGRI')) ?></div>
      <h1><?= e($heading ?? $title) ?></h1>
    </div>
    <div class="toolbar-actions-row">
      <?php if ($currentUser && in_array($currentUser['nom_role'] ?? '', $allowedRoles ?? [], true)): ?>
        <a class="button small" href="<?= e(url('/module') . '&key=' . $pageKey) ?>">Gérer dans mon espace ↗</a>
      <?php elseif (!$currentUser): ?>
        <a class="button small" href="<?= e(url('/connexion')) ?>">Accès membre ↗</a>
      <?php endif; ?>
    </div>
  </div>

  <p class="intro"><?= e($subtitle ?? '') ?></p>

  <?php if ($pageKey === 'irrigation'): ?>
    <div class="home-categories-grid form-field-block-lg">
      <?php foreach ($methods as $methodInfo): ?>
        <article class="home-cat-card">
          <span class="home-cat-icon" aria-hidden="true"><?= $methodInfo['icon'] ?></span>
          <h2 class="home-cat-title"><?= e($methodInfo['label']) ?></h2>
          <p class="home-cat-desc">Efficience hydrique : <strong><?= e($methodInfo['efficiency']) ?></strong></p>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($weather)): ?>
      <div class="panel">
        <h2><?= $weather['icon'] ?? '💧' ?> Recommandation hydrique — <?= e($weather['region']) ?></h2>
        <p class="info-callout-box"><?= e($weather['advice']['irrigation']['text'] ?? '') ?></p>
      </div>
    <?php endif; ?>

  <?php elseif ($pageKey === 'dechets'): ?>
    <div class="project-grid">
      <article class="panel">
        <span class="module-icon">♻️</span>
        <h2>Compostage & Amendements</h2>
        <p>Transformez les résidus de taille, fumiers et marcs de raisin en humus fertile pour régénérer la structure des sols.</p>
      </article>
      <article class="panel">
        <span class="module-icon">🫒</span>
        <h2>Valorisation Oléicole</h2>
        <p>Suivez vos volumes de grignons et margines afin de faciliter la collecte vers les unités de compostage ou d’énergie verte.</p>
      </article>
    </div>

  <?php else: ?>
    <?php if (!empty($publications)): ?>
      <div class="module-grid">
        <?php foreach ($publications as $pub): ?>
          <article class="panel">
            <div class="card-top">
              <span class="badge-dispo badge-dispo"><?= e($pub['Catégorie'] ?? $pub['Type'] ?? 'Conseil') ?></span>
              <span class="muted"><?= e($pub['Région'] ?? 'Tunisie') ?></span>
            </div>
            <h3><?= e($pub['Titre'] ?? 'Conseil agronomique') ?></h3>
            <p><?= e($pub['Contenu'] ?? '') ?></p>
            <small class="muted">Niveau : <?= e($pub['Niveau'] ?? 'Info') ?></small>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state panel">
        <span class="module-icon">☀</span>
        <h3>Aucune alerte publiée pour le moment.</h3>
        <p class="muted">Les conseillers agronomiques publient ici leurs alertes phytosanitaires et recommandations saisonnières.</p>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
