<?php
/**
 * Complaint model — per-order support tickets & admin resolution.
 */

declare(strict_types=1);

class Complaint
{
    public static function create(int $orderId, int $userId, string $type, string $description): int
    {
        $allowed = ['wrong_print', 'late', 'quality', 'payment', 'safety', 'other'];
        $cleanType = in_array($type, $allowed, true) ? $type : 'other';

        return Database::insert('complaints', [
            'order_id'    => $orderId,
            'user_id'     => $userId,
            'type'        => $cleanType,
            'description' => mb_substr(trim($description), 0, 2000),
            'status'      => 'open',
        ]);
    }

    public static function forOrder(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT * FROM complaints WHERE order_id = :order_id ORDER BY created_at DESC',
            [':order_id' => $orderId]
        );
    }

    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT c.*, o.order_no, s.name AS shop_name
             FROM complaints c
             INNER JOIN orders o ON o.id = c.order_id
             INNER JOIN shops s ON s.id = o.shop_id
             WHERE c.user_id = :uid
             ORDER BY c.created_at DESC',
            [':uid' => $userId]
        );
    }

    public static function listAll(?string $status = null, int $limit = 100): array
    {
        $sql = 'SELECT c.*, o.order_no, s.name AS shop_name, u.name AS user_name, u.phone AS user_phone
                FROM complaints c
                INNER JOIN orders o ON o.id = c.order_id
                INNER JOIN shops s ON s.id = o.shop_id
                INNER JOIN users u ON u.id = c.user_id';
        $params = [];

        if ($status !== null && in_array($status, ['open', 'in_review', 'resolved', 'dismissed'], true)) {
            $sql .= ' WHERE c.status = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY FIELD(c.status, "open", "in_review", "resolved", "dismissed"), c.created_at DESC LIMIT ' . max(1, min(200, $limit));
        return Database::fetchAll($sql, $params);
    }

    public static function resolve(int $id, string $status, string $resolution, int $adminId): bool
    {
        if (!in_array($status, ['open', 'in_review', 'resolved', 'dismissed'], true)) {
            return false;
        }
        Database::query(
            'UPDATE complaints SET status = :status, resolution = :res, resolved_by = :by WHERE id = :id',
            [
                ':status' => $status,
                ':res'    => mb_substr(trim($resolution), 0, 2000) ?: null,
                ':by'     => $adminId,
                ':id'     => $id,
            ]
        );
        return true;
    }

    public static function countOpen(): int
    {
        $row = Database::fetchOne("SELECT COUNT(*) AS cnt FROM complaints WHERE status IN ('open','in_review')");
        return (int) ($row['cnt'] ?? 0);
    }
}
