<section class="hero landing-hero">
    <div class="hero-badges">
        <span class="chip chip-teal">Safe Hostel Gate Delivery</span>
        <span class="chip chip-warm">Files deleted after <?= (int) $retentionHours ?> hrs</span>
        <span class="chip chip-teal">OTP-verified handover</span>
    </div>
    <h1>Upload. Pay. Get your print at the hostel gate.</h1>
    <p class="hero-sub">
        No more stepping out late or waiting in crowded shops. Upload PDFs, notes, or images,
        see the exact price instantly, and get doorstep delivery from trusted local print shops.
    </p>
    <div class="hero-actions">
        <a href="<?= e(url(auth_check() ? '/new-order' : '/login')) ?>" class="btn btn-primary">
            Order Prints Now
        </a>
        <a href="<?= e(url('/login?tab=staff')) ?>" class="btn btn-outline">
            Shop Owner Login
        </a>
    </div>
</section>

<section class="grid-3 section-gap">
    <div class="card trust-card">
        <div class="trust-icon" aria-hidden="true">1&#65039;&#8419;</div>
        <h3>Upload in Seconds</h3>
        <p>Drag &amp; drop PDF, JPG, PNG, DOCX, or PPTX. Automatic page counting &amp; preview right on your phone.</p>
    </div>
    <div class="card trust-card">
        <div class="trust-icon" aria-hidden="true">2&#65039;&#8419;</div>
        <h3>Transparent Pricing</h3>
        <p>B/W from <strong><?= money((int) $startingBwPaise, true) ?>/page</strong> &middot; Color from <strong><?= money((int) $startingColorPaise, true) ?>/page</strong>. Bulk slab discounts &amp; free-delivery thresholds.</p>
    </div>
    <div class="card trust-card">
        <div class="trust-icon" aria-hidden="true">3&#65039;&#8419;</div>
        <h3>OTP Gate Handover</h3>
        <p>Pay via Cash or UPI at the hostel gate/warden desk. Share your 4-digit OTP only when prints arrive.</p>
    </div>
</section>

<section class="card section-gap privacy-banner">
    <div>
        <h2>Built for Hostel Privacy &amp; Safety</h2>
        <p class="text-muted">
            Girls hostel orders respect delivery cut-off times and gate/reception handover rules.
            Documents are stored outside the public web root, accessed via expiring signed links,
            and auto-deleted after <?= (int) $retentionHours ?> hours — or immediately for Confidential orders (Aadhaar, PAN, marksheets).
        </p>
    </div>
    <div class="hero-actions">
        <a href="<?= e(url('/privacy')) ?>" class="btn btn-sm btn-outline">Read Privacy Policy</a>
    </div>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Why Students Love <?= e(config('app.name')) ?></h2>
        <?php if (!empty($hostelCount)): ?>
            <span class="chip chip-teal"><?= (int) $hostelCount ?> active hostel(s)</span>
        <?php endif; ?>
    </div>
    <ul class="check-list">
        <li class="check-item">
            <div>
                <div class="check-label">Order in under 2 minutes</div>
                <div class="check-detail">Multiple files, binding, lamination, N-up pages per sheet, and one-tap reorder.</div>
            </div>
            <span class="status-chip status-ok">Fast</span>
        </li>
        <li class="check-item">
            <div>
                <div class="check-label">No hidden shop surcharges</div>
                <div class="check-detail">Exact total shown before you confirm — server-verified and locked at checkout.</div>
            </div>
            <span class="status-chip status-ok">Fair</span>
        </li>
        <li class="check-item">
            <div>
                <div class="check-label">Zero phone number leaks</div>
                <div class="check-detail">Your number is never shown to other students. Free cancellation before shop accepts.</div>
            </div>
            <span class="status-chip status-ok">Safe</span>
        </li>
    </ul>
</section>
