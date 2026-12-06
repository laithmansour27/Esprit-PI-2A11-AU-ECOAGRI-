<?php

function notification_create(int $userId, string $type, string $title, string $message, string $link = '/marketplace'): int
{
    if ($userId <= 0) {
        return 0;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (id_user, type, titre, message, lien, est_lu, date_creation)
             VALUES (?, ?, ?, ?, ?, 0, ?)'
        );
        $stmt->execute([
            $userId,
            substr(trim($type), 0, 50),
            substr(trim($title), 0, 150),
            trim($message),
            substr(trim($link) ?: '/marketplace', 0, 255),
            date('Y-m-d H:i:s'),
        ]);
        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('Notification::notify error: ' . $e->getMessage());
        return 0;
    }
}

function notification_for_user(int $userId, int $limit = 40): array
{
    if ($userId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM notifications WHERE id_user = ? ORDER BY est_lu ASC, id_notification DESC LIMIT ?'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Notification::forUser error: ' . $e->getMessage());
        return [];
    }
}

function notification_unread_count(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE id_user = ? AND est_lu = 0');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Notification::unreadCount error: ' . $e->getMessage());
        return 0;
    }
}

function notification_mark_read(int $notificationId, int $userId): bool
{
    if ($notificationId <= 0 || $userId <= 0) {
        return false;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE notifications SET est_lu = 1 WHERE id_notification = ? AND id_user = ?');
        $stmt->execute([$notificationId, $userId]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('Notification::markRead error: ' . $e->getMessage());
        return false;
    }
}

function notification_mark_all_read(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE notifications SET est_lu = 1 WHERE id_user = ? AND est_lu = 0');
        $stmt->execute([$userId]);
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log('Notification::markAllRead error: ' . $e->getMessage());
        return 0;
    }
}
