<div class="module-overview module-overview-public-intro">
    <section class="module-overview-hero" aria-labelledby="public-module-title">
        <div class="container module-overview-hero-inner">
            <p class="module-overview-eyebrow"><?= e($publicOverview['eyebrow']) ?></p>
            <span class="module-overview-icon" aria-hidden="true"><?= e($publicOverview['icon']) ?></span>
            <h1 id="public-module-title"><?= e($publicOverview['title']) ?></h1>
            <p class="module-overview-lead"><?= e($publicOverview['lead']) ?></p>
            <div class="module-overview-actions">
                <a class="module-overview-button" href="<?= e($publicOverview['contentAnchor']) ?>">
                    <?= e($publicOverview['contentLabel']) ?> <span aria-hidden="true"><?= !empty($publicOverview['contentExternal']) ? '↗' : '↓' ?></span>
                </a>
            </div>
        </div>
    </section>

    <section class="container module-overview-features" aria-labelledby="public-module-features-title">
        <p class="module-overview-section-label">ECOAGRI · <?= e($publicOverview['title']) ?></p>
        <h2 id="public-module-features-title"><?= e($publicOverview['sectionTitle']) ?></h2>
        <div class="module-overview-grid">
            <?php foreach ($publicOverview['features'] as $index => $feature): ?>
                <article class="module-overview-card">
                    <span class="module-overview-card-number"><?= e(sprintf('%02d', $index + 1)) ?></span>
                    <h3><?= e($feature['title']) ?></h3>
                    <p><?= e($feature['text']) ?></p>
                    <?php if (!empty($feature['href']) && !empty($feature['linkLabel'])): ?>
                        <a class="module-overview-button module-overview-button-light" href="<?= e($feature['href']) ?>">
                            <?= e($feature['linkLabel']) ?> <span aria-hidden="true">↗</span>
                        </a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</div>
