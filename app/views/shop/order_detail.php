<?php
require __DIR__ . '/_nav.php';
$st = (string) $order['status'];
$isTerminal = in_array($st, ['delivered', 'rejected', 'cancelled', 'failed_delivery'], true);
?>

<section class="profile-shell">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="queue-badges">
                    <span class="status-chip <?= e(Order::statusChipClass($st)) ?>"><?= e(Order::statusLabel($st)) ?></span>
                    <?php if (!empty($order['confidential'])): ?>
                        <span class="status-chip status-danger">Confidential — Delete after print</span>
                    <?php endif; ?>
                </div>
                <h1 class="mt-2"><?= e($order['order_no']) ?></h1>
                <p class="text-muted">
                    <?= e($order['customer_name'] ?: 'Student') ?>
                    &middot; <strong><?= e($order['hostel_name']) ?></strong> (<?= e($order['room_info']) ?>)
                    &middot; Handover: <?= e($order['handover_point']) ?>
                </p>
            </div>
            <div class="text-right">
                <span class="collect-label"><?= $order['payment_mode'] === 'cod' ? 'Cash to collect' : 'UPI to collect' ?></span>
                <div class="collect-amount"><?= money((int) $order['total_paise']) ?></div>
                <span class="status-chip <?= $order['payment_status'] === 'paid' ? 'status-ok' : 'status-warn' ?>">
                    <?= e(ucfirst((string) $order['payment_status'])) ?>
                </span>
            </div>
        </div>

        <dl class="meta-grid mt-4">
            <div>
                <dt>Delivery Slot</dt>
                <dd><?= e(ucfirst(str_replace('_', ' ', (string) $order['delivery_slot']))) ?></dd>
            </div>
            <div>
                <dt>Hostel Type</dt>
                <dd><?= e(ucfirst((string) $order['hostel_type'])) ?></dd>
            </div>
            <div>
                <dt>Student Call</dt>
                <dd>
                    <?php if (!empty($order['customer_phone'])): ?>
                        <a href="tel:+91<?= e($order['customer_phone']) ?>">Call Student</a>
                        &middot;
                        <a href="https://wa.me/91<?= e($order['customer_phone']) ?>?text=<?= rawurlencode('Hi, update on your print order ' . $order['order_no']) ?>" target="_blank" rel="noopener">WhatsApp</a>
                    <?php else: ?>
                        N/A
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt>ETA</dt>
                <dd><?= !empty($order['eta_minutes']) ? (int) $order['eta_minutes'] . ' min' : 'Not set' ?></dd>
            </div>
        </dl>

        <?php if (!empty($order['notes'])): ?>
            <div class="alert alert-info mt-4">
                <strong>Customer note:</strong> <?= e($order['notes']) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($order['price_confirmed']) && !$isTerminal): ?>
            <hr class="divider">
            <div class="alert alert-warning">
                <strong>Price confirmation required:</strong> Verify DOCX/PPTX page counts below before accepting.
            </div>
            <form method="post" action="<?= e(url('/shop/orders/' . (int) $order['id'] . '/confirm-price')) ?>" class="inline-grid-form mt-2">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="confirm-total">Final Order Total (₹)</label>
                    <input type="number" step="1" min="0" id="confirm-total" name="total_rupees" value="<?= e((string) round(((int) $order['total_paise']) / 100)) ?>" required>
                </div>
                <div class="field field-submit">
                    <button type="submit" class="btn btn-primary">Confirm Final Price</button>
                </div>
            </form>
        <?php endif; ?>

        <hr class="divider">

        <h2>Uploaded Files (<?= count($files) ?>)</h2>
        <ul class="check-list mt-2">
            <?php foreach ($files as $f): ?>
                <li class="check-item">
                    <div>
                        <div class="check-label">
                            <?= e($f['original_name']) ?>
                            <?php if (!empty($f['file_deleted_at'])): ?>
                                <span class="status-chip status-warn">Deleted</span>
                            <?php elseif (!empty($f['needs_page_confirm'])): ?>
                                <span class="status-chip status-warn">Verify pages</span>
                            <?php endif; ?>
                        </div>
                        <div class="check-detail">
                            <?= (int) $f['pages_selected'] ?> page(s) (range: <?= e($f['page_range'] ?: 'all') ?>)
                            &times; <?= (int) $f['copies'] ?> cop(ies)
                            &middot; <?= e(strtoupper((string) $f['color_mode'])) ?>
                            &middot; <?= e(ucfirst((string) $f['side'])) ?>
                            &middot; <?= e($f['paper_size']) ?> / <?= e($f['paper_type']) ?>
                            &middot; <?= (int) $f['pages_per_sheet'] ?>-up <?= e($f['orientation']) ?>
                            <?php if (!empty($f['binding_name'])): ?>&middot; <?= e($f['binding_name']) ?><?php endif; ?>
                            <?php if (!empty($f['lamination'])): ?>&middot; Lamination<?php endif; ?>
                        </div>
                    </div>
                    <div class="actions-cell">
                        <strong><?= money((int) $f['line_price_paise']) ?></strong>
                        <?php if (empty($f['file_deleted_at'])): ?>
                            <?php $viewerId = (int) (auth_user()['id'] ?? 0); ?>
                            <?php if (in_array($f['mime'], ['application/pdf', 'image/jpeg', 'image/png'], true)): ?>
                                <a href="<?= e(SignedUrlService::urlFor((int) $f['id'], $viewerId, true)) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Preview</a>
                            <?php endif; ?>
                            <a href="<?= e(SignedUrlService::urlFor((int) $f['id'], $viewerId, false)) ?>" class="btn btn-sm btn-primary">Download</a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <hr class="divider">

        <h2>Actions</h2>
        <div class="stack-form mt-2">
            <?php if (in_array($st, ['placed', 'change_requested'], true)): ?>
                <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $order['id'] . '/accept')) ?>" class="inline-grid-form">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="eta-min">Estimated Delivery (minutes)</label>
                        <input type="number" id="eta-min" name="eta_minutes" min="10" max="720" value="30" required>
                    </div>
                    <div class="field field-submit">
                        <button type="submit" class="btn btn-primary">Accept Order</button>
                    </div>
                </form>

                <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $order['id'] . '/reject')) ?>" class="inline-grid-form" data-confirm="Reject this order?">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="rej-reason">Reject Reason</label>
                        <input type="text" id="rej-reason" name="reason" placeholder="e.g. Shop closing early / printer maintenance" required>
                    </div>
                    <div class="field field-submit">
                        <button type="submit" class="btn btn-danger-outline">Reject</button>
                    </div>
                </form>
            <?php endif; ?>

            <?php if (in_array($st, ['placed', 'accepted', 'change_requested'], true)): ?>
                <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $order['id'] . '/request-change')) ?>" class="inline-grid-form">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="chg-note">Request Change from Student</label>
                        <input type="text" id="chg-note" name="note" placeholder="e.g. File is unreadable, please re-upload PDF" required>
                    </div>
                    <div class="field field-submit">
                        <button type="submit" class="btn btn-outline">Request Change</button>
                    </div>
                </form>
            <?php endif; ?>

            <div class="form-actions">
                <?php if ($st === 'accepted'): ?>
                    <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $order['id'] . '/status')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="printing">
                        <button type="submit" class="btn btn-primary">Start Printing</button>
                    </form>
                <?php endif; ?>
                <?php if (in_array($st, ['accepted', 'printing'], true)): ?>
                    <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $order['id'] . '/status')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="ready">
                        <button type="submit" class="btn btn-primary">Mark Ready</button>
                    </form>
                <?php endif; ?>
                <?php if (in_array($st, ['printing', 'ready'], true)): ?>
                    <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $order['id'] . '/status')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="out_for_delivery">
                        <button type="submit" class="btn btn-primary">Out for Delivery</button>
                    </form>
                <?php endif; ?>
                <?php if (in_array($st, ['ready', 'out_for_delivery', 'failed_delivery'], true)): ?>
                    <div class="card otp-verify-box" style="width:100%;">
                        <h3>Complete Handover (Customer OTP Required)</h3>
                        <p class="text-muted">Ask the student for the 4-digit delivery OTP shown in her app before marking delivered.</p>
                        <form method="post" action="<?= e(url('/api/shop/orders/' . (int) $order['id'] . '/deliver')) ?>" class="stack-form mt-2">
                            <?= csrf_field() ?>
                            <div class="form-grid-3">
                                <div class="field">
                                    <label for="del-otp">4-Digit Delivery OTP</label>
                                    <input type="text" id="del-otp" name="delivery_otp" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" class="otp-input" required>
                                </div>
                                <div class="field">
                                    <label for="del-pay-mode">Payment Mode</label>
                                    <select id="del-pay-mode" name="payment_mode">
                                        <option value="cod" <?= $order['payment_mode'] === 'cod' ? 'selected' : '' ?>>Cash on delivery</option>
                                        <option value="upi_on_delivery" <?= $order['payment_mode'] === 'upi_on_delivery' ? 'selected' : '' ?>>UPI on delivery</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="del-pay-ref">UPI Ref / Note (optional)</label>
                                    <input type="text" id="del-pay-ref" name="payment_reference" placeholder="UTR / last 4 digits">
                                </div>
                            </div>

                            <?php if ($order['payment_status'] !== 'paid'): ?>
                                <label class="checkbox-row">
                                    <input type="checkbox" name="mark_paid" value="1" checked>
                                    <span>Payment collected (<strong><?= money((int) $order['total_paise']) ?></strong>) — record in ledger</span>
                                </label>
                            <?php endif; ?>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">Verify OTP &amp; Mark Delivered</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($order['payment_status'] !== 'paid' && !in_array($st, ['cancelled', 'rejected'], true)): ?>
                    <form method="post" action="<?= e(url('/api/payments/mark-paid')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="mode" value="<?= e($order['payment_mode']) ?>">
                        <input type="hidden" name="status" value="paid">
                        <input type="hidden" name="redirect_to" value="/shop/orders/<?= (int) $order['id'] ?>">
                        <button type="submit" class="btn btn-outline">Mark Paid (<?= money((int) $order['total_paise']) ?>)</button>
                    </form>
                <?php endif; ?>

                <?php if (!empty($hasLiveFiles)): ?>
                    <form method="post" action="<?= e(url('/shop/orders/' . (int) $order['id'] . '/delete-files')) ?>" class="inline-form" data-confirm="Permanently delete customer files from server now?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger-outline">Delete Files Now</button>
                    </form>
                <?php endif; ?>

                <a href="<?= e(url('/shop/orders')) ?>" class="btn btn-outline">&larr; Back to Queue</a>
            </div>
        </div>

        <hr class="divider">

        <h2>Status History</h2>
        <ul class="check-list mt-2">
            <?php foreach ($history as $h): ?>
                <li class="check-item">
                    <div>
                        <div class="check-label"><?= e(Order::statusLabel((string) $h['status'])) ?></div>
                        <div class="check-detail"><?= e($h['note'] ?: '') ?></div>
                    </div>
                    <small class="text-muted"><?= e(date('d M, h:i A', strtotime((string) $h['created_at']))) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
