<?php
  $userAvatar = user_avatar_url($user['photo'] ?? null);
  $unreadNotifCount = (int)($unreadNotifCount ?? 0);
?>
<header class="dashboard-header">
  <div class="dash-header-left">
    <span class="dash-breadcrumb">Espace de gestion <span class="muted">/ <?= e($title) ?></span></span>
  </div>
  <div class="navbar-auth-group">
    <a class="nav-icon-pill" href="<?= e(url('/favoris')) ?>" title="Mes favoris" aria-label="Mes favoris">❤️</a>
    <a class="nav-icon-pill" href="<?= e(url('/notifications')) ?>" title="Notifications" aria-label="Notifications">
      🔔
      <?php if ($unreadNotifCount > 0): ?>
        <span class="notif-badge-dot"><?= $unreadNotifCount ?></span>
      <?php endif; ?>
    </a>
    <div class="profile-dropdown-wrapper">
      <button type="button" class="profile-menu-trigger profile" aria-expanded="false" aria-haspopup="true" aria-label="Menu profil de <?= e($user['nom']) ?>" title="Menu profil">
        <div>
          <strong><?= e($user['nom']) ?></strong>
          <small><?= e(ucfirst($user['nom_role'])) ?></small>
        </div>
        <?php if ($userAvatar): ?>
          <img src="<?= e($userAvatar) ?>" alt="<?= e($user['nom'] ?? 'U') ?>" class="avatar avatar-cover">
        <?php else: ?>
          <span class="avatar"><?= e(strtoupper(substr($user['nom'] ?? 'U', 0, 1))) ?></span>
        <?php endif; ?>
      </button>

      <div class="profile-dropdown-menu" role="menu" hidden>
        <div class="profile-dropdown-header">
          <strong><?= e($user['nom']) ?></strong>
          <small><?= e($user['email'] ?? '') ?></small>
          <span class="profile-dropdown-role">
            <?= e(ucfirst($user['nom_role'] ?? 'Membre')) ?>
          </span>
        </div>
        <a href="<?= e(url('/profil')) ?>" class="profile-dropdown-item" role="menuitem">
          <span>👤</span> Mon profil
        </a>
        <a href="<?= e(url('/notifications')) ?>" class="profile-dropdown-item" role="menuitem">
          <span>🔔</span> Notifications <?= $unreadNotifCount > 0 ? "({$unreadNotifCount})" : '' ?>
        </a>
        <a href="<?= e(url('/')) ?>" class="profile-dropdown-item" role="menuitem">
          <span>🌱</span> Retour au site
        </a>
        <div class="profile-dropdown-divider"></div>
        <form method="post" action="<?= e(url('/deconnexion')) ?>" class="form-inline-reset">
          <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
          <button type="submit" class="profile-dropdown-item profile-dropdown-logout" role="menuitem">
            <span>🚪</span> Déconnexion
          </button>
        </form>
      </div>
    </div>
  </div>
</header>
