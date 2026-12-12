<?php
include_once '../controller/auth.php';
include_once '../controller/notificationC.php';

$user = exigerConnexion();
$id = (int) ($_GET['id'] ?? 0);

$lien = (new NotificationC())->marquerLue($id, $user['id_user']);

header('Location: ' . ($lien ?? 'notifications.php'));
exit;