<?php
  $currentUser = Auth::user();
  $userAvatar = $currentUser ? user_avatar_url($currentUser['photo'] ?? null) : null;
  $unreadNotifCount = (int)($unreadNotifCount ?? 0);
?>
<a class="skip" href="#main">Aller au contenu</a>
<header class="site-header container">
  <a class="brand" href="<?= e(url('/')) ?>">
    <img src="<?= e(asset('images/logo.svg')) ?>" width="29" height="36" alt="Logo ECOAGRI">
    <span>ecoagri.</span>
  </a>

  <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Ouvrir le menu">Menu ☰</button>

  <nav id="main-nav" aria-label="Navigation principale">
    <?php
    $navItems = [
      'marketplace' => ['label' => 'Marketplace', 'key' => 'marketplace'],
      'parcelles'   => ['label' => 'Parcelles & cultures', 'key' => 'parcelles'],
      'irrigation'  => ['label' => 'Irrigation', 'key' => 'irrigation'],
      'dechets'     => ['label' => 'Déchets agricoles', 'key' => 'dechets'],
      'conseils'    => ['label' => 'Conseils & alertes', 'key' => 'conseils'],
    ];
    foreach ($navItems as $slug => $item): ?>
      <a class="<?= ($currentPage ?? '') === $slug ? 'active' : '' ?>"
         <?= ($currentPage ?? '') === $slug ? 'aria-current="page"' : '' ?>
         href="<?= e(url('/' . $slug)) ?>"><?= e($item['label']) ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if ($currentUser): ?>
    <div class="navbar-auth-group">
      <a class="nav-icon-pill <?= ($currentPage ?? '') === 'favoris' ? 'active' : '' ?>" href="<?= e(url('/favoris')) ?>" title="Mes favoris" aria-label="Mes favoris">
        ❤️
      </a>
      <a class="nav-icon-pill <?= ($currentPage ?? '') === 'notifications' ? 'active' : '' ?>" href="<?= e(url('/notifications')) ?>" title="Notifications" aria-label="Notifications">
        🔔
        <?php if ($unreadNotifCount > 0): ?>
          <span class="notif-badge-dot"><?= $unreadNotifCount ?></span>
        <?php endif; ?>
      </a>
      <a class="button small" href="<?= e(url('/dashboard')) ?>">Mon espace ↗</a>
      <div class="profile-dropdown-wrapper">
        <button type="button" class="profile-menu-trigger" aria-expanded="false" aria-haspopup="true" aria-label="Menu profil de <?= e($currentUser['nom']) ?>" title="Menu profil">
          <?php if ($userAvatar): ?>
            <img src="<?= e($userAvatar) ?>" alt="<?= e($currentUser['nom']) ?>" class="avatar avatar-cover">
          <?php else: ?>
            <span class="avatar"><?= e(strtoupper(substr($currentUser['nom'] ?? 'U', 0, 1))) ?></span>
          <?php endif; ?>
        </button>

        <div class="profile-dropdown-menu" role="menu" hidden>
          <div class="profile-dropdown-header">
            <strong><?= e($currentUser['nom']) ?></strong>
            <small><?= e($currentUser['email'] ?? '') ?></small>
            <span class="profile-dropdown-role"><?= e(ucfirst($currentUser['nom_role'] ?? 'Membre')) ?></span>
          </div>
          <a href="<?= e(url('/profil')) ?>" class="profile-dropdown-item" role="menuitem">
            <span aria-hidden="true">👤</span> Mon profil
          </a>
          <a href="<?= e(url('/favoris')) ?>" class="profile-dropdown-item" role="menuitem">
            <span aria-hidden="true">❤️</span> Mes favoris
          </a>
          <a href="<?= e(url('/notifications')) ?>" class="profile-dropdown-item" role="menuitem">
            <span aria-hidden="true">🔔</span> Notifications <?= $unreadNotifCount > 0 ? "({$unreadNotifCount})" : '' ?>
          </a>
          <a href="<?= e(url('/dashboard')) ?>" class="profile-dropdown-item" role="menuitem">
            <span aria-hidden="true">▥</span> Mon espace
          </a>
          <div class="profile-dropdown-divider"></div>
          <form method="post" action="<?= e(url('/deconnexion')) ?>" class="form-inline-reset">
            <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
            <button type="submit" class="profile-dropdown-item profile-dropdown-logout" role="menuitem">
              <span aria-hidden="true">🚪</span> Déconnexion
            </button>
          </form>
        </div>
      </div>
    </div>
  <?php else: ?>
    <a class="button small" href="<?= e(url('/connexion')) ?>">Se connecter ↗</a>
  <?php endif; ?>
</header>
