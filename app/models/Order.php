<?php
/**
 * Order model — atomic order creation, unique order numbers, status history.
 * Tracking/cancellation/reorder views are expanded in Milestone 6.
 */

declare(strict_types=1);

class Order
{
    /**
     * Generate a unique human-friendly order number (e.g. PD-20261219-0001).
     */
    public static function generateOrderNo(): string
    {
        $today = date('Ymd');
        $prefix = 'PD-' . $today . '-';

        $row = Database::fetchOne(
            'SELECT order_no FROM orders WHERE order_no LIKE :prefix ORDER BY id DESC LIMIT 1',
            [':prefix' => $prefix . '%']
        );

        $seq = 1;
        if ($row !== null && isset($row['order_no'])) {
            $suffix = substr((string) $row['order_no'], strlen($prefix));
            if (ctype_digit($suffix)) {
                $seq = ((int) $suffix) + 1;
            }
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Persist an order, its file price snapshots, and initial status history atomically.
     */
    public static function createWithFiles(array $orderData, array $fileRows, array $tempUploadIds, int $actorUserId): array
    {
        return Database::transaction(static function () use ($orderData, $fileRows, $tempUploadIds, $actorUserId): array {
            $orderNo = self::generateOrderNo();
            $deliveryOtp = (string) random_int(1000, 9999);

            $orderData['order_no']          = $orderNo;
            $orderData['delivery_otp_hash'] = password_hash($deliveryOtp, PASSWORD_BCRYPT);
            $orderData['delivery_otp_enc']  = Security::encrypt($deliveryOtp);

            $orderId = Database::insert('orders', $orderData);

            foreach ($fileRows as $file) {
                $file['order_id'] = $orderId;
                Database::insert('order_files', $file);
            }

            Database::insert('order_status_history', [
                'order_id'   => $orderId,
                'status'     => 'placed',
                'changed_by' => $actorUserId,
                'note'       => $orderData['price_confirmed']
                    ? 'Order placed by student.'
                    : 'Order placed — price to be confirmed by shop.',
            ]);

            foreach ($tempUploadIds as $tid) {
                TempUpload::deleteById((int) $tid);
            }

            return [
                'id'           => $orderId,
                'order_no'     => $orderNo,
                'delivery_otp' => $deliveryOtp,
            ];
        });
    }

    public static function findByOrderNoForCustomer(string $orderNo, int $customerId): ?array
    {
        return Database::fetchOne(
            'SELECT o.*, s.name AS shop_name, s.phone AS shop_phone, s.upi_id AS shop_upi_id,
                    s.upi_qr_image AS shop_upi_qr, h.name AS hostel_name, h.handover_point
             FROM orders o
             INNER JOIN shops s ON s.id = o.shop_id
             INNER JOIN hostels h ON h.id = o.hostel_id
             WHERE o.order_no = :order_no AND o.customer_id = :cid
             LIMIT 1',
            [':order_no' => $orderNo, ':cid' => $customerId]
        );
    }

    public static function filesForOrder(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT * FROM order_files WHERE order_id = :order_id ORDER BY id ASC',
            [':order_id' => $orderId]
        );
    }

    public static function historyForOrder(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT * FROM order_status_history WHERE order_id = :order_id ORDER BY created_at ASC, id ASC',
            [':order_id' => $orderId]
        );
    }

    /**
     * List all orders placed by a customer (newest first) with file count.
     */
    public static function listForCustomer(int $customerId, int $limit = 50): array
    {
        return Database::fetchAll(
            'SELECT o.*, s.name AS shop_name, h.name AS hostel_name,
                    (SELECT COUNT(*) FROM order_files f WHERE f.order_id = o.id) AS file_count
             FROM orders o
             INNER JOIN shops s ON s.id = o.shop_id
             INNER JOIN hostels h ON h.id = o.hostel_id
             WHERE o.customer_id = :cid
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT ' . max(1, min(200, $limit)),
            [':cid' => $customerId]
        );
    }

    public static function findByIdForCustomer(int $orderId, int $customerId): ?array
    {
        return Database::fetchOne(
            'SELECT o.*, s.name AS shop_name, s.phone AS shop_phone, h.name AS hostel_name, h.handover_point
             FROM orders o
             INNER JOIN shops s ON s.id = o.shop_id
             INNER JOIN hostels h ON h.id = o.hostel_id
             WHERE o.id = :id AND o.customer_id = :cid
             LIMIT 1',
            [':id' => $orderId, ':cid' => $customerId]
        );
    }

    /**
     * Cancel an order for free while status is still 'placed' (before Accepted).
     */
    public static function cancelByCustomer(int $orderId, int $customerId, string $reason = 'Cancelled by customer before acceptance.'): bool
    {
        return Database::transaction(static function () use ($orderId, $customerId, $reason): bool {
            $order = Database::fetchOne(
                'SELECT id, status FROM orders WHERE id = :id AND customer_id = :cid FOR UPDATE',
                [':id' => $orderId, ':cid' => $customerId]
            );
            if ($order === null || $order['status'] !== 'placed') {
                return false;
            }

            Database::query(
                'UPDATE orders SET status = :status, files_delete_at = COALESCE(files_delete_at, NOW()) WHERE id = :id',
                [':status' => 'cancelled', ':id' => $orderId]
            );

            Database::insert('order_status_history', [
                'order_id'   => $orderId,
                'status'     => 'cancelled',
                'changed_by' => $customerId,
                'note'       => mb_substr(trim($reason) ?: 'Cancelled by customer.', 0, 250),
            ]);

            return true;
        });
    }

    /**
     * Delete physical document files for an order (used by customer privacy delete & M9 cron).
     */
    public static function deleteFilesForOrder(int $orderId): int
    {
        $files = self::filesForOrder($orderId);
        $privateDir = rtrim((string) config('uploads.private_dir'), '/\\');
        $deleted = 0;

        foreach ($files as $f) {
            if (!empty($f['file_deleted_at'])) {
                continue;
            }
            $path = $privateDir . DIRECTORY_SEPARATOR . basename((string) $f['stored_name']);
            if (is_file($path)) {
                @unlink($path);
            }
            Database::query(
                'UPDATE order_files SET file_deleted_at = NOW() WHERE id = :id',
                [':id' => (int) $f['id']]
            );
            $deleted++;
        }

        return $deleted;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'placed'           => 'Placed',
            'accepted'         => 'Accepted',
            'printing'         => 'Printing',
            'ready'            => 'Ready',
            'out_for_delivery' => 'Out for delivery',
            'delivered'        => 'Delivered',
            'rejected'         => 'Rejected',
            'cancelled'        => 'Cancelled',
            'change_requested' => 'Change requested',
            'failed_delivery'  => 'Delivery failed',
            default            => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public static function statusChipClass(string $status): string
    {
        return match ($status) {
            'delivered', 'ready'                              => 'status-ok',
            'placed', 'accepted', 'printing', 'out_for_delivery' => 'status-info',
            'change_requested'                                => 'status-warn',
            'rejected', 'cancelled', 'failed_delivery'        => 'status-danger',
            default                                           => 'status-warn',
        };
    }

    // =========================================================================
    // Shop Owner Queue Queries & Transitions (Milestone 7 — tenant isolated)
    // =========================================================================
    public static function listForShop(int $shopId, string $filter = 'active', int $limit = 80): array
    {
        $sql = 'SELECT o.*, u.name AS customer_name, h.name AS hostel_name, h.type AS hostel_type,
                       h.handover_point,
                       (SELECT COUNT(*) FROM order_files f WHERE f.order_id = o.id) AS file_count,
                       (SELECT COALESCE(SUM(f.pages_selected * f.copies), 0) FROM order_files f WHERE f.order_id = o.id) AS total_pages
                FROM orders o
                INNER JOIN users u ON u.id = o.customer_id
                INNER JOIN hostels h ON h.id = o.hostel_id
                WHERE o.shop_id = :shop_id';
        $params = [':shop_id' => $shopId];

        if ($filter === 'active') {
            $sql .= " AND o.status IN ('placed','accepted','printing','ready','out_for_delivery','change_requested')";
        } elseif ($filter !== 'all') {
            $allowed = ['placed', 'accepted', 'printing', 'ready', 'out_for_delivery', 'delivered', 'rejected', 'cancelled', 'change_requested', 'failed_delivery'];
            if (in_array($filter, $allowed, true)) {
                $sql .= ' AND o.status = :status';
                $params[':status'] = $filter;
            }
        }

        $sql .= ' ORDER BY FIELD(o.status, "placed","change_requested","accepted","printing","ready","out_for_delivery","delivered","failed_delivery","rejected","cancelled"), o.created_at DESC LIMIT ' . max(1, min(200, $limit));

        return Database::fetchAll($sql, $params);
    }

    public static function findByIdForShop(int $orderId, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT o.*, u.name AS customer_name, u.phone AS customer_phone,
                    h.name AS hostel_name, h.type AS hostel_type, h.handover_point, h.delivery_cutoff_time
             FROM orders o
             INNER JOIN users u ON u.id = o.customer_id
             INNER JOIN hostels h ON h.id = o.hostel_id
             WHERE o.id = :id AND o.shop_id = :shop_id
             LIMIT 1',
            [':id' => $orderId, ':shop_id' => $shopId]
        );
    }

    public static function findFileForShop(int $fileId, int $shopId): ?array
    {
        return Database::fetchOne(
            'SELECT f.*, o.order_no, o.status AS order_status
             FROM order_files f
             INNER JOIN orders o ON o.id = f.order_id
             WHERE f.id = :file_id AND o.shop_id = :shop_id
             LIMIT 1',
            [':file_id' => $fileId, ':shop_id' => $shopId]
        );
    }

    public static function newSinceForShop(int $shopId, int $sinceId): array
    {
        return Database::fetchAll(
            "SELECT o.id, o.order_no, o.total_paise, o.payment_mode, h.name AS hostel_name, o.created_at
             FROM orders o
             INNER JOIN hostels h ON h.id = o.hostel_id
             WHERE o.shop_id = :shop_id AND o.id > :since_id AND o.status = 'placed'
             ORDER BY o.id ASC",
            [':shop_id' => $shopId, ':since_id' => $sinceId]
        );
    }

    public static function maxOrderIdForShop(int $shopId): int
    {
        $row = Database::fetchOne('SELECT COALESCE(MAX(id), 0) AS max_id FROM orders WHERE shop_id = :shop_id', [':shop_id' => $shopId]);
        return (int) ($row['max_id'] ?? 0);
    }

    public static function todayStatsForShop(int $shopId): array
    {
        $row = Database::fetchOne(
            "SELECT
                COUNT(*) AS total_today,
                SUM(CASE WHEN status = 'placed' THEN 1 ELSE 0 END) AS pending_new,
                SUM(CASE WHEN status IN ('accepted','printing','ready','out_for_delivery') THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN status = 'delivered' THEN total_paise ELSE 0 END) AS earnings_today_paise,
                SUM(CASE WHEN status NOT IN ('cancelled','rejected') AND payment_status != 'paid' THEN total_paise ELSE 0 END) AS pending_cash_paise
             FROM orders
             WHERE shop_id = :shop_id AND DATE(created_at) = CURDATE()",
            [':shop_id' => $shopId]
        );

        return [
            'total_today'          => (int) ($row['total_today'] ?? 0),
            'pending_new'          => (int) ($row['pending_new'] ?? 0),
            'in_progress'          => (int) ($row['in_progress'] ?? 0),
            'earnings_today_paise' => (int) ($row['earnings_today_paise'] ?? 0),
            'pending_cash_paise'   => (int) ($row['pending_cash_paise'] ?? 0),
        ];
    }

    public static function acceptByShop(int $orderId, int $shopId, int $actorUserId, int $etaMinutes = 30): bool
    {
        return Database::transaction(static function () use ($orderId, $shopId, $actorUserId, $etaMinutes): bool {
            $order = Database::fetchOne(
                'SELECT id, status FROM orders WHERE id = :id AND shop_id = :shop_id FOR UPDATE',
                [':id' => $orderId, ':shop_id' => $shopId]
            );
            if ($order === null || !in_array($order['status'], ['placed', 'change_requested'], true)) {
                return false;
            }
            $eta = max(10, min(720, $etaMinutes));
            Database::query(
                "UPDATE orders SET status = 'accepted', eta_minutes = :eta, accepted_at = NOW(), price_confirmed = 1 WHERE id = :id",
                [':eta' => $eta, ':id' => $orderId]
            );
            Database::insert('order_status_history', [
                'order_id'   => $orderId,
                'status'     => 'accepted',
                'changed_by' => $actorUserId,
                'note'       => "Accepted — estimated delivery in {$eta} min.",
            ]);
            return true;
        });
    }

    public static function rejectByShop(int $orderId, int $shopId, int $actorUserId, string $reason): bool
    {
        return Database::transaction(static function () use ($orderId, $shopId, $actorUserId, $reason): bool {
            $order = Database::fetchOne(
                'SELECT id, status FROM orders WHERE id = :id AND shop_id = :shop_id FOR UPDATE',
                [':id' => $orderId, ':shop_id' => $shopId]
            );
            if ($order === null || !in_array($order['status'], ['placed', 'change_requested'], true)) {
                return false;
            }
            $cleanReason = mb_substr(trim($reason) ?: 'Unable to process order right now.', 0, 250);
            Database::query(
                "UPDATE orders SET status = 'rejected', reject_reason = :reason, files_delete_at = COALESCE(files_delete_at, NOW()) WHERE id = :id",
                [':reason' => $cleanReason, ':id' => $orderId]
            );
            Database::insert('order_status_history', [
                'order_id'   => $orderId,
                'status'     => 'rejected',
                'changed_by' => $actorUserId,
                'note'       => $cleanReason,
            ]);
            return true;
        });
    }

    public static function requestChangeByShop(int $orderId, int $shopId, int $actorUserId, string $note): bool
    {
        return Database::transaction(static function () use ($orderId, $shopId, $actorUserId, $note): bool {
            $order = Database::fetchOne(
                'SELECT id, status FROM orders WHERE id = :id AND shop_id = :shop_id FOR UPDATE',
                [':id' => $orderId, ':shop_id' => $shopId]
            );
            if ($order === null || !in_array($order['status'], ['placed', 'accepted', 'change_requested'], true)) {
                return false;
            }
            $cleanNote = mb_substr(trim($note) ?: 'Please re-check your uploaded document.', 0, 250);
            Database::query(
                "UPDATE orders SET status = 'change_requested', change_note = :note WHERE id = :id",
                [':note' => $cleanNote, ':id' => $orderId]
            );
            Database::insert('order_status_history', [
                'order_id'   => $orderId,
                'status'     => 'change_requested',
                'changed_by' => $actorUserId,
                'note'       => $cleanNote,
            ]);
            return true;
        });
    }

    /**
     * Advance status along allowed shop transitions (delivered requires OTP in Milestone 8).
     */
    public static function updateStatusByShop(int $orderId, int $shopId, int $actorUserId, string $targetStatus, string $note = ''): bool
    {
        $allowedTransitions = [
            'accepted'         => ['printing', 'ready'],
            'printing'         => ['ready', 'out_for_delivery'],
            'ready'            => ['out_for_delivery'],
            'out_for_delivery' => ['failed_delivery'],
        ];

        return Database::transaction(static function () use ($orderId, $shopId, $actorUserId, $targetStatus, $note, $allowedTransitions): bool {
            $order = Database::fetchOne(
                'SELECT id, status FROM orders WHERE id = :id AND shop_id = :shop_id FOR UPDATE',
                [':id' => $orderId, ':shop_id' => $shopId]
            );
            if ($order === null) {
                return false;
            }
            $cur = (string) $order['status'];
            if (!isset($allowedTransitions[$cur]) || !in_array($targetStatus, $allowedTransitions[$cur], true)) {
                return false;
            }

            Database::query('UPDATE orders SET status = :status WHERE id = :id', [':status' => $targetStatus, ':id' => $orderId]);
            Database::insert('order_status_history', [
                'order_id'   => $orderId,
                'status'     => $targetStatus,
                'changed_by' => $actorUserId,
                'note'       => mb_substr(trim($note) ?: ('Marked ' . self::statusLabel($targetStatus) . ' by shop.'), 0, 250),
            ]);
            return true;
        });
    }

    /**
     * Confirm/override final order total for DOCX/PPTX orders awaiting page verification.
     */
    public static function confirmPriceByShop(int $orderId, int $shopId, int $newTotalPaise, int $actorUserId): bool
    {
        $order = self::findByIdForShop($orderId, $shopId);
        if ($order === null) {
            return false;
        }
        $oldTotal = (int) $order['total_paise'];
        $cleanTotal = max(0, (int) (round($newTotalPaise / 100) * 100));

        Database::query(
            'UPDATE orders SET total_paise = :total, price_confirmed = 1 WHERE id = :id AND shop_id = :shop_id',
            [':total' => $cleanTotal, ':id' => $orderId, ':shop_id' => $shopId]
        );
        Database::insert('order_status_history', [
            'order_id'   => $orderId,
            'status'     => (string) $order['status'],
            'changed_by' => $actorUserId,
            'note'       => 'Price confirmed by shop: ' . money($cleanTotal) . ($cleanTotal !== $oldTotal ? ' (was ' . money($oldTotal) . ')' : ''),
        ]);
        Security::audit('order_price_confirmed', 'order', $orderId, [
            'old_total_paise' => $oldTotal,
            'new_total_paise' => $cleanTotal,
        ]);
        return true;
    }

    /**
     * Mark an order DELIVERED strictly after verifying the customer's 4-digit OTP.
     * Triggers immediate file deletion for confidential orders or sets retention window.
     *
     * @return array{ok:bool, message:string, status?:int}
     */
    public static function deliverWithOtp(
        int $orderId,
        int $shopId,
        string $submittedOtp,
        int $actorUserId,
        bool $markPaid = false,
        ?string $paymentMode = null,
        string $paymentRef = ''
    ): array {
        $otp = trim($submittedOtp);
        if (!preg_match('/^\d{4}$/', $otp)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Please enter the 4-digit delivery OTP shown on the student’s phone.'];
        }

        // Brute-force guard on delivery OTP guessing
        if (!Security::checkRateLimit('deliver_otp:' . $orderId, 8, 900)) {
            return ['ok' => false, 'status' => 429, 'message' => 'Too many incorrect OTP attempts. Please wait 15 minutes or verify with the student.'];
        }

        $retentionHours = max(1, (int) setting('file_retention_hours', 48));

        $result = Database::transaction(static function () use ($orderId, $shopId, $otp, $actorUserId, $retentionHours, $markPaid, $paymentMode, $paymentRef): array {
            $order = Database::fetchOne(
                'SELECT id, order_no, status, delivery_otp_hash, confidential, payment_mode, total_paise, payment_status
                 FROM orders
                 WHERE id = :id AND shop_id = :shop_id
                 FOR UPDATE',
                [':id' => $orderId, ':shop_id' => $shopId]
            );

            if ($order === null) {
                return ['ok' => false, 'status' => 404, 'message' => 'Order not found.'];
            }
            if (!in_array((string) $order['status'], ['ready', 'out_for_delivery', 'failed_delivery'], true)) {
                return ['ok' => false, 'status' => 409, 'message' => 'Order must be Ready or Out for Delivery before completing handover.'];
            }
            if (!password_verify($otp, (string) $order['delivery_otp_hash'])) {
                Security::audit('delivery_otp_failed', 'order', $orderId, ['shop_id' => $shopId]);
                return ['ok' => false, 'status' => 422, 'message' => 'Incorrect 4-digit delivery OTP. Delivery was NOT marked complete.'];
            }

            $isConfidential = !empty($order['confidential']);
            $deleteAt = $isConfidential
                ? date('Y-m-d H:i:s')
                : date('Y-m-d H:i:s', time() + ($retentionHours * 3600));

            Database::query(
                "UPDATE orders
                 SET status = 'delivered', delivered_at = NOW(), files_delete_at = :delete_at
                 WHERE id = :id",
                [':delete_at' => $deleteAt, ':id' => $orderId]
            );

            Database::insert('order_status_history', [
                'order_id'   => $orderId,
                'status'     => 'delivered',
                'changed_by' => $actorUserId,
                'note'       => $isConfidential
                    ? 'Delivered (OTP verified). Confidential files scheduled for immediate deletion.'
                    : "Delivered (OTP verified). Files auto-delete in {$retentionHours} hrs.",
            ]);

            if ($markPaid && $order['payment_status'] !== 'paid') {
                $mode = in_array($paymentMode, ['cod', 'upi_on_delivery'], true)
                    ? $paymentMode
                    : (string) $order['payment_mode'];
                Database::insert('payments', [
                    'order_id'     => $orderId,
                    'mode'         => $mode,
                    'amount_paise' => (int) $order['total_paise'],
                    'status'       => 'paid',
                    'reference'    => trim($paymentRef) !== '' ? mb_substr(trim($paymentRef), 0, 120) : null,
                    'collected_by' => $actorUserId,
                    'collected_at' => date('Y-m-d H:i:s'),
                ]);
                Database::query(
                    "UPDATE orders SET payment_status = 'paid', payment_mode = :mode WHERE id = :id",
                    [':mode' => $mode, ':id' => $orderId]
                );
            }

            return ['ok' => true, 'confidential' => $isConfidential, 'order_no' => $order['order_no']];
        });

        if (!$result['ok']) {
            return $result;
        }

        // Delete physical files immediately after transaction commits if confidential
        if (!empty($result['confidential'])) {
            self::deleteFilesForOrder($orderId);
            Security::audit('confidential_files_deleted', 'order', $orderId, ['order_no' => $result['order_no']]);
        }

        Security::audit('order_delivered_otp_verified', 'order', $orderId, ['order_no' => $result['order_no']]);

        return [
            'ok'      => true,
            'status'  => 200,
            'message' => !empty($result['confidential'])
                ? 'Order marked DELIVERED! Confidential files were permanently deleted immediately.'
                : 'Order marked DELIVERED (OTP verified).',
        ];
    }
}
