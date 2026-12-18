<?php require_once __DIR__ . '/_publication.php'; ?>

<section class="container section">
    <div class="fb-feed">

        <div class="toolbar" style="margin-bottom:18px">
            <h1 style="margin:0">Notifications</h1>
            <?php if (count($liste) > 0) { ?>
                <form method="post" action="<?= e(url('/conseils/notifications')) ?>">
                    <?= csrfField() ?>
                    <button class="button light small" type="submit">Tout marquer comme lu</button>
                </form>
            <?php } ?>
        </div>

        <?php if (count($liste) === 0) { ?>
            <div class="fb-card" style="text-align:center">
                <p class="muted" style="margin:0">Aucune notification pour le moment.</p>
            </div>
        <?php } ?>

        <?php foreach ($liste as $n) { ?>
            <a class="notif-item <?= $n['lu'] ? '' : 'non-lue'; ?>" href="<?= e(url('/conseils/notification')) ?>?id=<?= (int) $n['id_notification']; ?>">
                <span class="notif-icon">🔔</span>
                <div>
                    <p><?= htmlspecialchars($n['message']); ?></p>
                    <small><?= tempsEcoule($n['date_notification']); ?></small>
                </div>
            </a>
        <?php } ?>

    </div>
</section>

<?php require __DIR__ . '/_chatbot.php'; ?>