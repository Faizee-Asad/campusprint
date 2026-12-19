<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Colleges</h1>
    <p class="text-muted">Optional college/campus grouping for hostels.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2><?= $editing ? 'Edit College' : 'Add College' ?></h2>
        <?php if ($editing): ?>
            <a href="<?= e(url('/admin/colleges')) ?>" class="text-muted">Cancel edit</a>
        <?php endif; ?>
    </div>

    <?php if (empty($cities)): ?>
        <p class="text-muted">Please <a href="<?= e(url('/admin/cities')) ?>">add a city</a> first.</p>
    <?php else: ?>
        <form
            method="post"
            action="<?= e(url($editing ? '/admin/colleges/' . $editing['id'] . '/update' : '/admin/colleges')) ?>"
            class="inline-grid-form"
        >
            <?= csrf_field() ?>
            <div class="field">
                <label for="col-city">City</label>
                <select id="col-city" name="city_id" required>
                    <option value="">Select city...</option>
                    <?php $selCity = (int) ($editing['city_id'] ?? old('city_id')); ?>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $selCity === (int) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?>, <?= e($c['state']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="col-name">College Name</label>
                <input type="text" id="col-name" name="name" value="<?= e($editing['name'] ?? old('name')) ?>" placeholder="e.g. Modern Engineering College" required>
            </div>
            <div class="field field-submit">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Update College' : 'Add College' ?></button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>All Colleges (<?= count($colleges) ?>)</h2>
    </div>

    <?php if (empty($colleges)): ?>
        <p class="text-muted">No colleges added yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>College</th>
                        <th>City</th>
                        <th>Hostels</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($colleges as $col): ?>
                        <tr>
                            <td><strong><?= e($col['name']) ?></strong></td>
                            <td><?= e($col['city_name']) ?>, <?= e($col['city_state']) ?></td>
                            <td><?= e((string) $col['hostels_count']) ?></td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/admin/colleges?edit=' . $col['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form method="post" action="<?= e(url('/admin/colleges/' . $col['id'] . '/delete')) ?>" class="inline-form" data-confirm="Delete this college? Linked hostels will stay active.">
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
