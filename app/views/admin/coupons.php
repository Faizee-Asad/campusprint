<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Coupons &amp; Offers</h1>
    <p class="text-muted">Create flat ₹ or percentage promo codes.</p>
</section>

<section class="card">
    <form method="post" action="<?= e(url('/admin/coupons')) ?>" class="stack-form">
        <?= csrf_field() ?>
        <div class="form-grid-3">
            <div class="field">
                <label>Coupon Code</label>
                <input type="text" name="code" placeholder="WELCOME10" required style="text-transform:uppercase;">
            </div>
            <div class="field">
                <label>Type</label>
                <select name="type">
                    <option value="flat">Flat ₹ off</option>
                    <option value="percent">Percent (%) off</option>
                </select>
            </div>
            <div class="field">
                <label>Value (₹ or %)</label>
                <input type="number" step="0.50" min="0.5" name="value" placeholder="10" required>
            </div>
        </div>
        <div class="form-grid-3">
            <div class="field">
                <label>Min Order (₹)</label>
                <input type="number" step="1" min="0" name="min_order_rupees" value="0">
            </div>
            <div class="field">
                <label>Max Discount (₹, optional)</label>
                <input type="number" step="1" min="0" name="max_disc_rupees" placeholder="No cap">
            </div>
            <div class="field">
                <label>Expiry Date (optional)</label>
                <input type="date" name="expires_at">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create Coupon</button>
        </div>
    </form>
</section>

<section class="card section-gap">
    <div class="card-header"><h2>All Coupons (<?= count($coupons) ?>)</h2></div>
    <?php if (empty($coupons)): ?>
        <p class="text-muted">No coupons created yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Discount</th>
                        <th>Min Order</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $cp): ?>
                        <tr>
                            <td><code><?= e($cp['code']) ?></code></td>
                            <td>
                                <?= $cp['type'] === 'percent' ? e(number_format(((int) $cp['value']) / 100, 1)) . '%' : money((int) $cp['value']) ?>
                            </td>
                            <td><?= money((int) $cp['min_order_paise']) ?></td>
                            <td><?= (int) $cp['used_count'] ?><?= $cp['usage_limit'] ? ' / ' . (int) $cp['usage_limit'] : '' ?></td>
                            <td><span class="status-chip <?= $cp['is_active'] ? 'status-ok' : 'status-warn' ?>"><?= $cp['is_active'] ? 'Active' : 'Off' ?></span></td>
                            <td class="actions-cell">
                                <form method="post" action="<?= e(url('/admin/coupons/' . (int) $cp['id'] . '/toggle')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline"><?= $cp['is_active'] ? 'Disable' : 'Enable' ?></button>
                                </form>
                                <form method="post" action="<?= e(url('/admin/coupons/' . (int) $cp['id'] . '/delete')) ?>" class="inline-form" data-confirm="Delete this coupon?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-danger-outline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
