<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Rate Card &amp; Slab Discounts</h1>
    <p class="text-muted">Prices are per printed page (stored in paise). Example: 1–20 pages ₹2.00, 21–100 ₹1.50, 101+ ₹1.00.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2><?= $editing ? 'Edit Rate Slab' : 'Add Rate Slab' ?></h2>
        <?php if ($editing): ?>
            <a href="<?= e(url('/shop/rate-card')) ?>" class="text-muted">Cancel edit</a>
        <?php elseif (empty($rates)): ?>
            <form method="post" action="<?= e(url('/shop/rate-card/seed-defaults')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline">Load Starter Slabs</button>
            </form>
        <?php endif; ?>
    </div>

    <?php
        $rcColor = (string) ($editing['color_mode'] ?? old('color_mode', 'bw'));
        $rcSide  = (string) ($editing['side'] ?? old('side', 'single'));
        $rcSize  = (string) ($editing['paper_size'] ?? old('paper_size', 'A4'));
        $rcMin   = (string) ($editing['min_pages'] ?? old('min_pages', '1'));
        $rcMax   = isset($editing['max_pages']) && $editing['max_pages'] !== null
            ? (string) $editing['max_pages']
            : (string) old('max_pages', '');
        $rcPrice = isset($editing['price_paise'])
            ? number_format(((int) $editing['price_paise']) / 100, 2, '.', '')
            : (string) old('price_rupees', '2.00');
    ?>

    <form
        method="post"
        action="<?= e(url($editing ? '/shop/rate-card/' . $editing['id'] . '/update' : '/shop/rate-card')) ?>"
        class="stack-form"
    >
        <?= csrf_field() ?>

        <div class="form-grid-3">
            <div class="field">
                <label for="rc-color">Color Mode</label>
                <select id="rc-color" name="color_mode" required>
                    <option value="bw" <?= $rcColor === 'bw' ? 'selected' : '' ?>>B/W</option>
                    <option value="color" <?= $rcColor === 'color' ? 'selected' : '' ?>>Color (Normal)</option>
                    <option value="color_photo" <?= $rcColor === 'color_photo' ? 'selected' : '' ?>>Color (Photo Quality)</option>
                </select>
            </div>
            <div class="field">
                <label for="rc-side">Sides</label>
                <select id="rc-side" name="side" required>
                    <option value="single" <?= $rcSide === 'single' ? 'selected' : '' ?>>Single-sided</option>
                    <option value="double" <?= $rcSide === 'double' ? 'selected' : '' ?>>Double-sided</option>
                </select>
            </div>
            <div class="field">
                <label for="rc-size">Paper Size</label>
                <select id="rc-size" name="paper_size" required>
                    <option value="A4" <?= $rcSize === 'A4' ? 'selected' : '' ?>>A4</option>
                    <option value="A3" <?= $rcSize === 'A3' ? 'selected' : '' ?>>A3</option>
                    <option value="Legal" <?= $rcSize === 'Legal' ? 'selected' : '' ?>>Legal</option>
                </select>
            </div>
        </div>

        <div class="form-grid-3">
            <div class="field">
                <label for="rc-min">Min Pages</label>
                <input type="number" min="1" id="rc-min" name="min_pages" value="<?= e($rcMin) ?>" required>
            </div>
            <div class="field">
                <label for="rc-max">Max Pages (blank = no limit)</label>
                <input type="number" min="1" id="rc-max" name="max_pages" value="<?= e($rcMax) ?>" placeholder="∞">
            </div>
            <div class="field">
                <label for="rc-price">Rate per Page (₹)</label>
                <input type="number" step="0.05" min="0" id="rc-price" name="price_rupees" value="<?= e($rcPrice) ?>" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Slab' : 'Add Slab' ?></button>
        </div>
    </form>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>Active Rate Slabs (<?= count($rates) ?>)</h2>
    </div>

    <?php if (empty($rates)): ?>
        <p class="text-muted">No slabs yet. Click <strong>Load Starter Slabs</strong> above to quickly populate defaults.</p>
    <?php else: ?>
        <?php
            $colorLabels = ['bw' => 'B/W', 'color' => 'Color', 'color_photo' => 'Color Photo'];
        ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Size</th>
                        <th>Mode</th>
                        <th>Sides</th>
                        <th>Slab Range</th>
                        <th>Rate / Page</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rates as $r): ?>
                        <tr>
                            <td><strong><?= e($r['paper_size']) ?></strong></td>
                            <td>
                                <span class="chip <?= $r['color_mode'] === 'bw' ? 'chip-teal' : 'chip-warm' ?>">
                                    <?= e($colorLabels[$r['color_mode']] ?? $r['color_mode']) ?>
                                </span>
                            </td>
                            <td><?= e(ucfirst((string) $r['side'])) ?></td>
                            <td><?= (int) $r['min_pages'] ?>–<?= $r['max_pages'] !== null ? (int) $r['max_pages'] : '∞' ?> pages</td>
                            <td><strong><?= money((int) $r['price_paise'], true) ?></strong></td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/shop/rate-card?edit=' . $r['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form method="post" action="<?= e(url('/shop/rate-card/' . $r['id'] . '/delete')) ?>" class="inline-form" data-confirm="Remove this rate slab?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-danger-outline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
