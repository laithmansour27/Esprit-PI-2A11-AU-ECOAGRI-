<?php
include_once '../controller/auth.php';
include_once '../controller/notificationC.php';
include_once '_publication.php';

$user = exigerConnexion();
$nc = new NotificationC();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nc->toutMarquerLu($user['id_user']);
    header('Location: notifications.php');
    exit;
}

$liste = $nc->liste($user['id_user']);

$pageTitle = 'Notifications';
include 'header_front.php';
?>

<section class="container section">
    <div class="fb-feed">

        <div class="toolbar" style="margin-bottom:18px">
            <h1 style="margin:0">Notifications</h1>
            <?php if (count($liste) > 0) { ?>
                <form method="post">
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
            <a class="notif-item <?= $n['lu'] ? '' : 'non-lue'; ?>" href="lirenotif.php?id=<?= (int) $n['id_notification']; ?>">
                <span class="notif-icon">🔔</span>
                <div>
                    <p><?= htmlspecialchars($n['message']); ?></p>
                    <small><?= tempsEcoule($n['date_notification']); ?></small>
                </div>
            </a>
        <?php } ?>

    </div>
</section>

<?php include 'footer_front.php'; ?>