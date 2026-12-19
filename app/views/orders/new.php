<section class="page-head">
    <h1>New Print Order</h1>
    <p class="text-muted">Upload your files, pick print options, see the exact price, and get it delivered to your hostel gate.</p>
</section>

<?php if (empty($hostels)): ?>
    <div class="card">
        <p class="text-muted">No active hostels are configured yet. Please check back once the administrator adds hostels and print shops.</p>
    </div>
<?php else: ?>
    <!-- Stepper indicator -->
    <ol class="stepper" aria-label="Order steps">
        <li class="step is-active"><span>1</span> Upload</li>
        <li class="step is-active"><span>2</span> Options</li>
        <li class="step is-active"><span>3</span> Delivery</li>
        <li class="step is-active"><span>4</span> Confirm</li>
    </ol>

    <div
        id="order-app"
        class="order-layout"
        data-upload-url="<?= e(url('/api/upload')) ?>"
        data-remove-url="<?= e(url('/api/upload/remove')) ?>"
        data-quote-url="<?= e(url('/api/price/quote')) ?>"
        data-submit-url="<?= e(url('/api/orders')) ?>"
    >
        <div id="order-error" class="alert alert-error" hidden></div>

        <!-- Step 1: Delivery Hostel & Shop -->
        <section class="card">
            <div class="card-header">
                <h2>1. Hostel &amp; Print Shop</h2>
                <span class="chip chip-teal" id="hostel-safety-badge">Gate handover</span>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="ord-hostel">Hostel</label>
                    <select id="ord-hostel" name="hostel_id" required>
                        <?php foreach ($hostels as $h): ?>
                            <option value="<?= (int) $h['id'] ?>" <?= (int) $selectedHostelId === (int) $h['id'] ? 'selected' : '' ?>>
                                <?= e($h['name']) ?> — <?= e($h['city_name']) ?> (<?= e(ucfirst((string) $h['type'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="ord-shop">Print Shop</label>
                    <select id="ord-shop" name="shop_id" required></select>
                </div>
            </div>

            <div class="field mt-4">
                <label for="ord-room">Room / Block</label>
                <input
                    type="text"
                    id="ord-room"
                    name="room_info"
                    value="<?= e((string) ($user['room_info'] ?? '')) ?>"
                    placeholder="e.g. Block B, Room 204"
                    maxlength="100"
                    required
                >
            </div>

            <div id="cutoff-warning" class="alert alert-warning mt-4" hidden></div>
        </section>

        <!-- Step 2: Upload Documents -->
        <section class="card section-gap">
            <div class="card-header">
                <h2>2. Upload Documents</h2>
                <span class="text-muted">Max 20 MB/file &middot; 50 MB/order</span>
            </div>

            <div id="dropzone" class="dropzone" role="button" tabindex="0" aria-label="Upload documents">
                <input
                    type="file"
                    id="file-input"
                    multiple
                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.ppt,.pptx"
                    hidden
                >
                <div class="dropzone-icon" aria-hidden="true">&#128196;</div>
                <strong>Tap to upload or drag &amp; drop files</strong>
                <p class="text-muted">PDF, JPG, PNG, DOC/DOCX, PPT/PPTX &middot; Camera/gallery supported on phone</p>
                <div id="upload-progress-wrap" class="progress-wrap" hidden>
                    <div id="upload-progress-bar" class="progress-bar"></div>
                </div>
                <small id="upload-status-text" class="text-muted"></small>
            </div>

            <div id="files-list" class="files-list"></div>
        </section>

        <!-- Step 3: Delivery Slot, Payment & Safety -->
        <section class="card section-gap">
            <div class="card-header">
                <h2>3. Delivery &amp; Payment</h2>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="ord-slot">Delivery Slot</label>
                    <select id="ord-slot" name="delivery_slot">
                        <option value="asap">ASAP (Express)</option>
                        <option value="today_evening">Today, 6–8 PM</option>
                        <option value="tomorrow_morning">Tomorrow morning</option>
                    </select>
                </div>

                <div class="field">
                    <label for="ord-payment">Payment Mode</label>
                    <select id="ord-payment" name="payment_mode">
                        <option value="upi_on_delivery">UPI on delivery (QR)</option>
                        <option value="cod">Cash on delivery</option>
                    </select>
                </div>
            </div>

            <div class="field mt-4">
                <label for="ord-notes">Order Note (optional)</label>
                <textarea id="ord-notes" rows="2" maxlength="500" placeholder="e.g. Colour only on page 3, keep spiral on left side"></textarea>
            </div>

            <label class="checkbox-row mt-4 confidential-box">
                <input type="checkbox" id="ord-confidential" value="1">
                <span>
                    <strong>Confidential order</strong> (Aadhaar, PAN, marksheets, ID proofs)<br>
                    <small class="text-muted">Files are deleted immediately after printing instead of waiting 48 hours.</small>
                </span>
            </label>

            <label class="checkbox-row mt-4">
                <input type="checkbox" id="ord-terms" value="1">
                <span>I confirm I have rights to print these documents and agree to the platform content &amp; privacy policy.</span>
            </label>
        </section>

        <!-- Step 4: Summary Box -->
        <section class="card section-gap price-summary-card">
            <div class="card-header">
                <h2>4. Price Summary</h2>
                <span class="chip chip-warm" id="confirm-price-badge" hidden>Price to be confirmed by shop</span>
            </div>

            <dl class="summary-lines">
                <div><dt>Printing &amp; Add-ons</dt><dd id="sum-subtotal">₹0</dd></div>
                <div><dt>Hostel Delivery</dt><dd id="sum-delivery">₹0</dd></div>
                <div id="sum-express-row" hidden><dt>Express Slot Fee</dt><dd id="sum-express">₹0</dd></div>
                <div id="sum-platform-row" hidden><dt>Platform Fee</dt><dd id="sum-platform">₹0</dd></div>
                <div class="summary-total"><dt>Total Payable</dt><dd id="sum-total">₹0</dd></div>
            </dl>

            <p class="field-hint mt-2">
                Files auto-deleted after <?= e((string) config('uploads.retention_hours', 48)) ?> hrs &middot; Rounded to nearest rupee for easy handover.
            </p>

            <button type="button" id="btn-place-order" class="btn btn-primary btn-block mt-4" disabled>
                Place Order
            </button>
        </section>
    </div>

    <!-- Sticky Mobile Bottom Price Bar -->
    <div class="sticky-price-bar" id="sticky-price-bar">
        <div>
            <small>Total</small>
            <strong id="sticky-total">₹0</strong>
        </div>
        <button type="button" class="btn btn-primary" id="btn-sticky-submit" disabled>
            Place Order
        </button>
    </div>

    <script>
        window.__ORDER_CATALOG__ = <?= json_encode($catalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        window.__REORDER_DRAFT__ = <?= json_encode($reorderDraft ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous" defer></script>
    <script src="<?= e(asset('js/new-order.js')) ?>?v=<?= e(config('app.version')) ?>" defer></script>
<?php endif; ?>
