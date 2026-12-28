
<header class="dashboard-header">
    <span>
        Espace privé
        <span class="muted">/ <?= e($title ?? '') ?></span>
    </span>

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
                <strong><?= e($currentUser['nom'] ?? 'Utilisateur') ?></strong>
                <small><?= e(ucfirst($currentUser['nom_role'] ?? '')) ?></small>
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

        <div
            class="profile-dropdown"
            id="profile-dropdown"
            hidden
        >
            <div class="profile-dropdown-info">
                <strong><?= e($currentUser['nom'] ?? 'Utilisateur') ?></strong>
                <small><?= e(ucfirst($currentUser['nom_role'] ?? '')) ?></small>
            </div>

            <a class="profile-edit-link" href="<?= e(url('/espace/profil')) ?>">
                <span>Modifier mon profil</span>
                <span aria-hidden="true">→</span>
            </a>

            <form
                method="POST"
                action="<?= e(url('/deconnexion')) ?>"
            >
                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e($csrfToken) ?>"
                >

                <button
                    type="submit"
                    class="profile-logout"
                >
                    <span>Se déconnecter</span>
                    <span aria-hidden="true">↗</span>
                </button>
            </form>
        </div>

    </div>
</header>