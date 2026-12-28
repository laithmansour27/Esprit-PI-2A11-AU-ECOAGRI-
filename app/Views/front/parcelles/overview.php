<?php
/**
 * Vitrine publique en lecture seule : tableau général des parcelles et cultures actives.
 */
$formatDate = static function ($date): string {
    $time = strtotime((string) $date);

    return $time ? date('d/m/Y', $time) : '—';
};
$statutClass = static function ($status): string {
    if ($status === 'Récolté') {
        return 'is-done';
    }
    if ($status === 'Prêt à récolter') {
        return 'is-ready';
    }

    return 'is-growing';
};
$nbCulturesActives = count(array_filter(
    $cultures,
    static function ($culture): bool {
        return $culture['statut'] !== 'Récolté';
    }
));
?>
<?= parcelles_icons() ?>
<div class="pf-page">
    <section class="pf-hero">
        <div class="container pf-hero-inner">
            <div class="pf-hero-copy">
                <div class="eyebrow"><span class="status-dot"></span> NOS TERRES, NOS CULTURES</div>
                <h1>Parcelles &amp; cultures <em>en un coup d’œil.</em></h1>
                <p>Consultez les données de toutes les parcelles actives et les cultures qui y sont associées.</p>
                <div class="pf-hero-actions">
                    <a class="button" href="<?= h(url('/parcelles')) ?>#parcelles" data-scroll="parcelles">
                        <i class="fas fa-table" aria-hidden="true"></i> Voir le tableau
                    </a>
                    <a class="button button-outline" href="<?= h(url('/parcelles')) ?>#cultures" data-scroll="cultures">
                        <i class="fas fa-seedling" aria-hidden="true"></i> Voir les cultures
                    </a>
                </div>
            </div>
            <dl class="pf-stats">
                <div><dt>Parcelles actives</dt><dd><?= count($parcelles) ?></dd></div>
                <div><dt>Surface totale</dt><dd><?= h(rtrim(rtrim(number_format($totalSurface, 2, ',', ' '), '0'), ',')) ?> ha</dd></div>
                <div><dt>Cultures en cours</dt><dd><?= $nbCulturesActives ?></dd></div>
            </dl>
        </div>
    </section>

    <?php if ($error): ?>
        <div class="container"><p class="pf-alert" role="alert"><i class="fas fa-exclamation-triangle"></i> <?= h($error) ?></p></div>
    <?php endif; ?>

    <section class="container pf-section" id="parcelles" aria-labelledby="titreParcelles">
        <header class="pf-section-head">
            <p class="eyebrow">DONNÉES PUBLIQUES</p>
            <h2 id="titreParcelles">Vue générale des parcelles</h2>
            <p class="muted">Les cultures, leur état et leurs dates sont regroupés avec leur parcelle.</p>
        </header>

        <div class="pf-table-wrap" role="region" aria-label="Tableau général des parcelles et cultures" tabindex="0">
            <table class="pf-table">
                <caption class="sr-only">Parcelles actives et informations sur leurs cultures</caption>
                <thead>
                    <tr>
                        <th scope="col">Parcelle</th>
                        <th scope="col">Agriculteur</th>
                        <th scope="col">Localisation</th>
                        <th scope="col">Surface</th>
                        <th scope="col">Type de sol</th>
                        <th scope="col" id="cultures">Cultures</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($parcelles)): ?>
                        <tr><td class="pf-table-empty" colspan="6">Aucune parcelle active n’est actuellement publiée.</td></tr>
                    <?php else: ?>
                        <?php foreach ($parcelles as $parcel): ?>
                            <tr>
                                <th scope="row"><?= h($parcel['nom']) ?></th>
                                <td><?= h($parcel['owner'] ?? $parcel['agriculteur'] ?? '—') ?></td>
                                <td><?= h($parcel['localisation'] ?: '—') ?></td>
                                <td><?= h($parcel['surface']) ?> ha</td>
                                <td><?= h($parcel['sol'] ?: '—') ?></td>
                                <td>
                                    <?php if (empty($parcel['cultures'])): ?>
                                        <span class="pf-table-no-crops">Aucune culture enregistrée</span>
                                    <?php else: ?>
                                        <ul class="pf-table-crops">
                                            <?php foreach ($parcel['cultures'] as $culture): ?>
                                                <li>
                                                    <div class="pf-table-crop-heading">
                                                        <strong><?= h($culture['nom']) ?></strong>
                                                        <span class="pf-status <?= h($statutClass($culture['statut'])) ?>"><?= h($culture['statut']) ?></span>
                                                    </div>
                                                    <small>
                                                        Semis : <?= h($formatDate($culture['dateSemis'])) ?>
                                                        · Récolte prévue : <?= h($formatDate($culture['dateRecolte'])) ?>
                                                    </small>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if ($isAdmin): ?>
        <section class="pf-band" id="parcelles-supprimees" aria-labelledby="titreSupprimees">
            <div class="container pf-section">
                <header class="pf-section-head">
                    <p class="eyebrow">HISTORIQUE · ADMINISTRATEUR</p>
                    <h2 id="titreSupprimees">Parcelles supprimées</h2>
                    <p class="muted">Historique des parcelles retirées, réservé à l’administrateur.</p>
                </header>
                <div class="pf-table-wrap" role="region" aria-label="Historique des parcelles supprimées" tabindex="0">
                    <table class="pf-table">
                        <caption class="sr-only">Parcelles supprimées</caption>
                        <thead>
                            <tr>
                                <th scope="col">Parcelle</th>
                                <th scope="col">Agriculteur</th>
                                <th scope="col">Localisation</th>
                                <th scope="col">Surface</th>
                                <th scope="col">Type de sol</th>
                                <th scope="col">Date de suppression</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($supprimees)): ?>
                                <tr><td class="pf-table-empty" colspan="6">Aucune parcelle supprimée.</td></tr>
                            <?php else: ?>
                                <?php foreach ($supprimees as $parcel): ?>
                                    <tr>
                                        <th scope="row"><?= h($parcel['nom']) ?></th>
                                        <td><?= h($parcel['owner'] ?? $parcel['agriculteur'] ?? '—') ?></td>
                                        <td><?= h($parcel['localisation'] ?: '—') ?></td>
                                        <td><?= h($parcel['surface']) ?> ha</td>
                                        <td><?= h($parcel['sol'] ?: '—') ?></td>
                                        <td><?= h($formatDate($parcel['dateSuppression'] ?? null)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>
