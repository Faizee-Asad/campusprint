<?php
/**
 * Service model — binding, lamination, and add-on services per shop.
 */

declare(strict_types=1);

class Service
{
    public static function forShop(int $shopId, bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM services WHERE shop_id = :shop_id';
        if ($onlyActive) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY category ASC, name ASC';

        return Database::fetchAll($sql, [':shop_id' => $shopId]);
    }

    public static function findForShop(int $id, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM services WHERE id = :id AND shop_id = :shop_id LIMIT 1',
            [':id' => $id, ':shop_id' => $shopId]
        );
    }

    public static function create(int $shopId, array $data): int
    {
        return Database::insert('services', [
            'shop_id'     => $shopId,
            'name'        => trim((string) $data['name']),
            'category'    => (string) $data['category'],
            'price_paise' => max(0, (int) $data['price_paise']),
            'unit'        => trim((string) ($data['unit'] ?? 'per copy')) ?: 'per copy',
            'is_active'   => 1,
        ]);
    }

    public static function updateForShop(int $id, int $shopId, array $data): bool
    {
        if (self::findForShop($id, $shopId) === null) {
            return false;
        }
        Database::query(
            'UPDATE services
             SET name = :name, category = :category, price_paise = :price_paise, unit = :unit
             WHERE id = :id AND shop_id = :shop_id',
            [
                ':id'          => $id,
                ':shop_id'     => $shopId,
                ':name'        => trim((string) $data['name']),
                ':category'    => (string) $data['category'],
                ':price_paise' => max(0, (int) $data['price_paise']),
                ':unit'        => trim((string) ($data['unit'] ?? 'per copy')) ?: 'per copy',
            ]
        );
        return true;
    }

    public static function toggleForShop(int $id, int $shopId): bool
    {
        $row = self::findForShop($id, $shopId);
        if ($row === null) {
            return false;
        }
        $next = ((int) $row['is_active']) === 1 ? 0 : 1;
        Database::query(
            'UPDATE services SET is_active = :next WHERE id = :id AND shop_id = :shop_id',
            [':next' => $next, ':id' => $id, ':shop_id' => $shopId]
        );
        return true;
    }

    public static function deleteForShop(int $id, int $shopId): void
    {
        Database::query(
            'DELETE FROM services WHERE id = :id AND shop_id = :shop_id',
            [':id' => $id, ':shop_id' => $shopId]
        );
    }

    public static function countForShop(int $shopId): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM services WHERE shop_id = :shop_id', [':shop_id' => $shopId]);
        return (int) ($row['cnt'] ?? 0);
    }
}
