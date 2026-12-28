<section class="conseils-page">
    <div class="fb-feed">

        <a class="text-link" href="<?= e(url($backUrl ?? '/conseils')) ?>">← Retour</a>
        <h1 style="margin-top:22px">Modifier ma publication</h1>

        <div class="panel">
            <form method="post" action="<?= e(url($formAction ?? '/conseils/modifier')) ?>" class="crud-form" onsubmit="return validerPublication()">
                <?= csrfField() ?>

                <input type="hidden" name="id" value="<?= (int) $p['id_publication']; ?>">
                <input type="hidden" id="date_publication" name="date_publication" value="<?= date('Y-m-d'); ?>">

                <label>
                    Titre
                    <input type="text" id="titre" name="titre" maxlength="100" value="<?= htmlspecialchars($p['titre']); ?>">
                </label>

                <label>
                    Catégorie
                    <select id="type" name="type">
                        <option value="conseil" <?= $p['type'] === 'conseil' ? 'selected' : ''; ?>>Conseil</option>
                        <option value="alerte" <?= $p['type'] === 'alerte' ? 'selected' : ''; ?>>Alerte</option>
                    </select>
                </label>

                <label>
                    Région
                    <select id="region" name="region">
                        <option value="">Choisir une r&eacute;gion</option>
                        <?php foreach (Region::noms() as $r) { ?>
                            <option value="<?= e($r) ?>" <?= $p['region'] === $r ? 'selected' : ''; ?>><?= e($r) ?></option>
                        <?php } ?>
                    </select>
                </label>

                <label class="full">
                    Contenu
                    <textarea id="contenu" name="contenu"><?= htmlspecialchars($p['contenu']); ?></textarea>
                </label>

                <p id="erreur" class="form-error full"><?= htmlspecialchars($erreur); ?></p>

                <div class="full">
                    <button class="button" type="submit">Enregistrer</button>
                </div>

            </form>
        </div>

    </div>
</section>

<?php require __DIR__ . '/_chatbot.php'; ?>