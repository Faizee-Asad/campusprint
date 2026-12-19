<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Cities</h1>
    <p class="text-muted">Launch cities where CampusPrint delivers.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2><?= $editing ? 'Edit City' : 'Add City' ?></h2>
        <?php if ($editing): ?>
            <a href="<?= e(url('/admin/cities')) ?>" class="text-muted">Cancel edit</a>
        <?php endif; ?>
    </div>

    <form
        method="post"
        action="<?= e(url($editing ? '/admin/cities/' . $editing['id'] . '/update' : '/admin/cities')) ?>"
        class="inline-grid-form"
    >
        <?= csrf_field() ?>
        <div class="field">
            <label for="city-name">City Name</label>
            <input type="text" id="city-name" name="name" value="<?= e($editing['name'] ?? old('name')) ?>" placeholder="e.g. Pune" required>
        </div>
        <div class="field">
            <label for="city-state">State</label>
            <input type="text" id="city-state" name="state" value="<?= e($editing['state'] ?? old('state')) ?>" placeholder="e.g. Maharashtra" required>
        </div>
        <div class="field field-submit">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Update City' : 'Add City' ?></button>
        </div>
    </form>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>All Cities (<?= count($cities) ?>)</h2>
    </div>

    <?php if (empty($cities)): ?>
        <p class="text-muted">No cities added yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>City</th>
                        <th>State</th>
                        <th>Colleges</th>
                        <th>Hostels</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cities as $c): ?>
                        <tr>
                            <td><strong><?= e($c['name']) ?></strong></td>
                            <td><?= e($c['state']) ?></td>
                            <td><?= e((string) $c['colleges_count']) ?></td>
                            <td><?= e((string) $c['hostels_count']) ?></td>
                            <td>
                                <span class="status-chip <?= $c['is_active'] ? 'status-ok' : 'status-warn' ?>">
                                    <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/admin/cities?edit=' . $c['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form method="post" action="<?= e(url('/admin/cities/' . $c['id'] . '/toggle')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline">
                                        <?= $c['is_active'] ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
