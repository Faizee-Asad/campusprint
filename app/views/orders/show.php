<?php
$status = (string) $order['status'];
$isException = in_array($status, ['rejected', 'cancelled', 'failed_delivery'], true);
$isTerminal = in_array($status, ['delivered', 'rejected', 'cancelled', 'failed_delivery'], true);

$flow = [
    'placed'           => 'Placed',
    'accepted'         => 'Accepted',
    'printing'         => 'Printing',
    'ready'            => 'Ready',
    'out_for_delivery' => 'Out for delivery',
    'delivered'        => 'Delivered',
];
$flowKeys = array_keys($flow);
$currentStepIdx = array_search($status, $flowKeys, true);

// Map timestamps from order_status_history
$stepTimes = [];
$stepNotes = [];
foreach ($history as $h) {
    $st = (string) $h['status'];
    $stepTimes[$st] = date('d M, h:i A', strtotime((string) $h['created_at']));
    if (!empty($h['note'])) {
        $stepNotes[$st] = (string) $h['note'];
    }
}
?>
<section
    class="profile-shell"
    id="order-detail-app"
    data-order-id="<?= (int) $order['id'] ?>"
    data-status="<?= e($status) ?>"
    data-poll-url="<?= e(url('/api/orders/' . (int) $order['id'] . '/status')) ?>"
    data-terminal="<?= $isTerminal ? '1' : '0' ?>"
>
    <div class="card">
        <div class="card-header">
            <div>
                <span class="status-chip <?= e(Order::statusChipClass($status)) ?>" id="live-status-chip">
                    <?= e(Order::statusLabel($status)) ?>
                </span>
                <h1 class="mt-2"><?= e($order['order_no']) ?></h1>
                <p class="text-muted">
                    Shop: <strong><?= e($order['shop_name']) ?></strong>
                    &middot; Hostel: <strong><?= e($order['hostel_name']) ?></strong>
                </p>
            </div>
            <div class="text-right">
                <small class="text-muted">Total Payable</small>
                <div class="stat-value"><?= money((int) $order['total_paise']) ?></div>
                <span class="status-chip <?= $order['payment_status'] === 'paid' ? 'status-ok' : 'status-warn' ?>">
                    <?= e(ucfirst(str_replace('_', ' ', (string) $order['payment_status']))) ?>
                </span>
            </div>
        </div>

        <?php if ($status === 'change_requested'): ?>
            <div class="alert alert-warning mt-4">
                <strong>Shop requested a change:</strong>
                <?= e($order['change_note'] ?: 'Please check with the shop regarding your uploaded file.') ?>
            </div>
        <?php elseif ($status === 'rejected'): ?>
            <div class="alert alert-error mt-4">
                <strong>Order rejected:</strong> <?= e($order['reject_reason'] ?: 'Shop could not accept this order.') ?>
            </div>
        <?php elseif ($status === 'cancelled'): ?>
            <div class="alert alert-error mt-4">This order was cancelled.</div>
        <?php elseif ($status === 'failed_delivery'): ?>
            <div class="alert alert-error mt-4">Delivery could not be completed. Please contact the shop.</div>
        <?php endif; ?>

        <?php if (empty($order['price_confirmed']) && !$isTerminal): ?>
            <div class="alert alert-warning mt-4">
                One or more files need manual page count verification. The shop owner will confirm the final price before printing.
            </div>
        <?php endif; ?>

        <?php if ($deliveryOtp !== null && !$isTerminal): ?>
            <div class="otp-handover-card mt-4">
                <div>
                    <strong>4-Digit Delivery OTP</strong>
                    <p class="text-muted">Share this code with the delivery person at <strong><?= e($order['handover_point']) ?></strong>.</p>
                </div>
                <div class="otp-handover-code"><?= e($deliveryOtp) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($order['payment_mode'] === 'upi_on_delivery' && !$isTerminal && (!empty($order['shop_upi_id']) || !empty($order['shop_upi_qr']))): ?>
            <div class="upi-box mt-4">
                <?php if (!empty($order['shop_upi_qr'])): ?>
                    <img src="<?= e(url($order['shop_upi_qr'])) ?>" alt="Shop UPI QR" class="qr-preview-img">
                <?php endif; ?>
                <div>
                    <strong>Pay via UPI at Delivery</strong>
                    <?php if (!empty($order['shop_upi_id'])): ?>
                        <div class="text-muted">UPI ID: <code><?= e($order['shop_upi_id']) ?></code></div>
                    <?php endif; ?>
                    <small class="text-muted">Pay only after checking your printed pages at the gate.</small>
                </div>
            </div>
        <?php endif; ?>

        <hr class="divider">

        <h2>Order Tracking</h2>
        <ol class="timeline mt-2" aria-label="Order status timeline">
            <?php foreach ($flow as $key => $label): ?>
                <?php
                    $idx = array_search($key, $flowKeys, true);
                    $done = ($currentStepIdx !== false && $idx <= $currentStepIdx) || isset($stepTimes[$key]);
                    $isCurrent = ($status === $key);
                ?>
                <li class="timeline-step <?= $done ? 'is-done' : '' ?> <?= $isCurrent ? 'is-current' : '' ?>">
                    <span class="timeline-dot" aria-hidden="true"></span>
                    <div class="timeline-content">
                        <div class="timeline-title">
                            <strong><?= e($label) ?></strong>
                            <?php if (!empty($stepTimes[$key])): ?>
                                <small class="text-muted"><?= e($stepTimes[$key]) ?></small>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($stepNotes[$key])): ?>
                            <div class="timeline-note"><?= e($stepNotes[$key]) ?></div>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <dl class="meta-grid mt-4">
            <div>
                <dt>Room / Block</dt>
                <dd><?= e($order['room_info']) ?></dd>
            </div>
            <div>
                <dt>Delivery Slot</dt>
                <dd><?= e(ucfirst(str_replace('_', ' ', (string) $order['delivery_slot']))) ?></dd>
            </div>
            <div>
                <dt>Payment Mode</dt>
                <dd><?= e($order['payment_mode'] === 'cod' ? 'Cash on delivery' : 'UPI on delivery') ?></dd>
            </div>
            <div>
                <dt>Privacy</dt>
                <dd><?= !empty($order['confidential']) ? 'Confidential (immediate delete)' : 'Auto-delete after 48 hrs' ?></dd>
            </div>
        </dl>

        <?php if (!empty($order['notes'])): ?>
            <p class="mt-4"><strong>Note:</strong> <?= e($order['notes']) ?></p>
        <?php endif; ?>

        <hr class="divider">

        <h2>Files (<?= count($files) ?>)</h2>
        <ul class="check-list mt-2">
            <?php foreach ($files as $f): ?>
                <li class="check-item">
                    <div>
                        <div class="check-label">
                            <?= e($f['original_name']) ?>
                            <?php if (!empty($f['file_deleted_at'])): ?>
                                <span class="status-chip status-warn">Deleted for privacy</span>
                            <?php endif; ?>
                        </div>
                        <div class="check-detail">
                            <?= (int) $f['pages_selected'] ?> page(s) &times; <?= (int) $f['copies'] ?> cop(ies)
                            &middot; <?= e(strtoupper((string) $f['color_mode'])) ?>
                            &middot; <?= e(ucfirst((string) $f['side'])) ?>
                            &middot; <?= e($f['paper_size']) ?>
                            <?php if (!empty($f['binding_name'])): ?>
                                &middot; <?= e($f['binding_name']) ?>
                            <?php endif; ?>
                            <?php if (!empty($f['lamination'])): ?>
                                &middot; Lamination
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="actions-cell">
                        <strong><?= money((int) $f['line_price_paise']) ?></strong>
                        <?php if (empty($f['file_deleted_at'])): ?>
                            <a href="<?= e(SignedUrlService::urlFor((int) $f['id'], (int) (auth_user()['id'] ?? 0), false)) ?>" class="btn btn-sm btn-outline">Download</a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <dl class="summary-lines mt-4">
            <div><dt>Printing &amp; Add-ons</dt><dd><?= money((int) $order['subtotal_paise']) ?></dd></div>
            <div><dt>Delivery Fee</dt><dd><?= money((int) $order['delivery_fee_paise']) ?></dd></div>
            <?php if ((int) $order['express_fee_paise'] > 0): ?>
                <div><dt>Express Fee</dt><dd><?= money((int) $order['express_fee_paise']) ?></dd></div>
            <?php endif; ?>
            <?php if ((int) $order['platform_fee_paise'] > 0): ?>
                <div><dt>Platform Fee</dt><dd><?= money((int) $order['platform_fee_paise']) ?></dd></div>
            <?php endif; ?>
            <?php if ((int) $order['discount_paise'] > 0): ?>
                <div><dt>Discount</dt><dd>-<?= money((int) $order['discount_paise']) ?></dd></div>
            <?php endif; ?>
            <div class="summary-total"><dt>Total</dt><dd><?= money((int) $order['total_paise']) ?></dd></div>
        </dl>

        <?php if ($status === 'delivered'): ?>
            <hr class="divider">
            <h2>Rate Your Order</h2>
            <?php if (!empty($review)): ?>
                <div class="alert alert-success mt-2">
                    <span>
                        <strong>Your rating: <?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', max(0, 5 - (int) $review['rating'])) ?></strong>
                        <?php if (!empty($review['comment'])): ?> — <?= e($review['comment']) ?><?php endif; ?>
                    </span>
                </div>
            <?php else: ?>
                <form method="post" action="<?= e(url('/orders/' . $order['order_no'] . '/review')) ?>" class="stack-form mt-2">
                    <?= csrf_field() ?>
                    <div class="form-grid-2">
                        <div class="field">
                            <label for="rev-rating">Rating (1–5)</label>
                            <select id="rev-rating" name="rating" required>
                                <option value="5">5 ★ — Excellent</option>
                                <option value="4">4 ★ — Good</option>
                                <option value="3">3 ★ — Okay</option>
                                <option value="2">2 ★ — Poor</option>
                                <option value="1">1 ★ — Bad</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="rev-comment">Comment (optional)</label>
                            <input type="text" id="rev-comment" name="comment" maxlength="500" placeholder="Quick delivery, crisp print...">
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-sm btn-primary">Submit Review</button>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <hr class="divider">

        <h2>Need Help? Report an Issue</h2>
        <?php if (!empty($complaints)): ?>
            <ul class="check-list mt-2">
                <?php foreach ($complaints as $cp): ?>
                    <li class="check-item">
                        <div>
                            <div class="check-label"><?= e(ucfirst(str_replace('_', ' ', (string) $cp['type']))) ?></div>
                            <div class="check-detail"><?= e($cp['description']) ?><?php if (!empty($cp['resolution'])): ?> &middot; <strong>Resolution:</strong> <?= e($cp['resolution']) ?><?php endif; ?></div>
                        </div>
                        <span class="status-chip status-info"><?= e(ucfirst(str_replace('_', ' ', (string) $cp['status']))) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/orders/' . $order['order_no'] . '/complaint')) ?>" class="stack-form mt-2">
            <?= csrf_field() ?>
            <div class="form-grid-2">
                <div class="field">
                    <label for="cmp-type">Issue Type</label>
                    <select id="cmp-type" name="type" required>
                        <option value="wrong_print">Wrong print / missing pages</option>
                        <option value="late">Late delivery</option>
                        <option value="quality">Print quality issue</option>
                        <option value="payment">Payment / billing issue</option>
                        <option value="safety">Safety / handover concern</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="field">
                    <label for="cmp-desc">Describe the issue</label>
                    <input type="text" id="cmp-desc" name="description" minlength="8" maxlength="2000" placeholder="Briefly explain what went wrong" required>
                </div>
            </div>
            <div>
                <button type="submit" class="btn btn-sm btn-outline">Report Issue</button>
            </div>
        </form>

        <div class="form-actions mt-4">
            <a href="<?= e(url('/orders')) ?>" class="btn btn-outline">&larr; All Orders</a>
            <a href="<?= e(url('/reorder/' . (int) $order['id'])) ?>" class="btn btn-primary">Reorder</a>

            <?php if ($status === 'placed'): ?>
                <form method="post" action="<?= e(url('/api/orders/' . (int) $order['id'] . '/cancel')) ?>" class="inline-form" data-confirm="Cancel this order for free?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger-outline">Cancel Order (Free)</button>
                </form>
            <?php endif; ?>

            <?php if ($isTerminal && !empty($hasLiveFiles)): ?>
                <form method="post" action="<?= e(url('/orders/' . $order['order_no'] . '/delete-files')) ?>" class="inline-form" data-confirm="Permanently delete uploaded documents for this order? This cannot be undone.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger-outline">Delete My Files Now</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
(function () {
    var root = document.getElementById('order-detail-app');
    if (!root || root.getAttribute('data-terminal') === '1') return;
    var lastStatus = root.getAttribute('data-status');
    var pollUrl = root.getAttribute('data-poll-url');

    setInterval(function () {
        fetch(pollUrl, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (d && d.ok && d.status !== lastStatus) {
                    window.location.reload();
                }
            })
            .catch(function () {});
    }, 15000);
})();
</script>
