<?php
$role = (string) ($user['nom_role'] ?? '');
$eyebrow = $role === 'administrateur'
    ? 'PILOTAGE DE LA PLATEFORME'
    : ($role === 'conseiller' ? 'VOTRE ESPACE CONSEILLER' : 'VOTRE EXPLOITATION, EN UN REGARD');
$intro = $role === 'administrateur'
    ? 'Supervisez les utilisateurs et les informations de la plateforme.'
    : ($role === 'conseiller'
        ? 'Consultez les données agricoles et suivez les conseils publiés.'
        : 'Retrouvez les informations utiles à votre quotidien agricole.');
$visibleRowsLabel = (string) $visibleRows . ($hasCappedModule ? '+' : '');
?>
<div class="dashboard-redesign">
    <?php if ($error): ?>
        <p class="dashboard-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <header class="dashboard-intro">
        <p class="dashboard-eyebrow"><?= e($eyebrow) ?></p>
        <h1>Bonjour, <?= e($user['nom']) ?><span aria-hidden="true">✳</span></h1>
        <p><?= e($intro) ?></p>
    </header>

    <section class="dashboard-hero" aria-labelledby="dashboard-hero-title">
        <div class="dashboard-hero-copy">
            <p class="dashboard-hero-kicker">UNE NOUVELLE JOURNÉE POUR CULTIVER DEMAIN</p>
            <h2 id="dashboard-hero-title">Des décisions éclairées.<br>Des ressources préservées.</h2>
            <p>Consultez vos modules et les dernières informations agricoles de votre espace.</p>
            <a class="dashboard-hero-link" href="<?= e(route_url('/espace/module', ['key' => 'conseils'])) ?>">
                Voir les conseils <span aria-hidden="true">↗</span>
            </a>
        </div>
        <div class="dashboard-hero-art">
            <img src="<?= e(asset('images/landscape.svg')) ?>" alt="Illustration de champs agricoles">
        </div>
    </section>

    <?php if ($dashboardMetrics): ?>
        <section class="dashboard-kpi-section" aria-labelledby="dashboard-kpi-title">
            <div class="dashboard-section-heading">
                <h2 id="dashboard-kpi-title">Indicateurs clés</h2>
                <span>Enregistrements consultables dans votre espace</span>
            </div>

            <div class="dashboard-kpi-grid">
                <?php foreach ($dashboardMetrics as $metric): ?>
                    <article class="dashboard-kpi-card">
                        <div class="dashboard-kpi-top">
                            <div>
                                <h3><?= e($metric['name']) ?></h3>
                                <p><?= (int) $metric['count'] >= 200 ? 'Au moins 200 dossiers consultables' : 'Dossiers consultables' ?></p>
                            </div>
                            <div
                                class="dashboard-donut"
                                data-dashboard-donut="<?= (int) $metric['percent'] ?>"
                                aria-label="<?= (int) $metric['percent'] ?> % du plafond d’affichage"
                            >
                                <svg viewBox="0 0 72 72" aria-hidden="true">
                                    <circle class="dashboard-donut-track" cx="36" cy="36" r="30"></circle>
                                    <circle class="dashboard-donut-fill" cx="36" cy="36" r="30"></circle>
                                </svg>
                                <span><?= e($metric['displayCount']) ?></span>
                            </div>
                        </div>
                        <div class="dashboard-kpi-foot">
                            <span><i aria-hidden="true"></i> Affichage limité à 200 lignes par module</span>
                            <strong><?= (int) $metric['percent'] ?>%</strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="dashboard-modules-section" aria-labelledby="dashboard-modules-title">
        <div class="dashboard-modules-heading">
            <h2 id="dashboard-modules-title">Vos modules</h2>
            <span>Accès <?= e($role) ?></span>
        </div>

        <div class="dashboard-modules-grid">
            <?php foreach ($modules as $key => $module): ?>
                <?php
                $hasCount = array_key_exists($key, $counts);
                $count = $hasCount ? (int) $counts[$key] : null;
                $percent = $hasCount ? min(100, (int) round($count / 200 * 100)) : 0;
                $displayCount = !$hasCount ? '—' : ($count >= 200 ? '200+' : (string) $count);
                ?>
                <a class="dashboard-module-card" href="<?= e(route_url('/espace/module', ['key' => $key])) ?>">
                    <div class="dashboard-module-top">
                        <span class="dashboard-module-icon" aria-hidden="true"><?= e($module['icon']) ?></span>
                        <span class="dashboard-module-indicator">
                            <span class="dashboard-mini-donut" data-dashboard-mini="<?= $percent ?>">
                                <svg viewBox="0 0 36 36" aria-hidden="true">
                                    <circle class="dashboard-mini-track" cx="18" cy="18" r="16"></circle>
                                    <circle class="dashboard-mini-fill" cx="18" cy="18" r="16"></circle>
                                </svg>
                                <span><?= e($displayCount) ?></span>
                            </span>
                            <span class="dashboard-module-percent"><?= $hasCount ? $percent . '%' : '—' ?></span>
                        </span>
                    </div>
                    <h3><?= e($module['name']) ?></h3>
                    <p><?= e($module['description']) ?></p>
                    <span class="dashboard-module-arrow" aria-hidden="true">↗</span>
                </a>
            <?php endforeach; ?>
        </div>
        <p class="dashboard-data-note">Les indicateurs sont calculés sur les 200 premiers enregistrements accessibles par module. Le signe « + » indique que cette limite est atteinte.</p>
    </section>

    <section class="dashboard-overview" aria-labelledby="dashboard-overview-title">
        <div class="dashboard-section-heading">
            <h2 id="dashboard-overview-title">Vue générale — votre espace ECOAGRI</h2>
            <span>Données issues de la base de données</span>
        </div>

        <div class="dashboard-tabs" role="tablist" aria-label="Données du tableau de bord">
            <button class="dashboard-tab is-active" type="button" role="tab" aria-selected="true" aria-controls="dashboard-tab-summary" data-dashboard-tab="dashboard-tab-summary">Vue générale</button>
            <?php foreach ($modules as $key => $module): ?>
                <button class="dashboard-tab" type="button" role="tab" aria-selected="false" aria-controls="dashboard-tab-<?= e($key) ?>" data-dashboard-tab="dashboard-tab-<?= e($key) ?>"><?= e($module['name']) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="dashboard-tab-panel is-active" id="dashboard-tab-summary" role="tabpanel">
            <div class="dashboard-summary-grid">
                <article>
                    <h3>Modules accessibles</h3>
                    <strong><?= count($modules) ?> / <?= count(GeneralController::moduleDefinitions()) ?></strong>
                    <span>Selon votre rôle <?= e($role) ?></span>
                </article>
                <article>
                    <h3>Dossiers consultés</h3>
                    <strong><?= e($visibleRowsLabel) ?></strong>
                    <span>Répartis entre vos modules accessibles</span>
                </article>
                <article>
                    <h3>Plafond d’aperçu</h3>
                    <strong>200</strong>
                    <span>Enregistrements maximum par module</span>
                </article>
                <article>
                    <h3>Votre espace</h3>
                    <strong><?= e(ucfirst($role)) ?></strong>
                    <span>Tableau de bord personnalisé</span>
                </article>
            </div>
            <p class="dashboard-overview-text">
                <strong>ECOAGRI rassemble vos outils agricoles</strong> : parcelles et cultures, irrigation, équipements, déchets, conseils et alertes, ainsi que la gestion des utilisateurs selon les droits de votre compte. Les chiffres et aperçus ci-dessous proviennent des enregistrements accessibles dans votre session.
            </p>
        </div>

        <?php foreach ($modules as $key => $module): ?>
            <?php $rows = $rowsByModule[$key] ?? []; ?>
            <div class="dashboard-tab-panel" id="dashboard-tab-<?= e($key) ?>" role="tabpanel" hidden>
                <?php if ($error && !array_key_exists($key, $rowsByModule)): ?>
                    <p class="dashboard-empty">Les données de ce module sont temporairement indisponibles.</p>
                <?php elseif (!$rows): ?>
                    <p class="dashboard-empty">Aucun enregistrement accessible pour ce module.</p>
                <?php else: ?>
                    <?php $columns = array_keys($rows[0]); ?>
                    <div class="dashboard-table-wrap">
                        <table class="dashboard-data-table">
                            <thead>
                                <tr>
                                    <?php foreach ($columns as $column): ?>
                                        <th scope="col"><?= e($column) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($rows, 0, 8) as $row): ?>
                                    <tr>
                                        <?php foreach ($columns as $column): ?>
                                            <td><?= e((string) ($row[$column] ?? '—')) ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="dashboard-table-note">Aperçu des <?= min(8, count($rows)) ?> premières lignes. <?= count($rows) >= 200 ? 'Au moins 200 enregistrements sont consultables.' : count($rows) . ' enregistrement(s) consultable(s).' ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>
</div>
