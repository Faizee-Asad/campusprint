<?php require __DIR__ . '/_nav.php'; ?>

<section class="page-head">
    <h1>Hostels &amp; Safety Rules</h1>
    <p class="text-muted">Girls hostels enforce a delivery cut-off time (default <?= e($defaultCutoff) ?>) and gate/reception handover by default.</p>
</section>

<section class="card">
    <div class="card-header">
        <h2><?= $editing ? 'Edit Hostel' : 'Add Hostel' ?></h2>
        <?php if ($editing): ?>
            <a href="<?= e(url('/admin/hostels')) ?>" class="text-muted">Cancel edit</a>
        <?php endif; ?>
    </div>

    <?php if (empty($cities)): ?>
        <p class="text-muted">Please <a href="<?= e(url('/admin/cities')) ?>">add a city</a> first.</p>
    <?php else: ?>
        <?php
            $selCity    = (int) ($editing['city_id'] ?? old('city_id'));
            $selCollege = (int) ($editing['college_id'] ?? old('college_id'));
            $selType    = (string) ($editing['type'] ?? old('type', 'girls'));
            $cutoffVal  = isset($editing['delivery_cutoff_time']) && $editing['delivery_cutoff_time']
                ? substr((string) $editing['delivery_cutoff_time'], 0, 5)
                : (string) old('delivery_cutoff_time', $selType === 'girls' ? $defaultCutoff : '');
        ?>
        <form
            method="post"
            action="<?= e(url($editing ? '/admin/hostels/' . $editing['id'] . '/update' : '/admin/hostels')) ?>"
            class="stack-form"
        >
            <?= csrf_field() ?>

            <div class="form-grid-3">
                <div class="field">
                    <label for="h-city">City</label>
                    <select id="h-city" name="city_id" required>
                        <option value="">Select city...</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $selCity === (int) $c['id'] ? 'selected' : '' ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="h-college">College (optional)</label>
                    <select id="h-college" name="college_id">
                        <option value="">None / Independent</option>
                        <?php foreach ($colleges as $col): ?>
                            <option value="<?= (int) $col['id'] ?>" <?= $selCollege === (int) $col['id'] ? 'selected' : '' ?>>
                                <?= e($col['name']) ?> (<?= e($col['city_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="h-type">Hostel Type</label>
                    <select id="h-type" name="type" required>
                        <?php foreach (['girls' => 'Girls Hostel', 'boys' => 'Boys Hostel', 'pg' => 'PG', 'other' => 'Other'] as $val => $label): ?>
                            <option value="<?= $val ?>" <?= $selType === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="h-name">Hostel Name</label>
                    <input type="text" id="h-name" name="name" value="<?= e($editing['name'] ?? old('name')) ?>" placeholder="e.g. Narmada Girls Hostel" required>
                </div>

                <div class="field">
                    <label for="h-handover">Handover Point</label>
                    <input type="text" id="h-handover" name="handover_point" value="<?= e($editing['handover_point'] ?? old('handover_point', 'Main gate / Warden desk')) ?>" required>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="h-address">Address / Landmark</label>
                    <input type="text" id="h-address" name="address" value="<?= e($editing['address'] ?? old('address')) ?>" placeholder="e.g. Near College Gate 2">
                </div>

                <div class="field">
                    <label for="h-cutoff">Delivery Cut-off Time (24h HH:MM)</label>
                    <input type="time" id="h-cutoff" name="delivery_cutoff_time" value="<?= e($cutoffVal) ?>">
                    <small class="field-hint">Orders to this hostel are blocked after cut-off. Leave blank for no limit.</small>
                </div>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="allow_entry" value="1" <?= !empty($editing['allow_entry']) ? 'checked' : '' ?>>
                <span>Allow delivery person entry inside campus (keep unchecked for gate/reception handover only)</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Update Hostel' : 'Add Hostel' ?></button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="card section-gap">
    <div class="card-header">
        <h2>All Hostels (<?= count($hostels) ?>)</h2>
    </div>

    <?php if (empty($hostels)): ?>
        <p class="text-muted">No hostels added yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Hostel</th>
                        <th>Type</th>
                        <th>Handover &amp; Safety</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hostels as $h): ?>
                        <tr>
                            <td>
                                <strong><?= e($h['name']) ?></strong><br>
                                <small class="text-muted">
                                    <?= e($h['city_name']) ?><?= $h['college_name'] ? ' · ' . e($h['college_name']) : '' ?>
                                </small>
                            </td>
                            <td>
                                <span class="chip <?= $h['type'] === 'girls' ? 'chip-warm' : 'chip-teal' ?>">
                                    <?= e(ucfirst((string) $h['type'])) ?>
                                </span>
                            </td>
                            <td>
                                <div><?= e($h['handover_point']) ?></div>
                                <small class="text-muted">
                                    Cut-off: <?= $h['delivery_cutoff_time'] ? e(substr((string) $h['delivery_cutoff_time'], 0, 5)) : 'None' ?>
                                    · <?= $h['allow_entry'] ? 'Entry allowed' : 'Gate/reception only' ?>
                                </small>
                            </td>
                            <td>
                                <span class="status-chip <?= $h['is_active'] ? 'status-ok' : 'status-warn' ?>">
                                    <?= $h['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <a href="<?= e(url('/admin/hostels?edit=' . $h['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                                <form method="post" action="<?= e(url('/admin/hostels/' . $h['id'] . '/toggle')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline">
                                        <?= $h['is_active'] ? 'Disable' : 'Enable' ?>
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
