<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #111; margin: 0; padding: 20px; background: #fff; }
        .sheet { max-width: 820px; margin: 0 auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 16px; }
        h1 { margin: 0 0 4px; font-size: 20px; }
        p { margin: 2px 0; font-size: 13px; color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px; }
        th, td { border: 1px solid #bbb; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #f2f5f7; font-size: 12px; text-transform: uppercase; }
        .right { text-align: right; }
        .totals { margin-top: 14px; text-align: right; font-size: 15px; font-weight: 700; }
        .no-print { margin-bottom: 14px; display: flex; gap: 10px; }
        .btn { padding: 8px 14px; border: 1px solid #0d6e7a; background: #0d6e7a; color: #fff; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 13px; }
        .btn-outline { background: #fff; color: #0d6e7a; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="no-print">
            <button type="button" class="btn" onclick="window.print()">Print Route Sheet</button>
            <a href="<?= e(url('/shop/runs')) ?>" class="btn btn-outline">Back to Runs</a>
        </div>

        <div class="head">
            <div>
                <h1>Delivery Route Sheet — Run #<?= (int) $run['id'] ?></h1>
                <p><strong>Shop:</strong> <?= e($run['shop_name']) ?> (<?= e($run['shop_phone']) ?>)</p>
                <p><strong>Hostel:</strong> <?= e($run['hostel_name']) ?> (<?= e(ucfirst((string) $run['hostel_type'])) ?>)</p>
                <p><strong>Handover Point:</strong> <?= e($run['handover_point']) ?></p>
                <?php if (!empty($run['delivery_cutoff_time'])): ?>
                    <p><strong>Cut-off Time:</strong> <?= e(substr((string) $run['delivery_cutoff_time'], 0, 5)) ?></p>
                <?php endif; ?>
            </div>
            <div class="right">
                <p><strong>Date:</strong> <?= date('d M Y, h:i A') ?></p>
                <p><strong>Delivery Person:</strong> <?= e($run['delivery_person_name'] ?: 'Owner') ?></p>
                <p><strong>Phone:</strong> <?= e($run['delivery_person_phone'] ?: $run['shop_phone']) ?></p>
                <p><strong>Orders:</strong> <?= count($orders) ?></p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Order No</th>
                    <th>Student</th>
                    <th>Room / Block</th>
                    <th>Files</th>
                    <th>Payment</th>
                    <th class="right">Collect</th>
                    <th>OTP / Sign</th>
                </tr>
            </thead>
            <tbody>
                <?php $totalCollect = 0; $i = 1; ?>
                <?php foreach ($orders as $o): ?>
                    <?php $due = $o['payment_status'] === 'paid' ? 0 : (int) $o['total_paise']; $totalCollect += $due; ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><strong><?= e($o['order_no']) ?></strong></td>
                        <td><?= e($o['customer_name'] ?: 'Student') ?></td>
                        <td><?= e($o['room_info']) ?></td>
                        <td><?= (int) $o['file_count'] ?></td>
                        <td><?= $o['payment_status'] === 'paid' ? 'PAID' : ($o['payment_mode'] === 'cod' ? 'Cash' : 'UPI') ?></td>
                        <td class="right"><strong><?= $due > 0 ? money($due) : '₹0' ?></strong></td>
                        <td style="width:90px;"></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            Total Cash / UPI to Collect: <?= money($totalCollect) ?>
        </div>
    </div>
</body>
</html>
