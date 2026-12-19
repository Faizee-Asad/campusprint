<?php
/**
 * Shop Reports & CSV Export Controller — Milestone 10.
 * Provides daily/weekly/monthly KPIs, Chart.js datasets, top hostels, and CSV export.
 */

declare(strict_types=1);

class ShopReportController extends Controller
{
    public function index(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $range = (string) $request->query('range', '14d');
        $days = match ($range) {
            '7d'  => 7,
            '30d' => 30,
            default => 14,
        };
        $range = "{$days}d";
        $shopId = (int) $shop['id'];

        $kpis = Database::fetchOne(
            "SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) AS delivered_orders,
                SUM(CASE WHEN status = 'delivered' THEN total_paise ELSE 0 END) AS revenue_paise,
                SUM(CASE WHEN status NOT IN ('cancelled','rejected') AND payment_status != 'paid' THEN total_paise ELSE 0 END) AS pending_cash_paise
             FROM orders
             WHERE shop_id = :shop_id AND created_at >= (NOW() - INTERVAL {$days} DAY)",
            [':shop_id' => $shopId]
        );

        $pagesRow = Database::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN f.color_mode = 'bw' THEN f.pages_selected * f.copies ELSE 0 END), 0) AS bw_pages,
                COALESCE(SUM(CASE WHEN f.color_mode != 'bw' THEN f.pages_selected * f.copies ELSE 0 END), 0) AS color_pages
             FROM order_files f
             INNER JOIN orders o ON o.id = f.order_id
             WHERE o.shop_id = :shop_id
               AND o.status NOT IN ('cancelled','rejected')
               AND o.created_at >= (NOW() - INTERVAL {$days} DAY)",
            [':shop_id' => $shopId]
        );

        $dailyRows = Database::fetchAll(
            "SELECT DATE(created_at) AS d,
                    COUNT(*) AS orders_cnt,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_paise ELSE 0 END), 0) AS rev_paise
             FROM orders
             WHERE shop_id = :shop_id AND created_at >= (CURDATE() - INTERVAL " . ($days - 1) . " DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC",
            [':shop_id' => $shopId]
        );

        $byDate = [];
        foreach ($dailyRows as $r) {
            $byDate[$r['d']] = $r;
        }
        $labels = [];
        $orderSeries = [];
        $revSeries = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dateKey = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('d M', strtotime($dateKey));
            $orderSeries[] = (int) ($byDate[$dateKey]['orders_cnt'] ?? 0);
            $revSeries[] = round(((int) ($byDate[$dateKey]['rev_paise'] ?? 0)) / 100, 2);
        }

        $topHostels = Database::fetchAll(
            "SELECT h.name AS hostel_name, h.type AS hostel_type,
                    COUNT(*) AS orders_cnt,
                    COALESCE(SUM(CASE WHEN o.status = 'delivered' THEN o.total_paise ELSE 0 END), 0) AS rev_paise
             FROM orders o
             INNER JOIN hostels h ON h.id = o.hostel_id
             WHERE o.shop_id = :shop_id AND o.created_at >= (NOW() - INTERVAL {$days} DAY)
             GROUP BY o.hostel_id, h.name, h.type
             ORDER BY orders_cnt DESC, rev_paise DESC
             LIMIT 10",
            [':shop_id' => $shopId]
        );

        $ratingStats = Review::avgForShop($shopId);

        $this->render('shop/reports', [
            'pageTitle'   => 'Reports — ' . $shop['name'],
            'shopTab'     => 'reports',
            'shop'        => $shop,
            'range'       => $range,
            'days'        => $days,
            'kpis'        => [
                'total_orders'       => (int) ($kpis['total_orders'] ?? 0),
                'delivered_orders'   => (int) ($kpis['delivered_orders'] ?? 0),
                'revenue_paise'      => (int) ($kpis['revenue_paise'] ?? 0),
                'pending_cash_paise' => (int) ($kpis['pending_cash_paise'] ?? 0),
                'bw_pages'           => (int) ($pagesRow['bw_pages'] ?? 0),
                'color_pages'        => (int) ($pagesRow['color_pages'] ?? 0),
            ],
            'ratingStats' => $ratingStats,
            'topHostels'  => $topHostels,
            'chartData'   => [
                'labels'  => $labels,
                'orders'  => $orderSeries,
                'revenue' => $revSeries,
                'bw'      => (int) ($pagesRow['bw_pages'] ?? 0),
                'color'   => (int) ($pagesRow['color_pages'] ?? 0),
            ],
        ]);
    }

    /**
     * GET /shop/reports/export?range=30d — Stream CSV export of shop orders.
     */
    public function exportCsv(Request $request): void
    {
        $shop = $this->requireShop($request);
        if ($shop === null) {
            return;
        }

        $range = (string) $request->query('range', '30d');
        $days = match ($range) {
            '7d'  => 7,
            '14d' => 14,
            default => 30,
        };

        $rows = Database::fetchAll(
            "SELECT o.order_no, o.created_at, h.name AS hostel_name, o.room_info,
                    o.status, o.payment_mode, o.payment_status,
                    o.subtotal_paise, o.delivery_fee_paise, o.express_fee_paise, o.total_paise
             FROM orders o
             INNER JOIN hostels h ON h.id = o.hostel_id
             WHERE o.shop_id = :shop_id AND o.created_at >= (NOW() - INTERVAL {$days} DAY)
             ORDER BY o.created_at DESC",
            [':shop_id' => (int) $shop['id']]
        );

        $filename = 'orders_' . $shop['slug'] . '_' . $days . 'd_' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'wb');
        fputcsv($out, ['Order No', 'Date', 'Hostel', 'Room', 'Status', 'Payment Mode', 'Payment Status', 'Subtotal (INR)', 'Delivery (INR)', 'Express (INR)', 'Total (INR)']);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['order_no'],
                $r['created_at'],
                $r['hostel_name'],
                $r['room_info'],
                $r['status'],
                $r['payment_mode'],
                $r['payment_status'],
                number_format(((int) $r['subtotal_paise']) / 100, 2, '.', ''),
                number_format(((int) $r['delivery_fee_paise']) / 100, 2, '.', ''),
                number_format(((int) $r['express_fee_paise']) / 100, 2, '.', ''),
                number_format(((int) $r['total_paise']) / 100, 2, '.', ''),
            ]);
        }

        fclose($out);
        exit;
    }

    private function requireShop(Request $request): ?array
    {
        $user = Auth::user();
        if ($user === null) {
            $this->redirect('/login');
        }
        $shop = null;
        if ($user['role'] === 'super_admin') {
            $requestedId = (int) $request->query('shop_id', Session::get('admin_active_shop_id', 0));
            $shop = $requestedId > 0 ? Shop::find($requestedId) : null;
            if ($shop === null) {
                $all = Shop::all();
                $shop = $all[0] ?? null;
            }
        } else {
            $shop = Shop::findByOwner((int) $user['id']);
        }
        if ($shop === null) {
            $this->render('shop/no_shop', [
                'pageTitle' => 'Shop Not Assigned — ' . config('app.name'),
                'user'      => $user,
            ]);
            return null;
        }
        return $shop;
    }
}
