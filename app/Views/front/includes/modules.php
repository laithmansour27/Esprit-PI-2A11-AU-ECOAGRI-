<div class="module-grid">
  <?php
    $publicKeys = ['parcelles', 'irrigation', 'marketplace', 'dechets', 'conseils', 'utilisateurs'];
    $i = 0;
    foreach ($modules as $key => $module):
      if (!in_array($key, $publicKeys, true)) {
          continue;
      }
      $i++;
      $targetUrl = $key === 'utilisateurs'
        ? (Auth::hasRole('administrateur') ? url('/utilisateurs') : url('/connexion'))
        : url('/' . $key);
  ?>
    <a class="module-card" href="<?= e($targetUrl) ?>">
      <div class="card-top">
        <span class="module-icon"><?= e($module['icon']) ?></span>
        <span class="muted">0<?= $i ?></span>
      </div>
      <h3><?= e($module['name']) ?></h3>
      <p><?= e($module['description']) ?></p>
      <span class="card-arrow" aria-hidden="true">↗</span>
    </a>
  <?php endforeach; ?>
</div>
