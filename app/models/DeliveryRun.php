<?php
/**
 * DeliveryRun model — batch delivery grouping per hostel & printable route sheets.
 */

declare(strict_types=1);

class DeliveryRun
{
    /**
     * Suggest ready / out_for_delivery orders not yet batched into a run, grouped by hostel + slot.
     */
    public static function batchableGroupsForShop(int $shopId): array
    {
        $rows = Database::fetchAll(
            "SELECT o.id, o.order_no, o.hostel_id, o.delivery_slot, o.room_info,
                    o.total_paise, o.payment_mode, o.payment_status, o.status,
                    u.name AS customer_name, h.name AS hostel_name, h.type AS hostel_type,
                    h.handover_point, h.delivery_cutoff_time
             FROM orders o
             INNER JOIN hostels h ON h.id = o.hostel_id
             INNER JOIN users u ON u.id = o.customer_id
             LEFT JOIN delivery_run_orders dro ON dro.order_id = o.id
             WHERE o.shop_id = :shop_id
               AND o.status IN ('ready', 'out_for_delivery')
               AND dro.id IS NULL
             ORDER BY h.name ASC, o.delivery_slot ASC, o.created_at ASC",
            [':shop_id' => $shopId]
        );

        $groups = [];
        foreach ($rows as $r) {
            $key = $r['hostel_id'] . '|' . $r['delivery_slot'];
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'hostel_id'      => (int) $r['hostel_id'],
                    'hostel_name'    => (string) $r['hostel_name'],
                    'hostel_type'    => (string) $r['hostel_type'],
                    'handover_point' => (string) $r['handover_point'],
                    'cutoff_time'    => $r['delivery_cutoff_time'] ? substr((string) $r['delivery_cutoff_time'], 0, 5) : null,
                    'delivery_slot'  => (string) $r['delivery_slot'],
                    'orders'         => [],
                    'total_collect'  => 0,
                ];
            }
            $groups[$key]['orders'][] = $r;
            if ($r['payment_status'] !== 'paid') {
                $groups[$key]['total_collect'] += (int) $r['total_paise'];
            }
        }

        return array_values($groups);
    }

    public static function createForShop(int $shopId, int $hostelId, array $orderIds, string $personName, string $personPhone, int $actorUserId): int
    {
        return Database::transaction(static function () use ($shopId, $hostelId, $orderIds, $personName, $personPhone, $actorUserId): int {
            $runId = Database::insert('delivery_runs', [
                'shop_id'               => $shopId,
                'delivery_user_id'      => $actorUserId,
                'hostel_id'             => $hostelId,
                'delivery_person_name'  => trim($personName) ?: 'Shop Owner',
                'delivery_person_phone' => trim($personPhone) ?: null,
                'status'                => 'planned',
            ]);

            foreach ($orderIds as $oid) {
                $oid = (int) $oid;
                $order = Database::fetchOne(
                    "SELECT id FROM orders WHERE id = :id AND shop_id = :shop_id AND hostel_id = :hostel_id AND status IN ('ready','out_for_delivery') LIMIT 1",
                    [':id' => $oid, ':shop_id' => $shopId, ':hostel_id' => $hostelId]
                );
                if ($order === null) {
                    continue;
                }
                Database::query(
                    'INSERT IGNORE INTO delivery_run_orders (run_id, order_id) VALUES (:run_id, :order_id)',
                    [':run_id' => $runId, ':order_id' => $oid]
                );
            }

            return $runId;
        });
    }

    public static function listForShop(int $shopId, int $limit = 40): array
    {
        return Database::fetchAll(
            'SELECT r.*, h.name AS hostel_name, h.type AS hostel_type, h.handover_point,
                    (SELECT COUNT(*) FROM delivery_run_orders dro WHERE dro.run_id = r.id) AS order_count,
                    (SELECT COALESCE(SUM(o.total_paise), 0)
                     FROM delivery_run_orders dro
                     INNER JOIN orders o ON o.id = dro.order_id
                     WHERE dro.run_id = r.id AND o.payment_status != "paid") AS pending_collect_paise
             FROM delivery_runs r
             INNER JOIN hostels h ON h.id = r.hostel_id
             WHERE r.shop_id = :shop_id
             ORDER BY r.created_at DESC, r.id DESC
             LIMIT ' . max(1, min(100, $limit)),
            [':shop_id' => $shopId]
        );
    }

    public static function findForShop(int $runId, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT r.*, s.name AS shop_name, s.phone AS shop_phone,
                    h.name AS hostel_name, h.type AS hostel_type, h.handover_point,
                    h.address AS hostel_address, h.delivery_cutoff_time
             FROM delivery_runs r
             INNER JOIN shops s ON s.id = r.shop_id
             INNER JOIN hostels h ON h.id = r.hostel_id
             WHERE r.id = :id AND r.shop_id = :shop_id
             LIMIT 1',
            [':id' => $runId, ':shop_id' => $shopId]
        );
    }

    public static function ordersForRun(int $runId): array
    {
        return Database::fetchAll(
            'SELECT o.*, u.name AS customer_name, u.phone AS customer_phone,
                    (SELECT COUNT(*) FROM order_files f WHERE f.order_id = o.id) AS file_count
             FROM delivery_run_orders dro
             INNER JOIN orders o ON o.id = dro.order_id
             INNER JOIN users u ON u.id = o.customer_id
             WHERE dro.run_id = :run_id
             ORDER BY o.room_info ASC, o.id ASC',
            [':run_id' => $runId]
        );
    }

    public static function startForShop(int $runId, int $shopId, int $actorUserId): bool
    {
        return Database::transaction(static function () use ($runId, $shopId, $actorUserId): bool {
            $run = self::findForShop($runId, $shopId);
            if ($run === null || $run['status'] !== 'planned') {
                return false;
            }
            Database::query("UPDATE delivery_runs SET status = 'started', started_at = NOW() WHERE id = :id", [':id' => $runId]);

            // Move all batched 'ready' orders to 'out_for_delivery'
            $orders = self::ordersForRun($runId);
            foreach ($orders as $o) {
                if ($o['status'] === 'ready') {
                    Database::query("UPDATE orders SET status = 'out_for_delivery' WHERE id = :id", [':id' => (int) $o['id']]);
                    Database::insert('order_status_history', [
                        'order_id'   => (int) $o['id'],
                        'status'     => 'out_for_delivery',
                        'changed_by' => $actorUserId,
                        'note'       => 'Out for delivery (Run #' . $runId . ' — ' . ($run['delivery_person_name'] ?: 'Owner') . ').',
                    ]);
                }
            }
            return true;
        });
    }

    public static function completeForShop(int $runId, int $shopId): bool
    {
        $run = self::findForShop($runId, $shopId);
        if ($run === null || $run['status'] === 'completed') {
            return false;
        }
        Database::query("UPDATE delivery_runs SET status = 'completed', completed_at = NOW() WHERE id = :id", [':id' => $runId]);
        return true;
    }
}
