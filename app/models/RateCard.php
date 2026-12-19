<?php
/**
 * RateCard model — shop-scoped per-page pricing slabs (PDO prepared statements).
 */

declare(strict_types=1);

class RateCard
{
    public static function forShop(int $shopId): array
    {
        return Database::fetchAll(
            'SELECT * FROM rate_cards
             WHERE shop_id = :shop_id
             ORDER BY paper_size ASC, color_mode ASC, side ASC, min_pages ASC',
            [':shop_id' => $shopId]
        );
    }

    public static function findForShop(int $id, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM rate_cards WHERE id = :id AND shop_id = :shop_id LIMIT 1',
            [':id' => $id, ':shop_id' => $shopId]
        );
    }

    public static function create(int $shopId, array $data): int
    {
        $maxPages = isset($data['max_pages']) && $data['max_pages'] !== '' && $data['max_pages'] !== null
            ? (int) $data['max_pages']
            : null;

        return Database::insert('rate_cards', [
            'shop_id'     => $shopId,
            'color_mode'  => (string) $data['color_mode'],
            'side'        => (string) $data['side'],
            'paper_size'  => (string) $data['paper_size'],
            'min_pages'   => max(1, (int) $data['min_pages']),
            'max_pages'   => $maxPages,
            'price_paise' => max(0, (int) $data['price_paise']),
        ]);
    }

    public static function updateForShop(int $id, int $shopId, array $data): bool
    {
        if (self::findForShop($id, $shopId) === null) {
            return false;
        }
        $maxPages = isset($data['max_pages']) && $data['max_pages'] !== '' && $data['max_pages'] !== null
            ? (int) $data['max_pages']
            : null;

        Database::query(
            'UPDATE rate_cards
             SET color_mode = :color_mode,
                 side = :side,
                 paper_size = :paper_size,
                 min_pages = :min_pages,
                 max_pages = :max_pages,
                 price_paise = :price_paise
             WHERE id = :id AND shop_id = :shop_id',
            [
                ':id'          => $id,
                ':shop_id'     => $shopId,
                ':color_mode'  => (string) $data['color_mode'],
                ':side'        => (string) $data['side'],
                ':paper_size'  => (string) $data['paper_size'],
                ':min_pages'   => max(1, (int) $data['min_pages']),
                ':max_pages'   => $maxPages,
                ':price_paise' => max(0, (int) $data['price_paise']),
            ]
        );
        return true;
    }

    public static function deleteForShop(int $id, int $shopId): void
    {
        Database::query(
            'DELETE FROM rate_cards WHERE id = :id AND shop_id = :shop_id',
            [':id' => $id, ':shop_id' => $shopId]
        );
    }

    /**
     * Find the matching slab rate (in paise/page) for a given shop, print options, and page/sheet count.
     */
    public static function matchRate(int $shopId, string $colorMode, string $side, string $paperSize, int $count): ?int
    {
        $row = Database::fetchOne(
            'SELECT price_paise FROM rate_cards
             WHERE shop_id = :shop_id
               AND color_mode = :color_mode
               AND side = :side
               AND paper_size = :paper_size
               AND min_pages <= :cnt1
               AND (max_pages IS NULL OR max_pages >= :cnt2)
             ORDER BY min_pages DESC
             LIMIT 1',
            [
                ':shop_id'    => $shopId,
                ':color_mode' => $colorMode,
                ':side'       => $side,
                ':paper_size' => $paperSize,
                ':cnt1'       => max(1, $count),
                ':cnt2'       => max(1, $count),
            ]
        );
        return $row !== null ? (int) $row['price_paise'] : null;
    }

    /**
     * Insert sensible starter slabs for a newly onboarded shop.
     */
    public static function seedDefaults(int $shopId): int
    {
        $presets = [
            ['color_mode' => 'bw',          'side' => 'single', 'paper_size' => 'A4',    'min_pages' => 1,   'max_pages' => 20,   'price_paise' => 200],
            ['color_mode' => 'bw',          'side' => 'single', 'paper_size' => 'A4',    'min_pages' => 21,  'max_pages' => 100,  'price_paise' => 150],
            ['color_mode' => 'bw',          'side' => 'single', 'paper_size' => 'A4',    'min_pages' => 101, 'max_pages' => null, 'price_paise' => 100],
            ['color_mode' => 'bw',          'side' => 'double', 'paper_size' => 'A4',    'min_pages' => 1,   'max_pages' => 20,   'price_paise' => 150],
            ['color_mode' => 'bw',          'side' => 'double', 'paper_size' => 'A4',    'min_pages' => 21,  'max_pages' => 100,  'price_paise' => 120],
            ['color_mode' => 'bw',          'side' => 'double', 'paper_size' => 'A4',    'min_pages' => 101, 'max_pages' => null, 'price_paise' => 80],
            ['color_mode' => 'color',       'side' => 'single', 'paper_size' => 'A4',    'min_pages' => 1,   'max_pages' => null, 'price_paise' => 600],
            ['color_mode' => 'color',       'side' => 'double', 'paper_size' => 'A4',    'min_pages' => 1,   'max_pages' => null, 'price_paise' => 500],
            ['color_mode' => 'color_photo', 'side' => 'single', 'paper_size' => 'A4',    'min_pages' => 1,   'max_pages' => null, 'price_paise' => 1500],
            ['color_mode' => 'bw',          'side' => 'single', 'paper_size' => 'A3',    'min_pages' => 1,   'max_pages' => null, 'price_paise' => 500],
            ['color_mode' => 'bw',          'side' => 'single', 'paper_size' => 'Legal', 'min_pages' => 1,   'max_pages' => null, 'price_paise' => 300],
        ];

        $added = 0;
        foreach ($presets as $row) {
            self::create($shopId, $row);
            $added++;
        }
        return $added;
    }

    public static function countForShop(int $shopId): int
    {
        $row = Database::fetchOne('SELECT COUNT(*) AS cnt FROM rate_cards WHERE shop_id = :shop_id', [':shop_id' => $shopId]);
        return (int) ($row['cnt'] ?? 0);
    }
}
