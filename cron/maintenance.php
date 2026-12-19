<?php
/**
 * Scheduled Privacy & Maintenance Cron Job (Milestone 9).
 *
 * Hostinger hPanel Cron Job setup (recommended every 15 minutes):
 *   /usr/bin/php /home/USERNAME/domains/YOURDOMAIN/public_html/cron/maintenance.php
 *
 * Performs:
 *  1. Auto-delete uploaded documents past `orders.files_delete_at` (48h default)
 *     and safety-net deletion of any delivered confidential orders.
 *  2. Purge orphaned `temp_uploads` older than 6 hours (DB + disk).
 *  3. Purge expired `otp_codes` older than 24 hours.
 *  4. Purge expired `rate_limits` rows.
 *  5. Auto-cancel stale unaccepted `placed` orders older than `stale_order_minutes` (default 15m).
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$startedAt = date('Y-m-d H:i:s');
$stats = [
    'expired_files_deleted' => 0,
    'temp_uploads_deleted'  => 0,
    'otps_purged'           => 0,
    'rate_limits_purged'    => 0,
    'stale_orders_cancelled'=> 0,
];

$privateDir = rtrim((string) config('uploads.private_dir'), '/\\');

try {
    // 1. Auto-delete expired order files (48h retention + confidential safety net)
    $dueOrders = Database::fetchAll(
        "SELECT DISTINCT o.id
         FROM orders o
         INNER JOIN order_files f ON f.order_id = o.id AND f.file_deleted_at IS NULL
         WHERE (o.files_delete_at IS NOT NULL AND o.files_delete_at <= NOW())
            OR (o.confidential = 1 AND o.status = 'delivered')"
    );
    foreach ($dueOrders as $row) {
        $stats['expired_files_deleted'] += Order::deleteFilesForOrder((int) $row['id']);
    }

    // 2. Delete orphaned temp uploads older than 6 hours
    $staleTemps = Database::fetchAll(
        'SELECT id, stored_name FROM temp_uploads WHERE created_at < (NOW() - INTERVAL 6 HOUR)'
    );
    foreach ($staleTemps as $t) {
        $path = $privateDir . DIRECTORY_SEPARATOR . basename((string) $t['stored_name']);
        if (is_file($path)) {
            @unlink($path);
        }
        Database::query('DELETE FROM temp_uploads WHERE id = :id', [':id' => (int) $t['id']]);
        $stats['temp_uploads_deleted']++;
    }

    // 3. Clean expired OTP records older than 24 hours
    $stmtOtp = Database::query('DELETE FROM otp_codes WHERE created_at < (NOW() - INTERVAL 24 HOUR)');
    $stats['otps_purged'] = $stmtOtp->rowCount();

    // 4. Clean expired rate limit buckets
    $stmtRl = Database::query('DELETE FROM rate_limits WHERE expires_at < NOW()');
    $stats['rate_limits_purged'] = $stmtRl->rowCount();

    // 5. Auto-cancel stale unaccepted orders (shop did not respond within N minutes)
    $staleMinutes = max(5, (int) setting('stale_order_minutes', 15));
    $staleOrders = Database::fetchAll(
        "SELECT id, order_no FROM orders
         WHERE status = 'placed' AND created_at < (NOW() - INTERVAL {$staleMinutes} MINUTE)"
    );
    foreach ($staleOrders as $ord) {
        $oid = (int) $ord['id'];
        Database::transaction(static function () use ($oid, $staleMinutes): void {
            $locked = Database::fetchOne("SELECT id, status FROM orders WHERE id = :id FOR UPDATE", [':id' => $oid]);
            if ($locked === null || $locked['status'] !== 'placed') {
                return;
            }
            Database::query(
                "UPDATE orders SET status = 'cancelled', files_delete_at = COALESCE(files_delete_at, NOW()) WHERE id = :id",
                [':id' => $oid]
            );
            Database::insert('order_status_history', [
                'order_id'   => $oid,
                'status'     => 'cancelled',
                'changed_by' => null,
                'note'       => "Auto-cancelled: shop did not respond within {$staleMinutes} minutes.",
            ]);
        });
        $stats['stale_orders_cancelled']++;
    }

    Security::audit('cron_maintenance_completed', 'system', null, $stats, null, 'system');

    $summary = sprintf(
        "[%s] OK | files_deleted=%d temp_deleted=%d otps=%d rate_limits=%d stale_cancelled=%d\n",
        $startedAt,
        $stats['expired_files_deleted'],
        $stats['temp_uploads_deleted'],
        $stats['otps_purged'],
        $stats['rate_limits_purged'],
        $stats['stale_orders_cancelled']
    );
    echo $summary;
    @file_put_contents((string) config('paths.logs') . '/cron.log', $summary, FILE_APPEND | LOCK_EX);
} catch (Throwable $e) {
    $err = "[{$startedAt}] ERROR | " . $e->getMessage() . "\n";
    fwrite(STDERR, $err);
    @file_put_contents((string) config('paths.logs') . '/cron.log', $err, FILE_APPEND | LOCK_EX);
    exit(1);
}
