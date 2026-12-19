<section class="page-head queue-head">
    <div>
        <h1>Notifications</h1>
        <p class="text-muted">Order updates, alerts, and delivery status changes.</p>
    </div>
    <?php if (!empty($notifications)): ?>
        <form method="post" action="<?= e(url('/notifications/read-all')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline">Mark All Read</button>
        </form>
    <?php endif; ?>
</section>

<section class="card">
    <?php if (empty($notifications)): ?>
        <p class="text-muted">You’re all caught up — no notifications yet.</p>
    <?php else: ?>
        <ul class="check-list">
            <?php foreach ($notifications as $n): ?>
                <li class="check-item <?= empty($n['is_read']) ? 'notif-unread' : '' ?>">
                    <div>
                        <div class="check-label">
                            <?php if (!empty($n['link'])): ?>
                                <a href="<?= e(url((string) $n['link'])) ?>"><?= e($n['title']) ?></a>
                            <?php else: ?>
                                <?= e($n['title']) ?>
                            <?php endif; ?>
                            <?php if (empty($n['is_read'])): ?>
                                <span class="status-chip status-info">New</span>
                            <?php endif; ?>
                        </div>
                        <div class="check-detail"><?= e($n['body']) ?></div>
                    </div>
                    <small class="text-muted"><?= e(date('d M, h:i A', strtotime((string) $n['created_at']))) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
