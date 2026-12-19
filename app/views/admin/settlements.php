<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Commission Settlements</h1>
    <p class="text-muted">Calculate platform commission per shop for a date range and mark payouts settled.</p>
</section>

<section class="card">
    <form method="get" action="<?= e(url('/admin/settlements')) ?>" class="inline-grid-form">
        <div class="field">
            <label>From Date</label>
            <input type="date" name="start" value="<?= e($start) ?>">
        </div>
        <div class="field">
            <label>To Date</label>
            <input type="date" name="end" value="<?= e($end) ?>">
        </div>
        <div class="field field-submit">
            <button type="submit" class="btn btn-primary">Calculate</button>
        </div>
    </form>
</section>

<section class="card section-gap">
    <div class="card-header"><h2>Report (<?= e($start) ?> to <?= e($end) ?>)</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Shop</th>
                    <th>Billing Model</th>
                    <th>Delivered</th>
                    <th>Gross GMV</th>
                    <th>Commission Due</th>
                    <th class="text-right">Record Settlement</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($report as $row): ?>
                    <?php $s = $row['shop']; ?>
                    <tr>
                        <td><strong><?= e($s['name']) ?></strong></td>
                        <td>
                            <?= e(ucfirst((string) $s['commission_type'])) ?>
                            (<?= $s['commission_type'] === 'percent' ? e(number_format(((int) $s['commission_value']) / 100, 2)) . '%' : money((int) $s['commission_value']) ?>)
                        </td>
                        <td><?= (int) $row['orders'] ?></td>
                        <td><?= money((int) $row['gross']) ?></td>
                        <td><strong><?= money((int) $row['commission']) ?></strong></td>
                        <td class="actions-cell">
                            <form method="post" action="<?= e(url('/admin/settlements')) ?>" class="inline-form" data-confirm="Mark this period settled for <?= e($s['name']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="shop_id" value="<?= (int) $s['id'] ?>">
                                <input type="hidden" name="period_start" value="<?= e($start) ?>">
                                <input type="hidden" name="period_end" value="<?= e($end) ?>">
                                <button type="submit" class="btn btn-sm btn-primary">Mark Settled</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card section-gap">
    <div class="card-header"><h2>Settlement History</h2></div>
    <?php if (empty($history)): ?>
        <p class="text-muted">No settlements recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Shop</th>
                        <th>Period</th>
                        <th>Orders</th>
                        <th>Gross</th>
                        <th class="text-right">Commission</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= e(date('d M Y', strtotime((string) $h['settled_at']))) ?></td>
                            <td><strong><?= e($h['shop_name']) ?></strong></td>
                            <td><?= e($h['period_start']) ?> → <?= e($h['period_end']) ?></td>
                            <td><?= (int) $h['orders_count'] ?></td>
                            <td><?= money((int) $h['gross_paise']) ?></td>
                            <td class="text-right"><strong><?= money((int) $h['commission_paise']) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
