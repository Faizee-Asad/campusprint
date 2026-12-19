<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Cash &amp; UPI Ledger</h1>
    <p class="text-muted">Track collected cash, UPI payments, and pending dues for your shop.</p>
</section>

<section class="stats-grid">
    <div class="card stat-card">
        <span class="stat-label">Collected Today</span>
        <strong class="stat-value"><?= money((int) $summary['today_collected_paise']) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">Cash Total (COD)</span>
        <strong class="stat-value"><?= money((int) $summary['cash_total_paise']) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">UPI Total</span>
        <strong class="stat-value"><?= money((int) $summary['upi_total_paise']) ?></strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">Pending to Collect</span>
        <strong class="stat-value" style="color: var(--color-accent);"><?= money((int) $summary['pending_paise']) ?></strong>
    </div>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Pending Payments (<?= count($unpaid) ?>)</h2>
    </div>

    <?php if (empty($unpaid)): ?>
        <p class="text-muted">All active/delivered orders are settled!</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Student / Hostel</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th class="text-right">Mark Paid</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($unpaid as $o): ?>
                        <tr>
                            <td><a href="<?= e(url('/shop/orders/' . (int) $o['id'])) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
                            <td><?= e($o['customer_name'] ?: 'Student') ?> &middot; <small class="text-muted"><?= e($o['hostel_name']) ?></small></td>
                            <td><span class="status-chip <?= e(Order::statusChipClass((string) $o['status'])) ?>"><?= e(Order::statusLabel((string) $o['status'])) ?></span></td>
                            <td><strong><?= money((int) $o['total_paise']) ?></strong></td>
                            <td class="actions-cell">
                                <form method="post" action="<?= e(url('/api/payments/mark-paid')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                                    <input type="hidden" name="mode" value="cod">
                                    <input type="hidden" name="status" value="paid">
                                    <button type="submit" class="btn btn-sm btn-outline">Cash Paid</button>
                                </form>
                                <form method="post" action="<?= e(url('/api/payments/mark-paid')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                                    <input type="hidden" name="mode" value="upi_on_delivery">
                                    <input type="hidden" name="status" value="paid">
                                    <button type="submit" class="btn btn-sm btn-primary">UPI Paid</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Recent Collection History (<?= count($payments) ?>)</h2>
    </div>

    <?php if (empty($payments)): ?>
        <p class="text-muted">No payments recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Order</th>
                        <th>Hostel</th>
                        <th>Mode</th>
                        <th>Reference</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= e($p['collected_at'] ? date('d M, h:i A', strtotime((string) $p['collected_at'])) : '—') ?></td>
                            <td><a href="<?= e(url('/shop/orders/' . (int) $p['order_id'])) ?>"><?= e($p['order_no']) ?></a></td>
                            <td><?= e($p['hostel_name']) ?></td>
                            <td><span class="chip chip-teal"><?= e($p['mode'] === 'cod' ? 'Cash' : 'UPI') ?></span></td>
                            <td><?= e($p['reference'] ?: '—') ?></td>
                            <td class="text-right"><strong><?= money((int) $p['amount_paise']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
