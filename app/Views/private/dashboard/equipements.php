
    <?php
    $isAdmin = $isAdmin ?? false;
    ?>

    <div class="eyebrow">
        <?= $isAdmin ? 'ADMINISTRATION' : 'VOTRE EXPLOITATION' ?>
    </div>

    <h1>Équipements & maintenances</h1>

    <p class="intro">
        <?= $isAdmin
            ? 'Consultez et gérez les équipements et les opérations de maintenance des agriculteurs.'
            : 'Enregistrez votre matériel agricole et gardez un historique de ses opérations de maintenance.'
        ?>
    </p>

    <?php if (!empty($error)): ?>
        <div class="equipment-alert">
            <?= e($error) ?>
        </div>
    <?php endif; ?>


    <!-- AJOUT D'ÉQUIPEMENT : AGRICULTEUR UNIQUEMENT -->

    <?php if (!$isAdmin): ?>
    <section class="panel equipment-panel equipment-card">
        <div class="equipment-section-header">
            <div>
                <span class="equipment-kicker">NOUVEAU MATÉRIEL</span>
                <h2 class="equipment-heading">Ajouter un équipement</h2>
            </div>
            <span class="equipment-icon">＋</span>
        </div>

        <form method="post"
            action="<?= e(url('/espace/equipements/creer')) ?>"
            class="crud-form equipment-form">

            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

            <label>
                Nom *
                <input name="nom" maxlength="100" required
                    placeholder="Ex. Tracteur John Deere">
            </label>

            <label>
                Type
                <input name="type" maxlength="60"
                    placeholder="Tracteur, pompe, matériel d’irrigation…">
            </label>

            <label>
                Date d’achat
                <input type="date" name="date_achat">
            </label>

            <label>
                État
                <input name="etat" maxlength="40"
                    placeholder="Bon état, en panne, en réparation…">
            </label>

            <div class="equipment-form-action">
                <button class="button" type="submit">
                    Ajouter l’équipement
                </button>
            </div>
        </form>
    </section>
    <?php endif; ?>


    <!-- LISTE DES ÉQUIPEMENTS -->

    <section class="panel equipment-panel equipment-card">

        <div class="equipment-section-header">
            <div>
                <span class="equipment-kicker">
                    <?= $isAdmin ? 'GESTION DU MATÉRIEL' : 'VOTRE MATÉRIEL' ?>
                </span>

                <h2 class="equipment-heading">
                    <?= $isAdmin ? 'Tous les équipements' : 'Mes équipements' ?>
                    <span class="equipment-count"><?= count($equipements) ?></span>
                </h2>
            </div>
        </div>

        <?php if (!$equipements): ?>

            <div class="equipment-empty">
                <span class="equipment-empty-icon">▦</span>
                <p>
                    <?= $isAdmin
                        ? 'Aucun équipement enregistré pour le moment.'
                        : 'Aucun équipement enregistré. Ajoutez votre premier équipement ci-dessus.'
                    ?>
                </p>
            </div>

        <?php else: ?>

            <div class="table-scroll">
                <table class="equipment-table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Type</th>

                            <?php if ($isAdmin): ?>
                                <th>Agriculteur</th>
                            <?php endif; ?>

                            <th>Date d’achat</th>
                            <th>État</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($equipements as $eq): ?>
                            <tr>
                                <td colspan="<?= $isAdmin ? 6 : 5 ?>">

                                    <div class="equipment-record">

                                        <form method="post"
                                            action="<?= e(url('/espace/equipements/modifier')) ?>"
                                            class="equipment-edit-form change-tracked-form">

                                            <input type="hidden" name="csrf"
                                                value="<?= e($csrfToken) ?>">

                                            <input type="hidden" name="id_equipement"
                                                value="<?= (int) $eq['id_equipement'] ?>">

                                            <label class="sr-only">
                                                Nom
                                                <input name="nom" maxlength="100" required
                                                    value="<?= e($eq['nom']) ?>">
                                            </label>

                                            <label class="sr-only">
                                                Type
                                                <input name="type" maxlength="60"
                                                    value="<?= e($eq['type'] ?? '') ?>">
                                            </label>

                                            <?php if ($isAdmin): ?>
                                                <div class="equipment-owner">
                                                    <strong><?= e($eq['agriculteur_nom']) ?></strong>
                                                    <span><?= e($eq['agriculteur_email']) ?></span>
                                                </div>
                                            <?php endif; ?>

                                            <label class="sr-only">
                                                Date d’achat
                                                <input type="date" name="date_achat"
                                                    value="<?= e($eq['date_achat'] ?? '') ?>">
                                            </label>

                                            <label class="sr-only">
                                                État
                                                <input name="etat" maxlength="40"
                                                    value="<?= e($eq['etat'] ?? '') ?>">
                                            </label>

                                            <button class="button small equipment-save-button change-save-button"
                                                    type="submit" disabled>
                                                Enregistrer
                                            </button>
                                        </form>

                                        <form method="post"
                                            action="<?= e(url('/espace/equipements/supprimer')) ?>"
                                            data-confirm="Supprimer cet équipement et tout son historique de maintenance ?"
                                            class="equipment-delete-form">

                                            <input type="hidden" name="csrf"
                                                value="<?= e($csrfToken) ?>">

                                            <input type="hidden" name="id_equipement"
                                                value="<?= (int) $eq['id_equipement'] ?>">

                                            <button class="button small equipment-delete-button"
                                                    type="submit">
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


    <!-- CRÉATION D'UNE MAINTENANCE -->

    <section class="panel equipment-panel equipment-card">

        <div class="equipment-section-header">
            <div>
                <span class="equipment-kicker">SUIVI TECHNIQUE</span>
                <h2 class="equipment-heading">Enregistrer une maintenance</h2>
            </div>
            <span class="equipment-icon">⚙</span>
        </div>

        <?php if (!$equipements): ?>

            <div class="equipment-empty">
                <p>
                    <?= $isAdmin
                        ? 'Aucun équipement disponible pour enregistrer une maintenance.'
                        : 'Ajoutez d’abord un équipement.'
                    ?>
                </p>
            </div>

        <?php else: ?>

            <form method="post"
                action="<?= e(url('/espace/maintenances/creer')) ?>"
                class="crud-form equipment-form">

                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

                <label>
                    Équipement *
                    <select name="id_equipement" required>
                        <?php foreach ($equipements as $eq): ?>
                            <option value="<?= (int) $eq['id_equipement'] ?>">
                                <?= e($eq['nom']) ?>

                                <?php if ($isAdmin): ?>
                                    — <?= e($eq['agriculteur_nom']) ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    Date *
                    <input type="date" name="date_maintenance"
                        required value="<?= e(date('Y-m-d')) ?>">
                </label>

                <label>
                    Coût (DT)
                    <input type="number" name="cout"
                        min="0" max="99999999" step="0.01">
                </label>

                <label>
                    Technicien
                    <input name="nom_technicien" maxlength="100">
                </label>

                <label class="equipment-description">
                    Description
                    <textarea name="description" maxlength="5000"
                            rows="3"
                            placeholder="Nature de l’intervention…"></textarea>
                </label>

                <div class="equipment-form-action">
                    <button class="button" type="submit">
                        Enregistrer la maintenance
                    </button>
                </div>

            </form>

        <?php endif; ?>

    </section>


    <!-- HISTORIQUE DES MAINTENANCES -->

    <section class="panel equipment-panel equipment-card">

        <div class="equipment-section-header">
            <div>
                <span class="equipment-kicker">HISTORIQUE</span>

                <h2 class="equipment-heading">
                    Historique des maintenances
                    <span class="equipment-count"><?= count($maintenances) ?></span>
                </h2>
            </div>
        </div>

        <?php if (!$maintenances): ?>

            <div class="equipment-empty">
                <p>Aucune maintenance enregistrée.</p>
            </div>

        <?php else: ?>

            <div class="table-scroll">
                <table class="equipment-table">
                    <thead>
                        <tr>
                            <th>Équipement</th>

                            <?php if ($isAdmin): ?>
                                <th>Agriculteur</th>
                            <?php endif; ?>

                            <th>Date</th>
                            <th>Description</th>
                            <th>Coût (DT)</th>
                            <th>Technicien</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                      
                                                
                        <?php foreach ($maintenances as $m): ?>
                            <?php $formId = 'maintenance-form-' . (int) $m['id_maintenance']; ?>

                            <tr>
                                <!-- Équipement : affichage uniquement -->
                                <td><?= e($m['equipement_nom']) ?></td>

                                <?php if ($isAdmin): ?>
                                    <td><?= e($m['agriculteur_nom']) ?></td>
                                <?php endif; ?>

                                <!-- Date -->
                                <td>
                                    <span class="maintenance-value">
                                        <?= e($m['date_maintenance']) ?>
                                    </span>

                                    <input class="maintenance-input"
                                        type="date"
                                        name="date_maintenance"
                                        form="<?= e($formId) ?>"
                                        required
                                        value="<?= e($m['date_maintenance']) ?>">
                                </td>

                                <!-- Description -->
                                <td>
                                    <span class="maintenance-value">
                                        <?= e($m['description'] ?: '—') ?>
                                    </span>

                                    <textarea class="maintenance-input"
                                            name="description"
                                            form="<?= e($formId) ?>"
                                            maxlength="5000"
                                            rows="2"><?= e($m['description'] ?? '') ?></textarea>
                                </td>

                                <!-- Coût -->
                                <td>
                                    <span class="maintenance-value">
                                        <?= e($m['cout'] ?? '—') ?>
                                    </span>

                                    <input class="maintenance-input"
                                        type="number"
                                        name="cout"
                                        form="<?= e($formId) ?>"
                                        min="0"
                                        max="99999999"
                                        step="0.01"
                                        value="<?= e($m['cout'] ?? '') ?>">
                                </td>

                                <!-- Technicien -->
                                <td>
                                    <span class="maintenance-value">
                                        <?= e($m['nom_technicien'] ?: '—') ?>
                                    </span>

                                    <input class="maintenance-input"
                                        name="nom_technicien"
                                        form="<?= e($formId) ?>"
                                        maxlength="100"
                                        value="<?= e($m['nom_technicien'] ?? '') ?>">
                                </td>

                                <!-- Actions -->
                                <td>
                                      <div class="equipment-maintenance-actions">
                                        <form id="<?= e($formId) ?>"
                                            method="post"
                                            action="<?= e(url('/espace/maintenances/modifier')) ?>"
                                            class="change-tracked-form">

                                            <input type="hidden" name="csrf"
                                                value="<?= e($csrfToken) ?>">

                                            <input type="hidden" name="id_maintenance"
                                                value="<?= (int) $m['id_maintenance'] ?>">

                                            <button class="button small equipment-save-button change-save-button"
                                                    type="submit" disabled>
                                                Enregistrer
                                            </button>
                                        </form>

                                        <form method="post"
                                            action="<?= e(url('/espace/maintenances/supprimer')) ?>"
                                            data-confirm="Supprimer cette maintenance ?">

                                            <input type="hidden" name="csrf"
                                                value="<?= e($csrfToken) ?>">

                                            <input type="hidden" name="id_maintenance"
                                                value="<?= (int) $m['id_maintenance'] ?>">

                                            <button class="button small equipment-delete-button"
                                                    type="submit">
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
