<aside class="sidebar">
  <a class="brand" href="<?= e(url('/')) ?>">
    <img src="<?= e(asset('images/logo.svg')) ?>" width="29" height="36" alt="">
    ecoagri.
  </a>
  <div class="sidebar-label">MON ESPACE</div>
  <nav aria-label="Navigation de l’espace">
    <a class="<?= $currentPage==='dashboard'?'active':'' ?>" href="<?= e(url('/dashboard')) ?>">
      ▥ <span>Vue d’ensemble</span>
    </a>
    <?php foreach ($modules as $slug=>$definition): ?>
      <a class="<?= $currentPage===$slug?'active':'' ?>" href="<?= e(url('/module').'&key='.$slug) ?>" <?= $currentPage===$slug?'aria-current="page"':'' ?>>
        <span><?= e($definition['icon']) ?></span>
        <span><?= e($definition['name']) ?></span>
      </a>
    <?php endforeach; ?>
    <a class="<?= $currentPage==='profil'?'active':'' ?>" href="<?= e(url('/profil')) ?>">
      <span>👤</span>
      <span>Mon profil</span>
    </a>
  </nav>
  <div class="sidebar-bottom">
    <div class="sidebar-tip">
      ♧<strong>Chaque geste compte.</strong>
      <p>Un meilleur suivi pour des ressources mieux préservées.</p>
    </div>
    <a href="<?= e(url('/')) ?>">← Retour au site</a>
    <form method="post" action="<?= e(url('/deconnexion')) ?>">
      <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
      <button class="logout" type="submit">Se déconnecter ↗</button>
    </form>
  </div>
</aside>
