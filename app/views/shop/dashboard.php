<?php require __DIR__ . '/_nav.php'; ?>

<section class="card shop-banner <?= !empty($shop['is_online']) ? 'is-online' : 'is-offline' ?>">
    <div>
        <span class="status-chip <?= !empty($shop['is_online']) ? 'status-ok' : 'status-warn' ?>">
            <?= !empty($shop['is_online']) ? 'ONLINE — Accepting Orders' : 'OFFLINE — Paused' ?>
        </span>
        <h1 class="mt-2"><?= e($shop['name']) ?></h1>
        <p class="text-muted">
            Timings: <?= e(substr((string) $shop['opens_at'], 0, 5)) ?>–<?= e(substr((string) $shop['closes_at'], 0, 5)) ?>
            &middot; Min order <?= money((int) $shop['min_order_paise']) ?>
            &middot; Slab basis: per <?= e($shop['slab_basis']) ?>
        </p>
    </div>

    <form method="post" action="<?= e(url('/shop/toggle-online')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <button type="submit" class="btn <?= !empty($shop['is_online']) ? 'btn-outline' : 'btn-primary' ?>">
            <?= !empty($shop['is_online']) ? 'Go Offline' : 'Go Online' ?>
        </button>
    </form>
</section>

<section class="stats-grid section-gap">
    <a href="<?= e(url('/shop/orders?filter=placed')) ?>" class="card stat-card">
        <span class="stat-label">New Orders</span>
        <strong class="stat-value"><?= e((string) ($todayStats['pending_new'] ?? 0)) ?></strong>
    </a>
    <a href="<?= e(url('/shop/orders?filter=active')) ?>" class="card stat-card">
        <span class="stat-label">In Progress</span>
        <strong class="stat-value"><?= e((string) ($todayStats['in_progress'] ?? 0)) ?></strong>
    </a>
    <a href="<?= e(url('/shop/orders?filter=delivered')) ?>" class="card stat-card">
        <span class="stat-label">Today's Earnings</span>
        <strong class="stat-value"><?= money((int) ($todayStats['earnings_today_paise'] ?? 0)) ?></strong>
    </a>
    <a href="<?= e(url('/shop/orders?filter=active')) ?>" class="card stat-card">
        <span class="stat-label">Cash / UPI Pending</span>
        <strong class="stat-value"><?= money((int) ($todayStats['pending_cash_paise'] ?? 0)) ?></strong>
    </a>
</section>

<section class="stats-grid section-gap">
    <a href="<?= e(url('/shop/rate-card')) ?>" class="card stat-card">
        <span class="stat-label">Rate Slabs</span>
        <strong class="stat-value"><?= e((string) $rateCount) ?></strong>
    </a>
    <a href="<?= e(url('/shop/services')) ?>" class="card stat-card">
        <span class="stat-label">Add-on Services</span>
        <strong class="stat-value"><?= e((string) $serviceCount) ?></strong>
    </a>
    <a href="<?= e(url('/shop/hostels')) ?>" class="card stat-card">
        <span class="stat-label">Hostels Served</span>
        <strong class="stat-value"><?= e((string) $hostelCount) ?></strong>
    </a>
    <a href="<?= e(url('/shop/settings')) ?>" class="card stat-card">
        <span class="stat-label">UPI QR</span>
        <strong class="stat-value"><?= !empty($shop['upi_qr_image']) ? 'Ready' : 'Missing' ?></strong>
    </a>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Setup Checklist</h2>
        <span class="chip chip-teal">Milestone 4</span>
    </div>
    <ul class="check-list">
        <li class="check-item">
            <div>
                <div class="check-label">1. Configure Rate Card Slabs</div>
                <div class="check-detail">Set B/W, Color, Photo, single/double side &amp; bulk slab discounts.</div>
            </div>
            <span class="status-chip <?= $rateCount > 0 ? 'status-ok' : 'status-warn' ?>"><?= $rateCount > 0 ? 'Done' : 'Pending' ?></span>
        </li>
        <li class="check-item">
            <div>
                <div class="check-label">2. Add Binding &amp; Lamination Services</div>
                <div class="check-detail">Spiral, staple, hard binding, lamination, passport photos, scanning.</div>
            </div>
            <span class="status-chip <?= $serviceCount > 0 ? 'status-ok' : 'status-warn' ?>"><?= $serviceCount > 0 ? 'Done' : 'Pending' ?></span>
        </li>
        <li class="check-item">
            <div>
                <div class="check-label">3. Select Hostels &amp; Delivery Fees</div>
                <div class="check-detail">Enable hostels you deliver to and optional free-delivery threshold.</div>
            </div>
            <span class="status-chip <?= $hostelCount > 0 ? 'status-ok' : 'status-warn' ?>"><?= $hostelCount > 0 ? 'Done' : 'Pending' ?></span>
        </li>
        <li class="check-item">
            <div>
                <div class="check-label">4. Add UPI ID &amp; Upload UPI QR</div>
                <div class="check-detail">Shown to students during UPI-on-delivery handover.</div>
            </div>
            <span class="status-chip <?= !empty($shop['upi_id']) || !empty($shop['upi_qr_image']) ? 'status-ok' : 'status-warn' ?>">
                <?= !empty($shop['upi_id']) || !empty($shop['upi_qr_image']) ? 'Done' : 'Pending' ?>
            </span>
        </li>
    </ul>
</section>
