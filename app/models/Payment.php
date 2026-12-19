<?php
/**
 * Payment model — cash & UPI collection ledger per shop.
 */

declare(strict_types=1);

class Payment
{
    /**
     * Record a collected payment and update order payment_status atomically.
     */
    public static function recordForShopOrder(
        int $orderId,
        int $shopId,
        string $mode,
        int $amountPaise,
        string $status,
        string $reference,
        int $collectedBy
    ): bool {
        if (!in_array($mode, ['cod', 'upi_on_delivery', 'online'], true)) {
            return false;
        }
        if (!in_array($status, ['paid', 'partially_paid', 'unpaid'], true)) {
            return false;
        }

        return Database::transaction(static function () use ($orderId, $shopId, $mode, $amountPaise, $status, $reference, $collectedBy): bool {
            $order = Database::fetchOne(
                'SELECT id, total_paise FROM orders WHERE id = :id AND shop_id = :shop_id FOR UPDATE',
                [':id' => $orderId, ':shop_id' => $shopId]
            );
            if ($order === null) {
                return false;
            }

            $cleanAmt = max(0, $amountPaise > 0 ? $amountPaise : (int) $order['total_paise']);

            Database::insert('payments', [
                'order_id'     => $orderId,
                'mode'         => $mode,
                'amount_paise' => $cleanAmt,
                'status'       => $status,
                'reference'    => trim($reference) !== '' ? mb_substr(trim($reference), 0, 120) : null,
                'collected_by' => $collectedBy,
                'collected_at' => $status === 'unpaid' ? null : date('Y-m-d H:i:s'),
            ]);

            Database::query(
                'UPDATE orders SET payment_status = :status, payment_mode = :mode WHERE id = :id',
                [':status' => $status, ':mode' => $mode, ':id' => $orderId]
            );

            return true;
        });
    }

    public static function summaryForShop(int $shopId): array
    {
        $collected = Database::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN p.mode = 'cod' AND p.status IN ('paid','partially_paid') THEN p.amount_paise ELSE 0 END), 0) AS cash_total_paise,
                COALESCE(SUM(CASE WHEN p.mode = 'upi_on_delivery' AND p.status IN ('paid','partially_paid') THEN p.amount_paise ELSE 0 END), 0) AS upi_total_paise,
                COALESCE(SUM(CASE WHEN DATE(p.collected_at) = CURDATE() AND p.status IN ('paid','partially_paid') THEN p.amount_paise ELSE 0 END), 0) AS today_collected_paise
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             WHERE o.shop_id = :shop_id",
            [':shop_id' => $shopId]
        );

        $pending = Database::fetchOne(
            "SELECT COALESCE(SUM(total_paise), 0) AS pending_paise
             FROM orders
             WHERE shop_id = :shop_id
               AND status NOT IN ('cancelled', 'rejected')
               AND payment_status != 'paid'",
            [':shop_id' => $shopId]
        );

        return [
            'cash_total_paise'      => (int) ($collected['cash_total_paise'] ?? 0),
            'upi_total_paise'       => (int) ($collected['upi_total_paise'] ?? 0),
            'today_collected_paise' => (int) ($collected['today_collected_paise'] ?? 0),
            'pending_paise'         => (int) ($pending['pending_paise'] ?? 0),
        ];
    }

    public static function recentForShop(int $shopId, int $limit = 60): array
    {
        return Database::fetchAll(
            'SELECT p.*, o.order_no, o.hostel_id, h.name AS hostel_name, u.name AS collector_name
             FROM payments p
             INNER JOIN orders o ON o.id = p.order_id
             INNER JOIN hostels h ON h.id = o.hostel_id
             LEFT JOIN users u ON u.id = p.collected_by
             WHERE o.shop_id = :shop_id
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ' . max(1, min(200, $limit)),
            [':shop_id' => $shopId]
        );
    }

    public static function unpaidOrdersForShop(int $shopId): array
    {
        return Database::fetchAll(
            "SELECT o.id, o.order_no, o.status, o.payment_mode, o.payment_status, o.total_paise,
                    o.delivered_at, h.name AS hostel_name, u.name AS customer_name
             FROM orders o
             INNER JOIN hostels h ON h.id = o.hostel_id
             INNER JOIN users u ON u.id = o.customer_id
             WHERE o.shop_id = :shop_id
               AND o.status NOT IN ('cancelled', 'rejected')
               AND o.payment_status != 'paid'
             ORDER BY o.delivered_at DESC, o.created_at DESC",
            [':shop_id' => $shopId]
        );
    }
}
