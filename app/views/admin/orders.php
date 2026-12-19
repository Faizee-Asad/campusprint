<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Platform Orders</h1>
    <p class="text-muted">Recent 150 orders across all print shops.</p>
</section>

<nav class="filter-chips">
    <?php foreach (['all' => 'All', 'placed' => 'Placed', 'accepted' => 'Accepted', 'printing' => 'Printing', 'out_for_delivery' => 'Out', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'rejected' => 'Rejected'] as $k => $lbl): ?>
        <a href="<?= e(url('/admin/orders?status=' . $k)) ?>" class="filter-chip <?= $status === $k ? 'is-active' : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</nav>

<section class="card section-gap">
    <?php if (empty($orders)): ?>
        <p class="text-muted">No orders match this filter.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Student</th>
                        <th>Shop / Hostel</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><strong><?= e($o['order_no']) ?></strong></td>
                            <td><?= e(date('d M, h:i A', strtotime((string) $o['created_at']))) ?></td>
                            <td><?= e($o['customer_name'] ?: 'Student') ?></td>
                            <td><?= e($o['shop_name']) ?><br><small class="text-muted"><?= e($o['hostel_name']) ?></small></td>
                            <td><span class="status-chip <?= e(Order::statusChipClass((string) $o['status'])) ?>"><?= e(Order::statusLabel((string) $o['status'])) ?></span></td>
                            <td><?= e(ucfirst((string) $o['payment_status'])) ?></td>
                            <td class="text-right"><strong><?= money((int) $o['total_paise']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
