<?php
$postedGovernorate = (string) ($_POST['gouvernorat'] ?? '');
?>
<section class="container auth-section">
    <div class="auth-story">
        <div class="eyebrow">BIENVENUE CHEZ ECOAGRI</div>
        <h1>Votre terre.<br>Votre espace.<br><em>Votre avenir.</em></h1>
        <p>Une gestion plus simple commence par un premier pas.</p>
        <img src="<?= e(asset('images/landscape.svg')) ?>" alt="Paysage agricole illustré">
    </div>

    <div class="auth-card panel">
        <span class="module-icon" aria-hidden="true">&#9823;</span>
        <h2><?= $register ? 'Créons votre compte.' : 'Heureux de vous retrouver.' ?></h2>
        <p>
            <?= $register
                ? 'Rejoignez la communauté en tant qu’agriculteur.'
                : 'Connectez-vous à votre espace de gestion.' ?>
        </p>

        <?php if ($error): ?>
            <p class="flash flash-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <form
            method="post"
            action="<?= e(url($register ? '/inscription' : '/connexion')) ?>"
            <?= $register ? 'data-registration-form' : '' ?>
        >
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

            <?php if ($register): ?>
                <label for="nom">Nom complet</label>
                <input
                    id="nom"
                    name="nom"
                    required
                    minlength="2"
                    maxlength="100"
                    autocomplete="name"
                    value="<?= e($_POST['nom'] ?? '') ?>"
                >

                <label for="telephone">Téléphone</label>
                <input
                    id="telephone"
                    name="telephone"
                    type="tel"
                    required
                    maxlength="12"
                    pattern="(\+216)?[0-9]{8}"
                    inputmode="tel"
                    autocomplete="tel"
                    placeholder="20123456 ou +21620123456"
                    value="<?= e($_POST['telephone'] ?? '') ?>"
                >

                <label for="gouvernorat">Gouvernorat</label>
                <select id="gouvernorat" name="gouvernorat" required>
                    <option value="">Sélectionnez un gouvernorat</option>
                    <?php foreach ($governorates as $governorate): ?>
                        <option
                            value="<?= e($governorate) ?>"
                            <?= $postedGovernorate === $governorate ? 'selected' : '' ?>
                        >
                            <?= e($governorate) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <label for="email">Adresse e-mail</label>
            <input
                id="email"
                name="email"
                type="email"
                required
                maxlength="150"
                autocomplete="email"
                placeholder="vous@exemple.tn"
                value="<?= e($_POST['email'] ?? '') ?>"
            >

            <label for="password">Mot de passe</label>
            <div class="auth-password-field">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    <?= $register ? 'minlength="8" maxlength="72"' : '' ?>
                    autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
                >
                <?php if ($register): ?>
                    <button
                        class="password-toggle"
                        type="button"
                        data-target="password"
                        aria-label="Afficher le mot de passe"
                    >Afficher</button>
                <?php endif; ?>
            </div>

            <?php if ($register): ?>
                <div class="auth-password-strength" aria-hidden="true">
                    <div class="auth-password-strength-fill" id="strengthFill"></div>
                </div>
                <small class="muted" id="strengthText" aria-live="polite">
                    Entre 8 et 72 caractères.
                </small>

                <label for="password_confirmation">Confirmer le mot de passe</label>
                <div class="auth-password-field">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        maxlength="72"
                        autocomplete="new-password"
                    >
                    <button
                        class="password-toggle"
                        type="button"
                        data-target="password_confirmation"
                        aria-label="Afficher la confirmation"
                    >Afficher</button>
                </div>
                <small class="muted" id="matchText" aria-live="polite">
                    Les mots de passe doivent correspondre.
                </small>
                <small class="muted">
                    Les autres rôles sont attribués par un administrateur.
                </small>
            <?php endif; ?>

            <button class="button" type="submit">
                <?= $register ? 'Créer mon compte' : 'Se connecter' ?> ↗
            </button>
        </form>

        <p class="auth-switch">
            <?= $register ? 'Déjà membre ?' : 'Pas encore de compte ?' ?>
            <a href="<?= e(url($register ? '/connexion' : '/inscription')) ?>">
                <?= $register ? 'Se connecter' : 'Nous rejoindre' ?>
            </a>
        </p>
    </div>
</section>
