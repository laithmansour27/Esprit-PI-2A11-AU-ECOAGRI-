
<a class="skip" href="#main">Aller au contenu</a>

<header class="site-header container">
    <a class="brand" href="<?= e(url('/')) ?>">
        <img src="<?= e(asset('images/logo.svg')) ?>" width="29" height="36" alt="Logo ECOAGRI">
        ecoagri.
    </a>

    <button
        class="menu-toggle"
        type="button"
        aria-expanded="false"
        aria-controls="main-nav"
    >
        Menu ☰
    </button>

    <nav id="main-nav" aria-label="Navigation principale">
        <?php foreach ([
            'accueil' => ['/', 'Accueil'],
            'projet' => ['/projet', 'Notre projet'],
            'services' => ['/services', 'Nos solutions'],
            'parcelles' => ['/parcelles', 'Parcelles & cultures'],
            'marketplace' => ['/marketplace', 'Marketplace'],
            'conseils' => ['/conseils', 'Conseils & alertes']
        ] as $page => [$path, $label]): ?>
            <a
                class="<?= ($currentPage ?? '') === $page ? 'active' : '' ?>"
                <?= ($currentPage ?? '') === $page ? 'aria-current="page"' : '' ?>
                href="<?= e(url($path)) ?>"
            >
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($isAuthenticated && ($currentUser['nom_role'] ?? '') === 'agriculteur'): ?>
        <div class="profile-menu">
            <button
                type="button"
                class="profile profile-trigger"
                id="profile-toggle"
                aria-expanded="false"
                aria-controls="profile-dropdown"
                aria-haspopup="true"
            >
                <div class="profile-text">
                    <strong><?= e($currentUser['nom'] ?? 'Agriculteur') ?></strong>
                    <small>Mon compte</small>
                </div>

                <span class="avatar">
                    <?= e(strtoupper(substr(
                        (string) ($currentUser['nom'] ?? '?'),
                        0,
                        1
                    ))) ?>
                </span>

                <span class="profile-arrow">⌄</span>
            </button>

            <div class="profile-dropdown" id="profile-dropdown" hidden>
                <div class="profile-dropdown-info">
                    <strong><?= e($currentUser['nom'] ?? 'Agriculteur') ?></strong>
                    <small><?= e($currentUser['email'] ?? '') ?></small>
                </div>

                <a class="profile-dropdown-link" href="<?= e(url('/espace/dashboard')) ?>">
                    <span>⌂</span> Retour à mon espace
                </a>



                <div class="profile-dropdown-divider"></div>

                <form method="POST" action="<?= e(url('/deconnexion')) ?>">
                    <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">

                    <button type="submit" class="profile-logout">
                        <span>↗</span> Déconnexion
                    </button>
                </form>
            </div>
        </div>

    <?php elseif ($isAuthenticated): ?>
        <a class="button small" href="<?= e(url('/espace/dashboard')) ?>">
            Mon espace ↗
        </a>

    <?php else: ?>
        <a class="button small" href="<?= e(url('/connexion')) ?>">
            Se connecter ↗
        </a>
    <?php endif; ?>
</header>
