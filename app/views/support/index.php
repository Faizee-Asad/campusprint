<section class="page-head">
    <h1>Help &amp; Support</h1>
    <p class="text-muted">View the status of any issues you reported on orders.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2>My Reported Issues (<?= count($complaints) ?>)</h2>
    </div>

    <?php if (empty($complaints)): ?>
        <p class="text-muted">No complaints raised. To report an issue with an order, open that order under <a href="<?= e(url('/orders')) ?>">My Orders</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Type</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Resolution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td><a href="<?= e(url('/orders/' . $c['order_no'])) ?>"><strong><?= e($c['order_no']) ?></strong></a></td>
                            <td><?= e(ucfirst(str_replace('_', ' ', (string) $c['type']))) ?></td>
                            <td><?= e($c['description']) ?></td>
                            <td>
                                <?php $cls = $c['status'] === 'resolved' ? 'status-ok' : ($c['status'] === 'dismissed' ? 'status-warn' : 'status-info'); ?>
                                <span class="status-chip <?= $cls ?>"><?= e(ucfirst(str_replace('_', ' ', (string) $c['status']))) ?></span>
                            </td>
                            <td><?= e($c['resolution'] ?: 'Pending review') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
