<?php
/**
 * Notification model — lightweight in-app notifications for students & shop owners.
 */

declare(strict_types=1);

class Notification
{
    public static function push(int $userId, string $title, string $body, ?string $link = null): void
    {
        try {
            Database::insert('notifications', [
                'user_id' => $userId,
                'title'   => mb_substr(trim($title), 0, 150),
                'body'    => mb_substr(trim($body), 0, 255),
                'link'    => $link ? mb_substr(trim($link), 0, 255) : null,
                'is_read' => 0,
            ]);
        } catch (Throwable) {
            // Never fail core order flows if notification table isn't migrated yet
        }
    }

    public static function unreadCount(int $userId): int
    {
        try {
            $row = Database::fetchOne(
                'SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = :uid AND is_read = 0',
                [':uid' => $userId]
            );
            return (int) ($row['cnt'] ?? 0);
        } catch (Throwable) {
            return 0;
        }
    }

    public static function listForUser(int $userId, int $limit = 50): array
    {
        return Database::fetchAll(
            'SELECT * FROM notifications
             WHERE user_id = :uid
             ORDER BY is_read ASC, created_at DESC, id DESC
             LIMIT ' . max(1, min(100, $limit)),
            [':uid' => $userId]
        );
    }

    public static function markAllRead(int $userId): void
    {
        Database::query(
            'UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0',
            [':uid' => $userId]
        );
    }
}
