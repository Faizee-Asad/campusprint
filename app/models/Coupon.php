<?php
/**
 * Coupon model — promotional discount codes managed by Super Admin.
 */

declare(strict_types=1);

class Coupon
{
    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM coupons ORDER BY created_at DESC, id DESC');
    }

    public static function findByCode(string $code): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM coupons WHERE code = :code LIMIT 1',
            [':code' => strtoupper(trim($code))]
        );
    }

    public static function create(array $data): int
    {
        return Database::insert('coupons', [
            'code'               => strtoupper(trim((string) $data['code'])),
            'type'               => ($data['type'] ?? 'flat') === 'percent' ? 'percent' : 'flat',
            'value'              => max(1, (int) $data['value']),
            'min_order_paise'    => max(0, (int) ($data['min_order_paise'] ?? 0)),
            'max_discount_paise' => !empty($data['max_discount_paise']) ? (int) $data['max_discount_paise'] : null,
            'usage_limit'        => !empty($data['usage_limit']) ? (int) $data['usage_limit'] : null,
            'expires_at'         => !empty($data['expires_at']) ? $data['expires_at'] : null,
            'is_active'          => 1,
        ]);
    }

    public static function toggle(int $id): bool
    {
        $row = Database::fetchOne('SELECT is_active FROM coupons WHERE id = :id LIMIT 1', [':id' => $id]);
        if ($row === null) {
            return false;
        }
        $next = ((int) $row['is_active']) === 1 ? 0 : 1;
        Database::query('UPDATE coupons SET is_active = :next WHERE id = :id', [':next' => $next, ':id' => $id]);
        return true;
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM coupons WHERE id = :id', [':id' => $id]);
    }

    /**
     * Validate a coupon code against an order subtotal and return discount in paise.
     *
     * @return array{ok:bool, discount_paise:int, message?:string, coupon?:array}
     */
    public static function validateAndDiscount(string $code, int $subtotalPaise): array
    {
        $c = self::findByCode($code);
        if ($c === null || empty($c['is_active'])) {
            return ['ok' => false, 'discount_paise' => 0, 'message' => 'Invalid or inactive coupon code.'];
        }
        if (!empty($c['expires_at']) && strtotime((string) $c['expires_at']) < time()) {
            return ['ok' => false, 'discount_paise' => 0, 'message' => 'This coupon has expired.'];
        }
        if ($c['usage_limit'] !== null && (int) $c['used_count'] >= (int) $c['usage_limit']) {
            return ['ok' => false, 'discount_paise' => 0, 'message' => 'Coupon usage limit reached.'];
        }
        if ($subtotalPaise < (int) $c['min_order_paise']) {
            return [
                'ok'             => false,
                'discount_paise' => 0,
                'message'        => 'Minimum order value for this coupon is ' . money((int) $c['min_order_paise']) . '.',
            ];
        }

        if ($c['type'] === 'percent') {
            // Stored in basis points (e.g. 1000 = 10.00%)
            $disc = (int) round(($subtotalPaise * (int) $c['value']) / 10000);
        } else {
            $disc = (int) $c['value'];
        }

        if ($c['max_discount_paise'] !== null && (int) $c['max_discount_paise'] > 0) {
            $disc = min($disc, (int) $c['max_discount_paise']);
        }
        $disc = min($disc, $subtotalPaise);

        return ['ok' => true, 'discount_paise' => max(0, $disc), 'coupon' => $c];
    }
}
