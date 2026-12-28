
<?php
$role = $user['nom_role'] ?? '';
$isAdmin = $role === 'administrateur';

$label = $isAdmin
    ? 'ADMINISTRATION'
    : ($role === 'conseiller' ? 'ESPACE CONSEILLER' : 'MON EXPLOITATION');
?>

<aside class="sidebar">
    <a class="brand" href="<?= e(url('/')) ?>">
        <img src="<?= e(asset('images/logo.svg')) ?>" width="29" height="36" alt="">
        ecoagri.
    </a>

    <div class="sidebar-label"><?= e($label) ?></div>

    <nav aria-label="Navigation de l’espace privé">

        <a class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>"
           href="<?= e(url('/espace/dashboard')) ?>"
           <?= $currentPage === 'dashboard' ? 'aria-current="page"' : '' ?>>
            ▥ <span>Vue d’ensemble</span>
        </a>

        <?php foreach (($modules ?? []) as $slug => $definition): ?>

            <?php
            if ($slug === 'utilisateurs') {
                $href = url('/admin/utilisateurs');
            } elseif ($slug === 'equipements') {
                $href = url('/espace/equipements');
            } elseif ($slug === 'conseils') {
                $href = in_array($role, ['conseiller', 'administrateur'], true)
                    ? url('/espace/conseils')
                    : url('/conseils');
            } elseif ($slug === 'parcelles' && $role !== 'conseiller') {
                $href = url('/espace/parcelles');
            } elseif ($slug === 'dechets') {
                $href = url('/espace/dechets');
            } else {
                $href = route_url('/espace/module', ['key' => $slug]);
            }
            ?>

            <a class="<?= $currentPage === $slug ? 'active' : '' ?>"
               href="<?= e($href) ?>"
               <?= $currentPage === $slug ? 'aria-current="page"' : '' ?>>
                <span><?= e($definition['icon']) ?></span>
                <?= e($definition['name']) ?>
            </a>

        <?php endforeach; ?>

    <?php if (in_array($role, ['conseiller', 'administrateur'], true)): ?>
            <?php $nbMod = count((new PublicationC())->listeEnAttente()) + count((new ReponseC())->listeEnAttente()); ?>
            <a class="<?= $currentPage === 'moderation' ? 'active' : '' ?>"
               href="<?= e(url('/espace/conseils/moderation')) ?>">
                <span>&#9873;</span> Mod&eacute;ration<?= $nbMod > 0 ? ' (' . $nbMod . ')' : '' ?>
            </a>
        <?php endif; ?><?php if (!in_array($role, ['conseiller', 'administrateur'], true)): ?>
        <?php $nbNotifs = (new NotificationC())->compterNonLues((int) ($user['id_user'] ?? 0)); ?>
        <a class="<?= ($currentPage ?? '') === 'notifications' ? 'active' : '' ?>" href="<?= e(url('/conseils/notifications')) ?>">
            <span>🔔</span> Notifications<?= $nbNotifs > 0 ? ' (' . $nbNotifs . ')' : '' ?>
        </a>
    <?php endif; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-tip">
            ♧ <strong>Chaque geste compte.</strong>
            <p>Un meilleur suivi pour des ressources mieux préservées.</p>
        </div>

        <a href="<?= e(url('/')) ?>">← Retour au site</a>

        <form method="post" action="<?= e(url('/deconnexion')) ?>">
            <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
            <button class="logout" type="submit">Se déconnecter ↗</button>
        </form>
    </div>
</aside>
