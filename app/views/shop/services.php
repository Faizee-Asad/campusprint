<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Add-on Services</h1>
    <p class="text-muted">Manage binding, lamination, passport photos, scanning, thesis binding, and other extras.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2><?= $editing ? 'Edit Service' : 'Add Service' ?></h2>
        <?php if ($editing): ?>
            <a href="<?= e(url('/shop/services')) ?>" class="text-muted">Cancel edit</a>
        <?php endif; ?>
    </div>

    <?php
        $svCat   = (string) ($editing['category'] ?? old('category', 'binding'));
        $svName  = (string) ($editing['name'] ?? old('name', ''));
        $svUnit  = (string) ($editing['unit'] ?? old('unit', 'per copy'));
        $svPrice = isset($editing['price_paise'])
            ? number_format(((int) $editing['price_paise']) / 100, 2, '.', '')
            : (string) old('price_rupees', '30.00');
    ?>

    <form
        method="post"
        action="<?= e(url($editing ? '/shop/services/' . $editing['id'] . '/update' : '/shop/services')) ?>"
        class="stack-form"
    >
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <div class="field">
                <label for="sv-name">Service Name</label>
                <input type="text" id="sv-name" name="name" value="<?= e($svName) ?>" placeholder="e.g. Spiral Binding" required>
            </div>
            <div class="field">
                <label for="sv-cat">Category</label>
                <select id="sv-cat" name="category" required>
                    <option value="binding" <?= $svCat === 'binding' ? 'selected' : '' ?>>Binding</option>
                    <option value="lamination" <?= $svCat === 'lamination' ? 'selected' : '' ?>>Lamination</option>
                    <option value="addon" <?= $svCat === 'addon' ? 'selected' : '' ?>>Add-on (Photos / Scan / etc.)</option>
                </select>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <label for="sv-price">Price (₹)</label>
                <input type="number" step="0.50" min="0" id="sv-price" name="price_rupees" value="<?= e($svPrice) ?>" required>
            </div>
            <div class="field">
                <label for="sv-unit">Unit</label>
                <input type="text" id="sv-unit" name="unit" value="<?= e($svUnit) ?>" placeholder="per copy / per sheet / per set" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Service' : 'Add Service' ?></button>
        </div>
    </form>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>All Services (<?= count($services) ?>)</h2>
    </div>

    <?php if (empty($services)): ?>
        <p class="text-muted">No add-on services added yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $sv): ?>
                        <tr>
                            <td><strong><?= e($sv['name']) ?></strong></td>
                            <td><span class="chip chip-teal"><?= e(ucfirst((string) $sv['category'])) ?></span></td>
                            <td><?= money((int) $sv['price_paise']) ?> <small class="text-muted">/ <?= e($sv['unit']) ?></small></td>
                            <td>
                                <span class="status-chip <?= $sv['is_active'] ? 'status-ok' : 'status-warn' ?>">
                                    <?= $sv['is_active'] ? 'Active' : 'Hidden' ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/shop/services?edit=' . $sv['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form method="post" action="<?= e(url('/shop/services/' . $sv['id'] . '/toggle')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline"><?= $sv['is_active'] ? 'Hide' : 'Show' ?></button>
                                </form>
                                <form method="post" action="<?= e(url('/shop/services/' . $sv['id'] . '/delete')) ?>" class="inline-form" data-confirm="Delete this service?">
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
