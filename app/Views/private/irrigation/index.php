<div
    class="irrigation-page"
    id="irrigationApp"
    data-api-url="<?= e($apiUrl) ?>"
    data-csrf-token="<?= e($csrfToken) ?>"
    data-user-id="<?= (int) ($user['id_user'] ?? 0) ?>"
    data-is-admin="<?= ($user['nom_role'] ?? '') === 'administrateur' ? '1' : '0' ?>"
    data-can-manage-sources="<?= $canManageSources ? '1' : '0' ?>"
    data-can-manage-irrigation="<?= $canManageIrrigation ? '1' : '0' ?>"
>
    <header class="irr-header">
        <h1>Gestion de l’irrigation</h1>
        <p class="subhead">Suivez les apports en eau et planifiez les opérations de votre exploitation.</p>
    </header>

    <p id="irrigationError" class="flash flash-error" role="alert" hidden></p>

    <div class="stats-grid" aria-live="polite">
        <div class="stat-card">
            <div class="number" id="totalVolume">0</div>
            <div class="label">Volume total (m³)</div>
        </div>
        <div class="stat-card">
            <div class="number" id="totalOperations">0</div>
            <div class="label">Opérations</div>
        </div>
        <div class="stat-card">
            <div class="number" id="totalSources">0</div>
            <div class="label">Sources d’eau</div>
        </div>
    </div>

    <div class="modules-grid">
        <?php if ($canManageSources): ?>
            <section class="card">
                <h2 class="card-title">Sources d’eau</h2>
                <form id="sourceForm">
                    <div class="field">
                        <label for="sourceNom">Nom de la source</label>
                        <input type="text" id="sourceNom" maxlength="100" required>
                    </div>
                    <div class="field">
                        <label for="sourceType">Type</label>
                        <select id="sourceType" required>
                            <option value="" disabled selected>— Sélectionner —</option>
                            <option value="Puits">Puits</option>
                            <option value="Forage">Forage</option>
                            <option value="Barrage">Barrage</option>
                            <option value="Rivière">Rivière</option>
                            <option value="Réseau public">Réseau public</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="sourceCapacite">Capacité (m³)</label>
                        <input type="number" id="sourceCapacite" min="0.01" step="0.01" required>
                    </div>
                    <button type="submit" class="btn-primary">Ajouter la source</button>
                </form>
                <ul class="item-list" id="sourceList"></ul>
            </section>
        <?php else: ?>
            <section class="card source-summary">
                <h2 class="card-title">Sources d’eau disponibles</h2>
                <ul class="item-list" id="sourceList"></ul>
                <p class="muted">Les sources sont gérées par un administrateur.</p>
            </section>
        <?php endif; ?>

        <?php if ($canManageIrrigation): ?>
            <section class="card">
                <h2 class="card-title">Planifier une irrigation</h2>
                <form id="irrigationForm">
                    <div class="field">
                        <label for="irrigParcelle">Parcelle</label>
                        <select id="irrigParcelle" required>
                            <option value="" disabled selected>— Sélectionner —</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="irrigSource">Source d’eau</label>
                        <select id="irrigSource" required>
                            <option value="" disabled selected>— Sélectionner —</option>
                        </select>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="irrigVolume">Volume (m³)</label>
                            <input type="number" id="irrigVolume" min="0.01" step="0.01" required>
                        </div>
                        <div class="field">
                            <label for="irrigDuree">Durée (min)</label>
                            <input type="number" id="irrigDuree" min="1" step="1" required>
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="irrigDate">Date</label>
                            <input type="date" id="irrigDate" required>
                        </div>
                        <div class="field">
                            <label for="irrigMethode">Méthode</label>
                            <select id="irrigMethode" required>
                                <option value="Goutte-à-goutte">Goutte-à-goutte</option>
                                <option value="Aspersion">Aspersion</option>
                                <option value="Gravitaire">Gravitaire</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Enregistrer l’irrigation</button>
                </form>
                <p id="irrigationFormHint" class="muted" hidden></p>
            </section>
        <?php else: ?>
            <section class="card read-only-note">
                <h2 class="card-title">Suivi des opérations</h2>
                <p>Votre rôle permet la consultation des irrigations, mais pas leur modification.</p>
            </section>
        <?php endif; ?>
    </div>

    <section class="card table-card">
        <h2 class="card-title">Historique des irrigations</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Agriculteur</th>
                        <th scope="col">Parcelle</th>
                        <th scope="col">Source</th>
                        <th scope="col">Méthode</th>
                        <th scope="col">Volume</th>
                        <th scope="col">Durée</th>
                        <?php if ($canManageIrrigation): ?><th scope="col">Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="irrigationTableBody"></tbody>
            </table>
        </div>
        <p class="muted">Les 200 opérations les plus récentes sont affichées.</p>
    </section>
    <noscript><p class="flash flash-error">Activez JavaScript pour utiliser la gestion de l’irrigation.</p></noscript>
</div>
