<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Batch Delivery Runs</h1>
    <p class="text-muted">Group ready orders for the same hostel &amp; slot into one trip and print a combined route sheet.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2>Suggested Batches (Ready / Out for Delivery)</h2>
        <span class="chip chip-teal"><?= count($groups) ?> group(s)</span>
    </div>

    <?php if (empty($groups)): ?>
        <p class="text-muted">No unbatched ready orders yet. Mark orders <strong>Ready</strong> in the Live Queue to batch them here.</p>
    <?php else: ?>
        <div class="stack-form">
            <?php foreach ($groups as $g): ?>
                <form method="post" action="<?= e(url('/shop/runs')) ?>" class="batch-group-card">
                    <?= csrf_field() ?>
                    <input type="hidden" name="hostel_id" value="<?= (int) $g['hostel_id'] ?>">

                    <div class="order-summary-top">
                        <div>
                            <strong><?= e($g['hostel_name']) ?></strong>
                            <span class="chip <?= $g['hostel_type'] === 'girls' ? 'chip-warm' : 'chip-teal' ?>">
                                <?= e(ucfirst((string) $g['hostel_type'])) ?>
                            </span>
                            <div class="text-muted">
                                Slot: <?= e(ucfirst(str_replace('_', ' ', (string) $g['delivery_slot']))) ?>
                                &middot; Handover: <?= e($g['handover_point']) ?>
                                <?php if (!empty($g['cutoff_time'])): ?>
                                    &middot; Cut-off <?= e($g['cutoff_time']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="collect-label">To Collect</span>
                            <div class="collect-amount"><?= money((int) $g['total_collect']) ?></div>
                        </div>
                    </div>

                    <ul class="check-list mt-2">
                        <?php foreach ($g['orders'] as $o): ?>
                            <li class="check-item">
                                <label class="checkbox-row">
                                    <input type="checkbox" name="order_ids[]" value="<?= (int) $o['id'] ?>" checked>
                                    <span>
                                        <strong><?= e($o['order_no']) ?></strong> &middot;
                                        <?= e($o['customer_name'] ?: 'Student') ?> (<?= e($o['room_info']) ?>)
                                    </span>
                                </label>
                                <strong><?= money((int) $o['total_paise']) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="form-grid-3 mt-4">
                        <div class="field">
                            <label>Delivery Person Name</label>
                            <input type="text" name="delivery_person_name" value="<?= e(auth_user()['name'] ?: 'Shop Owner') ?>" required>
                        </div>
                        <div class="field">
                            <label>Contact Phone</label>
                            <input type="tel" name="delivery_person_phone" value="<?= e($shop['phone']) ?>" required>
                        </div>
                        <div class="field field-submit">
                            <button type="submit" class="btn btn-primary btn-block">Create Run</button>
                        </div>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Delivery Runs (<?= count($runs) ?>)</h2>
    </div>

    <?php if (empty($runs)): ?>
        <p class="text-muted">No delivery runs created yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Run</th>
                        <th>Hostel</th>
                        <th>Delivery Person</th>
                        <th>Orders</th>
                        <th>Pending</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($runs as $r): ?>
                        <tr>
                            <td><strong>#<?= (int) $r['id'] ?></strong></td>
                            <td>
                                <?= e($r['hostel_name']) ?><br>
                                <small class="text-muted"><?= e($r['handover_point']) ?></small>
                            </td>
                            <td>
                                <?= e($r['delivery_person_name'] ?: 'Owner') ?><br>
                                <small class="text-muted"><?= e($r['delivery_person_phone'] ?: '') ?></small>
                            </td>
                            <td><?= (int) $r['order_count'] ?></td>
                            <td><strong><?= money((int) $r['pending_collect_paise']) ?></strong></td>
                            <td>
                                <?php $cls = $r['status'] === 'completed' ? 'status-ok' : ($r['status'] === 'started' ? 'status-info' : 'status-warn'); ?>
                                <span class="status-chip <?= $cls ?>"><?= e(ucfirst((string) $r['status'])) ?></span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/shop/runs/' . (int) $r['id'] . '/sheet')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Route Sheet</a>
                                <?php if ($r['status'] === 'planned'): ?>
                                    <form method="post" action="<?= e(url('/shop/runs/' . (int) $r['id'] . '/start')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-primary">Start Run</button>
                                    </form>
                                <?php elseif ($r['status'] === 'started'): ?>
                                    <form method="post" action="<?= e(url('/shop/runs/' . (int) $r['id'] . '/complete')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-primary">Complete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
