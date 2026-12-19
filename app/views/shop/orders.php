<?php require __DIR__ . '/_nav.php'; ?>

<section
    id="shop-queue-app"
    data-poll-url="<?= e(url('/api/shop/orders/poll')) ?>"
    data-since-id="<?= (int) $maxId ?>"
>
    <div class="page-head queue-head">
        <div>
            <h1>Live Order Queue</h1>
            <p class="text-muted">Auto-checks every 10s for new orders with sound &amp; browser notification.</p>
        </div>
        <button type="button" class="btn btn-sm btn-outline" id="btn-enable-alerts">
            Enable Sound Alerts
        </button>
    </div>

    <div id="new-order-banner" class="alert alert-success" hidden>
        <span id="new-order-banner-text">New order arrived!</span>
        <a href="<?= e(url('/shop/orders?filter=active')) ?>" class="btn btn-sm btn-primary">Refresh Queue</a>
    </div>

    <section class="stats-grid">
        <div class="card stat-card">
            <span class="stat-label">New</span>
            <strong class="stat-value" id="q-stat-new"><?= (int) $stats['pending_new'] ?></strong>
        </div>
        <div class="card stat-card">
            <span class="stat-label">In Progress</span>
            <strong class="stat-value" id="q-stat-prog"><?= (int) $stats['in_progress'] ?></strong>
        </div>
        <div class="card stat-card">
            <span class="stat-label">Pending Cash/UPI</span>
            <strong class="stat-value" id="q-stat-pending"><?= money((int) $stats['pending_cash_paise']) ?></strong>
        </div>
        <div class="card stat-card">
            <span class="stat-label">Delivered Today</span>
            <strong class="stat-value" id="q-stat-earned"><?= money((int) $stats['earnings_today_paise']) ?></strong>
        </div>
    </section>

    <nav class="filter-chips section-gap" aria-label="Filter orders">
        <?php
            $filters = [
                'active'           => 'Active',
                'placed'           => 'New',
                'accepted'         => 'Accepted',
                'printing'         => 'Printing',
                'ready'            => 'Ready',
                'out_for_delivery' => 'Out for delivery',
                'delivered'        => 'Delivered',
                'all'              => 'All',
            ];
        ?>
        <?php foreach ($filters as $k => $lbl): ?>
            <a
                href="<?= e(url('/shop/orders?filter=' . $k)) ?>"
                class="filter-chip <?= $filter === $k ? 'is-active' : '' ?>"
            >
                <?= e($lbl) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if (empty($orders)): ?>
        <section class="card section-gap error-card">
            <h2>Queue is clear</h2>
            <p class="text-muted">No orders match this filter right now. New orders will chime automatically.</p>
        </section>
    <?php else: ?>
        <div class="orders-card-list section-gap">
            <?php foreach ($orders as $ord): ?>
                <?php $st = (string) $ord['status']; ?>
                <article class="card order-summary-card queue-card <?= $st === 'placed' ? 'is-new' : '' ?>">
                    <div class="order-summary-top">
                        <div>
                            <div class="queue-badges">
                                <span class="status-chip <?= e(Order::statusChipClass($st)) ?>">
                                    <?= e(Order::statusLabel($st)) ?>
                                </span>
                                <?php if (!empty($ord['confidential'])): ?>
                                    <span class="status-chip status-danger">Confidential</span>
                                <?php endif; ?>
                                <?php if (empty($ord['price_confirmed'])): ?>
                                    <span class="status-chip status-warn">Confirm Price</span>
                                <?php endif; ?>
                            </div>
                            <a href="<?= e(url('/shop/orders/' . (int) $ord['id'])) ?>" class="order-no-link">
                                <?= e($ord['order_no']) ?>
                            </a>
                            <div class="text-muted">
                                <strong><?= e($ord['hostel_name']) ?></strong>
                                (<?= e(ucfirst((string) $ord['hostel_type'])) ?>)
                                &middot; <?= e($ord['room_info'] ?: 'Room N/A') ?>
                            </div>
                            <small class="text-muted">
                                <?= e($ord['customer_name'] ?: 'Student') ?>
                                &middot; <?= (int) $ord['file_count'] ?> file(s), <?= (int) $ord['total_pages'] ?> page(s)
                                &middot; Slot: <?= e(ucfirst(str_replace('_', ' ', (string) $ord['delivery_slot']))) ?>
                            </small>
                        </div>

                        <div class="order-summary-right">
                            <span class="collect-label"><?= $ord['payment_mode'] === 'cod' ? 'Cash to collect' : 'UPI to collect' ?></span>
                            <strong class="collect-amount"><?= money((int) $ord['total_paise']) ?></strong>
                            <span class="status-chip <?= $ord['payment_status'] === 'paid' ? 'status-ok' : 'status-warn' ?>">
                                <?= e(ucfirst((string) $ord['payment_status'])) ?>
                            </span>
                        </div>
                    </div>

                    <div class="order-summary-actions">
                        <a href="<?= e(url('/shop/orders/' . (int) $ord['id'])) ?>" class="btn btn-sm btn-outline">Open Details</a>

                        <?php if ($st === 'placed'): ?>
                            <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $ord['id'] . '/accept')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="eta_minutes" value="30">
                                <button type="submit" class="btn btn-sm btn-primary">Accept (30m)</button>
                            </form>
                        <?php elseif ($st === 'accepted'): ?>
                            <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $ord['id'] . '/status')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="printing">
                                <button type="submit" class="btn btn-sm btn-primary">Start Printing</button>
                            </form>
                        <?php elseif ($st === 'printing'): ?>
                            <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $ord['id'] . '/status')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="ready">
                                <button type="submit" class="btn btn-sm btn-primary">Mark Ready</button>
                            </form>
                        <?php elseif ($st === 'ready'): ?>
                            <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $ord['id'] . '/status')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="out_for_delivery">
                                <button type="submit" class="btn btn-sm btn-primary">Out for Delivery</button>
                            </form>
                        <?php elseif ($st === 'out_for_delivery'): ?>
                            <a href="<?= e(url('/shop/orders/' . (int) $ord['id'])) ?>" class="btn btn-sm btn-primary">Enter OTP to Deliver</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script src="<?= e(asset('js/shop-queue.js')) ?>?v=<?= e(config('app.version')) ?>" defer></script>
