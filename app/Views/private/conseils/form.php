<?php
$p = $p ?? null;
$edition = is_array($p) && !empty($p['id_publication']);
$val = static fn(string $k, string $def = ''): string => e($p[$k] ?? $def);
$niveau = $p['niveau'] ?? 'info';
$type = $p['type'] ?? 'conseil';
$etat = $p['etat'] ?? 'publie';
?>
<div class="top">
    <div>
        <div class="crumb">GESTION / CONSEILS</div>
        <h1><?= $edition ? 'Modifier un élément' : 'Ajouter un élément' ?></h1>
    </div>
    <a class="btn-light" href="<?= e(url('/espace/conseils')) ?>">← Retour</a>
</div>

<div class="card">
    <h2>Informations principales</h2>
    <form action="<?= e(url($edition ? '/espace/conseils/modifier' : '/espace/conseils/ajouter')) ?>" method="POST" onsubmit="return validerPublication()">
        <?= csrfField() ?>
        <?php if ($edition): ?><input type="hidden" name="id" value="<?= (int) $p['id_publication'] ?>"><?php endif; ?>
        <div class="form-grid">
            <div>
                <label for="titre">Titre de publication</label>
                <input type="text" id="titre" name="titre" placeholder="Ex. Économiser l'eau" value="<?= $val('titre') ?>">
            </div>
            <div>
                <label for="type">Catégorie</label>
                <select id="type" name="type">
                    <option value="conseil" <?= $type === 'conseil' ? 'selected' : '' ?>>Conseil</option>
                    <option value="alerte" <?= $type === 'alerte' ? 'selected' : '' ?>>Alerte</option>
                </select>
            </div>
            <div>
                <label for="region">Région</label>
                <select id="region" name="region">
                    <option value="">Choisir une r&eacute;gion</option>
                    <?php foreach (Region::noms() as $r): ?>
                        <option value="<?= e($r) ?>" <?= ($p['region'] ?? '') === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="date_publication">Date de publication</label>
                <input type="date" id="date_publication" name="date_publication" value="<?= $val('date_publication', date('Y-m-d')) ?>">
            </div>
            <div>
                <label for="niveau">Niveau</label>
                <select id="niveau" name="niveau">
                    <?php foreach (['info', 'moyen', 'urgent'] as $n): ?>
                        <option value="<?= $n ?>" <?= $niveau === $n ? 'selected' : '' ?>><?= ucfirst($n) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="etat">État</label>
                <select id="etat" name="etat">
                    <option value="publie" <?= $etat === 'publie' ? 'selected' : '' ?>>Publié</option>
                    <option value="brouillon" <?= $etat === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                </select>
            </div>
            <div class="full">
                <label for="contenu">Notes complémentaires</label>
                <textarea id="contenu" name="contenu" placeholder="Quelques détails sur cet élément..."><?= $val('contenu') ?></textarea>
            </div>
        </div>
        <div class="actions">
            <a class="btn-light" href="<?= e(url('/espace/conseils')) ?>">Annuler</a>
            <input class="btn" type="submit" value="<?= $edition ? 'Mettre à jour' : 'Enregistrer' ?>">
        </div>
        <p id="erreur"><?= e($erreur ?? '') ?></p>
    </form>
</div>

<?php require dirname(__DIR__, 2) . '/front/conseils/_chatbot.php'; ?>