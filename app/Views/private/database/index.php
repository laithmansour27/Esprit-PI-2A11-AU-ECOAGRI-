<div class="eyebrow">ADMINISTRATION</div>
<h1>Explorateur de la base</h1>
<p class="intro">
    Consultez les tables et leurs données en lecture seule. Les mots de passe et jetons sont masqués.
</p>

<?php if ($error): ?>
    <p class="flash flash-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>

<section class="panel">
    <div class="table-toolbar">
        <div>
            <h2>Tables disponibles</h2>
            <p class="muted"><?= count($tables) ?> table(s) dans la base connectée.</p>
        </div>
    </div>

    <?php if ($tables === []): ?>
        <p class="muted">Aucune table n’est disponible.</p>
    <?php else: ?>
        <nav class="database-table-list" aria-label="Tables de la base de données">
            <?php foreach ($tables as $table): ?>
                <a class="<?= $selectedTable === $table ? 'active' : '' ?>"
                   href="<?= e(route_url('/admin/base-de-donnees', ['table' => $table])) ?>"
                   <?= $selectedTable === $table ? 'aria-current="page"' : '' ?>>
                    <?= e($table) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</section>

<?php if ($selectedTable !== ''): ?>
    <section class="panel database-data-panel">
        <div class="table-toolbar">
            <div>
                <h2><?= e($selectedTable) ?></h2>
                <p class="muted">
                    <?= number_format($totalRows) ?> ligne(s) — page <?= $page ?> sur <?= $totalPages ?>,
                    <?= count($columns) ?> champ(s).
                </p>
            </div>
        </div>

        <?php if ($rows === []): ?>
            <p class="muted">Cette table ne contient aucune ligne.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <th>
                                    <?= e($column['COLUMN_NAME']) ?>
                                    <?php if (in_array(strtolower($column['COLUMN_NAME']), ['mot_de_passe', 'password', 'password_hash', 'token', 'secret', 'access_token', 'refresh_token'], true)): ?>
                                        <span class="database-masked-label">masqué</span>
                                    <?php endif; ?>
                                    <small class="database-column-type"><?= e($column['COLUMN_TYPE']) ?></small>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($columns as $column): ?>
                                    <?php $value = $row[$column['COLUMN_NAME']] ?? null; ?>
                                    <td><?= $value === null ? '<span class="muted">NULL</span>' : e($value) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="database-pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a class="button small"
                           href="<?= e(route_url('/admin/base-de-donnees', ['table' => $selectedTable, 'page' => $page - 1])) ?>">
                            ← Précédent
                        </a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="button small"
                           href="<?= e(route_url('/admin/base-de-donnees', ['table' => $selectedTable, 'page' => $page + 1])) ?>">
                            Suivant →
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
