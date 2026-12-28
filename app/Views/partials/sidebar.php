<?php
$role = $user['nom_role'] ?? '';
$isAdmin = $role === 'administrateur';

$label = $isAdmin
    ? 'ADMINISTRATION'
    : ($role === 'conseiller' ? 'ESPACE CONSEILLER' : 'MON EXPLOITATION');
?>

<button
    class="backoffice-menu-toggle"
    id="backoffice-menu-toggle"
    type="button"
    aria-label="Ouvrir le menu"
    aria-expanded="false"
    aria-controls="sidebar"
>
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
    </svg>
</button>

<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url('/')) ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
        </svg>
        ecoagri.
    </a>

    <p class="sidebar-label"><?= e($label) ?></p>

    <nav aria-label="Navigation de l’espace privé">
        <ul class="backoffice-nav-list">
            <li class="backoffice-nav-item">
                <a class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>"
                   href="<?= e(url('/espace/dashboard')) ?>"
                   <?= $currentPage === 'dashboard' ? 'aria-current="page"' : '' ?>>
                    <span class="backoffice-nav-icon" aria-hidden="true">▥</span>
                    Dashboard
                </a>
            </li>

            <li class="backoffice-nav-item">
                <a class="<?= $currentPage === 'profile' ? 'active' : '' ?>"
                   href="<?= e(url('/espace/profil')) ?>"
                   <?= $currentPage === 'profile' ? 'aria-current="page"' : '' ?>>
                    <span class="backoffice-nav-icon" aria-hidden="true">♙</span>
                    Mon profil
                </a>
            </li>

            <li class="backoffice-nav-item">
                <a class="<?= $currentPage === 'marketplace' ? 'active' : '' ?>"
                   href="<?= e(url('/marketplace/catalogue')) ?>"
                   <?= $currentPage === 'marketplace' ? 'aria-current="page"' : '' ?>>
                    <span class="backoffice-nav-icon" aria-hidden="true">▧</span>
                    Marketplace
                </a>
            </li>

            <?php foreach (($modules ?? []) as $slug => $definition): ?>
                <?php
                if ($slug === 'marketplace') {
                    $href = url('/marketplace/catalogue');
                } elseif ($slug === 'utilisateurs') {
                    $href = url('/admin/utilisateurs');
                } elseif ($slug === 'equipements') {
                    $href = url('/espace/equipements');
                } elseif ($slug === 'conseils') {
                    $href = url('/espace/conseils/fil');
                } elseif ($slug === 'parcelles' && $role !== 'conseiller') {
                    $href = url('/espace/parcelles');
                } elseif ($slug === 'dechets') {
                    $href = url('/espace/dechets');
                } else {
                    $href = route_url('/espace/module', ['key' => $slug]);
                }
                ?>
                <li class="backoffice-nav-item">
                    <a class="<?= $currentPage === $slug ? 'active' : '' ?>"
                       href="<?= e($href) ?>"
                       <?= $currentPage === $slug ? 'aria-current="page"' : '' ?>>
                        <span class="backoffice-nav-icon" aria-hidden="true"><?= e($definition['icon']) ?></span>
                        <?= e($definition['name']) ?>
                    </a>
                </li>
            <?php endforeach; ?>

            <?php if (!in_array($role, ['conseiller', 'administrateur'], true)): ?>
                <?php $nbNotifs = (new NotificationC())->compterNonLues((int) ($user['id_user'] ?? 0)); ?>
                <li class="backoffice-nav-item">
                    <a class="<?= ($currentPage ?? '') === 'notifications' ? 'active' : '' ?>"
                       href="<?= e(url('/conseils/notifications')) ?>">
                        <span class="backoffice-nav-icon" aria-hidden="true">🔔</span>
                        Notifications<?= $nbNotifs > 0 ? ' (' . $nbNotifs . ')' : '' ?>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="commitment-card">
        <div class="commitment-icon" aria-hidden="true">♧</div>
        <h4>Chaque geste compte.</h4>
        <p>Un meilleur suivi pour des ressources mieux préservées.</p>
    </div>

    <div class="sidebar-footer">
        <a class="footer-link" href="<?= e(url('/')) ?>">
            <span aria-hidden="true">←</span> Retour au site
        </a>
        <form method="post" action="<?= e(url('/deconnexion')) ?>">
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
            <button class="footer-link logout" type="submit">
                Se déconnecter <span class="arrow" aria-hidden="true">↗</span>
            </button>
        </form>
    </div>
</aside>
