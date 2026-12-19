<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Hostels Served &amp; Delivery Fees</h1>
    <p class="text-muted">Enable each hostel your shop delivers to, set the delivery fee (₹), and optional free-delivery threshold (₹).</p>
</section>

<section class="card">
    <?php if (empty($matrix)): ?>
        <p class="text-muted">No active hostels exist yet. Ask the Super Admin to add hostels first.</p>
    <?php else: ?>
        <form method="post" action="<?= e(url('/shop/hostels')) ?>" class="stack-form">
            <?= csrf_field() ?>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Serve</th>
                            <th>Hostel</th>
                            <th>Delivery Fee (₹)</th>
                            <th>Free Delivery Above (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matrix as $row): ?>
                            <?php
                                $hid = (int) $row['hostel_id'];
                                $feeVal = $row['delivery_fee_paise'] !== null
                                    ? number_format(((int) $row['delivery_fee_paise']) / 100, 2, '.', '')
                                    : '10.00';
                                $freeVal = $row['free_delivery_above_paise'] !== null
                                    ? number_format(((int) $row['free_delivery_above_paise']) / 100, 2, '.', '')
                                    : '';
                            ?>
                            <tr>
                                <td>
                                    <input
                                        type="checkbox"
                                        name="hostels[<?= $hid ?>][is_served]"
                                        value="1"
                                        <?= !empty($row['is_served']) ? 'checked' : '' ?>
                                        aria-label="Serve <?= e($row['hostel_name']) ?>"
                                    >
                                </td>
                                <td>
                                    <strong><?= e($row['hostel_name']) ?></strong>
                                    <span class="chip <?= $row['hostel_type'] === 'girls' ? 'chip-warm' : 'chip-teal' ?>">
                                        <?= e(ucfirst((string) $row['hostel_type'])) ?>
                                    </span><br>
                                    <small class="text-muted">
                                        <?= e($row['city_name']) ?> &middot; <?= e($row['handover_point']) ?>
                                        <?php if (!empty($row['delivery_cutoff_time'])): ?>
                                            &middot; Cut-off <?= e(substr((string) $row['delivery_cutoff_time'], 0, 5)) ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        step="0.50"
                                        min="0"
                                        class="table-input"
                                        name="hostels[<?= $hid ?>][delivery_fee]"
                                        value="<?= e($feeVal) ?>"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        step="1"
                                        min="0"
                                        class="table-input"
                                        name="hostels[<?= $hid ?>][free_above]"
                                        value="<?= e($freeVal) ?>"
                                        placeholder="Optional (e.g. 100)"
                                    >
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Service Area &amp; Fees</button>
            </div>
        </form>
    <?php endif; ?>
</section>
