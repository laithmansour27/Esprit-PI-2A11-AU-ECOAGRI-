<h1><i class="fas fa-users" aria-hidden="true"></i> Utilisateurs inscrits</h1>
<div class="subhead"><i class="fas fa-shield-alt" aria-hidden="true"></i> Cette liste est visible uniquement par les administrateurs.</div>

<section class="form-card users-card" aria-labelledby="users-title">
  <h2 class="form-title" id="users-title">
    Gestion des comptes
    <span class="count-badge"><?= count($users) ?></span>
  </h2>
  <?php if ($error !== null): ?>
    <p class="form-error" role="alert"><?= h($error) ?></p>
  <?php elseif (count($users) === 0): ?>
    <div class="empty-message">Aucun utilisateur inscrit pour le moment.</div>
  <?php else: ?>
    <div class="users-list">
      <?php foreach ($users as $account): ?>
        <?php list($firstName, $lastName) = UserModel::splitName($account['nom']); ?>
        <article class="user-item">
          <div class="user-avatar"><?= h(mb_strtoupper(mb_substr($firstName, 0, 1, 'UTF-8') . mb_substr($lastName, 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
          <div class="user-info">
            <div class="user-name"><?= h($account['nom']) ?></div>
            <div class="user-meta"><i class="fas fa-envelope" aria-hidden="true"></i> <?= h($account['email']) ?></div>
            <div class="user-meta"><i class="fas fa-phone" aria-hidden="true"></i> <?= h($account['telephone'] ?: '—') ?></div>
            <div class="user-meta"><i class="fas fa-map-marker-alt" aria-hidden="true"></i> <?= h($account['region'] ?: '—') ?></div>
            <span class="user-role"><?= h(UserModel::roleLabel($account['role'])) ?></span>
          </div>
          <?php if ((int)$account['id_user'] !== (int)$user['id_user']): ?>
            <form action="<?= h(app_url('users-delete')) ?>" method="post" onsubmit="return confirm('Supprimer ce compte ?');">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= h($account['id_user']) ?>">
              <button type="submit" class="btn-remove-user" aria-label="Supprimer <?= h($account['nom']) ?>" title="Supprimer">
                <i class="fas fa-trash-alt" aria-hidden="true"></i>
              </button>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
