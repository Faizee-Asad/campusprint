<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Super Admin Dashboard</h1>
    <p class="text-muted">Live platform GMV, active shops, customers, open complaints, and recent orders.</p>
</section>

<section class="stats-grid">
    <div class="card stat-card">
        <span class="stat-label">Delivered GMV</span>
        <strong class="stat-value"><?= money((int) $stats['gmv_paise']) ?></strong>
    </div>
    <a href="<?= e(url('/admin/orders')) ?>" class="card stat-card">
        <span class="stat-label">Total Orders</span>
        <strong class="stat-value"><?= (int) $stats['total_orders'] ?></strong>
    </a>
    <a href="<?= e(url('/admin/orders?status=cancelled')) ?>" class="card stat-card">
        <span class="stat-label">Cancelled / Rejected</span>
        <strong class="stat-value"><?= (int) $stats['cancelled_orders'] ?></strong>
    </a>
    <a href="<?= e(url('/admin/shops')) ?>" class="card stat-card">
        <span class="stat-label">Active Shops</span>
        <strong class="stat-value"><?= (int) $stats['active_shops'] ?> / <?= (int) $stats['shops'] ?></strong>
    </a>
    <a href="<?= e(url('/admin/users?role=customer')) ?>" class="card stat-card">
        <span class="stat-label">Students</span>
        <strong class="stat-value"><?= (int) $stats['customers'] ?></strong>
    </a>
    <a href="<?= e(url('/admin/complaints?status=open')) ?>" class="card stat-card">
        <span class="stat-label">Open Complaints</span>
        <strong class="stat-value" style="<?= (int) $stats['open_complaints'] > 0 ? 'color: var(--color-danger);' : '' ?>"><?= (int) $stats['open_complaints'] ?></strong>
    </a>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Recent Orders</h2>
        <a href="<?= e(url('/admin/orders')) ?>" class="text-muted">View all &rarr;</a>
    </div>

    <?php if (empty($recentOrders)): ?>
        <p class="text-muted">No orders placed yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Shop</th>
                        <th>Hostel</th>
                        <th>Status</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><strong><?= e($o['order_no']) ?></strong></td>
                            <td><?= e($o['shop_name']) ?></td>
                            <td><?= e($o['hostel_name']) ?></td>
                            <td><span class="status-chip <?= e(Order::statusChipClass((string) $o['status'])) ?>"><?= e(Order::statusLabel((string) $o['status'])) ?></span></td>
                            <td class="text-right"><strong><?= money((int) $o['total_paise']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
