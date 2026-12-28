<?php
  $csrfToken = Session::csrfToken();
  $unreadCount = count(array_filter($notifications, static fn(array $n): bool => empty($n['est_lu'])));
?>
<section class="container section">
  <div class="section-heading section-heading-spaced">
    <div>
      <div class="eyebrow"><span class="status-dot"></span> ACTIVITÉ MARKETPLACE</div>
      <h1>Notifications & alertes (<?= $unreadCount ?> non lue<?= $unreadCount > 1 ? 's' : '' ?>)</h1>
    </div>
    <?php if ($unreadCount > 0): ?>
      <form method="post" action="<?= e(url('/marketplace/notifications/lire')) ?>">
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="return_to" value="/notifications">
        <button type="submit" class="button small secondary">✓ Tout marquer comme lu</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if (empty($notifications)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">🔔</span>
      <h3>Aucune notification pour le moment.</h3>
      <p class="muted">Vous recevrez ici les alertes sur vos offres, enchères, commandes et livraisons.</p>
      <a class="button small" href="<?= e(url('/marketplace')) ?>">Accéder à la Marketplace ↗</a>
    </div>
  <?php else: ?>
    <div class="panel notifications-list-panel">
      <?php foreach ($notifications as $notif): ?>
        <?php
          $isUnread = empty($notif['est_lu']);
          $nId = (int)($notif['id_notification'] ?? 0);
          $targetLink = (string)($notif['lien'] ?? '/marketplace');
        ?>
        <article class="notification-row <?= $isUnread ? 'unread' : '' ?>">
          <div class="notif-main-col">
            <div class="notif-title-line">
              <?php if ($isUnread): ?>
                <span class="badge-dispo badge-reserve">Nouveau</span>
              <?php endif; ?>
              <strong><?= e($notif['titre'] ?? 'Notification') ?></strong>
              <small class="muted"><?= e($notif['date_creation'] ?? '') ?></small>
            </div>
            <p class="muted"><?= e($notif['message'] ?? '') ?></p>
          </div>
          <div class="toolbar-actions-row">
            <a class="button small secondary" href="<?= e(url($targetLink)) ?>">Ouvrir ↗</a>
            <?php if ($isUnread): ?>
              <form method="post" action="<?= e(url('/marketplace/notifications/lire')) ?>" class="form-inline-reset">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_notification" value="<?= $nId ?>">
                <input type="hidden" name="return_to" value="/notifications">
                <button type="submit" class="button small light">Marquer lu</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
