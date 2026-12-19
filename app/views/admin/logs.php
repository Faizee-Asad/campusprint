<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Audit Logs</h1>
    <p class="text-muted">Latest 150 security &amp; operational events (logins, status changes, price overrides, file deletions).</p>
</section>

<section class="card">
    <?php if (empty($logs)): ?>
        <p class="text-muted">No audit events recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Action</th>
                        <th>Actor</th>
                        <th>Entity</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?= e(date('d M, H:i:s', strtotime((string) $l['created_at']))) ?></td>
                            <td><code><?= e($l['action']) ?></code></td>
                            <td>
                                <?= e($l['actor_role'] ?: 'system') ?>
                                <?php if (!empty($l['actor_email'])): ?>
                                    <br><small class="text-muted"><?= e($l['actor_email']) ?></small>
                                <?php elseif (!empty($l['actor_phone'])): ?>
                                    <br><small class="text-muted">+91 <?= e($l['actor_phone']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e(($l['entity_type'] ?: '—') . ($l['entity_id'] ? ' #' . $l['entity_id'] : '')) ?></td>
                            <td><small class="text-muted"><?= e($l['ip_address'] ?: '—') ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
