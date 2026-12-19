<section class="page-head">
    <div class="card-header">
        <div>
            <h1>My Orders</h1>
            <p class="text-muted">Track live print status, view your delivery OTP, or reorder in one tap.</p>
        </div>
        <a href="<?= e(url('/new-order')) ?>" class="btn btn-primary">+ New Order</a>
    </div>
</section>

<?php if (empty($orders)): ?>
    <section class="card error-card">
        <h2>No orders yet</h2>
        <p class="text-muted">Upload your PDFs, images, or notes and get prints delivered safely to your hostel gate.</p>
        <div class="error-actions">
            <a href="<?= e(url('/new-order')) ?>" class="btn btn-primary">Place Your First Order</a>
        </div>
    </section>
<?php else: ?>
    <div class="orders-card-list">
        <?php foreach ($orders as $ord): ?>
            <article class="card order-summary-card">
                <div class="order-summary-top">
                    <div>
                        <a href="<?= e(url('/orders/' . $ord['order_no'])) ?>" class="order-no-link">
                            <?= e($ord['order_no']) ?>
                        </a>
                        <div class="text-muted">
                            <?= e($ord['shop_name']) ?> &middot; <?= e($ord['hostel_name']) ?>
                            &middot; <?= (int) $ord['file_count'] ?> file(s)
                        </div>
                        <small class="text-muted"><?= e(date('d M Y, h:i A', strtotime((string) $ord['created_at']))) ?></small>
                    </div>

                    <div class="order-summary-right">
                        <span class="status-chip <?= e(Order::statusChipClass((string) $ord['status'])) ?>">
                            <?= e(Order::statusLabel((string) $ord['status'])) ?>
                        </span>
                        <strong class="order-total-amt"><?= money((int) $ord['total_paise']) ?></strong>
                    </div>
                </div>

                <div class="order-summary-actions">
                    <a href="<?= e(url('/orders/' . $ord['order_no'])) ?>" class="btn btn-sm btn-primary">Track / Details</a>
                    <a href="<?= e(url('/reorder/' . (int) $ord['id'])) ?>" class="btn btn-sm btn-outline">Reorder</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
