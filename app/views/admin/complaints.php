<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Complaints &amp; Disputes</h1>
    <p class="text-muted">Review and resolve student issues.</p>
</section>

<nav class="filter-chips">
    <?php foreach (['all' => 'All', 'open' => 'Open', 'in_review' => 'In Review', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'] as $k => $lbl): ?>
        <a href="<?= e(url('/admin/complaints?status=' . $k)) ?>" class="filter-chip <?= $statusFilter === $k ? 'is-active' : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</nav>

<section class="orders-card-list section-gap">
    <?php if (empty($complaints)): ?>
        <div class="card"><p class="text-muted">No complaints found.</p></div>
    <?php else: ?>
        <?php foreach ($complaints as $c): ?>
            <article class="card">
                <div class="order-summary-top">
                    <div>
                        <strong><?= e($c['order_no']) ?></strong> &middot; <?= e($c['shop_name']) ?>
                        <div class="text-muted">
                            <?= e($c['user_name'] ?: 'Student') ?> (+91 <?= e($c['user_phone']) ?>)
                            &middot; Issue: <strong><?= e(ucfirst(str_replace('_', ' ', (string) $c['type']))) ?></strong>
                        </div>
                        <p class="mt-2"><?= e($c['description']) ?></p>
                    </div>
                    <span class="status-chip <?= $c['status'] === 'resolved' ? 'status-ok' : 'status-warn' ?>">
                        <?= e(ucfirst(str_replace('_', ' ', (string) $c['status']))) ?>
                    </span>
                </div>

                <form method="post" action="<?= e(url('/admin/complaints/' . (int) $c['id'] . '/resolve')) ?>" class="inline-grid-form mt-2">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label>Status</label>
                        <select name="status">
                            <?php foreach (['open', 'in_review', 'resolved', 'dismissed'] as $st): ?>
                                <option value="<?= $st ?>" <?= $c['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $st))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Resolution Note</label>
                        <input type="text" name="resolution" value="<?= e((string) ($c['resolution'] ?? '')) ?>" placeholder="Action taken / refund / apology">
                    </div>
                    <div class="field field-submit">
                        <button type="submit" class="btn btn-sm btn-primary">Save</button>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
