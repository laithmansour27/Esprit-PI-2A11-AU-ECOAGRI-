<?php
$navigationItems = [
    'accueil' => ['/', 'Accueil'],
    'projet' => ['/projet', 'Notre projet'],
    'services' => ['/services', 'Nos solutions'],
    'parcelles' => ['/parcelles', 'Parcelles & cultures'],
    'conseils' => ['/conseils', 'Conseils & alertes'],
    'marketplace' => ['/marketplace', 'Marketplace'],
    'dechets' => ['/dechets', 'Déchets agricoles'],
    'irrigation' => ['/irrigation', 'Irrigation'],
    'equipements' => ['/equipements', 'Équipements'],
];
?>
<a class="skip" href="#main">Aller au contenu</a>
<header class="site-header<?= ($currentPage ?? '') === 'marketplace' ? ' marketplace-navigation' : '' ?>" id="header">
    <a href="<?= e(url('/')) ?>" class="logo" aria-label="ecoagri accueil">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
            <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
        </svg>
        ecoagri.
    </a>
    <nav id="main-nav" aria-label="Navigation principale">
        <ul class="nav-links">
            <?php foreach ($navigationItems as $page => [$path, $label]): ?>
                <li>
                    <a class="<?= ($currentPage ?? '') === $page ? 'active' : '' ?>"
                       <?= ($currentPage ?? '') === $page ? 'aria-current="page"' : '' ?>
                       href="<?= e(url($path)) ?>"><?= e($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <a href="<?= e(url($isAuthenticated ? '/espace/dashboard' : '/connexion')) ?>" class="btn-nav">
        <?= $isAuthenticated ? 'Mon espace' : 'Se connecter' ?>
        <span class="arrow-ico" aria-hidden="true">↗</span>
    </a>
    <button class="menu-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="main-nav">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
    </button>
</header>
