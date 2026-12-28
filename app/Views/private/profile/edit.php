<?php
$profileName = (string) ($profile['nom'] ?? '');
$initial = strtoupper(substr($profileName !== '' ? $profileName : '?', 0, 1));
?>

<section class="profile-page" aria-labelledby="profile-title">
    <div class="profile-intro">
        <p class="profile-eyebrow">Votre espace personnel</p>
        <h1 id="profile-title">Mon profil</h1>
        <p>Gardez vos coordonnées à jour pour faciliter les échanges sur ECOAGRI.</p>
    </div>

    <form class="profile-card" method="post" action="<?= e(url('/espace/profil')) ?>">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

        <div class="profile-card-heading">
            <span class="profile-avatar" aria-hidden="true"><?= e($initial) ?></span>
            <div>
                <h2>Informations personnelles</h2>
                <p>Seules vos coordonnées seront modifiées. Votre rôle et votre mot de passe restent inchangés.</p>
            </div>
        </div>

        <div class="profile-fields">
            <label class="profile-field" for="profile-name">
                <span>Nom complet</span>
                <input
                    id="profile-name"
                    name="nom"
                    type="text"
                    value="<?= e($profile['nom'] ?? '') ?>"
                    minlength="2"
                    maxlength="100"
                    autocomplete="name"
                    required
                >
            </label>

            <label class="profile-field" for="profile-email">
                <span>Adresse e-mail</span>
                <input
                    id="profile-email"
                    name="email"
                    type="email"
                    value="<?= e($profile['email'] ?? '') ?>"
                    maxlength="150"
                    autocomplete="email"
                    required
                >
            </label>

            <label class="profile-field" for="profile-phone">
                <span>Téléphone <small>Facultatif</small></span>
                <input
                    id="profile-phone"
                    name="telephone"
                    type="tel"
                    value="<?= e($profile['telephone'] ?? '') ?>"
                    pattern="(\+216)?[0-9]{8}"
                    maxlength="12"
                    autocomplete="tel"
                    placeholder="Ex. 20123456"
                >
                <small class="profile-hint">Numéro tunisien, avec ou sans l’indicatif +216.</small>
            </label>

            <label class="profile-field" for="profile-governorate">
                <span>Gouvernorat <small>Facultatif</small></span>
                <select id="profile-governorate" name="gouvernorat">
                    <option value="">Choisir un gouvernorat</option>
                    <?php foreach ($governorates as $governorate): ?>
                        <option
                            value="<?= e($governorate) ?>"
                            <?= ($profile['gouvernorat'] ?? '') === $governorate ? 'selected' : '' ?>
                        >
                            <?= e($governorate) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="profile-card-footer">
            <p><span aria-hidden="true">⌑</span> Vos informations restent associées à votre compte.</p>
            <button class="profile-save-button" type="submit">
                <span>Enregistrer les modifications</span>
                <span aria-hidden="true">→</span>
            </button>
        </div>
    </form>
</section>
