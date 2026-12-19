<?php
/**
 * Review model — post-delivery 1–5 star ratings per order.
 */

declare(strict_types=1);

class Review
{
    public static function forOrder(int $orderId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM reviews WHERE order_id = :order_id LIMIT 1',
            [':order_id' => $orderId]
        );
    }

    public static function upsert(int $orderId, int $customerId, int $shopId, int $rating, string $comment): void
    {
        $cleanRating = max(1, min(5, $rating));
        $cleanComment = mb_substr(trim($comment), 0, 500);

        Database::query(
            'INSERT INTO reviews (order_id, customer_id, shop_id, rating, comment)
             VALUES (:order_id, :customer_id, :shop_id, :rating, :comment)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)',
            [
                ':order_id'    => $orderId,
                ':customer_id' => $customerId,
                ':shop_id'     => $shopId,
                ':rating'      => $cleanRating,
                ':comment'     => $cleanComment !== '' ? $cleanComment : null,
            ]
        );
    }

    public static function avgForShop(int $shopId): array
    {
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating
             FROM reviews
             WHERE shop_id = :shop_id AND is_hidden = 0',
            [':shop_id' => $shopId]
        );
        return [
            'count'      => (int) ($row['cnt'] ?? 0),
            'avg_rating' => round((float) ($row['avg_rating'] ?? 0), 1),
        ];
    }

    public static function listAll(int $limit = 100): array
    {
        return Database::fetchAll(
            'SELECT r.*, o.order_no, s.name AS shop_name, u.name AS customer_name
             FROM reviews r
             INNER JOIN orders o ON o.id = r.order_id
             INNER JOIN shops s ON s.id = r.shop_id
             INNER JOIN users u ON u.id = r.customer_id
             ORDER BY r.created_at DESC
             LIMIT ' . max(1, min(200, $limit))
        );
    }
}
