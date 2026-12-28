
<?php
$moduleRoutes = [
    'parcelles' => '/espace/parcelles',
    'irrigation' => '/espace/irrigation',
    'marketplace' => '/marketplace',
    'equipements' => '/espace/equipements',
    'dechets' => '/espace/dechets',
    'conseils' => '/conseils',
];
?>

<section class="container">
    <div class="eyebrow">VOTRE ESPACE ECOAGRI</div>

    <h1>Bonjour, <?= e($user['nom']) ?> ☀</h1>

    <p class="intro">
        Retrouvez tous les outils nécessaires pour gérer votre exploitation agricole.
    </p>

    <?php if ($error): ?>
        <p class="flash flash-error" role="alert">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <div class="dashboard-banner">
        <div>
            <span class="eyebrow">UNE NOUVELLE JOURNÉE POUR CULTIVER DEMAIN</span>

            <h2>
                Des décisions éclairées.<br>
                Des ressources préservées.
            </h2>

            <p>
                Gérez vos parcelles, vos équipements et vos activités agricoles
                depuis un seul espace.
            </p>

            <a class="button light" href="<?= e(url('/espace/equipements')) ?>">
                Gérer mes équipements ↗
            </a>
        </div>

        <img
            src="<?= e(asset('images/landscape.svg')) ?>"
            alt="Illustration de champs agricoles"
        >
    </div>

    <div class="section-heading">
        <h2>Mes modules</h2>
        <span class="muted">Accès agriculteur</span>
    </div>

    <div class="module-grid">
        <?php foreach ($modules as $key => $module): ?>
            <?php if (isset($moduleRoutes[$key])): ?>
                <a
                    class="module-card"
                    href="<?= e(url($moduleRoutes[$key])) ?>"
                >
                    <div class="card-top">
                        <span class="module-icon">
                            <?= e($module['icon']) ?>
                        </span>

                        <strong class="count">
                            <?= isset($counts[$key])
                                ? e($counts[$key]) . ($counts[$key] === 200 ? '+' : '')
                                : '—' ?>
                        </strong>
                    </div>

                    <h3><?= e($module['name']) ?></h3>

                    <p><?= e($module['description']) ?></p>

                    <span class="card-arrow" aria-hidden="true">↗</span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <p class="muted">
        Les indicateurs représentent les 200 premiers enregistrements accessibles.
    </p>
</section>
