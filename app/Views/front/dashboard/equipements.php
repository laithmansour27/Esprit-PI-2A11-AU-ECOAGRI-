
<?php
$isAdmin = false;

$totalEquipements = count($equipements);
$totalMaintenances = count($maintenances);
$totalDepenses = array_sum(array_map(
    static fn ($maintenance) => (float) ($maintenance['cout'] ?? 0),
    $maintenances
));
?>

<div class="farmer-equipment-page">


    <div class="farmer-equipment-content">
        <header class="farmer-equipment-header">
            <div>
                <p class="farmer-equipment-eyebrow">GESTION DE L'EXPLOITATION</p>
                <h1>Équipements & maintenances</h1>
                <p>Gérez votre matériel agricole et suivez son entretien.</p>
            </div>
        </header>

        <?php foreach (($flashes ?? []) as $flash): ?>
            <p class="flash flash-<?= e($flash['type']) ?>" role="status">
                <?= e($flash['message']) ?>
            </p>
        <?php endforeach; ?>

        <?php if (!empty($error)): ?>
            <div class="farmer-equipment-error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- RECHERCHE GLOBALE -->
        <label class="farmer-equipment-search farmer-equipment-global-search">
            <span>⌕</span>
            <input
                type="search"
                id="global-equipment-search"
                placeholder="Rechercher un nom, une date, un tarif, un technicien..."
                aria-label="Rechercher dans tous les tableaux"
            >
        </label>

        <section class="farmer-equipment-stats" aria-label="Résumé">
            <article class="farmer-equipment-stat">
                <span class="farmer-equipment-stat-icon">🚜</span>
                <div>
                    <p>Mes équipements</p>
                    <strong><?= $totalEquipements ?></strong>
                </div>
            </article>

            <article class="farmer-equipment-stat">
                <span class="farmer-equipment-stat-icon">🔧</span>
                <div>
                    <p>Maintenances enregistrées</p>
                    <strong><?= $totalMaintenances ?></strong>
                </div>
            </article>

            <article class="farmer-equipment-stat">
                <span class="farmer-equipment-stat-icon">💰</span>
                <div>
                    <p>Coût total des maintenances</p>
                    <strong><?= number_format($totalDepenses, 2, ',', ' ') ?> <small>DT</small></strong>
                </div>
            </article>
        </section>

        <!-- VUE D'ENSEMBLE DES ÉQUIPEMENTS -->
        <section class="farmer-equipment-section" id="vue-ensemble-equipements">
            <div class="farmer-equipment-section-heading">
                <div>
                    <p class="farmer-equipment-eyebrow">VOTRE MATÉRIEL</p>
                    <h2>Mon parc d'équipements</h2>
                    <p>Cliquez sur un équipement pour consulter ses informations et son historique.</p>
                </div>
                <span class="farmer-equipment-count">
                    <?= $totalEquipements ?> équipement(s)
                </span>
            </div>

            <?php if (empty($equipements)): ?>
                <div class="farmer-equipment-empty">
                    <span>🚜</span>
                    <h3>Aucun équipement enregistré</h3>
                    <p>Vos équipements apparaîtront ici après leur ajout.</p>
                </div>
            <?php else: ?>
                <div class="farmer-equipment-accordion" data-global-search-table>
                    <?php foreach ($equipements as $equipement): ?>
                        <?php
                        $equipementMaintenances = array_filter(
                            $maintenances,
                            static fn ($maintenance) =>
                                (int) $maintenance['id_equipement']
                                === (int) $equipement['id_equipement']
                        );
                        ?>

                        <details class="farmer-equipment-item" data-global-search-row>
                            <summary>
                                <span class="farmer-equipment-item-icon">🚜</span>

                                <span class="farmer-equipment-item-main">
                                    <strong><?= e($equipement['nom']) ?></strong>
                                    <small>
                                        <?= e($equipement['type'] ?: 'Type non précisé') ?>
                                    </small>
                                </span>

                                <span class="farmer-equipment-item-state">
                                    <?= e($equipement['etat'] ?: 'État non précisé') ?>
                                </span>

                                <span class="farmer-equipment-item-count">
                                    <?= count($equipementMaintenances) ?>
                                    maintenance(s)
                                </span>

                                <span class="farmer-equipment-chevron">⌄</span>
                            </summary>

                            <div class="farmer-equipment-item-details">
                                <div class="farmer-equipment-item-info">
                                    <div>
                                        <small>Date d'achat</small>
                                        <strong>
                                            <?= !empty($equipement['date_achat'])
                                                ? e(date('d/m/Y', strtotime($equipement['date_achat'])))
                                                : 'Non renseignée' ?>
                                        </strong>
                                    </div>

                                    <div>
                                        <small>Type</small>
                                        <strong><?= e($equipement['type'] ?: 'Non précisé') ?></strong>
                                    </div>

                                    <div>
                                        <small>État</small>
                                        <strong><?= e($equipement['etat'] ?: 'Non précisé') ?></strong>
                                    </div>
                                </div>

                                <h4>Historique des maintenances</h4>

                                <?php if (empty($equipementMaintenances)): ?>
                                    <p class="farmer-equipment-no-maintenance">
                                        Aucune maintenance enregistrée pour cet équipement.
                                    </p>
                                <?php else: ?>
                                    <div class="farmer-equipment-maintenance-list">
                                        <?php foreach ($equipementMaintenances as $maintenance): ?>
                                            <article class="farmer-equipment-maintenance-item">
                                                <div>
                                                    <strong>
                                                        <?= e($maintenance['description'] ?: 'Intervention sans description') ?>
                                                    </strong>
                                                    <small>
                                                        <?= !empty($maintenance['date_maintenance'])
                                                            ? e(date('d/m/Y', strtotime($maintenance['date_maintenance'])))
                                                            : 'Date non renseignée' ?>
                                                        ·
                                                        <?= e($maintenance['nom_technicien'] ?: 'Technicien non renseigné') ?>
                                                    </small>
                                                </div>

                                                <strong class="farmer-equipment-maintenance-cost">
                                                    <?= number_format((float) ($maintenance['cout'] ?? 0), 2, ',', ' ') ?> DT
                                                </strong>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- GESTION DES ÉQUIPEMENTS -->
        <section class="farmer-equipment-section" id="mes-equipements">
            <div class="farmer-equipment-section-heading">
                <div>
                    <p class="farmer-equipment-eyebrow">MON MATÉRIEL</p>
                    <h2>Mes équipements</h2>
                    <p>Ajoutez et gérez les équipements de votre exploitation.</p>
                </div>
                <span class="farmer-equipment-count"><?= $totalEquipements ?> équipement(s)</span>
            </div>

            <form method="post" action="<?= e(url('/espace/equipements/creer')) ?>"
                  class="farmer-equipment-create-form">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

                <h3>＋ Ajouter un équipement</h3>

                <div class="farmer-equipment-form-grid">
                    <label>
                        Nom de l'équipement
                        <input type="text" name="nom" maxlength="100" required
                               placeholder="Ex. Tracteur">
                    </label>

                    <label>
                        Type
                        <input type="text" name="type" maxlength="60"
                               placeholder="Ex. Machine agricole">
                    </label>

                    <label>
                        Date d'achat
                        <input type="date" name="date_achat">
                    </label>

                    <label>
                        État
                        <input type="text" name="etat" maxlength="40"
                               placeholder="Ex. Bon état">
                    </label>
                </div>

                <button type="submit" class="farmer-equipment-primary-button">
                    Ajouter l'équipement
                </button>
            </form>

            <?php if (empty($equipements)): ?>
                <div class="farmer-equipment-empty">
                    <span>🚜</span>
                    <h3>Aucun équipement pour le moment</h3>
                    <p>Ajoutez votre premier équipement avec le formulaire ci-dessus.</p>
                </div>
            <?php else: ?>
                <div class="farmer-equipment-table-wrap">
                    <table class="equipment-table farmer-equipment-table"
                           data-global-search-table>
                        <thead>
                            <tr>
                                <th>Équipement</th>
                                <th>Type</th>
                                <th>Date d'achat</th>
                                <th>État</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($equipements as $equipement): ?>
                            <tr data-global-search-row>
                                <td colspan="5">
                                    <div class="equipment-record">
                                        <form method="post"
                                              action="<?= e(url('/espace/equipements/modifier')) ?>"
                                              class="equipment-edit-form change-tracked-form">
                                            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id_equipement"
                                                   value="<?= (int) $equipement['id_equipement'] ?>">

                                            <label class="sr-only">
                                                Nom
                                                <input type="text" name="nom" maxlength="100" required
                                                       value="<?= e($equipement['nom'] ?? '') ?>">
                                            </label>

                                            <label class="sr-only">
                                                Type
                                                <input type="text" name="type" maxlength="60"
                                                       value="<?= e($equipement['type'] ?? '') ?>">
                                            </label>

                                            <label class="sr-only">
                                                Date d'achat
                                                <input type="date" name="date_achat"
                                                       value="<?= e($equipement['date_achat'] ?? '') ?>">
                                            </label>

                                            <label class="sr-only">
                                                État
                                                <input type="text" name="etat" maxlength="40"
                                                       value="<?= e($equipement['etat'] ?? '') ?>">
                                            </label>

                                            <button type="submit" class="change-save-button" disabled>
                                                Enregistrer
                                            </button>
                                        </form>

                                        <form method="post"
                                              action="<?= e(url('/espace/equipements/supprimer')) ?>"
                                              data-confirm="Supprimer cet équipement et tout son historique de maintenance ?">
                                            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id_equipement"
                                                   value="<?= (int) $equipement['id_equipement'] ?>">
                                            <button type="submit" class="equipment-delete-button">
                                                Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- AJOUTER UNE MAINTENANCE -->
        <section class="farmer-equipment-section" id="ajouter-maintenance">
            <div class="farmer-equipment-section-heading">
                <div>
                    <p class="farmer-equipment-eyebrow">ENTRETIEN DU MATÉRIEL</p>
                    <h2>Nouvelle maintenance</h2>
                    <p>Enregistrez une intervention sur l'un de vos équipements.</p>
                </div>
            </div>

            <form method="post" action="<?= e(url('/espace/maintenances/creer')) ?>"
                  class="farmer-equipment-create-form">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

                <div class="farmer-equipment-form-grid">
                    <label>
                        Équipement concerné
                        <select name="id_equipement" required>
                            <option value="">Sélectionner un équipement</option>
                            <?php foreach ($equipements as $equipement): ?>
                                <option value="<?= (int) $equipement['id_equipement'] ?>">
                                    <?= e($equipement['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label>
                        Date de maintenance
                        <input type="date" name="date_maintenance"
                               value="<?= e(date('Y-m-d')) ?>" required>
                    </label>

                    <label>
                        Coût (DT)
                        <input type="number" name="cout" min="0" max="99999999"
                               step="0.01" placeholder="0.00">
                    </label>

                    <label>
                        Nom du technicien
                        <input type="text" name="nom_technicien" maxlength="100"
                               placeholder="Nom du technicien">
                    </label>

                    <label class="farmer-equipment-full-width">
                        Description de l'intervention
                        <textarea name="description" maxlength="5000" rows="3"
                                  placeholder="Décrivez les travaux effectués..."></textarea>
                    </label>
                </div>

                <button type="submit" class="farmer-equipment-primary-button"
                        <?= empty($equipements) ? 'disabled' : '' ?>>
                    Enregistrer la maintenance
                </button>
            </form>
        </section>

        <!-- HISTORIQUE ET MODIFICATION DES MAINTENANCES -->
        <section class="farmer-equipment-section" id="historique-maintenance">
            <div class="farmer-equipment-section-heading">
                <div>
                    <p class="farmer-equipment-eyebrow">SUIVI ET HISTORIQUE</p>
                    <h2>Historique des maintenances</h2>
                    <p>Consultez et modifiez les interventions enregistrées.</p>
                </div>
                <span class="farmer-equipment-count"><?= $totalMaintenances ?> intervention(s)</span>
            </div>

            <?php if (empty($maintenances)): ?>
                <div class="farmer-equipment-empty">
                    <span>🔧</span>
                    <h3>Aucune maintenance enregistrée</h3>
                    <p>Vos interventions apparaîtront ici après leur enregistrement.</p>
                </div>
            <?php else: ?>
                <div class="farmer-equipment-table-wrap">
                    <table class="equipment-table farmer-equipment-table"
                           data-global-search-table>
                        <thead>
                            <tr>
                                <th>Équipement</th>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Coût</th>
                                <th>Technicien</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($maintenances as $m): ?>
                            <?php $formId = 'maintenance-form-' . (int) $m['id_maintenance']; ?>
                            <tr data-global-search-row>
                                <td colspan="6">
                                    <div class="equipment-record farmer-maintenance-record">
                                        <strong class="farmer-maintenance-equipment">
                                            <?= e($m['equipement_nom'] ?? 'Équipement') ?>
                                        </strong>

                                        <input form="<?= e($formId) ?>" type="date"
                                               name="date_maintenance"
                                               class="maintenance-input"
                                               value="<?= e($m['date_maintenance'] ?? '') ?>">

                                        <input form="<?= e($formId) ?>" type="text"
                                               name="description"
                                               class="maintenance-input"
                                               value="<?= e($m['description'] ?? '') ?>">

                                        <input form="<?= e($formId) ?>" type="number"
                                               name="cout" min="0" max="99999999"
                                               step="0.01" class="maintenance-input"
                                               value="<?= e($m['cout'] ?? '') ?>">

                                        <input form="<?= e($formId) ?>" type="text"
                                               name="nom_technicien" maxlength="100"
                                               class="maintenance-input"
                                               value="<?= e($m['nom_technicien'] ?? '') ?>">

                                        <form id="<?= e($formId) ?>" method="post"
                                              action="<?= e(url('/espace/maintenances/modifier')) ?>"
                                              class="change-tracked-form">
                                            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id_maintenance"
                                                   value="<?= (int) $m['id_maintenance'] ?>">
                                            <button type="submit" class="change-save-button" disabled>
                                                Enregistrer
                                            </button>
                                        </form>

                                        <form method="post"
                                              action="<?= e(url('/espace/maintenances/supprimer')) ?>"
                                              data-confirm="Supprimer cette maintenance ?">
                                            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id_maintenance"
                                                   value="<?= (int) $m['id_maintenance'] ?>">
                                            <button type="submit" class="equipment-delete-button">
                                                Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <footer class="farmer-equipment-footer">
            ECOAGRI · Gestion de votre exploitation agricole
        </footer>
    </div>
</div>
