<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Partner Print Shops</h1>
    <p class="text-muted">Onboard shops, assign owners, and configure commission/subscription billing per shop.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2><?= $editing ? 'Edit Shop' : 'Add Print Shop' ?></h2>
        <?php if ($editing): ?>
            <a href="<?= e(url('/admin/shops')) ?>" class="text-muted">Cancel edit</a>
        <?php endif; ?>
    </div>

    <?php
        $commType = (string) ($editing['commission_type'] ?? old('commission_type', 'flat'));
        $commDisplay = isset($editing['commission_value'])
            ? number_format(((int) $editing['commission_value']) / 100, 2, '.', '')
            : (string) old('commission_value', '3.00');
        $minOrderDisplay = isset($editing['min_order_paise'])
            ? number_format(((int) $editing['min_order_paise']) / 100, 2, '.', '')
            : (string) old('min_order_rupees', '10.00');
        $opensAt  = isset($editing['opens_at']) ? substr((string) $editing['opens_at'], 0, 5) : (string) old('opens_at', '09:00');
        $closesAt = isset($editing['closes_at']) ? substr((string) $editing['closes_at'], 0, 5) : (string) old('closes_at', '21:00');
    ?>

    <form
        method="post"
        action="<?= e(url($editing ? '/admin/shops/' . $editing['id'] . '/update' : '/admin/shops')) ?>"
        class="stack-form"
    >
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <div class="field">
                <label for="s-name">Shop Name</label>
                <input type="text" id="s-name" name="name" value="<?= e($editing['name'] ?? old('name')) ?>" placeholder="e.g. QuickPrint Campus Hub" required>
            </div>

            <div class="field">
                <label for="s-phone">Shop Phone (10-digit)</label>
                <input type="tel" id="s-phone" name="phone" value="<?= e($editing['phone'] ?? old('phone')) ?>" placeholder="9876543210" maxlength="10" required>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="s-address">Shop Address</label>
                <input type="text" id="s-address" name="address" value="<?= e($editing['address'] ?? old('address')) ?>" placeholder="Shop 4, College Market">
            </div>

            <div class="field">
                <label for="s-upi">UPI ID (optional)</label>
                <input type="text" id="s-upi" name="upi_id" value="<?= e($editing['upi_id'] ?? old('upi_id')) ?>" placeholder="shopname@upi">
            </div>
        </div>

        <div class="form-grid-3">
            <div class="field">
                <label for="s-opens">Opens At</label>
                <input type="time" id="s-opens" name="opens_at" value="<?= e($opensAt) ?>" required>
            </div>
            <div class="field">
                <label for="s-closes">Closes At</label>
                <input type="time" id="s-closes" name="closes_at" value="<?= e($closesAt) ?>" required>
            </div>
            <div class="field">
                <label for="s-min">Min Order (₹)</label>
                <input type="number" step="0.50" min="0" id="s-min" name="min_order_rupees" value="<?= e($minOrderDisplay) ?>">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="s-comm-type">Business Model / Commission Type</label>
                <select id="s-comm-type" name="commission_type" required>
                    <?php foreach (['flat' => 'Flat ₹ per order', 'percent' => 'Percentage (%) per order', 'subscription' => 'Monthly SaaS (₹)', 'hybrid' => 'Hybrid (₹ fee)'] as $k => $lbl): ?>
                        <option value="<?= $k ?>" <?= $commType === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="s-comm-val">Commission / Fee Value (₹ or %)</label>
                <input type="number" step="0.01" min="0" id="s-comm-val" name="commission_value" value="<?= e($commDisplay) ?>">
                <small class="field-hint">Stored as integer paise (or basis points for %). E.g. 3.00 = ₹3 or 7.50 = 7.5%.</small>
            </div>
        </div>

        <?php if (!$editing): ?>
            <hr class="divider">
            <div class="field">
                <label>Shop Owner Account</label>
                <div class="radio-row">
                    <label class="checkbox-row">
                        <input type="radio" name="owner_mode" value="existing" checked data-owner-toggle="existing">
                        <span>Assign existing owner</span>
                    </label>
                    <label class="checkbox-row">
                        <input type="radio" name="owner_mode" value="new" data-owner-toggle="new">
                        <span>Create new owner account</span>
                    </label>
                </div>
            </div>

            <div id="owner-existing-box" class="field">
                <label for="s-owner-id">Select Owner</label>
                <select id="s-owner-id" name="owner_id">
                    <option value="">Choose owner...</option>
                    <?php foreach ($owners as $o): ?>
                        <option value="<?= (int) $o['id'] ?>">
                            <?= e($o['name'] ?: $o['email']) ?> (<?= e($o['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="owner-new-box" class="form-grid-3" hidden>
                <div class="field">
                    <label for="o-name">Owner Name</label>
                    <input type="text" id="o-name" name="owner_name" placeholder="Owner full name">
                </div>
                <div class="field">
                    <label for="o-email">Owner Email</label>
                    <input type="email" id="o-email" name="owner_email" placeholder="owner@shop.com">
                </div>
                <div class="field">
                    <label for="o-pass">Temp Password (min 8 chars)</label>
                    <input type="password" id="o-pass" name="owner_password" placeholder="Min 8 characters">
                </div>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Shop' : 'Create Shop' ?></button>
        </div>
    </form>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>All Shops (<?= count($shops) ?>)</h2>
    </div>

    <?php if (empty($shops)): ?>
        <p class="text-muted">No shops onboarded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Shop</th>
                        <th>Owner</th>
                        <th>Billing</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($shops as $s): ?>
                        <tr>
                            <td>
                                <strong><?= e($s['name']) ?></strong><br>
                                <small class="text-muted">
                                    <?= e(substr((string) $s['opens_at'], 0, 5)) ?>–<?= e(substr((string) $s['closes_at'], 0, 5)) ?>
                                    · Min <?= money((int) $s['min_order_paise']) ?>
                                </small>
                            </td>
                            <td>
                                <div><?= e($s['owner_name'] ?: 'Owner') ?></div>
                                <small class="text-muted"><?= e($s['owner_email']) ?></small>
                            </td>
                            <td>
                                <?php if ($s['commission_type'] === 'percent'): ?>
                                    <?= e(number_format(((int) $s['commission_value']) / 100, 2)) ?>% / order
                                <?php else: ?>
                                    <?= money((int) $s['commission_value']) ?> (<?= e($s['commission_type']) ?>)
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $chipCls = $s['status'] === 'active' ? 'status-ok' : ($s['status'] === 'suspended' ? 'status-danger' : 'status-warn'); ?>
                                <span class="status-chip <?= $chipCls ?>"><?= e(ucfirst((string) $s['status'])) ?></span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/admin/shops?edit=' . $s['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form method="post" action="<?= e(url('/admin/shops/' . $s['id'] . '/status')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <?php if ($s['status'] === 'active'): ?>
                                        <input type="hidden" name="status" value="suspended">
                                        <button type="submit" class="btn btn-sm btn-danger-outline">Suspend</button>
                                    <?php else: ?>
                                        <input type="hidden" name="status" value="active">
                                        <button type="submit" class="btn btn-sm btn-outline">Activate</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
