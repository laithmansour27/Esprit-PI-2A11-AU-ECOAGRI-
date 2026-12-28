
<?php
$currentGovernorate = (string) ($target['gouvernorat'] ?? '');
$isKnownGovernorate = in_array($currentGovernorate, $governorates, true);
?>

<div class="eyebrow">ADMINISTRATION</div>

<h1>
    <?= $isEdit ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' ?>
</h1>

<p class="intro">
    <?= $isEdit
        ? 'Modifiez les informations du compte.'
        : 'Créez un nouveau compte ECOAGRI.' ?>
</p>

<section class="panel">

    <form method="post"
          action="<?= e($action) ?>"
          class="crud-form">

        <input type="hidden"
               name="csrf"
               value="<?= e($csrfToken) ?>">

        <label>
            Nom complet *

            <input
                type="text"
                name="nom"
                maxlength="100"
                required
                value="<?= e($target['nom'] ?? '') ?>"
            >
        </label>

        <label>
            Adresse e-mail *

            <input
                type="email"
                name="email"
                maxlength="150"
                required
                value="<?= e($target['email'] ?? '') ?>"
            >
        </label>

        <label>
            Téléphone

            <input
                type="tel"
                name="telephone"
                maxlength="12"
                inputmode="tel"
                placeholder="Ex. : 12345678 ou +21612345678"
                pattern="(\+216)?[0-9]{8}"
                title="Entrez 8 chiffres, avec ou sans l'indicatif +216."
                value="<?= e($target['telephone'] ?? '') ?>"
            >
        </label>

        <label>
            Gouvernorat

            <select name="gouvernorat">
                <option value="">Non renseigné</option>
                <?php if ($currentGovernorate !== '' && !$isKnownGovernorate): ?>
                    <option value="<?= e($currentGovernorate) ?>" selected>
                        Valeur actuelle : <?= e($currentGovernorate) ?>
                    </option>
                <?php endif; ?>
                <?php foreach ($governorates as $governorate): ?>
                    <option
                        value="<?= e($governorate) ?>"
                        <?= $currentGovernorate === $governorate ? 'selected' : '' ?>
                    >
                        <?= e($governorate) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Mot de passe

            <input
                type="password"
                name="password"
                minlength="8"
                maxlength="72"
                <?= $isEdit ? '' : 'required' ?>
                autocomplete="new-password"
                placeholder="<?= $isEdit
                    ? 'Laisser vide pour conserver'
                    : '8 caractères minimum' ?>"
            >
        </label>

        <label>
            Rôle *

            <select name="id_role" required>

                <?php foreach ($roles as $role): ?>

                    <option
                        value="<?= (int)$role['id_role'] ?>"
                     <?= $target !== null
                        && (int)$target['id_role'] === (int)$role['id_role']
                        ? 'selected'
                        : '' ?>
                    >
                        <?= e(ucfirst($role['nom_role'])) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </label>

        <div class="user-form-actions">

            <button class="button" type="submit">
                <?= $isEdit
                    ? 'Enregistrer les modifications'
                    : 'Créer le compte' ?>
            </button>

            <a class="button small" href="<?= e(url('/admin/utilisateurs')) ?>">
                Annuler
            </a>

        </div>

    </form>

</section>
