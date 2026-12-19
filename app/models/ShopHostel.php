<?php
/**
 * ShopHostel model — service area mapping and per-hostel delivery fees.
 */

declare(strict_types=1);

class ShopHostel
{
    /**
     * List ALL active hostels left-joined with this shop's fee configuration.
     */
    public static function matrixForShop(int $shopId): array
    {
        return Database::fetchAll(
            'SELECT h.id AS hostel_id, h.name AS hostel_name, h.type AS hostel_type,
                    h.handover_point, h.delivery_cutoff_time, c.name AS city_name,
                    sh.id AS map_id, sh.delivery_fee_paise, sh.free_delivery_above_paise,
                    COALESCE(sh.is_active, 0) AS is_served
             FROM hostels h
             INNER JOIN cities c ON c.id = h.city_id
             LEFT JOIN shop_hostels sh ON sh.hostel_id = h.id AND sh.shop_id = :shop_id
             WHERE h.is_active = 1 AND c.is_active = 1
             ORDER BY c.name ASC, h.type ASC, h.name ASC',
            [':shop_id' => $shopId]
        );
    }

    /**
     * Upsert delivery fee configuration for a shop + hostel pair.
     */
    public static function upsert(int $shopId, int $hostelId, int $deliveryFeePaise, ?int $freeAbovePaise, bool $isActive): void
    {
        Database::query(
            'INSERT INTO shop_hostels (shop_id, hostel_id, delivery_fee_paise, free_delivery_above_paise, is_active)
             VALUES (:shop_id, :hostel_id, :fee, :free_above, :active)
             ON DUPLICATE KEY UPDATE
                 delivery_fee_paise = VALUES(delivery_fee_paise),
                 free_delivery_above_paise = VALUES(free_delivery_above_paise),
                 is_active = VALUES(is_active)',
            [
                ':shop_id'    => $shopId,
                ':hostel_id'  => $hostelId,
                ':fee'        => max(0, $deliveryFeePaise),
                ':free_above' => ($freeAbovePaise !== null && $freeAbovePaise > 0) ? $freeAbovePaise : null,
                ':active'     => $isActive ? 1 : 0,
            ]
        );
    }

    /**
     * Find active serving shops for a given hostel (used by customer ordering in Milestone 5).
     */
    public static function shopsForHostel(int $hostelId): array
    {
        return Database::fetchAll(
            'SELECT s.*, sh.delivery_fee_paise, sh.free_delivery_above_paise
             FROM shop_hostels sh
             INNER JOIN shops s ON s.id = sh.shop_id
             WHERE sh.hostel_id = :hostel_id
               AND sh.is_active = 1
               AND s.status = :status
             ORDER BY s.is_online DESC, sh.delivery_fee_paise ASC, s.name ASC',
            [':hostel_id' => $hostelId, ':status' => 'active']
        );
    }

    public static function countServedByShop(int $shopId): int
    {
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM shop_hostels WHERE shop_id = :shop_id AND is_active = 1',
            [':shop_id' => $shopId]
        );
        return (int) ($row['cnt'] ?? 0);
    }
}
