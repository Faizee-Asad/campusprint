<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Shop Settings &amp; UPI QR</h1>
    <p class="text-muted">Configure timings, minimum order, slab calculation basis, express surcharge, and payment QR.</p>
</section>

<section class="card">
    <form method="post" action="<?= e(url('/shop/settings')) ?>" enctype="multipart/form-data" class="stack-form">
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <div class="field">
                <label for="st-name">Shop Name</label>
                <input type="text" id="st-name" name="name" value="<?= e(old('name', $shop['name'])) ?>" required>
            </div>
            <div class="field">
                <label for="st-phone">Contact Phone (10-digit)</label>
                <input type="tel" id="st-phone" name="phone" maxlength="10" value="<?= e(old('phone', $shop['phone'])) ?>" required>
            </div>
        </div>

        <div class="field">
            <label for="st-addr">Shop Address</label>
            <input type="text" id="st-addr" name="address" value="<?= e(old('address', (string) ($shop['address'] ?? ''))) ?>">
        </div>

        <div class="form-grid-3">
            <div class="field">
                <label for="st-open">Opens At</label>
                <input type="time" id="st-open" name="opens_at" value="<?= e(substr((string) $shop['opens_at'], 0, 5)) ?>" required>
            </div>
            <div class="field">
                <label for="st-close">Closes At</label>
                <input type="time" id="st-close" name="closes_at" value="<?= e(substr((string) $shop['closes_at'], 0, 5)) ?>" required>
            </div>
            <div class="field">
                <label for="st-min">Min Order Value (₹)</label>
                <input type="number" step="0.50" min="0" id="st-min" name="min_order_rupees" value="<?= e(number_format(((int) $shop['min_order_paise']) / 100, 2, '.', '')) ?>">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="st-express">Express Delivery Surcharge (₹)</label>
                <input type="number" step="0.50" min="0" id="st-express" name="express_fee_rupees" value="<?= e(number_format(((int) ($shop['express_fee_paise'] ?? 0)) / 100, 2, '.', '')) ?>">
                <small class="field-hint">Added when student selects ASAP / Express slot.</small>
            </div>
            <div class="field">
                <label for="st-slab">Double-sided Slab Count Basis</label>
                <select id="st-slab" name="slab_basis">
                    <option value="page" <?= ($shop['slab_basis'] ?? 'page') === 'page' ? 'selected' : '' ?>>Per printed page (e.g. 20 sides = 20)</option>
                    <option value="sheet" <?= ($shop['slab_basis'] ?? 'page') === 'sheet' ? 'selected' : '' ?>>Per physical sheet (e.g. 20 sides = 10 sheets)</option>
                </select>
            </div>
        </div>

        <hr class="divider">

        <div class="form-grid-2">
            <div class="field">
                <label for="st-upi">UPI ID (shown at delivery)</label>
                <input type="text" id="st-upi" name="upi_id" value="<?= e(old('upi_id', (string) ($shop['upi_id'] ?? ''))) ?>" placeholder="yourshop@upi">
            </div>
            <div class="field">
                <label for="st-qr">Upload UPI QR Image (PNG/JPG/WEBP, max 2 MB)</label>
                <input type="file" id="st-qr" name="upi_qr" accept="image/png,image/jpeg,image/webp">
            </div>
        </div>

        <?php if (!empty($shop['upi_qr_image'])): ?>
            <div class="qr-preview-box">
                <img src="<?= e(url($shop['upi_qr_image'])) ?>" alt="Shop UPI QR code" class="qr-preview-img">
                <div>
                    <strong>Current UPI QR</strong><br>
                    <small class="text-muted">Upload a new file above to replace it.</small>
                </div>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>
</section>
