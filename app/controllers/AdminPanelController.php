<?php
/**
 * Super Admin Operations Controller — Milestone 11.
 *
 * Covers platform orders, users moderation (ban/unban), complaints resolution,
 * coupons CRUD, commission settlements per shop, global settings, and audit logs.
 */

declare(strict_types=1);

class AdminPanelController extends Controller
{
    // -------------------------------------------------------------------------
    // Orders overview
    // -------------------------------------------------------------------------
    public function orders(Request $request): void
    {
        $status = (string) $request->query('status', 'all');
        $sql = 'SELECT o.*, s.name AS shop_name, h.name AS hostel_name, u.name AS customer_name
                FROM orders o
                INNER JOIN shops s ON s.id = o.shop_id
                INNER JOIN hostels h ON h.id = o.hostel_id
                INNER JOIN users u ON u.id = o.customer_id';
        $params = [];

        $allowed = ['placed', 'accepted', 'printing', 'ready', 'out_for_delivery', 'delivered', 'rejected', 'cancelled', 'change_requested', 'failed_delivery'];
        if (in_array($status, $allowed, true)) {
            $sql .= ' WHERE o.status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY o.created_at DESC LIMIT 150';

        $this->render('admin/orders', [
            'pageTitle' => 'All Orders — Super Admin',
            'adminTab'  => 'orders',
            'status'    => $status,
            'orders'    => Database::fetchAll($sql, $params),
        ]);
    }

    // -------------------------------------------------------------------------
    // Users moderation (customers & staff)
    // -------------------------------------------------------------------------
    public function users(Request $request): void
    {
        $roleFilter = (string) $request->query('role', 'all');
        $sql = 'SELECT u.id, u.name, u.phone, u.email, u.role, u.status, u.last_login_at, u.created_at,
                       h.name AS hostel_name
                FROM users u
                LEFT JOIN hostels h ON h.id = u.hostel_id';
        $params = [];
        if (in_array($roleFilter, ['customer', 'owner', 'delivery', 'super_admin'], true)) {
            $sql .= ' WHERE u.role = :role';
            $params[':role'] = $roleFilter;
        }
        $sql .= ' ORDER BY u.created_at DESC LIMIT 200';

        $this->render('admin/users', [
            'pageTitle'  => 'Users — Super Admin',
            'adminTab'   => 'users',
            'roleFilter' => $roleFilter,
            'users'      => Database::fetchAll($sql, $params),
        ]);
    }

    public function setUserStatus(Request $request): void
    {
        $id = (int) $request->param('id');
        $status = (string) $request->input('status', '');

        if ($id === (int) Auth::id()) {
            Session::flash('error', 'You cannot suspend your own Super Admin account.');
            $this->redirect('/admin/users');
        }
        if (!in_array($status, ['active', 'banned'], true)) {
            Session::flash('error', 'Invalid status.');
            $this->redirect('/admin/users');
        }

        Database::query('UPDATE users SET status = :status WHERE id = :id', [':status' => $status, ':id' => $id]);
        Security::audit('user_status_changed', 'user', $id, ['status' => $status]);
        Session::flash('success', 'User status updated to ' . ucfirst($status) . '.');
        $this->redirect('/admin/users');
    }

    // -------------------------------------------------------------------------
    // Complaints moderation & resolution
    // -------------------------------------------------------------------------
    public function complaints(Request $request): void
    {
        $status = $request->query('status');
        $statusFilter = is_string($status) && $status !== 'all' ? $status : null;

        $this->render('admin/complaints', [
            'pageTitle'    => 'Complaints — Super Admin',
            'adminTab'     => 'complaints',
            'statusFilter' => $statusFilter ?? 'all',
            'complaints'   => Complaint::listAll($statusFilter),
        ]);
    }

    public function resolveComplaint(Request $request): void
    {
        $id = (int) $request->param('id');
        $status = (string) $request->input('status', 'resolved');
        $resolution = (string) $request->input('resolution', '');

        if (Complaint::resolve($id, $status, $resolution, (int) Auth::id())) {
            Security::audit('complaint_updated', 'complaint', $id, ['status' => $status]);
            Session::flash('success', 'Complaint updated.');
        } else {
            Session::flash('error', 'Could not update complaint.');
        }
        $this->redirect('/admin/complaints');
    }

    // -------------------------------------------------------------------------
    // Coupons CRUD
    // -------------------------------------------------------------------------
    public function coupons(Request $request): void
    {
        $this->render('admin/coupons', [
            'pageTitle' => 'Coupons — Super Admin',
            'adminTab'  => 'coupons',
            'coupons'   => Coupon::all(),
        ]);
    }

    public function storeCoupon(Request $request): void
    {
        $v = Validator::make($request->all(), [
            'code'             => 'required|min:3|max:40|regex:/^[A-Za-z0-9_\-]+$/',
            'type'             => 'required|in:flat,percent',
            'value'            => 'required|numeric|min_val:0.5',
            'min_order_rupees' => 'numeric|min_val:0',
            'max_disc_rupees'  => 'numeric|min_val:0',
            'usage_limit'      => 'int|min_val:1',
        ]);

        if ($v->fails()) {
            Session::flashOld($request->all());
            Session::flash('error', (string) $v->firstError());
            $this->redirect('/admin/coupons');
        }

        $d = $v->validated();
        $expiresRaw = trim((string) $request->input('expires_at', ''));
        $expiresAt = $expiresRaw !== '' ? date('Y-m-d 23:59:59', strtotime($expiresRaw)) : null;

        try {
            $id = Coupon::create([
                'code'               => $d['code'],
                'type'               => $d['type'],
                'value'              => (int) round(((float) $d['value']) * 100), // paise or basis points
                'min_order_paise'    => (int) round(((float) ($d['min_order_rupees'] ?? 0)) * 100),
                'max_discount_paise' => ($d['max_disc_rupees'] ?? '') !== '' ? (int) round(((float) $d['max_disc_rupees']) * 100) : null,
                'usage_limit'        => ($d['usage_limit'] ?? '') !== '' ? (int) $d['usage_limit'] : null,
                'expires_at'         => $expiresAt,
            ]);
            Security::audit('coupon_created', 'coupon', $id, ['code' => strtoupper((string) $d['code'])]);
            Session::flash('success', 'Coupon created.');
        } catch (PDOException) {
            Session::flash('error', 'A coupon with that code already exists.');
        }
        $this->redirect('/admin/coupons');
    }

    public function toggleCoupon(Request $request): void
    {
        $id = (int) $request->param('id');
        Coupon::toggle($id);
        Session::flash('success', 'Coupon status updated.');
        $this->redirect('/admin/coupons');
    }

    public function deleteCoupon(Request $request): void
    {
        $id = (int) $request->param('id');
        Coupon::delete($id);
        Security::audit('coupon_deleted', 'coupon', $id);
        Session::flash('success', 'Coupon deleted.');
        $this->redirect('/admin/coupons');
    }

    // -------------------------------------------------------------------------
    // Shop Commission Settlements
    // -------------------------------------------------------------------------
    public function settlements(Request $request): void
    {
        $start = (string) $request->query('start', date('Y-m-01'));
        $end   = (string) $request->query('end', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = date('Y-m-01');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) $end = date('Y-m-d');

        $shops = Shop::all();
        $report = [];
        foreach ($shops as $s) {
            $sid = (int) $s['id'];
            $agg = Database::fetchOne(
                "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_paise), 0) AS gross
                 FROM orders
                 WHERE shop_id = :sid AND status = 'delivered'
                   AND DATE(delivered_at) BETWEEN :start AND :end",
                [':sid' => $sid, ':start' => $start, ':end' => $end]
            );
            $cnt = (int) ($agg['cnt'] ?? 0);
            $gross = (int) ($agg['gross'] ?? 0);
            $comm = self::computeCommission((string) $s['commission_type'], (int) $s['commission_value'], $cnt, $gross);

            $report[] = [
                'shop'       => $s,
                'orders'     => $cnt,
                'gross'      => $gross,
                'commission' => $comm,
            ];
        }

        $history = Database::fetchAll(
            'SELECT st.*, s.name AS shop_name
             FROM settlements st
             INNER JOIN shops s ON s.id = st.shop_id
             ORDER BY st.settled_at DESC
             LIMIT 50'
        );

        $this->render('admin/settlements', [
            'pageTitle' => 'Settlements — Super Admin',
            'adminTab'  => 'settlements',
            'start'     => $start,
            'end'       => $end,
            'report'    => $report,
            'history'   => $history,
        ]);
    }

    public function settleShop(Request $request): void
    {
        $shopId = (int) $request->input('shop_id', 0);
        $start  = (string) $request->input('period_start', date('Y-m-01'));
        $end    = (string) $request->input('period_end', date('Y-m-d'));
        $ref    = trim((string) $request->input('reference', ''));

        $shop = Shop::find($shopId);
        if ($shop === null) {
            Session::flash('error', 'Shop not found.');
            $this->redirect('/admin/settlements');
        }

        $agg = Database::fetchOne(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(total_paise), 0) AS gross
             FROM orders
             WHERE shop_id = :sid AND status = 'delivered'
               AND DATE(delivered_at) BETWEEN :start AND :end",
            [':sid' => $shopId, ':start' => $start, ':end' => $end]
        );
        $cnt = (int) ($agg['cnt'] ?? 0);
        $gross = (int) ($agg['gross'] ?? 0);
        $comm = self::computeCommission((string) $shop['commission_type'], (int) $shop['commission_value'], $cnt, $gross);

        $id = Database::insert('settlements', [
            'shop_id'          => $shopId,
            'period_start'     => $start,
            'period_end'       => $end,
            'orders_count'     => $cnt,
            'gross_paise'      => $gross,
            'commission_paise' => $comm,
            'status'           => 'settled',
            'reference'        => $ref !== '' ? mb_substr($ref, 0, 120) : null,
            'settled_by'       => (int) Auth::id(),
        ]);

        Security::audit('settlement_recorded', 'settlement', $id, ['shop_id' => $shopId, 'commission_paise' => $comm]);
        Session::flash('success', "Recorded settlement for {$shop['name']} (" . money($comm) . ").");
        $this->redirect('/admin/settlements?start=' . urlencode($start) . '&end=' . urlencode($end));
    }

    public static function computeCommission(string $type, int $value, int $ordersCount, int $grossPaise): int
    {
        return match ($type) {
            'flat', 'hybrid' => $ordersCount * max(0, $value),
            'percent'        => (int) round(($grossPaise * max(0, $value)) / 10000),
            'subscription'   => max(0, $value), // Monthly fixed SaaS fee
            default          => 0,
        };
    }

    // -------------------------------------------------------------------------
    // Global Settings Editor
    // -------------------------------------------------------------------------
    public function settings(Request $request): void
    {
        $rows = Database::fetchAll('SELECT * FROM settings ORDER BY `key` ASC');
        $this->render('admin/settings', [
            'pageTitle' => 'Global Settings — Super Admin',
            'adminTab'  => 'settings',
            'settings'  => $rows,
        ]);
    }

    public function saveSettings(Request $request): void
    {
        $input = $request->input('settings', []);
        if (!is_array($input)) {
            Session::flash('error', 'Invalid settings submission.');
            $this->redirect('/admin/settings');
        }

        foreach ($input as $key => $val) {
            $cleanKey = preg_replace('/[^a-z0-9_]/', '', (string) $key);
            if ($cleanKey === '') {
                continue;
            }
            Database::query(
                'UPDATE settings SET `value` = :val WHERE `key` = :key',
                [':val' => trim((string) $val), ':key' => $cleanKey]
            );
        }

        Security::audit('global_settings_updated', 'settings', null, ['keys' => array_keys($input)]);
        Session::flash('success', 'Global platform settings saved.');
        $this->redirect('/admin/settings');
    }

    // -------------------------------------------------------------------------
    // Audit Logs Viewer
    // -------------------------------------------------------------------------
    public function logs(Request $request): void
    {
        $logs = Database::fetchAll(
            'SELECT l.*, u.email AS actor_email, u.phone AS actor_phone
             FROM audit_logs l
             LEFT JOIN users u ON u.id = l.actor_user_id
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT 150'
        );

        $this->render('admin/logs', [
            'pageTitle' => 'Audit Logs — Super Admin',
            'adminTab'  => 'logs',
            'logs'      => $logs,
        ]);
    }
}
