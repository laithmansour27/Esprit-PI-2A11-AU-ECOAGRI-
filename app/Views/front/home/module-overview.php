<div class="module-overview">
    <section class="module-overview-hero" aria-labelledby="module-title">
        <div class="container module-overview-hero-inner">
            <p class="module-overview-eyebrow"><?= e($overview['eyebrow']) ?></p>
            <span class="module-overview-icon" aria-hidden="true"><?= e($module['icon']) ?></span>
            <h1 id="module-title"><?= e($module['name']) ?></h1>
            <p class="module-overview-lead"><?= e($overview['lead']) ?></p>
            <div class="module-overview-actions">
                <a class="module-overview-button module-overview-button-light" href="#module-features">Découvrir le module</a>
                <?php if ($canAccessModule): ?>
                    <a class="module-overview-button" href="<?= e(url($overview['privatePath'])) ?>">Accéder à mon espace <span aria-hidden="true">↗</span></a>
                <?php elseif ($isAuthenticated): ?>
                    <span class="module-overview-access-note">La gestion de ce module dépend de votre rôle.</span>
                <?php else: ?>
                    <a class="module-overview-button" href="<?= e(url('/connexion')) ?>">Se connecter pour gérer <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="container module-overview-features" id="module-features" aria-labelledby="module-features-title">
        <p class="module-overview-section-label">ECOAGRI · <?= e($module['name']) ?></p>
        <h2 id="module-features-title">Des outils pour mieux <em>vous organiser.</em></h2>
        <p class="module-overview-description"><?= e($module['description']) ?></p>

        <div class="module-overview-grid">
            <?php foreach ($overview['features'] as $index => $feature): ?>
                <article class="module-overview-card">
                    <span class="module-overview-card-number"><?= e(sprintf('%02d', $index + 1)) ?></span>
                    <h3><?= e($feature['title']) ?></h3>
                    <p><?= e($feature['text']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</div>
